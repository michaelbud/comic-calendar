<?php
/**
 * Invalidate affected public pages when editorial data changes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cc_purge_public_comic_pages( $id = 0, $withdrawn = false ) {
	static $purged = array();

	if ( ! cc_get_page_id() ) {
		return;
	}

	$urls = array( cc_get_page_url() );
	if ( $id ) {
		$url    = cc_get_comic_pretty_url( $id );
		$urls[] = $url;
		if ( $withdrawn && function_exists( 'wpsc_delete_withdrawn_post_cache' ) ) {
			wpsc_delete_withdrawn_post_cache( $id, $url );
			wpsc_delete_withdrawn_post_cache( cc_get_page_id(), $urls[0] );
		}
	}

	$fresh = array();
	foreach ( $urls as $url ) {
		if ( isset( $purged[ $url ] ) ) {
			continue;
		}
		if ( function_exists( 'wpsc_delete_url_cache' ) ) {
			wpsc_delete_url_cache( $url );
		}
		$purged[ $url ] = true;
		$fresh[]        = $url;
	}

	if ( $fresh ) {
		/**
		 * Gives other page caches the URLs changed by an editorial update.
		 *
		 * @param string[] $fresh Affected canonical URLs.
		 * @param int      $id    Changed comic ID, or zero for a library-wide change.
		 */
		do_action( 'cc_public_urls_changed', $fresh, $id );
	}
}

add_action(
	'wp_after_insert_post',
	function ( $id, $post, $update, $before ) {
		if ( 'cc_comic' === $post->post_type && ( 'publish' === $post->post_status || ( $before && 'publish' === $before->post_status ) ) ) {
			cc_purge_public_comic_pages( $id, ! cc_library_public( $id ) );
		} elseif ( 'cc_comic' === $post->post_type && cc_library_options()['calendar_scheduled']
			&& ( 'future' === $post->post_status || ( $before && 'future' === $before->post_status ) ) ) {
			cc_purge_public_comic_pages();
		} elseif ( 'cc_book' === $post->post_type && cc_library_options()['books'] ) {
			cc_purge_public_comic_pages();
		}
	},
	10,
	4
);

add_action(
	'before_delete_post',
	function ( $id, $post ) {
		if ( 'cc_comic' === $post->post_type ) {
			cc_purge_public_comic_pages( $id, true );
		} elseif ( 'cc_book' === $post->post_type && cc_library_options()['books'] ) {
			cc_purge_public_comic_pages();
		}
	},
	10,
	2
);

add_action(
	'set_object_terms',
	function ( $id, $terms, $term_taxonomy_ids, $taxonomy ) {
		if ( in_array( $taxonomy, array( 'cc_category', 'cc_tag', 'cc_collection' ), true ) && 'cc_comic' === get_post_type( $id ) ) {
			cc_purge_public_comic_pages( $id );
		}
	},
	10,
	4
);

function cc_purge_term_pages( $term_id, $term_taxonomy_id, $taxonomy ) {
	if ( in_array( $taxonomy, array( 'cc_category', 'cc_tag', 'cc_collection' ), true ) ) {
		cc_purge_public_comic_pages();
	}
}
add_action( 'edited_term', 'cc_purge_term_pages', 10, 3 );
add_action( 'delete_term', 'cc_purge_term_pages', 10, 3 );

foreach ( array( 'cc_library_options', 'cc_appearance', 'cc_calendar_title' ) as $cc_setting ) {
	add_action(
		'update_option_' . $cc_setting,
		function () {
			cc_purge_public_comic_pages();
		}
	);
}
unset( $cc_setting );
