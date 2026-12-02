<?php

/**
 * Plugin Name: Custom Product Export
 * Description: A custom plugin to export all WooCommerce products, orders, and abandoned carts to CSV files.
 * Version: 1.0
 * Author: Your Name
 * Text Domain: custom-product-export
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

// Add menu and submenus in the WordPress admin
add_action('admin_menu', 'cpe_add_admin_menu');

function cpe_add_admin_menu() {
    add_menu_page(
        'Export', // Page title
        'Export', // Menu title
        'manage_options', // Capability
        'custom-product-export', // Menu slug
        '', // Callback function
        'dashicons-download', // Icon
        6 // Position
    );

    add_submenu_page(
        'custom-product-export',
        'Export Products', // Page title
        'Export Products', // Menu title
        'manage_options', // Capability
        'export-products', // Menu slug
        'cpe_admin_page' // Callback function
    );

    add_submenu_page(
        'custom-product-export',
        'Export Orders', // Page title
        'Export Orders', // Menu title
        'manage_options', // Capability
        'export-orders', // Menu slug
        'coe_admin_page' // Callback function
    );

    add_submenu_page(
        'custom-product-export',
        'Export Orders by State and City', // Page title
        'Export Orders by State and City', // Menu title
        'manage_options', // Capability
        'export-orders-by-state-and-city', // Menu slug
        'coe_city_admin_page' // Callback function
    );

    add_submenu_page(
        'custom-product-export',
        'Export Abandoned Carts', // Page title
        'Export Abandoned Carts', // Menu title
        'manage_options', // Capability
        'export-abandoned-carts', // Menu slug
        'cpe_abandoned_carts_page' // Callback function
    );
    
    // add_submenu_page(
    //     'custom-product-export', 
    //     'Export Not Downloadable Products',
    //     'Export Not Downloadable Products',
    //     'manage_options',
    //     'export-not-downloadable-products',
    //     'export_not_downloadable_products'
    // );
    
    add_submenu_page(
        'custom-product-export',
        'Export Question Papers',
        'Export Question Papers',
        'manage_options',
        'export-question-papers',
        'export_question_paper_csv'
    );
    
    add_submenu_page(
        'custom-product-export',
        'Export Posts',
        'Export Posts',
        'manage_options',
        'export-posts',
        'export_posts_csv'
    );
}

// Display the admin page content for exporting products
function cpe_admin_page() {
    ?>
    <div class="wrap">
        <h1>Export Products</h1>
        <form method="post" action="">
            <?php wp_nonce_field('cpe_export_nonce_action', 'cpe_export_nonce_field'); ?>
            <label for="cpe_category">Parent Category:</label>
            <select name="cpe_category[]" id="cpe_category" multiple="multiple" style="width: 100%; height: 150px;">
                <option value="">All Categories</option>
                <?php
                $categories = get_terms(array(
                    'taxonomy' => 'product_cat',
                    'parent' => 0,
                    'hide_empty' => false,
                ));
                foreach ($categories as $category) {
                    echo '<option value="' . esc_attr($category->term_id) . '">' . esc_html($category->name) . '</option>';
                }
                ?>
            </select>
            <input type="hidden" name="cpe_export_csv" value="1">
            <?php submit_button('Export Products to CSV'); ?>
        </form>
    </div>
    <?php
}


// Display the admin page content for exporting orders
function coe_admin_page() {
    ?>
    <div class="wrap">
        <h1>Export Orders</h1>
        <form method="post" action="">
            <?php wp_nonce_field('coe_export_nonce'); ?>
            
            <div style='display:flex; align-items:center;'>
                <h4 for="start_date">Start Date: </h4>
                <input type="date" id="start_date" name="start_date">
            </div>
            
            <br />
            
            <div style='display:flex; align-items:center;'>
                <h4 for="end_date">End Date: </h4>
                <input type="date" id="end_date" name="end_date">
            </div>
            
            <input type="hidden" name="coe_export_csv" value="1">
            <?php submit_button('Export Orders to CSV'); ?>
        </form>
    </div>
    <?php
}

// Display the admin page content for exporting orders by state and city
function coe_city_admin_page() {
    ?>
    <div class="wrap">
        <h1>Export Orders by State and City</h1>
        <form method="post" action="">
            <?php wp_nonce_field('coe_export_nonce_city'); ?>
            <input type="hidden" name="coe_export_csv_city" value="1">
            <div style="display: flex; gap: 20px;">
                <div>
                    <label for="billing_state">Select State:</label>
                    <select name="billing_state" id="billing_state">
                        <option value="">Select a state</option>
                        <?php
                        $states = WC()->countries->get_states('IN'); // Replace 'IN' with your country code if different
                        foreach ($states as $state_code => $state_name) {
                            echo '<option value="' . esc_attr($state_code) . '" >' . esc_html($state_name) . '</option>';
                        }
                        ?>
                    </select>
                </div>
                <div>
                    <label for="billing_city">Select City:</label>
                    <select name="billing_city" id="billing_city">
                        <option value="">Select a city</option>
                        <?php
                        $cities = coe_get_unique_cities();
                        foreach ($cities as $city) {
                            echo '<option value="' . esc_attr($city) . '">' . esc_html($city) . '</option>';
                        }
                        ?>
                    </select>
                </div>
            </div>
            <div style="display: flex; gap: 20px; margin-top: 20px;">
                <div>
                    <label for="from_date">From Date:<span style='color:red;'>*</span></label>
                    <input type="date" name="from_date" id="from_date" value="<?php echo $_POST['from_date']; ?>">
                </div>
                <div>
                    <label for="to_date">To Date:<span style='color:red;'>*</span></label>
                    <input type="date" name="to_date" id="to_date" value="<?php echo $_POST['to_date']; ?>">
                </div>
            </div>
            <?php submit_button('Filter Orders'); ?>
        </form>
        <?php
        // Display ordered products if the form is submitted
        if (isset($_POST['coe_export_csv_city'])) {
            coe_display_ordered_products_by_city();
        }
        ?>
    </div>
    <?php
}

// Display the admin page content for exporting abandoned carts
function cpe_abandoned_carts_page() {
    ?>
    <div class="wrap">
        <h1>Export Abandoned Carts</h1>
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
            <input type="hidden" name="action" value="export_abandoned_cart_data">
            <table class="form-table">
                <tr>
                    <th><label for="from_date">From Date</label></th>
                    <td><input type="date" id="from_date" name="from_date" required></td>
                </tr>
                <tr>
                    <th><label for="to_date">To Date</label></th>
                    <td><input type="date" id="to_date" name="to_date" required></td>
                </tr>
            </table>
            <p class="submit">
                <input type="submit" class="button-primary" value="Export CSV">
            </p>
        </form>
    </div>
    <?php
}

// Handle the export logic for products
add_action('admin_init', 'cpe_export_csv');

function cpe_export_csv() {
    if (isset($_POST['cpe_export_csv']) && check_admin_referer('cpe_export_nonce_action', 'cpe_export_nonce_field')) {
        // Increase execution time and memory limit
        set_time_limit(0);
        ini_set('memory_limit', '1024M');

        $category_ids = (isset($_POST['cpe_category']) && !empty($_POST['cpe_category'])) ? $_POST['cpe_category'] : [];

        // Create CSV file
        $filename = 'products-' . date('Y-m-d') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename=' . $filename);
        $output = fopen('php://output', 'w');

        // Add CSV headers
        fputcsv($output, array(
            'PRODUCT ID', 'PRODUCT TITLE', 'DESCRIPTION', 'AVAILABILITY', 'MRP', 'SALE_PRICE', 'PRODUCT_LINK', 'IMAGE_LINK', 'PRODUCT_CATEGORY', 'DEGREE', 'SUBJECT', 'CODES', 'LANGUAGE'
        ));

        $batch_size = 500; // Adjust batch size according to your needs
        $page = 1;

        while (true) {
            $args = array(
                'limit' => $batch_size,
                'page' => $page,
                'status' => 'publish',
            );

            // If categories are selected, include them in the query
            if (!empty($category_ids) && !in_array('', $category_ids, true)) {
                $args['category'] = array_map(function ($term_id) {
                    $term = get_term($term_id, 'product_cat');
                    return $term ? $term->slug : '';
                }, $category_ids);
            }

            $products = wc_get_products($args);

            if (empty($products)) {
                break;
            }

            // Add products data
            foreach ($products as $product) {
                $categories = wp_get_post_terms($product->get_id(), 'product_cat', array('fields' => 'names'));
                $categories_list = implode(', ', $categories);

                $degrees = wp_get_post_terms($product->get_id(), 'degree', array('fields' => 'names'));
                $degrees_list = implode(', ', $degrees);

                $subjects = wp_get_post_terms($product->get_id(), 'subject', array('fields' => 'names'));
                $subjects_list = implode(', ', $subjects);

                $codes = wp_get_post_terms($product->get_id(), 'code', array('fields' => 'names'));
                $codes_list = implode(', ', $codes);

                $languages = get_field('languages_name', $product->get_id());
                $languages_list = $languages ? implode(', ', $languages) : '';

                $product_url = get_permalink($product->get_id());
                $description = $product->short_description;
                $availability = $product->is_in_stock() ? 'In Stock' : 'Out of Stock';
                $mrp = $product->get_regular_price();
                $sale_price = $product->get_sale_price();

                // Get all image URLs
                $attachment_ids = $product->get_gallery_image_ids();
                $image_urls = array();
                foreach ($attachment_ids as $attachment_id) {
                    $image_urls[] = wp_get_attachment_url($attachment_id);
                }
                // Add the featured image
                $featured_image_id = $product->get_image_id();
                if ($featured_image_id) {
                    array_unshift($image_urls, wp_get_attachment_url($featured_image_id));
                }
                $image_urls_list = implode(', ', $image_urls);

                if ($product->is_type('variable')) {
                    // Handle variable product
                    $variations = $product->get_children();
                    foreach ($variations as $variation_id) {
                        $variation = wc_get_product($variation_id);
                        fputcsv($output, array(
                            $variation->get_id(),
                            $product->get_name(),
                            $variation->short_description,
                            $variation->is_in_stock() ? 'In Stock' : 'Out of Stock',
                            $variation->get_regular_price(),
                            $variation->get_sale_price(),
                            $product_url,
                            $image_urls_list,
                            $categories_list,
                            $degrees_list,
                            $subjects_list,
                            $codes_list,
                            $languages_list
                        ));
                    }
                } else {
                    fputcsv($output, array(
                        $product->get_id(),
                        $product->get_name(),
                        $description,
                        $availability,
                        $mrp,
                        $sale_price,
                        $product_url,
                        $image_urls_list,
                        $categories_list,
                        $degrees_list,
                        $subjects_list,
                        $codes_list,
                        $languages_list
                    ));
                }
            }

            unset($products);
            gc_collect_cycles(); // Force garbage collection to free memory
            $page++;
        }

        fclose($output);
        exit;
    }
}


// Handle the export logic for orders
add_action('admin_init', 'coe_export_csv');


function coe_export_csv() {
    if (isset($_POST['coe_export_csv'])) {
        // Nonce check for security
        check_admin_referer('coe_export_nonce');

        // Get start and end dates
        $start_date = isset($_POST['start_date']) ? sanitize_text_field($_POST['start_date']) : '';
        $end_date = isset($_POST['end_date']) ? sanitize_text_field($_POST['end_date']) : '';
        
        // $start_date = '2025-04-01';
        // $end_date = '2025-04-07';


        // Fetch the orders with date filters
        $args = array(
            'status' => array(
                'wc-confirmed', 
                'wc-delivered', 
                'wc-digital-orders', 
//                 'wc-in-cart', 
                'wc-in-transit', 
                'wc-pickup', 
//                 'wc-refund-processed',
// 				'wc-returned',
				'wc-shipped',
				'wc-undelivered',
				'wc-confirmation',
				'wc-dispatch',
// 				'wc-pending',
				'wc-processing',
				'wc-completed',
            ),
            'limit' => -1,
            'type' => 'shop_order',
			'date_query' => array(
				array(
					'column' => 'post_date',
					'after'  => $start_date . ' 00:00:00',
					'before' => $end_date . ' 23:59:59',
					'inclusive' => true,
				),
			),
        );
        
        $orders = wc_get_orders($args);

        // Create CSV file
        $filename = 'orders-' . date('Y-m-d') . '.csv';

        // Output buffering to prevent invalid response
        ob_start();
        $output = fopen('php://output', 'w');

        // Add CSV headers
        fputcsv($output, array(
            'Date',
            'Order ID',
            'Student Name',
            'District',
            'State',
            'Email ID',
            'Number',
            'Degree',
            'Coupon',
            'Item (Code and Title)',
            'Medium',
            'Product (Assignment, Book, Readymade Project, Customize Project)',
            'Amount',
            'Status',
            'Source',
            'UTM'
        ));

        // Add orders data
        foreach ($orders as $order) {
            $meta_data_source = $order->get_meta('_wc_order_attribution_utm_source');
            $meta_data_source_type = $order->get_meta('_wc_order_attribution_source_type');
            $meta_data_medium = $order->get_meta('_wc_order_attribution_utm_medium');

            
            $degrees_list = [];
            // Ensure the order is not a refund
            if ($order instanceof \WC_Order_Refund) {
                continue;
            }

            $items = $order->get_items();
            $item_details = array();

            foreach ($items as $item) {
                $product = $item->get_product();
                if ($product) {
                    // Get product type
                    $product_type = $product->get_type();
            
                    // If the product is a variation, get the parent product
                    if ($product_type === 'variation') {
                        $parent_id = $product->get_parent_id();
                        $parent_product = wc_get_product($parent_id);
                        $languages = $product->get_attribute('pa_languages');
                    } else {
                        $parent_product = $product;
                        $languages = $product->get_meta('languages_name')[0];
                    }
            
                    // Get 'code' taxonomy terms
                    $codes = wp_get_post_terms($parent_product->get_id(), 'code', array('fields' => 'names'));
                    $item_code = !empty($codes) ? implode(', ', $codes) : 'N/A';
            
                    // Get 'degree' taxonomy terms from the parent product
                    $degrees = wp_get_post_terms($parent_product->get_id(), 'degree', array('fields' => 'names'));
                    $degree = !empty($degrees) ? $degrees : [];
            
                    // Collect degree for further processing if needed
                    $degrees_list[] = $degree;
            
                    // Get product name
                    $item_name = $item->get_name();
            
                    // Get product categories
                    $categories = wp_get_post_terms($parent_product->get_id(), 'product_cat');
                    $parent_categories = [];
            
                    foreach ($categories as $category) {
                        if ($category->parent == 0) {
                            // Top-level category
                            $parent_categories[] = $category->name;
                        } else {
                            // Get the parent category
                            $parent_category = get_term($category->parent, 'product_cat');
                            if ($parent_category && !in_array($parent_category->name, $parent_categories)) {
                                $parent_categories[] = $parent_category->name;
                            }
                        }
                    }
            
                    // Remove duplicate parent categories and format for display
                    $parent_categories = array_unique($parent_categories);
                    $parent_categories_list = !empty($parent_categories) ? implode(', ', $parent_categories) : 'N/A';
            
                    // Store the item details
                    $item_details[] = $item_code . ' - ' . $item_name . ' - ' . $parent_categories_list;
                }
            }

            // Get the coupon codes applied to the order
            $coupons = $order->get_used_coupons();
            $coupon_codes = !empty($coupons) ? implode(', ', $coupons) : 'N/A';

            // Get custom fields or other data for 'Degree', 'Medium', and 'Product Type'
            $degree = array_unique($degrees_list[0]); // Example custom field for 'Degree'
            $degrees_list = implode(',', $degree);
            
            $product_type = get_post_meta($order->get_id(), 'product_type', true); // Example custom field for 'Product Type'
            
            $source = get_post_meta($order->get_id(), '_wc_order_attribution_utm_source', true);
            $source = !empty($source) ? $source : 'N/A';
                
            // Output the CSV row
            fputcsv($output, array(
                $order->get_date_created()->date('Y-m-d H:i:s'),
                $order->get_id(),
                $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
                $order->get_billing_city(), // Assuming District is billing city
                $order->get_billing_state(),
                $order->get_billing_email(),
                $order->get_billing_phone(),
                $degrees_list,
                $coupon_codes,
                implode('; ', $item_details),
                $languages,
                $parent_categories_list,
                $order->get_total(),
                $order->get_status(),
                $source,
                $meta_data_source_type . "_" . $meta_data_source . "_" . $meta_data_medium
            ));
        }

        fclose($output);
        $csv = ob_get_clean();

        // Send headers
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename=' . $filename);
        header('Pragma: no-cache');
        header('Expires: 0');

        echo $csv;
        exit;
    }
}

// Handle the export logic for orders by state and city
add_action('admin_init', 'coe_export_csv_city');

function coe_export_csv_city() {
    if (isset($_POST['coe_export_csv_city']) && check_admin_referer('coe_export_nonce_city')) {
        // Increase execution time and memory limit
        set_time_limit(0);
        ini_set('memory_limit', '1024M');

        $billing_state = sanitize_text_field($_POST['billing_state']);
        $billing_city = sanitize_text_field($_POST['billing_city']);
        $from_date = sanitize_text_field($_POST['from_date']);
        $to_date = sanitize_text_field($_POST['to_date']);

        // Create CSV file
        $filename = 'orders-by-state-city-' . date('Y-m-d') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename=' . $filename);
        $output = fopen('php://output', 'w');

        // Add CSV headers
        fputcsv($output, array('Order ID', 'Customer Name', 'Customer Email', 'Order Date', 'Total Amount', 'Order Status', 'State', 'City'));

        // Set up the query arguments
        $args = array(
            'billing_state' => $billing_state,
            'billing_city' => $billing_city,
            'status' => 'completed',
            'date_query' => array(
                'after' => $from_date,
                'before' => $to_date,
                'inclusive' => true,
            ),
            'limit' => -1,
        );

        // Get the orders
        $orders = wc_get_orders($args);
// echo "<pre>";
// print_r($orders);
// die;
        // Add order data
        foreach ($orders as $order) {
            fputcsv($output, array(
                $order->get_id(),
                $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
                $order->get_billing_email(),
                $order->get_date_created()->date('Y-m-d H:i:s'),
                $order->get_total(),
                $order->get_status(),
                $billing_state,
                $billing_city,
            ));
        }

        fclose($output);
        exit;
    }
}

// Export abandoned cart data
add_action('admin_post_export_abandoned_cart_data', 'export_abandoned_cart_data');

function export_abandoned_cart_data() {
    if (!current_user_can('manage_options')) {
        wp_die('Unauthorized user');
    }

    if (!isset($_POST['from_date']) || !isset($_POST['to_date'])) {
        wp_die('Invalid date range');
    }

    $from_date = sanitize_text_field($_POST['from_date']);
    $to_date = sanitize_text_field($_POST['to_date']);

    // Convert date to Unix timestamps
    $from_timestamp = strtotime($from_date . ' 00:00:00');
    $to_timestamp = strtotime($to_date . ' 23:59:59');

    if ($from_timestamp === false || $to_timestamp === false) {
        wp_die('Invalid date format');
    }

    // Set headers to download file rather than display
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=abandoned_carts.csv');

    // Create a file pointer connected to the output stream
    $output = fopen('php://output', 'w');

    // Output the column headings
    fputcsv($output, array('User Name', 'User Email', 'Mobile Number', 'Items', 'Notes', 'Date'));

    // Fetch abandoned cart data from the database
    global $wpdb;
    $table_name = $wpdb->prefix . 'ac_abandoned_cart_history_lite'; // Replace with your actual table name

    // Query to get the required data within the date range
    $query = $wpdb->prepare("
        SELECT ac.user_id, ac.abandoned_cart_info, u.user_email, u.display_name, notes, abandoned_cart_time
        FROM $table_name AS ac
        LEFT JOIN {$wpdb->prefix}users AS u ON ac.user_id = u.ID
        WHERE ac.abandoned_cart_time BETWEEN %s AND %s
        AND ac.cart_ignored = 1;
    ", $from_timestamp, $to_timestamp);

    $results = $wpdb->get_results($query);

    // Loop over the rows, outputting them
    if (!empty($results)) {
        foreach ($results as $row) {
            $user_name = $row->display_name;
            $user_email = $row->user_email;
            $user_notes = $row->notes;
            $abandoned_time_seconds = $row->abandoned_cart_time;
            $abandoned_time = date('Y-m-d', $abandoned_time_seconds);
            
            // Skip if the email is empty
            if (empty($user_email)) {
                continue;
            }

            $mobile_number = get_user_meta($row->user_id, 'billing_phone', true); // Fetch mobile number
            $cart_info = json_decode($row->abandoned_cart_info, true);
            $items = [];

            if (isset($cart_info['cart'])) {
                foreach ($cart_info['cart'] as $cart_item) {
                    $product_id = $cart_item['product_id'];
                    $quantity = $cart_item['quantity'];
                    $product = wc_get_product($product_id);
                    
                    if ($product) {
                        // Get product categories
                        $categories = wp_get_post_terms($product_id, 'product_cat');
                        $category_names = [];
                        foreach ($categories as $category) {
                            $category_names[] = $category->name;
                        }
                        $category_list = implode(', ', $category_names);
                        $items[] = $product->get_name() . ' (' . $category_list . ')' . ' x ' . $quantity;
                    }
                }
            }

            fputcsv($output, array($user_name, $user_email, $mobile_number, implode(', ', $items), $user_notes, $abandoned_time));
        }
    }

    // Close the file pointer
    fclose($output);
    exit;
}


function coe_get_unique_cities() {
    global $wpdb;

    $results = $wpdb->get_col("
        SELECT DISTINCT meta_value
        FROM {$wpdb->prefix}postmeta
        WHERE meta_key = '_billing_city'
    ");

    return $results;
}


function export_not_downloadable_products() {
    if (isset($_POST['export_csv'])) {
        export_variable_products_csv();
    }

    ?>
    <div class="wrap">
        <h2>Export Not Downloadable Products</h2>
        <form method="post">
            <p><input type="submit" name="export_csv" value="Export CSV" class="button-primary" /></p>
        </form>
    </div>
    <?php
}

function export_variable_products_csv() {
    $category_slug = 'ignou-solved-assignments';
    $category = get_term_by('slug', $category_slug, 'product_cat');

    if (!$category) {
        echo 'Category not found.';
        return;
    }

    $category_id = $category->term_id;

    $args = array(
        'post_type' => 'product',
        'posts_per_page' => -1,
        'tax_query' => array(
            array(
                'taxonomy' => 'product_cat',
                'field' => 'term_id',
                'terms' => $category_id,
            ),
        ),
        'meta_query' => array(
            array(
                'key' => '_product_type',
                'value' => 'variable',
            ),
        ),
        'post_status' => 'publish',
    );

    $products = new WP_Query($args);

    if ($products->have_posts()) {
        $output = fopen('php://output', 'w');
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment;filename=variable_products.csv');
        fputcsv($output, array('Product ID', 'Product Name', 'Product SKU', 'Price'));

        while ($products->have_posts()) {
            $products->the_post();
            $product = wc_get_product(get_the_ID());
            fputcsv($output, array($product->get_id(), $product->get_name(), $product->get_sku(), $product->get_price()));
        }
        fclose($output);
        exit();
    } else {
        echo 'No products found.';
    }
}

function export_question_paper_csv() {
    // Set filename
    $filename = 'question_papers.csv';

    // Clear the output buffer
    if (ob_get_contents()) ob_end_clean();
    ob_start();

    // Open output stream
    $output = fopen('php://output', 'w');
    if ($output === false) {
        error_log("Failed to open output stream");
        return;
    }

    // Add CSV headers
    fputcsv($output, array('ID', 'Title', 'Date', 'URL'));

    // Query for 'question_paper' post type
    $args = array(
        'post_type' => 'question_paper',
        'post_status' => 'publish',
        'posts_per_page' => -1
    );

    $posts = get_posts($args);

    if (empty($posts)) {
        error_log("No posts found");
    }

    // Loop through posts and write to CSV
    foreach ($posts as $post) {
        fputcsv($output, array(
            $post->ID,
            $post->post_title,
            $post->post_date,
            get_permalink($post->ID) // Generate URL for each post
        ));
    }

    // Close the output stream
    fclose($output);
    $csv = ob_get_clean();

    // Set headers for download
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename=' . $filename);
    header('Pragma: no-cache');
    header('Expires: 0');

    echo $csv;
    exit;
}

function export_posts_csv() {
    // Set filename
    $filename = 'posts.csv';

    // Clear the output buffer
    if (ob_get_contents()) ob_end_clean();
    ob_start();

    // Open output stream
    $output = fopen('php://output', 'w');
    if ($output === false) {
        error_log("Failed to open output stream");
        return;
    }

    // Add CSV headers
    fputcsv($output, array('Post ID', 'Post Title', 'Post Content', 'Post Date', 'Post URL'));

    // Query for 'question_paper' post type
    $args = array(
        'post_type'      => 'post',
        'posts_per_page' => -1, // Retrieve all posts
        'post_status'    => 'publish', // Retrieve only published posts
    );

    $query = new WP_Query($args);

    if (empty($query)) {
        error_log("No posts found");
    }

    // Loop through posts and output to CSV
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            fputcsv($output, array(
                get_the_ID(),
                get_the_title(),
                get_the_content(),
                get_the_date(),
                get_permalink(), // Include the post URL
            ));
        }
    }
    

    // Close the output stream
    fclose($output);
    $csv = ob_get_clean();

    // Set headers for download
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename=' . $filename);
    header('Pragma: no-cache');
    header('Expires: 0');

    echo $csv;
    exit;
}


