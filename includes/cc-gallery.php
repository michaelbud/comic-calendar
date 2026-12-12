<?php
/**
 * Search, named Gallery filters and paginated editorial grids.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cc_gallery_sort_labels( $collection = false ) {
	$labels = array(
		'newest' => __( 'Newest first', 'comic-calendar' ),
		'oldest' => __( 'Oldest first', 'comic-calendar' ),
		'title'  => __( 'Title A–Z', 'comic-calendar' ),
	);
	if ( cc_library_options()['favorites'] ) {
		$labels['favorites'] = __( 'Reader Favorites', 'comic-calendar' );
	}
	if ( $collection && cc_collection_sort_ids( $collection ) ) {
		$labels = array( 'curated' => __( 'Curated order', 'comic-calendar' ) ) + $labels;
	}
	return $labels;
}

function cc_gallery_fields() {
	return array( 'search', 'category', 'tag', 'collection', 'filter_year', 'sort', 'picks', 'only_favorites', 'gallery_page' );
}

function cc_gallery_key( $scope, $field ) {
	return 'cc_' . ( $scope ? $scope . '_' : '' ) . $field;
}

function cc_gallery_state( $atts = array(), $scope = '' ) {
	$options = cc_library_options();
	$atts    = shortcode_atts(
		array(
			'count'      => 0,
			'category'   => '',
			'tag'        => '',
			'collection' => '',
			'featured'   => '0',
			'sort'       => '',
			'year'       => '',
			'dates'      => '',
			'enlarge'    => '',
			'filters'    => '1',
			'instance'   => '',
		),
		(array) $atts
	);
	$data    = array();
	foreach ( cc_gallery_fields() as $field ) {
		$data[ $field ] = cc_library_param( cc_gallery_key( $scope, $field ) );
	}

	$picks_id   = cc_editor_picks_collection_id();
	$slug       = sanitize_title( $atts['collection'] ?: $data['collection'] );
	$collection = cc_collection_by_slug( $slug );
	$sorts      = cc_gallery_sort_labels( $collection );
	$default    = $atts['sort'] ?: ( isset( $sorts['curated'] ) ? 'curated' : $options['gallery_sort'] );
	$sort       = $data['sort'] ?: $default;
	$year       = $atts['year'] ?: ( $options['filter_year'] ? $data['filter_year'] : '' );

	return array(
		'search'          => $options['filter_search'] ? wp_html_excerpt( $data['search'], 200, '' ) : '',
		'category'        => sanitize_title( $atts['category'] ?: ( $options['filter_category'] ? $data['category'] : '' ) ),
		'tag'             => sanitize_title( $atts['tag'] ?: ( $options['filter_tag'] ? $data['tag'] : '' ) ),
		'collection'      => $slug,
		'collection_term' => $collection,
		'filter_year'     => cc_calendar_year( $year, 0 ),
		'sort'            => isset( $sorts[ $sort ] ) ? $sort : 'newest',
		'default_sort'    => isset( $sorts[ $default ] ) ? $default : 'newest',
		'picks'           => '1' === (string) $atts['featured'] || ( $options['picks'] && '1' === $data['picks'] && ( ! $picks_id || cc_collection_is_public( $picks_id ) ) ),
		'only_favorites'  => $options['favorites'] && '1' === $data['only_favorites'],
		'gallery_page'    => max( 1, min( 100000, absint( $data['gallery_page'] ) ) ),
		'count'           => max( 1, min( 100, absint( $atts['count'] ?: $options['per_page'] ) ) ),
		'dates'           => '' === $atts['dates'] ? $options['dates'] : '1' === (string) $atts['dates'],
		'enlarge'         => $options['lightbox'] && ( '' === $atts['enlarge'] ? $options['gallery_enlarge'] : '1' === (string) $atts['enlarge'] ),
		'filters'         => '0' !== (string) $atts['filters'],
	);
}

/** Keep the URL state of adjacent shortcodes when one filter form is submitted. */
function cc_gallery_other_args( $scope ) {
	$own     = array_map(
		function ( $field ) use ( $scope ) {
			return cc_gallery_key( $scope, $field );
		},
		cc_gallery_fields()
	);
	$allowed = implode( '|', cc_gallery_fields() );
	$args    = array();
	foreach ( array_keys( $_GET ) as $key ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Names of read-only URL filters.
		if ( ! in_array( $key, $own, true ) && preg_match( '/^cc_(?:[a-z0-9_-]{1,40}_)?(?:' . $allowed . ')$/D', $key ) ) {
			$value = cc_library_param( $key );
			if ( '' !== $value ) {
				$args[ $key ] = wp_html_excerpt( $value, 200, '' );
			}
		}
	}
	if ( $scope ) {
		foreach ( array( 'cc_view', 'cc_month', 'cc_year', 'cc_selected', 'comic', 'cc_comic_id', 'cc_from_gallery' ) as $key ) {
			$value = cc_library_param( $key );
			if ( '' !== $value ) {
				$args[ $key ] = $value;
			}
		}
	}
	return $args;
}

function cc_gallery_url_args( $state, $scope = '', $page = null ) {
	$args = $scope ? array() : array( 'cc_view' => 'gallery' );
	foreach ( cc_gallery_fields() as $field ) {
		if ( 'gallery_page' === $field ) {
			$value = $page ?? $state[ $field ];
			$value = $value > 1 ? $value : 0;
		} else {
			$value = $state[ $field ];
		}
		if ( $value ) {
			$args[ cc_gallery_key( $scope, $field ) ] = $value;
		}
	}
	return $args;
}

function cc_gallery_query( $state ) {
	$args = array(
		'posts_per_page'    => $state['count'],
		'paged'             => $state['gallery_page'],
		'no_found_rows'     => false,
		'cc_library_search' => $state['search'],
	);
	if ( 'curated' === $state['sort'] ) {
		$args['cc_collection_order'] = cc_collection_sort_ids( $state['collection_term'] );
	} elseif ( 'oldest' === $state['sort'] ) {
		$args['orderby'] = array(
			'date' => 'ASC',
			'ID'   => 'ASC',
		);
	} elseif ( 'title' === $state['sort'] ) {
		$args['orderby'] = array(
			'title' => 'ASC',
			'ID'    => 'ASC',
		);
	} elseif ( 'favorites' === $state['sort'] ) {
		$args['cc_order_by_favorites'] = true;
		$args['cache_results']         = false;
	}
	if ( $state['only_favorites'] ) {
		$args['cc_has_favorites'] = true;
		$args['cache_results']    = false;
	}
	if ( $state['filter_year'] ) {
		$args['date_query'] = cc_calendar_date_query( $state['filter_year'] );
	}
	if ( $state['picks'] ) {
		$picks_id = cc_editor_picks_collection_id();
		if ( $picks_id ) {
			$args['tax_query'][] = array(
				'taxonomy'         => 'cc_collection',
				'field'            => 'term_id',
				'terms'            => $picks_id,
				'include_children' => false,
			);
		} else {
			$args['meta_query'] = array(
				array(
					'key'   => 'cc_featured',
					'value' => '1',
				),
			);
		}
	}
	foreach ( array(
		'cc_category'   => 'category',
		'cc_tag'        => 'tag',
		'cc_collection' => 'collection',
	) as $taxonomy => $field ) {
		if ( $state[ $field ] ) {
			if ( 'cc_collection' === $taxonomy && ! $state['collection_term'] ) {
				$args['post__in'] = array( 0 );
			} else {
				$args['tax_query'][] = array(
					'taxonomy'         => $taxonomy,
					'field'            => 'slug',
					'terms'            => $state[ $field ],
					'include_children' => 'cc_category' === $taxonomy,
				);
			}
		}
	}
	return cc_library_query( $args );
}

add_filter(
	'posts_search',
	function ( $sql, $query ) {
		$search = $query->get( 'cc_library_search' );
		if ( ! is_string( $search ) || '' === $search ) {
			return $sql;
		}

		global $wpdb;
		$taxonomies = "tt.taxonomy IN ('cc_category','cc_tag')";
		$options = cc_library_options();
		if ( $options['collections'] || $options['picks'] ) {
			$picks_id = cc_editor_picks_collection_id();
			$enabled  = $wpdb->prepare(
				'((tt.term_id = %d AND %d = 1) OR (tt.term_id <> %d AND %d = 1))',
				$picks_id,
				(int) (bool) $options['picks'],
				$picks_id,
				(int) (bool) $options['collections']
			);
			$taxonomies .= " OR (tt.taxonomy = 'cc_collection' AND $enabled AND EXISTS (
            SELECT 1 FROM {$wpdb->termmeta} visibility
            WHERE visibility.term_id = tt.term_id AND visibility.meta_key = 'cc_collection_visibility'
            AND visibility.meta_value = 'published'
        ))";
		}

		preg_match_all( '/"([^"]+)"|([^\s"]+)/u', $search, $matches, PREG_SET_ORDER );
		foreach ( array_slice( $matches, 0, 12 ) as $match ) {
			$like = '%' . $wpdb->esc_like( $match[1] ?: $match[2] ) . '%';
			$sql .= $wpdb->prepare(
				" AND ({$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_content LIKE %s OR {$wpdb->posts}.post_excerpt LIKE %s
            OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm
                WHERE pm.post_id = {$wpdb->posts}.ID AND pm.meta_key IN ('cc_caption','cc_transcript') AND pm.meta_value LIKE %s)
            OR EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr
                JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
                WHERE tr.object_id = {$wpdb->posts}.ID AND ($taxonomies) AND t.name LIKE %s))", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Taxonomy clauses are fixed SQL.
				$like,
				$like,
				$like,
				$like,
				$like
			);
		}
		return $sql;
	},
	10,
	2
);

function cc_public_terms( $taxonomy, $extra = array() ) {
	$args  = array_merge(
		array(
			'taxonomy'        => $taxonomy,
			'hide_empty'      => false,
			'cc_public_terms' => true,
		),
		$extra
	);
	if ( 'cc_collection' === $taxonomy ) {
		$options  = cc_library_options();
		$picks_id = cc_editor_picks_collection_id();
		if ( ! $options['collections'] ) {
			if ( ! $options['picks'] || ! $picks_id ) {
				return 'count' === ( $args['fields'] ?? '' ) ? 0 : array();
			}
			$args['include'] = array( $picks_id );
		} elseif ( ! $options['picks'] && $picks_id ) {
			$args['exclude'] = array( $picks_id );
		}
	}
	$terms = get_terms( $args );
	return is_wp_error( $terms ) ? array() : $terms;
}

add_filter(
	'terms_clauses',
	function ( $pieces, $taxonomies, $args ) {
		if ( empty( $args['cc_public_terms'] ) ) {
			return $pieces;
		}

		global $wpdb;
		$pieces['where'] .= " AND EXISTS (SELECT 1 FROM {$wpdb->term_relationships} cc_tr
        JOIN {$wpdb->posts} cc_p ON cc_p.ID = cc_tr.object_id
        WHERE cc_tr.term_taxonomy_id = tt.term_taxonomy_id
        AND cc_p.post_type = 'cc_comic' AND cc_p.post_status = 'publish' AND cc_p.post_password = '')";
		if ( in_array( 'cc_collection', $taxonomies, true ) ) {
			$pieces['where'] .= " AND EXISTS (SELECT 1 FROM {$wpdb->termmeta} cc_tm
            WHERE cc_tm.term_id = t.term_id AND cc_tm.meta_key = 'cc_collection_visibility' AND cc_tm.meta_value = 'published')";
		}
		return $pieces;
	},
	10,
	3
);

/** Label the reader's selections, excluding constraints set by a shortcode. */
function cc_gallery_active_filters( $state, $atts ) {
	$filters = array();
	if ( $state['search'] ) {
		/* translators: %s: the current search query. */
		$filters['search'] = sprintf( __( 'Search: %s', 'comic-calendar' ), $state['search'] );
	}
	foreach ( array( 'category', 'tag', 'collection' ) as $field ) {
		if ( ! $state[ $field ] || ! empty( $atts[ $field ] ) ) {
			continue;
		}
		$term = 'collection' === $field ? $state['collection_term'] : get_term_by( 'slug', $state[ $field ], 'cc_' . $field );
		$filters[ $field ] = $term ? $term->name : $state[ $field ];
	}
	if ( $state['filter_year'] && empty( $atts['year'] ) ) {
		$filters['filter_year'] = (string) $state['filter_year'];
	}
	if ( $state['picks'] && empty( $atts['featured'] ) ) {
		$filters['picks'] = cc_editor_picks_label();
	}
	if ( $state['only_favorites'] ) {
		$filters['only_favorites'] = __( 'Reader Favorites only', 'comic-calendar' );
	}
	if ( $state['sort'] !== $state['default_sort'] ) {
		$filters['sort'] = cc_gallery_sort_labels( $state['collection_term'] )[ $state['sort'] ];
	}
	return $filters;
}

function cc_gallery_filter_form( $state, $scope, $base, $anchor, $atts ) {
	$options = cc_library_options();
	$query   = wp_parse_url( $base, PHP_URL_QUERY );
	$hidden  = array();
	wp_parse_str( (string) $query, $hidden );
	$hidden = cc_gallery_other_args( $scope ) + $hidden;
	if ( ! $scope ) {
		$hidden['cc_view'] = 'gallery';
	}

	$action = strtok( $base, '?' );
	$clear  = add_query_arg( $hidden, $action ) . $anchor;
	$group  = substr( $anchor, 1 ) . '-controls';
	$filters = cc_gallery_active_filters( $state, $atts );
	$active  = count( $filters ) - ( isset( $filters['search'] ) ? 1 : 0 );
	$args    = $hidden;
	foreach ( array_keys( $filters ) as $field ) {
		$args[ cc_gallery_key( $scope, $field ) ] = $state[ $field ];
	}
	$sort_key = cc_gallery_key( $scope, 'sort' );
	if ( cc_library_param( $sort_key ) === $state['sort'] ) {
		$args[ $sort_key ] = $state['sort'];
	}
	unset( $args[ cc_gallery_key( $scope, 'gallery_page' ) ] );
	?>
	<form class="cc-library-filters" method="get" action="<?php echo esc_url( $action . $anchor ); ?>">
		<?php foreach ( $hidden as $key => $value ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>">
		<?php endforeach; ?>

		<div class="cc-gallery-toolbar">
			<?php if ( $options['filter_search'] ) : ?>
				<div class="cc-gallery-search">
					<input type="search" maxlength="200" name="<?php echo esc_attr( cc_gallery_key( $scope, 'search' ) ); ?>" value="<?php echo esc_attr( $state['search'] ); ?>" aria-label="<?php esc_attr_e( 'Search comics', 'comic-calendar' ); ?>" placeholder="<?php esc_attr_e( 'Search comics', 'comic-calendar' ); ?>">
					<button type="submit" aria-label="<?php esc_attr_e( 'Search', 'comic-calendar' ); ?>">
						<span class="cc-gallery-search-icon" aria-hidden="true"></span>
					</button>
				</div>
			<?php endif; ?>

			<div class="cc-gallery-actions">
				<details class="cc-gallery-disclosure">
					<summary>
						<?php esc_html_e( 'Filters & sort', 'comic-calendar' ); ?>
						<?php if ( $active ) : ?>
							<span class="cc-gallery-active-count">
								<span aria-hidden="true"><?php echo esc_html( number_format_i18n( $active ) ); ?></span>
								<span class="cc-visually-hidden">
									<?php
									/* translators: %s: number of active Gallery settings. */
									printf( esc_html( _n( '%s active setting', '%s active settings', $active, 'comic-calendar' ) ), esc_html( number_format_i18n( $active ) ) );
									?>
								</span>
							</span>
						<?php endif; ?>
					</summary>
					<div class="cc-gallery-disclosure-panel">
						<?php cc_gallery_filter_fields( $state, $scope, $atts, $options, $group ); ?>
					</div>
				</details>

				<?php if ( $active || $state['search'] || $state['gallery_page'] > 1 ) : ?>
					<a class="cc-gallery-clear" href="<?php echo esc_url( $clear ); ?>"><?php esc_html_e( 'Clear filters', 'comic-calendar' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
		<?php if ( $filters ) : ?>
			<ul class="cc-gallery-active-filters" aria-label="<?php esc_attr_e( 'Active filters', 'comic-calendar' ); ?>">
				<?php foreach ( $filters as $field => $label ) : ?>
					<?php
					$remaining = $args;
					unset( $remaining[ cc_gallery_key( $scope, $field ) ] );
					?>
					<li>
						<a href="<?php echo esc_url( add_query_arg( $remaining, $action ) . $anchor ); ?>" aria-label="<?php
							/* translators: %s: active Gallery filter. */
							printf( esc_attr__( 'Remove filter: %s', 'comic-calendar' ), esc_attr( $label ) );
						?>">
							<span><?php echo esc_html( $label ); ?></span>
							<span aria-hidden="true">×</span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</form>
	<?php
}

function cc_gallery_filter_fields( $state, $scope, $atts, $options, $group ) {
	$labels = array(
		'collection' => __( 'Collections', 'comic-calendar' ),
		'category'   => __( 'Category', 'comic-calendar' ),
		'tag'        => __( 'Tag', 'comic-calendar' ),
	);
	?>
	<div class="cc-gallery-field-grid">
		<?php
		foreach ( $labels as $field => $label ) :
			if ( ! $options[ 'filter_' . $field ] || ! empty( $atts[ $field ] ) ) {
				continue;
			}
			$terms = 'collection' === $field ? cc_available_collections() : cc_public_terms( 'cc_' . $field );
			if ( ! $terms ) {
				continue;
			}
			$field_id = $group . '-' . $field;
			?>
			<div class="cc-gallery-field">
				<label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $label ); ?></label>
				<select id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( cc_gallery_key( $scope, $field ) ); ?>">
					<option value=""><?php esc_html_e( 'All', 'comic-calendar' ); ?></option>
					<?php foreach ( $terms as $term ) : ?>
						<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $state[ $field ], $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		<?php endforeach; ?>
		<?php if ( $options['filter_year'] && empty( $atts['year'] ) ) : ?>
			<div class="cc-gallery-field">
				<label for="<?php echo esc_attr( $group . '-year' ); ?>"><?php esc_html_e( 'Year', 'comic-calendar' ); ?></label>
				<input id="<?php echo esc_attr( $group . '-year' ); ?>" type="number" min="1900" max="9999" name="<?php echo esc_attr( cc_gallery_key( $scope, 'filter_year' ) ); ?>" value="<?php echo esc_attr( $state['filter_year'] ?: '' ); ?>">
			</div>
		<?php endif; ?>
		<div class="cc-gallery-field">
			<label for="<?php echo esc_attr( $group . '-sort' ); ?>"><?php esc_html_e( 'Sort by', 'comic-calendar' ); ?></label>
			<select id="<?php echo esc_attr( $group . '-sort' ); ?>" name="<?php echo esc_attr( cc_gallery_key( $scope, 'sort' ) ); ?>">
				<option value="" <?php selected( '', cc_library_param( cc_gallery_key( $scope, 'sort' ) ) ); ?>><?php esc_html_e( 'Default order', 'comic-calendar' ); ?></option>
				<?php foreach ( cc_gallery_sort_labels( $state['collection_term'] ) as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( cc_library_param( cc_gallery_key( $scope, 'sort' ) ), $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
	</div>
	<div class="cc-gallery-apply">
		<?php
		$show_picks = cc_collection_is_public( cc_editor_picks_collection_id() ) && empty( $atts['featured'] ) && ( $state['picks'] || ! $options['filter_collection'] || ! empty( $atts['collection'] ) );
		if ( $show_picks || $options['favorites'] ) :
			?>
			<div class="cc-gallery-checks">
				<?php if ( $show_picks ) : ?>
					<label><input type="checkbox" name="<?php echo esc_attr( cc_gallery_key( $scope, 'picks' ) ); ?>" value="1" <?php checked( $state['picks'] ); ?>> <?php echo esc_html( cc_editor_picks_label() ); ?></label>
				<?php endif; ?>
				<?php if ( $options['favorites'] ) : ?>
					<label><input type="checkbox" name="<?php echo esc_attr( cc_gallery_key( $scope, 'only_favorites' ) ); ?>" value="1" <?php checked( $state['only_favorites'] ); ?>> <?php esc_html_e( 'Reader Favorites only', 'comic-calendar' ); ?></label>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<button type="submit"><?php esc_html_e( 'Apply filters', 'comic-calendar' ); ?></button>
	</div>
	<?php
}

function cc_library_gallery( $atts = array(), $scope = '', $base = '' ) {
	$atts    = (array) $atts;
	$base    = $base ?: cc_get_page_url();
	$state   = cc_gallery_state( $atts, $scope );
	$query   = cc_gallery_query( $state );
	$page    = $state['gallery_page'];
	$count   = $state['count'];
	$id      = 'cc-gallery' . ( $scope ? '-' . $scope : '' );
	$anchor  = '#' . $id;
	$options = cc_library_options();
	$heading = $state['picks'] ? cc_editor_picks_label() : $options['gallery_label'];
	if ( $state['collection_term'] ) {
		$heading = $state['collection_term']->name;
	}
	$back = $scope ? array() : cc_gallery_url_args( $state ) + array( 'cc_from_gallery' => '1' );
	unset( $back['cc_view'] );

	ob_start();
	?>
	<section id="<?php echo esc_attr( $id ); ?>" class="cc-library-gallery" aria-labelledby="<?php echo esc_attr( $id . '-title' ); ?>">
		<header class="cc-gallery-heading">
			<h2 id="<?php echo esc_attr( $id . '-title' ); ?>"><?php echo esc_html( $heading ); ?></h2>
			<?php if ( $query->posts && $options['gallery_count'] ) : ?>
				<p class="cc-library-count">
					<?php
					/* translators: 1: first result, 2: last result, 3: total results. */
					printf( esc_html__( 'Showing %1$s–%2$s of %3$s comics', 'comic-calendar' ), esc_html( number_format_i18n( ( $page - 1 ) * $count + 1 ) ), esc_html( number_format_i18n( min( $page * $count, $query->found_posts ) ) ), esc_html( number_format_i18n( $query->found_posts ) ) );
					?>
				</p>
			<?php endif; ?>
		</header>
		<?php
		if ( $state['collection_term'] ) {
			echo cc_collection_intro( $state['collection_term'] );
		}
		if ( $state['filters'] ) {
			cc_gallery_filter_form( $state, $scope, $base, $anchor, $atts );
		}
		?>
		<?php if ( $query->posts ) : ?>
			<div class="cc-library-grid" data-cc-lightbox-group>
				<?php
				foreach ( $query->posts as $comic ) {
					echo cc_library_tile(
						$comic->ID,
						array(
							'date'      => $state['dates'],
							'enlarge'   => $state['enlarge'],
							'link_args' => $back,
							'gallery'   => true,
						)
					);
				}
				?>
			</div>
		<?php else : ?>
			<p class="cc-gallery-empty"><?php esc_html_e( 'No comics match your filters.', 'comic-calendar' ); ?></p>
		<?php endif; ?>
		<?php
		if ( $page > 1 || $page < $query->max_num_pages ) :
			$other = cc_gallery_other_args( $scope );
			?>
			<nav class="cc-gallery-pagination" aria-label="<?php esc_attr_e( 'Gallery pages', 'comic-calendar' ); ?>">
				<?php if ( $page > 1 ) : ?>
					<a rel="prev" href="<?php echo esc_url( add_query_arg( $other + cc_gallery_url_args( $state, $scope, $page - 1 ), $base ) . $anchor ); ?>"><span aria-hidden="true">←</span> <?php esc_html_e( 'Previous page', 'comic-calendar' ); ?></a>
				<?php endif; ?>
				<?php if ( $page < $query->max_num_pages ) : ?>
					<a rel="next" href="<?php echo esc_url( add_query_arg( $other + cc_gallery_url_args( $state, $scope, $page + 1 ), $base ) . $anchor ); ?>"><?php esc_html_e( 'Next page', 'comic-calendar' ); ?> <span aria-hidden="true">→</span></a>
				<?php endif; ?>
			</nav>
		<?php endif; ?>
	</section>
	<?php
	return ob_get_clean();
}

function cc_gallery_shortcode_scope( $atts ) {
	static $counter = 0;
	static $used    = array();
	++$counter;

	$requested = substr( sanitize_key( $atts['instance'] ?? '' ), 0, 24 );
	$scope     = $requested ?: 'gallery-' . $counter;
	if ( isset( $used[ $scope ] ) ) {
		$base   = $scope;
		$suffix = $counter;
		do {
			$scope = $base . '-' . $suffix;
			++$suffix;
		} while ( isset( $used[ $scope ] ) );
	}
	$used[ $scope ] = true;
	return $scope;
}

function cc_gallery_shortcode( $atts, $content = '', $tag = 'comic_gallery' ) {
	$atts = (array) $atts;
	if ( 'comic_editors_picks' === $tag ) {
		if ( ! cc_collection_is_public( cc_editor_picks_collection_id() ) ) {
			return '';
		}
		$atts['featured'] = '1';
	}
	$scope = cc_gallery_shortcode_scope( $atts );
	return '<div class="cc-library">' . cc_library_gallery( $atts, $scope, cc_library_context_url() ) . '</div>';
}
add_shortcode( 'comic_gallery', 'cc_gallery_shortcode' );
add_shortcode( 'comic_editors_picks', 'cc_gallery_shortcode' );
