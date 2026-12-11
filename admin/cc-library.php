<?php
if ( ! defined( 'ABSPATH' ) ) exit;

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
