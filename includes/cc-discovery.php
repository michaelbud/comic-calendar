<?php
/**
 * Archive rotation, related comics and discovery components.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function cc_discovery_slugs( $value ) {
    return array_values( array_filter( array_unique( array_map( 'sanitize_title', explode( ',', $value ) ) ) ) );
}

function cc_archive_window( DateTimeImmutable $now, $days ) {
    // A calendar day is indexed independently of daylight saving changes.
    $local_date = $now->setTime( 0, 0 );
    $ordinal    = (int) floor( strtotime( $local_date->format( 'Y-m-d' ) . ' UTC' ) / DAY_IN_SECONDS );
    $elapsed    = ( ( $ordinal % $days ) + $days ) % $days;
    $start      = $local_date->modify( '-' . $elapsed . ' days' );
    return array( $start, $start->modify( '+' . $days . ' days' ) );
}

function cc_archive_ids( $count = 1, $exclude = array(), $atts = array() ) {
    $options = cc_library_options();
    if ( ! $options['archive'] ) {
        return array();
    }

    list( $start ) = cc_archive_window( current_datetime(), max( 1, (int) $options['archive_days'] ) );
    $age    = max( 1, min( 36500, absint( $atts['age'] ?? $options['archive_age'] ) ) );
    $cutoff = $start->modify( '-' . $age . ' days' )->setTime( 23, 59, 59 );
    $seed   = hexdec( substr( md5( $start->format( 'Y-m-d' ) ), 0, 7 ) );
    $args   = array(
        'post__not_in'   => wp_parse_id_list( $exclude ),
        'posts_per_page' => $count,
        'orderby'        => 'RAND(' . $seed . ')',
        'date_query'     => array( array( 'before' => $cutoff->format( 'Y-m-d H:i:s' ), 'inclusive' => true ) ),
    );
    if ( $options['archive_featured'] || '1' === (string) ( $atts['featured'] ?? '' ) ) {
        $args['meta_query'] = array( array( 'key' => 'cc_featured', 'value' => '1' ) );
    }

    foreach ( array( 'category' => 'archive_categories', 'collection' => 'archive_collections' ) as $kind => $setting ) {
        $restrictions = array_filter( array( $options[ $setting ], $atts[ $kind ] ?? '' ) );
        foreach ( $restrictions as $restriction ) {
            $slugs = cc_discovery_slugs( $restriction );
            if ( 'collection' === $kind ) {
                $slugs = array_filter( $slugs, 'cc_collection_by_slug' );
            }
            if ( ! $slugs ) {
                return array();
            }
            $args['tax_query'][] = array(
                'taxonomy' => 'cc_' . $kind, 'field' => 'slug', 'terms' => $slugs, 'include_children' => 'category' === $kind,
            );
        }
    }
    return cc_library_ids( $args );
}

function cc_related_ids( $id, $exclude = array() ) {
    $options = cc_library_options();
    if ( ! $options['related'] ) {
        return array();
    }

    $taxonomies = array( 'cc_category', 'cc_tag' );
    if ( $options['collections'] ) {
        $taxonomies[] = 'cc_collection';
    }

    $terms = wp_get_object_terms( $id, $taxonomies );
    if ( is_wp_error( $terms ) || ! $terms ) {
        return array();
    }
    $term_taxonomy_ids = array();
    foreach ( $terms as $term ) {
        if ( 'cc_collection' !== $term->taxonomy || cc_collection_is_public( $term->term_id ) ) {
            $term_taxonomy_ids[] = (int) $term->term_taxonomy_id;
        }
    }
    if ( ! $term_taxonomy_ids ) {
        return array();
    }

    return cc_library_ids(
        array(
            'posts_per_page'   => max( 1, min( 12, (int) $options['related_count'] ) ),
            'post__not_in'     => array_merge( array( $id ), $exclude ),
            'cc_related_terms' => $term_taxonomy_ids,
            'tax_query'        => array(
                array( 'taxonomy' => 'cc_category', 'field' => 'term_taxonomy_id', 'terms' => $term_taxonomy_ids, 'include_children' => false ),
            ),
        )
    );
}

add_filter( 'posts_orderby', function ( $orderby, $query ) {
    $terms = $query->get( 'cc_related_terms' );
    if ( ! $terms ) {
        return $orderby;
    }

    global $wpdb;
    $list = implode( ',', wp_parse_id_list( $terms ) );
    return "(SELECT COUNT(*) FROM {$wpdb->term_relationships} cc_related
        WHERE cc_related.object_id = {$wpdb->posts}.ID AND cc_related.term_taxonomy_id IN ($list)) DESC, " . $orderby;
}, 10, 2 );

function cc_discovery_grid( $ids, $title = '', $args = array() ) {
    if ( ! $ids ) {
        return '';
    }

    $html = '<section class="cc-discovery-section">';
    if ( $title ) {
        $html .= '<h2>' . esc_html( $title ) . '</h2>';
    }
    $html .= '<div class="cc-library-grid" data-cc-lightbox-group>';
    foreach ( $ids as $id ) {
        if ( cc_library_public( $id ) ) {
            $html .= cc_library_tile( $id, $args );
        }
    }
    return $html . '</div></section>';
}

function cc_archive_section( $ids, $exclude, $count = 1, $atts = array() ) {
    if ( ! $ids ) {
        return '';
    }
    $options = cc_library_options();
    $title   = sanitize_text_field( $atts['title'] ?? '' ) ?: $options['archive_title'];
    $html    = cc_discovery_grid( $ids, $title, array( 'date' => true ) );

    list( , $until ) = cc_archive_window( current_datetime(), max( 1, (int) $options['archive_days'] ) );
    $params = array_intersect_key( $atts, array_flip( array( 'title', 'category', 'collection', 'age', 'featured' ) ) );
    $params += array( 'mode' => 'archive', 'count' => $count, 'exclude' => implode( ',', wp_parse_id_list( $exclude ) ) );
    return cc_discovery_rotation( $html, $params, $until->getTimestamp() );
}

function cc_discovery_rotation( $html, $params, $until = 0 ) {
    if ( ! $html ) {
        return '';
    }
    cc_enqueue_interactions();
    $url = add_query_arg( $params, rest_url( 'comic-calendar/v1/rotation' ) );
    return '<div data-cc-rotation="' . esc_url( $url ) . '" data-cc-expires="' . esc_attr( $until ) . '">' . $html . '</div>';
}

function cc_discovery_sections( $id ) {
    $options = cc_library_options();
    $archive = cc_archive_ids( 1, array( $id ) );
    $related = cc_related_ids( $id, $archive );
    $html    = cc_discovery_grid( $related, $options['related_title'], array( 'date' => $options['related_dates'], 'image' => $options['related_images'] ) );
    if ( $archive ) {
        return $html . cc_archive_section( $archive, array_merge( array( $id ), $related ) );
    }
    if ( $options['picks'] && $options['gallery'] && cc_library_ids( array( 'meta_key' => 'cc_featured', 'meta_value' => '1', 'post__not_in' => array( $id ) ) ) ) {
        $html .= '<p class="cc-discovery-section"><a href="' . esc_url( cc_library_url( 'gallery', array( 'cc_picks' => '1' ) ) ) . '">' . esc_html( $options['picks_label'] ) . '</a></p>';
    }
    return $html;
}

function cc_discovery_tax_args( $category, $tag, $collection ) {
    $args = array();
    if ( $collection && ! cc_collection_by_slug( $collection ) ) {
        return array( 'post__in' => array( 0 ) );
    }

    foreach ( array( 'cc_category' => $category, 'cc_tag' => $tag, 'cc_collection' => $collection ) as $taxonomy => $slug ) {
        if ( $slug ) {
            $args['tax_query'][] = array( 'taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => $slug, 'include_children' => 'cc_category' === $taxonomy );
        }
    }
    return $args;
}

function cc_discovery_random_shortcode( $atts ) {
    $atts  = shortcode_atts( array( 'count' => 1, 'category' => '', 'tag' => '', 'collection' => '', 'dates' => '0', 'title' => '' ), (array) $atts );
    $count = max( 1, min( 12, absint( $atts['count'] ) ) );
    $args  = cc_discovery_tax_args( sanitize_title( $atts['category'] ), sanitize_title( $atts['tag'] ), sanitize_title( $atts['collection'] ) );
    $ids   = cc_library_random_ids( $count, 0, $args );
    $title = sanitize_text_field( $atts['title'] );
    $html  = cc_discovery_grid( $ids, $title, array( 'date' => '1' === (string) $atts['dates'] ) );

    return $html ? '<div class="cc-library">' . cc_discovery_rotation( $html, array( 'mode' => 'random', 'count' => $count ) + $atts ) . '</div>' : '';
}
add_shortcode( 'comic_random', 'cc_discovery_random_shortcode' );

add_shortcode( 'comic_from_archives', function ( $atts ) {
    $atts  = shortcode_atts( array( 'count' => 1, 'title' => '', 'age' => cc_library_options()['archive_age'], 'category' => '', 'collection' => '', 'featured' => '0' ), (array) $atts );
    $count = max( 1, min( 12, absint( $atts['count'] ) ) );
    $ids   = cc_archive_ids( $count, array(), $atts );
    return $ids ? '<div class="cc-library">' . cc_archive_section( $ids, array(), $count, $atts ) . '</div>' : '';
} );

add_action( 'rest_api_init', function () {
    register_rest_route(
        'comic-calendar/v1',
        '/rotation',
        array(
            'methods'             => WP_REST_Server::READABLE,
            'permission_callback' => '__return_true',
            'callback'            => 'cc_discovery_rotation_response',
            'args'                => array(
                'mode'  => array( 'type' => 'string', 'enum' => array( 'archive', 'random', 'featured' ), 'required' => true ),
                'count' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 12, 'default' => 1 ),
            ),
        )
    );
} );

function cc_discovery_rotation_response( WP_REST_Request $request ) {
    $mode    = $request['mode'];
    $count   = (int) $request['count'];
    $atts    = array();
    foreach ( array( 'title', 'category', 'collection', 'tag', 'featured', 'dates', 'age' ) as $key ) {
        if ( is_string( $request[ $key ] ) ) {
            $atts[ $key ] = wp_html_excerpt( sanitize_text_field( $request[ $key ] ), 250, '' );
        }
    }
    $options = cc_library_options();

    if ( 'archive' === $mode ) {
        $exclude = is_string( $request['exclude'] ) ? array_slice( wp_parse_id_list( $request['exclude'] ), 0, 13 ) : array();
        $ids     = cc_archive_ids( $count, $exclude, $atts );
        $title   = ( $atts['title'] ?? '' ) ?: $options['archive_title'];
    } else {
        $args  = cc_discovery_tax_args( sanitize_title( $atts['category'] ?? '' ), sanitize_title( $atts['tag'] ?? '' ), sanitize_title( $atts['collection'] ?? '' ) );
        if ( 'featured' === $mode ) {
            $args['meta_query'] = array( array( 'key' => 'cc_featured', 'value' => '1' ) );
        }
        $ids   = cc_library_random_ids( $count, 0, $args );
        $title = $atts['title'] ?? '';
    }

    if ( 'widget' === $request['layout'] ) {
        $spacing = is_scalar( $request['spacing'] ) ? absint( $request['spacing'] ) : 0;
        $html    = cc_widget_comics_markup( $ids, $spacing );
    } else {
        $html = cc_discovery_grid( $ids, $title, array( 'date' => 'archive' === $mode || '1' === ( $atts['dates'] ?? '' ) ) );
    }

    list( , $until ) = cc_archive_window( current_datetime(), max( 1, (int) $options['archive_days'] ) );
    $response = new WP_REST_Response( array( 'html' => $html, 'expires' => 'archive' === $mode ? $until->getTimestamp() : 0 ) );
    $response->header( 'Cache-Control', 'no-store, private, max-age=0' );
    return $response;
}
