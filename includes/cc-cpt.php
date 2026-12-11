<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cc_register_cpt() {
	$labels = array(
		'name'          => __( 'Comics', 'comic-calendar' ),
		'singular_name' => __( 'Comic', 'comic-calendar' ),
		'menu_name'     => __( 'Comics', 'comic-calendar' ),
		'add_new_item'  => __( 'Add New Comic', 'comic-calendar' ),
		'edit_item'     => __( 'Edit Comic', 'comic-calendar' ),
		'view_item'     => __( 'View Comic', 'comic-calendar' ),
		'all_items'     => __( 'All Comics', 'comic-calendar' ),
		'search_items'  => __( 'Search Comics', 'comic-calendar' ),
		'not_found'     => __( 'No comics found.', 'comic-calendar' ),
	);

	$args = array(
		'labels'          => $labels,
		'public'          => true,
		'show_in_menu'    => true,
		'query_var'       => true,
		'rewrite'         => array( 'slug' => 'comic-strip' ), // Default slug for the individual post (canonical)
		'capability_type' => 'post',
		'has_archive'     => true,
		'menu_position'   => 5,
		'menu_icon'       => 'dashicons-calendar-alt',
		'supports'        => array( 'title', 'editor', 'thumbnail', 'excerpt', 'comments' ),
	);

	register_post_type( 'cc_comic', $args );
}
add_action( 'init', 'cc_register_cpt' );
