<?php
/**
 * CSV interchange, editorial snapshots, and artwork exports.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exceptions are stored as plain text and escaped by the admin renderer or CSV writer.


function cc_tools_taxonomies() {
	return array(
		'categories'  => 'cc_category',
		'tags'        => 'cc_tag',
		'collections' => 'cc_collection',
	);
}

function cc_tools_metadata() {
	return array(
		'caption'         => 'cc_caption',
		'transcript'      => 'cc_transcript',
		'author'          => 'cc_author',
		'editors_choice'  => 'cc_featured',
		'caption_display' => 'cc_caption_visibility',
	);
}

function cc_tools_import_fields() {
	return array_merge(
		array_keys( cc_tools_metadata() ),
		array_keys( cc_tools_taxonomies() ),
		array( 'image_alt_text', 'description', 'excerpt' )
	);
}

function cc_tools_columns() {
	return array(
		'comic_id',
		'title',
		'slug',
		'publication_date',
		'publication_time',
		'status',
		'image_url',
		'thumbnail_url',
		'image_attachment_id',
		'comic_url',
		'caption',
		'transcript',
		'image_alt_text',
		'description',
		'excerpt',
		'author',
		'categories',
		'tags',
		'collections',
		'editors_choice',
		'caption_display',
		'reader_favorites_count',
		'last_modified',
		'metadata_fingerprint',
	);
}

function cc_tools_presets() {
	return array(
		'complete-library'     => array( __( 'Complete Library', 'comic-calendar' ), cc_tools_columns() ),
		'editorial-export'     => array( __( 'Editorial Categorization', 'comic-calendar' ), array( 'comic_id', 'title', 'image_url', 'thumbnail_url', 'comic_url', 'publication_date', 'caption', 'categories', 'tags', 'collections' ) ),
		'accessibility-export' => array( __( 'Accessibility Review', 'comic-calendar' ), array( 'comic_id', 'title', 'image_url', 'caption', 'transcript', 'image_alt_text' ) ),
		'metadata-review'      => array( __( 'Metadata Review', 'comic-calendar' ), array_merge( array( 'comic_id', 'title', 'last_modified', 'metadata_fingerprint' ), cc_tools_import_fields() ) ),
		'custom-export'        => array( __( 'Custom Export', 'comic-calendar' ), array() ),
	);
}

function cc_tools_formula( $value ) {
	return preg_match( '/\A(?:[\x00-\x20]*[=+@-]|[\t\r\n]|\s*[＝＋＠－])/u', $value );
}

function cc_tools_decode_cell( $value ) {
	if ( "'" === substr( $value, 0, 1 ) ) {
		$rest = substr( $value, 1 );
		if ( "'" === substr( $rest, 0, 1 ) || cc_tools_formula( $rest ) ) {
			return $rest;
		}
	}
	return $value;
}

function cc_tools_csv_row( $stream, $cells ) {
	fputcsv(
		$stream,
		array_map(
			static function ( $cell ) {
				$value = wp_check_invalid_utf8( (string) $cell, true );
				return "'" === substr( $value, 0, 1 ) || cc_tools_formula( $value ) ? "'" . $value : $value;
			},
			$cells
		),
		',',
		'"',
		''
	);
}

function cc_tools_split_terms( $text ) {
	$terms = preg_split( '/(?<!\\\\)(?:\\\\\\\\)*\K\|/u', $text );
	return array_values(
		array_filter(
			array_map(
				static function ( $term ) {
					return trim(
						strtr(
							$term,
							array(
								'\\|'  => '|',
								'\\\\' => '\\',
							)
						)
					);
				},
				$terms ?: array()
			),
			'strlen'
		)
	);
}

function cc_tools_join_terms( $names ) {
	return implode(
		' | ',
		array_map(
			static function ( $name ) {
				return strtr(
					$name,
					array(
						'\\' => '\\\\',
						'|'  => '\\|',
					)
				);
			},
			$names
		)
	);
}

function cc_tools_can_comic( $comic ) {
	return $comic instanceof WP_Post && 'cc_comic' === $comic->post_type
		&& in_array( $comic->post_status, array( 'publish', 'draft', 'private', 'future', 'pending' ), true )
		&& current_user_can( 'edit_post', $comic->ID )
		&& current_user_can( 'read_post', $comic->ID );
}

function cc_tools_artwork_id( $id ) {
	$attachment = get_post_thumbnail_id( $id );
	return $attachment && wp_attachment_is_image( $attachment ) && current_user_can( 'read_post', $attachment ) ? (int) $attachment : 0;
}

function cc_tools_snapshot( WP_Post $comic ) {
	$id         = $comic->ID;
	$attachment = cc_tools_artwork_id( $id );
	$state      = array(
		'description'    => $comic->post_content,
		'excerpt'        => $comic->post_excerpt,
		'image_alt_text' => $attachment ? (string) get_post_meta( $attachment, '_wp_attachment_image_alt', true ) : '',
	);
	foreach ( cc_tools_metadata() as $field => $key ) {
		$state[ $field ] = (string) get_post_meta( $id, $key, true );
	}
	$state['editors_choice']  = '1' === $state['editors_choice'] ? '1' : '0';
	$state['caption_display'] = $state['caption_display'] ?: 'inherit';
	foreach ( cc_tools_taxonomies() as $field => $taxonomy ) {
		$terms = wp_get_object_terms(
			$id,
			$taxonomy,
			array(
				'fields'  => 'ids',
				'orderby' => 'term_id',
			)
		);
		if ( is_wp_error( $terms ) ) {
			throw new RuntimeException( $terms->get_error_message() );
		}
		$state[ $field ] = array_map( 'intval', $terms );
		if ( 'collections' === $field ) {
			$state[ $field ] = array_values( array_diff( $state[ $field ], array( cc_editor_picks_collection_id() ) ) );
		}
	}
	return $state;
}

function cc_tools_fingerprint( WP_Post $comic, $state ) {
	return hash( 'sha256', wp_json_encode( array( $comic->ID, get_post_thumbnail_id( $comic->ID ), $state ) ) );
}

function cc_tools_term_text( $name ) {
	return html_entity_decode( $name, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

function cc_tools_term_names( $ids, $taxonomy ) {
	$names = array();
	foreach ( $ids as $id ) {
		$term    = get_term( $id, $taxonomy );
		$names[] = $term instanceof WP_Term ? cc_tools_term_text( $term->name ) : '#' . $id;
	}
	return $names;
}

function cc_tools_export_row( WP_Post $comic, $columns ) {
	$id         = $comic->ID;
	$attachment = cc_tools_artwork_id( $id );
	$state      = cc_tools_snapshot( $comic );
	$record     = $state + array(
		'comic_id'               => $id,
		'title'                  => $comic->post_title,
		'slug'                   => $comic->post_name,
		'publication_date'       => substr( $comic->post_date, 0, 10 ),
		'publication_time'       => substr( $comic->post_date, 11, 8 ),
		'status'                 => $comic->post_status,
		'image_url'              => $attachment ? wp_get_attachment_url( $attachment ) : '',
		'thumbnail_url'          => $attachment ? wp_get_attachment_image_url( $attachment, 'thumbnail' ) : '',
		'image_attachment_id'    => $attachment ?: '',
		'comic_url'              => cc_get_comic_pretty_url( $id ),
		'last_modified'          => get_post_modified_time( DATE_ATOM, false, $comic ),
		'metadata_fingerprint'   => cc_tools_fingerprint( $comic, $state ),
		'reader_favorites_count' => in_array( 'reader_favorites_count', $columns, true ) && cc_appreciation_ready() ? cc_appreciation_total( $id ) : '',
	);
	foreach ( cc_tools_taxonomies() as $field => $taxonomy ) {
		$record[ $field ] = cc_tools_join_terms( cc_tools_term_names( $state[ $field ], $taxonomy ) );
	}
	return $record;
}

/**
 * Stream a stable, ID-ordered set without offset scans or unbounded object queries.
 */
function cc_tools_matching_comics( $filters ) {
	global $wpdb;
	$args = array(
		'post_type'              => 'cc_comic',
		'post_status'            => $filters['status'] ?: array( 'publish', 'draft', 'private', 'future', 'pending' ),
		'posts_per_page'         => 100,
		'orderby'                => 'ID',
		'order'                  => 'ASC',
		'no_found_rows'          => true,
		'cache_results'          => false,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
		'ignore_sticky_posts'    => true,
	);
	if ( $filters['ids'] ) {
		$args['post__in'] = $filters['ids'];
	}
	$range = array( 'inclusive' => true );
	foreach ( array( 'after', 'before' ) as $key ) {
		if ( $filters[ $key ] ) {
			$range[ $key ] = $filters[ $key ];
		}
	}
	if ( count( $range ) > 1 ) {
		$args['date_query'][] = $range;
	}
	if ( $filters['years'] ) {
		$years = array( 'relation' => 'OR' );
		foreach ( $filters['years'] as $year ) {
			$years[] = array( 'year' => $year );
		}
		$args['date_query'][] = $years;
	}
	foreach ( cc_tools_taxonomies() as $field => $taxonomy ) {
		if ( $filters[ $field ] ) {
			$args['tax_query'][] = array(
				'taxonomy'         => $taxonomy,
				'field'            => 'term_id',
				'terms'            => $filters[ $field ],
				'include_children' => false,
			);
		}
		if ( in_array( $field, $filters['missing'], true ) ) {
			$args['tax_query'][] = array(
				'taxonomy' => $taxonomy,
				'operator' => 'NOT EXISTS',
			);
		}
	}
	if ( $filters['featured'] ) {
		$args['meta_query'][] = array(
			'key'   => 'cc_featured',
			'value' => '1',
		);
	}

	$where = static function ( $sql, WP_Query $query ) use ( $wpdb ) {
		$after = $query->get( 'cc_tools_after_id' );
		return '' === $after ? $sql : $sql . $wpdb->prepare( " AND {$wpdb->posts}.ID > %d", $after );
	};
	$last  = 0;
	do {
		add_filter( 'posts_where', $where, 10, 2 );
		try {
			$posts = ( new WP_Query( $args + array( 'cc_tools_after_id' => $last ) ) )->posts;
		} finally {
			remove_filter( 'posts_where', $where, 10 );
		}
		foreach ( $posts as $comic ) {
			$last = $comic->ID;
			if ( ! cc_tools_can_comic( $comic ) ) {
				continue;
			}
			foreach ( array(
				'caption'        => 'cc_caption',
				'transcript'     => 'cc_transcript',
				'image_alt_text' => '_wp_attachment_image_alt',
			) as $field => $key ) {
				if ( in_array( $field, $filters['missing'], true ) ) {
					$object = 'image_alt_text' === $field ? cc_tools_artwork_id( $last ) : $last;
					if ( $object && '' !== trim( (string) get_post_meta( $object, $key, true ) ) ) {
						continue 2;
					}
				}
			}
			yield $comic;
		}
		$batch_count = count( $posts );
	} while ( $args['posts_per_page'] === $batch_count );
}

function cc_tools_artwork_file( $id, $size ) {
	$attachment = cc_tools_artwork_id( $id );
	if ( ! $attachment ) {
		return '';
	}
	$path = get_attached_file( $attachment );
	if ( 'original' === $size ) {
		$path = wp_get_original_image_path( $attachment ) ?: $path;
	} elseif ( $path ) {
		$variant = image_get_intermediate_size( $attachment, $size );
		if ( ! empty( $variant['file'] ) ) {
			$path = dirname( $path ) . '/' . wp_basename( $variant['file'] );
		} else {
			$metadata = wp_get_attachment_metadata( $attachment );
			$width    = is_array( $metadata ) ? (int) ( $metadata['width'] ?? 0 ) : 0;
			$height   = is_array( $metadata ) ? (int) ( $metadata['height'] ?? 0 ) : 0;
			$limit    = 'large' === $size ? 1600 : ( 'medium' === $size ? 640 : 400 );
			if ( max( $width, $height ) > $limit ) {
				return '';
			}
		}
	}
	$root = realpath( wp_get_upload_dir()['basedir'] );
	$file = $path ? realpath( $path ) : false;
	$type = $file ? wp_check_filetype( $file ) : array();
	return $root && $file && 0 === strpos( $file, $root . DIRECTORY_SEPARATOR ) && is_file( $file ) && is_readable( $file )
		&& 0 === strpos( $type['type'] ?: '', 'image/' ) ? $file : '';
}

function cc_tools_download_headers( $filename, $type = 'text/csv; charset=utf-8' ) {
	nocache_headers();
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Content-Type: ' . $type );
	header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
}

function cc_tools_csv_open( $uri = 'php://output' ) {
	$stream = fopen( $uri, 'wb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streams and private temporary files.
	if ( ! $stream ) {
		throw new RuntimeException( __( 'Could not open the CSV stream.', 'comic-calendar' ) );
	}
	fwrite( $stream, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Add the Excel-compatible BOM to the stream.
	return $stream;
}

function cc_tools_export_comics( $filters, $columns, $base, $artwork ) {
	$columns = array_values( array_unique( array_merge( array( 'comic_id' ), $columns, $artwork ? array( 'artwork_file' ) : array() ) ) );
	if ( ! $artwork ) {
		cc_tools_download_headers( $base . '.csv' );
		$csv = cc_tools_csv_open();
		cc_tools_csv_row( $csv, $columns );
		foreach ( cc_tools_matching_comics( $filters ) as $comic ) {
			cc_tools_csv_row( $csv, array_replace( array_fill_keys( $columns, '' ), array_intersect_key( cc_tools_export_row( $comic, $columns ), array_flip( $columns ) ) ) );
		}
		fclose( $csv ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close a CSV stream.
		return;
	}

	if ( ! class_exists( 'ZipArchive' ) ) {
		throw new RuntimeException( __( 'Artwork ZIP downloads require the PHP ZIP extension.', 'comic-calendar' ) );
	}
	// Files are created with exclusive names and mode 0600 in the system temporary directory.
	$paths = array();
	$clean = static function () use ( &$paths ) {
		foreach ( $paths as $path ) {
			wp_delete_file( $path );
		}
		$paths = array();
	};
	register_shutdown_function( $clean );
	try {
		for ( $i = 0; $i < 3; ++$i ) {
			$path = tempnam( sys_get_temp_dir(), 'cc-export-' );
			if ( false === $path ) {
				throw new RuntimeException( __( 'Private temporary storage is unavailable.', 'comic-calendar' ) );
			}
			$paths[] = $path;
		}
		list( $archive, $csv_path, $manifest_path ) = $paths;
		$zip                                        = new ZipArchive();
		if ( true !== $zip->open( $archive, ZipArchive::OVERWRITE ) ) {
			throw new RuntimeException( __( 'Could not create the artwork ZIP.', 'comic-calendar' ) );
		}
		$csv      = cc_tools_csv_open( $csv_path );
		$manifest = cc_tools_csv_open( $manifest_path );
		cc_tools_csv_row( $csv, $columns );
		cc_tools_csv_row( $manifest, array( 'comic_id', 'artwork_file', 'status' ) );
		foreach ( cc_tools_matching_comics( $filters ) as $comic ) {
			$source = cc_tools_artwork_file( $comic->ID, $artwork );
			$slug   = sanitize_file_name( $comic->post_name ) ?: 'comic';
			$path   = $source ? 'images/' . $comic->ID . '-' . $slug . '.' . strtolower( pathinfo( $source, PATHINFO_EXTENSION ) ) : '';
			if ( $path && ! $zip->addFile( $source, $path ) ) {
				$path = '';
			}
			$row                 = cc_tools_export_row( $comic, $columns );
			$row['artwork_file'] = $path;
			cc_tools_csv_row( $csv, array_replace( array_fill_keys( $columns, '' ), array_intersect_key( $row, array_flip( $columns ) ) ) );
			cc_tools_csv_row( $manifest, array( $comic->ID, $path, $path ? 'included' : 'missing' ) );
		}
		// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		fclose( $csv );
		fclose( $manifest );
		// phpcs:enable WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		$zip->addFile( $csv_path, $base . '.csv' );
		$zip->addFile( $manifest_path, 'artwork-manifest.csv' );
		$zip->addFromString( 'README.txt', "Comic Calendar\n\nThe UTF-8 CSV uses comic_id as its stable identifier. Artwork paths are relative to this ZIP.\nThe manifest lists each comic and whether its image is included.\nTaxonomy values use | as the separator, with a backslash before literal pipes and backslashes.\n" );
		if ( ! $zip->close() ) {
			throw new RuntimeException( __( 'Could not finish the ZIP. Check available temporary disk space and try again.', 'comic-calendar' ) );
		}
		cc_tools_download_headers( $base . '.zip', 'application/zip' );
		header( 'Content-Length: ' . filesize( $archive ) );
		readfile( $archive ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Stream the archive without loading it into memory.
	} finally {
		$clean();
	}
}
