<?php
/**
 * Curated collections use a private taxonomy and a public, visibility-checked Gallery route.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'init', function () {
    register_taxonomy(
        'cc_collection',
        'cc_comic',
        array(
            'label'             => __( 'Comic Collections', 'comic-calendar' ),
            'hierarchical'      => true,
            'public'            => false,
            'publicly_queryable' => false,
            'show_ui'           => true,
            'show_admin_column' => true,
            'show_in_rest'      => false,
            'rewrite'           => false,
            'query_var'         => false,
        )
    );
} );

function cc_collection_is_public( $term_id ) {
    return cc_library_options()['collections'] && 'published' === get_term_meta( $term_id, 'cc_collection_visibility', true );
}

function cc_collection_by_slug( $slug ) {
    if ( ! $slug || ! cc_library_options()['collections'] ) {
        return false;
    }
    $term = get_term_by( 'slug', $slug, 'cc_collection' );
    return $term && cc_collection_is_public( $term->term_id ) ? $term : false;
}

function cc_collection_url( $term ) {
    return cc_library_url( 'gallery', array( 'cc_collection' => $term->slug ) );
}

function cc_collection_sort_ids( $term ) {
    return $term ? array_values( array_filter( wp_parse_id_list( (array) get_term_meta( $term->term_id, 'cc_collection_order', true ) ) ) ) : array();
}

add_filter( 'posts_orderby', function ( $orderby, $query ) {
    $ids = $query->get( 'cc_collection_order' );
    if ( ! $ids ) {
        return $orderby;
    }
    global $wpdb;
    // IDs are cast individually before building the FIELD list.
    $list = implode( ',', array_map( 'absint', $ids ) );
    return "FIELD({$wpdb->posts}.ID, $list) = 0, FIELD({$wpdb->posts}.ID, $list), " . $orderby;
}, 10, 2 );

function cc_collection_intro( WP_Term $term ) {
    $cover = absint( get_term_meta( $term->term_id, 'cc_collection_cover', true ) );
    $html  = $cover ? cc_artwork_image( $cover, 'medium_large', array( 'loading' => 'lazy' ) ) : '';
    if ( $term->description ) {
        $html .= '<div>' . wp_kses_post( wpautop( $term->description ) ) . '</div>';
    }
    return $html ? '<div class="cc-collection-intro">' . $html . '</div>' : '';
}

function cc_collections_index( $base = '' ) {
    $options = cc_library_options();
    if ( ! $options['collections'] && ! $options['picks'] ) {
        return '';
    }

    $terms = $options['collections'] ? cc_public_terms( 'cc_collection' ) : array();
    usort( $terms, function ( $left, $right ) {
        $left_featured  = (int) get_term_meta( $left->term_id, 'cc_collection_featured', true );
        $right_featured = (int) get_term_meta( $right->term_id, 'cc_collection_featured', true );
        return ( $right_featured <=> $left_featured ) ?: strnatcasecmp( $left->name, $right->name );
    } );

    $picks = $options['picks'] && cc_library_ids( array( 'meta_key' => 'cc_featured', 'meta_value' => '1' ) );
    if ( ! $terms && ! $picks ) {
        return '';
    }

    ob_start();
    ?>
    <section class="cc-collection-index">
        <h3><?php esc_html_e( 'Collections', 'comic-calendar' ); ?></h3>
        <ul>
            <?php if ( $picks ) : ?>
                <li><a href="<?php echo esc_url( cc_library_url( 'gallery', array( 'cc_picks' => '1' ), $base ) ); ?>"><?php echo esc_html( $options['picks_label'] ); ?></a></li>
            <?php endif; ?>
            <?php foreach ( $terms as $term ) : ?>
                <li><a href="<?php echo esc_url( cc_library_url( 'gallery', array( 'cc_collection' => $term->slug ), $base ) ); ?>"><?php echo esc_html( $term->name ); ?></a></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php
    return ob_get_clean();
}

add_action( 'template_redirect', function () {
    $slug = cc_library_param( 'cc_collection' );
    if ( $slug && cc_is_display_page() && ! cc_library_explicit_id() && 'gallery' === cc_library_param( 'cc_view' ) && ! cc_collection_by_slug( sanitize_title( $slug ) ) ) {
        cc_set_comic_404();
    }
}, 1 );

add_shortcode( 'comic_collection', function ( $atts ) {
    $atts = (array) $atts;
    $term = cc_collection_by_slug( sanitize_title( $atts['slug'] ?? '' ) );
    if ( ! $term ) {
        return '';
    }
    $atts['collection'] = $term->slug;
    return cc_gallery_shortcode( $atts );
} );
