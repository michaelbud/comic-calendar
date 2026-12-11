<?php
/**
 * The original widget ID and controls, with additional discovery modes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cc_widget_modes() {
	return array(
		'random'     => __( 'Random comic', 'comic-calendar' ),
		'latest'     => __( 'Latest comic', 'comic-calendar' ),
		'featured'   => __( 'Star comic', 'comic-calendar' ),
		'archive'    => __( 'From the Archives', 'comic-calendar' ),
		'favorites'  => __( 'Reader Favorites', 'comic-calendar' ),
		'category'   => __( 'Comic category', 'comic-calendar' ),
		'tag'        => __( 'Comic tag', 'comic-calendar' ),
		'collection' => __( 'Curated collection', 'comic-calendar' ),
	);
}

function cc_widget_comics_markup( $ids, $spacing ) {
	if ( ! $ids ) {
		return '';
	}

	$style = 'display:flex;flex-direction:column;gap:' . absint( $spacing ) . 'px;';
	$html  = '<div class="cc-random-comic-widget" style="' . esc_attr( $style ) . '">';
	foreach ( $ids as $id ) {
		if ( ! cc_library_public( $id ) ) {
			continue;
		}
		$title = get_the_title( $id );
		$image = cc_library_image( $id, 'medium' );
		$html .= '<div class="cc-random-comic-item"><a href="' . esc_url( cc_get_comic_pretty_url( $id ) ) . '" aria-label="'
			. esc_attr( $title ) . '">' . ( $image ?: esc_html( $title ) ) . '</a></div>';
	}
	return $html . '</div>';
}

require_once CC_PLUGIN_PATH . 'includes/class-cc-random-comic-widget.php';

add_action(
	'widgets_init',
	function () {
		register_widget( 'CC_Random_Comic_Widget' );
	}
);
