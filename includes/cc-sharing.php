<?php
/**
 * Canonical sharing controls and artwork data for the lightbox.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cc_sharing_controls( $id, $include_copy = true ) {
	$options = cc_library_options();
	if ( ! $options['sharing'] || ! cc_library_public( $id ) ) {
		return '';
	}

	$url   = cc_get_comic_pretty_url( $id );
	$title = wp_strip_all_tags( get_the_title( $id ) );
	$links = array(
		'linkedin' => array( __( 'LinkedIn', 'comic-calendar' ), 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode( $url ) ),
		'facebook' => array( __( 'Facebook', 'comic-calendar' ), 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $url ) ),
		'email'    => array( __( 'Email', 'comic-calendar' ), 'mailto:?subject=' . rawurlencode( $title ) . '&body=' . rawurlencode( $url ) ),
	);
	$items = '';
	foreach ( $links as $key => $link ) {
		if ( $options[ 'share_' . $key ] ) {
			$items .= '<a href="' . esc_url( $link[1] ) . '">' . esc_html( $link[0] ) . '</a>';
		}
	}
	foreach ( array(
		'copy'   => __( 'Copy Link', 'comic-calendar' ),
		'native' => __( 'Share', 'comic-calendar' ),
	) as $key => $label ) {
		if ( $options[ 'share_' . $key ] && ( 'copy' !== $key || $include_copy ) ) {
			$items .= '<button hidden type="button" data-cc-share-action="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</button>';
		}
	}
	if ( ! $items ) {
		return '';
	}

	cc_enqueue_interactions();
	return '<div class="cc-sharing" role="group" aria-label="' . esc_attr__( 'Share comic', 'comic-calendar' ) . '" data-cc-share-url="' . esc_url( $url )
		. '" data-cc-share-title="' . esc_attr( $title ) . '">' . $items
		. '<span class="cc-share-feedback" data-cc-share-feedback role="status"></span></div>';
}

function cc_comic_actions( $id ) {
	$options      = cc_library_options();
	$appreciation = cc_appreciation_control( $id );
	$copy_link    = $options['share_copy'] && ( $appreciation || $options['sharing'] ) && cc_library_public( $id );
	if ( ! $appreciation && ! $copy_link ) {
		return '';
	}

	ob_start();
	?>
	<div class="cc-comic-actions">
		<?php echo $appreciation; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The reaction renderer escapes its output. ?>
		<?php if ( $copy_link ) : ?>
			<?php cc_enqueue_interactions(); ?>
			<div class="cc-copy-link" data-cc-share-url="<?php echo esc_url( cc_get_comic_pretty_url( $id ) ); ?>">
				<button hidden type="button" data-cc-share-action="copy" aria-label="<?php esc_attr_e( 'Copy comic link', 'comic-calendar' ); ?>" title="<?php esc_attr_e( 'Copy comic link', 'comic-calendar' ); ?>">
					<span aria-hidden="true">🔗</span>
				</button>
				<div class="cc-copy-link-popover">
					<span class="cc-share-feedback" data-cc-share-feedback role="status"></span>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}

function cc_lightbox_data( $id, $chronological = false ) {
	$options    = cc_library_options();
	$attachment = get_post_thumbnail_id( $id );
	$image      = $attachment ? wp_get_attachment_image_url( $attachment, 'full' ) : '';
	if ( ! $image ) {
		return array();
	}

	$title = wp_strip_all_tags( get_the_title( $id ) );
	$data  = array(
		'image'     => $image,
		'alt'       => get_post_meta( $attachment, '_wp_attachment_image_alt', true ) ?: $title,
		'title'     => $options['lightbox_title'] ? $title : '',
		'date'      => $options['lightbox_date'] ? get_the_date( '', $id ) : '',
		'star'      => $options['lightbox_star'] && '1' === get_post_meta( $id, 'cc_featured', true ) ? $options['star_label'] : '',
		'permalink' => cc_get_comic_pretty_url( $id ),
		'sharing'   => $options['lightbox_share'] ? cc_sharing_controls( $id ) : '',
	);
	if ( $chronological ) {
		foreach ( array(
			'previous' => true,
			'next'     => false,
		) as $key => $previous ) {
			$neighbor     = cc_library_neighbor( $id, $previous, true );
			$data[ $key ] = $neighbor ? rest_url( 'comic-calendar/v1/artwork/' . $neighbor ) : '';
		}
	}
	return $data;
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'comic-calendar/v1',
			'/artwork/(?P<id>[1-9][0-9]*)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $request ) {
					$id = filter_var( $request->get_url_params()['id'], FILTER_VALIDATE_INT );
					if ( ! $id || ! cc_library_options()['lightbox'] || ! cc_library_public( $id ) ) {
						return new WP_Error( 'cc_artwork_unavailable', __( 'Comic artwork was not found.', 'comic-calendar' ), array( 'status' => 404 ) );
					}
					$data = cc_lightbox_data( $id, true );
					if ( ! $data ) {
						return new WP_Error( 'cc_artwork_unavailable', __( 'Comic artwork was not found.', 'comic-calendar' ), array( 'status' => 404 ) );
					}

					$response = new WP_REST_Response( $data );
					$response->header( 'Cache-Control', 'no-store, max-age=0' );
					return $response;
				},
			)
		);
	}
);
