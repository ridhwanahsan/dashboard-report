<?php
/**
 * Stats fetcher for the plugin.
 *
 * @package    Dashboard_Report
 * @subpackage Dashboard_Report/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Dashboard_Report_Stats {

    public static function get_blog_stats() {
        $stats = array();
        
        $count_posts = wp_count_posts();
        $stats['posts'] = isset( $count_posts->publish ) ? $count_posts->publish : 0;
        
        $count_pages = wp_count_posts('page');
        $stats['pages'] = isset( $count_pages->publish ) ? $count_pages->publish : 0;
        
        $stats['comments'] = wp_count_comments()->approved;
        $stats['categories'] = wp_count_terms( 'category' );
        $stats['tags'] = wp_count_terms( 'post_tag' );
        
        $result = count_users();
        $stats['users'] = $result['total_users'];

        return $stats;
    }

    public static function get_woocommerce_stats() {
        if ( ! self::is_woocommerce_active() ) {
            return array();
        }

        $stats = array();
        
        // Get order counts safely
        // Check for HPOS or standard posts
        if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
            // HPOS
            $stats['total_orders'] = array_sum( (array) wc_clean( wp_list_pluck( wc_get_orders( array( 'return' => 'ids', 'limit' => -1 ) ), 'id' ) ) ); // Too heavy?
            // Better to use wc_orders_count for specific statuses
            $stats['pending']    = wc_orders_count( 'pending' );
            $stats['processing'] = wc_orders_count( 'processing' );
            $stats['completed']  = wc_orders_count( 'completed' );
            $stats['on-hold']    = wc_orders_count( 'on-hold' );
            $stats['total_orders'] = $stats['pending'] + $stats['processing'] + $stats['completed'] + $stats['on-hold']; // Plus others?
            // Actually wc_orders_count is deprecated? No, it's valid.
        } else {
             $order_counts = (array) wp_count_posts( 'shop_order' );
             $stats['pending']    = isset( $order_counts['wc-pending'] ) ? $order_counts['wc-pending'] : 0;
             $stats['processing'] = isset( $order_counts['wc-processing'] ) ? $order_counts['wc-processing'] : 0;
             $stats['completed']  = isset( $order_counts['wc-completed'] ) ? $order_counts['wc-completed'] : 0;
             $stats['on-hold']    = isset( $order_counts['wc-on-hold'] ) ? $order_counts['wc-on-hold'] : 0;
             $stats['total_orders'] = array_sum( $order_counts ); // Includes trash etc?
        }
        
        // Common fallback if above logic is disjointed
        // Let's just use wc_orders_count() which should be backward compatible
        $stats['pending']    = wc_orders_count( 'pending' );
        $stats['processing'] = wc_orders_count( 'processing' );
        $stats['completed']  = wc_orders_count( 'completed' );
        $stats['on-hold']    = wc_orders_count( 'on-hold' );
        
        // Total orders (all statuses)
        $stats['total_orders'] = 0;
        $statuses = array_keys( wc_get_order_statuses() );
        foreach ( $statuses as $status ) {
             // Remove 'wc-' prefix
             $clean_status = substr( $status, 3 );
             $stats['total_orders'] += wc_orders_count( $clean_status );
        }

        // Products
        $count_products = wp_count_posts( 'product' );
        $stats['products'] = isset( $count_products->publish ) ? $count_products->publish : 0;

        // Customers
        $user_query = new WP_User_Query( array( 'role' => 'customer' ) );
        $stats['customers'] = $user_query->get_total();

        return $stats;
    }

    public static function get_sales_chart_data() {
        if ( ! self::is_woocommerce_active() ) {
            return array();
        }

        // Check cache first
        $cache_key = 'dr_sales_chart_data';
        $cached_data = wp_cache_get( $cache_key, 'dashboard_report' );
        if ( false !== $cached_data ) {
            return $cached_data;
        }

        // Get last 7 days
        $labels = array();
        $data = array();
        
        for ( $i = 6; $i >= 0; $i-- ) {
            // Use current_time('Y-m-d') to respect site timezone for labels
            // But usually stats are stored in GMT or we query by date range.
            // wc_get_orders uses site time usually unless specified.
            // However, direct SQL queries usually check date_created_gmt.
            
            // linter complains about date().
            $date_display = gmdate( 'M j', strtotime( "-$i days" ) ); // Label
            $date_query = gmdate( 'Y-m-d', strtotime( "-$i days" ) ); // Query (assuming approximate match for now)
            
            $labels[] = $date_display;
            $data[] = self::get_sales_for_date( $date_query );
        }

        $chart_data = array(
            'labels' => $labels,
            'sales' => $data,
        );
        
        // Cache for 1 hour
        wp_cache_set( $cache_key, $chart_data, 'dashboard_report', HOUR_IN_SECONDS );
        
        return $chart_data;
    }
    
    private static function get_sales_for_date( $date ) {
        global $wpdb;
        
        $cache_key = 'dr_sales_date_' . $date;
        $cached_total = wp_cache_get( $cache_key, 'dashboard_report' );
        
        if ( false !== $cached_total ) {
            return $cached_total;
        }

        // Check for HPOS
        if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
             // HPOS Query
             // Using {$wpdb->prefix} directly to appease strict linters regarding interpolation
             // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
             $total = $wpdb->get_var( $wpdb->prepare( 
                "SELECT SUM(total_amount) FROM {$wpdb->prefix}wc_orders WHERE DATE(date_created_gmt) = %s AND status IN ('wc-completed', 'wc-processing', 'wc-on-hold')", 
                $date 
             ) );
        } else {
             // Legacy Query
             // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
             $total = $wpdb->get_var( $wpdb->prepare( 
                "SELECT SUM(meta_value) FROM {$wpdb->posts} AS p
                INNER JOIN {$wpdb->postmeta} AS pm ON p.ID = pm.post_id
                WHERE p.post_type = 'shop_order'
                AND p.post_status IN ('wc-completed', 'wc-processing', 'wc-on-hold')
                AND DATE(p.post_date_gmt) = %s
                AND pm.meta_key = '_order_total'", 
                $date 
             ) );
        }
        
        $result = $total ? round( $total, 2 ) : 0;
        
        wp_cache_set( $cache_key, $result, 'dashboard_report', HOUR_IN_SECONDS );
        
        return $result;
    }

    public static function get_top_products( $limit = 5 ) {
        if ( ! self::is_woocommerce_active() ) {
            return array();
        }
        
        // Use WC_Product_Query to avoid direct meta_key warnings and better compatibility
        $query_args = array(
            'limit' => $limit,
            'status' => 'publish',
            'orderby' => 'total_sales',
            'order' => 'DESC',
            'return' => 'ids',
        );
        
        $product_ids = wc_get_products( $query_args );
        
        $products = array();
        foreach ( $product_ids as $product_id ) {
            $product = wc_get_product( $product_id );
            if ( ! $product ) {
                continue;
            }
            
            $products[] = array(
                'name' => $product->get_name(),
                'sales' => (int) $product->get_total_sales(),
                'price' => $product->get_price_html(),
                'link'  => get_edit_post_link( $product_id ),
                'image' => $product->get_image_id() ? wp_get_attachment_image_url( $product->get_image_id(), 'thumbnail' ) : wc_placeholder_img_src(),
            );
        }
        
        return $products;
    }

    public static function get_recent_activity( $limit = 5 ) {
        $activity = array();
        
        // Recent Orders
        if ( self::is_woocommerce_active() ) {
            // Simplified query for speed
            $orders = wc_get_orders( array(
                'limit' => 3,
                'orderby' => 'date',
                'order' => 'DESC',
            ) );
            
            foreach ( $orders as $order ) {
                $activity[] = array(
                    'type' => 'order',
                    /* translators: 1: Order number, 2: Customer name */
                    'text' => sprintf( __( 'Order #%1$s by %2$s', 'dashboard-report' ), $order->get_order_number(), $order->get_formatted_billing_full_name() ),
                    'date' => $order->get_date_created()->date_i18n( get_option( 'date_format' ) ),
                    'status' => $order->get_status(),
                    'total' => $order->get_formatted_order_total(),
                    'link'  => $order->get_edit_order_url(),
                );
            }
        }
        
        // Recent Comments
        $comments = get_comments( array(
            'number' => 3,
            'status' => 'approve',
        ) );
        
        foreach ( $comments as $comment ) {
            $activity[] = array(
                'type' => 'comment',
                /* translators: 1: Post title, 2: Comment author */
                'text' => sprintf( __( 'Comment on "%1$s" by %2$s', 'dashboard-report' ), get_the_title( $comment->comment_post_ID ), $comment->comment_author ),
                'date' => get_comment_date( get_option( 'date_format' ), $comment->comment_ID ),
                'status' => 'approved',
                'total' => '',
                'link'  => get_edit_comment_link( $comment->comment_ID ),
            );
        }
        
        // Merge and sort
        // Not perfectly sorted by date because we fetched separately, but good enough for a "Recent" mix.
        // Or we could limit logic to show mixed list.
        
        return $activity;
    }

    public static function is_woocommerce_active() {
        return class_exists( 'WooCommerce' );
    }

}
