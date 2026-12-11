<?php
/**
 * Private, site-scoped storage for resumable editorial import journals.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exceptions are stored as plain text and escaped by the admin renderer or CSV writer.


// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Plugin tables use the WordPress site prefix and bind all input values.
function cc_tools_tables() {
	global $wpdb;
	return array( $wpdb->prefix . 'cc_editorial_jobs', $wpdb->prefix . 'cc_editorial_rows' );
}

function cc_tools_install() {
	if ( '1' === get_option( 'cc_editorial_schema' ) ) {
		cc_tools_schedule_cleanup();
		return;
	}
	global $wpdb;
	list( $jobs, $rows ) = cc_tools_tables();
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();
	dbDelta(
		"CREATE TABLE $jobs (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			owner bigint(20) unsigned NOT NULL,
			filename varchar(255) NOT NULL,
			phase varchar(22) NOT NULL,
			settings longtext NOT NULL,
			created bigint(20) unsigned NOT NULL,
			touched bigint(20) unsigned NOT NULL,
			PRIMARY KEY  (id),
			KEY touched (touched)
		) $charset;"
	);
	dbDelta(
		"CREATE TABLE $rows (
			job_id bigint(20) unsigned NOT NULL,
			line int(10) unsigned NOT NULL,
			comic_id bigint(20) unsigned NOT NULL DEFAULT 0,
			status varchar(24) NOT NULL DEFAULT 'raw',
			source longtext NOT NULL,
			journal longtext NOT NULL,
			excluded tinyint(1) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (job_id,line),
			KEY job_status (job_id,status,line),
			KEY job_comic (job_id,comic_id)
		) $charset;"
	);
	foreach ( array( $jobs, $rows ) as $table ) {
		if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
			throw new RuntimeException( __( 'WordPress could not create the private editorial import tables.', 'comic-calendar' ) );
		}
	}
	update_option( 'cc_editorial_schema', '1', false );
	cc_tools_schedule_cleanup();
}

function cc_tools_schedule_cleanup() {
	if ( ! wp_next_scheduled( 'cc_editorial_cleanup' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'cc_editorial_cleanup' );
	}
}

function cc_tools_forget_job( $id ) {
	global $wpdb;
	list( $jobs, $rows ) = cc_tools_tables();
	$wpdb->delete( $rows, array( 'job_id' => $id ), array( '%d' ) );
	$wpdb->delete( $jobs, array( 'id' => $id ), array( '%d' ) );
}

function cc_tools_with_lock( $callback ) {
	global $wpdb;
	$lock = 'cc_editorial_' . md5( DB_NAME . ':' . $wpdb->prefix );
	if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $lock ) ) ) {
		throw new RuntimeException( __( 'Another editorial batch is running. Reopen the job and retry in a moment.', 'comic-calendar' ) );
	}
	try {
		return $callback();
	} finally {
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
	}
}

function cc_tools_retention() {
	return wp_parse_args(
		get_option( 'cc_editorial_retention', array() ),
		array(
			'days'  => 30,
			'count' => 20,
		)
	);
}

function cc_tools_cleanup() {
	if ( '1' !== get_option( 'cc_editorial_schema' ) ) {
		return;
	}
	try {
		cc_tools_with_lock(
			static function () {
				global $wpdb;
				list( $jobs ) = cc_tools_tables();
				$retention    = cc_tools_retention();
				$expired      = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT id FROM $jobs
						WHERE (phase IN ('staging','upload','indexing','previewing','preview') AND touched < %d)
						    OR touched < %d
						ORDER BY id LIMIT 200",
						time() - DAY_IN_SECONDS,
						time() - DAY_IN_SECONDS * $retention['days']
					)
				);
				$excess       = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT id FROM $jobs WHERE phase IN ('complete','rolled_back') ORDER BY touched DESC, id DESC LIMIT 200 OFFSET %d",
						$retention['count']
					)
				);
				foreach ( array_unique( array_merge( $expired, $excess ) ) as $id ) {
					cc_tools_forget_job( $id );
				}
			}
		);
	} catch ( RuntimeException $e ) {
		// A running job owns the lock. The next scheduled run can clean up.
		return;
	}
}
add_action( 'cc_editorial_cleanup', 'cc_tools_cleanup' );

function cc_tools_job( $id ) {
	global $wpdb;
	list( $jobs ) = cc_tools_tables();
	$job          = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $jobs WHERE id = %d", $id ), ARRAY_A );
	if ( ! $job || ( get_current_user_id() !== (int) $job['owner'] && ! in_array( $job['phase'], array( 'complete', 'rolled_back' ), true ) ) ) {
		throw new RuntimeException( __( 'This import job is unavailable or has expired.', 'comic-calendar' ) );
	}
	$job['settings'] = json_decode( $job['settings'], true );
	return $job;
}

function cc_tools_job_save( $id, $phase, $settings ) {
	global $wpdb;
	list( $jobs ) = cc_tools_tables();
	$result       = $wpdb->update(
		$jobs,
		array(
			'phase'    => $phase,
			'settings' => wp_json_encode( $settings ),
			'touched'  => time(),
		),
		array( 'id' => $id )
	);
	if ( false === $result ) {
		throw new RuntimeException( __( 'The import job could not be saved.', 'comic-calendar' ) );
	}
}

function cc_tools_row_save( $job, $line, $data ) {
	global $wpdb;
	list( , $rows ) = cc_tools_tables();
	if ( isset( $data['journal'] ) ) {
		$data['journal'] = wp_json_encode( $data['journal'] );
	}
	if ( false === $wpdb->update(
		$rows,
		$data,
		array(
			'job_id' => $job,
			'line'   => $line,
		)
	) ) {
		throw new RuntimeException( __( 'An import record could not be saved.', 'comic-calendar' ) );
	}
}

function cc_tools_job_rows( $job, $statuses, $limit, $offset = 0, $excluded = false ) {
	global $wpdb;
	list( , $rows ) = cc_tools_tables();
	$filter         = '';
	$values         = array( $job );
	if ( $statuses ) {
		$slots  = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
		$filter = " AND status IN ($slots)";
		$values = array_merge( $values, $statuses );
	}
	if ( $excluded ) {
		$filter .= ' AND excluded = 0';
	}
	$values[] = $limit;
	$values[] = $offset;
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- The filter contains only fixed SQL and generated placeholders.
	return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $rows WHERE job_id = %d $filter ORDER BY line LIMIT %d OFFSET %d", $values ), ARRAY_A );
}

function cc_tools_job_counts( $job ) {
	global $wpdb;
	list( , $rows ) = cc_tools_tables();
	return $wpdb->get_results( $wpdb->prepare( "SELECT status, COUNT(*) AS total, SUM(excluded) AS excluded FROM $rows WHERE job_id = %d GROUP BY status", $job ), OBJECT_K );
}
