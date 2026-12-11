<?php
/**
 * Taxonomy dictionary and confirmed maintenance operations.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exceptions are stored as plain text and escaped by the admin renderer or CSV writer.


function cc_tools_export_dictionary() {
	cc_tools_download_headers( 'comic-calendar-taxonomy-' . wp_date( 'Y-m-d' ) . '.csv' );
	$stream = cc_tools_csv_open();
	cc_tools_csv_row( $stream, array( 'taxonomy', 'term_id', 'name', 'slug', 'description', 'parent_term_id', 'assigned_comic_count' ) );
	foreach ( cc_tools_taxonomies() as $field => $taxonomy ) {
		$offset = 0;
		do {
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'number'     => 100,
					'offset'     => $offset,
					'orderby'    => 'term_id',
				)
			);
			if ( is_wp_error( $terms ) ) {
				break;
			}
			foreach ( $terms as $term ) {
				cc_tools_csv_row( $stream, array( $field, $term->term_id, cc_tools_term_text( $term->name ), $term->slug, $term->description, $term->parent, count( cc_tools_objects( $term->term_id, $taxonomy ) ) ) );
			}
			$batch_count = count( $terms );
			$offset     += $batch_count;
		} while ( 100 === $batch_count );
	}
	fclose( $stream ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close a file stream.
}

function cc_tools_name_aliases( $name ) {
	$fold  = cc_tools_fold( remove_accents( $name ) );
	$words = preg_split( '/[^\p{L}\p{N}]+/u', $fold, -1, PREG_SPLIT_NO_EMPTY );
	$key   = implode( '', $words );
	if ( count( $words ) < 2 ) {
		return array( $key );
	}
	$initials = array_map(
		static function ( $word ) {
			return preg_match( '/^./u', $word, $letter ) ? $letter[0] : '';
		},
		$words
	);
	return array( $key, implode( '', $initials ) );
}

function cc_tools_term_candidates() {
	$aliases = array();
	foreach ( cc_tools_taxonomies() as $field => $taxonomy ) {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'fields'     => 'names',
			)
		);
		foreach ( is_wp_error( $terms ) ? array() : $terms as $name ) {
			foreach ( cc_tools_name_aliases( $name ) as $key ) {
				$aliases[ $field ][ $key ][] = $name;
			}
		}
	}
	return $aliases;
}

function cc_tools_similar_names( $name, $aliases ) {
	$matches = array();
	foreach ( cc_tools_name_aliases( $name ) as $key ) {
		$matches = array_merge( $matches, $aliases[ $key ] ?? array() );
	}
	return array_values( array_diff( array_unique( $matches ), array( $name ) ) );
}

function cc_tools_objects( $ids, $taxonomy ) {
	$objects = get_objects_in_term( $ids, $taxonomy );
	if ( is_wp_error( $objects ) ) {
		throw new RuntimeException( $objects->get_error_message() );
	}
	$objects = array_values( array_unique( array_map( 'intval', $objects ) ) );
	sort( $objects, SORT_NUMERIC );
	return $objects;
}

function cc_tools_taxonomy_screen() {
	$taxonomies = cc_tools_taxonomies();
	$field      = cc_library_param( 'taxonomy', 'categories' );
	$field      = isset( $taxonomies[ $field ] ) ? $field : 'categories';
	$taxonomy   = $taxonomies[ $field ];
	$page       = max( 1, absint( cc_library_param( 'terms_page' ) ) );
	$terms      = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
			'number'     => 31,
			'offset'     => ( $page - 1 ) * 30,
		)
	);
	$terms      = is_wp_error( $terms ) ? array() : $terms;
	$aliases    = cc_tools_term_candidates()[ $field ] ?? array();
	$base       = array(
		'tab'      => 'taxonomy',
		'taxonomy' => $field,
	);
	$preview    = get_transient( 'cc_editorial_tax_' . get_current_user_id() );
	$missing    = cc_library_param( 'unassigned' );
	?>
	<h2><?php esc_html_e( 'Taxonomy management', 'comic-calendar' ); ?></h2>
	<?php cc_tools_form( 'dict', 'taxonomy' ); ?>
	<?php submit_button( __( 'Download taxonomy dictionary CSV', 'comic-calendar' ), 'secondary', 'download', false ); ?>
	</form>
	<ul>
		<?php foreach ( $taxonomies as $key => $registered ) : ?>
			<?php
			$unassigned = array( 'missing' => array( $key ) );
			$count      = 0;
			foreach ( cc_tools_matching_comics( cc_tools_export_filters( $unassigned ) ) as $comic ) {
				++$count;
			}
			?>
			<li>
				<a href="
				<?php
				echo esc_url(
					cc_tools_url(
						array(
							'tab'      => 'taxonomy',
							'taxonomy' => $key,
						)
					)
				);
				?>
							"><?php echo esc_html( get_taxonomy( $registered )->label ); ?></a>
				&middot; <a href="<?php echo esc_url( cc_tools_url( $base + array( 'unassigned' => $key ) ) ); ?>">
				<?php
				/* translators: %s: number of comics with no terms in this taxonomy. */
				echo esc_html( sprintf( __( '%s comics without assignments', 'comic-calendar' ), number_format_i18n( $count ) ) );
				?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php if ( isset( $taxonomies[ $missing ] ) ) : ?>
		<?php cc_tools_unassigned_screen( $missing, $base ); ?>
	<?php endif; ?>
	<?php if ( $preview ) : ?>
		<?php cc_tools_taxonomy_preview_screen( $preview ); ?>
	<?php endif; ?>
	<h3><?php echo esc_html( get_taxonomy( $taxonomy )->label ); ?></h3>
	<p><a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=' . $taxonomy . '&post_type=cc_comic' ) ); ?>"><?php esc_html_e( 'Open WordPress term editor to create or rename terms', 'comic-calendar' ); ?></a></p>
	<?php cc_tools_form( 'taxonomy_preview', 'taxonomy' ); ?>
	<?php cc_tools_hidden( 'taxonomy', $field ); ?>
	<table class="widefat striped">
	<thead><tr><th scope="col"><?php esc_html_e( 'Select', 'comic-calendar' ); ?></th><th scope="col"><?php esc_html_e( 'Term', 'comic-calendar' ); ?></th><th scope="col"><?php esc_html_e( 'Comics', 'comic-calendar' ); ?></th><th scope="col"><?php esc_html_e( 'Potential duplicates', 'comic-calendar' ); ?></th></tr></thead>
	<tbody>
	<?php foreach ( array_slice( $terms, 0, 30 ) as $term ) : ?>
		<?php $use = count( cc_tools_objects( $term->term_id, $taxonomy ) ); ?>
		<tr><td><input type="checkbox" name="terms[]" value="<?php echo esc_attr( $term->term_id ); ?>" aria-label="<?php echo esc_attr( $term->name ); ?>"></td>
			<th scope="row"><a href="<?php echo esc_url( get_edit_term_link( $term->term_id, $taxonomy, 'cc_comic' ) ); ?>"><?php echo esc_html( $term->name ); ?></a> <code><?php echo esc_html( '#' . $term->term_id . ' ' . $term->slug ); ?></code></th>
			<td><?php echo esc_html( $use ? number_format_i18n( $use ) : __( 'Unused', 'comic-calendar' ) ); ?></td>
			<td><?php echo esc_html( implode( ', ', cc_tools_similar_names( $term->name, $aliases ) ) ); ?></td></tr>
	<?php endforeach; ?>
	</tbody></table>
	<p>
	<?php if ( $page > 1 ) : ?>
		<a href="<?php echo esc_url( cc_tools_url( $base + array( 'terms_page' => $page - 1 ) ) ); ?>"><?php esc_html_e( 'Previous terms', 'comic-calendar' ); ?></a>
	<?php endif; ?>
	<?php if ( count( $terms ) > 30 ) : ?>
		<a href="<?php echo esc_url( cc_tools_url( $base + array( 'terms_page' => $page + 1 ) ) ); ?>"><?php esc_html_e( 'Next terms', 'comic-calendar' ); ?></a>
	<?php endif; ?>
	</p>
	<p><label><?php esc_html_e( 'Operation', 'comic-calendar' ); ?>
		<select name="task">
			<option value="assign"><?php esc_html_e( 'Assign selected terms to comics', 'comic-calendar' ); ?></option>
			<option value="merge"><?php esc_html_e( 'Merge selected terms into an existing term', 'comic-calendar' ); ?></option>
			<option value="delete"><?php esc_html_e( 'Remove selected unused terms', 'comic-calendar' ); ?></option>
		</select></label></p>
	<p><label><?php esc_html_e( 'Comic IDs for assignment', 'comic-calendar' ); ?> <input name="comic_ids"></label></p>
	<p><label><?php esc_html_e( 'Destination term ID for merge', 'comic-calendar' ); ?> <input type="number" min="1" name="target"></label></p>
	<?php submit_button( __( 'Preview taxonomy changes', 'comic-calendar' ), 'secondary' ); ?>
	</form>
	<?php if ( 'categories' === $field ) : ?>
		<h3><?php esc_html_e( 'Optional starter categories', 'comic-calendar' ); ?></h3>
		<p><?php esc_html_e( 'Choose names from the optional finance and business sample, or enter your own names. Use one category per line.', 'comic-calendar' ); ?></p>
		<p><a href="<?php echo esc_url( CC_PLUGIN_URL . 'docs/samples/starter-categories.txt' ); ?>" download><?php esc_html_e( 'Download suggested categories', 'comic-calendar' ); ?></a></p>
		<?php cc_tools_form( 'taxonomy_preview', 'taxonomy' ); ?>
		<?php cc_tools_hidden( 'taxonomy', 'categories' ); ?>
		<?php cc_tools_hidden( 'task', 'starter' ); ?>
		<p><label><?php esc_html_e( 'Category names', 'comic-calendar' ); ?><br>
			<textarea name="names" rows="4" class="large-text" required></textarea></label></p>
		<?php submit_button( __( 'Preview new categories', 'comic-calendar' ), 'secondary' ); ?>
		</form>
	<?php endif; ?>
	<?php
}

function cc_tools_unassigned_screen( $field, $base ) {
	$paged  = max( 1, absint( cc_library_param( 'unassigned_page' ) ) );
	$offset = ( $paged - 1 ) * 30;
	$base  += array( 'unassigned' => $field );
	?>
	<h3><?php echo esc_html( __( 'Comics without assignments', 'comic-calendar' ) . ' · ' . cc_tools_field_label( $field ) ); ?></h3>
	<ul>
	<?php
	$index = 0;
	foreach ( cc_tools_matching_comics( cc_tools_export_filters( array( 'missing' => array( $field ) ) ) ) as $comic ) {
		++$index;
		if ( $index <= $offset ) {
			continue;
		}
		if ( $index > $offset + 30 ) {
			break;
		}
		?>
		<li><a href="<?php echo esc_url( get_edit_post_link( $comic->ID ) ); ?>"><?php echo esc_html( '#' . $comic->ID . ' ' . $comic->post_title ); ?></a></li>
		<?php
	}
	?>
	</ul>
	<p>
	<?php if ( $paged > 1 ) : ?>
		<a href="<?php echo esc_url( cc_tools_url( $base + array( 'unassigned_page' => $paged - 1 ) ) ); ?>"><?php esc_html_e( 'Previous comics', 'comic-calendar' ); ?></a>
	<?php endif; ?>
	<?php if ( $index > $offset + 30 ) : ?>
		<a href="<?php echo esc_url( cc_tools_url( $base + array( 'unassigned_page' => $paged + 1 ) ) ); ?>"><?php esc_html_e( 'Next comics', 'comic-calendar' ); ?></a>
	<?php endif; ?>
	</p>
	<?php
}

function cc_tools_taxonomy_plan( $request ) {
	$taxonomy = cc_tools_taxonomies()[ $request['field'] ] ?? '';
	$object   = get_taxonomy( $taxonomy );
	$task     = $request['task'];
	if ( ! $object || ! in_array( $task, array( 'assign', 'merge', 'delete', 'starter' ), true )
		|| ! current_user_can( 'assign' === $task ? $object->cap->assign_terms : $object->cap->manage_terms ) ) {
		throw new RuntimeException( __( 'You cannot perform that taxonomy operation.', 'comic-calendar' ) );
	}
	$plan = array(
		'terms'    => array(),
		'comics'   => array(),
		'warnings' => array(),
		'names'    => array(),
	);
	if ( 'starter' === $task ) {
		if ( 'cc_category' !== $taxonomy ) {
			throw new RuntimeException( __( 'Starter terms can be added as categories.', 'comic-calendar' ) );
		}
		$aliases = cc_tools_term_candidates()['categories'] ?? array();
		foreach ( $request['names'] as $name ) {
			if ( ! cc_tools_term_lookup( $name, $taxonomy ) ) {
				$plan['names'][ cc_tools_fold( $name ) ] = $name;
				$matches                                 = cc_tools_similar_names( $name, $aliases );
				if ( $matches ) {
					$plan['warnings'][] = $name . ' · ' . implode( ', ', $matches );
				}
			}
		}
		return $plan;
	}
	if ( ! $request['terms'] ) {
		throw new RuntimeException( __( 'Select at least one taxonomy term.', 'comic-calendar' ) );
	}
	$target = null;
	if ( 'merge' === $task ) {
		$target = get_term( $request['target'], $taxonomy );
		if ( ! $target instanceof WP_Term || in_array( (int) $target->term_id, $request['terms'], true ) ) {
			throw new RuntimeException( __( 'Choose an existing destination term outside the source selection.', 'comic-calendar' ) );
		}
		$plan['target'] = array( $target->name, cc_tools_objects( $target->term_id, $taxonomy ) );
	}
	if ( in_array( $task, array( 'delete', 'merge' ), true ) && ! current_user_can( $object->cap->delete_terms ) ) {
		throw new RuntimeException( __( 'You cannot delete taxonomy terms.', 'comic-calendar' ) );
	}
	foreach ( $request['terms'] as $id ) {
		$term = get_term( $id, $taxonomy );
		if ( ! $term instanceof WP_Term ) {
			throw new RuntimeException( __( 'A selected term is unavailable.', 'comic-calendar' ) );
		}
		$ids      = cc_tools_objects( $id, $taxonomy );
		$children = $object->hierarchical ? get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'parent'     => $id,
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		) : array();
		if ( 'delete' === $task && ( $ids || $children ) ) {
			throw new RuntimeException( __( 'Remove only unused terms that have no child terms.', 'comic-calendar' ) );
		}
		if ( $target && in_array( $id, get_ancestors( $target->term_id, $taxonomy, 'taxonomy' ), true ) ) {
			throw new RuntimeException( __( 'A parent term cannot be merged into its own descendant.', 'comic-calendar' ) );
		}
		$plan['terms'][ $id ] = array(
			'name'     => $term->name,
			'objects'  => $ids,
			'children' => $children,
			'order'    => 'cc_collection' === $taxonomy ? cc_collection_sort_ids( $id ) : array(),
		);
	}
	if ( 'assign' === $task && ! $request['comics'] ) {
		throw new RuntimeException( __( 'Enter at least one comic ID for the assignment.', 'comic-calendar' ) );
	}
	$affected = 'assign' === $task ? $request['comics'] : array_unique( array_merge( ...array_column( $plan['terms'], 'objects' ) ) );
	foreach ( $affected as $id ) {
		$post = get_post( $id );
		if ( ! $post || 'cc_comic' !== $post->post_type || ! current_user_can( 'edit_post', $id ) || ! current_user_can( 'read_post', $id ) ) {
			throw new RuntimeException( __( 'A comic affected by this change cannot be edited.', 'comic-calendar' ) );
		}
		$plan['comics'][ $id ] = $post->post_title;
	}
	return $plan;
}

function cc_tools_save_taxonomy_preview() {
	$request = array(
		'task'   => cc_tools_request( 'task' ),
		'field'  => sanitize_key( cc_tools_request( 'taxonomy' ) ),
		'terms'  => cc_tools_id_list( cc_tools_request( 'terms', array() ) ),
		'comics' => cc_tools_id_list( cc_tools_request( 'comic_ids' ) ),
		'target' => absint( cc_tools_request( 'target' ) ),
		'names'  => array_filter( array_map( 'sanitize_text_field', preg_split( '/\R/u', cc_tools_request( 'names' ) ) ) ),
	);
	$plan    = cc_tools_taxonomy_plan( $request );
	set_transient(
		'cc_editorial_tax_' . get_current_user_id(),
		array(
			'request' => $request,
			'plan'    => $plan,
		),
		15 * MINUTE_IN_SECONDS
	);
}

function cc_tools_taxonomy_preview_screen( $preview ) {
	$plan    = $preview['plan'];
	$request = $preview['request'];
	$labels  = array(
		'assign'  => __( 'Add assignments', 'comic-calendar' ),
		'merge'   => __( 'Merge terms', 'comic-calendar' ),
		'delete'  => __( 'Remove unused terms', 'comic-calendar' ),
		'starter' => __( 'Create categories', 'comic-calendar' ),
	);
	?>
	<section>
	<h3><?php echo esc_html( __( 'Taxonomy preview', 'comic-calendar' ) . ' · ' . $labels[ $request['task'] ] ); ?></h3>
	<ul>
		<?php foreach ( $plan['terms'] as $term ) : ?>
			<li><?php echo esc_html( $term['name'] . ' · ' . number_format_i18n( count( $term['objects'] ) ) . ' ' . __( 'comics', 'comic-calendar' ) ); ?></li>
		<?php endforeach; ?>
		<?php foreach ( $plan['names'] as $name ) : ?>
			<li><?php echo esc_html( $name ); ?></li>
		<?php endforeach; ?>
	</ul>
	<?php if ( isset( $plan['target'] ) ) : ?>
		<p><?php echo esc_html( __( 'Destination', 'comic-calendar' ) . ' · ' . $plan['target'][0] ); ?></p>
	<?php endif; ?>
	<?php if ( $plan['comics'] ) : ?>
		<details><summary><?php echo esc_html( number_format_i18n( count( $plan['comics'] ) ) . ' ' . __( 'affected comics', 'comic-calendar' ) ); ?></summary>
			<ul>
			<?php
			foreach ( $plan['comics'] as $id => $title ) :
				?>
				<li><?php echo esc_html( '#' . $id . ' ' . $title ); ?></li><?php endforeach; ?></ul>
		</details>
	<?php endif; ?>
	<?php foreach ( $plan['warnings'] as $warning ) : ?>
		<p><?php echo esc_html( __( 'Similar existing names', 'comic-calendar' ) . ' · ' . $warning ); ?></p>
	<?php endforeach; ?>
	<?php cc_tools_form( 'taxonomy_apply', 'taxonomy' ); ?>
	<p><label><input name="confirm" type="checkbox" value="1" required> <?php esc_html_e( 'Apply the taxonomy changes shown above.', 'comic-calendar' ); ?></label></p>
	<?php submit_button( __( 'Apply taxonomy changes', 'comic-calendar' ), 'primary' ); ?>
	</form>
	</section>
	<?php
}

function cc_tools_taxonomy_result( $result ) {
	if ( is_wp_error( $result ) || false === $result ) {
		throw new RuntimeException( is_wp_error( $result ) ? $result->get_error_message() : __( 'A taxonomy change could not be saved. Review the current assignments before retrying.', 'comic-calendar' ) );
	}
}

function cc_tools_apply_taxonomy_preview() {
	$key     = 'cc_editorial_tax_' . get_current_user_id();
	$preview = get_transient( $key );
	if ( ! $preview || '1' !== cc_tools_request( 'confirm' ) ) {
		throw new RuntimeException( __( 'Review and confirm a current taxonomy preview.', 'comic-calendar' ) );
	}
	$request = $preview['request'];
	$plan    = cc_tools_taxonomy_plan( $request );
	if ( hash( 'sha256', wp_json_encode( $plan ) ) !== hash( 'sha256', wp_json_encode( $preview['plan'] ) ) ) {
		throw new RuntimeException( __( 'The taxonomy changed after preview. Review a new preview.', 'comic-calendar' ) );
	}
	delete_transient( $key );
	$taxonomy = cc_tools_taxonomies()[ $request['field'] ];
	$target   = $request['target'];
	switch ( $request['task'] ) {
		case 'starter':
			foreach ( $plan['names'] as $name ) {
				cc_tools_taxonomy_result( wp_insert_term( wp_slash( $name ), $taxonomy ) );
			}
			break;
		case 'assign':
			foreach ( array_keys( $plan['comics'] ) as $comic ) {
				cc_tools_taxonomy_result( wp_set_object_terms( $comic, $request['terms'], $taxonomy, true ) );
			}
			break;
		case 'merge':
			if ( ! current_user_can( get_taxonomy( $taxonomy )->cap->assign_terms ) ) {
				throw new RuntimeException( __( 'You cannot assign the destination term.', 'comic-calendar' ) );
			}
			foreach ( array_keys( $plan['comics'] ) as $comic ) {
				cc_tools_taxonomy_result( wp_set_object_terms( $comic, array( $target ), $taxonomy, true ) );
			}
			if ( 'cc_collection' === $taxonomy ) {
				$order = array_merge( cc_collection_sort_ids( $target ), ...array_column( $plan['terms'], 'order' ) );
				if ( $order ) {
					update_term_meta( $target, 'cc_collection_order', array_values( array_unique( $order ) ) );
				}
			}
			foreach ( $plan['terms'] as $source => $term ) {
				if ( array_diff( cc_tools_objects( $source, $taxonomy ), $term['objects'] ) ) {
					throw new RuntimeException( __( 'The source term gained assignments during the merge. They were preserved. Review a new preview to finish.', 'comic-calendar' ) );
				}
				foreach ( $term['children'] as $child ) {
					if ( ! isset( $plan['terms'][ $child ] ) ) {
						cc_tools_taxonomy_result( wp_update_term( $child, $taxonomy, array( 'parent' => $target ) ) );
					}
				}
				cc_tools_taxonomy_result( wp_delete_term( $source, $taxonomy ) );
			}
			break;
		case 'delete':
			foreach ( array_keys( $plan['terms'] ) as $source ) {
				if ( cc_tools_objects( $source, $taxonomy ) ) {
					throw new RuntimeException( __( 'A term now has assignments. Review a new preview before removing it.', 'comic-calendar' ) );
				}
				cc_tools_taxonomy_result( wp_delete_term( $source, $taxonomy ) );
			}
			break;
	}
	cc_tools_notice( 'success', __( 'Taxonomy changes saved.', 'comic-calendar' ) );
}
