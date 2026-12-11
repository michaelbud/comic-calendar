<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function cc_add_featured_metabox() {
    add_meta_box(
        'cc_featured_comic',
        esc_html__( 'Star Comic', 'comic-calendar' ),
        'cc_render_featured_metabox',
        'cc_comic',
        'side'
    );
}
add_action( 'add_meta_boxes', 'cc_add_featured_metabox' );

function cc_render_featured_metabox( $post ) {
    $is_featured = get_post_meta( $post->ID, 'cc_featured', true );
    wp_nonce_field( 'cc_featured_save_' . $post->ID, 'cc_featured_nonce' );
    ?>
    <p>
        <label for="cc_featured">
            <input type="checkbox" name="cc_featured" id="cc_featured" value="1" <?php checked( $is_featured, '1' ); ?> />
            <?php esc_html_e( 'Mark this comic as featured', 'comic-calendar' ); ?>
        </label>
    </p>
    <p class="description"><?php esc_html_e( 'Featured comics can be highlighted in the widget.', 'comic-calendar' ); ?></p>
    <?php
}

function cc_save_featured_metabox( $post_id ) {
    $nonce = isset( $_POST['cc_featured_nonce'] ) && is_string( $_POST['cc_featured_nonce'] )
        ? sanitize_text_field( wp_unslash( $_POST['cc_featured_nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'cc_featured_save_' . $post_id ) ) {
        return;
    }

    if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    cc_set_comic_featured( $post_id, isset( $_POST['cc_featured'] ) && '1' === $_POST['cc_featured'] );
}

function cc_set_comic_featured( $id, $featured ) {
    if ( $featured ) {
        update_post_meta( $id, 'cc_featured', '1' );
    } else {
        delete_post_meta( $id, 'cc_featured' );
    }
}
add_action( 'save_post_cc_comic', 'cc_save_featured_metabox' );

function cc_add_featured_column( $columns ) {

    // Keep all existing columns in order
    $new_columns = $columns;

    // Append your custom column at the end
    $new_columns['cc_featured'] = esc_html__( 'Star', 'comic-calendar' );

    return $new_columns;
}
add_filter( 'manage_cc_comic_posts_columns', 'cc_add_featured_column' );

function cc_render_featured_column( $column, $post_id ) {
    if ( 'cc_featured' !== $column ) {
        return;
    }

    $is_featured = get_post_meta( $post_id, 'cc_featured', true ) === '1';
    $icon_class  = $is_featured ? 'dashicons-star-filled' : 'dashicons-star-empty';
    $sr_text     = __( 'Featured comic', 'comic-calendar' );

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        echo $is_featured ? '<span class="dashicons dashicons-star-filled" role="img" aria-label="' . esc_attr( $sr_text ) . '"></span>' : '—';
        return;
    }

    printf(
        '<button type="button" class="button-link cc-featured-toggle" data-post="%1$d" data-featured="%2$d" aria-pressed="%5$s">'
        . '<span class="dashicons %3$s" aria-hidden="true"></span>'
        . '<span class="screen-reader-text">%4$s</span>'
        . '</button>',
        absint( $post_id ),
        $is_featured ? 1 : 0,
        esc_attr( $icon_class ),
        esc_html( $sr_text ),
        $is_featured ? 'true' : 'false'
    );
}
add_action( 'manage_cc_comic_posts_custom_column', 'cc_render_featured_column', 10, 2 );

function cc_enqueue_featured_column_assets( $hook ) {
    global $typenow;

    if ( 'edit.php' !== $hook || 'cc_comic' !== $typenow ) {
        return;
    }

    wp_enqueue_style( 'dashicons' );

    $script_path = CC_PLUGIN_PATH . 'admin/cc-featured.js';
    $version     = file_exists( $script_path ) ? filemtime( $script_path ) : '1.0';

    wp_enqueue_script(
        'cc-featured-admin',
        CC_PLUGIN_URL . 'admin/cc-featured.js',
        array( 'jquery' ),
        $version,
        true
    );

    wp_localize_script(
        'cc-featured-admin',
        'ccFeatured',
        array(
            'nonce' => wp_create_nonce( 'cc_toggle_featured' ),
            'error' => __( 'Unable to update featured status.', 'comic-calendar' ),
        )
    );
}
add_action( 'admin_enqueue_scripts', 'cc_enqueue_featured_column_assets' );

function cc_handle_toggle_featured_ajax() {
    if ( ! current_user_can( 'edit_posts' ) ) {
        wp_send_json_error( array( 'message' => esc_html__( 'You do not have permission to update this comic.', 'comic-calendar' ) ) );
    }

    $nonce = isset( $_POST['nonce'] ) && is_string( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';

    if ( ! wp_verify_nonce( $nonce, 'cc_toggle_featured' ) ) {
        wp_send_json_error( array( 'message' => esc_html__( 'Invalid request. Please refresh and try again.', 'comic-calendar' ) ) );
    }

    $post_id = isset( $_POST['postId'] ) && is_scalar( $_POST['postId'] ) ? absint( $_POST['postId'] ) : 0;

    if ( ! $post_id || 'cc_comic' !== get_post_type( $post_id ) ) {
        wp_send_json_error( array( 'message' => esc_html__( 'Invalid comic.', 'comic-calendar' ) ) );
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        wp_send_json_error( array( 'message' => esc_html__( 'You do not have permission to update this comic.', 'comic-calendar' ) ), 403 );
    }
    $featured = isset( $_POST['featured'] ) && is_string( $_POST['featured'] )
        ? '1' === $_POST['featured'] : '1' !== get_post_meta( $post_id, 'cc_featured', true );
    cc_set_comic_featured( $post_id, $featured );

    wp_send_json_success( array( 'featured' => $featured ? 1 : 0 ) );
}
add_action( 'wp_ajax_cc_toggle_featured', 'cc_handle_toggle_featured_ajax' );

add_filter( 'bulk_actions-edit-cc_comic', function ( $actions ) {
    $actions['cc_mark_featured'] = __( 'Mark as featured', 'comic-calendar' );
    $actions['cc_unmark_featured'] = __( 'Remove featured status', 'comic-calendar' );
    return $actions;
} );

add_filter( 'handle_bulk_actions-edit-cc_comic', function ( $location, $action, $ids ) {
    if ( ! in_array( $action, array( 'cc_mark_featured', 'cc_unmark_featured' ), true ) ) {
        return $location;
    }

    $updated  = 0;
    $featured = 'cc_mark_featured' === $action;
    foreach ( wp_parse_id_list( $ids ) as $id ) {
        if ( 'cc_comic' === get_post_type( $id ) && current_user_can( 'edit_post', $id ) ) {
            cc_set_comic_featured( $id, $featured );
            ++$updated;
        }
    }
    return add_query_arg( 'cc_featured_updated', $updated, $location );
}, 10, 3 );

add_action( 'admin_notices', function () {
    $screen = get_current_screen();
    $count  = cc_library_param( 'cc_featured_updated', null );
    if ( ! $screen || 'edit-cc_comic' !== $screen->id || null === $count ) {
        return;
    }
    $count = absint( $count );
    echo '<div class="notice notice-success is-dismissible"><p>';
    /* translators: %s: number of comics updated. */
    printf( esc_html( _n( 'Featured status updated for %s comic.', 'Featured status updated for %s comics.', $count, 'comic-calendar' ) ), esc_html( number_format_i18n( $count ) ) );
    echo '</p></div>';
} );
