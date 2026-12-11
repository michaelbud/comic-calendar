<?php
/**
 * Native book editor fields.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function cc_book_fields() {
    return array(
        'cc_book_link'   => array( 'url', __( 'Purchase link', 'comic-calendar' ) ),
        'cc_book_button' => array( 'text', __( 'Purchase link label', 'comic-calendar' ) ),
        'cc_book_date'   => array( 'date', __( 'Book publication date', 'comic-calendar' ) ),
    );
}

add_action( 'add_meta_boxes_cc_book', function () {
    add_meta_box( 'cc_book_details', __( 'Book details', 'comic-calendar' ), 'cc_render_book_fields', 'cc_book', 'normal' );
} );

function cc_render_book_fields( WP_Post $post ) {
    wp_nonce_field( 'cc_book_details_' . $post->ID, 'cc_book_nonce' );
    echo '<p>' . esc_html__( 'Use the featured image for the cover, the editor for the short description, and Order to arrange titles within the books section.', 'comic-calendar' ) . '</p>';
    foreach ( cc_book_fields() as $key => $field ) {
        printf(
            '<p><label for="%1$s">%2$s</label><br><input class="widefat" id="%1$s" name="%1$s" type="%3$s" value="%4$s"></p>',
            esc_attr( $key ),
            esc_html( $field[1] ),
            esc_attr( $field[0] ),
            esc_attr( get_post_meta( $post->ID, $key, true ) )
        );
    }
}

add_action( 'save_post_cc_book', function ( $id ) {
    $nonce = isset( $_POST['cc_book_nonce'] ) && is_string( $_POST['cc_book_nonce'] )
        ? sanitize_text_field( wp_unslash( $_POST['cc_book_nonce'] ) ) : '';
    if ( wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) || ! current_user_can( 'edit_post', $id ) || ! wp_verify_nonce( $nonce, 'cc_book_details_' . $id ) ) {
        return;
    }

    foreach ( cc_book_fields() as $key => $field ) {
        if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
            continue;
        }
        $value = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
        if ( 'url' === $field[0] ) {
            $value = esc_url_raw( $value, array( 'http', 'https' ) );
        } elseif ( 'date' === $field[0] && $value ) {
            $date  = DateTimeImmutable::createFromFormat( '!Y-m-d', $value, wp_timezone() );
            $value = $date && $date->format( 'Y-m-d' ) === $value ? $value : '';
        }
        update_post_meta( $id, $key, $value );
    }
} );
