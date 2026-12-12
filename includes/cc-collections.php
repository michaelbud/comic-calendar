<?php
/**
 * Curated collections use a private taxonomy and a public, visibility-checked Gallery route.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	function () {
		register_taxonomy(
			'cc_collection',
			'cc_comic',
			array(
				'label'              => __( 'Comic Collections', 'comic-calendar' ),
				'hierarchical'       => true,
				'public'             => false,
				'publicly_queryable' => false,
				'show_ui'            => true,
				'show_admin_column'  => true,
				'show_in_rest'       => false,
				'rewrite'            => false,
				'query_var'          => false,
			)
		);
	}
);

function cc_editor_picks_collection_id() {
	return (int) get_option( 'cc_editor_picks_collection_id', 0 );
}

function cc_editor_picks_collection() {
	$id = cc_editor_picks_collection_id();
	return $id ? get_term( $id, 'cc_collection' ) : null;
}

function cc_editor_picks_label() {
	$term = cc_editor_picks_collection();
	return $term instanceof WP_Term ? $term->name : cc_library_options()['picks_label'];
}

/** Keep the legacy metadata available to existing featured widgets and queries. */
function cc_sync_editor_pick_meta( $id, $featured ) {
	if ( $featured ) {
		update_post_meta( $id, 'cc_featured', '1' );
	} else {
		delete_post_meta( $id, 'cc_featured' );
	}
}

function cc_set_comic_featured( $id, $featured ) {
	$term_id = cc_editor_picks_collection_id();
	if ( ! $term_id ) {
		return false;
	}

	$result = $featured
		? wp_add_object_terms( $id, $term_id, 'cc_collection' )
		: wp_remove_object_terms( $id, $term_id, 'cc_collection' );
	if ( is_wp_error( $result ) || ( false === $result && has_term( $term_id, 'cc_collection', $id ) ) ) {
		return false;
	}
	cc_sync_editor_pick_meta( $id, $featured );
	return true;
}

function cc_sync_editor_pick_relationship( $id, $term_taxonomy_ids, $taxonomy, $featured ) {
	if ( 'cc_collection' !== $taxonomy || 'cc_comic' !== get_post_type( $id ) ) {
		return;
	}
	$term = cc_editor_picks_collection();
	if ( $term instanceof WP_Term && in_array( (int) $term->term_taxonomy_id, array_map( 'intval', (array) $term_taxonomy_ids ), true ) ) {
		cc_sync_editor_pick_meta( $id, $featured );
	}
}
add_action(
	'added_term_relationship',
	function ( $id, $term_taxonomy_id, $taxonomy ) {
		cc_sync_editor_pick_relationship( $id, $term_taxonomy_id, $taxonomy, true );
	},
	10,
	3
);
add_action(
	'deleted_term_relationships',
	function ( $id, $term_taxonomy_ids, $taxonomy ) {
		cc_sync_editor_pick_relationship( $id, $term_taxonomy_ids, $taxonomy, false );
		if ( 'cc_collection' === $taxonomy && 'cc_comic' === get_post_type( $id ) ) {
			cc_purge_public_comic_pages( $id );
		}
	},
	10,
	3
);

function cc_migrate_editor_picks_collection() {
	$term_id = cc_editor_picks_collection_id();
	if ( $term_id && term_exists( $term_id, 'cc_collection' ) ) {
		return;
	}

	$existing = get_term_by( 'slug', 'editors-picks', 'cc_collection' );
	$new_id   = $existing ? (int) $existing->term_id : 0;
	if ( ! $new_id ) {
		$term = wp_insert_term( cc_library_options()['picks_label'], 'cc_collection', array( 'slug' => 'editors-picks' ) );
		if ( is_wp_error( $term ) && 'term_exists' !== $term->get_error_code() ) {
			return;
		}
		$new_id = is_wp_error( $term ) ? (int) $term->get_error_data( 'term_exists' ) : (int) $term['term_id'];
	}
	if ( ! $new_id ) {
		return;
	}
	if ( ! metadata_exists( 'term', $new_id, 'cc_collection_visibility' ) ) {
		update_term_meta( $new_id, 'cc_collection_visibility', 'published' );
		if ( 'published' !== get_term_meta( $new_id, 'cc_collection_visibility', true ) ) {
			return;
		}
	}

	$comics = new WP_Query(
		array(
			'post_type'      => 'cc_comic',
			'post_status'    => array_values( get_post_stati() ),
			'posts_per_page' => -1,
			'no_found_rows'  => true,
			'fields'         => 'ids',
			'meta_key'       => 'cc_featured',
			'meta_value'     => '1',
		)
	);
	foreach ( $comics->posts as $id ) {
		$result = wp_add_object_terms( $id, $new_id, 'cc_collection' );
		if ( is_wp_error( $result ) || false === $result ) {
			return;
		}
	}
	$members = get_objects_in_term( $new_id, 'cc_collection' );
	if ( is_wp_error( $members ) ) {
		return;
	}
	foreach ( $members as $id ) {
		if ( 'cc_comic' === get_post_type( $id ) ) {
			cc_sync_editor_pick_meta( $id, true );
		}
	}
	update_option( 'cc_editor_picks_collection_id', $new_id );
}
add_action( 'init', 'cc_migrate_editor_picks_collection', 11 );

function cc_collection_is_public( $term_id ) {
	$options = cc_library_options();
	$enabled = (int) $term_id === cc_editor_picks_collection_id() ? $options['picks'] : $options['collections'];
	return $enabled && 'published' === get_term_meta( $term_id, 'cc_collection_visibility', true );
}

function cc_collection_by_slug( $slug ) {
	if ( ! $slug ) {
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

add_filter(
	'posts_orderby',
	function ( $orderby, $query ) {
		$ids = $query->get( 'cc_collection_order' );
		if ( ! $ids ) {
			return $orderby;
		}
		global $wpdb;
		// IDs are cast individually before building the FIELD list.
		$list = implode( ',', array_map( 'absint', $ids ) );
		return "FIELD({$wpdb->posts}.ID, $list) = 0, FIELD({$wpdb->posts}.ID, $list), " . $orderby;
	},
	10,
	2
);

function cc_collection_intro( WP_Term $term ) {
	$cover = absint( get_term_meta( $term->term_id, 'cc_collection_cover', true ) );
	$html  = $cover ? cc_artwork_image( $cover, 'medium_large', array( 'loading' => 'lazy' ) ) : '';
	if ( $term->description ) {
		$html .= '<div>' . wp_kses_post( wpautop( $term->description ) ) . '</div>';
	}
	return $html ? '<div class="cc-collection-intro">' . $html . '</div>' : '';
}

function cc_available_collections() {
	$terms = cc_public_terms( 'cc_collection' );
	usort(
		$terms,
		function ( $left, $right ) {
			$picks_id       = cc_editor_picks_collection_id();
			$picks          = ( (int) $right->term_id === $picks_id ) <=> ( (int) $left->term_id === $picks_id );
			$left_featured  = (int) get_term_meta( $left->term_id, 'cc_collection_featured', true );
			$right_featured = (int) get_term_meta( $right->term_id, 'cc_collection_featured', true );
			return $picks ?: ( $right_featured <=> $left_featured ) ?: strnatcasecmp( $left->name, $right->name );
		}
	);
	return $terms;
}

function cc_collections_index( $base, $group, $view = 'gallery', $args = array(), $active = '' ) {
	$terms = cc_available_collections();
	if ( ! $terms && ! $active ) {
		return '';
	}

	ob_start();
	?>
	<details class="cc-gallery-disclosure cc-gallery-collections" name="<?php echo esc_attr( $group ); ?>">
		<summary><?php esc_html_e( 'Collections', 'comic-calendar' ); ?></summary>
		<ul class="cc-gallery-disclosure-panel">
			<?php if ( $active ) : ?>
				<li><a href="<?php echo esc_url( cc_library_url( $view, $args, $base ) ); ?>"><?php esc_html_e( 'All comics', 'comic-calendar' ); ?></a></li>
			<?php endif; ?>
			<?php foreach ( $terms as $term ) : ?>
				<li><a href="<?php echo esc_url( cc_library_url( $view, array( 'cc_collection' => $term->slug ) + $args, $base ) ); ?>" <?php if ( $active === $term->slug ) { echo 'aria-current="page"'; } ?>><?php echo esc_html( $term->name ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</details>
	<?php
	return ob_get_clean();
}

add_action(
	'template_redirect',
	function () {
		$slug = cc_library_param( 'cc_collection' );
		if ( $slug && cc_is_display_page() && ! cc_library_explicit_id() && in_array( cc_library_param( 'cc_view' ), array( 'gallery', 'calendar' ), true ) && ! cc_collection_by_slug( sanitize_title( $slug ) ) ) {
			cc_set_comic_404();
		}
	},
	1
);

add_shortcode(
	'comic_collection',
	function ( $atts ) {
		$atts = (array) $atts;
		$term = cc_collection_by_slug( sanitize_title( $atts['slug'] ?? '' ) );
		if ( ! $term ) {
			return '';
		}
		$atts['collection'] = $term->slug;
		return cc_gallery_shortcode( $atts );
	}
);
