<?php
/**
 * Optional local large-library smoke test.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'CC_SEED_TEST_FIXTURES' ) || ! in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) || ! get_option( 'cc_test_fixtures' ) ) {
	throw new RuntimeException( 'Use the disposable Comic Calendar fixture site with explicit test opt-in.' );
}

function cc_run_scale_test() {
	$ids   = array();
	$count = max( 500, min( 10000, absint( getenv( 'CC_SCALE_COUNT' ) ?: 2500 ) ) );
	$start = new DateTimeImmutable( '2015-01-01 08:00:00', wp_timezone() );

	try {
		for ( $index = 0; $index < $count; ++$index ) {
			$date = $start->modify( '+' . $index . ' days' )->format( 'Y-m-d H:i:s' );
			$id   = wp_insert_post(
				array(
					'post_type'   => 'cc_comic',
					'post_status' => 'publish',
					'post_title'  => 'Performance fixture ledger ' . $index,
					'post_date'   => $date,
				),
				true
			);

			if ( is_wp_error( $id ) ) {
				throw new RuntimeException( $id->get_error_message() );
			}
			$ids[] = $id;
		}

		$gallery  = cc_gallery_state( array( 'count' => 24 ) );
		$base     = microtime( true );
		$results  = cc_gallery_query( array_merge( $gallery, array( 'search' => 'performance fixture ledger' ) ) );
		$search   = ( microtime( true ) - $base ) * 1000;
		$base     = microtime( true );
		$month    = cc_calendar_posts_by_day( 2018, 2 );
		$calendar = ( microtime( true ) - $base ) * 1000;
		$random   = cc_library_random_ids( 1, $ids[0] );

		if ( 24 !== count( $results->posts ) || $count !== (int) $results->found_posts || count( $month ) > 28 || ! $month || ! $random || (int) $random[0] === $ids[0] ) {
			throw new RuntimeException( 'Large-library results exceeded the requested scope or omitted expected fixtures.' );
		}

		WP_CLI::log( sprintf( 'Gallery search found %d matches in %.1f ms and returned %d. The monthly query loaded %d dates in %.1f ms.', $count, $search, count( $results->posts ), count( $month ), $calendar ) );
	} finally {
		foreach ( $ids as $id ) {
			wp_delete_post( $id, true );
		}
	}
	WP_CLI::success( 'Large-library check passed and its generated comics were removed.' );
}
cc_run_scale_test();
