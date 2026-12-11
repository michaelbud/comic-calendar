<?php
/**
 * Editorial library options and shared artwork renderers.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cc_library_defaults() {
	return array(
		'enabled'             => 0,
		'default_view'        => 'latest',
		'masthead'            => '',
		'subtitle'            => '',
		'default_author'      => '',
		'latest'              => 1,
		'gallery'             => 1,
		'calendar'            => 1,
		'latest_label'        => __( 'Latest Comic', 'comic-calendar' ),
		'gallery_label'       => __( 'Gallery', 'comic-calendar' ),
		'calendar_label'      => __( 'Calendar', 'comic-calendar' ),
		'nav_first'           => __( 'First', 'comic-calendar' ),
		'nav_previous'        => __( 'Previous', 'comic-calendar' ),
		'nav_random'          => __( 'Random Laugh', 'comic-calendar' ),
		'nav_next'            => __( 'Next', 'comic-calendar' ),
		'nav_latest'          => __( 'Latest', 'comic-calendar' ),
		'per_page'            => 24,
		'gallery_sort'        => 'newest',
		'dates'               => 1,
		'gallery_count'       => 1,
		'gallery_enlarge'     => 0,
		'filter_search'       => 1,
		'filter_category'     => 1,
		'filter_tag'          => 1,
		'filter_collection'   => 1,
		'filter_year'         => 1,
		'calendar_mode'       => 'year',
		'calendar_switch'     => 1,
		'missed'              => 1,
		'calendar_legend'     => 0,
		'show_title'          => 1,
		'show_date'           => 1,
		'caption'             => 0,
		'show_author'         => 0,
		'show_description'    => 0,
		'lightbox'            => 1,
		'lightbox_title'      => 1,
		'lightbox_date'       => 1,
		'lightbox_star'       => 1,
		'lightbox_share'      => 0,
		'sharing'             => 0,
		'share_linkedin'      => 1,
		'share_facebook'      => 1,
		'share_email'         => 1,
		'share_copy'          => 1,
		'share_native'        => 1,
		'picks'               => 1,
		'picks_label'         => __( "Editor's Picks", 'comic-calendar' ),
		'star_label'          => __( "Editor's Choice", 'comic-calendar' ),
		'collections'         => 0,
		'archive'             => 0,
		'archive_age'         => 90,
		'archive_days'        => 1,
		'archive_featured'    => 0,
		'archive_categories'  => '',
		'archive_collections' => '',
		'archive_title'       => __( 'From the Archives', 'comic-calendar' ),
		'related'             => 0,
		'related_count'       => 3,
		'related_dates'       => 1,
		'related_images'      => 1,
		'related_title'       => __( 'Related Comics', 'comic-calendar' ),
		'favorites'           => 0,
		'favorites_counts'    => 0,
		'favorites_label'     => __( 'Made Me Laugh', 'comic-calendar' ),
		'books'               => 0,
		'books_title'         => __( 'Books', 'comic-calendar' ),
		'copyright_title'     => '',
		'copyright_text'      => '',
		'copyright_image'     => 0,
		'copyright_link'      => '',
		'copyright_label'     => '',
		'attribution_title'   => '',
		'attribution_text'    => '',
		'attribution_image'   => 0,
		'attribution_link'    => '',
		'attribution_label'   => '',
		'disclaimer_title'    => '',
		'disclaimer_text'     => '',
		'disclaimer_image'    => 0,
		'disclaimer_link'     => '',
		'disclaimer_label'    => '',
		'external_title'      => '',
		'external_text'       => '',
		'external_image'      => 0,
		'external_link'       => '',
		'external_label'      => '',
	);
}

function cc_library_options() {
	return wp_parse_args( (array) get_option( 'cc_library_options', array() ), cc_library_defaults() );
}

function cc_register_comic_taxonomies() {
	$taxonomies = array(
		'cc_category' => array( __( 'Comic Categories', 'comic-calendar' ), true ),
		'cc_tag'      => array( __( 'Comic Tags', 'comic-calendar' ), false ),
	);
	foreach ( $taxonomies as $taxonomy => $config ) {
		register_taxonomy(
			$taxonomy,
			'cc_comic',
			array(
				'label'             => $config[0],
				'hierarchical'      => $config[1],
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'public'            => false,
				'rewrite'           => false,
			)
		);
	}
}
add_action( 'init', 'cc_register_comic_taxonomies' );

function cc_library_context_url() {
	$object = get_queried_object();
	return $object instanceof WP_Post && 'cc_comic' !== $object->post_type ? get_permalink( $object ) : cc_get_page_url();
}

function cc_library_url( $view, $args = array(), $base = '' ) {
	return add_query_arg( array_merge( array( 'cc_view' => $view ), $args ), $base ?: cc_get_page_url() );
}

function cc_library_star( $id ) {
	if ( '1' !== get_post_meta( $id, 'cc_featured', true ) ) {
		return '';
	}
	return '<span class="cc-library-star"><span aria-hidden="true">★</span> ' . esc_html( cc_library_options()['star_label'] ) . '</span>';
}

function cc_artwork_image( $attachment, $size, $attrs = array() ) {
	if ( 'full' !== $size ) {
		$full    = wp_get_attachment_image_src( $attachment, 'full' );
		$variant = wp_get_attachment_image_src( $attachment, $size );
		if ( $full && $variant && ! wp_image_matches_ratio( $full[1], $full[2], $variant[1], $variant[2] ) ) {
			$size = 'full';
		}
	}
	return wp_get_attachment_image( $attachment, $size, false, $attrs );
}

function cc_library_image( $id, $size = 'full', $primary = false ) {
	$attachment = get_post_thumbnail_id( $id );
	if ( ! $attachment ) {
		return '';
	}

	return cc_artwork_image(
		$attachment,
		$size,
		array(
			'alt'     => get_post_meta( $attachment, '_wp_attachment_image_alt', true ) ?: get_the_title( $id ),
			'loading' => $primary ? 'eager' : 'lazy',
		)
	);
}

function cc_library_time( $id ) {
	return '<time datetime="' . esc_attr( get_the_date( 'Y-m-d', $id ) ) . '">' . esc_html( get_the_date( '', $id ) ) . '</time>';
}

function cc_library_tile( $id, $args = array() ) {
	$args    = wp_parse_args(
		$args,
		array(
			'date'      => cc_library_options()['dates'],
			'image'     => true,
			'enlarge'   => false,
			'link_args' => array(),
			'gallery'   => false,
		)
	);
	$url     = cc_get_comic_pretty_url( $id );
	$link    = $args['link_args'] ? add_query_arg( $args['link_args'], $url ) : $url;
	$img     = $args['image'] ? cc_library_image( $id, 'medium_large' ) : '';
	$title   = '<h3>' . esc_html( get_the_title( $id ) ) . '</h3>';
	$date    = $args['date'] ? cc_library_time( $id ) : '';
	$star    = cc_library_star( $id );
	$enlarge = '';

	if ( $args['enlarge'] && $img ) {
		$label   = $args['gallery'] ? '<span class="cc-gallery-enlarge-icon" aria-hidden="true"></span>' : esc_html__( 'Enlarge', 'comic-calendar' );
		$enlarge = cc_library_image_link( $id, $label );
	}

	if ( $args['gallery'] ) {
		$visual = $img ?: '<span>' . esc_html__( 'Artwork unavailable', 'comic-calendar' ) . '</span>';
		$art    = '<span class="cc-gallery-artwork' . ( $img ? '' : ' cc-gallery-artwork-missing' ) . '">' . $visual . '</span>';
		$credit = $date || $star ? '<div class="cc-gallery-credit">' . $date . $star . '</div>' : '';
		$meta   = $credit || $enlarge ? '<div class="cc-gallery-meta">' . $credit . $enlarge . '</div>' : '';
		return '<article class="cc-library-tile"><a class="cc-library-tile-link" href="' . esc_url( $link ) . '">' . $art . $title . '</a>' . $meta . '</article>';
	}

	return '<article class="cc-library-tile"><a class="cc-library-tile-link" href="' . esc_url( $link ) . '">' . $img . $title . '</a>' . $date . $enlarge . $star . '</article>';
}

function cc_library_image_link( $id, $content, $chronological = false ) {
	$data = cc_lightbox_data( $id, $chronological );
	if ( ! $data ) {
		return $content;
	}
	wp_enqueue_script( 'cc-lightbox' );
	return '<a class="cc-lightbox-trigger" data-cc-lightbox="' . esc_attr( wp_json_encode( $data ) ) . '" href="'
		. esc_url( $data['image'] ) . '" aria-label="'
		/* translators: %s: the comic title. */
		. esc_attr( sprintf( __( 'Enlarge comic: %s', 'comic-calendar' ), get_the_title( $id ) ) ) . '">' . $content . '</a>';
}

function cc_library_latest( $id = 0 ) {
	if ( ! $id ) {
		$latest = cc_library_ids();
		$id     = $latest[0] ?? 0;
	}
	if ( ! cc_library_public( $id ) ) {
		return '<p>' . esc_html__( 'No comics found.', 'comic-calendar' ) . '</p>';
	}

	$options    = cc_library_options();
	$first_ids  = cc_library_ids(
		array(
			'orderby' => array(
				'date' => 'ASC',
				'ID'   => 'ASC',
			),
		)
	);
	$last_ids   = cc_library_ids();
	$first      = (int) ( $first_ids[0] ?? $id );
	$last       = (int) ( $last_ids[0] ?? $id );
	$previous   = cc_library_neighbor( $id, true );
	$next       = cc_library_neighbor( $id, false );
	$image      = cc_library_image( $id, 'full', true );
	$caption    = get_post_meta( $id, 'cc_caption', true );
	$visibility = get_post_meta( $id, 'cc_caption_visibility', true );
	$author     = get_post_meta( $id, 'cc_author', true ) ?: $options['default_author'];
	$transcript = get_post_meta( $id, 'cc_transcript', true );
	$post       = get_post( $id );
	$nav        = array(
		'first'    => (int) $id !== $first ? cc_get_comic_pretty_url( $first ) : '',
		'previous' => $previous ? cc_get_comic_pretty_url( $previous ) : '',
		'random'   => $first !== $last ? cc_library_random_url( $id ) : '',
		'next'     => $next ? cc_get_comic_pretty_url( $next ) : '',
		'latest'   => (int) $id !== $last ? cc_get_comic_pretty_url( $last ) : '',
	);

	ob_start();
	?>
	<article class="cc-library-reading" data-cc-lightbox-group>
		<?php if ( $options['show_title'] ) : ?>
			<h2><?php echo esc_html( get_the_title( $id ) ); ?></h2>
		<?php endif; ?>
		<div class="cc-comic-byline">
			<?php
			if ( $options['show_date'] ) {
				echo cc_library_time( $id );
			}
			?>
			<?php if ( $options['show_author'] && $author ) : ?>
				<span>
				<?php
				/* translators: %s: the author name. */
					echo esc_html( sprintf( __( 'By %s', 'comic-calendar' ), $author ) );
				?>
					</span>
			<?php endif; ?>
			<?php echo cc_library_star( $id ); ?>
		</div>
		<?php if ( $image || $caption ) : ?>
			<figure>
				<?php echo $image && $options['lightbox'] ? cc_library_image_link( $id, $image, true ) : $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress builds the image markup. ?>
				<?php if ( $caption && ( 'show' === $visibility || ( 'hide' !== $visibility && $options['caption'] ) ) ) : ?>
					<figcaption><?php echo esc_html( $caption ); ?></figcaption>
				<?php endif; ?>
			</figure>
		<?php endif; ?>
		<nav class="cc-library-strip-nav" aria-label="<?php esc_attr_e( 'Comic navigation', 'comic-calendar' ); ?>">
			<?php
			foreach ( $nav as $key => $url ) {
				echo cc_calendar_pager_link( $url, $options[ 'nav_' . $key ], $options[ 'nav_' . $key ], 'random' === $key ? 'cc-random-link' : '' );
			}
			?>
		</nav>
		<?php echo cc_appreciation_control( $id ); ?>
		<?php echo cc_sharing_controls( $id ); ?>
		<?php if ( $transcript ) : ?>
			<details class="cc-comic-transcript">
				<summary><?php esc_html_e( 'Comic transcript', 'comic-calendar' ); ?></summary>
				<?php echo wp_kses_post( wpautop( esc_html( $transcript ) ) ); ?>
			</details>
		<?php endif; ?>
		<?php if ( $options['show_description'] ) : ?>
			<div class="cc-comic-description"><?php echo wp_kses_post( wpautop( $post->post_excerpt ?: $post->post_content ) ); ?></div>
		<?php endif; ?>
	</article>
	<?php
	return ob_get_clean() . cc_discovery_sections( $id );
}

function cc_library_active_view() {
	$options = cc_library_options();
	if ( cc_library_explicit_id() || ( ! cc_library_param( 'cc_view' ) && cc_calendar_month( cc_library_param( 'cc_month' ) ) ) ) {
		return 'latest';
	}

	$view  = cc_library_param( 'cc_view', $options['default_view'] );
	$views = array( 'latest', 'gallery', 'calendar' );
	if ( in_array( $view, $views, true ) && $options[ $view ] ) {
		return $view;
	}
	foreach ( $views as $key ) {
		if ( $options[ $key ] ) {
			return $key;
		}
	}
	return 'latest';
}

function cc_library_render() {
	static $renders = 0;
	++$renders;

	$options = cc_library_options();
	$view    = cc_library_active_view();
	$base    = cc_library_context_url();
	$id      = cc_library_explicit_id();
	$html    = '<div class="cc-library">';
	$title   = get_the_title( get_queried_object_id() );
	if ( $options['masthead'] && $title !== $options['masthead'] ) {
		$html .= '<h2 class="cc-library-masthead">' . esc_html( $options['masthead'] ) . '</h2>';
	}
	if ( $options['subtitle'] ) {
		$html .= '<p class="cc-library-subtitle">' . esc_html( $options['subtitle'] ) . '</p>';
	}

	$html .= '<nav class="cc-library-tabs" aria-label="' . esc_attr__( 'Comic library', 'comic-calendar' ) . '">';
	foreach ( array( 'latest', 'gallery', 'calendar' ) as $key ) {
		if ( ! $options[ $key ] ) {
			continue;
		}
		$args = array();
		if ( 'gallery' === $key && $id && '1' === cc_library_param( 'cc_from_gallery' ) ) {
			$args = cc_gallery_url_args( cc_gallery_state() );
		} elseif ( 'calendar' === $key && $id > 0 ) {
			$args['cc_selected'] = $id;
		}
		$html .= '<a href="' . esc_url( cc_library_url( $key, $args, $base ) ) . '"' . ( $key === $view ? ' aria-current="page"' : '' )
			. '>' . esc_html( $options[ $key . '_label' ] ) . '</a>';
	}
	$html .= '</nav>';

	if ( 'gallery' === $view ) {
		$scope = 1 === $renders ? '' : cc_gallery_shortcode_scope( array( 'instance' => 'library-' . $renders ) );
		$html .= cc_library_gallery( array(), $scope, $base );
	} elseif ( 'calendar' === $view ) {
		$html .= cc_library_calendar( $base );
	} else {
		$html .= cc_library_latest( $id ?: cc_resolve_current_comic_id() );
	}

	return $html . cc_books_render() . cc_editorial_footer() . '</div>';
}

function cc_latest_shortcode() {
	return '<div class="cc-library">' . cc_library_latest() . '</div>';
}
add_shortcode( 'comic_latest', 'cc_latest_shortcode' );
