<?php
/**
 * Remove legacy cache entries. Preserve editorial data and saved settings.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_transient( 'coh_all_comic_ids' );
delete_transient( 'cc_all_ids' );
delete_transient( 'cc_flush_rewrites' );
wp_clear_scheduled_hook( 'cc_appreciation_cleanup' );
wp_clear_scheduled_hook( 'cc_editorial_cleanup' );
