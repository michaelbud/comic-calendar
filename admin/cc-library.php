<?php
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_init', function() {
    register_setting( 'cc_options_group', 'cc_library_options', array( 'sanitize_callback' => 'cc_library_sanitize' ) );
    add_settings_section( 'cc_library_section', __( 'Editorial Library', 'comic-calendar' ), '__return_false', 'cc_options_group' );
    add_settings_field( 'cc_library_fields', __( 'Library settings', 'comic-calendar' ), 'cc_library_settings_fields', 'cc_options_group', 'cc_library_section' );
} );

function cc_library_sanitize( $input ) {
    $input = is_array( $input ) ? $input : array();
    $out = array();
    foreach ( array( 'enabled', 'latest', 'gallery', 'calendar', 'dates', 'caption', 'missed' ) as $key ) $out[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
    if ( ! $out['latest'] && ! $out['gallery'] && ! $out['calendar'] ) $out['latest'] = 1;
    foreach ( array( 'masthead', 'subtitle', 'latest_label', 'gallery_label', 'calendar_label', 'star_label', 'picks_label' ) as $key ) if ( isset( $input[ $key ] ) ) $out[ $key ] = sanitize_text_field( $input[ $key ] );
    $out['default_view'] = isset( $input['default_view'] ) && in_array( $input['default_view'], array( 'latest','gallery','calendar' ), true ) ? $input['default_view'] : 'latest';
    $out['per_page'] = max( 1, min( 100, absint( $input['per_page'] ?? 24 ) ) );
    return $out;
}

function cc_library_settings_fields() {
    $s = cc_library_options();
    echo '<p>Existing calendar shortcodes stay in classic mode until the library is enabled. Explicit month and year shortcodes retain their original layout.</p>';
    foreach ( array( 'enabled' => 'Enable new library experience', 'latest' => 'Enable Latest Comic', 'gallery' => 'Enable Gallery', 'calendar' => 'Enable Calendar', 'dates' => 'Show gallery publication dates', 'caption' => 'Show separately stored captions', 'missed' => 'Show missed dates' ) as $key => $label ) {
        printf( '<p><label><input type="checkbox" name="cc_library_options[%s]" value="1" %s> %s</label></p>', esc_attr( $key ), checked( $s[ $key ], 1, false ), esc_html( $label ) );
    }
    echo '<p><label>Default view <select name="cc_library_options[default_view]">';
    foreach ( array( 'latest' => 'Latest Comic', 'gallery' => 'Gallery', 'calendar' => 'Calendar' ) as $key => $label ) printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $s['default_view'], $key, false ), esc_html( $label ) );
    echo '</select></label></p>';
    foreach ( array( 'masthead' => 'Optional masthead', 'subtitle' => 'Optional subtitle', 'latest_label' => 'Latest label', 'gallery_label' => 'Gallery label', 'calendar_label' => 'Calendar label', 'star_label' => 'Featured designation', 'picks_label' => 'Featured collection title' ) as $key => $label ) {
        printf( '<p><label>%s <input class="regular-text" name="cc_library_options[%s]" value="%s"></label></p>', esc_html( $label ), esc_attr( $key ), esc_attr( $s[ $key ] ) );
    }
    printf( '<p><label>Comics per gallery page <input type="number" min="1" max="100" name="cc_library_options[per_page]" value="%d"></label></p>', absint( $s['per_page'] ) );
}

add_action( 'add_meta_boxes', function() {
    add_meta_box( 'cc_library_metadata', __( 'Comic caption and transcript', 'comic-calendar' ), 'cc_library_metadata_fields', 'cc_comic', 'normal' );
} );
function cc_library_metadata_fields( $post ) {
    wp_nonce_field( 'cc_library_metadata_' . $post->ID, 'cc_library_nonce' );
    foreach ( array( 'cc_caption' => 'Caption or punchline (searchable even if hidden)', 'cc_transcript' => 'Transcript or accessible description (separate from image alt text)' ) as $key => $label ) {
        printf( '<p><label for="%1$s">%2$s</label><textarea class="widefat" rows="3" id="%1$s" name="%1$s">%3$s</textarea></p>', esc_attr( $key ), esc_html( $label ), esc_textarea( get_post_meta( $post->ID, $key, true ) ) );
    }
    echo '<p><label>Caption visibility <select name="cc_caption_visibility">';
    foreach ( array( 'inherit' => 'Inherit global setting', 'show' => 'Show', 'hide' => 'Hide' ) as $key => $label ) printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( get_post_meta( $post->ID, 'cc_caption_visibility', true ) ?: 'inherit', $key, false ), esc_html( $label ) );
    echo '</select></label></p>';
}
add_action( 'save_post_cc_comic', function( $id ) {
    if ( wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) || ! current_user_can( 'edit_post', $id ) || ! isset( $_POST['cc_library_nonce'] ) || ! is_string( $_POST['cc_library_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cc_library_nonce'] ) ), 'cc_library_metadata_' . $id ) ) return;
    foreach ( array( 'cc_caption','cc_transcript' ) as $key ) if ( isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ) update_post_meta( $id, $key, sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) );
    $visibility = isset( $_POST['cc_caption_visibility'] ) && is_string( $_POST['cc_caption_visibility'] ) ? sanitize_key( wp_unslash( $_POST['cc_caption_visibility'] ) ) : 'inherit';
    if ( in_array( $visibility, array( 'inherit','show','hide' ), true ) ) update_post_meta( $id, 'cc_caption_visibility', $visibility );
} );
