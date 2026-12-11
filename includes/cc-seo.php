<?php
/**
 * Canonical URLs, indexing directives and social metadata for the display page.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function cc_display_page_has_library() {
    $page = get_post( cc_get_page_id() );
    if ( ! $page || ! has_shortcode( $page->post_content, 'comic_calendar' ) ) {
        return false;
    }

    $options = cc_library_options();
    preg_match_all( '/' . get_shortcode_regex( array( 'comic_calendar' ) ) . '/s', $page->post_content, $matches, PREG_SET_ORDER );
    foreach ( $matches as $match ) {
        if ( '[' === $match[1] && ']' === $match[6] ) {
            continue;
        }
        $atts = (array) shortcode_parse_atts( $match[3] );
        if ( 'library' === ( $atts['view'] ?? '' ) || ( ! isset( $atts['view'] ) && $options['enabled'] ) ) {
            return true;
        }
    }
    return false;
}

function cc_seo_context() {
    static $data = null;
    if ( ! cc_is_display_page() || is_404() || is_preview() || post_password_required( cc_get_page_id() ) ) {
        return array();
    }
    if ( null !== $data ) {
        return $data;
    }

    $options = cc_library_options();
    $page_id = cc_get_page_id();
    $page    = get_post( $page_id );
    $base    = cc_get_page_url();
    if ( ! $page || 'publish' !== $page->post_status ) {
        return array();
    }

    $page_title = wp_strip_all_tags( get_the_title( $page ) );
    $explicit   = cc_library_explicit_id();
    $library    = cc_display_page_has_library();
    $view       = $library ? cc_library_active_view() : 'latest';
    $item       = $view === 'latest' ? cc_resolve_current_comic_id() : 0;
    $data       = array(
        'title'       => $page_title,
        'description' => $options['subtitle'] ?: $page->post_excerpt,
        'image_id'    => get_post_thumbnail_id( $page ),
        'canonical'   => $base,
        'url'         => $base,
        'type'        => 'website',
        'noindex'     => false,
    );

    if ( $item ) {
        $comic       = get_post( $item );
        $comic_title = wp_strip_all_tags( get_the_title( $comic ) );
        $data['title']       = implode( ' | ', array_filter( array( $page_title, $comic_title ) ) );
        $data['description'] = $comic->post_excerpt ?: ( get_post_meta( $item, 'cc_caption', true ) ?: $comic->post_content );
        if ( ! $data['description'] ) {
            $data['description'] = sprintf( __( 'Comic for %s', 'comic-calendar' ), get_the_date( '', $item ) );
        }
        $data['image_id'] = get_post_thumbnail_id( $comic );
        $data['type']     = 'article';
        $data['url']      = cc_get_comic_pretty_url( $item );
        if ( $explicit ) {
            $data['canonical'] = $data['url'];
        } elseif ( $library && 'latest' !== $options['default_view'] ) {
            $data['canonical'] = cc_library_url( 'latest' );
        }
        $data['noindex'] = ! $explicit && ! cc_library_param( 'cc_view' ) && (bool) cc_library_param( 'cc_month' );
    } elseif ( 'gallery' === $view ) {
        $state = cc_gallery_state();
        $term  = $state['collection_term'];
        $title = $term ? $term->name : ( $state['picks'] ? $options['picks_label'] : $options['gallery_label'] );
        $data['title'] = implode( ' | ', array_unique( array_filter( array( $title, $page_title ) ) ) );
        if ( $term ) {
            $data['description'] = $term->description ?: $data['description'];
            $data['image_id']    = absint( get_term_meta( $term->term_id, 'cc_collection_cover', true ) ) ?: $data['image_id'];
        }
        $default_sort = $term && cc_collection_sort_ids( $term ) ? 'curated' : $options['gallery_sort'];
        $data['noindex'] = $state['search'] || $state['category'] || $state['tag'] || $state['filter_year'] || $state['only_favorites'] || $state['sort'] !== $default_sort;
        $args = cc_gallery_url_args( $state );
        if ( $state['sort'] === $default_sort ) {
            unset( $args['cc_sort'] );
        }
        $data['canonical'] = add_query_arg( $args, $base );
        $data['url']       = $data['canonical'];
    } elseif ( 'calendar' === $view ) {
        $data['title']     = implode( ' | ', array_unique( array_filter( array( $options['calendar_label'], $page_title ) ) ) );
        $data['canonical'] = cc_library_url( 'calendar' );
        $data['url']       = $data['canonical'];
        $data['noindex']   = (bool) ( cc_library_param( 'cc_month' ) || cc_library_param( 'cc_year' ) );
    }

    $data['description'] = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $data['description'] ) ), 32, '…' );
    return $data;
}

add_filter( 'get_canonical_url', function ( $url, $post ) {
    $data = cc_seo_context();
    return $data && (int) $post->ID === cc_get_page_id() ? $data['canonical'] : $url;
}, 20, 2 );

add_filter( 'document_title_parts', function ( $parts ) {
    $data = cc_seo_context();
    if ( $data ) {
        $parts['title'] = $data['title'];
    }
    return $parts;
}, 20 );

function cc_seo_canonical( $url ) {
    $data = cc_seo_context();
    return $data ? $data['canonical'] : $url;
}

function cc_seo_title( $title ) {
    $data = cc_seo_context();
    return $data ? $data['title'] . ' - ' . get_bloginfo( 'name' ) : $title;
}

function cc_seo_description( $description ) {
    $data = cc_seo_context();
    return $data && $data['description'] ? $data['description'] : $description;
}

add_filter( 'wpseo_canonical', 'cc_seo_canonical' );
add_filter( 'wpseo_title', 'cc_seo_title' );
add_filter( 'wpseo_metadesc', 'cc_seo_description' );
add_filter( 'rank_math/frontend/canonical', 'cc_seo_canonical' );
add_filter( 'rank_math/frontend/title', 'cc_seo_title' );
add_filter( 'rank_math/frontend/description', 'cc_seo_description' );

add_filter( 'wp_robots', function ( $robots ) {
    $data = cc_seo_context();
    if ( ! empty( $data['noindex'] ) ) {
        unset( $robots['index'] );
        $robots['noindex'] = true;
    }
    return $robots;
} );

function cc_seo_plugin_robots( $robots ) {
    $data = cc_seo_context();
    if ( ! empty( $data['noindex'] ) ) {
        $robots['index'] = 'noindex';
    }
    return $robots;
}
add_filter( 'wpseo_robots_array', 'cc_seo_plugin_robots' );
add_filter( 'rank_math/frontend/robots', 'cc_seo_plugin_robots' );

add_action( 'template_redirect', function () {
    if ( ! cc_seo_context() ) {
        return;
    }
    add_filter( 'jetpack_enable_open_graph', '__return_false', 99 );
    add_filter( 'jetpack_enable_opengraph', '__return_false', 99 );
    add_filter( 'jetpack_disable_twitter_cards', '__return_true', 99 );
    remove_action( 'wp_head', 'jetpack_og_tags', 3 );
    remove_action( 'wp_head', 'jetpack_twitter_cards_tag', 3 );
    remove_all_actions( 'rank_math/opengraph/facebook' );
    remove_all_actions( 'rank_math/opengraph/twitter' );
}, 99 );

add_filter( 'wpseo_frontend_presenters', function ( $presenters ) {
    if ( ! cc_seo_context() ) {
        return $presenters;
    }
    return array_filter( $presenters, function ( $presenter ) {
        $name = get_class( $presenter );
        return 0 !== strpos( $name, 'Yoast\\WP\\SEO\\Presenters\\Open_Graph\\' )
            && 0 !== strpos( $name, 'Yoast\\WP\\SEO\\Presenters\\Twitter\\' );
    } );
}, 99 );

add_action( 'wp_head', function () {
    $data = cc_seo_context();
    if ( ! $data ) {
        return;
    }

    $image = $data['image_id'] ? wp_get_attachment_image_src( $data['image_id'], 'full' ) : false;
    $graph = array(
        'og:type'        => $data['type'],
        'og:title'       => $data['title'],
        'og:description' => $data['description'],
        'og:url'         => $data['url'],
        'og:site_name'   => get_bloginfo( 'name' ),
    );
    $card = array(
        'twitter:card'        => $image ? 'summary_large_image' : 'summary',
        'twitter:title'       => $data['title'],
        'twitter:description' => $data['description'],
    );
    if ( $image ) {
        $graph['og:image']        = $image[0];
        $graph['og:image:width']  = $image[1];
        $graph['og:image:height'] = $image[2];
        $graph['og:image:type']   = get_post_mime_type( $data['image_id'] );
        $graph['og:image:alt']    = get_post_meta( $data['image_id'], '_wp_attachment_image_alt', true );
        $card['twitter:image']    = $image[0];
        $card['twitter:image:alt'] = $graph['og:image:alt'];
    }
    foreach ( $graph as $name => $value ) {
        if ( $value ) {
            printf( "<meta property=\"%s\" content=\"%s\" />\n", esc_attr( $name ), esc_attr( $value ) );
        }
    }
    foreach ( $card as $name => $value ) {
        if ( $value ) {
            printf( "<meta name=\"%s\" content=\"%s\" />\n", esc_attr( $name ), esc_attr( $value ) );
        }
    }
    if ( $data['description'] && ! defined( 'WPSEO_VERSION' ) && ! defined( 'RANK_MATH_VERSION' ) ) {
        printf( "<meta name=\"description\" content=\"%s\" />\n", esc_attr( $data['description'] ) );
    }
}, 2 );

function cc_seo_sitemap_comic( $entry, $type, $post ) {
    if ( ! $post instanceof WP_Post || 'cc_comic' !== $post->post_type ) {
        return $entry;
    }
    if ( ! cc_library_public( $post->ID ) ) {
        return false;
    }
    if ( is_array( $entry ) ) {
        $entry['loc'] = cc_get_comic_pretty_url( $post->ID );
    }
    return $entry;
}
add_filter( 'wpseo_sitemap_entry', 'cc_seo_sitemap_comic', 20, 3 );
add_filter( 'rank_math/sitemap/entry', 'cc_seo_sitemap_comic', 20, 3 );

class CC_Collections_Sitemap extends WP_Sitemaps_Provider {
    public function __construct() {
        $this->name        = 'comiccollections';
        $this->object_type = 'comic-collection';
    }

    public function get_url_list( $page_num, $object_subtype = '' ) {
        $size  = wp_sitemaps_get_max_urls( $this->object_type );
        $terms = cc_public_terms( 'cc_collection', array( 'number' => $size, 'offset' => max( 0, ( $page_num - 1 ) * $size ), 'orderby' => 'term_id' ) );
        return array_map( function ( $term ) {
            return array( 'loc' => cc_collection_url( $term ) );
        }, $terms );
    }

    public function get_max_num_pages( $object_subtype = '' ) {
        $count = (int) cc_public_terms( 'cc_collection', array( 'fields' => 'count' ) );
        return (int) ceil( $count / wp_sitemaps_get_max_urls( $this->object_type ) );
    }
}

add_action( 'wp_sitemaps_init', function ( $sitemaps ) {
    if ( cc_get_page_id() && cc_library_options()['collections'] && cc_library_options()['gallery'] ) {
        $sitemaps->registry->add_provider( 'comiccollections', new CC_Collections_Sitemap() );
    }
} );
