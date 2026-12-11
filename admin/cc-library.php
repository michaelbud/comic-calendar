<?php
/**
 * Comic metadata, post-list columns and filters.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'add_meta_boxes_cc_comic', function () {
    add_meta_box( 'cc_library_metadata', __( 'Caption, transcript and attribution', 'comic-calendar' ), 'cc_library_metadata_fields', 'cc_comic', 'normal' );
} );

function cc_library_metadata_fields( WP_Post $post ) {
    wp_nonce_field( 'cc_library_metadata_' . $post->ID, 'cc_library_nonce' );
    $fields = array(
        'cc_caption' => array(
            __( 'Caption or punchline', 'comic-calendar' ),
            __( 'Enter the wording embedded in the artwork. Readers can find this text in search even if you hide the caption.', 'comic-calendar' ),
        ),
        'cc_transcript' => array(
            __( 'Comic transcript', 'comic-calendar' ),
            __( 'Describe the action and reproduce dialogue in reading order. Set concise image alternative text in the Media Library. Use the excerpt or post body for editorial context.', 'comic-calendar' ),
        ),
    );
    foreach ( $fields as $key => $field ) {
        printf(
            '<p><label for="%1$s">%2$s</label><textarea class="widefat" rows="3" id="%1$s" name="%1$s" aria-describedby="%1$s-hint">%3$s</textarea><span id="%1$s-hint" class="description">%4$s</span></p>',
            esc_attr( $key ),
            esc_html( $field[0] ),
            esc_textarea( get_post_meta( $post->ID, $key, true ) ),
            esc_html( $field[1] )
        );
    }
    $labels = array(
        'inherit' => __( 'Inherit the global setting', 'comic-calendar' ),
        'show'    => __( 'Show the caption', 'comic-calendar' ),
        'hide'    => __( 'Hide the caption', 'comic-calendar' ),
    );
    $visibility = get_post_meta( $post->ID, 'cc_caption_visibility', true ) ?: 'inherit';
    ?>
    <p>
        <label for="cc_caption_visibility"><?php esc_html_e( 'Caption visibility', 'comic-calendar' ); ?></label>
        <select id="cc_caption_visibility" name="cc_caption_visibility">
            <?php foreach ( $labels as $key => $label ) : ?>
                <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $visibility, $key ); ?>><?php echo esc_html( $label ); ?></option>
            <?php endforeach; ?>
        </select>
    </p>
    <p>
        <label for="cc_author"><?php esc_html_e( 'Comic author attribution', 'comic-calendar' ); ?></label><br>
        <input id="cc_author" name="cc_author" class="widefat" value="<?php echo esc_attr( get_post_meta( $post->ID, 'cc_author', true ) ); ?>">
        <span class="description"><?php esc_html_e( 'Leave blank to use the default attribution in Comics → Settings.', 'comic-calendar' ); ?></span>
    </p>
    <?php
}

add_action( 'save_post_cc_comic', function ( $id ) {
    $nonce = isset( $_POST['cc_library_nonce'] ) && is_string( $_POST['cc_library_nonce'] )
        ? sanitize_text_field( wp_unslash( $_POST['cc_library_nonce'] ) )
        : '';
    if ( wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) || ! current_user_can( 'edit_post', $id ) || ! wp_verify_nonce( $nonce, 'cc_library_metadata_' . $id ) ) {
        return;
    }
    foreach ( array( 'cc_caption', 'cc_transcript', 'cc_author', 'cc_caption_visibility' ) as $key ) {
        if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
            continue;
        }
        $raw = wp_unslash( $_POST[ $key ] );
        if ( 'cc_caption_visibility' === $key ) {
            $value = in_array( $raw, array( 'inherit', 'show', 'hide' ), true ) ? $raw : 'inherit';
        } elseif ( 'cc_author' === $key ) {
            $value = sanitize_text_field( $raw );
        } else {
            $value = sanitize_textarea_field( $raw );
        }
        update_post_meta( $id, $key, $value );
    }
} );

add_filter( 'manage_cc_comic_posts_columns', function ( $columns ) {
    $columns['cc_artwork'] = __( 'Artwork', 'comic-calendar' );
    $columns['cc_caption_available'] = __( 'Caption', 'comic-calendar' );
    if ( cc_library_options()['favorites'] ) {
        $columns['cc_appreciation'] = __( 'Appreciations', 'comic-calendar' );
    }
    return $columns;
} );

add_action( 'manage_cc_comic_posts_custom_column', function ( $column, $id ) {
    switch ( $column ) {
        case 'cc_artwork':
            echo cc_library_image( $id, 'medium' );
            break;
        case 'cc_caption_available':
            echo esc_html( get_post_meta( $id, 'cc_caption', true ) ? __( 'Available', 'comic-calendar' ) : __( '—', 'comic-calendar' ) );
            break;
        case 'cc_appreciation':
            echo esc_html( number_format_i18n( cc_appreciation_total( $id ) ) );
            break;
    }
}, 10, 2 );

add_action( 'admin_head-edit.php', function () {
    if ( 'edit-cc_comic' === get_current_screen()->id ) {
        echo '<style>.post-type-cc_comic .column-cc_artwork{width:80px}.post-type-cc_comic .column-cc_artwork img{max-width:80px;height:auto;vertical-align:middle}</style>';
    }
} );

add_filter( 'manage_edit-cc_comic_sortable_columns', function ( $columns ) {
    if ( cc_library_options()['favorites'] ) {
        $columns['cc_appreciation'] = 'cc_appreciation';
    }
    return $columns;
} );

function cc_comic_admin_filters() {
    return array(
        'cc_category'   => __( 'All comic categories', 'comic-calendar' ),
        'cc_tag'        => __( 'All comic tags', 'comic-calendar' ),
        'cc_collection' => __( 'All comic collections', 'comic-calendar' ),
    );
}

add_action( 'restrict_manage_posts', function ( $post_type, $which ) {
    if ( 'cc_comic' !== $post_type || 'top' !== $which ) {
        return;
    }

    foreach ( cc_comic_admin_filters() as $taxonomy => $label ) {
        $name = 'cc_admin_' . $taxonomy;
        echo '<label class="screen-reader-text" for="' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label>';
        wp_dropdown_categories(
            array(
                'taxonomy'        => $taxonomy, 'name' => $name, 'id' => $name,
                'show_option_all' => $label, 'hide_empty' => false, 'hierarchical' => is_taxonomy_hierarchical( $taxonomy ),
                'selected'        => absint( cc_library_param( $name ) ),
            )
        );
    }
    ?>
    <label class="screen-reader-text" for="cc_admin_star"><?php esc_html_e( 'Featured status', 'comic-calendar' ); ?></label>
    <select id="cc_admin_star" name="cc_admin_star">
        <option value=""><?php esc_html_e( 'Any featured status', 'comic-calendar' ); ?></option>
        <option value="yes" <?php selected( cc_library_param( 'cc_admin_star' ), 'yes' ); ?>><?php esc_html_e( 'Featured', 'comic-calendar' ); ?></option>
        <option value="no" <?php selected( cc_library_param( 'cc_admin_star' ), 'no' ); ?>><?php esc_html_e( 'Unfeatured', 'comic-calendar' ); ?></option>
    </select>
    <?php
}, 10, 2 );

add_action( 'pre_get_posts', function ( $query ) {
    if ( ! is_admin() || ! $query->is_main_query() || 'cc_comic' !== $query->get( 'post_type' ) ) {
        return;
    }

    $tax_query = (array) $query->get( 'tax_query', array() );
    foreach ( array_keys( cc_comic_admin_filters() ) as $taxonomy ) {
        $term_id = absint( cc_library_param( 'cc_admin_' . $taxonomy ) );
        if ( $term_id ) {
            $tax_query[] = array( 'taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => $term_id );
        }
    }
    $query->set( 'tax_query', $tax_query );

    $star = cc_library_param( 'cc_admin_star' );
    if ( in_array( $star, array( 'yes', 'no' ), true ) ) {
        $meta = (array) $query->get( 'meta_query', array() );
        $meta[] = 'yes' === $star
            ? array( 'key' => 'cc_featured', 'value' => '1' )
            : array(
                'relation' => 'OR',
                array( 'key' => 'cc_featured', 'compare' => 'NOT EXISTS' ),
                array( 'key' => 'cc_featured', 'value' => '1', 'compare' => '!=' ),
            );
        $query->set( 'meta_query', $meta );
    }
    if ( 'cc_appreciation' === $query->get( 'orderby' ) && cc_library_options()['favorites'] ) {
        $query->set( 'cc_order_by_favorites', 'ASC' === strtoupper( (string) $query->get( 'order' ) ) ? 'asc' : 'desc' );
        $query->set( 'orderby', array( 'date' => 'DESC', 'ID' => 'DESC' ) );
        $query->set( 'cache_results', false );
    }
} );
