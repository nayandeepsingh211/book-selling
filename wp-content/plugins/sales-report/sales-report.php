<?php
/*
Plugin Name: Sales Report Dashboard
Description: Display sales report (yearly, monthly, daily) with optimized queries.
Version: 1.0
Author: Beta Soft Technology
Author URI: https://www.betasofttechnology.com
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Admin Menu
add_action('admin_menu', function() {
    add_menu_page('Sales Report', 'Sales Report', 'manage_options', 'sales-report', 'sales_report_admin_page', 'dashicons-chart-bar', 6);
});

// Include Admin Page
function sales_report_admin_page() {
    include_once plugin_dir_path(__FILE__) . 'sales-report-admin-page.php';
}

