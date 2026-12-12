<?php
/**
 * CSV staging, change planning, and resumable import and rollback.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exceptions are stored as plain text and escaped by the admin renderer or CSV writer.


// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Private editorial queues with a site-scoped prefix.
function cc_tools_fold( $name ) {
	$normalized = preg_replace( '/\s+/u', ' ', trim( $name ) );
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $normalized, 'UTF-8' ) : strtolower( $normalized );
}

function cc_tools_header_key( $header ) {
	$key     = preg_replace( '/[^a-z0-9]+/', '_', cc_tools_fold( $header ) );
	$key     = trim( $key, '_' );
	$aliases = array(
		'id'               => 'comic_id',
		'comic_categories' => 'categories',
		'punchline'        => 'caption',
		'alt_text'         => 'image_alt_text',
	);
	return $aliases[ $key ] ?? $key;
}

function cc_tools_file_rows( $stream ) {
	$number = 0;
	while ( ! feof( $stream ) ) {
		$start = ftell( $stream );
		$cells = fgetcsv( $stream, 0, ',', '"', '' );
		if ( false === $cells ) {
			break;
		}
		$length = ftell( $stream ) - $start;
		if ( $length > 256 * 1024 || $length < 1 ) {
			throw new RuntimeException( __( 'An individual CSV record exceeds 256 KiB.', 'comic-calendar' ) );
		}
		fseek( $stream, $start );
		$record = fread( $stream, $length ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Read the exact CSV record for strict validation.
		if ( 0 === $number && 0 === strpos( $record, "\xEF\xBB\xBF" ) ) {
			$record = substr( $record, 3 );
			// A BOM before a quoted header can affect fgetcsv. Parse the clean header.
			$cells = str_getcsv( rtrim( $record, "\r\n" ), ',', '"', '' );
		}
		if ( ! preg_match( '//u', $record ) || false !== strpos( $record, "\0" ) ) {
			throw new RuntimeException( __( 'Save the file as UTF-8 CSV and upload it again.', 'comic-calendar' ) );
		}
		if ( array( null ) === $cells ) {
			continue;
		}
		++$number;
		// Reject malformed quoting that PHP's permissive parser might otherwise accept.
		$cell = '(?:"(?:[^"]++|"")*+"|[^",\r\n]*+)';
		if ( ! preg_match( '/\A' . $cell . '(?:,' . $cell . ')*+(?:\r?\n)?\z/D', $record ) ) {
			throw new RuntimeException( sprintf( __( 'Invalid CSV quoting in record %d.', 'comic-calendar' ), $number ) ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment -- Record number.
		}
		yield $number => array_map( 'cc_tools_decode_cell', $cells );
	}
}

function cc_tools_stage( $file ) {
	global $wpdb;
	list( $jobs, $rows ) = cc_tools_tables();
	$name                = sanitize_file_name( $file['name'] );
	if ( UPLOAD_ERR_OK !== (int) $file['error'] || ! is_uploaded_file( $file['tmp_name'] )
		|| 'csv' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) )
		|| ! $file['size'] || $file['size'] > 16 * MB_IN_BYTES ) {
		throw new RuntimeException( __( 'Upload a .csv file of up to 16 MiB.', 'comic-calendar' ) );
	}
	$stream = fopen( $file['tmp_name'], 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Read the PHP-uploaded file in private temporary storage.
	if ( ! $stream ) {
		throw new RuntimeException( __( 'The uploaded CSV could not be opened.', 'comic-calendar' ) );
	}
	$id = 0;
	try {
		foreach ( cc_tools_file_rows( $stream ) as $line => $cells ) {
			if ( 1 === $line ) {
				$headings = array_map( 'trim', $cells );
				$unique   = array_unique( array_map( 'cc_tools_fold', $headings ) );
				if ( count( $cells ) > 100 || count( $cells ) !== count( $unique ) || in_array( '', $headings, true ) ) {
					throw new RuntimeException( __( 'CSV headers must be unique and nonempty. Use at most 100 columns.', 'comic-calendar' ) );
				}
				if ( false === $wpdb->insert(
					$jobs,
					array(
						'owner'    => get_current_user_id(),
						'filename' => $name,
						'phase'    => 'staging',
						'settings' => wp_json_encode( array( 'headers' => $headings ) ),
						'created'  => time(),
						'touched'  => time(),
					)
				) ) {
					throw new RuntimeException( __( 'The upload could not be staged.', 'comic-calendar' ) );
				}
				$id = $wpdb->insert_id;
				continue;
			}
			if ( count( $cells ) !== count( $headings ) || $line > 15001 ) {
				/* translators: %d: CSV record number. */
				throw new RuntimeException( sprintf( __( 'Record %d has the wrong number of columns or exceeds the 15,000-record limit.', 'comic-calendar' ), $line ) );
			}
			if ( false === $wpdb->insert(
				$rows,
				array(
					'job_id'  => $id,
					'line'    => $line,
					'source'  => wp_json_encode( $cells ),
					'journal' => '{}',
				)
			) ) {
				throw new RuntimeException( __( 'The upload could not be staged.', 'comic-calendar' ) );
			}
		}
		if ( ! $id || $line < 2 ) {
			throw new RuntimeException( __( 'Add at least one comic record below the CSV header.', 'comic-calendar' ) );
		}
		cc_tools_job_save( $id, 'upload', array( 'headers' => $headings ) );
	} catch ( Throwable $error ) {
		if ( $id ) {
			cc_tools_forget_job( $id );
		}
		throw $error;
	} finally {
		fclose( $stream ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the upload stream.
	}
	return $id;
}

function cc_tools_term_lookup( $name, $taxonomy ) {
	$display_name = cc_tools_term_text( $name );
	$terms        = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'name'       => array_unique( array( $name, $display_name ) ),
			'hide_empty' => false,
		)
	);
	if ( is_wp_error( $terms ) ) {
		throw new RuntimeException( $terms->get_error_message() );
	}
	$matches = array();
	foreach ( $terms as $term ) {
		// WordPress stores entities in term names. Compare the visible names while keeping accents distinct.
		if ( cc_tools_fold( cc_tools_term_text( $term->name ) ) === cc_tools_fold( $display_name ) ) {
			$matches[] = $term;
		}
	}
	if ( count( $matches ) > 1 ) {
		/* translators: %s: taxonomy term name. */
		throw new RuntimeException( sprintf( __( '“%s” matches multiple terms. Map it to a specific term ID.', 'comic-calendar' ), $name ) );
	}
	if ( $matches ) {
		return $matches[0];
	}
	if ( sanitize_title( $name ) === $name ) {
		return get_term_by( 'slug', $name, $taxonomy ) ?: null;
	}
	return null;
}

function cc_tools_term_key( $field, $name ) {
	return hash( 'sha256', $field . ':' . cc_tools_fold( cc_tools_term_text( $name ) ) );
}

function cc_tools_tax_plan( $value, $field, $before, $settings ) {
	$taxonomy = cc_tools_taxonomies()[ $field ];
	$mode     = $settings['modes'][ $field ];
	if ( 'ignore' === $mode || ( 'fill' === $mode && $before ) ) {
		return array( $before, array(), array() );
	}
	if ( '' === $value ) {
		return array( array(), array(), array() );
	}
	if ( cc_tools_join_terms( cc_tools_term_names( $before, $taxonomy ) ) === $value ) {
		return array( $before, array(), array() );
	}
	$terms   = array();
	$new     = array();
	$warning = array();
	$seen    = array();
	foreach ( cc_tools_split_terms( $value ) as $raw ) {
		$name = sanitize_text_field( $raw );
		$key  = cc_tools_term_key( $field, $name );
		if ( '' === $name || isset( $seen[ $key ] ) ) {
			continue;
		}
		$seen[ $key ] = true;
		$mapped       = $settings['term_map'][ $field ][ cc_tools_fold( cc_tools_term_text( $name ) ) ] ?? $settings['term_map'][ $field ][ cc_tools_fold( $name ) ] ?? 0;
		$term         = $mapped ? get_term( $mapped, $taxonomy ) : cc_tools_term_lookup( $name, $taxonomy );
		if ( $term instanceof WP_Term ) {
			if ( 'collections' === $field && (int) $term->term_id === cc_editor_picks_collection_id() ) {
				throw new RuntimeException( __( 'Use the editors_choice column to set Editor’s Picks membership.', 'comic-calendar' ) );
			}
			$terms[] = (int) $term->term_id;
			continue;
		}
		switch ( $settings['missing'][ $field ] ) {
			case 'skip':
				/* translators: %s: taxonomy term name. */
				$warning[] = sprintf( __( 'Skipped unknown term “%s”.', 'comic-calendar' ), $name );
				break;
			case 'create':
				if ( ! current_user_can( get_taxonomy( $taxonomy )->cap->manage_terms ) ) {
					throw new RuntimeException( __( 'You cannot create these taxonomy terms.', 'comic-calendar' ) );
				}
				$new[ $key ] = $settings['proposals'][ $key ]['name'] ?? $name;
				break;
			default:
				/* translators: %s: taxonomy term name. */
				throw new RuntimeException( sprintf( __( 'Unknown or unmapped term “%s”.', 'comic-calendar' ), $name ) );
		}
	}
	if ( ! $seen || ( $warning && ! $terms && ! $new ) ) {
		return array( $before, array(), $warning );
	}
	if ( 'append' === $mode ) {
		$terms = array_merge( $before, $terms );
	}
	$terms = array_unique( $terms );
	sort( $terms, SORT_NUMERIC );
	return array( $terms, $new, $warning );
}

function cc_tools_value( $field, $value ) {
	switch ( $field ) {
		case 'description':
		case 'excerpt':
			return wp_kses_post( $value );
		case 'caption':
		case 'transcript':
			return sanitize_textarea_field( $value );
		case 'editors_choice':
			if ( in_array( cc_tools_fold( $value ), array( '', '0', 'false', 'no' ), true ) ) {
				return '0';
			}
			if ( in_array( cc_tools_fold( $value ), array( '1', 'true', 'yes' ), true ) ) {
				return '1';
			}
			throw new RuntimeException( __( 'Editor’s Choice must be yes/no or 1/0.', 'comic-calendar' ) );
		case 'caption_display':
			$value = cc_tools_fold( $value ) ?: 'inherit';
			if ( in_array( $value, array( 'inherit', 'show', 'hide' ), true ) ) {
				return $value;
			}
			throw new RuntimeException( __( 'Caption display must be inherit, show, or hide.', 'comic-calendar' ) );
		default:
			return sanitize_text_field( $value );
	}
}

function cc_tools_mapped_row( $row, $settings ) {
	$cells = json_decode( $row['source'], true );
	$data  = array();
	foreach ( $settings['mapping'] as $field => $index ) {
		$data[ $field ] = $cells[ $index ];
	}
	return $data;
}

function cc_tools_duplicate( $job, $comic ) {
	global $wpdb;
	list( , $rows ) = cc_tools_tables();
	return 1 < (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $rows WHERE job_id = %d AND comic_id = %d", $job, $comic ) );
}

function cc_tools_plan( $job, $row, &$settings ) {
	$data    = cc_tools_mapped_row( $row, $settings );
	$id      = (int) $row['comic_id'];
	$comic   = $id ? get_post( $id ) : null;
	$journal = array(
		'warnings' => array(),
		'changes'  => array(),
	);
	if ( ! cc_tools_can_comic( $comic ) || cc_tools_duplicate( $job, $id ) ) {
		$journal['warnings'][] = cc_tools_can_comic( $comic ) ? __( 'Duplicate comic ID. Every occurrence is blocked.', 'comic-calendar' ) : __( 'The ID is invalid, unavailable, or cannot be edited by this account.', 'comic-calendar' );
		return array( 'invalid', $journal );
	}
	$state                  = cc_tools_snapshot( $comic );
	$journal['title']       = $comic->post_title;
	$journal['fingerprint'] = cc_tools_fingerprint( $comic, $state );
	$journal['modified']    = $comic->post_modified_gmt;
	$journal['attachment']  = cc_tools_artwork_id( $id );
	$modified               = empty( $data['last_modified'] ) ? false : strtotime( $data['last_modified'] );
	$current                = strtotime( get_post_modified_time( DATE_ATOM, false, $comic ) );
	$changed_after_export   = $modified && $current > $modified;
	$changed_after_export   = $changed_after_export || ( ! empty( $data['metadata_fingerprint'] ) && ! hash_equals( $journal['fingerprint'], $data['metadata_fingerprint'] ) );
	if ( $changed_after_export ) {
		$journal['warnings'][] = __( 'This comic changed after the CSV was exported.', 'comic-calendar' );
		$journal['conflict']   = true;
		if ( 'skip' === $settings['conflicts'] ) {
			$journal['warnings'][] = __( 'The import options exclude records changed since export.', 'comic-calendar' );
			return array( 'skipped', $journal );
		}
	}
	try {
		foreach ( $settings['fields'] as $field ) {
			$value  = '' === trim( $data[ $field ] ) ? '' : $data[ $field ];
			$before = $state[ $field ];
			$terms  = array();
			if ( '' === trim( $value ) && ! in_array( $field, $settings['clear'], true ) ) {
				continue;
			}
			if ( is_array( $before ) ) {
				$taxonomy = get_taxonomy( cc_tools_taxonomies()[ $field ] );
				if ( ! current_user_can( $taxonomy->cap->assign_terms ) ) {
					throw new RuntimeException( __( 'You cannot assign this taxonomy.', 'comic-calendar' ) );
				}
				list( $after, $terms, $warnings ) = cc_tools_tax_plan( $value, $field, $before, $settings );
				$journal['warnings']              = array_merge( $journal['warnings'], $warnings );
			} else {
				$after = $value === $before ? $before : cc_tools_value( $field, $value );
			}
			if ( $after === $before && ! $terms ) {
				continue;
			}
			if ( 'image_alt_text' === $field ) {
				if ( ! $journal['attachment'] || ! current_user_can( 'edit_post', $journal['attachment'] ) ) {
					throw new RuntimeException( __( 'The image is missing or the attachment cannot be edited.', 'comic-calendar' ) );
				}
				$journal['warnings'][] = __( 'Alt text is stored on the attachment and affects every use of that image.', 'comic-calendar' );
			}
			$journal['changes'][ $field ] = array(
				'before' => $before,
				'after'  => $after,
				'new'    => $terms,
			);
			if ( is_array( $before ) && array_diff( $before, $after ) ) {
				$journal['removal'] = true;
			}
		}
	} catch ( RuntimeException $error ) {
		$journal['warnings'][] = $error->getMessage();
		$journal['changes']    = array();
		return array( 'invalid', $journal );
	}
	foreach ( $journal['changes'] as $field => $change ) {
		foreach ( $change['new'] as $key => $name ) {
			$settings['proposals'][ $key ] = array(
				'field' => $field,
				'name'  => $name,
			);
		}
	}
	return array( $journal['changes'] ? 'planned' : 'unchanged', $journal );
}

function cc_tools_apply_field( WP_Post $comic, $field, $value, $attachment ) {
	$id         = $comic->ID;
	$taxonomies = cc_tools_taxonomies();
	$metadata   = cc_tools_metadata();
	if ( isset( $taxonomies[ $field ] ) ) {
		$taxonomy = get_taxonomy( $taxonomies[ $field ] );
		if ( ! current_user_can( $taxonomy->cap->assign_terms ) ) {
			throw new RuntimeException( __( 'You cannot assign this taxonomy.', 'comic-calendar' ) );
		}
		foreach ( $value as $term ) {
			if ( ! term_exists( $term, $taxonomy->name ) ) {
				throw new RuntimeException( __( 'A required taxonomy term was removed.', 'comic-calendar' ) );
			}
		}
		$assigned = $value;
		if ( 'collections' === $field && '1' === get_post_meta( $id, 'cc_featured', true ) && cc_editor_picks_collection_id() ) {
			$assigned[] = cc_editor_picks_collection_id();
		}
		$result = wp_set_object_terms( $id, $assigned, $taxonomy->name );
	} elseif ( 'editors_choice' === $field ) {
		if ( ! cc_set_comic_featured( $id, '1' === $value ) ) {
			throw new RuntimeException( __( 'Editor’s Picks could not be updated.', 'comic-calendar' ) );
		}
		$result = true;
	} elseif ( isset( $metadata[ $field ] ) ) {
		$result = update_post_meta( $id, $metadata[ $field ], wp_slash( $value ) );
	} elseif ( 'image_alt_text' === $field ) {
		if ( ! $attachment || cc_tools_artwork_id( $id ) !== $attachment || ! current_user_can( 'edit_post', $attachment ) ) {
			throw new RuntimeException( __( 'The artwork changed or cannot be edited.', 'comic-calendar' ) );
		}
		$result = update_post_meta( $attachment, '_wp_attachment_image_alt', wp_slash( $value ) );
	} else {
		$key = 'description' === $field ? 'post_content' : 'post_excerpt';
		// The native post updater can reset draft dates or adjust scheduled status.
		// Write only the chosen editorial column and the normal modification timestamps.
		global $wpdb;
		$result = $wpdb->update(
			$wpdb->posts,
			array(
				$key                => $value,
				'post_modified'     => current_time( 'mysql' ),
				'post_modified_gmt' => current_time( 'mysql', true ),
			),
			array( 'ID' => $id )
		);
		clean_post_cache( $id );
	}
	if ( is_wp_error( $result ) || ( false === $result && ! isset( $metadata[ $field ] ) && 'image_alt_text' !== $field ) ) {
		throw new RuntimeException( is_wp_error( $result ) ? $result->get_error_message() : __( 'WordPress could not write the requested value.', 'comic-calendar' ) );
	}
	if ( cc_tools_snapshot( get_post( $id ) )[ $field ] !== $value ) {
		throw new RuntimeException( __( 'WordPress did not save the requested field value.', 'comic-calendar' ) );
	}
	cc_purge_public_comic_pages( $id );
}

function cc_tools_apply_plan( $job, $row, $settings ) {
	$id      = (int) $row['comic_id'];
	$comic   = get_post( $id );
	$journal = json_decode( $row['journal'], true );
	if ( ! cc_tools_can_comic( $comic ) ) {
		$journal['warnings'][] = __( 'The comic is no longer available for editing.', 'comic-calendar' );
		return array( 'skipped', $journal );
	}
	$state = cc_tools_snapshot( $comic );
	if ( $journal['modified'] !== $comic->post_modified_gmt || ! hash_equals( $journal['fingerprint'], cc_tools_fingerprint( $comic, $state ) ) ) {
		$journal['warnings'][] = __( 'The comic changed after preview. Upload again to review its current values.', 'comic-calendar' );
		return array( 'skipped', $journal );
	}
	$whole_preview_approved = ! empty( $settings['approve_preview'] );
	if ( ! empty( $journal['conflict'] ) && ( 'skip' === $settings['conflicts'] || ( ! $whole_preview_approved && ! in_array( (int) $row['line'], $settings['reviewed'] ?? array(), true ) ) ) ) {
		$journal['warnings'][] = __( 'The export conflict was left unapproved.', 'comic-calendar' );
		return array( 'skipped', $journal );
	}
	// A batch started on an older version must keep the approvals it was given.
	if ( ! $whole_preview_approved ) {
		if ( ! empty( $journal['removal'] ) && empty( $settings['remove'] ) ) {
			$journal['warnings'][] = __( 'Removing existing taxonomy assignments was left unapproved.', 'comic-calendar' );
			return array( 'skipped', $journal );
		}
		foreach ( $journal['changes'] as $change ) {
			if ( array_diff( array_keys( $change['new'] ), $settings['approved'] ?? array() ) ) {
				$journal['warnings'][] = __( 'One or more proposed taxonomy terms were left unapproved.', 'comic-calendar' );
				return array( 'skipped', $journal );
			}
		}
	}

	$journal['attempted'] = array();
	$journal['applied']   = array();
	$journal['created']   = array();
	cc_tools_row_save(
		$job,
		$row['line'],
		array(
			'status'  => 'applying',
			'journal' => $journal,
		)
	);
	try {
		foreach ( $journal['changes'] as $field => $change ) {
			$value = $change['after'];
			if ( cc_tools_snapshot( get_post( $id ) )[ $field ] !== $change['before'] ) {
				throw new RuntimeException( __( 'The field changed while this import was running.', 'comic-calendar' ) );
			}
			foreach ( $change['new'] as $name ) {
				$taxonomy = get_taxonomy( cc_tools_taxonomies()[ $field ] );
				if ( ! current_user_can( $taxonomy->cap->manage_terms ) ) {
					throw new RuntimeException( __( 'You cannot create these taxonomy terms.', 'comic-calendar' ) );
				}
				$term = cc_tools_term_lookup( $name, $taxonomy->name );
				if ( $term ) {
					$value[] = (int) $term->term_id;
					continue;
				}
				$insert = wp_insert_term( wp_slash( $name ), $taxonomy->name );
				if ( is_wp_error( $insert ) ) {
					// A concurrent WordPress edit may have created the term since the lookup.
					$existing = 'term_exists' === $insert->get_error_code() ? cc_tools_term_lookup( $name, $taxonomy->name ) : null;
					if ( $existing ) {
						$value[] = (int) $existing->term_id;
						continue;
					}
					throw new RuntimeException( $insert->get_error_message() );
				}
				$value[]                        = (int) $insert['term_id'];
				$journal['created'][ $field ][] = $name;
				cc_tools_row_save( $job, $row['line'], array( 'journal' => $journal ) );
			}
			if ( is_array( $value ) ) {
				$value = array_unique( $value );
				sort( $value, SORT_NUMERIC );
			}
			$journal['attempted'][ $field ] = $value;
			cc_tools_row_save( $job, $row['line'], array( 'journal' => $journal ) );
			cc_tools_apply_field( $comic, $field, $value, (int) $journal['attachment'] );
			$journal['applied'][ $field ] = $value;
			cc_tools_row_save( $job, $row['line'], array( 'journal' => $journal ) );
		}
	} catch ( RuntimeException $error ) {
		$journal['warnings'][] = $error->getMessage();
		return array( 'failed', $journal );
	}
	return array( 'applied', $journal );
}

function cc_tools_rollback_row( $job, $row ) {
	$comic   = get_post( $row['comic_id'] );
	$journal = json_decode( $row['journal'], true );
	$failed  = false;
	foreach ( ( $journal['attempted'] ?? array() ) as $field => $applied ) {
		if ( ! cc_tools_can_comic( $comic ) ) {
			$failed = true;
			break;
		}
		$before = $journal['changes'][ $field ]['before'];
		$state  = cc_tools_snapshot( get_post( $comic->ID ) );
		if ( $state[ $field ] === $before ) {
			continue;
		}
		if ( $state[ $field ] !== $applied ) {
			/* translators: %s: CSV field name. */
			$journal['warnings'][] = sprintf( __( 'Rollback preserved a later edit to %s.', 'comic-calendar' ), $field );
			$failed                = true;
			continue;
		}
		try {
			cc_tools_apply_field( $comic, $field, $before, (int) $journal['attachment'] );
		} catch ( RuntimeException $error ) {
			$journal['warnings'][] = $error->getMessage();
			$failed                = true;
		}
	}
	cc_tools_row_save(
		$job,
		$row['line'],
		array(
			'status'  => $failed ? 'rollback_conflict' : 'restored',
			'journal' => $journal,
		)
	);
}

function cc_tools_batch( $job ) {
	global $wpdb;
	list( , $table ) = cc_tools_tables();
	$id              = (int) $job['id'];
	$phase           = $job['phase'];
	$settings        = $job['settings'];
	$stages          = array(
		'indexing'   => array( array( 'raw' ), 'previewing' ),
		'previewing' => array( array( 'indexed' ), 'preview' ),
		'running'    => array( array( 'planned', 'applying' ), 'complete' ),
		'rollback'   => array( array( 'applied', 'failed' ), 'rolled_back' ),
	);
	if ( ! isset( $stages[ $phase ] ) ) {
		return;
	}
	list( $statuses, $next ) = $stages[ $phase ];
	$limit                   = in_array( $phase, array( 'indexing', 'previewing' ), true ) ? 100 : 30;
	$rows                    = cc_tools_job_rows( $id, $statuses, $limit );
	$remaining               = count( $rows );
	$deadline                = microtime( true ) + 5;
	foreach ( $rows as $row ) {
		switch ( $phase ) {
			case 'indexing':
				$data  = cc_tools_mapped_row( $row, $settings );
				$comic = filter_var( ltrim( trim( $data['comic_id'] ), '0' ), FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
				cc_tools_row_save(
					$id,
					$row['line'],
					array(
						'comic_id' => $comic ?: 0,
						'status'   => 'indexed',
					)
				);
				break;
			case 'previewing':
				list( $status, $journal ) = cc_tools_plan( $id, $row, $settings );
				cc_tools_row_save(
					$id,
					$row['line'],
					array(
						'status'  => $status,
						'journal' => $journal,
					)
				);
				break;
			case 'running':
				if ( 'applying' === $row['status'] ) {
					$journal               = json_decode( $row['journal'], true );
					$journal['warnings'][] = __( 'A prior attempt was interrupted. Review the recorded fields and use rollback or a fresh preview.', 'comic-calendar' );
					$status                = 'failed';
				} elseif ( $row['excluded'] ) {
					$status  = 'skipped';
					$journal = json_decode( $row['journal'], true );
				} else {
					list( $status, $journal ) = cc_tools_apply_plan( $id, $row, $settings );
				}
				cc_tools_row_save(
					$id,
					$row['line'],
					array(
						'status'  => $status,
						'journal' => $journal,
					)
				);
				break;
			case 'rollback':
				cc_tools_rollback_row( $id, $row );
				break;
		}
		--$remaining;
		if ( microtime( true ) >= $deadline ) {
			break;
		}
	}
	if ( ! $remaining && count( $rows ) < $limit ) {
		if ( 'complete' === $next ) {
			$settings['totals'] = cc_tools_import_totals( $id );
			$wpdb->update( $table, array( 'source' => '' ), array( 'job_id' => $id ) );
		}
		if ( 'preview' === $next ) {
			$settings['proposals'] = cc_tools_preview_proposals( $id );
		}
		cc_tools_job_save( $id, $next, $settings );
	} else {
		cc_tools_job_save( $id, $phase, $settings );
	}
}

function cc_tools_preview_proposals( $job ) {
	$proposals = array();
	$offset    = 0;
	do {
		$rows = cc_tools_job_rows( $job, array( 'planned' ), 100, $offset );
		foreach ( $rows as $row ) {
			$journal = json_decode( $row['journal'], true );
			foreach ( $journal['changes'] as $field => $change ) {
				foreach ( $change['new'] as $key => $name ) {
					$proposals[ $key ] = array(
						'field' => $field,
						'name'  => $name,
					);
				}
			}
		}
		$batch_count = count( $rows );
		$offset     += $batch_count;
	} while ( 100 === $batch_count );
	return $proposals;
}

function cc_tools_import_totals( $job ) {
	$totals = array(
		'fields'  => 0,
		'removed' => 0,
		'created' => 0,
	);
	$offset = 0;
	do {
		$rows = cc_tools_job_rows( $job, array( 'applied', 'failed' ), 100, $offset );
		foreach ( $rows as $row ) {
			$journal            = json_decode( $row['journal'], true );
			$totals['created'] += array_sum( array_map( 'count', $journal['created'] ?? array() ) );
			foreach ( $journal['applied'] ?? array() as $field => $applied ) {
				++$totals['fields'];
				if ( is_array( $applied ) ) {
					$totals['removed'] += count( array_diff( $journal['changes'][ $field ]['before'], $applied ) );
				}
			}
		}
		$batch_count = count( $rows );
		$offset     += $batch_count;
	} while ( 100 === $batch_count );
	return $totals;
}
