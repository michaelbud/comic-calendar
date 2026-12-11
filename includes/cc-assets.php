<?php
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'wp_enqueue_scripts', function() {
    $post = get_queried_object();
    $has_shortcode = false;
    if ( $post instanceof WP_Post ) foreach ( array( 'comic_calendar', 'comic_gallery', 'comic_latest', 'comic_editors_picks' ) as $tag ) if ( has_shortcode( $post->post_content, $tag ) ) $has_shortcode = true;
    if ( is_page( cc_get_page_id() ) || $has_shortcode || is_active_widget( false, false, 'cc_random_comic_widget', true ) ) {
        $css_path = CC_PLUGIN_PATH . 'assets/css/cc-public.css';
        $version  = file_exists( $css_path ) ? filemtime( $css_path ) : '2.0';

        wp_enqueue_style( 'cc-styles', CC_PLUGIN_URL . 'assets/css/cc-public.css', [], $version );
        wp_add_inline_style( 'cc-styles', cc_appearance_css() );
        $js_path = CC_PLUGIN_PATH . 'assets/js/cc-lightbox.js';
        wp_enqueue_script( 'cc-lightbox', CC_PLUGIN_URL . 'assets/js/cc-lightbox.js', [], file_exists( $js_path ) ? filemtime( $js_path ) : '2.5.0', true );
    }
});