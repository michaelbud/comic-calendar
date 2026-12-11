<?php
/**
 * Plugin Name: Comic Calendar
 * Description: An editorial cartoon library with searchable galleries, publishing tools, and monthly and annual calendars.
 * Version: 3.0.1
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Michael Bud
 * Text Domain: comic-calendar
 * License: GPL3
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Constants
define( 'CC_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'CC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CC_PLUGIN_FILE', __FILE__ );

// Include Core Files
require_once CC_PLUGIN_PATH . 'includes/cc-helpers.php';
require_once CC_PLUGIN_PATH . 'includes/cc-cache.php';
require_once CC_PLUGIN_PATH . 'includes/cc-cpt.php';
require_once CC_PLUGIN_PATH . 'includes/cc-rewrites.php';
require_once CC_PLUGIN_PATH . 'includes/cc-appearance.php';
require_once CC_PLUGIN_PATH . 'includes/cc-assets.php';
require_once CC_PLUGIN_PATH . 'includes/cc-library.php';
require_once CC_PLUGIN_PATH . 'includes/cc-calendar.php';
require_once CC_PLUGIN_PATH . 'includes/cc-gallery.php';
require_once CC_PLUGIN_PATH . 'includes/cc-collections.php';
require_once CC_PLUGIN_PATH . 'includes/cc-discovery.php';
require_once CC_PLUGIN_PATH . 'includes/cc-sharing.php';
require_once CC_PLUGIN_PATH . 'includes/cc-appreciation.php';
require_once CC_PLUGIN_PATH . 'includes/cc-editorial.php';
require_once CC_PLUGIN_PATH . 'includes/cc-tools-storage.php';
require_once CC_PLUGIN_PATH . 'includes/cc-shortcodes.php';
require_once CC_PLUGIN_PATH . 'includes/cc-seo.php';
require_once CC_PLUGIN_PATH . 'includes/cc-widget-random.php';

// Include Admin Settings (Only if in admin)
if ( is_admin() ) {
	require_once CC_PLUGIN_PATH . 'admin/cc-settings.php';
	require_once CC_PLUGIN_PATH . 'admin/cc-appearance.php';
	require_once CC_PLUGIN_PATH . 'admin/cc-library.php';
	require_once CC_PLUGIN_PATH . 'admin/cc-featured.php';
	require_once CC_PLUGIN_PATH . 'admin/cc-collections.php';
	require_once CC_PLUGIN_PATH . 'admin/cc-appreciation.php';
	require_once CC_PLUGIN_PATH . 'admin/cc-editorial.php';
	require_once CC_PLUGIN_PATH . 'admin/cc-tools.php';
}

// Activation: Register CPT/Rewrites and Flush
register_activation_hook(
	CC_PLUGIN_FILE,
	function () {
		cc_register_cpt();
		cc_register_rewrites();
		flush_rewrite_rules();
	}
);

// Clear the scheduled cleanup when the plugin is inactive.
register_deactivation_hook(
	CC_PLUGIN_FILE,
	function () {
		wp_clear_scheduled_hook( 'cc_appreciation_cleanup' );
		wp_clear_scheduled_hook( 'cc_editorial_cleanup' );
		delete_option( 'rewrite_rules' );
	}
);
