<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$allowed_ip = '103.212.146.166'; // Your IP address

if ( $_SERVER['REMOTE_ADDR'] == $allowed_ip ) {
    
global $wpdb;
$table = $wpdb->prefix . 'posts';

// Date Variables
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$this_month = date('Y-m');
$last_month = date('Y-m', strtotime('first day of last month'));
$this_year = date('Y');
$last_year = date('Y', strtotime('-1 year'));
$this_week_start = date('Y-m-d', strtotime('monday this week'));
$this_week_end = date('Y-m-d', strtotime('sunday this week'));

// Function to get sales total
function get_sales_total($date_query = []) {
    $args = [
        'post_type'      => 'shop_order',
        'post_status'    => ['wc-completed', 'wc-processing', 'wc-confirmed', 'wc-failed', 'wc-refunded', 'wc-cancelled', 'wc-pending', 'wc-refund-processed', 'wc-delivered', 'wc-in-transit', 'wc-pickup', 'wc-shipped', 'wc-undelivered', 'wc-confirmation', 'wc-dispatch', 'wc-on-hold'],
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'date_query'     => $date_query,
    ];
    $orders = get_posts($args);

    $total = 0;
    foreach ($orders as $order_id) {
        $order = wc_get_order($order_id);
        if ($order) {
            $total += $order->get_total();
        }
    }

    return $total;
}

// Function to get sales count
function get_sales_count($date_query = []) {
    $args = [
        'post_type'      => 'shop_order',
        'post_status'    => ['wc-completed', 'wc-processing', 'wc-confirmed'],
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'date_query'     => $date_query,
    ];
    $orders = get_posts($args);
    return count($orders);
}

// Fetch all data
$total_sales = get_sales_total();
$total_sales_count = get_sales_count();

$today_sales = get_sales_total([
    [
        'year'  => date('Y'),
        'month' => date('m'),
        'day'   => date('d'),
    ]
]);
$today_sales_count = get_sales_count([
    [
        'year'  => date('Y'),
        'month' => date('m'),
        'day'   => date('d'),
    ]
]);

$yesterday_sales = get_sales_total([
    [
        'year'  => date('Y', strtotime('-1 day')),
        'month' => date('m', strtotime('-1 day')),
        'day'   => date('d', strtotime('-1 day')),
    ]
]);
$yesterday_sales_count = get_sales_count([
    [
        'year'  => date('Y', strtotime('-1 day')),
        'month' => date('m', strtotime('-1 day')),
        'day'   => date('d', strtotime('-1 day')),
    ]
]);

$this_month_sales = get_sales_total([
    [
        'year'  => date('Y'),
        'month' => date('m'),
    ]
]);
$this_month_sales_count = get_sales_count([
    [
        'year'  => date('Y'),
        'month' => date('m'),
    ]
]);

$last_month_sales = get_sales_total([
    [
        'year'  => date('Y', strtotime('-1 month')),
        'month' => date('m', strtotime('-1 month')),
    ]
]);

$this_year_sales = get_sales_total([
    [
        'year' => date('Y')
    ]
]);
$this_year_sales_count = get_sales_count([
    [
        'year' => date('Y')
    ]
]);

$last_year_sales = get_sales_total([
    [
        'year' => date('Y', strtotime('-1 year'))
    ]
]);

// Optional: Weekly Sales
$this_week_sales = get_sales_total([
    'after'     => $this_week_start,
    'before'    => $this_week_end,
    'inclusive' => true,
]);

?>

<div class="wrap custom_sale_reports">
    <h1>Sales Report Dashboard</h1>

    <h2>Overview</h2>
    <ul>
        <li><strong>Total Sales:</strong> ₹<?php echo number_format($total_sales, 2); ?></li>
        <li><strong>This Year:</strong> ₹<?php echo number_format($this_year_sales, 2); ?></li>
        <li><strong>Last Year:</strong> ₹<?php echo number_format($last_year_sales, 2); ?></li>
        <li><strong>Today Sales:</strong> ₹<?php echo number_format($today_sales, 2); ?></li>
        <li><strong>Yesterday Sales:</strong> ₹<?php echo number_format($yesterday_sales, 2); ?></li>
        <li><strong>This Month Sales:</strong> ₹<?php echo number_format($this_month_sales, 2); ?></li>
        <li><strong>Last Month Sales:</strong> ₹<?php echo number_format($last_month_sales, 2); ?></li>
        <li><strong>Today Sales Count:</strong> <?php echo $today_sales_count; ?> Orders</li>
        <li><strong>Yesterday Sales Count:</strong> <?php echo $yesterday_sales_count; ?> Orders</li>
        <li><strong>This Month Sales Count:</strong> <?php echo $this_month_sales_count; ?> Orders</li>
        <li><strong>This Year Sales Count:</strong> <?php echo $this_year_sales_count; ?> Orders</li>
    </ul>
</div>

<style>
.wrap {
    margin: 10px 20px 0 2px;
    overflow: hidden;
}
.wrap ul {
    list-style: disc;
    margin-left: 20px;
}
.wrap li {
    margin-bottom: 12px;
    font-size: 16px;
    padding: 20px;
    border: 1px solid #ddd;
    flex: 0 0 20%;
    color: #e04d43;
    font-weight: 600;
}
.wrap li strong {
    display: block;
    margin-bottom: 12px;
    color: #000;
}
.custom_sale_reports h2 {
    padding: 10px;
    background: #e14d43;
    color: #fff;
    text-transform: uppercase;
    border-radius: 4px 4px 0 0;
    margin: 20px 0 0 0;
}
.wrap ul {
    list-style: none;
    margin: 0;
    background: #fff;
    padding: 20px;
    border-radius: 0 0 4px 4px;
    box-shadow: 0 0 20px rgba(0,0,0,0.1);
    display: flex;
    flex-wrap: wrap;
    gap: 1%;
    width: 100%;
}
</style>
<?php } ?>
