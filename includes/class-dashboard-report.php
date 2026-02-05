<?php
/**
 * The file that defines the core plugin class
 *
 * @package    Dashboard_Report
 * @subpackage Dashboard_Report/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Dashboard_Report {

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      Dashboard_Report_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		$this->load_dependencies();
		$this->set_locale();
		$this->define_admin_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function load_dependencies() {
		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
		require_once DASHBOARD_REPORT_PATH . 'includes/class-dashboard-report-admin.php';
        require_once DASHBOARD_REPORT_PATH . 'includes/class-dashboard-report-stats.php';
	}

	/**
	 * Define the locale for this plugin for internationalization.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function set_locale() {
		// load_plugin_textdomain is handled automatically by WordPress when the 'Text Domain' header is present.
	}

	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_admin_hooks() {
		$plugin_admin = new Dashboard_Report_Admin( 'dashboard-report', '1.0.0' );

        // Admin hooks will be registered inside the Admin class
        $plugin_admin->init();
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 *
	 * @since    1.0.0
	 */
	public function run() {
		// Nothing to run here explicitly if we hook everything in constructor/init
	}
}
