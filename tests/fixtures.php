<?php
/**
 * Seed a disposable WordPress installation via WP-CLI.
 *
 * CC_SEED_TEST_FIXTURES=1 wp eval-file tests/fixtures.php
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) || '1' !== getenv( 'CC_SEED_TEST_FIXTURES' ) ) {
	throw new RuntimeException( 'Comic Calendar fixtures require explicit opt-in on a local or development WP-CLI installation.' );
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

function cc_fixture_id( $result ) {
	if ( is_wp_error( $result ) || ! $result ) {
		WP_CLI::error( is_wp_error( $result ) ? $result->get_error_message() : 'Fixture could not be created.' );
	}
	return (int) $result;
}

/** Draw original test art with a border and caption that make clipping easy to spot. */
function cc_fixture_image( $id, $width, $height, $caption ) {
	if ( get_post_thumbnail_id( $id ) ) {
		return;
	}

	$art   = imagecreatetruecolor( $width, $height );
	$paper = imagecolorallocate( $art, 252, 249, 240 );
	$ink   = imagecolorallocate( $art, 27, 25, 26 );
	$gray  = imagecolorallocate( $art, 215, 210, 194 );
	imagefill( $art, 0, 0, $paper );
	imagesetthickness( $art, 3 );
	imagerectangle( $art, 16, 16, $width - 17, $height - 17, $ink );
	$floor = (int) ( $height * .72 );
	imageline( $art, 32, $floor, $width - 33, $floor, $ink );

	$middle = (int) ( $width / 2 );
	$figure = (int) ( $width * .28 );
	$head   = (int) ( $height * .35 );
	imagefilledellipse( $art, $figure, $head, 58, 70, $gray );
	imageellipse( $art, $figure, $head, 58, 70, $ink );
	imagearc( $art, $figure + 8, $head + 8, 29, 22, 0, 180, $ink );
	imagefilledellipse( $art, $figure + 10, $head - 6, 4, 4, $ink );
	imageline( $art, $figure, $head + 35, $figure - 20, $floor - 12, $ink );
	imageline( $art, $figure - 20, $floor - 12, $figure + 14, $floor, $ink );
	imageline( $art, $figure - 7, $head + 70, $middle, $floor - 75, $ink );

	imagefilledrectangle( $art, $middle - 19, $floor - 74, $width - 55, $floor - 54, $gray );
	imagerectangle( $art, $middle - 19, $floor - 74, $width - 55, $floor - 54, $ink );
	imageline( $art, $middle, $floor - 54, $middle, $floor, $ink );
	imageline( $art, $width - 75, $floor - 54, $width - 75, $floor, $ink );
	for ( $sheet = 0; $sheet < 5; ++$sheet ) {
		$y = $floor - 78 - 6 * $sheet;
		imageline( $art, $middle + 35 - $sheet * 2, $y, $width - 80 - $sheet, $y, $ink );
	}

	$font  = 5;
	$lines = explode( "\n", wordwrap( $caption, (int) ( ( $width - 64 ) / imagefontwidth( $font ) ) ) );
	foreach ( $lines as $index => $line ) {
		$x = max( 25, (int) ( ( $width - strlen( $line ) * imagefontwidth( $font ) ) / 2 ) );
		imagestring( $art, $font, $x, $floor + 26 + $index * 19, $line, $ink );
	}

	$file = wp_tempnam( 'comic-fixture.png' );
	imagepng( $art, $file );
	imagedestroy( $art );
	$attachment = cc_fixture_id(
		media_handle_sideload(
			array(
				'name'     => 'comic-fixture-' . $id . '.png',
				'tmp_name' => $file,
			),
			$id
		)
	);
	update_post_meta( $attachment, '_wp_attachment_image_alt', 'Line drawing of a person at a desk with a stack of papers.' );
	set_post_thumbnail( $id, $attachment );
}

function cc_seed_test_comics() {
	$fixtures = get_option( 'cc_test_fixtures', array() );
	foreach ( array(
		'library'    => 'Comic Library',
		'shortcodes' => 'Comic Samples',
		'monthly'    => 'Monthly Samples',
		'annual'     => 'Annual Samples',
	) as $key => $title ) {
		if ( empty( $fixtures[ $key ] ) || ! get_post( $fixtures[ $key ] ) ) {
			$contents         = array(
				'library'    => '[comic_calendar]',
				'shortcodes' => "[comic_gallery instance=\"portrait\" count=\"2\"]\n\n[comic_gallery instance=\"landscape\" count=\"3\"]",
				'monthly'    => '[comic_calendar view="month"]',
				'annual'     => '[comic_calendar view="year"]',
			);
			$fixtures[ $key ] = cc_fixture_id(
				wp_insert_post(
					array(
						'post_type'    => 'page',
						'post_status'  => 'publish',
						'post_title'   => $title,
						'post_content' => $contents[ $key ],
					),
					true
				)
			);
		}
	}
	update_option( 'cc_comic_page_id', $fixtures['library'] );
	update_option( 'cc_calendar_title', 'Comic Calendar' );

	$latest = current_datetime()->modify( '-2 days' )->format( 'Y-m-d 11:15:00' );
	$next   = current_datetime()->modify( '+2 days' )->format( 'Y-m-d 11:15:00' );
	$rows   = array(
		'oldest'   => array( 'The Paper Trail', '2019-01-21 13:30:00', 'publish', 1000, 520, 'We went paperless. This is the backup.', 'carbonless ledger' ),
		'leap_one' => array( 'The Leap Day Ledger', '2024-02-29 11:15:00', 'publish', 600, 880, 'An extra day, and we still missed the deadline.', 'magnolia punchline' ),
		'leap_two' => array( 'A Balanced Approach', '2024-02-29 11:15:00', 'publish', 960, 600, 'Your proposal balances. Now explain where it went.', 'periwinkle transcript' ),
		'square'   => array( 'Forecast, with Cloud Cover', '2025-05-15 08:30:00', 'publish', 720, 720, 'We plan for all outcomes, including a second forecast.', 'tungsten excerpt' ),
		'missing'  => array( 'Artwork Pending', '2025-05-16 08:30:00', 'publish', 0, 0, '', 'zephyr editorial' ),
		'latest'   => array( 'The Last Word', $latest, 'publish', 1200, 750, 'I finished the meeting minutes. The meeting took hours.', 'cobalt latest' ),
		'draft'    => array( 'Fixture Draft Vault', '2025-01-12 12:00:00', 'draft', 0, 0, '', 'restricted fixture' ),
		'private'  => array( 'Fixture Private Vault', '2025-01-13 12:00:00', 'private', 0, 0, '', 'restricted fixture' ),
		'password' => array( 'Fixture Password Vault', '2025-01-14 12:00:00', 'publish', 0, 0, '', 'restricted fixture' ),
		'future'   => array( 'Fixture Scheduled Vault', $next, 'future', 0, 0, '', 'restricted fixture' ),
		'trash'    => array( 'Fixture Trashed Vault', '2025-01-15 12:00:00', 'draft', 0, 0, '', 'restricted fixture' ),
	);
	foreach ( $rows as $key => $row ) {
		list( $title, $date, $status, $width, $height, $caption, $search ) = $row;
		if ( empty( $fixtures[ $key ] ) || ! get_post( $fixtures[ $key ] ) ) {
			$fixtures[ $key ] = cc_fixture_id(
				wp_insert_post(
					array(
						'post_type'     => 'cc_comic',
						'post_status'   => $status,
						'post_title'    => $title,
						'post_date'     => $date,
						'post_password' => 'password' === $key ? 'test-protection' : '',
						'post_excerpt'  => 'square' === $key ? $search : '',
						'post_content'  => 'missing' === $key ? $search : '',
					),
					true
				)
			);
		}
		$id = $fixtures[ $key ];
		if ( 'trash' === $key && 'trash' !== get_post_status( $id ) ) {
			wp_trash_post( $id );
		}
		if ( $width ) {
			cc_fixture_image( $id, $width, $height, $caption );
			update_post_meta( $id, 'cc_caption', 'leap_one' === $key ? $search . '. ' . $caption : $caption );
			update_post_meta( $id, 'cc_transcript', 'leap_two' === $key ? $search : 'A person sits behind a tall stack of paperwork.' );
		}
	}
	foreach ( array( 'leap_two', 'latest' ) as $key ) {
		if ( function_exists( 'cc_editor_picks_collection_id' ) ) {
			cc_set_comic_featured( $fixtures[ $key ], true );
		} else {
			update_post_meta( $fixtures[ $key ], 'cc_featured', '1' );
		}
	}
	update_post_meta( $fixtures['latest'], 'cc_author', 'Test Cartoonist' );

	if ( taxonomy_exists( 'cc_category' ) ) {
		wp_set_object_terms( $fixtures['leap_one'], 'Deadline Department', 'cc_category' );
		wp_set_object_terms( $fixtures['leap_two'], 'Deadline Department', 'cc_category' );
		wp_set_object_terms( $fixtures['latest'], 'Deadline Department', 'cc_category' );
		wp_set_object_terms( $fixtures['square'], 'Forecast desk', 'cc_tag' );
		wp_set_object_terms( $fixtures['password'], 'Protected Term', 'cc_tag' );
	}
	if ( taxonomy_exists( 'cc_collection' ) ) {
		foreach ( array(
			'test-desk'     => 'Published',
			'hidden-annual' => 'Hidden',
		) as $slug => $label ) {
			$term = term_exists( $slug, 'cc_collection' );
			if ( ! $term ) {
				$term = wp_insert_term( $label . ' Collection', 'cc_collection', array( 'slug' => $slug ) );
			}
			if ( is_wp_error( $term ) ) {
				WP_CLI::error( $term->get_error_message() );
			}
			$term_id = (int) $term['term_id'];
			update_term_meta( $term_id, 'cc_collection_visibility', 'Published' === $label ? 'published' : 'hidden' );
			wp_set_object_terms( $fixtures['leap_one'], array( $term_id ), 'cc_collection', true );
			if ( 'Published' === $label ) {
				wp_set_object_terms( $fixtures['leap_two'], array( $term_id ), 'cc_collection', true );
				update_term_meta( $term_id, 'cc_collection_featured', 1 );
				update_term_meta( $term_id, 'cc_collection_order', array( $fixtures['leap_two'], $fixtures['leap_one'] ) );
			}
		}
	}
	if ( post_type_exists( 'cc_book' ) ) {
		foreach ( array(
			'book_first'  => array( 'Proof Copy', 1 ),
			'book_second' => array( 'The Second Edition', 2 ),
		) as $key => $book ) {
			if ( empty( $fixtures[ $key ] ) || ! get_post( $fixtures[ $key ] ) ) {
				$fixtures[ $key ] = cc_fixture_id(
					wp_insert_post(
						array(
							'post_type'    => 'cc_book',
							'post_status'  => 'publish',
							'post_title'   => $book[0],
							'menu_order'   => $book[1],
							'post_content' => 'An anthology for exercising the book promotion template on a disposable site.',
						),
						true
					)
				);
			}
			update_post_meta( $fixtures[ $key ], 'cc_book_link', 'https://example.com/books' );
			update_post_meta( $fixtures[ $key ], 'cc_book_button', 'Browse this book' );
			update_post_meta( $fixtures[ $key ], 'cc_book_date', '2025-01-05' );
			set_post_thumbnail( $fixtures[ $key ], get_post_thumbnail_id( $fixtures['leap_one'] ) );
		}
	}

	if ( false === get_option( 'widget_cc_random_comic_widget', false ) ) {
		update_option(
			'widget_cc_random_comic_widget',
			array(
				2              => array(
					'title'           => 'Test Widget',
					'comic_selection' => 'featured',
					'comic_count'     => 2,
					'comic_spacing'   => 13,
				),
				'_multiwidget' => 1,
			)
		);
	}
	update_option( 'cc_test_fixtures', $fixtures, false );
	flush_rewrite_rules( false );
	WP_CLI::success( 'Comic Calendar fixtures are ready.' );
}
cc_seed_test_comics();
