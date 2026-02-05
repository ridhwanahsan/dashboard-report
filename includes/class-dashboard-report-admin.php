<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @package    Dashboard_Report
 * @subpackage Dashboard_Report/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Dashboard_Report_Admin {

	private $plugin_name;
	private $version;

	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

    public function init() {
        add_action( 'wp_dashboard_setup', array( $this, 'add_dashboard_widget' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_styles' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    public function add_dashboard_widget() {
        // Role Manager Check
        $allowed_roles = get_option( 'dashboard_report_allowed_roles', array( 'administrator', 'shop_manager' ) );
        if ( empty( $allowed_roles ) ) {
            $allowed_roles = array( 'administrator' );
        }

        $user = wp_get_current_user();
        $can_view = false;
        foreach ( (array) $user->roles as $role ) {
            if ( in_array( $role, $allowed_roles ) ) {
                $can_view = true;
                break;
            }
        }

        if ( ! $can_view ) {
            return;
        }

        // Use add_meta_box directly to access 'high' priority context
        add_meta_box(
            'dashboard_report_widget',
            __( 'Dashboard Report', 'dashboard-report' ),
            array( $this, 'render_dashboard_widget' ),
            'dashboard',
            'normal',
            'high'
        );

        // Double enforcement: Force widget to the top of the array just in case 'high' priority isn't enough depending on other plugins
        global $wp_meta_boxes;
        
        // Check normal/high context
        $high_dashboard = isset( $wp_meta_boxes['dashboard']['normal']['high'] ) ? $wp_meta_boxes['dashboard']['normal']['high'] : array();
        
        if ( isset( $high_dashboard['dashboard_report_widget'] ) ) {
            $my_widget = $high_dashboard['dashboard_report_widget'];
            unset( $high_dashboard['dashboard_report_widget'] );
            $wp_meta_boxes['dashboard']['normal']['high'] = array_merge( 
                array( 'dashboard_report_widget' => $my_widget ), 
                $high_dashboard 
            );
        }
    }

    public function add_settings_page() {
        add_dashboard_page(
            __( 'Dashboard Report Settings', 'dashboard-report' ),
            __( 'Report Settings', 'dashboard-report' ),
            'manage_options',
            'dashboard-report-settings',
            array( $this, 'render_settings_page' )
        );
    }

    public function register_settings() {
        register_setting( 'dashboard_report_options', 'dashboard_report_show_wc', array( 'sanitize_callback' => 'sanitize_text_field' ) );
        register_setting( 'dashboard_report_options', 'dashboard_report_show_blog', array( 'sanitize_callback' => 'sanitize_text_field' ) );
        register_setting( 'dashboard_report_options', 'dashboard_report_color_scheme', array( 'sanitize_callback' => 'sanitize_text_field' ) );
        
        // Sanitize array for roles
        register_setting( 'dashboard_report_options', 'dashboard_report_allowed_roles', array( 
            'sanitize_callback' => array( $this, 'sanitize_roles' ),
            'default' => array( 'administrator', 'shop_manager' )
        ) );
        
        register_setting( 'dashboard_report_options', 'dashboard_report_custom_color_1', array( 'sanitize_callback' => 'sanitize_hex_color' ) );
        register_setting( 'dashboard_report_options', 'dashboard_report_custom_color_2', array( 'sanitize_callback' => 'sanitize_hex_color' ) );
    }

    public function sanitize_roles( $input ) {
        if ( ! is_array( $input ) ) {
            return array();
        }
        return array_map( 'sanitize_text_field', $input );
    }

    public function enqueue_styles( $hook ) {
        if ( 'index.php' !== $hook && 'dashboard_page_dashboard-report-settings' !== $hook ) {
            return;
        }
        wp_enqueue_style( $this->plugin_name, plugin_dir_url( dirname( __FILE__ ) ) . 'assets/css/admin.css', array(), $this->version, 'all' );
    }

    public function enqueue_scripts( $hook ) {
        if ( 'index.php' !== $hook && 'dashboard_page_dashboard-report-settings' !== $hook ) {
            return;
        }
        
        // Enqueue Chart.js (Local)
        wp_enqueue_script( 'chart-js', plugin_dir_url( dirname( __FILE__ ) ) . 'assets/js/chart.min.js', array(), '3.9.1', true );
        
        wp_enqueue_script( $this->plugin_name, plugin_dir_url( dirname( __FILE__ ) ) . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker', 'chart-js' ), $this->version, false );
        
        // Localize script with stats data if on dashboard
        if ( 'index.php' === $hook ) {
             $chart_data = Dashboard_Report_Stats::get_sales_chart_data();
             wp_localize_script( $this->plugin_name, 'dr_chart_data', $chart_data );
        }
    }

    public function render_dashboard_widget() {
        $blog_stats = Dashboard_Report_Stats::get_blog_stats();
        $wc_stats = Dashboard_Report_Stats::get_woocommerce_stats();
        $wc_active = Dashboard_Report_Stats::is_woocommerce_active();
        
        // Get options for visibility
        $show_wc = get_option( 'dashboard_report_show_wc', 'yes' );
        $show_blog = get_option( 'dashboard_report_show_blog', 'yes' );

        // Gradient class or style
        // For now, we use a default class, later we will add dynamic styles
        $current_scheme = get_option( 'dashboard_report_color_scheme', 'scheme-1' );

        echo '<div class="dr-dashboard-wrapper ' . esc_attr( $current_scheme ) . '">';
        
        if ( $wc_active && 'yes' === $show_wc ) {
            ?>
            <div class="dr-section-title">
                <h3><?php esc_html_e( 'WooCommerce Statistics', 'dashboard-report' ); ?></h3>
            </div>
            <div class="dr-stats-grid">
                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=shop_order' ) ); ?>" class="dr-card dr-card-total">
                    <div class="dr-card-icon"><span class="dashicons dashicons-cart"></span></div>
                    <div class="dr-card-content">
                        <span class="dr-card-value"><?php echo esc_html( $wc_stats['total_orders'] ); ?></span>
                        <span class="dr-card-label"><?php esc_html_e( 'Total Orders', 'dashboard-report' ); ?></span>
                    </div>
                </a>
                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=shop_order&post_status=wc-pending' ) ); ?>" class="dr-card dr-card-pending">
                    <div class="dr-card-icon"><span class="dashicons dashicons-clock"></span></div>
                    <div class="dr-card-content">
                        <span class="dr-card-value"><?php echo esc_html( $wc_stats['pending'] ); ?></span>
                        <span class="dr-card-label"><?php esc_html_e( 'Pending', 'dashboard-report' ); ?></span>
                    </div>
                </a>
                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=shop_order&post_status=wc-processing' ) ); ?>" class="dr-card dr-card-processing">
                    <div class="dr-card-icon"><span class="dashicons dashicons-update"></span></div>
                    <div class="dr-card-content">
                        <span class="dr-card-value"><?php echo esc_html( $wc_stats['processing'] ); ?></span>
                        <span class="dr-card-label"><?php esc_html_e( 'Processing', 'dashboard-report' ); ?></span>
                    </div>
                </a>
                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=shop_order&post_status=wc-completed' ) ); ?>" class="dr-card dr-card-completed">
                    <div class="dr-card-icon"><span class="dashicons dashicons-yes"></span></div>
                    <div class="dr-card-content">
                        <span class="dr-card-value"><?php echo esc_html( $wc_stats['completed'] ); ?></span>
                        <span class="dr-card-label"><?php esc_html_e( 'Completed', 'dashboard-report' ); ?></span>
                    </div>
                </a>
                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=product' ) ); ?>" class="dr-card dr-card-products">
                    <div class="dr-card-icon"><span class="dashicons dashicons-products"></span></div>
                    <div class="dr-card-content">
                        <span class="dr-card-value"><?php echo esc_html( $wc_stats['products'] ); ?></span>
                        <span class="dr-card-label"><?php esc_html_e( 'Products', 'dashboard-report' ); ?></span>
                    </div>
                </a>
                 <a href="<?php echo esc_url( admin_url( 'users.php?role=customer' ) ); ?>" class="dr-card dr-card-customers">
                    <div class="dr-card-icon"><span class="dashicons dashicons-admin-users"></span></div>
                    <div class="dr-card-content">
                        <span class="dr-card-value"><?php echo esc_html( $wc_stats['customers'] ); ?></span>
                        <span class="dr-card-label"><?php esc_html_e( 'Customers', 'dashboard-report' ); ?></span>
                    </div>
                </a>
                </a>
            </div>
            
            <div class="dr-chart-container">
                <canvas id="drSalesChart"></canvas>
            </div>
            
            <div class="dr-bottom-sections">
                <div class="dr-section dr-top-products">
                    <h3><?php esc_html_e( 'Top Selling Products', 'dashboard-report' ); ?></h3>
                    <?php
                    $top_products = Dashboard_Report_Stats::get_top_products(5);
                    if ( ! empty( $top_products ) ) {
                        echo '<ul class="dr-list">';
                        foreach ( $top_products as $product ) {
                            echo '<li>';
                            echo '<div class="dr-list-img"><img src="' . esc_url( $product['image'] ) . '" alt="" /></div>';
                            echo '<div class="dr-list-content">';
                            echo '<a href="' . esc_url( $product['link'] ) . '" class="dr-list-title">' . esc_html( $product['name'] ) . '</a>';
                            /* translators: %d: number of sales */
                            echo '<span class="dr-list-meta">' . wp_kses_post( $product['price'] ) . ' • ' . esc_html( sprintf( __( '%d Sold', 'dashboard-report' ), $product['sales'] ) ) . '</span>';
                            echo '</div>';
                            echo '</li>';
                        }
                        echo '</ul>';
                    } else {
                        echo '<p>' . esc_html__( 'No products found.', 'dashboard-report' ) . '</p>';
                    }
                    ?>
                </div>
                
                <div class="dr-section dr-activity-feed">
                    <h3><?php esc_html_e( 'Recent Activity', 'dashboard-report' ); ?></h3>
                     <?php
                    $activities = Dashboard_Report_Stats::get_recent_activity(5);
                    if ( ! empty( $activities ) ) {
                        echo '<ul class="dr-list">';
                        foreach ( $activities as $activity ) {
                            $icon = $activity['type'] === 'order' ? 'dashicons-cart' : 'dashicons-format-chat';
                            $class = $activity['type'] === 'order' ? 'is-order' : 'is-comment';
                            
                            echo '<li class="' . esc_attr( $class ) . '">';
                            echo '<div class="dr-list-icon"><span class="dashicons ' . esc_attr( $icon ) . '"></span></div>';
                            echo '<div class="dr-list-content">';
                            echo '<a href="' . esc_url( $activity['link'] ) . '" class="dr-list-title">' . esc_html( $activity['text'] ) . '</a>';
                            echo '<span class="dr-list-meta">' . esc_html( $activity['date'] ) . ( $activity['total'] ? ' • ' . wp_kses_post( $activity['total'] ) : '' ) . '</span>';
                            echo '</div>';
                            echo '</li>';
                        }
                        echo '</ul>';
                    } else {
                        echo '<p>' . esc_html__( 'No recent activity.', 'dashboard-report' ) . '</p>';
                    }
                    ?>
                </div>
            </div>
            <?php
        }

        if ( 'yes' === $show_blog ) {
            ?>
            <div class="dr-section-title">
                <h3><?php esc_html_e( 'Blog Statistics', 'dashboard-report' ); ?></h3>
            </div>
            <div class="dr-stats-grid">
                <a href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" class="dr-card dr-card-posts">
                    <div class="dr-card-icon"><span class="dashicons dashicons-admin-post"></span></div>
                    <div class="dr-card-content">
                        <span class="dr-card-value"><?php echo esc_html( $blog_stats['posts'] ); ?></span>
                        <span class="dr-card-label"><?php esc_html_e( 'Posts', 'dashboard-report' ); ?></span>
                    </div>
                </a>
                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=page' ) ); ?>" class="dr-card dr-card-pages">
                    <div class="dr-card-icon"><span class="dashicons dashicons-admin-page"></span></div>
                    <div class="dr-card-content">
                        <span class="dr-card-value"><?php echo esc_html( $blog_stats['pages'] ); ?></span>
                        <span class="dr-card-label"><?php esc_html_e( 'Pages', 'dashboard-report' ); ?></span>
                    </div>
                </a>
                <a href="<?php echo esc_url( admin_url( 'edit-comments.php' ) ); ?>" class="dr-card dr-card-comments">
                    <div class="dr-card-icon"><span class="dashicons dashicons-admin-comments"></span></div>
                    <div class="dr-card-content">
                        <span class="dr-card-value"><?php echo esc_html( $blog_stats['comments'] ); ?></span>
                        <span class="dr-card-label"><?php esc_html_e( 'Comments', 'dashboard-report' ); ?></span>
                    </div>
                </a>
                 <a href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>" class="dr-card dr-card-users">
                    <div class="dr-card-icon"><span class="dashicons dashicons-groups"></span></div>
                    <div class="dr-card-content">
                        <span class="dr-card-value"><?php echo esc_html( $blog_stats['users'] ); ?></span>
                        <span class="dr-card-label"><?php esc_html_e( 'Total Users', 'dashboard-report' ); ?></span>
                    </div>
                </a>
            </div>
            <?php
        }
        
        echo '</div>';
    }

    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Dashboard Report Settings', 'dashboard-report' ); ?></h1>
            <form method="post" action="options.php">
                <?php settings_fields( 'dashboard_report_options' ); ?>
                <?php do_settings_sections( 'dashboard_report_options' ); ?>
                
                <table class="form-table">
                    <tr valign="top">
                        <th scope="row"><?php esc_html_e( 'Show WooCommerce Stats', 'dashboard-report' ); ?></th>
                        <td>
                            <input type="checkbox" name="dashboard_report_show_wc" value="yes" <?php checked( get_option( 'dashboard_report_show_wc', 'yes' ), 'yes' ); ?> />
                        </td>
                    </tr>
                     <tr valign="top">
                        <th scope="row"><?php esc_html_e( 'Show Blog Stats', 'dashboard-report' ); ?></th>
                        <td>
                            <input type="checkbox" name="dashboard_report_show_blog" value="yes" <?php checked( get_option( 'dashboard_report_show_blog', 'yes' ), 'yes' ); ?> />
                        </td>
                    </tr>
                    <tr valign="top">
                        <th scope="row"><?php esc_html_e( 'Color Scheme', 'dashboard-report' ); ?></th>
                        <td>
                            <select name="dashboard_report_color_scheme">
                                <option value="scheme-1" <?php selected( get_option( 'dashboard_report_color_scheme' ), 'scheme-1' ); ?>><?php esc_html_e( 'Sunset (Purple/Orange)', 'dashboard-report' ); ?></option>
                                <option value="scheme-2" <?php selected( get_option( 'dashboard_report_color_scheme' ), 'scheme-2' ); ?>><?php esc_html_e( 'Ocean (Blue/Teal)', 'dashboard-report' ); ?></option>
                                <option value="scheme-3" <?php selected( get_option( 'dashboard_report_color_scheme' ), 'scheme-3' ); ?>><?php esc_html_e( 'Forest (Green/Lime)', 'dashboard-report' ); ?></option>
                                <option value="scheme-4" <?php selected( get_option( 'dashboard_report_color_scheme' ), 'scheme-4' ); ?>><?php esc_html_e( 'Night (Dark Blue/Purple)', 'dashboard-report' ); ?></option>
                                <option value="scheme-5" <?php selected( get_option( 'dashboard_report_color_scheme' ), 'scheme-5' ); ?>><?php esc_html_e( 'Cherry (Red/Pink)', 'dashboard-report' ); ?></option>
                                <option value="scheme-6" <?php selected( get_option( 'dashboard_report_color_scheme' ), 'scheme-6' ); ?>><?php esc_html_e( 'Custom', 'dashboard-report' ); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e( 'Select a predefined color scheme or choose Custom to pick your own.', 'dashboard-report' ); ?></p>
                        </td>
                    </tr>
                    
                    <tr valign="top" class="dr-custom-color-row">
                        <th scope="row"><?php esc_html_e( 'Custom Gradient Start', 'dashboard-report' ); ?></th>
                        <td>
                            <input type="text" name="dashboard_report_custom_color_1" value="<?php echo esc_attr( get_option( 'dashboard_report_custom_color_1', '#667eea' ) ); ?>" class="dr-color-picker" />
                        </td>
                    </tr>
                    <tr valign="top" class="dr-custom-color-row">
                        <th scope="row"><?php esc_html_e( 'Custom Gradient End', 'dashboard-report' ); ?></th>
                        <td>
                            <input type="text" name="dashboard_report_custom_color_2" value="<?php echo esc_attr( get_option( 'dashboard_report_custom_color_2', '#764ba2' ) ); ?>" class="dr-color-picker" />
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row"><?php esc_html_e( 'Allowed Roles', 'dashboard-report' ); ?></th>
                        <td>
                            <?php
                            $roles = wp_roles()->get_names();
                            $allowed_roles = get_option( 'dashboard_report_allowed_roles', array( 'administrator', 'shop_manager' ) );
                            if ( ! is_array( $allowed_roles ) ) $allowed_roles = array();
                            
                            foreach ( $roles as $role_key => $role_name ) {
                                ?>
                                <label style="display:inline-block; margin-right: 15px;">
                                    <input type="checkbox" name="dashboard_report_allowed_roles[]" value="<?php echo esc_attr( $role_key ); ?>" <?php checked( in_array( $role_key, $allowed_roles ) ); ?> />
                                    <?php echo esc_html( $role_name ); ?>
                                </label>
                                <?php
                            }
                            ?>
                            <p class="description"><?php esc_html_e( 'Select user roles that can view the dashboard report.', 'dashboard-report' ); ?></p>
                        </td>
                    </tr>

                </table>
                
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

}
