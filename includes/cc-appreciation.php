<?php
/**
 * First-party, optional reader appreciation.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function cc_appreciation_tables() {
    global $wpdb;
    return array( $wpdb->prefix . 'cc_appreciations', $wpdb->prefix . 'cc_appreciation_limits' );
}

function cc_appreciation_ready() {
    return '1' === (string) get_option( 'cc_appreciation_schema', '' );
}

function cc_appreciation_install() {
    if ( cc_appreciation_ready() || ! cc_library_options()['favorites'] ) {
        return;
    }

    global $wpdb;
    list( $votes, $limits ) = cc_appreciation_tables();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $charset = $wpdb->get_charset_collate();
    dbDelta(
        "CREATE TABLE $votes (
            comic_id bigint(20) unsigned NOT NULL,
            reader_key char(64) NOT NULL,
            voted_at datetime NOT NULL,
            PRIMARY KEY  (comic_id,reader_key)
        ) $charset;"
    );
    dbDelta(
        "CREATE TABLE $limits (
            bucket char(64) NOT NULL,
            hits smallint(5) unsigned NOT NULL DEFAULT 0,
            expires bigint(20) unsigned NOT NULL,
            PRIMARY KEY  (bucket),
            KEY expires (expires)
        ) $charset;"
    );
    if ( $votes === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $votes ) ) )
        && $limits === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $limits ) ) ) ) {
        update_option( 'cc_appreciation_schema', '1', false );
    }
}
add_action( 'add_option_cc_library_options', 'cc_appreciation_install' );
add_action( 'update_option_cc_library_options', 'cc_appreciation_install' );
add_action( 'init', 'cc_appreciation_install', 20 );

add_action( 'admin_init', function () {
    if ( cc_appreciation_ready() && ! wp_next_scheduled( 'cc_appreciation_cleanup' ) ) {
        wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'cc_appreciation_cleanup' );
    }
} );

add_action( 'cc_appreciation_cleanup', function () {
    if ( cc_appreciation_ready() ) {
        global $wpdb;
        list( , $limits ) = cc_appreciation_tables();
        $wpdb->query( $wpdb->prepare( "DELETE FROM $limits WHERE expires < %d", time() ) );
    }
} );

add_action( 'deleted_post', function ( $id, $post ) {
    if ( 'cc_comic' === $post->post_type && cc_appreciation_ready() ) {
        global $wpdb;
        list( $votes ) = cc_appreciation_tables();
        $wpdb->delete( $votes, array( 'comic_id' => $id ), array( '%d' ) );
    }
}, 10, 2 );

function cc_appreciation_cookie_name() {
    return 'cc_appreciation_' . get_current_blog_id();
}

function cc_appreciation_signature( $value ) {
    return hash_hmac( 'sha256', $value, wp_salt( 'auth' ) );
}

function cc_appreciation_reader( $create ) {
    $name  = cc_appreciation_cookie_name();
    $value = isset( $_COOKIE[ $name ] ) && is_string( $_COOKIE[ $name ] ) ? wp_unslash( $_COOKIE[ $name ] ) : '';
    if ( preg_match( '/^([a-f0-9]{64})\.([a-f0-9]{64})$/D', $value, $parts )
        && hash_equals( cc_appreciation_signature( 'cookie:' . $parts[1] ), $parts[2] ) ) {
        return cc_appreciation_signature( 'reader:' . $parts[1] );
    }
    if ( ! $create ) {
        return '';
    }

    $token  = bin2hex( random_bytes( 32 ) );
    $signed = $token . '.' . cc_appreciation_signature( 'cookie:' . $token );
    setcookie(
        $name,
        $signed,
        array(
            'expires'  => time() + YEAR_IN_SECONDS,
            'path'     => COOKIEPATH ?: '/',
            'secure'   => is_ssl(),
            'httponly' => true,
            'samesite' => 'Lax',
        )
    );
    return cc_appreciation_signature( 'reader:' . $token );
}

function cc_appreciation_origin( $url ) {
    $parts = wp_parse_url( $url );
    if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
        return '';
    }
    $scheme = strtolower( $parts['scheme'] );
    $port   = $parts['port'] ?? ( 'https' === $scheme ? 443 : 80 );
    return $scheme . '://' . strtolower( $parts['host'] ) . ':' . $port;
}

function cc_appreciation_allow_request() {
    global $wpdb;
    list( , $limits ) = cc_appreciation_tables();
    $now    = time();
    $window = MINUTE_IN_SECONDS * 10;
    $slot   = intdiv( $now, $window );
    // The immediate peer is the safe default. Reverse proxies can supply a validated client address.
    $peer   = apply_filters( 'cc_appreciation_rate_peer', $_SERVER['REMOTE_ADDR'] ?? '' );
    $packed = is_string( $peer ) && filter_var( $peer, FILTER_VALIDATE_IP ) ? inet_pton( $peer ) : false;
    if ( $packed && 16 === strlen( $packed ) ) {
        $packed = substr( $packed, 0, 8 );
    }
    $bucket = cc_appreciation_signature( 'limit:' . ( $packed ? bin2hex( $packed ) : 'unknown' ) . ':' . $slot );
    $wpdb->query(
        $wpdb->prepare( "INSERT IGNORE INTO $limits (bucket, hits, expires) VALUES (%s, 0, %d)", $bucket, ( $slot + 1 ) * $window )
    );
    return 1 === $wpdb->query(
        $wpdb->prepare( "UPDATE $limits SET hits = hits + 1 WHERE bucket = %s AND hits < %d", $bucket, 30 )
    );
}

function cc_appreciation_total( $id ) {
    if ( ! cc_appreciation_ready() ) {
        return 0;
    }
    global $wpdb;
    list( $votes ) = cc_appreciation_tables();
    return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $votes WHERE comic_id = %d", $id ) );
}

function cc_appreciation_response( WP_REST_Request $request ) {
    global $wpdb;

    $options = cc_library_options();
    $id      = filter_var( $request->get_url_params()['id'], FILTER_VALIDATE_INT );
    if ( ! $options['favorites'] || ! $id || ! cc_library_public( $id ) ) {
        return new WP_Error( 'cc_appreciation_unavailable', __( 'Appreciation is unavailable for this comic.', 'comic-calendar' ), array( 'status' => 404 ) );
    }
    if ( ! cc_appreciation_ready() ) {
        return new WP_Error( 'cc_appreciation_setup', __( 'Appreciation is temporarily unavailable.', 'comic-calendar' ), array( 'status' => 503 ) );
    }

    $write  = 'POST' === $request->get_method();
    $origin = $request->get_header( 'origin' );
    if ( ( $write || $origin ) && ( ! $origin || cc_appreciation_origin( home_url() ) !== cc_appreciation_origin( $origin ) ) ) {
        return new WP_Error( 'cc_appreciation_origin', __( 'Open the comic on this site to appreciate it.', 'comic-calendar' ), array( 'status' => 403 ) );
    }

    list( $votes ) = cc_appreciation_tables();
    if ( $write ) {
        $reader = cc_appreciation_reader( false );
        if ( ! $reader || '1' !== $request->get_header( 'x_cc_appreciation' ) || ! $request->is_json_content_type() ) {
            return new WP_Error( 'cc_appreciation_cookie', __( 'Allow first-party cookies and try again.', 'comic-calendar' ), array( 'status' => 403 ) );
        }
        if ( ! cc_appreciation_allow_request() ) {
            return new WP_Error( 'cc_appreciation_rate', __( 'Too many appreciation requests. Try again in a few minutes.', 'comic-calendar' ), array( 'status' => 429 ) );
        }

        $inserted = $wpdb->query(
            $wpdb->prepare(
                "INSERT IGNORE INTO $votes (comic_id, reader_key, voted_at)
                SELECT ID, %s, UTC_TIMESTAMP() FROM {$wpdb->posts}
                WHERE ID = %d AND post_type = 'cc_comic' AND post_status = 'publish' AND post_password = ''",
                $reader,
                $id
            )
        );
        if ( false === $inserted ) {
            return new WP_Error( 'cc_appreciation_storage', __( 'Appreciation could not be saved. Try again.', 'comic-calendar' ), array( 'status' => 503 ) );
        }
    } else {
        $reader = cc_appreciation_reader( '1' === $request->get_param( 'session' ) );
    }

    $voted = $reader && (bool) $wpdb->get_var(
        $wpdb->prepare( "SELECT 1 FROM $votes WHERE comic_id = %d AND reader_key = %s", $id, $reader )
    );
    $data  = array( 'voted' => $voted );
    if ( $options['favorites_counts'] ) {
        $data['count'] = cc_appreciation_total( $id );
    }

    $response = new WP_REST_Response( $data );
    $response->header( 'Cache-Control', 'private, no-store, max-age=0' );
    $response->header( 'Vary', 'Cookie, Origin' );
    return $response;
}

add_action( 'rest_api_init', function () {
    register_rest_route(
        'comic-calendar/v1',
        '/appreciation/(?P<id>[1-9][0-9]*)',
        array(
            'methods'             => array( 'GET', 'POST' ),
            'permission_callback' => '__return_true',
            'callback'            => 'cc_appreciation_response',
        )
    );
} );

function cc_appreciation_control( $id ) {
    $options = cc_library_options();
    if ( ! $options['favorites'] || ! cc_appreciation_ready() ) {
        return '';
    }

    cc_enqueue_interactions();
    $count = $options['favorites_counts'] ? cc_appreciation_total( $id ) : '';
    return '<div class="cc-appreciation" data-cc-appreciation="' . esc_url( rest_url( 'comic-calendar/v1/appreciation/' . $id ) ) . '">'
        . '<button hidden type="button" data-cc-appreciate aria-pressed="false">' . esc_html( $options['favorites_label'] ) . '</button>'
        . ( '' !== $count ? '<span data-cc-vote-count aria-label="' . esc_attr__( 'Reader appreciations', 'comic-calendar' ) . '">' . esc_html( number_format_i18n( $count ) ) . '</span>' : '' )
        . '<span data-cc-vote-status role="status"></span></div>';
}

add_filter( 'posts_clauses', function ( $clauses, $query ) {
    $sort     = $query->get( 'cc_order_by_favorites' );
    $positive = $query->get( 'cc_has_favorites' );
    if ( ( ! $sort && ! $positive ) || ! cc_appreciation_ready() ) {
        if ( $positive && ! cc_appreciation_ready() ) {
            $clauses['where'] .= ' AND 1 = 0';
        }
        return $clauses;
    }

    global $wpdb;
    list( $votes ) = cc_appreciation_tables();
    $clauses['join'] .= " LEFT JOIN (SELECT comic_id, COUNT(*) AS total FROM $votes GROUP BY comic_id) cc_votes ON cc_votes.comic_id = {$wpdb->posts}.ID";
    if ( $positive ) {
        $clauses['where'] .= ' AND cc_votes.total > 0';
    }
    if ( $sort ) {
        $clauses['orderby'] = 'COALESCE(cc_votes.total, 0) ' . ( 'asc' === $sort ? 'ASC' : 'DESC' )
            . ( $clauses['orderby'] ? ', ' . $clauses['orderby'] : '' );
    }
    return $clauses;
}, 10, 2 );

function cc_favorites_ids( $count ) {
    return cc_library_ids(
        array( 'posts_per_page' => $count, 'cc_order_by_favorites' => true, 'cc_has_favorites' => true, 'cache_results' => false )
    );
}

add_shortcode( 'comic_reader_favorites', function ( $atts ) {
    if ( ! cc_library_options()['favorites'] ) {
        return '';
    }
    $atts  = shortcode_atts( array( 'count' => 6, 'title' => __( 'Reader Favorites', 'comic-calendar' ), 'dates' => '1' ), (array) $atts );
    $count = max( 1, min( 24, absint( $atts['count'] ) ) );
    $ids   = cc_favorites_ids( $count );
    return $ids ? '<div class="cc-library">' . cc_discovery_grid( $ids, sanitize_text_field( $atts['title'] ), array( 'date' => '1' === $atts['dates'] ) ) . '</div>' : '';
} );
