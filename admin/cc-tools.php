<?php
/**
 * Native WordPress administration for the editorial CSV workflow.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exceptions are stored as plain text and escaped by the admin renderer or CSV writer.


require_once CC_PLUGIN_PATH . 'admin/cc-tools-csv.php';
require_once CC_PLUGIN_PATH . 'admin/cc-tools-import.php';
require_once CC_PLUGIN_PATH . 'admin/cc-tools-taxonomy.php';

function cc_tools_url( $args = array() ) {
	return add_query_arg( $args, admin_url( 'edit.php?post_type=cc_comic&page=cc-editorial-tools' ) );
}

add_action(
	'admin_menu',
	static function () {
		add_submenu_page( 'edit.php?post_type=cc_comic', __( 'Comic Tools', 'comic-calendar' ), __( 'Tools', 'comic-calendar' ), 'manage_options', 'cc-editorial-tools', 'cc_tools_screen' );
	}
);

add_action(
	'admin_enqueue_scripts',
	static function () {
		if ( 'cc-editorial-tools' === cc_library_param( 'page' ) ) {
			wp_enqueue_script( 'cc-tools', CC_PLUGIN_URL . 'admin/cc-tools.js', array(), filemtime( CC_PLUGIN_PATH . 'admin/cc-tools.js' ), true );
		}
	}
);

function cc_tools_request( $key, $fallback = '' ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Every caller is behind the shared action nonce and uses allowlists for choices.
	return isset( $_POST[ $key ] ) ? map_deep( wp_unslash( $_POST[ $key ] ), 'sanitize_textarea_field' ) : $fallback;
}

function cc_tools_form( $operation, $tab, $job = 0, $multipart = false ) {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" <?php echo $multipart ? 'enctype="multipart/form-data"' : ''; ?>>
		<input type="hidden" name="action" value="cc_editorial_tools">
		<input type="hidden" name="operation" value="<?php echo esc_attr( $operation ); ?>">
		<input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>">
		<?php if ( $job ) : ?>
			<input type="hidden" name="job" value="<?php echo esc_attr( $job ); ?>">
		<?php endif; ?>
		<?php wp_nonce_field( 'cc_editorial_tools' ); ?>
	<?php
}

function cc_tools_hidden( $key, $value ) {
	?>
	<input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>">
	<?php
}

function cc_tools_id_list( $value ) {
	return array_values( array_filter( wp_parse_id_list( $value ) ) );
}

function cc_tools_export_filters( $input ) {
	$status = $input['status'] ?? '';
	$filter = array(
		'status'   => in_array( $status, array( 'publish', 'draft', 'pending', 'future', 'private' ), true ) ? $status : '',
		'after'    => '',
		'before'   => '',
		'ids'      => cc_tools_id_list( $input['ids'] ?? '' ),
		'years'    => array_filter(
			cc_tools_id_list( $input['years'] ?? '' ),
			static function ( $year ) {
				return $year >= 1000 && $year <= 9999; }
		),
		'featured' => ! empty( $input['featured'] ),
		'missing'  => array_intersect( (array) ( $input['missing'] ?? array() ), array( 'categories', 'tags', 'collections', 'caption', 'transcript', 'image_alt_text' ) ),
	);
	foreach ( array( 'after', 'before' ) as $key ) {
		$date = $input[ $key ] ?? '';
		if ( is_string( $date ) && preg_match( '/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $date, $parts ) && checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ) {
			$filter[ $key ] = $date;
		}
	}
	foreach ( cc_tools_taxonomies() as $field => $taxonomy ) {
		$filter[ $field ] = cc_tools_id_list( $input[ $field ] ?? array() );
	}
	return $filter;
}

function cc_tools_export_screen( $input, $summary ) {
	$filters = cc_tools_export_filters( $input );
	?>
	<h2><?php esc_html_e( 'Export comics', 'comic-calendar' ); ?></h2>
	<p><?php esc_html_e( 'Select a preset and optional filters. Choose artwork only if you need an offline copy of the images. CSV dates and times use this site’s timezone.', 'comic-calendar' ); ?></p>
	<?php
	cc_tools_form( 'export', 'export' );
	$selected = $input['preset'] ?? 'complete-library';
	?>
	<table class="form-table"><tbody>
		<tr><th scope="row"><label for="cc-export-preset"><?php esc_html_e( 'Preset', 'comic-calendar' ); ?></label></th><td>
			<select name="filters[preset]" id="cc-export-preset">
				<?php foreach ( cc_tools_presets() as $preset => list( $name ) ) : ?>
					<option value="<?php echo esc_attr( $preset ); ?>" <?php selected( $selected, $preset ); ?>><?php echo esc_html( $name ); ?></option>
				<?php endforeach; ?>
			</select>
			<details <?php echo 'custom-export' === $selected ? 'open' : ''; ?>>
				<summary><?php esc_html_e( 'Columns for Custom Export', 'comic-calendar' ); ?></summary>
				<?php foreach ( array_diff( cc_tools_columns(), array( 'comic_id' ) ) as $column ) : ?>
					<label><input type="checkbox" name="filters[columns][]" value="<?php echo esc_attr( $column ); ?>" <?php checked( in_array( $column, (array) ( $input['columns'] ?? array() ), true ) ); ?>> <?php echo esc_html( $column ); ?></label><br>
				<?php endforeach; ?>
			</details>
		</td></tr>
		<tr><th scope="row"><label for="cc-export-status"><?php esc_html_e( 'Status', 'comic-calendar' ); ?></label></th><td>
			<select name="filters[status]" id="cc-export-status">
				<option value=""><?php esc_html_e( 'All comics', 'comic-calendar' ); ?></option>
				<?php foreach ( array( 'publish', 'draft', 'pending', 'future', 'private' ) as $status ) : ?>
					<option value="<?php echo esc_attr( $status ); ?>" <?php selected( $filters['status'], $status ); ?>><?php echo esc_html( get_post_status_object( $status )->label ); ?></option>
				<?php endforeach; ?>
			</select>
		</td></tr>
		<tr><th scope="row"><?php esc_html_e( 'Publication dates', 'comic-calendar' ); ?></th><td>
			<label><?php esc_html_e( 'From', 'comic-calendar' ); ?> <input type="date" name="filters[after]" value="<?php echo esc_attr( $filters['after'] ); ?>"></label>
			<label><?php esc_html_e( 'Through', 'comic-calendar' ); ?> <input type="date" name="filters[before]" value="<?php echo esc_attr( $filters['before'] ); ?>"></label><br>
			<label><?php esc_html_e( 'Years, separated by commas', 'comic-calendar' ); ?> <input name="filters[years]" value="<?php echo esc_attr( implode( ', ', $filters['years'] ) ); ?>" placeholder="2024, 2025"></label>
		</td></tr>
		<?php foreach ( cc_tools_taxonomies() as $field => $taxonomy ) : ?>
			<tr><th scope="row"><label for="<?php echo esc_attr( 'cc-export-' . $field ); ?>"><?php echo esc_html( get_taxonomy( $taxonomy )->label ); ?></label></th><td>
				<select name="filters[<?php echo esc_attr( $field ); ?>][]" id="<?php echo esc_attr( 'cc-export-' . $field ); ?>" multiple size="5">
					<?php
					foreach ( get_terms(
						array(
							'taxonomy'   => $taxonomy,
							'hide_empty' => false,
						)
					) as $term ) :
						?>
						<option value="<?php echo esc_attr( $term->term_id ); ?>" <?php selected( in_array( $term->term_id, $filters[ $field ], true ) ); ?>><?php echo esc_html( $term->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</td></tr>
		<?php endforeach; ?>
		<tr><th scope="row"><?php esc_html_e( 'Editorial filters', 'comic-calendar' ); ?></th><td>
			<label><input type="checkbox" name="filters[featured]" value="1" <?php checked( $filters['featured'] ); ?>> <?php esc_html_e( 'Editor’s Choice only', 'comic-calendar' ); ?></label><br>
			<?php foreach ( array( 'categories', 'tags', 'collections', 'caption', 'transcript', 'image_alt_text' ) as $field ) : ?>
				<label><input type="checkbox" name="filters[missing][]" value="<?php echo esc_attr( $field ); ?>" <?php checked( in_array( $field, $filters['missing'], true ) ); ?>> <?php echo esc_html( cc_tools_field_label( $field ) ); ?> (<?php esc_html_e( 'missing', 'comic-calendar' ); ?>)</label><br>
			<?php endforeach; ?>
			<label><?php esc_html_e( 'Individual comic IDs, separated by commas', 'comic-calendar' ); ?>
				<input name="filters[ids]" value="<?php echo esc_attr( implode( ', ', $filters['ids'] ) ); ?>">
			</label>
		</td></tr>
		<tr><th scope="row"><label for="cc-artwork-size"><?php esc_html_e( 'Artwork', 'comic-calendar' ); ?></label></th><td>
			<select id="cc-artwork-size" name="filters[artwork]" <?php disabled( ! class_exists( 'ZipArchive' ) ); ?>>
				<?php foreach ( cc_tools_artwork_choices() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $input['artwork'] ?? '', $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php if ( ! class_exists( 'ZipArchive' ) ) : ?>
				<p class="description"><?php esc_html_e( 'Artwork ZIP downloads require the PHP ZIP extension.', 'comic-calendar' ); ?></p>
			<?php endif; ?>
		</td></tr>
	</tbody></table>
	<?php if ( $summary ) : ?>
		<p role="status"><strong>
		<?php
		/* translators: %s: number of comics matching the filters. */
		echo esc_html( sprintf( _n( '%s matching comic', '%s matching comics', $summary['count'], 'comic-calendar' ), number_format_i18n( $summary['count'] ) ) );
		?>
		</strong>
		<?php if ( ! empty( $input['artwork'] ) ) : ?>
			&middot; <?php echo esc_html( sprintf( __( '%1$s of local images before compression, %2$s missing.', 'comic-calendar' ), size_format( $summary['bytes'] ), number_format_i18n( $summary['missing'] ) ) ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment -- Size and number of missing images. ?>
		<?php endif; ?></p>
	<?php endif; ?>
	<?php submit_button( __( 'Count matches', 'comic-calendar' ), 'secondary', 'count', false ); ?>
	<?php if ( $summary ) : ?>
		<?php submit_button( __( 'Download export', 'comic-calendar' ), 'primary', 'download', false ); ?>
		<p class="description"><?php esc_html_e( 'If you change the filters, count the matches again before downloading.', 'comic-calendar' ); ?></p>
	<?php endif; ?>
	</form>
	<?php
}

function cc_tools_field_label( $field ) {
	$terms = cc_tools_taxonomies();
	return isset( $terms[ $field ] ) ? get_taxonomy( $terms[ $field ] )->label : ucwords( str_replace( '_', ' ', $field ) );
}

function cc_tools_artwork_choices() {
	return array(
		''          => __( 'CSV only', 'comic-calendar' ),
		'large'     => __( 'ZIP with large images', 'comic-calendar' ),
		'thumbnail' => __( 'ZIP with thumbnails', 'comic-calendar' ),
		'medium'    => __( 'ZIP with medium images', 'comic-calendar' ),
		'original'  => __( 'ZIP with original images', 'comic-calendar' ),
	);
}

function cc_tools_export_action() {
	$input   = (array) cc_tools_request( 'filters', array() );
	$filters = cc_tools_export_filters( $input );
	$artwork = sanitize_key( $input['artwork'] ?? '' );
	$artwork = array_key_exists( $artwork, cc_tools_artwork_choices() ) ? $artwork : '';
	$presets = cc_tools_presets();
	$preset  = sanitize_key( $input['preset'] ?? '' );
	$preset  = isset( $presets[ $preset ] ) ? $preset : 'complete-library';
	$columns = 'custom-export' === $preset ? array_intersect( cc_tools_columns(), (array) ( $input['columns'] ?? array() ) ) : $presets[ $preset ][1];
	$hash    = hash( 'sha256', wp_json_encode( array( $filters, $preset, $columns, $artwork ) ) );
	$key     = 'cc_editorial_export_' . get_current_user_id();
	$prior   = get_transient( $key );
	if ( cc_tools_request( 'download' ) && $prior && hash_equals( $prior['hash'], $hash ) ) {
		cc_tools_export_comics( $filters, $columns, 'comic-calendar-' . $preset . '-' . wp_date( 'Y-m-d' ), $artwork );
		exit;
	}
	$summary = array(
		'count'   => 0,
		'bytes'   => 0,
		'missing' => 0,
		'hash'    => $hash,
		'input'   => $input,
	);
	foreach ( cc_tools_matching_comics( $filters ) as $comic ) {
		++$summary['count'];
		if ( $artwork ) {
			$file = cc_tools_artwork_file( $comic->ID, $artwork );
			if ( $file ) {
				$summary['bytes'] += filesize( $file );
			} else {
				++$summary['missing'];
			}
		}
	}
	set_transient( $key, $summary, 30 * MINUTE_IN_SECONDS );
}

function cc_tools_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You cannot manage comic editorial tools.', 'comic-calendar' ), '', array( 'response' => 403 ) );
	}
	$tabs = array(
		'export'   => __( 'Export Comics', 'comic-calendar' ),
		'import'   => __( 'Import Comics', 'comic-calendar' ),
		'taxonomy' => __( 'Taxonomy Management', 'comic-calendar' ),
		'history'  => __( 'Import History', 'comic-calendar' ),
	);
	$tab  = cc_library_param( 'tab', 'export' );
	$tab  = isset( $tabs[ $tab ] ) ? $tab : 'export';
	$id   = absint( cc_library_param( 'job' ) );
	?>
	<div class="wrap">
	<h1><?php esc_html_e( 'Comic Calendar Tools', 'comic-calendar' ); ?></h1>
	<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Comic Calendar tools', 'comic-calendar' ); ?>">
		<?php foreach ( $tabs as $key => $label ) : ?>
			<a href="<?php echo esc_url( cc_tools_url( array( 'tab' => $key ) ) ); ?>" class="nav-tab<?php echo $key === $tab ? ' nav-tab-active' : ''; ?>" <?php echo $key === $tab ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
	</nav>
	<?php
	$notice = get_transient( 'cc_editorial_notice_' . get_current_user_id() );
	if ( $notice ) {
		delete_transient( 'cc_editorial_notice_' . get_current_user_id() );
		echo '<div class="notice notice-' . esc_attr( $notice['kind'] ) . '"><p>' . esc_html( $notice['message'] ) . '</p></div>';
	}
	try {
		cc_tools_install();
		switch ( $tab ) {
			case 'export':
				$summary = get_transient( 'cc_editorial_export_' . get_current_user_id() );
				cc_tools_export_screen( $summary['input'] ?? array(), $summary );
				break;
			case 'taxonomy':
				cc_tools_taxonomy_screen();
				break;
			case 'history':
			case 'import':
				if ( $id ) {
					cc_tools_job_screen( cc_tools_job( $id ) );
				} elseif ( 'history' === $tab ) {
					cc_tools_history();
				} else {
					cc_tools_upload_screen();
				}
				break;
		}
	} catch ( RuntimeException $error ) {
		echo '<p role="alert">' . esc_html( $error->getMessage() ) . '</p>';
	}
	?>
	</div>
	<?php
}

function cc_tools_upload_screen() {
	?>
	<h2><?php esc_html_e( 'Upload a comic metadata CSV', 'comic-calendar' ); ?></h2>
	<p><?php esc_html_e( 'Upload your CSV to preview updates to existing comics. Include only the editable columns you want to update. Blank cells keep the current values, and categories, tags, and collections are added to existing assignments.', 'comic-calendar' ); ?></p>
	<?php cc_tools_form( 'upload', 'import', 0, true ); ?>
	<p><label><?php esc_html_e( 'UTF-8 CSV file', 'comic-calendar' ); ?> <input type="file" name="editorial_csv" accept=".csv,text/csv" required></label></p>
	<details>
		<summary><?php esc_html_e( 'Import options', 'comic-calendar' ); ?></summary>
		<p><label><input type="checkbox" name="custom_setup" value="1"> <?php esc_html_e( 'Set custom column mappings or change how values are imported', 'comic-calendar' ); ?></label></p>
	</details>
	<?php submit_button( __( 'Preview CSV', 'comic-calendar' ) ); ?>
	</form>
	<a href="<?php echo esc_url( CC_PLUGIN_URL . 'docs/samples/editorial-import.csv' ); ?>" download><?php esc_html_e( 'Download sample CSV', 'comic-calendar' ); ?></a>
	<?php
}

function cc_tools_config_screen( $job ) {
	$headers = $job['settings']['headers'];
	$saved   = $job['settings'];
	$targets = array_merge( array( 'comic_id' ), cc_tools_import_fields(), array( 'last_modified', 'metadata_fingerprint' ) );
	?>
	<h2><?php esc_html_e( 'Map columns and configure the import', 'comic-calendar' ); ?></h2>
	<p><?php esc_html_e( 'Map the ID column and tick only the columns you want to update. The last modified timestamp and fingerprint are used only to flag conflicts.', 'comic-calendar' ); ?></p>
	<?php cc_tools_form( 'configure', 'import', $job['id'] ); ?>
	<table class="widefat striped">
		<thead><tr><th><?php esc_html_e( 'CSV column', 'comic-calendar' ); ?></th><th><?php esc_html_e( 'Map to', 'comic-calendar' ); ?></th><th><?php esc_html_e( 'Update field', 'comic-calendar' ); ?></th><th><?php esc_html_e( 'Clear if blank', 'comic-calendar' ); ?></th></tr></thead>
		<tbody>
		<?php foreach ( $headers as $index => $header ) : ?>
			<?php
			$previous = array_search( $index, $saved['mapping'] ?? array(), true );
			$standard = cc_tools_header_key( $header );
			$mapped   = false !== $previous ? $previous : ( in_array( $standard, $targets, true ) ? $standard : '' );
			?>
			<tr>
				<th scope="row"><label for="<?php echo esc_attr( 'cc-map-' . $index ); ?>"><?php echo esc_html( $header ); ?></label></th>
				<td><select name="map[<?php echo esc_attr( $index ); ?>]" id="<?php echo esc_attr( 'cc-map-' . $index ); ?>" data-cc-import-map>
					<option value=""><?php esc_html_e( 'Ignore column', 'comic-calendar' ); ?></option>
					<?php foreach ( $targets as $field ) : ?>
						<option value="<?php echo esc_attr( $field ); ?>" <?php selected( $field, $mapped ); ?>><?php echo esc_html( cc_tools_field_label( $field ) ); ?></option>
					<?php endforeach; ?>
				</select></td>
				<td><label><input type="checkbox" name="update[]" value="<?php echo esc_attr( $index ); ?>" <?php checked( in_array( $mapped, $saved['fields'] ?? cc_tools_import_fields(), true ) ); ?>> <?php esc_html_e( 'Update', 'comic-calendar' ); ?> <span class="screen-reader-text"><?php echo esc_html( $header ); ?></span></label></td>
				<td><label><input type="checkbox" name="clear[]" value="<?php echo esc_attr( $index ); ?>" <?php checked( in_array( $mapped, $saved['clear'] ?? array(), true ) ); ?>> <?php esc_html_e( 'Clear', 'comic-calendar' ); ?> <span class="screen-reader-text"><?php echo esc_html( $header ); ?></span></label></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<h3><?php esc_html_e( 'Taxonomy behavior', 'comic-calendar' ); ?></h3>
	<p><?php esc_html_e( 'To map names, enter one incoming name and existing slug or term ID per line, separated by an equals sign.', 'comic-calendar' ); ?></p>
	<?php foreach ( cc_tools_taxonomies() as $field => $taxonomy ) : ?>
		<fieldset>
			<legend><strong><?php echo esc_html( get_taxonomy( $taxonomy )->label ); ?></strong></legend>
			<label><?php esc_html_e( 'Assignments', 'comic-calendar' ); ?>
				<select name="modes[<?php echo esc_attr( $field ); ?>]">
					<?php
					foreach ( array(
						'append'  => __( 'Append', 'comic-calendar' ),
						'replace' => __( 'Replace', 'comic-calendar' ),
						'fill'    => __( 'Fill missing only', 'comic-calendar' ),
						'ignore'  => __( 'Ignore', 'comic-calendar' ),
					) as $value => $label ) :
						?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $saved['modes'][ $field ] ?? 'append', $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label><?php esc_html_e( 'Missing terms', 'comic-calendar' ); ?>
				<select name="missing[<?php echo esc_attr( $field ); ?>]">
					<?php
					foreach ( array(
						'create' => __( 'Create new terms when the preview is approved', 'comic-calendar' ),
						'skip'   => __( 'Skip missing terms', 'comic-calendar' ),
						'map'    => __( 'Require an existing-term mapping', 'comic-calendar' ),
						'reject' => __( 'Reject record with missing terms', 'comic-calendar' ),
					) as $value => $label ) :
						?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $saved['missing'][ $field ] ?? 'create', $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<p><label><?php esc_html_e( 'Term mappings', 'comic-calendar' ); ?> <textarea class="large-text" rows="2" name="term_map[<?php echo esc_attr( $field ); ?>]"><?php echo esc_textarea( $saved['mapping_text'][ $field ] ?? '' ); ?></textarea></label></p>
		</fieldset>
	<?php endforeach; ?>
	<label><?php esc_html_e( 'Export conflicts', 'comic-calendar' ); ?>
		<select name="conflicts">
			<option value="proceed"><?php esc_html_e( 'Include with a warning in the preview', 'comic-calendar' ); ?></option>
			<option value="skip" <?php selected( $saved['conflicts'] ?? 'proceed', 'skip' ); ?>><?php esc_html_e( 'Skip records changed since export', 'comic-calendar' ); ?></option>
		</select>
	</label>
	<?php submit_button( __( 'Build dry-run preview', 'comic-calendar' ) ); ?>
	</form>
	<?php
}

function cc_tools_configure( $job, $automatic = false ) {
	global $wpdb;
	list( , $table ) = cc_tools_tables();
	$targets         = array_merge( array( 'comic_id' ), cc_tools_import_fields(), array( 'last_modified', 'metadata_fingerprint' ) );
	$config          = array(
		'headers'      => $job['settings']['headers'],
		'mapping'      => array(),
		'fields'       => array(),
		'clear'        => array(),
		'modes'        => array(),
		'missing'      => array(),
		'term_map'     => array(),
		'mapping_text' => $automatic ? array() : (array) cc_tools_request( 'term_map', array() ),
		'proposals'    => array(),
		'conflicts'    => ! $automatic && 'skip' === cc_tools_request( 'conflicts' ) ? 'skip' : 'proceed',
		'preview_key'  => wp_generate_uuid4(),
	);
	$update          = $automatic ? array_keys( $config['headers'] ) : array_map( 'absint', (array) cc_tools_request( 'update', array() ) );
	$clear           = $automatic ? array() : array_map( 'absint', (array) cc_tools_request( 'clear', array() ) );
	$mapping         = $automatic ? array_map( 'cc_tools_header_key', $config['headers'] ) : (array) cc_tools_request( 'map', array() );
	foreach ( $mapping as $index => $field ) {
		if ( ! isset( $config['headers'][ $index ] ) || ! in_array( $field, $targets, true ) ) {
			continue;
		}
		if ( isset( $config['mapping'][ $field ] ) ) {
			if ( $automatic ) {
				return false;
			}
			throw new RuntimeException( __( 'Map each supported field to only one column.', 'comic-calendar' ) );
		}
		$config['mapping'][ $field ] = (int) $index;
		if ( in_array( (int) $index, $update, true ) && in_array( $field, cc_tools_import_fields(), true ) ) {
			$config['fields'][] = $field;
			if ( in_array( (int) $index, $clear, true ) ) {
				$config['clear'][] = $field;
			}
		}
	}
	if ( ! isset( $config['mapping']['comic_id'] ) || ! $config['fields'] ) {
		if ( $automatic ) {
			return false;
		}
		throw new RuntimeException( __( 'Map a comic ID column and select at least one editable field.', 'comic-calendar' ) );
	}
	$modes   = $automatic ? array() : (array) cc_tools_request( 'modes', array() );
	$missing = $automatic ? array() : (array) cc_tools_request( 'missing', array() );
	foreach ( cc_tools_taxonomies() as $field => $taxonomy ) {
		$mode                        = $modes[ $field ] ?? 'append';
		$policy                      = $missing[ $field ] ?? 'create';
		$config['modes'][ $field ]   = in_array( $mode, array( 'append', 'replace', 'fill', 'ignore' ), true ) ? $mode : 'append';
		$config['missing'][ $field ] = in_array( $policy, array( 'create', 'skip', 'map', 'reject' ), true ) ? $policy : 'reject';
		foreach ( preg_split( '/\R/u', (string) ( $config['mapping_text'][ $field ] ?? '' ) ) as $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}
			$parts = array_map( 'trim', explode( '=', $line, 2 ) );
			$slug  = $parts[1] ?? '';
			$term  = ctype_digit( $slug ) ? get_term( (int) $slug, $taxonomy ) : get_term_by( 'slug', $slug, $taxonomy );
			if ( ! $parts[0] || ! $term instanceof WP_Term ) {
				throw new RuntimeException( __( 'Each term mapping must point to an existing term in the selected taxonomy.', 'comic-calendar' ) );
			}
			$config['term_map'][ $field ][ cc_tools_fold( cc_tools_term_text( $parts[0] ) ) ] = (int) $term->term_id;
		}
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reset staged rows for a new preview.
	$result = $wpdb->update(
		$table,
		array(
			'status'   => 'raw',
			'journal'  => '{}',
			'excluded' => 0,
		),
		array( 'job_id' => $job['id'] )
	);
	if ( false === $result ) {
		throw new RuntimeException( __( 'The saved CSV could not be prepared for preview.', 'comic-calendar' ) );
	}
	cc_tools_job_save( $job['id'], 'indexing', $config );
	return true;
}

require_once CC_PLUGIN_PATH . 'admin/cc-tools-jobs-ui.php';
