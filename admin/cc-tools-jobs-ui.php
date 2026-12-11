<?php
/**
 * Editorial preview, confirmation, reports, and history screens.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exceptions are stored as plain text and escaped by the admin renderer or CSV writer.


function cc_tools_status_labels() {
	return array(
		'raw'               => __( 'Uploaded', 'comic-calendar' ),
		'indexed'           => __( 'Indexed', 'comic-calendar' ),
		'invalid'           => __( 'Invalid', 'comic-calendar' ),
		'planned'           => __( 'Proposed changes', 'comic-calendar' ),
		'unchanged'         => __( 'Unchanged', 'comic-calendar' ),
		'skipped'           => __( 'Skipped', 'comic-calendar' ),
		'applying'          => __( 'Interrupted', 'comic-calendar' ),
		'applied'           => __( 'Updated', 'comic-calendar' ),
		'failed'            => __( 'Failed', 'comic-calendar' ),
		'restored'          => __( 'Restored', 'comic-calendar' ),
		'rollback_conflict' => __( 'Rollback conflict', 'comic-calendar' ),
	);
}

function cc_tools_job_screen( $job ) {
	$phase = $job['phase'];
	$id    = (int) $job['id'];
	?>
	<p><strong><?php echo esc_html( $job['filename'] ); ?></strong> &middot; <?php echo esc_html( wp_date( 'Y-m-d H:i T', (int) $job['created'] ) ); ?></p>
	<?php
	if ( 'staging' === $phase ) {
		echo '<p>' . esc_html__( 'This upload did not finish staging. Wait for the original request or upload the CSV again.', 'comic-calendar' ) . '</p>';
		return;
	}
	if ( 'upload' === $phase || ( 'preview' === $phase && 'configure' === cc_library_param( 'step' ) ) ) {
		cc_tools_config_screen( $job );
		return;
	}

	$counts = cc_tools_job_counts( $id );
	if ( in_array( $phase, array( 'indexing', 'previewing', 'running', 'rollback' ), true ) ) {
		$labels  = array(
			'indexing'   => __( 'Checking comic IDs', 'comic-calendar' ),
			'previewing' => __( 'Building dry-run preview', 'comic-calendar' ),
			'running'    => __( 'Applying approved changes', 'comic-calendar' ),
			'rollback'   => __( 'Restoring previous values', 'comic-calendar' ),
		);
		$pending = array(
			'indexing'   => array( 'raw' ),
			'previewing' => array( 'indexed' ),
			'running'    => array( 'planned', 'applying' ),
			'rollback'   => array( 'applied', 'failed' ),
		);
		$total   = array_sum( array_column( $counts, 'total' ) );
		$done    = $total - array_sum( array_column( array_intersect_key( $counts, array_flip( $pending[ $phase ] ) ), 'total' ) );
		?>
		<h2><?php echo esc_html( $labels[ $phase ] ); ?></h2>
		<p role="status"><?php echo esc_html( "$done / $total" ); ?></p>
		<progress aria-label="<?php echo esc_attr( $labels[ $phase ] ); ?>" value="<?php echo esc_attr( $done ); ?>" max="<?php echo esc_attr( max( 1, $total ) ); ?>"></progress>
		<p><?php esc_html_e( 'Run the next batch to continue. You can leave this page and resume from Import History.', 'comic-calendar' ); ?></p>
		<?php cc_tools_form( 'batch', 'import', $id ); ?>
		<?php submit_button( __( 'Run next batch', 'comic-calendar' ), 'primary', 'run_batch', false ); ?>
		<label><input type="checkbox" name="auto" value="1" <?php checked( '1' === cc_library_param( 'auto' ) ); ?> data-cc-auto-batches> <?php esc_html_e( 'Continue batches automatically while this page is open', 'comic-calendar' ); ?></label>
		</form>
		<?php
		return;
	}
	$is_preview = 'preview' === $phase;
	?>
	<h2><?php echo esc_html( $is_preview ? __( 'Dry-run preview', 'comic-calendar' ) : ( 'rolled_back' === $phase ? __( 'Rollback results', 'comic-calendar' ) : __( 'Import results', 'comic-calendar' ) ) ); ?></h2>
	<?php if ( $is_preview ) : ?>
		<p><?php esc_html_e( 'Review current and proposed values before approving this import. Comic metadata and taxonomy assignments have not been changed.', 'comic-calendar' ); ?></p>
	<?php endif; ?>
	<ul>
		<li><?php echo esc_html( __( 'Total records', 'comic-calendar' ) . ' · ' . number_format_i18n( array_sum( array_column( $counts, 'total' ) ) ) ); ?></li>
		<?php foreach ( cc_tools_status_labels() as $status => $label ) : ?>
			<?php if ( isset( $counts[ $status ] ) ) : ?>
				<li><?php echo esc_html( $label . ' · ' . number_format_i18n( $counts[ $status ]->total ) ); ?></li>
			<?php endif; ?>
		<?php endforeach; ?>
		<?php if ( $is_preview ) : ?>
			<li><?php echo esc_html( __( 'Valid records', 'comic-calendar' ) . ' · ' . number_format_i18n( ( $counts['planned']->total ?? 0 ) + ( $counts['unchanged']->total ?? 0 ) ) ); ?></li>
			<li><?php echo esc_html( __( 'Excluded records', 'comic-calendar' ) . ' · ' . number_format_i18n( array_sum( array_column( $counts, 'excluded' ) ) ) ); ?></li>
		<?php else : ?>
			<?php $totals = $job['settings']['totals'] ?? array(); ?>
			<li><?php echo esc_html( __( 'Fields updated', 'comic-calendar' ) . ' · ' . number_format_i18n( $totals['fields'] ?? 0 ) ); ?></li>
			<li><?php echo esc_html( __( 'Taxonomy relationships removed', 'comic-calendar' ) . ' · ' . number_format_i18n( $totals['removed'] ?? 0 ) ); ?></li>
			<li><?php echo esc_html( __( 'Taxonomy terms created', 'comic-calendar' ) . ' · ' . number_format_i18n( $totals['created'] ?? 0 ) ); ?></li>
		<?php endif; ?>
	</ul>
	<?php cc_tools_form( 'report', $is_preview ? 'import' : 'history', $id ); ?>
	<?php submit_button( $is_preview ? __( 'Download dry-run CSV', 'comic-calendar' ) : __( 'Download results CSV', 'comic-calendar' ), 'secondary', 'report', false ); ?>
	<?php submit_button( $is_preview ? __( 'Download proposed backup CSV', 'comic-calendar' ) : __( 'Download backup CSV', 'comic-calendar' ), 'secondary', 'backup', false ); ?>
	</form>
	<?php if ( $is_preview ) : ?>
		<p><a href="
		<?php
		echo esc_url(
			cc_tools_url(
				array(
					'tab'  => 'import',
					'job'  => $id,
					'step' => 'configure',
				)
			)
		);
		?>
					"><?php esc_html_e( 'Revise mappings and options', 'comic-calendar' ); ?></a></p>
	<?php endif; ?>
	<?php cc_tools_rows_screen( $job ); ?>
	<?php if ( $is_preview && ! empty( $counts['planned']->total ) ) : ?>
		<div id="cc-import-approval">
		<h3><?php esc_html_e( 'Approve and apply', 'comic-calendar' ); ?></h3>
		<?php cc_tools_form( 'confirm', 'import', $id ); ?>
		<?php $proposals = $job['settings']['proposals']; ?>
		<?php if ( $proposals ) : ?>
			<fieldset data-cc-term-approvals>
				<legend><?php esc_html_e( 'Approve proposed new terms', 'comic-calendar' ); ?></legend>
				<p class="description"><?php esc_html_e( 'Records that need an unapproved term are skipped. Revise mappings to use an existing term.', 'comic-calendar' ); ?></p>
				<?php
				$similar = cc_tools_term_candidates();
				foreach ( $proposals as $key => $proposal ) :
					$candidates = cc_tools_similar_names( $proposal['name'], $similar[ $proposal['field'] ] ?? array() );
					?>
					<label><input type="checkbox" name="approved[]" value="<?php echo esc_attr( $key ); ?>"> <?php echo esc_html( cc_tools_field_label( $proposal['field'] ) . ' · ' . $proposal['name'] ); ?></label>
					<?php if ( $candidates ) : ?>
						<span class="description"><?php echo esc_html( __( 'Similar existing terms', 'comic-calendar' ) . ' · ' . implode( ', ', $candidates ) ); ?></span>
					<?php endif; ?><br>
				<?php endforeach; ?>
			</fieldset>
		<?php endif; ?>
		<p><label><input name="remove" type="checkbox" value="1"> <?php esc_html_e( 'Approve the removal of existing taxonomy assignments shown in the preview', 'comic-calendar' ); ?></label></p>
		<p><label><input name="confirm" type="checkbox" value="1" required> <?php esc_html_e( 'I reviewed the preview and approve applying the selected changes.', 'comic-calendar' ); ?></label></p>
		<?php submit_button( __( 'Start import', 'comic-calendar' ) ); ?>
		</form>
		</div>
	<?php elseif ( 'complete' === $phase && ( ! empty( $counts['applied']->total ) || ! empty( $counts['failed']->total ) ) ) : ?>
		<h3><?php esc_html_e( 'Roll back this import', 'comic-calendar' ); ?></h3>
		<?php cc_tools_form( 'rollback', 'history', $id ); ?>
		<p><label><input name="confirm" type="checkbox" value="1" required> <?php esc_html_e( 'Restore recorded previous values where they still match this import. Keep later edits and list conflicts.', 'comic-calendar' ); ?></label></p>
		<?php submit_button( __( 'Start rollback', 'comic-calendar' ), 'secondary' ); ?>
		</form>
	<?php endif; ?>
	<?php
}

function cc_tools_rows_screen( $job ) {
	$is_preview = 'preview' === $job['phase'];
	$id         = (int) $job['id'];
	$tab        = $is_preview ? 'import' : 'history';
	$filter     = cc_library_param( 'show', '' );
	$per_page   = 20;
	$page       = max( 1, absint( cc_library_param( 'records_page' ) ) );
	$statuses   = array();
	if ( 'changes' === $filter ) {
		$statuses = array( 'planned', 'applied' );
	} elseif ( 'issues' === $filter ) {
		$statuses = array( 'invalid', 'failed', 'skipped', 'rollback_conflict' );
	}
	$include_warnings = 'warnings' === $filter;
	$offset           = ( $page - 1 ) * $per_page;
	if ( $include_warnings ) {
		$rows = cc_tools_warned_rows( $id, $per_page + 1, $offset );
	} else {
		$rows = cc_tools_job_rows( $id, $statuses, $per_page + 1, $offset );
	}
	$base   = array(
		'tab' => $tab,
		'job' => $id,
	);
	$labels = cc_tools_status_labels();
	?>
	<h3><?php esc_html_e( 'Comic-by-comic comparison', 'comic-calendar' ); ?></h3>
	<p>
		<?php
		foreach ( array(
			''         => __( 'All records', 'comic-calendar' ),
			'changes'  => __( 'Changes', 'comic-calendar' ),
			'warnings' => __( 'Warnings', 'comic-calendar' ),
			'issues'   => __( 'Errors and skips', 'comic-calendar' ),
		) as $value => $label ) :
			?>
			<a href="<?php echo esc_url( cc_tools_url( $base + array( 'show' => $value ) ) ); ?>" <?php echo $value === $filter ? 'aria-current="true"' : ''; ?>><?php echo esc_html( $label ); ?></a> &nbsp;
		<?php endforeach; ?>
	</p>
	<?php if ( $is_preview ) : ?>
		<?php cc_tools_form( 'row_choices', 'import', $id ); ?>
		<?php cc_tools_hidden( 'records_page', $page ); ?>
		<?php cc_tools_hidden( 'show', $filter ); ?>
	<?php endif; ?>
	<table class="widefat striped"><thead><tr>
		<th scope="col"><?php esc_html_e( 'Record', 'comic-calendar' ); ?></th>
		<th scope="col"><?php esc_html_e( 'Field', 'comic-calendar' ); ?></th>
		<th scope="col"><?php esc_html_e( 'Previous value', 'comic-calendar' ); ?></th>
		<th scope="col"><?php echo esc_html( $is_preview ? __( 'Proposed value', 'comic-calendar' ) : __( 'Applied or proposed value', 'comic-calendar' ) ); ?></th>
	</tr></thead><tbody>
	<?php foreach ( array_slice( $rows, 0, $per_page ) as $row ) : ?>
		<?php
		$journal   = json_decode( $row['journal'], true );
		$permitted = ! isset( $journal['title'] ) || cc_tools_can_comic( get_post( $row['comic_id'] ) );
		?>
		<tr><th scope="rowgroup" colspan="4">
			<?php
			echo esc_html( '#' . $row['line'] . ' · ' . $row['comic_id'] . ' · ' . ( $permitted ? ( $journal['title'] ?? '' ) : '' ) . ' · ' . $labels[ $row['status'] ] );
			?>
			<?php if ( $is_preview && 'planned' === $row['status'] && $permitted ) : ?>
				<?php cc_tools_hidden( 'shown[]', $row['line'] ); ?>
				<label><input type="checkbox" name="exclude[]" value="<?php echo esc_attr( $row['line'] ); ?>" <?php checked( $row['excluded'], 1 ); ?>> <?php esc_html_e( 'Exclude this record', 'comic-calendar' ); ?></label>
				<?php if ( ! empty( $journal['conflict'] ) && 'proceed' === $job['settings']['conflicts'] ) : ?>
					<label><input type="checkbox" name="reviewed[]" value="<?php echo esc_attr( $row['line'] ); ?>" <?php checked( in_array( (int) $row['line'], $job['settings']['reviewed'], true ) ); ?>> <?php esc_html_e( 'Approve this export conflict', 'comic-calendar' ); ?></label>
				<?php endif; ?>
			<?php endif; ?>
		</th></tr>
		<?php if ( $permitted ) : ?>
			<?php foreach ( $journal['changes'] ?? array() as $field => $change ) : ?>
				<?php
				$before = cc_tools_display_value( $field, $change['before'] );
				$after  = cc_tools_display_value( $field, $journal['applied'][ $field ] ?? $change['after'] );
				if ( $is_preview && $change['new'] ) {
					$after = trim( $after . ' ' . __( 'New terms', 'comic-calendar' ) . ' · ' . cc_tools_join_terms( $change['new'] ) );
				}
				?>
				<tr>
					<td></td><th scope="row"><?php echo esc_html( cc_tools_field_label( $field ) ); ?></th>
					<td style="white-space:pre-wrap;overflow-wrap:anywhere"><?php echo esc_html( $before ); ?></td>
					<td style="white-space:pre-wrap;overflow-wrap:anywhere"><?php echo esc_html( '' === $after ? __( 'Clear existing value', 'comic-calendar' ) : $after ); ?></td>
				</tr>
			<?php endforeach; ?>
			<?php foreach ( $journal['warnings'] ?? array() as $warning ) : ?>
				<tr><td colspan="4"><?php echo esc_html( $warning ); ?></td></tr>
			<?php endforeach; ?>
			<?php foreach ( $journal['created'] ?? array() as $field => $names ) : ?>
				<tr><td colspan="4"><?php echo esc_html( __( 'Created terms', 'comic-calendar' ) . ' · ' . cc_tools_field_label( $field ) . ' · ' . cc_tools_join_terms( $names ) ); ?></td></tr>
			<?php endforeach; ?>
		<?php endif; ?>
	<?php endforeach; ?>
	</tbody></table>
	<?php if ( $is_preview ) : ?>
		<?php submit_button( __( 'Save exclusions and conflict approvals for this page', 'comic-calendar' ), 'secondary' ); ?>
		</form>
	<?php endif; ?>
	<p>
	<?php if ( $page > 1 ) : ?>
		<a href="
		<?php
		echo esc_url(
			cc_tools_url(
				$base + array(
					'show'         => $filter,
					'records_page' => $page - 1,
				)
			)
		);
		?>
					"><?php esc_html_e( 'Previous records', 'comic-calendar' ); ?></a>
	<?php endif; ?>
	<?php if ( count( $rows ) > $per_page ) : ?>
		<a href="
		<?php
		echo esc_url(
			cc_tools_url(
				$base + array(
					'show'         => $filter,
					'records_page' => $page + 1,
				)
			)
		);
		?>
					"><?php esc_html_e( 'Next records', 'comic-calendar' ); ?></a>
	<?php endif; ?>
	</p>
	<?php
}

function cc_tools_display_value( $field, $value ) {
	return is_array( $value ) ? cc_tools_join_terms( cc_tools_term_names( $value, cc_tools_taxonomies()[ $field ] ) ) : $value;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Private administrative journal reads and updates.
function cc_tools_warned_rows( $id, $limit, $offset ) {
	global $wpdb;
	list( , $rows ) = cc_tools_tables();
	return $wpdb->get_results(
		$wpdb->prepare( "SELECT * FROM $rows WHERE job_id = %d AND journal LIKE %s AND journal NOT LIKE %s ORDER BY line LIMIT %d OFFSET %d", $id, '%"warnings":[%', '%"warnings":[],%', $limit, $offset ),
		ARRAY_A
	);
}

function cc_tools_history() {
	global $wpdb;
	list( $table, $rows ) = cc_tools_tables();
	$page                 = max( 1, absint( cc_library_param( 'history_page' ) ) );
	$jobs                 = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, owner, filename, phase, created, (SELECT COUNT(*) FROM $rows WHERE job_id = $table.id) AS comics
			FROM $table WHERE owner = %d OR phase IN ('complete','rolled_back') ORDER BY id DESC LIMIT 21 OFFSET %d",
			get_current_user_id(),
			( $page - 1 ) * 20
		),
		ARRAY_A
	);
	$retention            = cc_tools_retention();
	?>
	<h2><?php esc_html_e( 'Import history', 'comic-calendar' ); ?></h2>
	<table class="widefat striped"><thead><tr>
		<th><?php esc_html_e( 'CSV', 'comic-calendar' ); ?></th><th><?php esc_html_e( 'Date', 'comic-calendar' ); ?></th><th><?php esc_html_e( 'Administrator', 'comic-calendar' ); ?></th><th><?php esc_html_e( 'Status', 'comic-calendar' ); ?></th><th><?php esc_html_e( 'Records', 'comic-calendar' ); ?></th>
	</tr></thead><tbody>
	<?php foreach ( array_slice( $jobs, 0, 20 ) as $job ) : ?>
		<?php $admin = get_userdata( $job['owner'] ); ?>
		<tr>
			<td><a href="
			<?php
			echo esc_url(
				cc_tools_url(
					array(
						'tab' => 'history',
						'job' => $job['id'],
					)
				)
			);
			?>
							"><?php echo esc_html( $job['filename'] ); ?></a></td>
			<td><?php echo esc_html( wp_date( 'Y-m-d H:i T', (int) $job['created'] ) ); ?></td>
			<td><?php echo esc_html( $admin ? $admin->display_name : '#' . $job['owner'] ); ?></td>
			<td><?php echo esc_html( ucwords( str_replace( '_', ' ', $job['phase'] ) ) ); ?></td>
			<td><?php echo esc_html( number_format_i18n( $job['comics'] ) ); ?></td>
		</tr>
	<?php endforeach; ?>
	</tbody></table>
	<p>
	<?php if ( $page > 1 ) : ?>
		<a href="
		<?php
		echo esc_url(
			cc_tools_url(
				array(
					'tab'          => 'history',
					'history_page' => $page - 1,
				)
			)
		);
		?>
					"><?php esc_html_e( 'Newer jobs', 'comic-calendar' ); ?></a>
	<?php endif; ?>
	<?php if ( count( $jobs ) > 20 ) : ?>
		<a href="
		<?php
		echo esc_url(
			cc_tools_url(
				array(
					'tab'          => 'history',
					'history_page' => $page + 1,
				)
			)
		);
		?>
					"><?php esc_html_e( 'Older jobs', 'comic-calendar' ); ?></a>
	<?php endif; ?>
	</p>
	<h3><?php esc_html_e( 'Backup retention', 'comic-calendar' ); ?></h3>
	<p><?php esc_html_e( 'The daily cleanup removes expired backups and inactive unconfirmed uploads. Keep an external backup if you need it for longer.', 'comic-calendar' ); ?></p>
	<?php cc_tools_form( 'retention', 'history' ); ?>
	<label><?php esc_html_e( 'Days to retain completed imports', 'comic-calendar' ); ?> <input type="number" min="1" max="365" name="days" value="<?php echo esc_attr( $retention['days'] ); ?>"></label>
	<label><?php esc_html_e( 'Maximum completed imports', 'comic-calendar' ); ?> <input type="number" min="1" max="100" name="count" value="<?php echo esc_attr( $retention['count'] ); ?>"></label>
	<?php submit_button( __( 'Save retention settings', 'comic-calendar' ) ); ?>
	</form>
	<?php
}

function cc_tools_report( $job, $backup ) {
	$filename = 'comic-calendar-' . ( $backup ? 'backup' : 'report' ) . '-' . $job['id'] . '.csv';
	cc_tools_download_headers( $filename );
	$stream = cc_tools_csv_open();
	cc_tools_csv_row( $stream, array( 'record', 'comic_id', 'title', 'status', 'field', 'previous_value', 'applied_or_proposed_value', 'warning', 'previous_term_ids', 'created_terms' ) );
	$offset = 0;
	do {
		$rows = cc_tools_job_rows( (int) $job['id'], array(), 100, $offset );
		foreach ( $rows as $row ) {
			$journal = json_decode( $row['journal'], true );
			if ( isset( $journal['title'] ) && ! cc_tools_can_comic( get_post( $row['comic_id'] ) ) ) {
				continue;
			}
			$base = array( $row['line'], $row['comic_id'], $journal['title'] ?? '', $row['excluded'] ? 'excluded' : $row['status'] );
			foreach ( $journal['changes'] ?? array() as $field => $change ) {
				if ( $backup && ( $row['excluded'] || ( 'preview' !== $job['phase'] && ! array_key_exists( $field, $journal['attempted'] ?? array() ) ) ) ) {
					continue;
				}
				$value = $journal['attempted'][ $field ] ?? $change['after'];
				$after = cc_tools_display_value( $field, $value );
				if ( ! isset( $journal['attempted'][ $field ] ) && $change['new'] ) {
					$after = cc_tools_join_terms( array_merge( cc_tools_term_names( $value, cc_tools_taxonomies()[ $field ] ), array_values( $change['new'] ) ) );
				}
				cc_tools_csv_row( $stream, array_merge( $base, array( $field, cc_tools_display_value( $field, $change['before'] ), $after, '', is_array( $change['before'] ) ? implode( '|', $change['before'] ) : '', cc_tools_join_terms( $journal['created'][ $field ] ?? array() ) ) ) );
			}
			if ( ! $backup ) {
				if ( empty( $journal['changes'] ) && empty( $journal['warnings'] ) ) {
					cc_tools_csv_row( $stream, array_pad( $base, 10, '' ) );
				}
				foreach ( $journal['warnings'] ?? array() as $warning ) {
					cc_tools_csv_row( $stream, array_merge( $base, array( '', '', '', $warning, '', '' ) ) );
				}
			}
		}
		$batch_count = count( $rows );
		$offset     += $batch_count;
	} while ( 100 === $batch_count );
	fclose( $stream ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the streamed CSV.
}

function cc_tools_notice( $kind, $message ) {
	set_transient(
		'cc_editorial_notice_' . get_current_user_id(),
		array(
			'kind'    => $kind,
			'message' => $message,
		),
		MINUTE_IN_SECONDS * 2
	);
}

add_action( 'admin_post_cc_editorial_tools', 'cc_tools_handle_action' );

function cc_tools_handle_action() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You cannot manage comic editorial tools.', 'comic-calendar' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'cc_editorial_tools' );
	$operation = sanitize_key( cc_tools_request( 'operation' ) );
	$tab       = sanitize_key( cc_tools_request( 'tab' ) );
	$id        = absint( cc_tools_request( 'job' ) );
	$redirect  = array(
		'tab' => $tab,
		'job' => $id ?: '',
	);
	try {
		cc_tools_install();
		if ( 'export' === $operation ) {
			cc_tools_export_action();
		} elseif ( 'dict' === $operation ) {
			cc_tools_export_dictionary();
			exit;
		} elseif ( 'taxonomy_preview' === $operation ) {
			cc_tools_save_taxonomy_preview();
		} elseif ( 'taxonomy_apply' === $operation ) {
			cc_tools_with_lock( 'cc_tools_apply_taxonomy_preview' );
		} elseif ( 'retention' === $operation ) {
			update_option(
				'cc_editorial_retention',
				array(
					'days'  => max( 1, min( 365, absint( cc_tools_request( 'days' ) ) ) ),
					'count' => max( 1, min( 100, absint( cc_tools_request( 'count' ) ) ) ),
				),
				false
			);
			cc_tools_cleanup();
			cc_tools_notice( 'success', __( 'Retention settings saved.', 'comic-calendar' ) );
		} elseif ( 'upload' === $operation ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The uploader validates the genuine PHP upload and sanitizes its display name.
			$file            = $_FILES['editorial_csv'] ?? array();
			$redirect['job'] = cc_tools_stage(
				$file + array(
					'name'     => '',
					'error'    => UPLOAD_ERR_NO_FILE,
					'tmp_name' => '',
					'size'     => 0,
				)
			);
		} elseif ( 'report' === $operation ) {
			$job = cc_tools_job( $id );
			if ( ! in_array( $job['phase'], array( 'preview', 'complete', 'rolled_back' ), true ) ) {
				throw new RuntimeException( __( 'The report will be available after this stage completes.', 'comic-calendar' ) );
			}
			cc_tools_report( $job, (bool) cc_tools_request( 'backup' ) );
			exit;
		} else {
			$redirect = cc_tools_with_lock(
				static function () use ( $id, $operation, $redirect ) {
					return cc_tools_change_job( cc_tools_job( $id ), $operation, $redirect );
				}
			);
		}
	} catch ( Throwable $error ) {
		cc_tools_notice( 'error', $error instanceof RuntimeException ? $error->getMessage() : __( 'The request could not be completed. Reopen the tool to see the current state.', 'comic-calendar' ) );
	}
	wp_safe_redirect( cc_tools_url( $redirect ) );
	exit;
}

function cc_tools_change_job( $job, $operation, $redirect ) {
	$phase    = $job['phase'];
	$id       = (int) $job['id'];
	$settings = $job['settings'];
	if ( 'configure' === $operation && in_array( $phase, array( 'upload', 'preview' ), true ) ) {
		cc_tools_configure( $job );
		$redirect['auto'] = '1';
	} elseif ( 'batch' === $operation ) {
		cc_tools_batch( $job );
		$redirect['auto'] = '1' === cc_tools_request( 'auto' ) ? '1' : '0';
	} elseif ( 'row_choices' === $operation && 'preview' === $phase ) {
		global $wpdb;
		list( , $table ) = cc_tools_tables();
		$shown           = array_slice( cc_tools_id_list( cc_tools_request( 'shown', array() ) ), 0, 20 );
		$exclude         = cc_tools_id_list( cc_tools_request( 'exclude', array() ) );
		foreach ( $shown as $line ) {
			$wpdb->update(
				$table,
				array( 'excluded' => in_array( $line, $exclude, true ) ? 1 : 0 ),
				array(
					'job_id' => $id,
					'line'   => $line,
					'status' => 'planned',
				)
			);
		}
		$settings['reviewed']     = array_values( array_unique( array_merge( array_diff( $settings['reviewed'], $shown ), array_intersect( $shown, cc_tools_id_list( cc_tools_request( 'reviewed', array() ) ) ) ) ) );
		$redirect['records_page'] = absint( cc_tools_request( 'records_page' ) );
		$redirect['show']         = sanitize_key( cc_tools_request( 'show' ) );
		cc_tools_job_save( $id, $phase, $settings );
		cc_tools_notice( 'success', __( 'Record choices saved.', 'comic-calendar' ) );
	} elseif ( 'confirm' === $operation && 'preview' === $phase && '1' === cc_tools_request( 'confirm' ) ) {
		$approved             = cc_tools_request( 'approved_json' );
		$ids                  = $approved ? json_decode( $approved, true ) : cc_tools_request( 'approved', array() );
		$settings['approved'] = array_values( array_intersect( array_keys( $settings['proposals'] ), (array) $ids ) );
		$settings['remove']   = '1' === cc_tools_request( 'remove' );
		cc_tools_job_save( $id, 'running', $settings );
		$redirect['auto'] = '1';
	} elseif ( 'rollback' === $operation && 'complete' === $phase && '1' === cc_tools_request( 'confirm' ) ) {
		cc_tools_job_save( $id, 'rollback', $settings );
		$redirect['auto'] = '1';
	} else {
		throw new RuntimeException( __( 'This action is unavailable at the current stage or needs confirmation.', 'comic-calendar' ) );
	}
	return $redirect;
}
