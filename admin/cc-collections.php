<?php
/**
 * Collection term fields.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function cc_collection_admin_fields( $term = null ) {
    $term_id = $term instanceof WP_Term ? $term->term_id : 0;
    $status  = $term_id ? get_term_meta( $term_id, 'cc_collection_visibility', true ) : 'hidden';
    $cover   = $term_id ? get_term_meta( $term_id, 'cc_collection_cover', true ) : 0;
    $star    = $term_id ? get_term_meta( $term_id, 'cc_collection_featured', true ) : 0;
    $order   = $term_id ? implode( ', ', cc_collection_sort_ids( $term ) ) : '';
    wp_nonce_field( 'cc_collection_save_' . $term_id, 'cc_collection_nonce' );

    $fields = array(
        'visibility' => __( 'Public visibility', 'comic-calendar' ),
        'cover'      => __( 'Cover image', 'comic-calendar' ),
        'featured'   => __( 'Feature this collection', 'comic-calendar' ),
        'order'      => __( 'Custom comic order', 'comic-calendar' ),
    );
    foreach ( $fields as $key => $label ) {
        echo $term_id ? '<tr class="form-field"><th scope="row">' : '<div class="form-field">';
        echo '<label for="cc-collection-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>';
        if ( $term_id ) {
            echo '</th><td>';
        }
        switch ( $key ) {
            case 'visibility':
                ?>
                <select id="cc-collection-visibility" name="cc_collection_visibility">
                    <option value="hidden" <?php selected( $status, 'hidden' ); ?>><?php esc_html_e( 'Hidden', 'comic-calendar' ); ?></option>
                    <option value="published" <?php selected( $status, 'published' ); ?>><?php esc_html_e( 'Published', 'comic-calendar' ); ?></option>
                </select>
                <p class="description"><?php esc_html_e( 'Publishing a collection makes it eligible to appear in the Gallery once curated collections are enabled.', 'comic-calendar' ); ?></p>
                <?php
                break;
            case 'cover':
                cc_admin_media_field( 'cc_collection_cover', 'cc-collection-cover', $cover );
                break;
            case 'featured':
                ?>
                <input id="cc-collection-featured" name="cc_collection_featured" type="checkbox" value="1" <?php checked( $star, 1 ); ?>>
                <p class="description"><?php esc_html_e( 'Featured collections appear first in the collection index.', 'comic-calendar' ); ?></p>
                <?php
                break;
            case 'order':
                ?>
                <input id="cc-collection-order" name="cc_collection_order" type="text" value="<?php echo esc_attr( $order ); ?>">
                <p class="description"><?php esc_html_e( 'Enter comma-separated comic IDs in reading order. Only assigned comics are shown. Unlisted comics follow in reverse publication order.', 'comic-calendar' ); ?></p>
                <?php
                break;
        }
        echo $term_id ? '</td></tr>' : '</div>';
    }
    if ( $term_id && cc_collection_is_public( $term_id ) ) {
        printf(
            '<tr><th scope="row">%s</th><td><a href="%s">%s</a></td></tr>',
            esc_html__( 'Collection URL', 'comic-calendar' ),
            esc_url( cc_collection_url( $term ) ),
            esc_html__( 'View collection', 'comic-calendar' )
        );
    }
}
add_action( 'cc_collection_add_form_fields', 'cc_collection_admin_fields' );
add_action( 'cc_collection_edit_form_fields', 'cc_collection_admin_fields' );

function cc_admin_media_field( $name, $id, $value ) {
    ?>
    <span class="cc-admin-media">
        <input id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" type="number" min="0" value="<?php echo esc_attr( absint( $value ) ?: '' ); ?>" aria-describedby="<?php echo esc_attr( $id . '-hint' ); ?>">
        <button type="button" class="button cc-admin-select-image"><?php esc_html_e( 'Choose image', 'comic-calendar' ); ?></button>
    </span>
    <p class="description" id="<?php echo esc_attr( $id . '-hint' ); ?>"><?php esc_html_e( 'Choose an image from the Media Library or enter its attachment ID. Clear the ID to remove the image.', 'comic-calendar' ); ?></p>
    <?php
}

add_action( 'admin_enqueue_scripts', function () {
    $screen = get_current_screen();
    $is_content_tab = 'cc-settings' === cc_library_param( 'page' ) && 'content' === cc_library_param( 'tab' );
    if ( ! $screen || ( 'cc_collection' !== $screen->taxonomy && ! $is_content_tab ) ) {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_script( 'cc-admin-media', CC_PLUGIN_URL . 'admin/cc-media.js', array( 'media-editor' ), filemtime( CC_PLUGIN_PATH . 'admin/cc-media.js' ), true );
} );

function cc_collection_save_fields( $id, $existing_id ) {
    $taxonomy = get_taxonomy( 'cc_collection' );
    $nonce    = isset( $_POST['cc_collection_nonce'] ) && is_string( $_POST['cc_collection_nonce'] )
        ? sanitize_text_field( wp_unslash( $_POST['cc_collection_nonce'] ) )
        : '';
    if ( ! $taxonomy || ! current_user_can( $taxonomy->cap->edit_terms ) || ! wp_verify_nonce( $nonce, 'cc_collection_save_' . $existing_id ) ) {
        return;
    }

    $status = isset( $_POST['cc_collection_visibility'] ) && 'published' === $_POST['cc_collection_visibility'] ? 'published' : 'hidden';
    $cover  = isset( $_POST['cc_collection_cover'] ) && is_scalar( $_POST['cc_collection_cover'] ) ? absint( $_POST['cc_collection_cover'] ) : 0;
    $order  = isset( $_POST['cc_collection_order'] ) && is_string( $_POST['cc_collection_order'] ) ? wp_parse_id_list( wp_unslash( $_POST['cc_collection_order'] ) ) : array();

    update_term_meta( $id, 'cc_collection_visibility', $status );
    update_term_meta( $id, 'cc_collection_cover', wp_attachment_is_image( $cover ) ? $cover : 0 );
    update_term_meta( $id, 'cc_collection_featured', empty( $_POST['cc_collection_featured'] ) ? 0 : 1 );
    update_term_meta( $id, 'cc_collection_order', array_slice( $order, 0, 1000 ) );
}
add_action( 'created_cc_collection', function ( $id ) { cc_collection_save_fields( $id, 0 ); } );
add_action( 'edited_cc_collection', function ( $id ) { cc_collection_save_fields( $id, $id ); } );

add_filter( 'manage_edit-cc_collection_columns', function ( $columns ) {
    $columns['cc_visibility'] = __( 'Visibility', 'comic-calendar' );
    return $columns;
} );
add_filter( 'manage_cc_collection_custom_column', function ( $value, $column, $id ) {
    if ( 'cc_visibility' !== $column ) {
        return $value;
    }
    return 'published' === get_term_meta( $id, 'cc_collection_visibility', true )
        ? esc_html__( 'Published', 'comic-calendar' )
        : esc_html__( 'Hidden', 'comic-calendar' );
}, 10, 3 );
