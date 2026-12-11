<?php
/**
 * Register assets early and enqueue scripts only for rendered components.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function cc_register_assets() {
    $css = 'assets/css/cc-public.css';
    wp_register_style( 'cc-styles', CC_PLUGIN_URL . $css, array(), filemtime( CC_PLUGIN_PATH . $css ) );
    wp_add_inline_style( 'cc-styles', cc_appearance_css() );

    $lightbox = 'assets/js/cc-lightbox.js';
    wp_register_script( 'cc-lightbox', CC_PLUGIN_URL . $lightbox, array(), filemtime( CC_PLUGIN_PATH . $lightbox ), true );
    wp_localize_script( 'cc-lightbox', 'ccLightboxText', array(
        'dialog'   => __( 'Enlarged comic', 'comic-calendar' ),
        'close'    => __( 'Close enlarged comic', 'comic-calendar' ),
        'previous' => __( 'Previous comic', 'comic-calendar' ),
        'next'     => __( 'Next comic', 'comic-calendar' ),
        'view'     => __( 'View comic page', 'comic-calendar' ),
        'error'    => __( 'The next artwork could not be loaded.', 'comic-calendar' ),
    ) );

    $interactions = 'assets/js/cc-interactions.js';
    wp_register_script( 'cc-interactions', CC_PLUGIN_URL . $interactions, array(), filemtime( CC_PLUGIN_PATH . $interactions ), true );
    wp_localize_script( 'cc-interactions', 'ccInteractionText', array(
        'copied'       => __( 'Comic link copied.', 'comic-calendar' ),
        'copyManually' => __( 'Copy the selected comic link.', 'comic-calendar' ),
        'shareError'   => __( 'The share menu could not be opened.', 'comic-calendar' ),
        'thanks'       => __( 'Thanks for letting us know you laughed.', 'comic-calendar' ),
        'voteError'    => __( 'Appreciation could not be saved. Try again.', 'comic-calendar' ),
    ) );
}
add_action( 'init', 'cc_register_assets' );

function cc_enqueue_interactions() {
    wp_enqueue_script( 'cc-interactions' );
}

function cc_public_shortcodes() {
    return array(
        'comic_calendar', 'comic_gallery', 'comic_latest', 'comic_editors_picks', 'comic_collection',
        'comic_random', 'comic_from_archives', 'comic_reader_favorites', 'comic_books',
    );
}

add_action( 'wp_enqueue_scripts', function () {
    if ( cc_is_display_page() || is_active_widget( false, false, 'cc_random_comic_widget', true ) ) {
        wp_enqueue_style( 'cc-styles' );
        return;
    }
    $post = get_queried_object();
    if ( $post instanceof WP_Post ) {
        foreach ( cc_public_shortcodes() as $tag ) {
            if ( has_shortcode( $post->post_content, $tag ) ) {
                wp_enqueue_style( 'cc-styles' );
                return;
            }
        }
    }
} );

add_filter( 'do_shortcode_tag', function ( $output, $tag ) {
    if ( $output && in_array( $tag, cc_public_shortcodes(), true ) ) {
        wp_enqueue_style( 'cc-styles' );
    }
    return $output;
}, 10, 2 );
