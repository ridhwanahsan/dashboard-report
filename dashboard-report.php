<?php
/**
 * Plugin Name: Dashboard Report
 * Plugin URI:  https://wordpress.org/plugins/dashboard-report/
 * Description: Transform your WordPress dashboard with modern, colorful gradient cards showing WooCommerce and Blog statistics.
 * Version:     1.0.0
 * Author:      Dev Ridhwan
 * Author URI:  https://profiles.wordpress.org/devridhwan
 * Text Domain: dashboard-report
 * Domain Path: /languages
 * License:     GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.5
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define Constants.
define( 'DASHBOARD_REPORT_VERSION', '1.0.0' );
define( 'DASHBOARD_REPORT_FILE', __FILE__ );
define( 'DASHBOARD_REPORT_PATH', plugin_dir_path( __FILE__ ) );
define( 'DASHBOARD_REPORT_URL', plugin_dir_url( __FILE__ ) );

/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-dashboard-report-activator.php
 */
function dashboard_report_activate() {
	require_once DASHBOARD_REPORT_PATH . 'includes/class-dashboard-report-activator.php';
	Dashboard_Report_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 * This action is documented in includes/class-dashboard-report-deactivator.php
 */
function dashboard_report_deactivate() {
	require_once DASHBOARD_REPORT_PATH . 'includes/class-dashboard-report-deactivator.php';
	Dashboard_Report_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'dashboard_report_activate' );
register_deactivation_hook( __FILE__, 'dashboard_report_deactivate' );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require_once DASHBOARD_REPORT_PATH . 'includes/class-dashboard-report.php';

/**
 * Declare High-Performance Order Storage (HPOS) compatibility.
 *
 * @since 1.0.0
 */
add_action( 'before_woocommerce_init', function() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function dashboard_report_run() {

	$plugin = new Dashboard_Report();
	$plugin->run();

}
dashboard_report_run();
