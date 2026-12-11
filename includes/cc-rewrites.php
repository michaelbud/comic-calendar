<?php
/**
 * Routes for the configured comic page and legacy comic links.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function cc_register_rewrites() {
    add_rewrite_tag( '%cc_comic_id%', '([0-9]+)' );

    $page_id = cc_get_page_id();
    $path    = $page_id ? get_page_uri( $page_id ) : '';
    if ( $path ) {
        add_rewrite_rule(
            '^' . preg_quote( $path, '#' ) . '/([0-9]+)/?$',
            'index.php?page_id=' . $page_id . '&cc_comic_id=$matches[1]',
            'top'
        );
    }
}
add_action( 'init', 'cc_register_rewrites' );

function cc_is_display_page() {
    $page_id = cc_get_page_id();
    return $page_id > 0 && ( is_page( $page_id ) || $page_id === (int) get_query_var( 'page_id' ) );
}

function cc_set_comic_404() {
    global $wp_query;
    $wp_query->set_404();
    status_header( 404 );
    nocache_headers();
}

add_action( 'template_redirect', function () {
    if ( cc_is_display_page() ) {
        $id = cc_library_explicit_id();
        if ( $id && ! cc_library_public( $id ) ) {
            cc_set_comic_404();
            return;
        }
        if ( ! $id && '1' === cc_library_param( 'cc_random' ) ) {
            $exclude = absint( cc_library_param( 'cc_exclude' ) );
            $ids     = cc_library_random_ids( 1, $exclude );
            nocache_headers();
            wp_safe_redirect( $ids ? cc_get_comic_pretty_url( $ids[0] ) : cc_get_page_url(), 302 );
            exit;
        }
        return;
    }

    if ( is_singular( 'cc_comic' ) && cc_get_page_id() && cc_library_public( get_queried_object_id() ) ) {
        wp_safe_redirect( cc_get_comic_pretty_url( get_queried_object_id() ), 301 );
        exit;
    }
}, 0 );

add_filter( 'redirect_canonical', function ( $redirect ) {
    return cc_is_display_page() && cc_library_explicit_id() ? false : $redirect;
} );

add_filter( 'get_sample_permalink', function ( $permalink, $post_id, $title, $name, $post ) {
    if ( $post && 'cc_comic' === $post->post_type && cc_get_page_id() && cc_library_public( $post_id ) ) {
        return array( cc_get_comic_pretty_url( $post_id ), $post->post_name );
    }
    return $permalink;
}, 10, 5 );

add_filter( 'post_type_link', function ( $link, $post ) {
    if ( 'cc_comic' === $post->post_type && cc_get_page_id() && cc_library_public( $post->ID ) ) {
        return cc_get_comic_pretty_url( $post->ID );
    }
    return $link;
}, 10, 2 );

add_action( 'pre_get_posts', function ( $query ) {
    if ( ! is_admin() && $query->is_main_query() && $query->is_post_type_archive( 'cc_comic' ) ) {
        $query->set( 'has_password', false );
    }
} );

add_filter( 'posts_where', function ( $where, $query ) {
    if ( ! is_admin() && $query->is_main_query() && $query->is_search() ) {
        global $wpdb;
        $where .= " AND ({$wpdb->posts}.post_type <> 'cc_comic' OR ({$wpdb->posts}.post_status = 'publish' AND {$wpdb->posts}.post_password = ''))";
    }
    return $where;
}, 10, 2 );

add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $post_type ) {
    if ( 'cc_comic' === $post_type ) {
        $args['has_password'] = false;
    }
    return $args;
}, 10, 2 );
