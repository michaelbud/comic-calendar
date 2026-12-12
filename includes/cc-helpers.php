<?php
/**
 * Comic URLs and shared public queries.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cc_get_page_id() {
	return (int) get_option( 'cc_comic_page_id', 0 );
}

function cc_get_page_url() {
	$id = cc_get_page_id();
	return ( $id ? get_permalink( $id ) : false ) ?: home_url( '/' );
}

function cc_get_calendar_title() {
	return get_option( 'cc_calendar_title', '' ) ?: __( 'COMIC CALENDAR', 'comic-calendar' );
}

function cc_get_comic_pretty_url( $comic_id, $base_url = null ) {
	$id = absint( $comic_id );
	if ( ! $base_url && ! cc_get_page_id() ) {
		return get_permalink( $id );
	}

	$base = $base_url ?: cc_get_page_url();
	if ( ! get_option( 'permalink_structure' ) || wp_parse_url( $base, PHP_URL_QUERY ) ) {
		return add_query_arg( 'cc_comic_id', $id, $base );
	}

	return trailingslashit( trailingslashit( $base ) . $id );
}

/** Return -1 for an explicitly invalid ID, and 0 when no ID was requested. */
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Public, read-only navigation arguments.
function cc_library_explicit_id() {
	$query_id = get_query_var( 'cc_comic_id', null );
	$raw      = $query_id;
	if ( null === $raw ) {
		foreach ( array( 'cc_comic_id', 'comic' ) as $key ) {
			if ( isset( $_GET[ $key ] ) ) {
				$raw = wp_unslash( $_GET[ $key ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Checked for an exact integer below.
				break;
			}
		}
	}
	if ( null === $raw ) {
		return 0;
	}
	if ( ( ! is_string( $raw ) && ! is_int( $raw ) ) || ! ctype_digit( (string) $raw ) ) {
		return -1;
	}
	$digits = ltrim( (string) $raw, '0' );
	$id     = (int) $digits;
	return $id > 0 && (string) $id === $digits ? $id : -1;
}

function cc_library_param( $key, $fallback = '' ) {
	return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] )
		? sanitize_text_field( wp_unslash( $_GET[ $key ] ) )
		: $fallback;
}
// phpcs:enable WordPress.Security.NonceVerification.Recommended

function cc_library_public( $id ) {
	if ( (int) $id <= 0 ) {
		return false;
	}
	$post = get_post( $id );
	return $post && 'cc_comic' === $post->post_type && 'publish' === $post->post_status && '' === $post->post_password;
}

function cc_library_query( $args = array() ) {
	return new WP_Query(
		array_merge(
			array(
				'posts_per_page'      => 1,
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
				'orderby'             => array(
					'date' => 'DESC',
					'ID'   => 'DESC',
				),
			),
			$args,
			array(
				'post_type'    => 'cc_comic',
				'post_status'  => 'publish',
				'has_password' => false,
			)
		)
	);
}

function cc_library_ids( $args = array() ) {
	return cc_library_query( array_merge( $args, array( 'fields' => 'ids' ) ) )->posts;
}

function cc_resolve_current_comic_id() {
	$explicit = cc_library_explicit_id();
	if ( $explicit ) {
		return cc_library_public( $explicit ) ? $explicit : null;
	}

	// Legacy month links still display the first comic in the requested month.
	$month = cc_calendar_month( cc_library_param( 'cc_month' ) );
	if ( $month ) {
		$ids = cc_library_ids(
			array(
				'orderby'    => array(
					'date' => 'ASC',
					'ID'   => 'ASC',
				),
				'date_query' => cc_calendar_date_query( (int) $month->format( 'Y' ), (int) $month->format( 'n' ) ),
			)
		);
		if ( $ids ) {
			return (int) $ids[0];
		}
	}

	$latest = cc_library_ids();
	return $latest ? (int) $latest[0] : null;
}

function cc_library_neighbor( $id, $previous, $with_artwork = false ) {
	global $wpdb;

	$post = get_post( $id );
	if ( ! $post || ! cc_library_public( $id ) ) {
		return 0;
	}

	$artwork = $with_artwork ? " AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} artwork
        INNER JOIN {$wpdb->posts} attachment ON attachment.ID = artwork.meta_value AND attachment.post_type = 'attachment'
        WHERE artwork.post_id = {$wpdb->posts}.ID AND artwork.meta_key = '_thumbnail_id'
        AND attachment.post_status <> 'trash' AND attachment.post_mime_type LIKE 'image/%%')" : '';
	if ( $previous ) {
		$sql = "SELECT ID FROM {$wpdb->posts}
            WHERE post_type = 'cc_comic' AND post_status = 'publish' AND post_password = '' $artwork
            AND (post_date < %s OR (post_date = %s AND ID < %d))
            ORDER BY post_date DESC, ID DESC LIMIT 1";
	} else {
		$sql = "SELECT ID FROM {$wpdb->posts}
            WHERE post_type = 'cc_comic' AND post_status = 'publish' AND post_password = '' $artwork
            AND (post_date > %s OR (post_date = %s AND ID > %d))
            ORDER BY post_date ASC, ID ASC LIMIT 1";
	}
	return (int) $wpdb->get_var( $wpdb->prepare( $sql, $post->post_date, $post->post_date, $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- Fixed SQL variants and a bounded live range query.
}

/** Choose a random offset for single picks, avoiding a random sort of the library. */
function cc_library_random_ids( $count = 1, $exclude = 0, $args = array() ) {
	$args['post__not_in'] = array_filter( array( absint( $exclude ) ) );
	if ( $count > 1 ) {
		return cc_library_ids(
			array_merge(
				$args,
				array(
					'posts_per_page' => $count,
					'orderby'        => 'rand',
				)
			)
		);
	}

	$initial = cc_library_query(
		array_merge(
			$args,
			array(
				'fields'        => 'ids',
				'no_found_rows' => false,
			)
		)
	);
	if ( $initial->found_posts <= 1 ) {
		return $initial->posts;
	}

	$offset = wp_rand( 0, $initial->found_posts - 1 );
	return $offset ? cc_library_ids( array_merge( $args, array( 'offset' => $offset ) ) ) : $initial->posts;
}

function cc_calendar_month( $raw ) {
	if ( ! is_string( $raw ) || ! preg_match( '/^(?:19[0-9]{2}|[2-9][0-9]{3})-(?:0[1-9]|1[0-2])$/D', $raw ) ) {
		return null;
	}
	return new DateTimeImmutable( $raw . '-01', wp_timezone() );
}

function cc_calendar_date_query( $year, $month = 0 ) {
	$from = new DateTimeImmutable( sprintf( '%04d-%02d-01', $year, $month ?: 1 ), wp_timezone() );
	$to   = $from->modify( $month ? '+1 month' : '+1 year' );
	return array(
		array(
			'after'     => $from->format( 'Y-m-d H:i:s' ),
			'before'    => $to->modify( '-1 second' )->format( 'Y-m-d H:i:s' ),
			'inclusive' => true,
		),
	);
}

/** Key local publication dates by day and prime post and featured metadata together. */
function cc_calendar_posts_by_day( $year, $month = 0, $collection_id = 0 ) {
	static $maps = array();
	$key         = $year . '-' . $month . '-' . $collection_id;
	if ( ! isset( $maps[ $key ] ) ) {
		$maps[ $key ] = array();
		$args = array(
			'posts_per_page'         => -1,
			'date_query'             => cc_calendar_date_query( $year, $month ),
			'update_post_term_cache' => false,
			'orderby'                => array(
				'date' => 'ASC',
				'ID'   => 'ASC',
			),
		);
		if ( $collection_id ) {
			$args['tax_query'] = array(
				array(
					'taxonomy'         => 'cc_collection',
					'field'            => 'term_id',
					'terms'            => $collection_id,
					'include_children' => false,
				),
			);
		}
		$query = cc_library_query( $args );
		foreach ( $query->posts as $post ) {
			$maps[ $key ][ substr( $post->post_date, 0, 10 ) ][] = $post;
		}
	}
	return $maps[ $key ];
}

function cc_library_random_url( $exclude ) {
	if ( cc_get_page_id() ) {
		return add_query_arg(
			array(
				'cc_random'  => 1,
				'cc_exclude' => absint( $exclude ),
			),
			cc_get_page_url()
		);
	}

	$ids = cc_library_random_ids( 1, $exclude );
	return $ids ? cc_get_comic_pretty_url( $ids[0] ) : '';
}

/** Query caches also depend on fields that editors can change without saving the post. */
function cc_invalidate_comic_metadata( $meta_id, $object_id, $key ) {
	if ( in_array( $key, array( 'cc_featured', 'cc_caption', 'cc_transcript', '_thumbnail_id' ), true ) && 'cc_comic' === get_post_type( $object_id ) ) {
		wp_cache_set( 'last_changed', microtime(), 'posts' );
		cc_purge_public_comic_pages( $object_id );
	}
}
add_action( 'added_post_meta', 'cc_invalidate_comic_metadata', 10, 3 );
add_action( 'updated_post_meta', 'cc_invalidate_comic_metadata', 10, 3 );
add_action( 'deleted_post_meta', 'cc_invalidate_comic_metadata', 10, 3 );

function cc_invalidate_collection_visibility( $meta_id, $term_id, $key ) {
	if ( 'cc_collection_visibility' === $key ) {
		wp_cache_set_terms_last_changed();
		wp_cache_set( 'last_changed', microtime(), 'posts' );
		cc_purge_public_comic_pages();
	}
}
add_action( 'added_term_meta', 'cc_invalidate_collection_visibility', 10, 3 );
add_action( 'updated_term_meta', 'cc_invalidate_collection_visibility', 10, 3 );
add_action( 'deleted_term_meta', 'cc_invalidate_collection_visibility', 10, 3 );
