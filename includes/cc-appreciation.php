<?php
/**
 * First-party, optional reader appreciation.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
// These custom tables use a WordPress-validated site prefix and bound values. Live counts and atomic writes bypass the object cache.
function cc_appreciation_tables() {
	global $wpdb;
	return array( $wpdb->prefix . 'cc_appreciations', $wpdb->prefix . 'cc_appreciation_limits' );
}

function cc_appreciation_ready() {
	return '2' === (string) get_option( 'cc_appreciation_schema', '' );
}

function cc_appreciation_install() {
	if ( cc_appreciation_ready() || ( ! get_option( 'cc_appreciation_schema' ) && ! cc_library_options()['favorites'] ) ) {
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
            reaction varchar(12) NOT NULL DEFAULT 'laugh',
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
	if ( 'reaction' === $wpdb->get_var( "SHOW COLUMNS FROM $votes LIKE 'reaction'" )
		&& $limits === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $limits ) ) ) ) {
		update_option( 'cc_appreciation_schema', '2', false );
	}
}
add_action( 'add_option_cc_library_options', 'cc_appreciation_install' );
add_action( 'update_option_cc_library_options', 'cc_appreciation_install' );
add_action( 'init', 'cc_appreciation_install', 20 );

add_action(
	'admin_init',
	function () {
		if ( cc_appreciation_ready() && ! wp_next_scheduled( 'cc_appreciation_cleanup' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'cc_appreciation_cleanup' );
		}
	}
);

add_action(
	'cc_appreciation_cleanup',
	function () {
		if ( cc_appreciation_ready() ) {
			global $wpdb;
			list( , $limits ) = cc_appreciation_tables();
			$wpdb->query( $wpdb->prepare( "DELETE FROM $limits WHERE expires < %d", time() ) );
		}
	}
);

add_action(
	'deleted_post',
	function ( $id, $post ) {
		if ( 'cc_comic' === $post->post_type && cc_appreciation_ready() ) {
			global $wpdb;
			list( $votes ) = cc_appreciation_tables();
			$wpdb->delete( $votes, array( 'comic_id' => $id ), array( '%d' ) );
		}
	},
	10,
	2
);

function cc_appreciation_cookie_name() {
	return 'cc_appreciation_' . get_current_blog_id();
}

function cc_appreciation_signature( $value ) {
	return hash_hmac( 'sha256', $value, wp_salt( 'auth' ) );
}

function cc_appreciation_reader( $create ) {
	$name  = cc_appreciation_cookie_name();
	$value = isset( $_COOKIE[ $name ] ) && is_string( $_COOKIE[ $name ] ) ? wp_unslash( $_COOKIE[ $name ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Exact format and signature are verified below.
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
	$now              = time();
	$window           = MINUTE_IN_SECONDS * 10;
	$slot             = intdiv( $now, $window );
	// The immediate peer is the safe default. Reverse proxies can supply a validated client address.
	$address = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$peer    = apply_filters( 'cc_appreciation_rate_peer', $address );
	$packed  = is_string( $peer ) && filter_var( $peer, FILTER_VALIDATE_IP ) ? inet_pton( $peer ) : false;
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
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $votes WHERE comic_id = %d AND reaction = 'laugh'", $id ) );
}

function cc_appreciation_reactions() {
	return array(
		'laugh'    => array( '😂', __( 'Laugh', 'comic-calendar' ) ),
		'eye_roll' => array( '🙄', __( 'Eye roll', 'comic-calendar' ) ),
		'straight' => array( '😐', __( 'Straight face', 'comic-calendar' ) ),
		'eyebrow'  => array( '🤨', __( 'Raised eyebrow', 'comic-calendar' ) ),
	);
}

function cc_appreciation_breakdown( $id ) {
	global $wpdb;
	list( $votes ) = cc_appreciation_tables();
	return $wpdb->get_results( $wpdb->prepare( "SELECT reaction, COUNT(*) AS total FROM $votes WHERE comic_id = %d GROUP BY reaction", $id ), OBJECT_K );
}

function cc_appreciation_counts( $id ) {
	$breakdown = cc_appreciation_breakdown( $id );
	$counts    = array();
	foreach ( array_keys( cc_appreciation_reactions() ) as $reaction ) {
		$counts[ $reaction ] = (int) ( $breakdown[ $reaction ]->total ?? 0 );
	}
	return $counts;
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
		$params = $request->get_json_params() ?? array();
		// Requests from the original appreciation button record a laugh.
		$reaction = is_array( $params ) && array_key_exists( 'reaction', $params ) ? $params['reaction'] : 'laugh';
		if ( ! is_array( $params ) || ( null !== $reaction && ( ! is_string( $reaction ) || ! isset( cc_appreciation_reactions()[ $reaction ] ) ) ) ) {
			return new WP_Error( 'cc_appreciation_reaction', __( 'Choose one of the available reactions.', 'comic-calendar' ), array( 'status' => 400 ) );
		}
		if ( ! cc_appreciation_allow_request() ) {
			return new WP_Error( 'cc_appreciation_rate', __( 'Too many appreciation requests. Try again in a few minutes.', 'comic-calendar' ), array( 'status' => 429 ) );
		}

		if ( null === $reaction ) {
			$saved = $wpdb->delete(
				$votes,
				array(
					'comic_id'   => $id,
					'reader_key' => $reader,
				),
				array( '%d', '%s' )
			);
		} else {
			$saved = $wpdb->query(
				$wpdb->prepare(
					"INSERT INTO $votes (comic_id, reader_key, voted_at, reaction)
                    SELECT ID, %s, UTC_TIMESTAMP(), %s FROM {$wpdb->posts}
                    WHERE ID = %d AND post_type = 'cc_comic' AND post_status = 'publish' AND post_password = ''
                    ON DUPLICATE KEY UPDATE reaction = %s",
					$reader,
					$reaction,
					$id,
					$reaction
				)
			);
		}
		if ( false === $saved ) {
			return new WP_Error( 'cc_appreciation_storage', __( 'Reaction could not be saved. Try again.', 'comic-calendar' ), array( 'status' => 503 ) );
		}
	} else {
		$reader = cc_appreciation_reader( '1' === $request->get_param( 'session' ) );
	}

	$reaction = $reader ? $wpdb->get_var( $wpdb->prepare( "SELECT reaction FROM $votes WHERE comic_id = %d AND reader_key = %s", $id, $reader ) ) : null;
	$data     = array(
		'voted'    => 'laugh' === $reaction,
		'reaction' => $reaction,
	);
	if ( $options['favorites_counts'] ) {
		$data['counts'] = cc_appreciation_counts( $id );
		$data['count']  = $data['counts']['laugh'];
	}

	$response = new WP_REST_Response( $data );
	$response->header( 'Cache-Control', 'private, no-store, max-age=0' );
	$response->header( 'Vary', 'Cookie, Origin' );
	return $response;
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'comic-calendar/v1',
			'/appreciation/(?P<id>[1-9][0-9]*)',
			array(
				'methods'             => array( 'GET', 'POST' ),
				'permission_callback' => '__return_true',
				'callback'            => 'cc_appreciation_response',
			)
		);
	}
);

function cc_appreciation_control( $id ) {
	$options = cc_library_options();
	if ( ! $options['favorites'] || ! cc_appreciation_ready() ) {
		return '';
	}

	cc_enqueue_interactions();
	$show_counts = $options['favorites_counts'];
	$counts      = $show_counts ? cc_appreciation_counts( $id ) : array();
	ob_start();
	?>
	<div class="cc-appreciation" data-cc-appreciation="<?php echo esc_url( rest_url( 'comic-calendar/v1/appreciation/' . $id ) ); ?>">
		<div class="cc-reaction-buttons" role="group" aria-label="<?php esc_attr_e( 'React to this comic', 'comic-calendar' ); ?>" <?php echo $show_counts ? '' : 'hidden'; ?>>
			<?php foreach ( cc_appreciation_reactions() as $reaction => list( $emoji, $label ) ) : ?>
				<?php
				$label    = 'laugh' === $reaction && $options['favorites_label'] ? $options['favorites_label'] : $label;
				$count_id = $show_counts ? wp_unique_id( 'cc-reaction-count-' ) : '';
				?>
				<button type="button" data-cc-appreciate="<?php echo esc_attr( $reaction ); ?>" aria-pressed="false" aria-label="<?php echo esc_attr( $label ); ?>" title="<?php echo esc_attr( $label ); ?>" disabled
					<?php if ( $count_id ) : ?>
						aria-describedby="<?php echo esc_attr( $count_id ); ?>"
					<?php endif; ?>
				>
					<span class="cc-reaction-emoji" aria-hidden="true"><?php echo esc_html( $emoji ); ?></span>
					<?php if ( $show_counts ) : ?>
						<span class="cc-reaction-count" id="<?php echo esc_attr( $count_id ); ?>">
							<span class="cc-visually-hidden"><?php esc_html_e( 'Total reactions', 'comic-calendar' ); ?> </span>
							<span data-cc-vote-count="<?php echo esc_attr( $reaction ); ?>"><?php echo esc_html( number_format_i18n( $counts[ $reaction ] ) ); ?></span>
						</span>
					<?php endif; ?>
				</button>
			<?php endforeach; ?>
		</div>
		<span data-cc-vote-status role="status"></span>
	</div>
	<?php
	return ob_get_clean();
}

add_filter(
	'posts_clauses',
	function ( $clauses, $query ) {
		$all      = $query->get( 'cc_order_by_reactions' );
		$sort     = $all ? 'desc' : $query->get( 'cc_order_by_favorites' );
		$positive = $all || $query->get( 'cc_has_favorites' );
		if ( ( ! $sort && ! $positive ) || ! cc_appreciation_ready() ) {
			if ( $positive && ! cc_appreciation_ready() ) {
				$clauses['where'] .= ' AND 1 = 0';
			}
			return $clauses;
		}

		global $wpdb;
		list( $votes )    = cc_appreciation_tables();
		$filter           = $all ? '' : " WHERE reaction = 'laugh'";
		$clauses['join'] .= " LEFT JOIN (SELECT comic_id, COUNT(*) AS total FROM $votes $filter GROUP BY comic_id) cc_votes ON cc_votes.comic_id = {$wpdb->posts}.ID";
		if ( $positive ) {
			$clauses['where'] .= ' AND cc_votes.total > 0';
		}
		if ( $sort ) {
			$clauses['orderby'] = 'COALESCE(cc_votes.total, 0) ' . ( 'asc' === $sort ? 'ASC' : 'DESC' )
			. ( $clauses['orderby'] ? ', ' . $clauses['orderby'] : '' );
		}
		return $clauses;
	},
	10,
	2
);

function cc_favorites_ids( $count ) {
	return cc_library_ids(
		array(
			'posts_per_page'        => $count,
			'cc_order_by_favorites' => true,
			'cc_has_favorites'      => true,
			'cache_results'         => false,
		)
	);
}

add_shortcode(
	'comic_reader_favorites',
	function ( $atts ) {
		if ( ! cc_library_options()['favorites'] ) {
			return '';
		}
		$atts  = shortcode_atts(
			array(
				'count' => 6,
				'title' => __( 'Reader Favorites', 'comic-calendar' ),
				'dates' => '1',
			),
			(array) $atts
		);
		$count = max( 1, min( 24, absint( $atts['count'] ) ) );
		$ids   = cc_favorites_ids( $count );
		return $ids ? '<div class="cc-library">' . cc_discovery_grid( $ids, sanitize_text_field( $atts['title'] ), array( 'date' => '1' === $atts['dates'] ) ) . '</div>' : '';
	}
);
