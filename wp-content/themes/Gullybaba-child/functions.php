<?php
// Child Theme Style
add_filter( 'jetpack_connection_package_version_tracking_enabled', '__return_false' );

add_action('wp_enqueue_scripts', 'enqueue_parent_styles');
function enqueue_parent_styles()
{
    wp_enqueue_style('parent-style', get_template_directory_uri() . '/style.css');
	wp_enqueue_style('custom-style', get_stylesheet_directory_uri() . '/custom.css', array('parent-style'));
}

function custom_rewrite_rule() {
	
    add_rewrite_rule('^question-paper-subject/([^/]*)/?','index.php?page_id=5575&url=$matches[1]','top');
	add_rewrite_rule('^question-paper-codes/([^/]*)/?','index.php?page_id=5595&url=$matches[1]','top');
}
add_action('init', 'custom_rewrite_rule', 10, 0);

// Disable Gutenberg Editor
function example_theme_support()
{
    remove_theme_support('widgets-block-editor');
}
add_action('after_setup_theme', 'example_theme_support');

function enqueue_custom_admin_scripts() {
    // Enqueue custom JavaScript
    wp_enqueue_script('custom-script', get_stylesheet_directory_uri() . '/js/custom-script.js', array('jquery'), '3.0.5', true);
}
add_action('admin_enqueue_scripts', 'enqueue_custom_admin_scripts');

function enqueue_custom_admin_styles() {
    // Enqueue custom CSS
    $version = time();
    wp_enqueue_style('custom-style', get_stylesheet_directory_uri() . '/css/custom-style.css', array(), '1.1.1', 'all');
}
add_action('admin_enqueue_scripts', 'enqueue_custom_admin_styles');

// SVG Upload
function add_svg_to_upload_mimes($upload_mimes) {
    $upload_mimes['svg'] = 'image/svg+xml';
    $upload_mimes['svgz'] = 'image/svg+xml';
    return $upload_mimes;
}
add_filter('upload_mimes', 'add_svg_to_upload_mimes', 10, 1);

// Add to WordPress admin head
function load_custom_jquery_cdn_in_admin() {
    ?>
    <script src="//instant.page/5.2.0" type="module" integrity="sha384-jnZyxPjiipYXnSU0ygqeac2q7CVYMbh84q0uHVRRxEtvFPiQYbXWUorga2aqZJ0z"></script>
    <?php
}
//add_action('admin_head', 'load_custom_jquery_cdn_in_admin');


// Customized Assignment Codes Ajax
add_action('wp_ajax_get_subject_codes', 'get_subject_codes');
add_action('wp_ajax_nopriv_get_subject_codes', 'get_subject_codes');
function get_subject_codes() {
	// Try fetching from cache first
    $cached_data = get_transient('subject_code_cache');
    if ($cached_data) {
        wp_send_json_success($cached_data);
        wp_die();
    }
    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => -1,
        'tax_query'      => array(
            array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => array('ignou-solved-assignments', 'ignou-cbcs-solved-assignments'),
            ),
        ),
        'orderby'        => 'name',
        'order'          => 'ASC',
    );

    $products = new WP_Query($args);

    if ($products->have_posts()) {
        $options = '';

        while ($products->have_posts()) : $products->the_post();
            $product_id = get_the_ID();
            $product = wc_get_product($product_id);

            if ($product && $product->is_type('variable')) {
                $variations = $product->get_available_variations();
                $has_handwritten_assignment = false;

                foreach ($variations as $variation) {
                    if ($variation['attributes']['attribute_pa_assignment-type'] === 'handwritten-assignment') {
                        $has_handwritten_assignment = true;
                        break;
                    }
                }

                if ($has_handwritten_assignment) {
                    $terms = get_the_terms($product_id, 'code');
                    if ($terms && !is_wp_error($terms)) {
                        foreach ($terms as $term) {
                            $options .= '<option value="' . esc_attr($product_id) . '">' . esc_html($term->name) . '</option>';
                        }
                    }
                }
            }
        endwhile;

        wp_reset_postdata();
		// Cache this output for 1 hour
        set_transient('subject_code_cache', $options, HOUR_IN_SECONDS);
        wp_send_json_success($options);
    } else {
		$options = '<option value="0">No code found</option>';
        wp_send_json_error($options);
		
    }
    wp_die();
}

add_action('wp_ajax_get_multiple_assignments', 'get_multiple_assignments');
add_action('wp_ajax_nopriv_get_multiple_assignments', 'get_multiple_assignments');

function get_multiple_assignments() {
    // Try to get cached data
    $cached = get_transient('multiple_assignments_options');

    if ($cached !== false) {
        wp_send_json_success($cached);
    }

    // If not cached, query fresh data
    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => -1,
        'tax_query'      => array(
            array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => array('ignou-solved-assignments', 'ignou-cbcs-solved-assignments'),
            ),
        ),
        'orderby'        => 'name',
        'order'          => 'ASC',
    );

    $products = new WP_Query($args);
    $options = '';

    if ($products->have_posts()) {
        while ($products->have_posts()) : $products->the_post();
            $terms = get_the_terms(get_the_ID(), 'code');
            if ($terms && !is_wp_error($terms)) {
                foreach ($terms as $term) {
                    $options .= '<option value="' . esc_attr(get_the_ID()) . '">' . esc_html($term->name) . '</option>';
                }
            }
        endwhile;

        wp_reset_postdata();

        // Store in cache for 12 hours
        set_transient('multiple_assignments_options', $options, 12 * HOUR_IN_SECONDS);

        wp_send_json_success($options);
    } else {
        $options = '<option value="0">Please Wait...</option>';
        wp_send_json_error($options);
    }

    wp_die();
}

// End

/**
 * Display variation selectors on shop page for variable products
 */
function custom_display_variation_selectors() {
    global $product;
	if (!is_front_page()) {
		if (has_term('ignou-customized-projects-prepared-for-you', 'product_cat', $product->get_id())) {
			echo '<div class="custom-project-price">' . $product->get_price_html() . '</div>';
            echo '<a href="' . site_url() . '/ignou-customized-projects/?id='.$product->get_id().'" class="button buy-custom-project">Buy Now</a>';
        } else {
            if ($product->is_type('variable')) {
                woocommerce_variable_add_to_cart();
            } else {
                woocommerce_simple_add_to_cart();
            }
        }
	}
	else {
		if ($product->is_type('variable')) {
			echo '<div class="custom-product-price">';
			//echo $product->get_price_html();
			echo '</div>';
			echo '<a href="' . esc_url(get_permalink($product->get_id())) . '" class="button view-details">View Details</a>';
		}
		else {
			 woocommerce_simple_add_to_cart();
		}
		
	}
}
add_action('woocommerce_after_shop_loop_item', 'custom_display_variation_selectors', 20);
// function custom_display_variation_selectors() {
//     global $product;

//     // Check if product is variable
//     if ($product->is_type('variable')) {
//         // Output variation selectors
//         woocommerce_variable_add_to_cart();
//     }
// 	else {
// 		 woocommerce_simple_add_to_cart();
// 	}
// }
// add_action('woocommerce_after_shop_loop_item', 'custom_display_variation_selectors', 20);

// Header Top Bar Content
function top_bar() {
  $args = array(
    'name'          => 'Header Top Bar Content',
    'id'            => 'header-top-bar-content',
    'description'   => 'This section show on top bar of main header.',
    'class'         => '',
    'before_widget' => '',
    'after_widget'  => '',
    'before_title'  => '<h2 class="widgettitle">',
    'after_title'   => '</h2>' 
  );
  register_sidebar( $args );
}
add_action( 'widgets_init', 'top_bar' );

// Cart Dropdown 
function cart_dropdown() {
  $args = array(
    'name'          => 'Header Cart Dropdown',
    'id'            => 'header-cart-dropdown',
    'description'   => 'This section show on header bar of cart icon.',
    'class'         => '',
    'before_widget' => '',
    'after_widget'  => '',
    'before_title'  => '<h2 class="widgettitle">',
    'after_title'   => '</h2>' 
  );
  register_sidebar( $args );
}
add_action( 'widgets_init', 'cart_dropdown' );





// Contact Details Custom Post Type
function address_details()
{
    $labels = array(
        'name' => 'Contact Details',
        'singular_name' => 'Contact Details',
        'add_new' => 'Add Contact Details',
        'add_new_item' => 'Add Contact Detail',
        'edit_item' => 'Edit Contact Detail',
        'new_item' => 'New Contact Detail',
        'all_items' => 'All Contact Details',
        'view_item' => 'View Contact Details',
        'search_items' => 'Search Contact Details',
        'not_found' =>  'No Contact Details Found',
        'not_found_in_trash' => 'No Contact Details found in Trash',
        'parent_item_colon' => '',
        'menu_name' => 'Contact Details',
    );

    // register post type
    $args = array(
        'labels' => $labels,
        'public' => false,
        'exclude_from_search' => true,
        'has_archive' => true,
        'show_ui' => true,
        'show_in_admin_bar' => true,
        'show_in_nav_menus' => true,
        'capability_type' => 'post',
        'capabilities' => array('create_posts' => true, 'delete_published_posts' => false, 'view_published_posts' => false,),
        'map_meta_cap' => true,
        'hierarchical' => false,
        'rewrite' => array('slug' => 'contact-details'),
        'query_var' => true,
        'menu_icon' => 'dashicons-phone',
        'menu_position' => 22,
        'supports' => array('title')
    );
    register_post_type('address_details', $args);
}
add_action('init', 'address_details');


// Add Custom Field in Contact Details Post Type
function cd_custom_meta_box()
{
    add_meta_box('cd_meta_box', 'Add & Edit Contact Details', 'cd_meta_box_callback', 'address_details', 'normal', 'high');
}
add_action('add_meta_boxes', 'cd_custom_meta_box');

function cd_meta_box_callback($post)
{
    echo '<table width="100%"><tbody>';

    echo '<tr>';
    $typeone = get_post_meta($post->ID, '_typeone', true);
    $addressone = get_post_meta($post->ID, '_addressone', true);
    echo '<td width="10%" style="text-align:right;"><label for="typeone">Office Type :</label></td>';
    echo '<td width="40%"><input type="text" id="typeone" name="typeone" value="' . esc_attr($typeone) . '" style="width:100%"></td>';
    echo '<td width="10%" style="text-align:right;"><label for="addressone">Address 1 :</label></td>';
    echo '<td width="40%"><input type="text" id="addressone" name="addressone" value="' . esc_attr($addressone) . '" style="width:100%"></td>';

    echo '</tr>';

    echo '<tr>';
    $typetwo = get_post_meta($post->ID, '_typetwo', true);
    $addresstwo = get_post_meta($post->ID, '_addresstwo', true);
    echo '<td width="10%" style="text-align:right;"><label for="typetwo">Office Type :</label></td>';
    echo '<td width="40%"><input type="text" id="typetwo" name="typetwo" value="' . esc_attr($typetwo) . '" style="width:100%"></td>';
    echo '<td width="10%" style="text-align:right;"><label for="addresstwo">Address 2 :</label></td>';
    echo '<td width="40%"><input type="text" id="addresstwo" name="addresstwo" value="' . esc_attr($addresstwo) . '" style="width:100%"></td>';

    echo '</tr>';

    echo '<tr>';
    $phoneone = get_post_meta($post->ID, '_phoneone', true);
    $phonetwo = get_post_meta($post->ID, '_phonetwo', true);
    echo '<td width="10%" style="text-align:right;"><label for="phoneone">Phone 1 :</label></td>';
    echo '<td width="40%"><input type="tel" id="phoneone" name="phoneone" value="' . esc_attr($phoneone) . '" style="width:100%"></td>';
    echo '<td width="10%" style="text-align:right;"><label for="phonetwo">Phone 2 :</label></td>';
    echo '<td width="40%"><input type="tel" id="phonetwo" name="phonetwo" value="' . esc_attr($phonetwo) . '" style="width:100%"></td>';
    echo '</tr>';

    echo '<tr>';

    $emailone = get_post_meta($post->ID, '_emailone', true);
    $emailtwo = get_post_meta($post->ID, '_emailtwo', true);
    echo '<td width="10%" style="text-align:right;"><label for="emailone">Email 1 :</label></td>';
    echo '<td width="40%"><input type="text" id="emailone" name="emailone" value="' . esc_attr($emailone) . '" style="width:100%"></td>';
    echo '<td width="10%" style="text-align:right;"><label for="emailtwo">Email 2 :</label></td>';
    echo '<td width="40%"><input type="text" id="emailtwo" name="emailtwo" value="' . esc_attr($emailtwo) . '" style="width:100%"></td>';
    echo '</tr>';

    echo '<tr>';
    $facebook = get_post_meta($post->ID, '_facebook', true);
    $twitter = get_post_meta($post->ID, '_twitter', true);
    echo '<td width="10%" style="text-align:right;"><label for="facebook">Facebook :</label></td>';
    echo '<td width="40%"><input type="text" id="facebook" name="facebook" value="' . esc_attr($facebook) . '" style="width:100%"></td>';
    echo '<td width="10%" style="text-align:right;"><label for="twitter">twitter :</label></td>';
    echo '<td width="40%"><input type="text" id="twitter" name="twitter" value="' . esc_attr($twitter) . '" style="width:100%"></td>';
    echo '</tr>';

    echo '<tr>';
    $linkedin = get_post_meta($post->ID, '_linkedin', true);
    $instagram = get_post_meta($post->ID, '_instagram', true);
    echo '<td width="10%" style="text-align:right;"><label for="linkedin">Linkedin :</label></td>';
    echo '<td width="40%"><input type="text" id="linkedin" name="linkedin" value="' . esc_attr($linkedin) . '" style="width:100%"></td>';
    echo '<td width="10%" style="text-align:right;"><label for="instagram">Instagram :</label></td>';
    echo '<td width="40%"><input type="text" id="instagram" name="instagram" value="' . esc_attr($instagram) . '" style="width:100%"></td>';
    echo '</tr>';

    echo '<tr>';
    $youtube = get_post_meta($post->ID, '_youtube', true);
    $skype = get_post_meta($post->ID, '_skype', true);
    echo '<td width="10%" style="text-align:right;"><label for="youtube">YouTube :</label></td>';
    echo '<td width="40%"><input type="text" id="youtube" name="youtube" value="' . esc_attr($youtube) . '" style="width:100%"></td>';
    echo '<td width="10%" style="text-align:right;"><label for="skype">Pinterest :</label></td>';
    echo '<td width="40%"><input type="text" id="skype" name="skype" value="' . esc_attr($skype) . '" style="width:100%"></td>';
    echo '</tr>';

    echo '<tr>';
    $times = get_post_meta($post->ID, '_time', true);
    echo '<td width="10%" style="text-align:right;"><label for="time">Time :</label></td>';
    echo '<td colspan="3" width="90%"><input type="text" id="time" name="time" value="' . esc_attr($times) . '" style="width:100%"></td>';
    echo '</tr>';
    echo '</tbody></table>';
}

// Save Contact Details in Database
function cd_custom_save_meta_box($post_id)
{
    if (isset($_POST['typeone'])) {
        $typeone = sanitize_text_field($_POST['typeone']);
        update_post_meta($post_id, '_typeone', $typeone);
    }
    if (isset($_POST['typetwo'])) {
        $typetwo = sanitize_text_field($_POST['typetwo']);
        update_post_meta($post_id, '_typetwo', $typetwo);
    }
    if (isset($_POST['addressone'])) {
        $addressone = sanitize_text_field($_POST['addressone']);
        update_post_meta($post_id, '_addressone', $addressone);
    }
    if (isset($_POST['addresstwo'])) {
        $addresstwo = sanitize_text_field($_POST['addresstwo']);
        update_post_meta($post_id, '_addresstwo', $addresstwo);
    }
    if (isset($_POST['phoneone'])) {
        $phoneone = sanitize_text_field($_POST['phoneone']);
        update_post_meta($post_id, '_phoneone', $phoneone);
    }
    if (isset($_POST['phonetwo'])) {
        $phonetwo = sanitize_text_field($_POST['phonetwo']);
        update_post_meta($post_id, '_phonetwo', $phonetwo);
    }
    if (isset($_POST['emailone'])) {
        $emailone = sanitize_text_field($_POST['emailone']);
        update_post_meta($post_id, '_emailone', $emailone);
    }
    if (isset($_POST['emailtwo'])) {
        $emailtwo = sanitize_text_field($_POST['emailtwo']);
        update_post_meta($post_id, '_emailtwo', $emailtwo);
    }
    if (isset($_POST['facebook'])) {
        $facebook = sanitize_text_field($_POST['facebook']);
        update_post_meta($post_id, '_facebook', $facebook);
    }
    if (isset($_POST['twitter'])) {
        $twitter = sanitize_text_field($_POST['twitter']);
        update_post_meta($post_id, '_twitter', $twitter);
    }
    if (isset($_POST['linkedin'])) {
        $linkedin = sanitize_text_field($_POST['linkedin']);
        update_post_meta($post_id, '_linkedin', $linkedin);
    }
    if (isset($_POST['instagram'])) {
        $instagram = sanitize_text_field($_POST['instagram']);
        update_post_meta($post_id, '_instagram', $instagram);
    }
    if (isset($_POST['youtube'])) {
        $youtube = sanitize_text_field($_POST['youtube']);
        update_post_meta($post_id, '_youtube', $youtube);
    }
    if (isset($_POST['skype'])) {
        $skype = sanitize_text_field($_POST['skype']);
        update_post_meta($post_id, '_skype', $skype);
    }
    if (isset($_POST['time'])) {
        $time = sanitize_text_field($_POST['time']);
        update_post_meta($post_id, '_time', $time);
    }
}
add_action('save_post', 'cd_custom_save_meta_box');

// Phone 1 Shortcode
function phone_one_shortcode()
{
    $post_id = 170;
    $meta_key = '_phoneone';
    $meta_value = get_post_meta($post_id, $meta_key, true);
    return $meta_value;
}
add_shortcode('phone_one', 'phone_one_shortcode');

// Phone 2 Shortcode
function phone_two_shortcode()
{
    $post_id = 170;
    $meta_key = '_phonetwo';
    $meta_value = get_post_meta($post_id, $meta_key, true);
    return $meta_value;
}
add_shortcode('phone_two', 'phone_two_shortcode');

// Email 1 Shortcode
function email_one_shortcode()
{
    $post_id = 170;
    $meta_key = '_emailone';
    $meta_value = get_post_meta($post_id, $meta_key, true);
    return $meta_value;
}
add_shortcode('email_one', 'email_one_shortcode');

// Email 2 Shortcode
function email_two_shortcode()
{
    $post_id = 170;
    $meta_key = '_emailtwo';
    $meta_value = get_post_meta($post_id, $meta_key, true);
    return $meta_value;
}
add_shortcode('email_two', 'email_two_shortcode');

// Type 1 Shortcode
function type_one_shortcode()
{
    $post_id = 170;
    $meta_key = '_typeone';
    $meta_value = get_post_meta($post_id, $meta_key, true);
    return $meta_value;
}
add_shortcode('type_one', 'type_one_shortcode');

// Address 1 Shortcode
function address_one_shortcode()
{
    $post_id = 170;
    $meta_key = '_addressone';
    $meta_value = get_post_meta($post_id, $meta_key, true);
    return $meta_value;
}
add_shortcode('address_one', 'address_one_shortcode');

// Type 2 Shortcode
function type_two_shortcode()
{
    $post_id = 170;
    $meta_key = '_typetwo';
    $meta_value = get_post_meta($post_id, $meta_key, true);
    return $meta_value;
}
add_shortcode('type_two', 'type_two_shortcode');

// Address 2 Shortcode
function address_two_shortcode()
{
    $post_id = 170;
    $meta_key = '_addresstwo';
    $meta_value = get_post_meta($post_id, $meta_key, true);
    return $meta_value;
}
add_shortcode('address_two', 'address_two_shortcode');

// Latest Updates Post Type //
function latestupdates_details()
{
    $labels = array(
        'name' => 'Latest Updates',
        'singular_name' => 'Latest Updates',
        'add_new' => 'Add Announcement',
        'add_new_item' => 'Add Announcement',
        'edit_item' => 'Edit Announcement',
        'new_item' => 'New Announcement',
        'all_items' => 'All Latest Updates',
        'view_item' => 'View Latest Updates',
        'search_items' => 'Search Latest Updates',
        'not_found' =>  'No Latest Updates Found',
        'not_found_in_trash' => 'No Latest Updates found in Trash',
        'parent_item_colon' => '',
        'menu_name' => 'Latest Updates',
    );

    // register post type
    $args = array(
        'labels' => $labels,
        'public' => false,
        'exclude_from_search' => true,
        'has_archive' => true,
        'show_ui' => true,
        'show_in_admin_bar' => true,
        'show_in_nav_menus' => true,
        'capability_type' => 'post',
        'map_meta_cap' => true,
        'hierarchical' => false,
        'rewrite' => array('slug' => 'latestupdates'),
        'query_var' => true,
        'menu_icon' => 'dashicons-bell',
        'menu_position' => 24,
        'supports' => array('title', 'editor', 'page-attributes')
    );
    register_post_type('latestupdates', $args);
}
add_action('init', 'latestupdates_details');

// Latest Updates Shortcode
function latest_updates()
{
    $args = array(
        'post_type'      => 'latestupdates',
        'posts_per_page' => -1,
        'orderby'   => 'date',
        'order'   => 'desc',
    );
    $announcment = '<div class="ss-latest-marq-sec"><div><h5>Latest Updates</h5></div><div class="scroll_text"><ul class="ss-latest-update"><marquee direction="left" behavior="scroll" scrollamount="5" onmouseover="this.stop();" onmouseout="this.start();">';
    $query = new WP_Query($args);
    $i = 1;
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $date = get_the_date();
            $desc = get_the_content();
            $announcment .= '<li>'.$desc.'</li>';
            $i++;
        }
    }
    $announcment .= '</marquee></ul></div></div>';
    return $announcment;
    wp_reset_postdata();
}
add_shortcode('latest_updates', 'latest_updates');

// Homepage Main Slider Post Type //
function mainslider_details()
{
    $labels = array(
        'name' => 'Main Slider',
        'singular_name' => 'Main Slider',
        'add_new' => 'Add Slide',
        'add_new_item' => 'Add Slide',
        'edit_item' => 'Edit Slide',
        'new_item' => 'New Slide',
        'all_items' => 'All Slides',
        'view_item' => 'View Slides',
        'search_items' => 'Search Slide',
        'not_found' =>  'No Slide Found',
        'not_found_in_trash' => 'No Slide found in Trash',
        'parent_item_colon' => '',
        'menu_name' => 'Main Slider',
    );

    // register post type
    $args = array(
        'labels' => $labels,
        'public' => false,
        'exclude_from_search' => true,
        'has_archive' => true,
        'show_ui' => true,
        'show_in_admin_bar' => true,
        'show_in_nav_menus' => true,
        'capability_type' => 'post',
        'map_meta_cap' => true,
        'hierarchical' => false,
        'rewrite' => array('slug' => 'mainslider'),
        'query_var' => true,
        'menu_icon' => 'dashicons-images-alt',
        'menu_position' => 23,
        'supports' => array('title', 'thumbnail', 'page-attributes')
    );
    register_post_type('mainslider', $args);
}
add_action('init', 'mainslider_details');

// Homepage Slider Shortcode
function home_slider()
{
    $args = array(
        'post_type'      => 'mainslider',
        'posts_per_page' => 10,
        'orderby'   => 'menu_order',
        'order'   => 'asc',
    );
    $hslider = '';
	$hlink = '';
    $query = new WP_Query($args);
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $title = get_the_title();
            $img = wp_get_attachment_url(get_post_thumbnail_id(get_the_ID()), 'Large');
			$mobslider = get_field('home_slider', get_the_ID());
			$bannerlink = get_field('banner_link', get_the_ID());
			if (!empty($bannerlink)) {
				$hlink = ' href="' . esc_url($bannerlink) . '"';
			}
			else{
				$hlink = '';
			}
            $hslider .= '<a class="item" '.$hlink.'>';
			$hslider .= '<img class="desk-view" fetchpriority="high" src="' . $img . '" alt="' . $title . '" loading="lazy">';
			if (!empty($mobslider)) {
    			$hslider .= '<img class="mob-view" src="' . $mobslider . '" alt="' . $title . '" loading="lazy">';
			}
			$hslider .= '</a>';
        }
    }
    return $hslider;
    wp_reset_postdata();
}
add_shortcode('home_slider', 'home_slider');

// Stock Text Change
function change_stock_text( $text, $product ) {
	global $product;

	if ( gettype($product) == 'object' ) {
    $stock_quantity = $product->get_stock_quantity() ? $product->get_stock_quantity() : 1;
    
	if (is_product()) {
		if($stock_quantity < 1) {
			$stock_quantity = rand(1,10);
		}
		$seats = "Only <span>".$stock_quantity."</span> Left!";
		if ( $product->is_in_stock() ) {
			$text = $seats;
		}
		return $text;
	}
}
}
//add_filter( 'woocommerce_get_availability_text', 'change_stock_text', 10, 2 );



add_filter( 'woocommerce_product_tabs', 'add_objective_tab' );
function add_objective_tab($tabs) {
	$objective_en = get_field('objective_en');
	$objective_hi = get_field('objective_hi');
	$objective_ur = get_field('objective_ur');
	$objective_pu = get_field('objective_pu');
	$objective_sk = get_field('objective_sk');
	$objective_bg = get_field('objective_bg');
	
	if($objective_en || $objective_hi || $objective_ur || $objective_pu || $objective_sk || $objective_bg) {
		$tabs['objective_tab'] = array(
			'title'     => __( 'Objectives', 'woocommerce' ),
			'priority'  => 19,
			'callback'  => 'obj_tab_content'
		);
	}
    return $tabs;
}
function obj_tab_content() {
	global $product;
	
	$objective_en = get_field('objective_en');
	$objective_hi = get_field('objective_hi');
	$objective_ur = get_field('objective_ur');
	$objective_pu = get_field('objective_pu');
	$objective_sk = get_field('objective_sk');
	$objective_bg = get_field('objective_bg');

	echo '<h2 class="woocommerce-Reviews-title">Objectives</h2>';
	if($objective_en !='') {
		echo $objective_en;
	}
	if($objective_hi !='') {
		echo $objective_hi;
	}
	if($objective_ur !='') {
		echo $objective_ur;
	}
	if($objective_pu !='') {
		echo $objective_pu;
	}
	if($objective_sk !='') {
		echo $objective_sk;
	}
	if($objective_bg !='') {
		echo $objective_bg;
	}
	
	
}

add_filter('woocommerce_product_tabs', 'add_dfd_tab');
function add_dfd_tab($tabs)
{
    global $product;
    if (has_term(array('ignou-projects'), 'product_cat', $product->get_id())) {
        $tabs['dfd_tab'] = array(
            'title'     => __('Download Files Details', 'woocommerce'),
            'priority'  => 26,
            'callback'  => 'dfd_tab_content'
        );
    }
    return $tabs;
}
function dfd_tab_content()
{
    
    echo '<h2 class="woocommerce-Reviews-title">Download Files Details</h2><p>Here are the files that you can download for this Project.</p>';
    echo '<table class="additional_table">
	 		<tr>
				<td>Pages</td>
                <td>:</td>
                <td>';
                global $product;
				$pages_english = get_field('pages_english', $product->get_id());
				$pages_hindi = get_field('pages_hindi', $product->get_id());
				$pages_urdu = get_field('pages_urdu', $product->get_id());
				$pages_punjabi = get_field('pages_punjabi', $product->get_id());
				$pages_sanskrit = get_field('pages_sanskrit', $product->get_id());
				$pages_bengali = get_field('pages_bengali', $product->get_id());
				
				$synopsis_english = get_field('synopsis_pages_en', $product->get_id());
				$synopsis_hindi = get_field('synopsis_pages_hi', $product->get_id());
				$synopsis_urdu = get_field('synopsis_pages_ur', $product->get_id());
				$synopsis_punjabi = get_field('synopsis_pages_pb', $product->get_id());
				$synopsis_sanskrit = get_field('synopsis_pages_sk', $product->get_id());
				$synopsis_bengali = get_field('synopsis_pages_bg', $product->get_id());
	
				$project_synopsis_en = get_field('project_synopsis_en', $product->get_id());
				$project_synopsis_hi = get_field('project_synopsis_hi', $product->get_id());
				$project_synopsis_ur = get_field('project_synopsis_ur', $product->get_id());
				$project_synopsis_pb = get_field('project_synopsis_pb', $product->get_id());
				$project_synopsis_sk = get_field('project_synopsis_sk', $product->get_id());
				$project_synopsis_bg = get_field('project_synopsis_bg', $product->get_id());
				
                if ( has_term( array( 'ignou-projects' ), 'product_cat', $product->get_id() ) ) {
					if($pages_english !='') {
						echo 'Report ' . $pages_english; if($project_synopsis_en=="1"){ echo ', Synopsis ' . $synopsis_english; }
					}
					if($pages_hindi !='') {
						echo 'Report ' . $pages_hindi; if($project_synopsis_hi=="1"){ echo ', Synopsis ' . $synopsis_hindi; }
					}
					if($pages_urdu !='') {
						echo 'Report ' . $pages_urdu; if($project_synopsis_ur=="1"){ echo ', Synopsis ' . $synopsis_urdu; }
					}
					if($pages_punjabi !='') {
						echo 'Report ' . $pages_punjabi; if($project_synopsis_pb=="1"){ echo ', Synopsis ' . $synopsis_punjabi; }
					}	
					if($pages_sanskrit !='') {
						echo 'Report ' . $pages_sanskrit; if($project_synopsis_sk=="1"){ echo ', Synopsis ' . $synopsis_sanskrit; }
					}
					if($pages_bengali !='') {
						echo 'Report ' . $pages_bengali; if($project_synopsis_bg=="1"){ echo ', Synopsis ' . $synopsis_bengali; }
					}
				}
                echo '</td>
			</tr>
            <tr>
				<td>Size</td>
                <td>:</td>
                <td class="fileformat">';
                
					$downloads = $product->get_files();
					$formats = '';

					foreach( $downloads as $key => $each_download ) {
						// Get the file URL
						$file_url = $each_download['file'];

						// Get the file extension
						$info = pathinfo($file_url);
						$ext = $info['extension'];

						// Convert the URL to the file path
						$file_path = str_replace(home_url('/'), ABSPATH, $file_url);

						if (file_exists($file_path)) {
							$size = filesize($file_path);
							$size_human_readable = size_format($size, 2);
							$formats .= $size_human_readable . ', <span>' . $ext . "</span> Format<br>";
						}
					}

					echo $formats;
                echo '</td>
			</tr>
            </table>';
}


//add_filter('woocommerce_product_tabs', 'add_ywg_tab');
function add_ywg_tab($tabs)
{
	global $product;
    $ptitle_en = get_field('project_full_name_en', $product->get_id());
    $ptitle_hi = get_field('project_full_name_hi', $product->get_id());
    $ptitle_ur = get_field('project_full_name_ur', $product->get_id());
    $ptitle_pb = get_field('project_full_name_pb', $product->get_id());
    $ptitle_sk = get_field('project_full_name_sk', $product->get_id());
    $ptitle_bg = get_field('project_full_name_bg', $product->get_id());
	if (has_term(array('ignou-projects'), 'product_cat', $product->get_id())) {
		if ($ptitle_en || $ptitle_hi || $ptitle_ur || $ptitle_pb || $ptitle_sk || $ptitle_bg) {
			$tabs['ywg_tab'] = array(
				'title'     => __('You Will Get', 'woocommerce'),
				'priority'  => 25,
				'callback'  => 'ywg_tab_content'
			);
		}
		return $tabs;
	}
}
function ywg_tab_content()
{
    global $product;
    $btitle = get_the_title();
    $ptitle_en = get_field('project_full_name_en', $product->get_id());
    $ptitle_hi = get_field('project_full_name_hi', $product->get_id());
    $ptitle_ur = get_field('project_full_name_ur', $product->get_id());
    $ptitle_pb = get_field('project_full_name_pb', $product->get_id());
    $ptitle_sk = get_field('project_full_name_sk', $product->get_id());
    $ptitle_bg = get_field('project_full_name_bg', $product->get_id());
	if (has_term(array('ignou-projects'), 'product_cat', $product->get_id())) {
	echo '<h2 class="woocommerce-Reviews-title">You Will Get</h2>';
    echo '<table class="additional_table">
	 		<tr>
				<td>You Get</td>
				<td>:</td>
				<td>Report Only</td>
			</tr>
            <tr>
				<td>Project Report Ref. Material for</td>
				<td>:</td>';
                if (has_term(array('ignou-projects'), 'product_cat', $product->get_id())) {
                    if ($ptitle_en != '') {
                        echo '<td>' . $ptitle_en . '</td>';
                    }
                    if ($ptitle_hi != '') {
                        echo '<td>' . $ptitle_hi . '</td>';
                    }
                    if ($ptitle_ur != '') {
                        echo '<td>' . $ptitle_ur . '</td>';
                    }
                    if ($ptitle_pb != '') {
                        echo '<td>' . $ptitle_pb . '</td>';
                    }
                    if ($ptitle_sk != '') {
                        echo '<td>' . $ptitle_sk . '</td>';
                    }
                    if ($ptitle_bg != '') {
                        echo '<td>' . $ptitle_bg . '</td>';
                    }
                } else {
                    echo '<td>' . $btitle . '</td>';
                }
        echo    '</tr></table>';
	}
}
add_filter('woocommerce_product_tabs', 'add_resources_tab');
function add_resources_tab($tabs)
{
    global $product;
    if (has_term(array('ignou-projects'), 'product_cat', $product->get_id())) {
        $tabs['resources_tab'] = array(
            'title'     => __('Resources', 'woocommerce'),
            'priority'  => 27,
            'callback'  => 'resources_tab_content'
        );
    }
    return $tabs;
}
function resources_tab_content()
{
    
    echo '<h2 class="woocommerce-Reviews-title">Resources</h2>';
    echo '<table class="additional_table">
	 		<tr>
				<td><a href="https://projects.ignou.ac.in/PROJECTJUN22/UploadProjectSynopsisReport.aspx" target="_blank">IGNOU Project Submission Link</a></td>
			</tr>
            <tr>
				<td><a href="https://youtu.be/R14_V4AbXtQ" target="_blank">How To Select Guide</a></td>
			</tr>
            <tr>
				<td><a href="https://youtu.be/wBUAnIwnYP8" target="_blank">How To Place An order For Readymade Projects</a></td>
			</tr>
            <tr>
				<td><a href="https://youtu.be/tlFPXTH4NhU" target="_blank">How To Place An Order For Customized Projects</a></td>
			</tr>
            <tr>
				<td><a href="https://youtu.be/DNo39VLDyiM" target="_blank">Top Reasons For Your Synopsis Rejection | Synopsis Rejection से कैसे बचें?</a></td>
			</tr>
            <tr>
				<td><a href="https://youtu.be/iwbkD7I37Vc" target="_blank">How to Submit Your IGNOU Project Online</a></td>
			</tr>
            </table>';
}
add_filter('woocommerce_product_tabs', 'add_downloads_tab');
function add_downloads_tab($tabs)
{
    global $product;
    if (has_term(array('ignou-projects'), 'product_cat', $product->get_id())) {
        $tabs['downloads_tab'] = array(
            'title'     => __('Downloads', 'woocommerce'),
            'priority'  => 28,
            'callback'  => 'downloads_tab_content'
        );
    }
    return $tabs;
}
function downloads_tab_content()
{
    echo '<h2 class="woocommerce-Reviews-title">Downloads</h2><p>Kindly Download Program Guide by University</p>';
    echo '<table class="additional_table">
	 		<tr>
				<td><a href="http://www.ignou.ac.in/ignou/studentzone/downloads/3" target="_blank">Program Guide From IGNOU</a></td>
			</tr>
            <tr>
				<td><a href="https://drive.google.com/file/d/1kwYX1tXLFt0eU63g_avwibJ2yvfkJ5cs/view?usp=sharing" target="_blank">Sample Synopsis</a></td>
			</tr>
            <tr>
				<td><a href="https://drive.google.com/file/d/1pAiWwkdyrN1Jy8mRc1VrF9NIxwqM3ktY/view?usp=sharing" target="_blank">Sample Project</a></td>
			</tr>
            </table>';
}

// Add Previous Year Solved Question Papers Included tab to single product page
function add_pyqp_product_tab( $tabs ) {
	$eqp = get_field('english_question_paper');
	$hqp = get_field('hindi_question_paper');
	$uqp = get_field('urdu_question_paper');
	$pqp = get_field('punjabi_question_paper');
	$bqp = get_field('bangali_question_paper');
	$sqp = get_field('sanskrit_question_paper');
	if ($eqp || $hqp || $uqp || $pqp || $bqp || $sqp) {
		$tabs['pysqp_tab'] = array(
			'title'     => __( 'Previous Year Solved Question Papers Included', 'woocommerce' ),
			'priority'  => 21,
			'callback'  => 'pyqp_tab_content'
		);
	}
    return $tabs;
}
add_filter( 'woocommerce_product_tabs', 'add_pyqp_product_tab' );
function pyqp_tab_content() {
	global $product;
	
	$eqp = get_field('english_question_paper');
	$hqp = get_field('hindi_question_paper');
	$uqp = get_field('urdu_question_paper');
	$pqp = get_field('punjabi_question_paper');
	$bqp = get_field('bangali_question_paper');
	$sqp = get_field('sanskrit_question_paper');
	
	$question_papers = [
    'english_question_paper' => $eqp,
    'hindi_question_paper' => $hqp,
    'urdu_question_paper' => $uqp,
    'punjabi_question_paper' => $pqp,
    'bangali_question_paper' => $bqp,
    'sanskrit_question_paper' => $sqp
];

$non_empty_count = 0;

foreach ($question_papers as $qp) {
    if (!empty($qp)) {
        $non_empty_count++;
    }
}
	if ( has_term( array( 'ignou-cbcs-help-books', 'ignou-help-books' ), 'product_cat', $product->get_id() ) ) {
		echo '<h2 class="woocommerce-Reviews-title">Previous Year Solved Question Papers Included
</h2>';
	}
	if ( has_term( array( 'ignou-solved-assignments', 'ignou-cbcs-solved-assignments' ), 'product_cat', $product->get_id() ) ) {
		echo '<h2 class="woocommerce-Reviews-title">PLEASE MATCH YOUR ASSIGNMENT QUESTIONS ACCORDING TO YOUR SESSION
</h2>';
	}
	
	
	 echo '<div class="row">';
	$col = ($non_empty_count > 1) ? '6' : '12';

foreach ($question_papers as $key => $qp) {
    if (!empty($qp)) {
        echo '<div class="col-sm-'.$col.'">'.$qp.'</div>';
    }
}
// 	 	if($eqp !='') {
// 			if($eqp !='' && $hqp=='' && $uqp=='' && $pqp=='' && $bqp=='' && $sqp=='') {
// 				$col = '12';
// 			}
// 			else {
// 				$col = '6';
// 			}
// 			echo '<div class="col-sm-'.$col.'">'.$eqp.'</div>';
// 		}
// 		if($hqp !='') {
// 			if($eqp=='' && $hqp !='' && $uqp=='' && $pqp=='' && $bqp=='' && $sqp=='') {
// 				$col = '12';
// 			}
// 			else {
// 				$col = '6';
// 			}
// 			echo '<div class="col-sm-6">'.$hqp.'</div>';
// 		}
// 		if($uqp !='') {
// 			echo '<div class="col-sm-6">'.$uqp.'</div>';
// 		}
// 		if($pqp !='') {
// 			echo '<div class="col-sm-6">'.$pqp.'</div>';
// 		}
// 		if($bqp !='') {
// 			echo '<div class="col-sm-6">'.$bqp.'</div>';
// 		}
// 		if($sqp !='') {
// 			echo '<div class="col-sm-6">'.$sqp.'</div>';
// 		}
	  echo '</div>';
}

// Add Book Details tab to single product page
function add_bd_product_tab( $tabs ) {
	global $product;
	$tabname = '';
	if ( has_term( array( 'ignou-cbcs-help-books', 'ignou-help-books' ), 'product_cat', $product->get_id() ) ) {
		$tabname = 'Book Details';
	}
	if ( has_term( array( 'ignou-solved-assignments', 'ignou-cbcs-solved-assignments' ), 'product_cat', $product->get_id() ) ) {
		$tabname = 'Assignments Details';
	}
	if ( has_term( array( 'ignou-projects' ), 'product_cat', $product->get_id() ) ) {
		$tabname = 'Projects Details';
	}
	if ( ! has_term( array( 'ignou-combos' ), 'product_cat', $product->get_id() ) ) {
		$tabs['bd_tab'] = array(
			'title'     => __( $tabname, 'woocommerce' ),
			'priority'  => 22,
			'callback'  => 'bd_tab_content'
		);
	}
    return $tabs;
}
add_filter( 'woocommerce_product_tabs', 'add_bd_product_tab' );
function bd_tab_content() {
	global $product;
	$current_variation = '';
	$current_pages = 0;
	$pages = 0;
	if ( $product->is_type( 'variable' ) ) {
    $current_variation = $product->get_available_variations();
	
	}
	
	
	$un = get_field('university_name');
	$btitle = get_the_title();
	
	$ptitle_en = get_field('project_full_name_en', $product->get_id());
	$ptitle_hi = get_field('project_full_name_hi', $product->get_id());
	$ptitle_ur = get_field('project_full_name_ur', $product->get_id());
	$ptitle_pb = get_field('project_full_name_pb', $product->get_id());
	$ptitle_sk = get_field('project_full_name_sk', $product->get_id());
	$ptitle_bg = get_field('project_full_name_bg', $product->get_id());
	
	$lng = get_field('languages_name');
	if ( !empty($lng) && is_array($lng) ) {
		$lngs = implode( ', ', $lng );
	}
	$code = get_the_terms( $product->get_id(), 'code' );
	$subjects = get_the_terms( $product->get_id(), 'subject' );
	$cc = get_the_terms( $product->get_id(), 'course-category' );
	
	
	$isbn_english = get_field('isbn_english', $product->get_id());
	$isbn_hindi = get_field('isbn_hindi', $product->get_id());
	$isbn_urdu = get_field('isbn_urdu', $product->get_id());
	$isbn_punjabi = get_field('isbn_punjabi', $product->get_id());
	$isbn_sanskrit = get_field('isbn_sanskrit', $product->get_id());
	$isbn_bengali = get_field('isbn_bengali', $product->get_id());

	$pages_english = get_field('pages_english', $product->get_id());
	$pages_hindi = get_field('pages_hindi', $product->get_id());
	$pages_urdu = get_field('pages_urdu', $product->get_id());
	$pages_punjabi = get_field('pages_punjabi', $product->get_id());
	$pages_sanskrit = get_field('pages_sanskrit', $product->get_id());
	$pages_bengali = get_field('pages_bengali', $product->get_id());
	
	$project_synopsis_en = get_field('project_synopsis_en', $product->get_id());
	$project_synopsis_hi = get_field('project_synopsis_hi', $product->get_id());
	$project_synopsis_ur = get_field('project_synopsis_ur', $product->get_id());
	$project_synopsis_pb = get_field('project_synopsis_pb', $product->get_id());
	$project_synopsis_sk = get_field('project_synopsis_sk', $product->get_id());
	$project_synopsis_bg = get_field('project_synopsis_bg', $product->get_id());
	
	$synopsis_english = get_field('synopsis_pages_en', $product->get_id());
	$synopsis_hindi = get_field('synopsis_pages_hi', $product->get_id());
	$synopsis_urdu = get_field('synopsis_pages_ur', $product->get_id());
	$synopsis_punjabi = get_field('synopsis_pages_pb', $product->get_id());
	$synopsis_sanskrit = get_field('synopsis_pages_sk', $product->get_id());
	$synopsis_bengali = get_field('synopsis_pages_bg', $product->get_id());
	$code_name = '';
	if ( $code && ! is_wp_error( $code ) ) {
					foreach ( $code as $codes ) {
						$code_name = $codes->name;
					}
		}
	$tabname = '';
	if ( has_term( array( 'ignou-cbcs-help-books', 'ignou-help-books' ), 'product_cat', $product->get_id() ) ) {
		$tabname = 'About '.$code_name.' Help Book Latest Edition';
	}
	if ( has_term( array( 'ignou-solved-assignments', 'ignou-cbcs-solved-assignments' ), 'product_cat', $product->get_id() ) ) {
		$tabname = ''.$code_name.' Assignments Details';
	}
	if ( has_term( array( 'ignou-projects' ), 'product_cat', $product->get_id() ) ) {
		$tabname = ''.$code_name.' Projects Details';
	}
	
	if ( ! has_term( array( 'ignou-combos' ), 'product_cat', $product->get_id() ) ) {
	 echo '<h2 class="woocommerce-Reviews-title">'.$tabname.'</h2>';
	 echo '<table class="additional_table">
	 		<tr>
				<td>University</td>
				<td>:</td>
				<td>'.$un.'</td>
			</tr>
			<tr>
				<td>Title</td>
				<td>:</td>';
				if ( has_term( array( 'ignou-projects' ), 'product_cat', $product->get_id() ) ) {
					if($ptitle_en != ''){
						echo '<td>'.$ptitle_en.'</td>';
					}
					if($ptitle_hi != ''){
						echo '<td>'.$ptitle_hi.'</td>';
					}
					if($ptitle_ur != ''){
						echo '<td>'.$ptitle_ur.'</td>';
					}
					if($ptitle_pb != ''){
						echo '<td>'.$ptitle_pb.'</td>';
					}
					if($ptitle_sk != ''){
						echo '<td>'.$ptitle_sk.'</td>';
					}
					if($ptitle_bg != ''){
						echo '<td>'.$ptitle_bg.'</td>';
					}
				}
				else {
					echo '<td>'.$btitle.'</td>';
				}

			
			echo '</tr>
			<tr>
				<td>Language(s)</td>
				<td>:</td>
				<td>'.$lngs.'</td>
			</tr>
			<tr>
				<td>Code</td>
				<td>:</td>
				<td>';
				if ( $code && ! is_wp_error( $code ) ) {
					foreach ( $code as $codes ) {
						$code_name = $codes->name;
						echo $code_name;
					}
				}
				echo '</td>
			</tr>
			<tr>
				<td>Degree</td>
				<td>:</td>
				<td>';
				global $post;

				// Get the product categories of the current product
				$product_categories = get_the_terms($post->ID, 'product_cat');

				if ($product_categories && !is_wp_error($product_categories)) {
					echo '<div class="product-subcategories">';
					foreach ($product_categories as $product_category) {
						// Get subcategories of the current category
						$args = array(
							'taxonomy'   => 'product_cat',
							'parent'     => $product_category->term_id,
							'hide_empty' => false,
						);

						$subcategories = get_terms($args);

						if (!empty($subcategories)) {
						$subcategories_links = array();
						foreach ($subcategories as $subcategory) {
							// Check if the subcategory is assigned to the current product
							if (has_term($subcategory->term_id, 'product_cat', $post->ID)) {
								$subcategories_links[] = '<a href="' . get_term_link($subcategory) . '">' . esc_html($subcategory->name) . '</a>';
							}
						}

						if (!empty($subcategories_links)) {
							echo '<ul><li>' . implode('</li><li>', $subcategories_links) . '</li></ul>';
						}
					}
					}
					echo '</div>';
				}    
				echo '</td>
			</tr>
			<tr>
				<td>Subject</td>
				<td>:</td>
				<td>';
				if ( $subjects && ! is_wp_error( $subjects ) ) {
					foreach ( $subjects as $subjects ) {
						$sub_name = $subjects->name;
						echo $sub_name;
					}
				}

				echo '</td>
			</tr>
			<tr>
				<td>Course</td>
				<td>:</td>
				<td>';
				if ( $cc && ! is_wp_error( $cc ) ) {
					foreach ( $cc as $ccc ) {
						$ccc_name = $ccc->name;
						echo $ccc_name;
					}
				}
				echo '</td>
			</tr>';
			if ( has_term( array( 'ignou-projects' ), 'product_cat', $product->get_id() ) ) {
				echo '<td>SKU</td>
				<td>:</td>
				<td>'.$product->get_sku().'</td>';
			}
		else {
			if ( !has_term( array( 'ignou-solved-assignments', 'ignou-cbcs-solved-assignments' ), 'product_cat', $product->get_id() ) ) {
			echo '<tr>
				<td>ISBN</td>
				<td>:</td>
				<td>';
				
				if($isbn_english !='') {
					echo $isbn_english . '(English) ';
				}
				if($isbn_hindi !='') {
					echo $isbn_hindi . '(Hindi) ';
				}
				if($isbn_urdu !='') {
					echo $isbn_urdu . '(Urdu) ';
				}
				if($isbn_punjabi !='') {
					echo $isbn_punjabi . '(Punjabi) ';
				}	
				if($isbn_sanskrit !='') {
					echo $isbn_sanskrit . '(Sanskrit) ';
				}
				if($isbn_bengali !='') {
					echo $isbn_bengali . '(Bengali) ';
				}
				echo '</td>
			</tr>';
			}
		}
		if ( has_term( array( 'ignou-projects' ), 'product_cat', $product->get_id() ) or has_term( array( 'ignou-cbcs-help-books', 'ignou-help-books' ), 'product_cat', $product->get_id() ) ) {
			echo '<tr>
				<td>Pages</td>
				<td>:</td>
				<td>';
				if ( has_term( array( 'ignou-projects' ), 'product_cat', $product->get_id() ) ) {
					if($pages_english !='') {
						echo 'Report ' . $pages_english; if($project_synopsis_en=="1"){ echo ', Synopsis ' . $synopsis_english; }
					}
					if($pages_hindi !='') {
						echo 'Report ' . $pages_hindi; if($project_synopsis_hi=="1"){ echo ', Synopsis ' . $synopsis_hindi; }
					}
					if($pages_urdu !='') {
						echo 'Report ' . $pages_urdu; if($project_synopsis_ur=="1"){ echo ', Synopsis ' . $synopsis_urdu; }
					}
					if($pages_punjabi !='') {
						echo 'Report ' . $pages_punjabi; if($project_synopsis_pb=="1"){ echo ', Synopsis ' . $synopsis_punjabi; }
					}	
					if($pages_sanskrit !='') {
						echo 'Report ' . $pages_sanskrit; if($project_synopsis_sk=="1"){ echo ', Synopsis ' . $synopsis_sanskrit; }
					}
					if($pages_bengali !='') {
						echo 'Report ' . $pages_bengali; if($project_synopsis_bg=="1"){ echo ', Synopsis ' . $synopsis_bengali; }
					}
				}
				if ( has_term( array( 'ignou-cbcs-help-books', 'ignou-help-books' ), 'product_cat', $product->get_id() ) ) {
					if($pages_english !='') {
						echo $pages_english . '(English) ';
					}
					if($pages_hindi !='') {
						echo $pages_hindi . '(Hindi) ';
					}
					if($pages_urdu !='') {
						echo $pages_urdu . '(Urdu) ';
					}
					if($pages_punjabi !='') {
						echo $pages_punjabi . '(Punjabi) ';
					}	
					if($pages_sanskrit !='') {
						echo $pages_sanskrit . '(Sanskrit) ';
					}
					if($pages_bengali !='') {
						echo $pages_bengali . '(Bengali) ';
					}
				}
				echo '</td>
			</tr>';
		}
		if ( has_term( array( 'ignou-projects' ), 'product_cat', $product->get_id() ) ) {
			echo '<tr>
				<td>Size</td>
				<td>:</td>
				<td class="fileformat">';
					global $product;
					$downloads = $product->get_files();
					$formats = '';

					foreach( $downloads as $key => $each_download ) {
						// Get the file URL
						$file_url = $each_download['file'];

						// Get the file extension
						$info = pathinfo($file_url);
						$ext = $info['extension'];

						// Convert the URL to the file path
						$file_path = str_replace(home_url('/'), ABSPATH, $file_url);

						if (file_exists($file_path)) {
							$size = filesize($file_path);
							$size_human_readable = size_format($size, 2);
							$formats .= $size_human_readable . ', <span>' . $ext . "</span> Format<br>";
						}
					}

					echo $formats;

				echo '</td></tr>';
			
		}
		else {
			if ( !has_term( array( 'ignou-solved-assignments', 'ignou-cbcs-solved-assignments' ), 'product_cat', $product->get_id() ) ) {
			echo '<tr>
				<td>Weight</td>
				<td>:</td>
				<td>';
				// Check if the product is a variable product
				if ($product->is_type('variable')) {
				// For variable products, get the variations
				$available_variations = $product->get_available_variations();

				foreach ($available_variations as $variation) {
					$variation_obj = new WC_Product_Variation($variation['variation_id']);
					$variation_weight = $variation_obj->get_weight();
					$attributes = $variation_obj->get_attributes();

					// Construct readable variation name without "Medium"
					$variation_name_parts = array();
					foreach ($attributes as $attribute => $value) {
						// Get the attribute name
						$taxonomy = str_replace('attribute_', '', $attribute);
						$term = get_term_by('slug', $value, $taxonomy);
						if ($term && !is_wp_error($term)) {
							$name = str_replace('Medium', '', $term->name);
							$variation_name_parts[] = trim($name);
						} else {
							$name = str_replace('Medium', '', ucfirst($value));
							$variation_name_parts[] = trim($name); // Fallback to slug if term not found
						}
					}
					$variation_name = implode(", ", $variation_name_parts);

					if ($variation_weight) {
						echo $variation_weight . "" . get_option('woocommerce_weight_unit') . " (" .$variation_name. ") ";
					} else {
						echo "No weight found for this product";
					}
				}
			}
			else {
					// For simple products, get the weight directly
					$product_weight = $product->get_weight();
					$product_name = $product->get_name();

					if ($product_weight) {
						echo $product_weight . "" . get_option('woocommerce_weight_unit');
					} else {
						echo "No weight found for this product";
					}
				}
				echo '</td>
			</tr>
			<tr>
				<td>Dimensions</td>
				<td>:</td>
				<td>';
				// Check if the product is a variable product
				if ( $product->is_type( 'variable' ) ) {
					// Get available variations
					$available_variations = $product->get_available_variations();

					// Get the first variation's ID
					$first_variation_id = $available_variations[0]['variation_id'];

					// Get the first variation product object
					$variation_product = wc_get_product( $first_variation_id );

					// Get dimensions of the first variation
					$length = $variation_product->get_length();
					$width = $variation_product->get_width();
					$height = $variation_product->get_height();
				} else {
					// Get dimensions of the simple product
					$length = $product->get_length();
					$width = $product->get_width();
					$height = $product->get_height();
				}

				// Check if dimensions exist and echo them
				if ( $length || $width || $height ) {
					if ( $length ) echo '(L) ' . $length . '' . get_option( 'woocommerce_dimension_unit' ) . ', ';
					if ( $width ) echo '(W) ' . $width . '' . get_option( 'woocommerce_dimension_unit' ) . ', ';
					if ( $height ) echo '(H) ' . $height . '' . get_option( 'woocommerce_dimension_unit' );
				}
				echo '</td>
			</tr>';
			}
		}
		
			echo '<tr>
				<td>Author</td>
				<td>:</td>
				<td>Gullybaba.com Panel</td>
			</tr>
			<tr>
				<td>Publisher</td>
				<td>:</td>
				<td>Gullybaba Publishing House Pvt. Ltd.</td>
			</tr>
		  </table>';
	}
}

// Remove additional tab from single product page
function remove_additional_tab( $tabs ) {
    // Remove the additional tab with the specified slug
    unset( $tabs['additional_information'] );
    return $tabs;
}
add_filter( 'woocommerce_product_tabs', 'remove_additional_tab', 98 );

// Woocommerce category product list

function custom_woocommerce_thumbnail_size( $size ) {
    // Change the thumbnail size to your desired dimensions
    $size['width'] = '170'; // Width in pixels
    $size['height'] = '250'; // Height in pixels
    $size['crop'] = false; // Whether to crop the image to fit the dimensions exactly

    return $size;
}

add_filter( 'woocommerce_get_image_size_thumbnail', 'custom_woocommerce_thumbnail_size' );

// Add category title and breadcrumb before main content start here................

add_action( 'woocommerce_before_main_content', 'add_category_title_and_breadcrumb', 10 );

function add_category_title_and_breadcrumb() {
    if ( !is_product() ) {
		global $product;
        $category = get_queried_object();
        $category_title = $category->name;
        $category_link = get_term_link( $category );
        echo '<div class="container category-containers">';
        echo '<div class="woocommerce-category-title">';
        echo '<h1>' . $category_title . '</h1>';
        woocommerce_breadcrumb();
        echo '</div>';
        
        // Output WooCommerce catalog ordering
        echo '<div class="woocommerce-catalog-ordering">';
        woocommerce_catalog_ordering();
        echo '</div>';
        echo '</div>';
		
		//echo '<div class="container filterbox"><div class="filters"><div class="f_title">Filter by :</div> ';
		//dynamic_sidebar('product_filter');
		//echo '</div>
		//</div>';
		
    }
}

// Registering a new widget sidebar
function pf_widgets_init() {
    register_sidebar( array(
        'name'          => __( 'Product Filter', 'text_domain' ),
        'id'            => 'product_filter',
        'description'   => __( 'This filter show on product page.', 'text_domain' ),
        'before_widget' => '<div id="%1$s" class="widget %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<label class="label-title">',
        'after_title'   => '</label>',
    ) );
}
add_action( 'widgets_init', 'pf_widgets_init' );


// Register Custom Taxonomy Filter Widget
function register_custom_taxonomy_filter_widget() {
    register_widget( 'Custom_Taxonomy_Filter_Widget' );
}

// Custom degree Filter Widget start here.......
add_action( 'widgets_init', 'register_custom_taxonomy_filter_widget' );
class Custom_Taxonomy_Filter_Widget extends WP_Widget {

    // Widget constructor
    public function __construct() {
        parent::__construct(
            'custom_degree_filter_widget', // Base ID
            'Custom Degree Filter', // Widget Name
            array( 'classname'   => 'woocommerce-widget-layered-nav', 'description' => 'Display a filter for custom taxonomy terms' ) // Widget Description
        );
    }

    // Front-end display of widget
  public function widget( $args, $instance ) {
    if ( ! is_product() ) {
        $taxonomy = 'product_cat';
        $ul_active_class = '';
        $sta = '';
        // Check if it's a product category page
        if ( ! is_product() ) {
            $product_category = get_queried_object(); // Get the current product category
            $term_ids = wp_get_post_terms( $product_category->ID, $taxonomy, array( 'fields' => 'ids' ) ); // Get term IDs associated with products in this category
			$ul_active_class = 'active';
            // Query only for terms associated with products in this category
            $child_terms = get_terms( array(
                'taxonomy'   => $taxonomy,
                'hide_empty' => true,
                'include'    => $term_ids, // Only include terms associated with products in this category
            ) );

            echo $args['before_widget'];
            if ( ! empty( $instance['title'] ) ) {
                echo $args['before_title'] . apply_filters( 'widget_title', $instance['title'] ) . $args['after_title'];
            }
            if ( $child_terms ) {
                foreach ( $child_terms as $term ) {
                    $active_class = '';
                    if ( is_tax( $taxonomy, $term->slug ) ) {
                        $active_class = 'active';
                    }
                    if ( $term->parent !== 0 ) {
                        $sta .= '<option class="' . $active_class . '" value="' . get_term_link( $term ) . '">' . $term->name . '</option>';
                    }
                }
                echo '<select class="custom_select" onchange="if (this.value) window.location.href=this.value">';
				echo '<option value="0" selected disabled>Want to change your course</option>';
                echo $sta;
                echo '</select>';
            }
            echo $args['after_widget'];
        }
    }
}


    // Widget Backend
    public function form( $instance ) {
        $title = ! empty( $instance['title'] ) ? $instance['title'] : '';
        ?>
        <p>
            <label for="<?php echo $this->get_field_id( 'title' ); ?>">Title:</label>
            <input class="widefat" id="<?php echo $this->get_field_id( 'title' ); ?>" name="<?php echo $this->get_field_name( 'title' ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" />
        </p>
        <?php
    }

    // Updating widget replacing old instances with new
    public function update( $new_instance, $old_instance ) {
        $instance = array();
        $instance['title'] = ( ! empty( $new_instance['title'] ) ) ? strip_tags( $new_instance['title'] ) : '';
        return $instance;
    }
}

// Register the widget
function register_custom_taxonomy_subject_widget() {
    register_widget( 'Custom_Taxonomy_Subject_Widget' );
}

add_action( 'widgets_init', 'register_custom_taxonomy_subject_widget' );

class Custom_Taxonomy_Subject_Widget extends WP_Widget {

    // Widget constructor
    public function __construct() {
        parent::__construct(
            'custom_subject_filter_widget', // Base ID
            'Custom Subject Filter', // Widget Name
            array( 'classname'   => 'woocommerce-widget-layered-nav','description' => 'Display a filter for custom taxonomy terms of subject' ));
    }

    // Front-end display of widget
    public function widget( $args, $instance ) {
    if (!is_product() && is_product_category()) {
        global $wp_query;
        $queried_object = $wp_query->get_queried_object();
		
		$term = get_queried_object(); // Get the current queried object (product category)
    	$category_slug = $term->slug; // Get the slug of the current product category

        $current_terms = array();
        if ($queried_object) {
            $products = $wp_query->posts;
            $taxonomy = 'subject';
			 $ul_active_class = '';
            foreach ($products as $product) {
                $terms = wp_get_post_terms($product->ID, $taxonomy);
                foreach ($terms as $term) {
                    if (!in_array($term->slug, $current_terms)) {
                        $current_terms[] = $term->slug;
                    }
                }
            }
        }
        if (!empty($current_terms)) {
    // Get the last index value
    $last_index_value = reset($current_terms);
    // Print the last index value
}
		
        echo $args['before_widget'];
        if ( ! empty( $instance['title'] ) ) {
            echo $args['before_title'] . apply_filters( 'widget_title', $instance['title'] ) . $args['after_title'];
        }
        
        if ( !empty($current_terms) ) {
            $taxonomy = 'subject'; // Change this to the name of your subject taxonomy
            $terms = get_terms( array(
                'taxonomy' => $taxonomy,
                'slug' => $current_terms
            ));
            
             if ( $terms ) {
				 $sta = '';
            foreach ( $terms as $term ) {
                $active_class = '';
                if ( is_tax( $taxonomy, $term->slug ) ) {
                    $active_class = 'active';
                    $ul_active_class = 'active'; // Set ul_active_class if any term matches
                }
				
               //$sta .= '<li class="' . $active_class . '"><input type="radio" id="'.$term->term_id.'" name="'.$taxonomy.'" data-val="'.$category_slug.'" data-attr="'.$taxonomy.'" class="custom-subject-filter custom-taxonomy-filter" data-term="' . $term->slug . '"><label for="'.$term->term_id.'">' . $term->name . '</label></li>';
               $sta .= '<option class="custom-subject-filter custom-taxonomy-filter" data-val="'.$category_slug.'" name="'.$taxonomy.'" value="' . $term->slug . '" data-term="' . $term->slug . '" >' . $term->name . '</option>';
				
            }
            echo '<select name="subject" class="custom-taxonomy-filter custom_select subject_filter">';
			echo '<option value="0" selected disabled>Select Subject</option>';
			echo $sta;
            echo '</select>';
        }
        }
        
        echo $args['after_widget'];
    }
}


    // Widget Backend
    public function form( $instance ) {
        $title = ! empty( $instance['title'] ) ? $instance['title'] : '';
        ?>
        <p>
            <label for="<?php echo $this->get_field_id( 'title' ); ?>">Title:</label>
            <input class="widefat" id="<?php echo $this->get_field_id( 'title' ); ?>" name="<?php echo $this->get_field_name( 'title' ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" />
        </p>
        <?php
    }

    // Updating widget replacing old instances with new
    public function update( $new_instance, $old_instance ) {
        $instance = array();
        $instance['title'] = ( ! empty( $new_instance['title'] ) ) ? strip_tags( $new_instance['title'] ) : '';
        return $instance;
    }
}

//Years taxonomy sidebar widgets start here
function register_custom_taxonomy_years_widget() {
    register_widget( 'Custom_Taxonomy_Years_Widget' );
}

add_action( 'widgets_init', 'register_custom_taxonomy_years_widget' );

class Custom_Taxonomy_Years_Widget extends WP_Widget {

    // Widget constructor
    public function __construct() {
        parent::__construct(
            'custom_years_filter_widget', // Base ID
            'Custom Years Filter', // Widget Name
            array( 'classname'   => 'woocommerce-widget-layered-nav','description' => 'Display a filter for custom taxonomy terms of years' ));
    }

    // Front-end display of widget
    public function widget( $args, $instance ) {
        if (!is_product() && is_product_category()) {
		// Terms of the name start here
		
$current_terms = array();

$queried_object = get_queried_object();

if ($queried_object) {
    $taxon = $queried_object->taxonomy;
    $termsto = get_the_terms($queried_object->ID, $taxon);
    
    if ($termsto && !is_wp_error($termsto)) {
        foreach ($termsto as $term) {
            $current_terms[] = $term->slug;
        }
    }
}
if (!empty($current_terms)) {
    // Get the last index value
    $last_index_value = reset($current_terms);
    // Print the last index value
}
			
        $taxonomy = 'product_year'; // Change this to the name of your years taxonomy
        $terms = get_terms( $taxonomy );
        $ul_active_class = ''; // Initialize ul_active_class variable
        echo $args['before_widget'];
        if ( ! empty( $instance['title'] ) ) {
            echo $args['before_title'] . apply_filters( 'widget_title', $instance['title'] ) . $args['after_title'];
        }
        if ( $terms ) {
            foreach ( $terms as $term ) {
                $active_class = '';
                if ( is_tax( $taxonomy, $term->slug ) ) {
                    $active_class = 'active';
                    $ul_active_class = 'active'; // Set ul_active_class if any term matches
                }
                $sta .= '<li class="' . $active_class . '"><input type="radio" id="'.$term->term_id.'" name="'.$taxonomy.'" data-val="'.$last_index_value.'" data-attr="'.$taxonomy.'" class="custom-year-filter custom-taxonomy-filter" data-term="' . $term->slug . '"><label for="'.$term->term_id.'">' . $term->name . '</label></li>';
            }
            echo '<ul class="' . $ul_active_class . '">'; // Add ul_active_class here
			echo $sta;
            echo '</ul>';
        }
        echo $args['after_widget'];
    }
    }

    // Widget Backend
    public function form( $instance ) {
        $title = ! empty( $instance['title'] ) ? $instance['title'] : '';
        ?>
        <p>
            <label for="<?php echo $this->get_field_id( 'title' ); ?>">Title:</label>
            <input class="widefat" id="<?php echo $this->get_field_id( 'title' ); ?>" name="<?php echo $this->get_field_name( 'title' ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" />
        </p>
        <?php
    }

    // Updating widget replacing old instances with new
    public function update( $new_instance, $old_instance ) {
        $instance = array();
        $instance['title'] = ( ! empty( $new_instance['title'] ) ) ? strip_tags( $new_instance['title'] ) : '';
        return $instance;
    }
}
//Years taxonomy sidebar widgets end here

//Semester taxonomy sidebar widgets start here
function register_custom_taxonomy_semesters_widget() {
    register_widget( 'Custom_Taxonomy_Semesters_Widget' );
}

add_action( 'widgets_init', 'register_custom_taxonomy_semesters_widget' );

class Custom_Taxonomy_Semesters_Widget extends WP_Widget {

    // Widget constructor
    public function __construct() {
        parent::__construct(
            'custom_semesters_filter_widget', // Base ID
            'Custom Semesters Filter', // Widget Name
            array( 'classname'   => 'woocommerce-widget-layered-nav','description' => 'Display a filter for custom taxonomy terms of semesters' ));
    }

    // Front-end display of widget
    public function widget( $args, $instance ) {
       if (!is_product() && is_product_category()) {
		// Terms of the name start here
		
$current_terms = array();

$queried_object = get_queried_object();

if ($queried_object) {
    $taxon = $queried_object->taxonomy;
    $termsto = get_the_terms($queried_object->ID, $taxon);
    
    if ($termsto && !is_wp_error($termsto)) {
        foreach ($termsto as $term) {
            $current_terms[] = $term->slug;
        }
    }
}
if (!empty($current_terms)) {
    // Get the last index value
    $last_index_value = reset($current_terms);
    // Print the last index value
}
			
        $taxonomy = 'product_semester'; // Change this to the name of your semesters taxonomy
        $terms = get_terms( $taxonomy );
        $ul_active_class = ''; // Initialize ul_active_class variable
        echo $args['before_widget'];
        if ( ! empty( $instance['title'] ) ) {
            echo $args['before_title'] . apply_filters( 'widget_title', $instance['title'] ) . $args['after_title'];
        }
        if ( $terms ) {
            foreach ( $terms as $term ) {
                $active_class = '';
                if ( is_tax( $taxonomy, $term->slug ) ) {
                    $active_class = 'active';
                    $ul_active_class = 'active'; // Set ul_active_class if any term matches
                }
                $sta .= '<li class="' . $active_class . '"><input type="radio" id="'.$term->term_id.'" name="'.$taxonomy.'" data-val="'.$last_index_value.'" data-attr="'.$taxonomy.'" class="custom-semester-filter custom-taxonomy-filter" data-term="' . $term->slug . '"><label for="'.$term->term_id.'">' . $term->name . '</label></li>';
            }
            echo '<ul class="' . $ul_active_class . '">'; // Add ul_active_class here
			echo $sta;
            echo '</ul>';
        }
        echo $args['after_widget'];
    }
    }

    // Widget Backend
    public function form( $instance ) {
        $title = ! empty( $instance['title'] ) ? $instance['title'] : '';
        ?>
        <p>
            <label for="<?php echo $this->get_field_id( 'title' ); ?>">Title:</label>
            <input class="widefat" id="<?php echo $this->get_field_id( 'title' ); ?>" name="<?php echo $this->get_field_name( 'title' ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" />
        </p>
        <?php
    }

    // Updating widget replacing old instances with new
    public function update( $new_instance, $old_instance ) {
        $instance = array();
        $instance['title'] = ( ! empty( $new_instance['title'] ) ) ? strip_tags( $new_instance['title'] ) : '';
        return $instance;
    }
}
//Semester taxonomy sidebar widgets end here

// Handle AJAX requests
function custom_taxonomy_filter_ajax() {
    $args = array(
        'post_type' => 'product',
        'posts_per_page' => -1,
    );
  $tax_queries = array();
    // Check if 'terms' are set and not empty
	//print_r($_POST['terms']);
    if ( isset( $_POST['terms'] ) && is_array( $_POST['terms'] ) && ! empty( $_POST['terms'] ) && count($_POST['terms']) > 1 ) {
        $term_slug = $_POST['terms'];

    $tax_queries = array(); // Initialize the array to store taxonomy queries

    // Iterate over each term
    foreach ($term_slug as $term) {
        // Check if the term has name and value
//      echo $term['name'];
// 		echo '<br>';
// 		echo $term['value'];
        if (isset($term['name']) && isset($term['value'])) {
            // Define taxonomy query based on the term's name and value
            $taxonomy_query = array(
                'taxonomy' => $term['name'],
                'field' => 'slug',
                'terms' => $term['value'],
            );

            // Add the taxonomy query to the $tax_queries array
            $tax_queries[] = $taxonomy_query;
        }
    }
	//print_r($taxonomy_query);
    // Check if there are taxonomy queries to be added
    if (!empty($tax_queries)) {
        // Add taxonomy query relation for all taxonomies
        $args['tax_query'] = array(
            'relation' => 'AND', // Get products that match all taxonomies
            $tax_queries,
        );
    }
    }
	
	else {
		$term_slug = $_POST['terms'];
  	
            // Use $term_slug instead of undefined $term variable
            $tax_queries[] =  // Relation within each taxonomy
                array(
                    'taxonomy' => 'product_cat',
                    'field' => 'slug',
                    'terms' => $term_slug[0],
            );

        // Add taxonomy query relation for both taxonomies
        $args['tax_query'] = array( $tax_queries);
    }

    // Run the query
    $query = new WP_Query( $args );

    // Check if there are posts
    if ( $query->have_posts() ) {
        while ( $query->have_posts() ) {
            $query->the_post();
            wc_get_template_part( 'content', 'product' );
        }
    } else {
        echo '<div class="no_found">
		<h3>No Books found, but don\'t worry we are here to help you.</h3>
		<div class="contact_nofound">
			<a href="https://api.whatsapp.com/send?phone=919350849407&text=Hi, I need some help from Gullybaba." class="whatsapp" target="_blank"><span class="et-pb-icon"></span> 9350 849 407</a>
			<a href="tel:9350849407" class="call"><span class="et-pb-icon"></span> 9350 849 407</a>
		</div>
		</div>';
    }

    // Reset post data and terminate
    wp_reset_postdata();
    die();
}

//add_action( 'wp_ajax_custom_taxonomy_filter', 'custom_taxonomy_filter_ajax' );
//add_action( 'wp_ajax_nopriv_custom_taxonomy_filter', 'custom_taxonomy_filter_ajax' );

add_action('wp_enqueue_scripts', 'enqueue_custom_scripts');
function enqueue_custom_scripts() {
    // Enqueue your custom script
   wp_enqueue_script('custom-script', get_stylesheet_directory_uri() . '/js/custom-script.js', array('jquery'), '1.0', true);

    // Localize ajaxurl
    wp_localize_script('custom-script', 'ajax_object',
        array('ajax_url' => admin_url('admin-ajax.php'))
    );
}


// Remove title and breadcrumb in right sidebar
function woocommerce_breadcrumbs() {
    if ( !is_singular( 'product' ) ) {
        remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20, 0 );
		remove_action( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 );
		remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
		remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
    }
}
add_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumbs');

// Add category title and breadcrumb before main content end here
// 
//Number of product in shop start here
function custom_loop_shop_columns() {
    return 4; // Change the number of columns to 3
}
add_filter('loop_shop_columns', 'custom_loop_shop_columns', 999);

// Add price after each product item in the shop loop
add_action( 'woocommerce_after_shop_loop_item', 'display_product_price_and_quantity', 10 );

function display_product_price_and_quantity() {
	
	global $product;
	
    remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10 );
 	$boughts = rand(2000,4000);
	if ( ! has_term( 'ignou-projects', 'product_cat' ) ) {
    echo '<div class="list-boughts">Bought by : <b>'.$boughts.' Students</b></div>';
	}
	$selling_type = get_field('selling_type', $product->get_id());

        // Check if the custom field value exists
        if ($selling_type=='High Selling Product') {
            //echo '<div class="selling-type green">' . esc_html($selling_type) . '</div>';
        }
		if ($selling_type=='Medium Selling Product') {
            //echo '<div class="selling-type orange">' . esc_html($selling_type) . '</div>';
        }
		if ($selling_type=='Low Selling Product') {
            //echo '<div class="selling-type red">' . esc_html($selling_type) . '</div>';
        }
    // Check if the product is variable
     $total_quantity = 0;
    if( $product->is_type( 'variable' ) ) {
        // Get available variations
        $variations = $product->get_available_variations();
        // Loop through variations
        foreach ( $variations as $variation ) {
            // Get attributes of the variation
            $variation_obj = wc_get_product($variation['variation_id']);
			$quantity = $variation_obj->get_stock_quantity();
					$total_quantity += $quantity;
        }
    } else {
		//$total_quantity = get_stock_quantity($product->get_id());
	}
	 echo '<div class="ttvariant_quantity">In Stock Only ' . $total_quantity.' left !</div>';
}

// Custom product rating review

function add_rating_text_before_rating($html, $rating, $count) {
    // Check if the current context is the shop loop
    global $product;

    // Ensure $startreview is initialized
    $startreview = '';

    // If $product is not set, return the original HTML
    if (!$product) {
        return $html;
    }

    $average = $product->get_average_rating();
    $review_count = $product->get_review_count();

    // Add 'Rating' before the rating
    $starrating = '<div class="star-rating"><span style="width:'.(( $average / 5 ) * 100 ) . '%" title="'.$average.'"><strong itemprop="ratingValue" class="rating">'.$average.'</strong> '.__( 'out of 5', 'woocommerce' ).'</span></div>';
    $startreview = '<div class="products-ratings">' . __('Rating', 'woocommerce') . '<div class="main-taring">'.$starrating.'</div>' . $rating . '</div>';

    // Ensure $startreview is not empty before returning
    return !empty($startreview) ? $startreview : $html;
}
add_filter('woocommerce_product_get_rating_html', 'add_rating_text_before_rating', 10, 3);

// Hook into WooCommerce product loop to apply the filter on product item rating review
function custom_wc_product_loop_hook() {
    add_filter('woocommerce_product_get_rating_html', 'add_rating_text_before_rating', 10, 3);
}
add_action('woocommerce_before_shop_loop_item_title', 'custom_wc_product_loop_hook');

add_action( 'woocommerce_before_shop_loop_item_title',  'custom_after_title' );
function custom_after_title() {
	global $product;
	$code = get_the_terms( $product->get_id(), 'code' );
	//print_r($code);
	if ( $code && ! is_wp_error( $code ) ) {
		if ( has_term( 'ignou-combos', 'product_cat' ) ) {
			$code_names = array();
			foreach ( $code as $codes ) {
				$code_name[] = $codes->name;
				//echo '<div class="subcode">'.$code_name.'</div>';
			}
			$imploded_codes = implode( ' + ', $code_name );
			echo '<div class="subcode">' . esc_html( $imploded_codes ) . '</div>';
		}
		else {
			if ( ! has_term( ['ignou-projects', 'ignou-customized-projects-prepared-for-you'], 'product_cat', $product->get_id() ) ) {
				foreach ( $code as $codes ) {
					$code_name = $codes->name;
					echo '<div class="subcode">'.$code_name.'</div>';
				}
			}
		}
		
	}
}

// Show code on project category
add_action( 'woocommerce_shop_loop_item_title',  'custom_code_after_title' );
function custom_code_after_title() {
	global $product;
	$code = get_the_terms( $product->get_id(), 'code' );
	//print_r($code);
	if ( $code && ! is_wp_error( $code ) ) {	
		if ( has_term( 'ignou-projects', 'product_cat' ) ) {
			foreach ( $code as $codes ) {
				$code_name = $codes->name;
				echo '<div class="subcode">'.$code_name.'</div>';
			}
		}
	}
}

function custom_add_to_cart() {
    if (isset($_POST['product_id'])) {
        $product_id = intval($_POST['product_id']);
        $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
        WC()->cart->add_to_cart($product_id, $quantity);
        wp_send_json_success(array('message' => 'Product added to cart.'));
    } 
	else {
        wp_send_json_error(array('message' => 'Please select the assignment.'));
    }
}
add_action('wp_ajax_custom_add_to_cart', 'custom_add_to_cart');
add_action('wp_ajax_nopriv_custom_add_to_cart', 'custom_add_to_cart');

add_action('wp_enqueue_scripts', 'custom_enqueue_scripts');
function custom_enqueue_scripts() {
    wp_localize_script('custom-script', 'custom_ajax', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
    ));
}

// Custom addd to cart for Handwritten Assignment
// Hook to set custom price for products in cart
add_action('woocommerce_before_calculate_totals', 'custom_set_custom_price');

function custom_set_custom_price($cart) {
    if (is_admin() && !defined('DOING_AJAX')) {
        return;
    }

    // Loop through cart items
    foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
        // Check if custom price is set for the item
        if (!empty($cart_item['custom_price'])) {
            // Set custom price for the item
            $cart_item['data']->set_price($cart_item['custom_price']);
        }
    }
}

// Add to cart for On Demand Handwritten Assignment
add_action('wp_ajax_custom_add_to_cart_multiple', 'custom_add_to_cart_multiple');
add_action('wp_ajax_nopriv_custom_add_to_cart_multiple', 'custom_add_to_cart_multiple');

function custom_add_to_cart_multiple() {
    if (isset($_POST['product_ids']) && is_array($_POST['product_ids'])) {
        $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
        $customPrices = isset($_POST['custom_prices']) ? intval($_POST['custom_prices']) : 1;
        $lang = isset($_POST['product_language']) ? sanitize_text_field($_POST['product_language']) : 'English';
		$lang = str_replace('-', ' ', $lang);
		$lang = ucwords($lang);
		$custweight = 0;
		$session = isset($_POST['assignment_session']) ? sanitize_text_field($_POST['assignment_session']) : null;
        $sess = isset($_POST['assignment_session']) ? sanitize_text_field($_POST['assignment_session']) : 'January 2024';
		$sess = preg_replace('/(\w{3,})-(\d{4})-(\w{3,})-(\d{4})/', '$1 $2 - $3 $4', $sess);
		$sess = ucwords($sess);
		
		$othertype = isset($_POST['other_type']) ? intval($_POST['other_type']) : 0;
		
        $variation_ids = isset($_POST['variation_ids']) ? array_map('intval', $_POST['variation_ids']) : array();
        $product_ids = array_map('intval', $_POST['product_ids']);
        if ($customPrices == '1') {
            //$type = 'Soft Copy in PDF';
            $type = 'Handwritten Scan Copy';
        } elseif ($customPrices == '2') {
			$custweight = 'true';
            $type = 'Handwritten Hard Copy Via Courier';
        } else {
            $type = 'None';
        }

        foreach ($product_ids as $key => $product_id) {
            $custom_price = custom_get_product_price($product_id, $customPrices, $session);
			$product = wc_get_product($product_id);
			
			if (!$product) {
				error_log("❌ Invalid product ID: $product_id");
				continue;
			}
			
			$has_assignment_session_variant = false;
    		$has_languages_variant = false;
			if ($product->is_type('variable')) {
				$available_variations = $product->get_available_variations();
				foreach ($available_variations as $variation) {
				  $attributes = $variation['attributes'];
				   if (isset($attributes['attribute_pa_assignment-session']) && !empty($attributes['attribute_pa_assignment-session'])) {
					 $has_assignment_session_variant = true;
				   }
				   if (isset($attributes['attribute_pa_languages']) && !empty($attributes['attribute_pa_languages'])) {
					 $has_languages_variant = true;
				   }
				}
			}
    		if (empty($variation_ids[$key])) {
				$custom_data = array(
					'custom_price' => $custom_price,
					'Demand' => $type,
					'Session' => $sess,
					'Medium' => $lang,
					'Other' => $othertype,
					'Hard_Weight' => $custweight,
				);
			} else {
				$custom_data = array(
					'custom_price' => $custom_price,
					'Demand' => $type,
					'Hard_Weight' => $custweight,
				);
			}


			if (empty($variation_ids[$key])) {
				WC()->cart->add_to_cart($product_id, $quantity, null, array(), $custom_data);
				//error_log('Test');
			}
			else {
				WC()->cart->add_to_cart($product_id, $quantity, $variation_ids[$key], array(), $custom_data);
			}
		}

        wp_send_json_success('Products added to cart.');
    	} 
		else {
        	wp_send_json_error('Product IDs are missing or invalid.');
    	}
}

// Function to get custom price for a product (Replace Actual Price of Product)
function custom_get_product_price($product_id, $customPrices, $session = null) {
    $default_price = 100; // Default price if no match is found
    $custom_price = $default_price;

    // Debugging
    //error_log('Product ID: ' . $product_id);
    //error_log('Custom Prices: ' . $customPrices);
    //error_log('Session: ' . $session);

    if ($customPrices == 1) {
        // Fetch the product
        $product = wc_get_product($product_id);
        if ($product) {
            //error_log('Product Type: ' . $product->get_type());
            if ($product->is_type('variable') && $session) {
                // Check variations for session match
                $available_variations = $product->get_available_variations();
                //error_log('Available Variations: ' . print_r($available_variations, true));

                $matched = false;

                foreach ($available_variations as $variation) {
                    $attributes = $variation['attributes'];
                    //error_log('Variation Attributes: ' . print_r($attributes, true));

                    // Check if variation's session and type match
                    $session_match = isset($attributes['attribute_pa_assignment-session']) &&
                                     strtolower($attributes['attribute_pa_assignment-session']) === strtolower($session);
                    $type_match = isset($attributes['attribute_pa_assignment-type']) &&
                                  strtolower($attributes['attribute_pa_assignment-type']) === 'handwritten-assignment';

                    if ($session_match && $type_match) {
                        // Get price of matching variation
                        $custom_price = (float) $variation['display_price'];
                        //error_log('Matched Variation Price: ' . $custom_price);
                        $matched = true;
                        break;
                    }
                }

                // If no variation matches, ensure default price is used
                if (!$matched) {
                    //error_log('No matching variation. Using default price.');
                    $custom_price = $default_price;
                }
            } elseif (!$product->is_type('variable')) {
                // For simple products, use the base price or default
                $custom_price = (float) $product->get_price();
                //error_log('Simple Product Price: ' . $custom_price);
                if (!$custom_price) {
                    $custom_price = $default_price;
                    //error_log('Fallback to Default Price.');
                }
            }
        } else {
            error_log('Product not found!');
        }
    } elseif ($customPrices == 2) {
        $custom_price = 450; // Hard Copy Via Courier
        //error_log('Hard Copy Price: ' . $custom_price);
    }

    //error_log('Final Custom Price: ' . $custom_price);
    return $custom_price;
}



// Add custom handwritten data to cart item data
add_filter('woocommerce_get_item_data', 'custom_handwritten_display_cart_item_data', 10, 2);
function custom_handwritten_display_cart_item_data($item_data, $cart_item) {
    if (isset($cart_item['Demand'])) {
        $item_data[] = array(
            'key'   => __('Demand'),
            'value' => wc_clean($cart_item['Demand']),
        );
    }
	
	if (isset($cart_item['Session'])) {
        $item_data[] = array(
            'key'   => __('Session'),
            'value' => wc_clean($cart_item['Session']),
        );
    }
	if (isset($cart_item['Medium'])) {
        $item_data[] = array(
            'key'   => __('Medium'),
            'value' => wc_clean($cart_item['Medium']),
        );
    }
	
// 	if (isset($cart_item['Hard_Weight'])) {
//         $item_data[] = array(
//             'key'   => __('Hard_Weight'),
//             'value' => wc_clean($cart_item['Hard_Weight']),
//         );
//     }
    return $item_data;
}

// Add custom handwritten data to order meta
add_action('woocommerce_checkout_create_order_line_item', 'custom_handwritten_add_order_item_meta', 10, 4);
function custom_handwritten_add_order_item_meta($item, $cart_item_key, $values, $order) {
    if (isset($values['Demand'])) {
        $item->add_meta_data(__('Demand'), wc_clean($values['Demand']), true);
    }
	if (isset($values['Medium'])) {
        $item->add_meta_data(__('Medium'), wc_clean($values['Medium']), true);
    }
	if (isset($values['Session'])) {
        $item->add_meta_data(__('Session'), wc_clean($values['Session']), true);
    }
	if (isset($values['Other'])) {
        $item->update_meta_data(__('Other'), wc_clean($values['Other']), true);
    }
}

// Display custom handwritten data on order details page for the customer
add_action('woocommerce_order_item_meta_end', 'custom_handwritten_display_order_item_meta', 10, 4);
function custom_handwritten_display_order_item_meta($item_id, $item, $order, $plain_text) {
    $demand = wc_get_order_item_meta($item_id, 'Demand', true);
	$medium = wc_get_order_item_meta($item_id, 'Medium', true);
	$session = wc_get_order_item_meta($item_id, 'Session', true);
    if ($demand) {
        echo '<p><strong>' . __('Demand') . ':</strong> ' . esc_html($demand) . '</p>';
    }
	if ($medium) {
        //echo '<p><strong>' . __('Medium') . ':</strong> ' . esc_html($medium) . '</p>';
    }
	if ($session) {
        //echo '<p><strong>' . __('Session') . ':</strong> ' . esc_html($session) . '</p>';
    }
}

// Display custom handwritten data on order details page in admin area
//add_action('woocommerce_admin_order_item_headers', 'custom_handwritten_add_order_item_headers');
function custom_handwritten_add_order_item_headers() {
    echo '<th class="sortable" data-sort="demand">' . __('Demand') . '</th>';
}

//add_action('woocommerce_admin_order_item_values', 'custom_handwritten_add_order_item_values', 10, 3);
function custom_handwritten_add_order_item_values($product, $item, $item_id) {
    $demand = wc_get_order_item_meta($item_id, 'Demand', true);
    if ($demand) {
        echo '<td>' . esc_html($demand) . '</td>';
    }
}



// Function to add the custom dashboard widget
function custom_dashboard_widget() {
    // Retrieve existing values from the database
    $p_scp_value = get_option('p_scp');
    $p_hcvc_value = get_option('p_hcvc');

    // Output the form fields
    echo '<form method="post">
        <p><b>Price of Soft Copy in PDF</b></p>
        <input type="text" name="p_scp" value="' . esc_attr($p_scp_value) . '" placeholder="Enter the price">
        <p><b>Price of Hard Copy Via Courier</b></p>
        <input type="text" name="p_hcvc" value="' . esc_attr($p_hcvc_value) . '" placeholder="Enter the price">
        <input type="hidden" name="action" value="custom_dashboard_widget_save">
        <input type="submit" name="submit" value="Save">
    </form>';
}

// Function to register the dashboard widget
function custom_dashboard_widget_init() {
    wp_add_dashboard_widget(
        'custom_dashboard_widget',
        'IGNOU Handwritten Assignments Price',
        'custom_dashboard_widget'
    );
}

// Hook into the 'wp_dashboard_setup' action to register the widget
add_action('wp_dashboard_setup', 'custom_dashboard_widget_init');

// Function to handle form submission and save data
function save_custom_dashboard_widget_data() {
    if (isset($_POST['submit']) && $_POST['action'] == 'custom_dashboard_widget_save') {
        if (isset($_POST['p_scp'])) {
            update_option('p_scp', sanitize_text_field($_POST['p_scp']));
        }
        if (isset($_POST['p_hcvc'])) {
            update_option('p_hcvc', sanitize_text_field($_POST['p_hcvc']));
        }
    }
}

// Hook into the 'admin_post' and 'admin_post_nopriv' actions
add_action('admin_post_custom_dashboard_widget_save', 'save_custom_dashboard_widget_data');
add_action('admin_post_nopriv_custom_dashboard_widget_save', 'save_custom_dashboard_widget_data');

// Custom question paper Repeater fields start here

function add_question_paper_meta_box() {
    add_meta_box(
        'question_paper_files',
        __( 'Question Paper Files', 'textdomain' ),
        'question_paper_files_callback',
        'question_paper'
    );
}
add_action( 'add_meta_boxes', 'add_question_paper_meta_box' );

function question_paper_files_callback( $post ) {
    // Retrieve existing values from the database
    $files = get_post_meta( $post->ID, 'question_paper_files', true );
    $ques_session_values = get_post_meta( $post->ID, 'ques_session_value', true );
    ?>
    <div class="question-paper-files">
        <label for="ques_session">Question Session:</label>
        <select name="ques_session" id="ques_sessions">
            <?php
            // Get all terms for the "ques_session" taxonomy
            $terms = get_terms( array(
                'taxonomy' => 'ques_session',
                'hide_empty' => false,
            ) );
            foreach ( $terms as $term ) {
                echo '<option value="' . esc_attr( $term->term_id ) . '">' . esc_html( $term->name ) . '</option>';
            }
            ?>
        </select>
        <div class="file-inputs">
            <?php if ( $files && $ques_session_values) :
                foreach ( $files as $key => $file ) : ?>
                    <div class="question-per">
						<div class="question-group">
						<label>Session Name *</label>
						<input type="text" name="ques_session_value[]" value="<?php echo esc_attr( $ques_session_values[$key] ); ?>" readonly required>
						</div>
					<div class="question-group">
                      	<label>File URL *</label>
						<input type="text" name="question_paper_files[]" value="<?php echo esc_attr( $file ); ?>" required>
						</div>
                        <button class="remove-file"><span class="dashicons dashicons-trash"></span> Delete</button>
                    </div>
                <?php endforeach;
            else : ?>
                <!-- Initially, there's no file input -->
            <?php endif; ?>
        </div>
    </div>
 
    <?php
}

function save_question_paper_meta( $post_id ) {
    if ( isset( $_POST['question_paper_files'] ) ) {
        $files = $_POST['question_paper_files'];
        update_post_meta( $post_id, 'question_paper_files', $files );
    }

    if ( isset( $_POST['ques_session_value'] ) ) {
        $ques_session_values = $_POST['ques_session_value'];
        update_post_meta( $post_id, 'ques_session_value', $ques_session_values );
    }
}
add_action( 'save_post', 'save_question_paper_meta' );

// Custom question paper Repeater fields end here 

function add_product_category_children_to_menu( $items, $args ) {
    if ( $args->theme_location == 'primary-menu' ) { // Change 'primary' to your menu location slug
        // Iterate through each menu item
        foreach ( $items as $item ) {
            // Check if the menu item is a product category
            if ( 'product_cat' === $item->object ) {
                // Get the term ID of the product category
                $category_id = $item->object_id;
                // Get the child categories of the current category
                $child_categories = get_terms( array(
                    'taxonomy' => 'product_cat',
                    'parent' => $category_id,
                    'hide_empty' => false,
                ) );
                // If there are child categories, add them as submenu items
                if ( $child_categories && ! is_wp_error( $child_categories ) ) {
                    foreach ( $child_categories as $child_category ) {
                        $submenu_item = new stdClass();
                        $submenu_item->title = $child_category->name;
                        $submenu_item->url = get_term_link( $child_category );
                        $submenu_item->menu_order = count( $items );
                        $submenu_item->menu_item_parent = $item->ID;
                        $submenu_item->ID = '--product-category-' . $child_category->term_id;
                        $submenu_item->db_id = '--product-category-' . $child_category->term_id;
                        $submenu_item->object_id = $child_category->term_id;
                        $submenu_item->object = 'product_cat';
                        $submenu_item->type = 'custom';
                        $submenu_item->classes = array( 'menu-item', 'menu-item-type-taxonomy', 'menu-item-object-product_cat' );
                        $submenu_item->post_parent = $category_id;
                        $items[] = $submenu_item;
                    }
                }
            }
        }
    }
    return $items;
}
//add_filter( 'wp_nav_menu_objects', 'add_product_category_children_to_menu', 10, 2 );


// Add variation image support on product archives

//Create help-bookshortcodes start here
// Add Shortcode
function helpbooks_category_shortcode() {
    // Initialize output variable
    $output = '';

    // Get the parent categories by slug
    $parent_categories = array('ignou-help-books', 'ignou-cbcs-help-books');

    // Start building the output
   

    // Loop through parent categories
    foreach ($parent_categories as $parent_cat_slug) {
        $parent_cat = get_term_by('slug', $parent_cat_slug, 'product_cat');

        if ($parent_cat) {
            // Get subcategories of the parent category
            $sub_categories = get_terms(array(
                'taxonomy' => 'product_cat',
                'parent' => $parent_cat->term_id,
                'hide_empty' => false,
            ));

            // Loop through subcategories
            foreach ($sub_categories as $sub_cat) {
                $output .= '<div class="helpbooks-single item"><a href="subject/?cat='.$parent_cat->slug.'&degree='.$sub_cat->slug.'"><h5>' . $sub_cat->name . '</h5><p>'. $sub_cat->description .'</p><span class="et-pb-icon">5</span></a></div>';
            }
        }
    }


    return $output;
}
add_shortcode('helpbooks_category', 'helpbooks_category_shortcode');


function helpassignment_category_shortcode() {
    // Initialize output variable
    $output = '';

    // Get the parent categories by slug
    $parent_categories = array('ignou-solved-assignments');

    // Start building the output
    $output .= '<div class="helpbooks-subcategories owl-carousel owl-theme" data-desktop="6" data-tab="4" data-mobile="2" data-nav="true" data-dots="false" data-loop="true" data-autoplay="true" data-margin="15">';

    // Loop through parent categories
    foreach ($parent_categories as $parent_cat_slug) {
        $parent_cat = get_term_by('slug', $parent_cat_slug, 'product_cat');

        if ($parent_cat) {
            // Get subcategories of the parent category
            $sub_categories = get_terms(array(
                'taxonomy' => 'product_cat',
                'parent' => $parent_cat->term_id,
                'hide_empty' => false,
            ));

            // Loop through subcategories
            foreach ($sub_categories as $sub_cat) {
                $output .= '<div class="helpbooks-single item"><a href="subject/?cat='.$parent_cat->slug.'&degree='.$sub_cat->slug.'"><h5>' . $sub_cat->name . '</h5><p>'. $sub_cat->description .'</p><span class="et-pb-icon">5</span></a></div>';
            }
        }
    }

   $output .= '</div>';

    return $output;
}
add_shortcode('solvedassignments_category', 'helpassignment_category_shortcode');

// Best selling books in ignou

function best_selling_products_shortcode() {
    // Initial query to get best-selling products
    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => -1, // Retrieve all products to filter later
        'tax_query'      => array(
            'relation' => 'OR',
            array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => 'ignou-help-books',
            ),
            array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => 'ignou-cbcs-help-books',
            ),
        ),
        'meta_key'       => 'total_sales',
        'orderby'        => 'meta_value_num',
        'order'          => 'DESC',
        'fields'         => 'ids', // Retrieve only post IDs
    );

    $query = new WP_Query($args);

    // Filter out only simple products
    $simple_product_ids = array();
    if ($query->have_posts()) {
        foreach ($query->posts as $post_id) {
            $product = wc_get_product($post_id);
            if ($product && $product->is_type('simple')) {
                $simple_product_ids[] = $post_id;
            }
            if (count($simple_product_ids) >= 6) {
                break; // Stop if we have enough products
            }
        }
    }

    // Limit the number of products to 6
    $simple_product_ids = array_slice($simple_product_ids, 0, 6);

    // Query only the selected simple products
    $args['post__in'] = $simple_product_ids;
    $args['post__not_in'] = array();
    $args['posts_per_page'] = 6; // Ensure we only display 6 products
    $args['fields'] = 'all'; // Retrieve full post data

    $query = new WP_Query($args);

    ob_start();

    if ($query->have_posts()) {
        echo '<div id="bestselling-products" class="woocommerce ">';
        echo '<ul class="products columns-4 owl-carousel owl-theme" data-desktop="5" data-tab="3" data-mobile="2" data-dots="false" data-nav="true" data-loop="true" data-autoplay="true" data-dmargin="20" data-mmargin="5" data-tmargin="10">';
        while ($query->have_posts()) {
            $query->the_post();
            wc_get_template_part('content', 'product');
        }
        echo '</ul>';
        echo '</div>';
    } else {
        echo '<div class="no_found">
        <h3>No Books found, but don\'t worry we are here to help you.</h3>
        <div class="contact_nofound">
            <a href="https://api.whatsapp.com/send?phone=919350849407&text=Hi, I need some help from Gullybaba." class="whatsapp" target="_blank"><span class="et-pb-icon"></span> 9350 849 407</a>
            <a href="tel:9350849407" class="call"><span class="et-pb-icon"></span> 9350 849 407</a>
        </div>
        </div>';
    }

    wp_reset_postdata();
    return ob_get_clean();
}


add_shortcode('best_selling_books', 'best_selling_products_shortcode');

// Best selling assignments


function best_selling_assignments_shortcode() {
    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => 6, // To get all products
        'tax_query'      => array(
            'relation' => 'OR',
            array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => 'ignou-solved-assignments', // Category slug for ignou-help-books
            )
        ),
        'meta_key'       => 'total_sales', // Sorting by total sales
        'orderby'        => 'meta_value_num', // Numeric value for total sales
    );

    $query = new WP_Query($args);

    ob_start(); // Start output buffering

    if ($query->have_posts()) {
        echo '<div id="bestselling-products" class="woocommerce ">';
        echo '<ul class="products columns-4 owl-carousel owl-theme" data-desktop="5" data-tab="3" data-mobile="2" data-dots="false" data-nav="true" data-loop="true" data-autoplay="true" data-dmargin="20" data-mmargin="5" data-tmargin="10">';
        while ($query->have_posts()) {
            $query->the_post();
            wc_get_template_part('content', 'product');
        }
        echo '</ul>';
        echo '</div>';
    } else {
        echo '<div class="no_found">
		<h3>No Books found, but don\'t worry we are here to help you.</h3>
		<div class="contact_nofound">
			<a href="https://api.whatsapp.com/send?phone=919350849407&text=Hi, I need some help from Gullybaba." class="whatsapp" target="_blank"><span class="et-pb-icon"></span> 9350 849 407</a>
			<a href="tel:9350849407" class="call"><span class="et-pb-icon"></span> 9350 849 407</a>
		</div>
		</div>';
    }

    wp_reset_postdata(); // Reset post data
    return ob_get_clean(); // Return the buffered output
}

// Register the shortcode
add_shortcode('best_selling_assignments', 'best_selling_assignments_shortcode');

// Best selling projects
function best_selling_projects_shortcode() {
    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => 6, // To get all products
        'tax_query'      => array(
            'relation' => 'OR',
            array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => 'ignou-projects',
            )
        ),
        'meta_key'       => 'total_sales',
        'orderby'        => 'meta_value_num',
    );

    $query = new WP_Query($args);

    ob_start(); // Start output buffering

    if ($query->have_posts()) {
        echo '<div id="bestselling-products" class="woocommerce ">';
        echo '<ul class="products columns-4 owl-carousel owl-theme" data-desktop="5" data-tab="3" data-mobile="2" data-dots="false" data-nav="true" data-loop="true" data-autoplay="true" data-dmargin="20" data-mmargin="5" data-tmargin="10">';
        while ($query->have_posts()) {
            $query->the_post();
            wc_get_template_part('content', 'product');
        }
        echo '</ul>';
        echo '</div>';
    } else {
        echo '<div class="no_found">
		<h3>No Books found, but don\'t worry we are here to help you.</h3>
		<div class="contact_nofound">
			<a href="https://api.whatsapp.com/send?phone=919350849407&text=Hi, I need some help from Gullybaba." class="whatsapp" target="_blank"><span class="et-pb-icon"></span> 9350 849 407</a>
			<a href="tel:9350849407" class="call"><span class="et-pb-icon"></span> 9350 849 407</a>
		</div>
		</div>';
    }

    wp_reset_postdata(); // Reset post data
    return ob_get_clean(); // Return the buffered output
}

// Register the shortcode
add_shortcode('best_selling_projects', 'best_selling_projects_shortcode');

function category_wise_degree($atts) {
	$atts = shortcode_atts( array(
        'slug' => 'ignou-help-books', // Default value for slug attribute
    ), $atts );

    $category_slug = $atts['slug'];

    // Check if category slug is provided
    if ( empty( $category_slug ) ) {
        return 'Please provide a category slug';
    }
	
	$args = array(
		'post_type'      => 'product',
		'posts_per_page' => -1,
		'product_cat'    => $category_slug,
	);
	$products = new WP_Query( $args );
	if ( $products->have_posts() ) {
		$displayed_terms = array();
		$values = '';
		while ( $products->have_posts() ) {
			$products->the_post();
			$product_id = get_the_ID();
			$degree_terms = wp_get_post_terms( $product_id, 'degree' );
			foreach ( $degree_terms as $degree_term ) {
				$term_link = get_term_link( $degree_term );
				if ( ! is_wp_error( $term_link ) && ! in_array( $degree_term->name, $displayed_terms ) ) {
					$displayed_terms[] = $degree_term->name;
						$values .= '<div class="single_cat"><form class="degreeform" method="post" action="' . $term_link . '"><a href="' . $term_link . '">' . $degree_term->name . '<span class="et-pb-icon">5</span></a><input type="hidden" name="catname" value="' . $degree_term->name . '"><input type="hidden" name="catslug" value="' . $category_slug . '"><input type="submit" name="submit" value="submit"></form></div>';
				}
			}
		}
		return $values;
		wp_reset_postdata();
	}
}
add_shortcode('category_wise_degree', 'category_wise_degree');

// Add shortcode for getting subcategory names
function subcategory_names_shortcode($atts) {
    $atts = shortcode_atts( array(
        'slug' => 'ignou-help-books', // Default value for slug attribute
    ), $atts );

    $category_slug = $atts['slug'];

    // Check if category slug is provided
    if ( empty( $category_slug ) ) {
        return 'Please provide a category slug';
    }

    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => -1,
        'tax_query'      => array(
            'relation' => 'AND',
            array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => 'ignou-cbcs-help-books',
            ),
        ),
		
    );

    // Create a new WP_Query
    $products_query = new WP_Query( $args );

    // Check if any products were found
    if ( $products_query->have_posts() ) {
        // Initialize an empty array to store subcategory names
        $subcategory_info = array();

        // Loop through the products
        while ( $products_query->have_posts() ) {
            $products_query->the_post();

            // Get the product's categories
            $product_categories = wp_get_post_terms( get_the_ID(), 'product_cat' );

            // Loop through the categories and extract subcategory names
            foreach ( $product_categories as $product_category ) {
                if ( $product_category->parent != 0 ) {
                    // This is a subcategory
                    $subcategory_info[] = array(
                        'name'        => $product_category->name,
                        'description' => $product_category->description,
                        'url'         => get_term_link( $product_category ),
                    );
                }
            }
        }

        // Reset post data
        wp_reset_postdata();

        // Remove duplicate values from the array
        $subcategory_info = array_unique( $subcategory_info, SORT_REGULAR );

        // Output the results
        $output = '';

        foreach ( $subcategory_info as $subcategory ) {
			$dname = $subcategory['name'];
			$dname = str_replace(".", "", $dname);
            $output .= '<div class="single_cat"><form class="degreeform" method="post" action=""><a href="' . $subcategory['url'] . '"><div class="cattitle"><span>' . $subcategory['name'] . '</span><small>' . $subcategory['description'] . '</small><div class="dname">'.$dname.'</div></div><span class="et-pb-icon">5</span></a><input type="hidden" name="catname" value="' . $subcategory['name'] . '"><input type="hidden" name="catslug" value="' . $subcategory['url'] . '"><input type="submit" name="submit" value="submit"></form></div>';
        }

        return $output;
    } else {
        return 'No course found for the specified criteria.';
    }
}
add_shortcode('subcategory_names', 'subcategory_names_shortcode');

// Shortcode function to display subcategories of a parent category
function display_subcategories_shortcode( $atts ) {
    // Extract shortcode attributes
    $atts = shortcode_atts( array(
        'parent_category' => 'ignou-cbcs-help-books',
    ), $atts, 'display_subcategories' );

    // Get the parent category ID
    $parent_category = get_term_by( 'slug', $atts['parent_category'], 'product_cat' );
    $parent_category_id = $parent_category->term_id;
	$parent_category_slug = $parent_category->slug;

    // Get subcategories
    $subcategories = get_terms( array(
        'taxonomy'   => 'product_cat',
        'hide_empty' => true,
        'parent'     => $parent_category_id,
    ) );

    // Sort subcategories by name without periods
    if ( ! empty( $subcategories ) && ! is_wp_error( $subcategories ) ) {
        usort( $subcategories, function( $a, $b ) {
            $name_a = str_replace( ".", "", $a->name );
            $name_b = str_replace( ".", "", $b->name );
            return strcmp( $name_a, $name_b );
        });
    }

    // Output subcategories
    ob_start();
    if ( ! empty( $subcategories ) && ! is_wp_error( $subcategories ) ) {
        foreach ( $subcategories as $subcategory ) {
            $dname = str_replace(".", "", $subcategory->name);
            echo '<div class="single_cat">
                <div class="degreeform">
                    <a href="' . site_url() . '/subject/?cat='.$parent_category_slug.'&degree='.$subcategory->slug.'">
                        <div class="cattitle">
                            <span>' . $subcategory->name . '</span>
                            <span class="dname" style="display:none;">' . $dname . '</span>
                            <small>' . $subcategory->description . '</small>
                        </div>
                        <span class="et-pb-icon">5</span>
                    </a>
                    <!--<input type="hidden" name="catname" value="' . $subcategory->name . '">
                    <input type="hidden" name="catslug" value="' . get_term_link( $subcategory ) . '">
                    <input type="submit" name="submit" value="submit">-->
                </div>
            </div>';
        }
    }
    return ob_get_clean();
}
add_shortcode( 'books_child_names', 'display_subcategories_shortcode' );


// get taxonomy list 
function custom_taxonomy_terms_shortcode( $atts ) {
    $atts = shortcode_atts( array(
        'taxonomy' => 'programme',
        'post_type' => 'question_paper',
    ), $atts );

    $terms = get_terms( array(
        'taxonomy'   => $atts['taxonomy'],
        'hide_empty' => false,
    ) );

    $output = '';

    if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
        foreach ( $terms as $term ) {
			$term_link = get_term_link( $term, $atts['taxonomy'] );
			$dname = $term->name;
			$dname = str_replace(".", "", $dname);            
			$output .= '<div class="single_cat"><div class="degreeform"><a href="' . site_url() . '/question-paper-subject/' . $term->slug . '"><div class="cattitle"><span>' . $term->name . '</span><span class="dname" style="display:none;">'.$dname.'</span><small>' . $term->description . '</small></div><span class="et-pb-icon">5</span></a></div></div>';
        }
    } else {
        $output = 'No terms found.';
    }

    return $output;
}
add_shortcode( 'taxonomy_terms', 'custom_taxonomy_terms_shortcode' );


// Shortcode function to display subcategories of a parent category for assignments
function display_subcategories_assignments( $atts ) {
    // Extract shortcode attributes
    $atts = shortcode_atts( array(
        'parent_category' => 'ignou-solved-assignments',
    ), $atts, 'display_subcategories' );

    // Get the parent category ID
    $parent_category = get_term_by( 'slug', $atts['parent_category'], 'product_cat' );
    $parent_category_id = $parent_category->term_id;

    // Get subcategories
    $subcategories = get_terms( array(
        'taxonomy'   => 'product_cat',
        'hide_empty' => false,
        'parent'     => $parent_category_id,
    ) );

    // Output subcategories
    ob_start();
    if ( ! empty( $subcategories ) && ! is_wp_error( $subcategories ) ) {
        foreach ( $subcategories as $subcategory ) {
            // Check if the subcategory has the required attribute and category
            $args = array(
                'post_type'      => 'product',
                'post_status'    => 'publish',
                'tax_query'      => array(
                    'relation'    => 'AND',
                    array(
                        'taxonomy' => 'product_cat',
                        'field'    => 'term_id',
                        'terms'    => $subcategory->term_id,
                    ),
                    array(
                        'taxonomy' => 'pa_assignment-type',
                        'field'    => 'slug',
                        'terms'    => 'handwritten-assignment',
                    ),
                ),
            );

            $query = new WP_Query( $args );

            // If there are posts matching the criteria, display the subcategory
            if ( $query->have_posts() ) {
                $dname = str_replace(".", "", $subcategory->name);
                echo '<div class="single_cat"><form class="degreeform" method="post" action="'.site_url().'/handwritten-assignment/"><a><div class="cattitle"><span>' . $subcategory->name . '</span><span class="dname" style="display:none;">'.$dname.'</span><small>' . $subcategory->description . '</small></div><span class="et-pb-icon">5</span></a><input type="hidden" name="catname" value="' . $subcategory->name . '"><input type="hidden" name="degree" value="' . $subcategory->slug . '"><input type="submit" name="submit" value="submit"></form></div>';
            }
            wp_reset_postdata();
        }
    }
    return ob_get_clean();
}
add_shortcode( 'assignments_child_names', 'display_subcategories_assignments' );


// Register the code widget
function register_custom_taxonomy_code_widget() {
    register_widget( 'Custom_Taxonomy_Code_Widget' );
}

add_action( 'widgets_init', 'register_custom_taxonomy_code_widget' );

class Custom_Taxonomy_Code_Widget extends WP_Widget {

    // Widget constructor
    public function __construct() {
        parent::__construct(
            'custom_code_filter_widget', // Base ID
            'Custom Code Filter', // Widget Name
            array( 'classname'   => 'woocommerce-widget-layered-nav','description' => 'Display a filter for custom taxonomy terms of code' ));
    }

    // Front-end display of widget
    public function widget( $args, $instance ) {
    if (!is_product() && is_product_category()) {
        global $wp_query;
        $queried_object = $wp_query->get_queried_object();
		
		$term = get_queried_object(); // Get the current queried object (product category)
    	$category_slug = $term->slug; // Get the slug of the current product category

        $current_terms = array();
        if ($queried_object) {
            $products = $wp_query->posts;
            $taxonomy = 'code';
			 $ul_active_class = '';
            foreach ($products as $product) {
                $terms = wp_get_post_terms($product->ID, $taxonomy);
                foreach ($terms as $term) {
                    if (!in_array($term->slug, $current_terms)) {
                        $current_terms[] = $term->slug;
                    }
                }
            }
        }
        if (!empty($current_terms)) {
    // Get the last index value
    $last_index_value = reset($current_terms);
    // Print the last index value
}
		
        echo $args['before_widget'];
        if ( ! empty( $instance['title'] ) ) {
            echo $args['before_title'] . apply_filters( 'widget_title', $instance['title'] ) . $args['after_title'];
        }
        
        if ( !empty($current_terms) ) {
            $taxonomy = 'code'; // Change this to the name of your code taxonomy
            $terms = get_terms( array(
                'taxonomy' => $taxonomy,
                'slug' => $current_terms
            ));
            
             if ( $terms ) {
				 $sta = '';
            foreach ( $terms as $term ) {
                $active_class = '';
                if ( is_tax( $taxonomy, $term->slug ) ) {
                    $active_class = 'active';
                    $ul_active_class = 'active'; // Set ul_active_class if any term matches
                }
               $sta .= '<option class="custom-code-filter custom-taxonomy-filter" data-val="'.$category_slug.'" name="'.$taxonomy.'" value="' . $term->slug . '" data-term="' . $term->slug . '" >' . $term->name . '</option>';
				
            }
            echo '<select name="code" class="custom-taxonomy-filter custom_select">';
			echo '<option value="0" selected disabled>Search by Code</option>';
			echo $sta;
            echo '</select>';
        }
        }
        
        echo $args['after_widget'];
    }
}


    // Widget Backend
    public function form( $instance ) {
        $title = ! empty( $instance['title'] ) ? $instance['title'] : '';
        ?>
        <p>
            <label for="<?php echo $this->get_field_id( 'title' ); ?>">Title:</label>
            <input class="widefat" id="<?php echo $this->get_field_id( 'title' ); ?>" name="<?php echo $this->get_field_name( 'title' ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" />
        </p>
        <?php
    }

    // Updating widget replacing old instances with new
    public function update( $new_instance, $old_instance ) {
        $instance = array();
        $instance['title'] = ( ! empty( $new_instance['title'] ) ) ? strip_tags( $new_instance['title'] ) : '';
        return $instance;
    }
}

function update_cart_total_ajax() {
    $product_id = $_POST['product_id'];
    // Perform any necessary logic here, like recalculating the cart total
    $cart_total = WC()->cart->get_cart_total();
    echo $cart_total;
    wp_die();
}
add_action('wp_ajax_update_cart_total', 'update_cart_total_ajax');
add_action('wp_ajax_nopriv_update_cart_total', 'update_cart_total_ajax'); // For non-logged in users

// Display cart total price when adding to cart
function display_cart_total_price_shortcode() {
    $cart_total = WC()->cart->get_cart_total();
    return $cart_total;
}
add_shortcode('cart_total_price', 'display_cart_total_price_shortcode');

// Update Cart Total on Header
add_action('wp_ajax_update_cart_info', 'update_cart_info');
add_action('wp_ajax_nopriv_update_cart_info', 'update_cart_info');
function update_cart_info() {
    // Get cart total and count
    $cart_total = WC()->cart->get_cart_total();
    $cart_count = WC()->cart->get_cart_contents_count();

    // Output cart information
    echo $cart_total;

    // Make sure to exit
    wp_die();
}

// Update Cart Total Count on Header
add_action('wp_ajax_update_cart_count', 'update_cart_count');
add_action('wp_ajax_nopriv_update_cart_count', 'update_cart_count');
function update_cart_count() {
    $cart_count = WC()->cart->get_cart_contents_count();
    echo $cart_count;
    wp_die();
}

// handwritten assignment page filter
// For Session
add_action('wp_ajax_get_assignment_sessions', 'get_assignment_sessions_callback');
add_action('wp_ajax_nopriv_get_assignment_sessions', 'get_assignment_sessions_callback');
function get_assignment_sessions_callback() {
    $product_ids = $_POST["selectedValues"];
    $sessions = array();
    foreach ($product_ids as $product_id) {
        $product = wc_get_product($product_id);
        if ($product) {
            $assignment_type = $product->get_attribute('assignment-type');
            $assignment_type = str_replace(' ', '-', strtolower($assignment_type));
            $assignment_types = explode(',', $assignment_type);
            $assignment_types = array_map('trim', $assignment_types);
            foreach ($assignment_types as $assignment_type) {
                if ($assignment_type === 'handwritten-assignment') {
                    $assignment_sessions = $product->get_attribute('assignment-session');
                    $new_sessions = explode(',', $assignment_sessions);
                    $sessions = array_merge($sessions, $new_sessions);
                    break;
                }
            }
        }
    }
    $sessions = array_unique($sessions);
    $val = "<option value='0' selected disabled>Select Session</option>";
    foreach ($sessions as $session) {
        $slugified_session = strtolower(preg_replace('/-+/', '-', preg_replace('/\s+/', '-', $session)));
        $val .= "<option value='$session'>$session</option>";
    }
    echo $val;
    wp_die();
}
// For Languange
add_action('wp_ajax_get_assignment_languages', 'get_assignment_languages_callback');
add_action('wp_ajax_nopriv_get_assignment_languages', 'get_assignment_languages_callback');
function get_assignment_languages_callback() {
    $product_ids = $_POST["selectedValues"];
    $sessions = array();
    foreach ($product_ids as $product_id) {
        $product = wc_get_product($product_id);
        if ($product) {
            $assignment_type = $product->get_attribute('assignment-type');
            $assignment_type = str_replace(' ', '-', strtolower($assignment_type));
            $assignment_types = explode(',', $assignment_type);
            $assignment_types = array_map('trim', $assignment_types);
            foreach ($assignment_types as $assignment_type) {
                if ($assignment_type === 'handwritten-assignment') {
                    $assignment_languages = $product->get_attribute('languages');
                    $new_languages = explode(',', $assignment_languages);
                    $languages = array_merge($sessions, $new_languages);
                    break;
                }
            }
        }
    }
    $languages = array_unique($languages);
    $val = "<option value='0' selected disabled>Select Language</option>";
    foreach ($languages as $language) {
        $slugified_language = strtolower(preg_replace('/-+/', '-', preg_replace('/\s+/', '-', $language)));
        $val .= "<option value='$language'>$language</option>";
    }
    echo $val;
    wp_die();
}

// For Variation Id handwritten
function get_assignment_vid_callback() {
	global $product;
    // Get product IDs from $_POST["code"]
    if (isset($_POST['price']) && $_POST['price'] == '1') {
		$product_ids = $_POST["code"];
		$language = $_POST["lang"];
		$session = $_POST["sess"];
		$assignment_type = 'handwritten-assignment';
	
		// Initialize an array to store variation IDs
		$variation_ids = array();

		// Loop through each product ID
		
			// Get the product object
			$product = wc_get_product($product_ids);
			
			// Check if the product object is valid
			if (is_object($product)) {
				$variations = $product->get_available_variations();
				
				foreach ($variations as $variation) {
					$variation_attributes = $variation['attributes'];
					if ($variation_attributes['attribute_pa_languages'] == $language && $variation_attributes['attribute_pa_assignment-session'] == $session && $variation_attributes['attribute_pa_assignment-type'] == $assignment_type) {
						$variation_ids[] = $variation['variation_id'];
						break;
					}
				}
			} else {
				echo "Invalid product ID: $product_id.<br>"; // Output invalid product IDs
			}
		

		// Output variation IDs
		if (!empty($variation_ids)) {
			foreach ($variation_ids as $variation_id) {
				echo '<input type="hidden" name="vid[]" value="' . $variation_id . '">';
			}
		}
		// Make sure to die after echoing the variation IDs
		wp_die();
	}
	else {
		echo '<input type="hidden" name="vid[]" value="0">';
		wp_die();
	}
}

add_action('wp_ajax_get_assignment_vid', 'get_assignment_vid_callback');
add_action('wp_ajax_nopriv_get_assignment_vid', 'get_assignment_vid_callback');


// For Proudct Price for Typed Customized Assignment
function get_assignment_price_callback() {
    global $product;

    if (isset($_POST['price']) && $_POST['price'] == '1') {
        $product_ids = $_POST["code"]; // Expecting an array of product IDs
        $language = $_POST["lang"];
        $session = $_POST["sess"];
        $assignment_type = 'handwritten-assignment';
        $total_price = 0; // Initialize total price

        foreach ($product_ids as $product_id) {
            // Get the product object
            $product = wc_get_product($product_id);

            if (is_object($product)) {
                $variations = $product->get_available_variations();
                $product_price = 100; // Default price

                foreach ($variations as $variation) {
                    $variation_attributes = $variation['attributes'];

                    // Match variation attributes
                    if (
                        isset($variation_attributes['attribute_pa_languages']) && $variation_attributes['attribute_pa_languages'] == $language &&
                        isset($variation_attributes['attribute_pa_assignment-session']) && $variation_attributes['attribute_pa_assignment-session'] == $session &&
                        isset($variation_attributes['attribute_pa_assignment-type']) && $variation_attributes['attribute_pa_assignment-type'] == $assignment_type
                    ) {
                        $variation_obj = wc_get_product($variation['variation_id']);
                        $sale_price = $variation_obj->get_sale_price();
                        $regular_price = $variation_obj->get_regular_price();

                        if (!empty($sale_price)) {
                            $product_price = $sale_price;
                        } elseif (!empty($regular_price)) {
                            $product_price = $regular_price;
                        }

                        break; // Exit loop after finding a matching variation
                    }
                }

                // Add product price to total
                $total_price += $product_price;
            } else {
                echo "Invalid product ID: $product_id.<br>";
            }
        }

        // Return the total price
        echo $total_price;
        wp_die(); // Stop execution
    }
}

add_action('wp_ajax_get_assignment_price', 'get_assignment_price_callback');
add_action('wp_ajax_nopriv_get_assignment_price', 'get_assignment_price_callback');






// Shortcode function to display subcategories of a parent category
function display_combocat_shortcode( $atts ) {
    // Extract shortcode attributes
    $atts = shortcode_atts( array(
        'parent_category' => 'ignou-cbcs-help-books',
    ), $atts, 'display_subcategories' );

    // Get the parent category ID
    $parent_category = get_term_by( 'slug', $atts['parent_category'], 'product_cat' );
    $parent_category_id = $parent_category->term_id;

    // Get subcategories
    $subcategories = get_terms( array(
        'taxonomy'   => 'product_cat',
        'hide_empty' => false,
        'parent'     => $parent_category_id,
    ) );

    // Output subcategories
    ob_start();
    if ( ! empty( $subcategories ) && ! is_wp_error( $subcategories ) ) {
        foreach ( $subcategories as $subcategory ) {
			$dname = $subcategory->name;
			$dname = str_replace(".", "", $dname);
			echo '<div class="single_cat"><div class="degreeform"><a href="'.site_url().'/combo-subjects/?degree=' . $subcategory->name . '&url=' . $subcategory->slug . '"><div class="cattitle"><span>' . $subcategory->name . '</span><span class="dname" style="display:none;">'.$dname.'</span><small>' . $subcategory->description . '</small></div><span class="et-pb-icon">5</span></a><input type="hidden" name="catname" value="' . $subcategory->name . '"><input type="hidden" name="catslug" value="' . $subcategory->slug . '"><!--<input type="submit" name="submit" value="submit">--></div></div>';
		}
    }
    return ob_get_clean();
}
add_shortcode( 'display_combocat', 'display_combocat_shortcode' );


add_action( 'woocommerce_variation_options_pricing', 'bbloomer_add_assign_pages_to_variations', 10, 3 );
 
function bbloomer_add_assign_pages_to_variations( $loop, $variation_data, $variation ) {
   woocommerce_wp_text_input( array(
'id' => 'assign_pages[' . $loop . ']',
'class' => 'short',
'label' => __( 'Pages', 'woocommerce' ),
'value' => get_post_meta( $variation->ID, 'assign_pages', true )
   ) );
}
 
 
add_action( 'woocommerce_save_product_variation', 'bbloomer_save_assign_pages_variations', 10, 2 );
 
function bbloomer_save_assign_pages_variations( $variation_id, $i ) {
   $assign_pages = $_POST['assign_pages'][$i];
   if ( isset( $assign_pages ) ) update_post_meta( $variation_id, 'assign_pages', esc_attr( $assign_pages ) );
}
 
 
add_filter( 'woocommerce_available_variation', 'bbloomer_add_assign_pages_variation_data' );
 
function bbloomer_add_assign_pages_variation_data( $variations ) {
   $variations['assign_pages'] = '<div class="woocommerce_assign_pages">Custom Field: <span>' . get_post_meta( $variations[ 'variation_id' ], 'assign_pages', true ) . '</span></div>';
   return $variations;
}


// Add Custom Fields in Register Form
  
add_action( 'woocommerce_register_form_start', 'bbloomer_add_name_woo_account_registration' );
function bbloomer_add_name_woo_account_registration() {
    // Get the current URL
    $current_url = home_url( $_SERVER['REQUEST_URI'] );
    $target_url = 'https://www.gullybababooks.in/affiliates-registration-form/';
    
    // Check if the current URL matches the target URL
    if ( $current_url != $target_url ) {
    ?>
        <p class="form-row form-row-first">
            <label for="reg_billing_first_name"><?php _e( 'First name', 'woocommerce' ); ?> <span class="required">*</span></label>
            <input type="text" class="input-text" name="billing_first_name" id="reg_billing_first_name" value="<?php if ( ! empty( $_POST['billing_first_name'] ) ) esc_attr_e( $_POST['billing_first_name'] ); ?>" />
        </p>

        <p class="form-row form-row-last">
            <label for="reg_billing_last_name"><?php _e( 'Last name', 'woocommerce' ); ?> <span class="required">*</span></label>
            <input type="text" class="input-text" name="billing_last_name" id="reg_billing_last_name" value="<?php if ( ! empty( $_POST['billing_last_name'] ) ) esc_attr_e( $_POST['billing_last_name'] ); ?>" />
        </p>

		<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide register_front">
            <label for="reg_billing_phone"><?php _e( 'Mobile Number (10 Digits)', 'woocommerce' ); ?> <span class="required">*</span></label>
            <input type="number" maxlength="10" class="input-text" name="billing_phone" id="reg_billing_phone" value="<?php if ( ! empty( $_POST['billing_phone'] ) ) esc_attr_e( $_POST['billing_phone'] ); ?>" />
        </p>

        <div class="clear"></div>
    <?php
    }
}


// VALIDATE FIELDS
add_filter( 'woocommerce_registration_errors', 'bbloomer_validate_name_fields', 10, 3 );
  
function bbloomer_validate_name_fields( $errors, $username, $email ) {
    if ( isset( $_POST['billing_first_name'] ) && empty( $_POST['billing_first_name'] ) ) {
        $errors->add( 'billing_first_name_error', __( '<strong>Error</strong>: First name is required!', 'woocommerce' ) );
    }
    if ( isset( $_POST['billing_last_name'] ) && empty( $_POST['billing_last_name'] ) ) {
        $errors->add( 'billing_last_name_error', __( '<strong>Error</strong>: Last name is required!.', 'woocommerce' ) );
    }
	if (isset($_POST['billing_phone']) && empty($_POST['billing_phone'])) {
        $errors->add('billing_phone_error', __(' <strong>Error</strong>: Phone number is required!', 'woocommerce'));
    }
    return $errors;
}
  

// SAVE FIELDS
  
add_action( 'woocommerce_created_customer', 'bbloomer_save_name_fields' );
  
function bbloomer_save_name_fields( $customer_id ) {
    if ( isset( $_POST['billing_first_name'] ) ) {
        update_user_meta( $customer_id, 'billing_first_name', sanitize_text_field( $_POST['billing_first_name'] ) );
        update_user_meta( $customer_id, 'first_name', sanitize_text_field($_POST['billing_first_name']) );
    }
    if ( isset( $_POST['billing_last_name'] ) ) {
        update_user_meta( $customer_id, 'billing_last_name', sanitize_text_field( $_POST['billing_last_name'] ) );
        update_user_meta( $customer_id, 'last_name', sanitize_text_field($_POST['billing_last_name']) );
    }
	if (isset($_POST['billing_phone'])) {
        update_user_meta($customer_id, 'billing_phone', sanitize_text_field($_POST['billing_phone']));
    }
  
}

// Display Billing Phone Before Email Address in Account Details of My Account
add_action('woocommerce_edit_account_form', 'display_billing_phone_in_account_details');
function display_billing_phone_in_account_details() {
    $user_id = get_current_user_id();
    $billing_phone = get_user_meta($user_id, 'billing_phone', true);

    ?>
    <fieldset>
        <legend><?php _e('Registered Mobile No. & Email', 'woocommerce'); ?></legend>
        <p class="form-row form-row-wide">
            <label for="account_billing_phone"><?php _e('Mobile Number', 'woocommerce'); ?> <span class="required">*</span></label>
            <input type="text" class="input-text" name="billing_phone" id="account_billing_phone" value="<?php echo esc_attr($billing_phone); ?>"  />
        </p>
    </fieldset>
    <?php
}

add_action('woocommerce_save_account_details', 'save_billing_phone_in_account_details');
function save_billing_phone_in_account_details($user_id) {
    if (isset($_POST['billing_phone'])) {
        update_user_meta($user_id, 'billing_phone', sanitize_text_field($_POST['billing_phone']));
    }
}


// Display Email Address in Account Details (to ensure it appears after the phone number)
add_action('woocommerce_edit_account_form', 'display_email_address_in_account_details', 11);
function display_email_address_in_account_details() {
    $user = wp_get_current_user();
    ?>
    <p class="form-row form-row-wide">
        <label for="account_email"><?php _e('Email address', 'woocommerce'); ?> <span class="required">*</span></label>
        <input type="email" class="input-text" name="account_email" id="account_email" value="<?php echo esc_attr($user->user_email); ?>" readonly />
    </p>
    <?php
}

add_action('woocommerce_before_calculate_totals', 'cp_set_custom_price');

function cp_set_custom_price($cart) {
    if (is_admin() && !defined('DOING_AJAX')) {
        return;
    }

    // Loop through cart items
    foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
        // Check if custom price is set for the item
        if (!empty($cart_item['regular_price'])) {
            // Set custom price for the item
            $cart_item['data']->set_price($cart_item['regular_price']);
        }
    }
}

add_action('wp_ajax_cp_add_to_cart', 'cp_add_to_cart');
add_action('wp_ajax_nopriv_cp_add_to_cart', 'cp_add_to_cart');

function cp_add_to_cart() {
    if (isset($_POST['id'])) {
        $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;        
        $product_ids = $_POST['id'];
        $project = $_POST['project'];
        $medium = $_POST['medium'];
        $entrollment = $_POST['entrollment'];
        $city = $_POST['city'];
        $payment = $_POST['payment'];
		
		$regular_price = get_regular_price($product_ids, $payment);

		// $cp_price = cp_get_product_price($product_id, $customPrices);
		WC()->cart->add_to_cart($product_ids, $quantity, 0, array(), array(
			'project' => $project,
			'medium' => $medium,
			'entrollment' => $entrollment,
			'city' => $city,
			'payment' => $payment,
			'regular_price' => $regular_price
		));
      

        wp_send_json_success('Products added to cart.');
    } else {
        wp_send_json_error('Product IDs are missing or invalid.');
    }
}
function get_regular_price($product_ids, $payment) {
    // Get regular price based on $product_id
    $regular_price = get_product_regular_price($product_ids);

    // Apply discount based on payment method
    switch ($payment) {
        case 'full':
            $regular_price *= 0.9; // 10% discount for full payment
            break;
        case 'half':
            $regular_price *= 0.5; // 50% discount for half payment
            break;
        default:
            // No discount for other payment methods
            break;
    }

    return $regular_price;
}

function get_product_regular_price($product_ids) {
    // Implement your logic to retrieve regular price for the product
    // For example, if you're using WooCommerce, you can use:
    $product = wc_get_product($product_ids);
    return $product->get_regular_price();
}
// Add custom data to cart item for Customzied Projects & Combo Product medium

function cp_add_to_cart_item_data($cart_item_data, $product_id, $variation_id, $quantity) {
    // Handle 'ignou-customized-projects-prepared-for-you' category
    if (has_term('ignou-customized-projects-prepared-for-you', 'product_cat', $product_id)) {
        $cart_item_data['medium'] = sanitize_text_field($_POST['medium']);
        $cart_item_data['entrollment'] = sanitize_text_field($_POST['entrollment']);
        $cart_item_data['city'] = sanitize_text_field($_POST['city']);
        $cart_item_data['payment'] = sanitize_text_field($_POST['payment']);
    }

    // Handle 'ignou-combos' category
    if (has_term('ignou-combos', 'product_cat', $product_id)) {
        $lang = get_field('languages_name', $product_id);
        if (is_array($lang)) {
            foreach ($lang as $language) {
                $cart_item_data['cmedium'] = esc_html($language);
            }
        }
    }

    // Handle 'ignou-cbcs-help-books' and 'ignou-help-books' categories
    if (has_term(array('ignou-cbcs-help-books', 'ignou-help-books'), 'product_cat', $product_id) && $variation_id) {
        // Get the variation object
        $variation = wc_get_product($variation_id);

        // Check if the variation is valid and has the desired attribute
        if ($variation && $variation->is_type('variation')) {
            $variation_attributes = $variation->get_attributes();

            // Assuming 'pa_languages' is the attribute name for languages
            if (isset($variation_attributes['pa_languages'])) {
                $language_term = get_term_by('slug', $variation_attributes['pa_languages'], 'pa_languages');
                
                // Access the term's name or slug and save it as a string
                if ($language_term && !is_wp_error($language_term)) {
                    $cart_item_data['Bvariant_language'] = esc_html($language_term->name); // Use 'name', 'slug', or 'term_id'
					//error_log('Language for Books'.$cart_item_data['variant_language']);
                }
            }
        }
    }

    return $cart_item_data;
}
add_filter('woocommerce_add_cart_item_data', 'cp_add_to_cart_item_data', 10, 4);

// Display custom data in cart and checkout for Customzied Projects
function cp_display_cart_item_data($item_data, $cart_item) {
    if (isset($cart_item['medium'])) {
        $item_data[] = array(
            'key'   => __('Language', 'your-text-domain'),
            'value' => $cart_item['medium']
        );
    }
	if (isset($cart_item['cmedium'])) {
        $item_data[] = array(
            'key'   => __('Medium', 'your-text-domain'),
            'value' => $cart_item['cmedium']
        );
    }
	
	if (isset($cart_item['Bvariant_language'])) {
        $item_data[] = array(
            'key'   => __('Medium', 'your-text-domain'),
            'value' => $cart_item['Bvariant_language']
        );
    }
	
    if (isset($cart_item['entrollment'])) {
        $item_data[] = array(
            'key'   => __('Enrollment No.', 'your-text-domain'),
            'value' => $cart_item['entrollment']
        );
    }
    if (isset($cart_item['payment'])) {
        $item_data[] = array(
            'key'   => __('Payment Type', 'your-text-domain'),
            'value' => $cart_item['payment']
        );
    }
    return $item_data;
}
add_filter('woocommerce_get_item_data', 'cp_display_cart_item_data', 10, 2);

// Save custom data in order received
function save_cp_order_item_data($item, $cart_item_key, $values, $order) {
    if (isset($values['medium'])) {
        $item->add_meta_data(__('Language', 'your-text-domain'), $values['medium'], true);
    }
    if (isset($values['entrollment'])) {
        $item->add_meta_data(__('Enrollment No.', 'your-text-domain'), $values['entrollment'], true);
    }
    if (isset($values['payment'])) {
        $item->add_meta_data(__('Payment Type', 'your-text-domain'), $values['payment'], true);
    }
	if (isset($values['cmedium'])) {
        $item->add_meta_data(__('Medium', 'your-text-domain'), $values['cmedium'], true);
    }
}
add_action('woocommerce_checkout_create_order_line_item', 'save_cp_order_item_data', 10, 4);


// Display "Add to Cart" buttons in shop pages
//add_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 20 );


// Add custom field after product title on single product page
function custom_selling_type_after_title() {
    global $product;

    // Check if it's a single product page
    if (is_product()) {
        // Get the custom field value
        $selling_type = get_field('selling_type', $product->get_id());

        // Check if the custom field value exists
        if ($selling_type) {
            // Echo the custom field value
            //echo '<span class="selling-type">' . esc_html($selling_type) . '</span>';
        }
    }
}
add_action('woocommerce_single_product_summary', 'custom_selling_type_after_title', 6);

// Register the widget
function register_product_taxonomy_subject_widget() {
    register_widget( 'Product_Taxonomy_Subject_Widget' );
}
add_action( 'widgets_init', 'register_product_taxonomy_subject_widget' );
class Product_Taxonomy_Subject_Widget extends WP_Widget {

    // Widget constructor
    public function __construct() {
        parent::__construct(
            'product_subject_filter_widget', // Base ID
            'Product Subject Filter', // Widget Name
            array( 'classname'   => 'woocommerce-widget-layered-nav','description' => 'Display a filter for custom taxonomy terms of subject' ));
    }

// Front-end display of widget
public function widget( $args, $instance ) {
    global $wp_query;

    // Check if current page is a product category
    if (is_product_category()) {
   
// Get the current product category
$current_category = get_queried_object();

// Check if it's a valid category
if ($current_category instanceof WP_Term) {
    // Arguments for querying products in this category
    $args = array(
        'post_type' => 'product',
        'posts_per_page' => -1, // Get all products
        'tax_query' => array(
            array(
                'taxonomy' => 'product_cat',
                'field' => 'term_id',
                'terms' => $current_category->term_id,
            ),
        ),
    );

    // Query products
    $products = new WP_Query($args);

    // Array to store all unique subjects and associated code prefixes
    $all_subjects = array();
    // Loop through products
    if ($products->have_posts()) {
        while ($products->have_posts()) {
            $products->the_post();
            // Get subjects and codes for each product
            $subjects = get_the_terms(get_the_ID(), 'subject');
            $codes = get_the_terms(get_the_ID(), 'code');
            // If subjects exist, add them to the array of all subjects along with code prefixes
            if (!empty($subjects)) {
                foreach ($subjects as $subject) {
                    // Extract unique code prefixes for this subject
                    $code_prefixes = array();
                    if (!empty($codes)) {
                        foreach ($codes as $code) {
                            $code_parts = explode('-', $code->name);
                            $code_prefixes[] = $code_parts[0];
                        }
                    }
                    // Remove duplicates from code prefixes
                    $code_prefixes = array_unique($code_prefixes);
                    // Sort code prefixes alphabetically
                    sort($code_prefixes);

                    // Add subject along with code prefixes to the array of all subjects
                    if (!isset($all_subjects[$subject->term_id])) {
                        $all_subjects[$subject->term_id] = array(
                            'subject' => $subject->name,
                            'code_prefixes' => $code_prefixes,
                        );
                    } else {
                        $all_subjects[$subject->term_id]['code_prefixes'] = array_merge($all_subjects[$subject->term_id]['code_prefixes'], $code_prefixes);
                    }
                }
            }
        }
        // Reset post data
        wp_reset_postdata();

        // Sort subjects alphabetically by name
        usort($all_subjects, function($a, $b) {
            return strcmp($a['subject'], $b['subject']);
        });
			
		echo '<div class="subjectfilters">';
		
        // Output unique subjects and associated code prefixes
        if (!empty($all_subjects)) {
			echo $args['before_widget'];
			if (!empty($instance['title'])) {
				echo $args['before_title'] . apply_filters('widget_title', $instance['title']) . $args['after_title'];
			}
            echo '<form class="subjectfilter"><select name="subject" class="custom-taxonomy-filter custom_select subject_filter">';
			echo '<option value="0" selected disabled>Search by Subject</option>';
            foreach ($all_subjects as $subject_data) {
                // Remove duplicate code prefixes
                $code_prefixes = array_unique($subject_data['code_prefixes']);
                // Sort code prefixes alphabetically
                sort($code_prefixes);

                echo '<option class="custom-subject-filter custom-taxonomy-filter" data-val="'.$current_category->slug.'" name="subject" value="'.$subject_data['subject'].'" data-term="'.$subject_data['subject'].'">' . $subject_data['subject'];
                if (!empty($code_prefixes)) {
                    echo ' (' . implode(', ', $code_prefixes) . ')';
                }
                echo '</option>';
            }
            echo '</select></form>';
			echo $args['after_widget'];
			
        }
		echo '</div>';
		
		
    }
}
    
    }
}

    // Widget Backend
    public function form($instance) {
        $title = ! empty($instance['title']) ? $instance['title'] : '';
        ?>
        <p>
            <label for="<?php echo $this->get_field_id('title'); ?>">Title:</label>
            <input class="widefat" id="<?php echo $this->get_field_id('title'); ?>" name="<?php echo $this->get_field_name('title'); ?>" type="text" value="<?php echo esc_attr($title); ?>" />
        </p>
        <?php
    }

    // Updating widget replacing old instances with new
    public function update($new_instance, $old_instance) {
        $instance = array();
        $instance['title'] = (!empty($new_instance['title'])) ? strip_tags($new_instance['title']) : '';
        return $instance;
    }
}



// Register the widget
function register_product_taxonomy_code_widget()
{
    register_widget('Product_Taxonomy_Code_Widget');
}
add_action('widgets_init', 'register_product_taxonomy_code_widget');
class Product_Taxonomy_Code_Widget extends WP_Widget
{

    // Widget constructor
    public function __construct()
    {
        parent::__construct(
            'product_code_filter_widget', // Base ID
            'Product Code Filter', // Widget Name
            array('classname'   => 'woocommerce-widget-layered-nav', 'description' => 'Display a filter for custom taxonomy terms of code')
        );
    }

    // Front-end display of widget
    public function widget($args, $instance)
    {
        global $wp_query;

        // Check if current page is a product category
        if (is_product_category()) {
		
			// Get the current product category
$current_category = get_queried_object();

// Check if it's a valid category
if ($current_category instanceof WP_Term) {
    // Arguments for querying products in this category
    $args = array(
        'post_type' => 'product',
        'posts_per_page' => -1, // Get all products
        'tax_query' => array(
            array(
                'taxonomy' => 'product_cat',
                'field' => 'term_id',
                'terms' => $current_category->term_id,
            ),
        ),
    );

    // Query products
    $products = new WP_Query($args);

    // Array to store all unique codes
    $all_codes = array();

    // Loop through products
    if ($products->have_posts()) {
        while ($products->have_posts()) {
            $products->the_post();
            // Get codes for each product
            $codes = get_the_terms(get_the_ID(), 'code');
            // If codes exist, add them to the array of all codes
            if (!empty($codes)) {
                foreach ($codes as $code) {
                    $all_codes[$code->term_id] = $code;
                }
            }
        }
        // Reset post data
        wp_reset_postdata();
		
		usort($all_codes, function ($a, $b) {
			return strcmp($a->name, $b->name);
		});

        // Output unique codes
        if (!empty($all_codes)) {
			echo '<div>';
            echo '<form class="codefilter"><select name="code" class="custom-taxonomy-filter custom_select code_filter">';
			echo '<option value="0" selected disabled>Search by Code</option>';
            foreach ($all_codes as $code) {
				echo '<option class="custom-code-filter custom-taxonomy-filter codefilterdata" data-val="'.$current_category->slug.'" name="code" value="'.$code->slug.'" data-term="'.$code->slug.'">' . $code->name . '</option>';
            }
            echo '</select></form>';
			echo '</div>';
        }
    }
}

            
        }
    }

    // Widget Backend
    public function form($instance)
    {
        $title = !empty($instance['title']) ? $instance['title'] : '';
?>
        <p>
            <label for="<?php echo $this->get_field_id('title'); ?>">Title:</label>
            <input class="widefat" id="<?php echo $this->get_field_id('title'); ?>" name="<?php echo $this->get_field_name('title'); ?>" type="text" value="<?php echo esc_attr($title); ?>" />
        </p>
<?php
    }

    // Updating widget replacing old instances with new
    public function update($new_instance, $old_instance)
    {
        $instance = array();
        $instance['title'] = (!empty($new_instance['title'])) ? strip_tags($new_instance['title']) : '';
        return $instance;
    }
}



// Register the widget
function register_product_taxonomy_degree_widget()
{
    register_widget('Product_Taxonomy_Degree_Widget');
}
add_action('widgets_init', 'register_product_taxonomy_degree_widget');
class Product_Taxonomy_Degree_Widget extends WP_Widget
{

    // Widget constructor
    public function __construct()
    {
        parent::__construct(
            'product_degree_filter_widget', // Base ID
            'Product Degree Filter', // Widget Name
            array('classname'   => 'woocommerce-widget-layered-nav', 'description' => 'Display a filter for custom taxonomy terms of code')
        );
    }

    // Front-end display of widget
    public function widget($args, $instance)
    {
        global $wp_query;
        // Get the current product category
        $current_category = get_queried_object();
		//print_r($current_category);
        // Check if it's a valid category
        if ($current_category instanceof WP_Term) {
            // Get the parent category ID
            $parent_category_id = $current_category->parent;
			//print_r($parent_category_id);
            // Get all child categories of the parent category
            $sub_categories = get_terms(array(
                'taxonomy' => 'product_cat',
                'child_of' => $parent_category_id,
                'hide_empty' => false, // Set to false to include empty categories
            ));

            // Output subcategories
            if (!empty($sub_categories)) {
               				
				echo '<div>';
				echo '<select name="degree" class="custom_select" onchange="if (this.value) window.location.href=this.value">';
				echo '<option value="0" selected disabled>Want to change your course?</option>';
				foreach ($sub_categories as $sub_category) {
					echo '<option value="' . get_term_link($sub_category) . '">' . $sub_category->name . '</option>';				}
				echo '</select>';
				echo '</div>';
				
            }
        }
    }

    // Widget Backend
    public function form($instance)
    {
        $title = !empty($instance['title']) ? $instance['title'] : '';
?>
        <p>
            <label for="<?php echo $this->get_field_id('title'); ?>">Title:</label>
            <input class="widefat" id="<?php echo $this->get_field_id('title'); ?>" name="<?php echo $this->get_field_name('title'); ?>" type="text" value="<?php echo esc_attr($title); ?>" />
        </p>
<?php
    }

    // Updating widget replacing old instances with new
    public function update($new_instance, $old_instance)
    {
        $instance = array();
        $instance['title'] = (!empty($new_instance['title'])) ? strip_tags($new_instance['title']) : '';
        return $instance;
    }
}

// Last View Products
function track_viewed_products() {
    if (is_product()) {
        global $post;

        if (!session_id()) {
            session_start();
        }

        $viewed_products = isset($_SESSION['viewed_products']) ? $_SESSION['viewed_products'] : array();

        // Add the current product ID to the array if it doesn't exist
        if (!in_array($post->ID, $viewed_products)) {
            $viewed_products[] = $post->ID;
        }

        // Limit the array to the last 10 viewed products
        if (count($viewed_products) > 10) {
            array_shift($viewed_products);
        }

        $_SESSION['viewed_products'] = $viewed_products;
    }
}
add_action('template_redirect', 'track_viewed_products');

function display_last_viewed_products($atts) {
    if (!session_id()) {
        session_start();
    }
    $atts = shortcode_atts(array(
        'limit' => 4, // Number of products to display
    ), $atts, 'last_viewed_products');

    if (isset($_SESSION['viewed_products']) && !empty($_SESSION['viewed_products'])) {
        $viewed_products = array_reverse($_SESSION['viewed_products']); // Reverse to show the most recent first
        $viewed_products = array_slice($viewed_products, 0, $atts['limit']); // Limit the number of products

        $args = array(
            'post_type' => 'product',
            'post__in' => $viewed_products,
            'orderby' => 'post__in',
        );

        $query = new WP_Query($args);

        if ($query->have_posts()) {
			echo '<div class="last_view_products">Your Last Viewed Product</div>';
            echo '<div class="last-viewed-products">';
            echo '<h2>Your Last Viewed Product</h2>';
			echo '<div class="list_box">';
            //woocommerce_product_loop_start();
            while ($query->have_posts()) : $query->the_post();
			global $product;
			
				echo '<div class="last_list">
					<div class="product_img"><a href="'.get_the_permalink().'">' . woocommerce_get_product_thumbnail() . '</a></div>
					<div class="product_desc">
						<h3><a href="'.get_the_permalink().'">'.get_the_title().'</a></h3>
						<div class="product_price">' . $product->get_price_html() . '</div>
					</div>
				</div>';
                //wc_get_template_part('content', 'product');
            endwhile;
            //woocommerce_product_loop_end();
            echo '</div></div>';
            wp_reset_postdata();
        }
    }
}

// Use this function where you want to display the last viewed products
add_shortcode('last_viewed_products', 'display_last_viewed_products');

function display_latest_posts($atts) {
    $atts = shortcode_atts(
        array(
            'posts_per_page' => '1',
            'category'       => '',
			'order'          => 'DESC',
            'orderby'        => 'date',
			'column'         => '6',
        ),
        $atts,
        'latest_post'
    );
    $categories = explode(',', $atts['category']);
    $args = array(
        'post_type'      => 'post',
        'posts_per_page' => intval($atts['posts_per_page']),
        'category_name'  => implode(',', $categories),
        'order'          => sanitize_text_field($atts['order']),
        'orderby'        => sanitize_text_field($atts['orderby']),
    );
    $latest_posts_query = new WP_Query($args);
    if ($latest_posts_query->have_posts()) {
		$output = '';
        while ($latest_posts_query->have_posts()) {
            $latest_posts_query->the_post();
			$postdate = get_the_excerpt();
			$post_id = get_the_ID();
			$postdate = get_the_date();
			$postdate = date("d M, Y", strtotime($postdate));
			$column_class = sanitize_text_field($atts['column']);
			$output .= '<div class="col-sm-'.$column_class.'">';
            $output .= '<div class="latest-post">';
			if (has_post_thumbnail()) {
                $output .= '<div class="post-thumbnail"><a href="' . get_permalink() . '">' . get_the_post_thumbnail($post_id, 'large') . '</a></div>';
            }
			else {
				$output .= '<div class="post-thumbnail"><a href="' . get_permalink() . '"><img src="'.site_url().'/wp-content/uploads/2024/01/dummy.webp" alt="' . get_the_title() . '"></a></div>';
			}
            $output .= '<h3><a href="' . get_permalink() . '">' . get_the_title() . '</a></h3>';
			$output .= '<div class="post_meta">';
			$output .= '<div class="post-date"><span class="et-pb-icon"></span> '.$postdate.'</div>';
			$output .= '<div class="post-author"><span><img src="'.site_url().'/wp-content/uploads/2024/03/favicon.png" alt="GullyBaba"></span> gullybababooks.in</div>';
			$output .= '</div>';
            $output .= '<div class="post-content">' . get_the_excerpt() . '</div>';
            $output .= '<a href="' . get_permalink() . '" class="btn-theme">Read More</a>';
            $output .= '</div>';
			$output .= '</div>';			
        }
		
		
        wp_reset_postdata();
    } else {
        $output .= '<p>No articles found.</p>';
    }
    return $output;
}

// Register the shortcode
add_shortcode('latest_post', 'display_latest_posts');


// Trending Blog
function wpb_set_post_views($postID) {
    $count_key = 'wpb_post_views_count';
    $count = get_post_meta($postID, $count_key, true);
    if($count==''){
        $count = 0;
        delete_post_meta($postID, $count_key);
        add_post_meta($postID, $count_key, '0');
    }else{
        $count++;
        update_post_meta($postID, $count_key, $count);
    }
}

function wpb_track_post_views($post_id) {
    if (!is_single()) return;
    if (empty($post_id)) {
        global $post;
        $post_id = $post->ID;
    }
    wpb_set_post_views($post_id);
}
add_action('wp_head', 'wpb_track_post_views');

function wpb_get_post_views($postID){
    $count_key = 'wpb_post_views_count';
    $count = get_post_meta($postID, $count_key, true);
    if($count==''){
        delete_post_meta($postID, $count_key);
        add_post_meta($postID, $count_key, '0');
        return "0 View";
    }
    return $count.' Views';
}
function most_visited_posts_shortcode($atts) {
    $atts = shortcode_atts(
        array(
            'posts_per_page' => '5',
            'order'          => 'DESC',
            'column'         => 'col-sm-12',
        ),
        $atts,
        'most_visited'
    );

    $args = array(
        'post_type'      => 'post',
        'posts_per_page' => intval($atts['posts_per_page']),
        'meta_key'       => 'wpb_post_views_count',
        'orderby'        => 'meta_value_num',
        'order'          => sanitize_text_field($atts['order']),
        'meta_query'     => array(
            array(
                'key'     => 'wpb_post_views_count',
                'value'   => 0,
                'compare' => '>',
                'type'    => 'NUMERIC'
            )
        )
    );

    $the_query = new WP_Query($args);
    $output = '';

    if ($the_query->have_posts()) {
        while ($the_query->have_posts()) {
            $the_query->the_post();
            
            // Use the column attribute
            $column_class = sanitize_text_field($atts['column']);
			$post_id = get_the_ID();
			$postdate = get_the_excerpt();
			$postdate = get_the_date();
			$postdate = date("d M, Y", strtotime($postdate));
            $output .= '<div class="' . esc_attr($column_class) . '">';
			$output .= '<div class="trending-box latest-post">';			
			if (has_post_thumbnail()) {
                $output .= '<div class="post-thumbnail"><a href="' . get_permalink() . '">' . get_the_post_thumbnail($post_id, 'large') . '</a></div>';
            }
			else {
				$output .= '<div class="post-thumbnail"><a href="' . get_permalink() . '"><img src="'.site_url().'/wp-content/uploads/2024/01/dummy.webp" alt="' . get_the_title() . '"></a></div>';
			}
			$output .= '<div class="trending-desc">';
            $output .= '<h2><a href="' . get_permalink() . '">' . get_the_title() . '</a></h2>';
			$output .= '<div class="post-date">' . $postdate . '</div>';
            //$output .= '<p>' . get_the_excerpt() . '</p>';
            //$output .= '<p>' . wpb_get_post_views(get_the_ID()) . '</p>';
            $output .= '</div>';
            $output .= '</div>';
            $output .= '</div>';
        }
        wp_reset_postdata();
    } else {
        $output .= '<p>No posts found.</p>';
    }

    return $output;
}
add_shortcode('most_visited', 'most_visited_posts_shortcode');

// Post Category Loop
function category_image_shortcode($atts) {
    $atts = shortcode_atts(
        array(
            'taxonomy' => 'category', // Taxonomy to use
            'columns'  => 'col-sm-12', // Default column class
        ),
        $atts,
        'category_images'
    );

    $args = array(
        'taxonomy'   => $atts['taxonomy'],
        'hide_empty' => false, // Show all categories, including those with no posts
    );

    $categories = get_terms($args);
    $output = '';

    if (!empty($categories) && !is_wp_error($categories)) {
		$output .= '<div class="row justify-content-center post_cat">';
        foreach ($categories as $category) {
            $image_id = get_field('category_image', 'category_' . $category->term_id);
            $image_url = wp_get_attachment_image_url($image_id, 'full');
			$category_link = get_term_link($category);
            $column_class = sanitize_text_field($atts['columns']);

            $output .= '<div class="' . esc_attr($column_class) . '">';
			$output .= '<div class="latest-post">';
            if ($image_url) {
                $output .= '<div class="post-thumbnail"><a href="' . esc_url($category_link) . '"><img src="' . esc_url($image_url) . '" alt="' . esc_attr($category->name) . '"></a></div>';
            }
            $output .= '<h2><a href="' . esc_url($category_link) . '">' . esc_html($category->name) . '</a></h2>';
            //$output .= '<p>' . esc_html($category->description) . '</p>';
            $output .= '</div>';
			$output .= '</div>';
        }
		$output .= '</div>';
    } else {
        $output .= '<p>No categories found.</p>';
    }

    return $output;
}
add_shortcode('category_loop', 'category_image_shortcode');

// Show Additional Details on Blog Single Page
function additional_details_blog() {
    global $post;
	$contents = '';
	$field_name = 'sections';
	$separator = '_';
	$get_field = intval(get_post_meta($post->ID, $field_name, true));
	$conclusion = get_field('conclusion', $post->ID);
	if ($get_field) {
		$contents .= '<div class="blog_topics"><div class="topic_title">Topics</div><ol>';
		for ($i=0; $i<$get_field; $i++) {
			$row_index = $i+1;
			$title = get_post_meta($post->ID, $field_name.'_'.$i.$separator.'title', true);
			$contents .= '<li><a title="'.$title.'" class="scrollto" href="#content-'.$row_index.'">'.$title.'</a></li>';
		}
		if($conclusion != '') {
			$contents .= '<li><a title="Conclusion" class="scrollto" href="#content-conclusion">Conclusion</a></li>';
		}		
		
		$contents .= '</ol></div>';
	}

	if ($get_field) {
	  for ($i=0; $i<$get_field; $i++) {
		$row_index = $i+1;
		$title = get_post_meta($post->ID, $field_name.'_'.$i.$separator.'title', true);
		$content = get_post_meta($post->ID, $field_name.'_'.$i.$separator.'content', true);
// 		$content = str_replace('<img class="', '<img class="img-responsive ', $content);
		$contents .= '<div class="cat-wrap"><h2 id="content-'.$row_index.'">'.$title.'</h2></div>
			<div class="fs16 mgb20">'. wpautop($content) . '</div>';
		}
		if($conclusion != '') {
			$contents .= '<div class="cat-wrap"><h2 id="content-conclusion">Conclusion</h2></div><div class="fs16 mgb20">'. wpautop($conclusion) . '</div>';
		}
	}
	return $contents;
}
add_shortcode('additional_details_blog', 'additional_details_blog');

function loop_post_categories_with_count() {
    // Get all categories
    $categories = get_categories();
    
    // Initialize output variable
    $output = '<div class="categories-list">';

    // Loop through each category
    foreach($categories as $category) {
        // Get category name and count
        $category_name = $category->name;
        $category_count = $category->count;
        $category_link = get_category_link($category->term_id);
        
        // Append category details to output
        $output .= '<div class="category-item">';
        $output .= '<a href="' . esc_url($category_link) . '">';
        $output .= '<div class="category-name">' . esc_html($category_name) . '</div>';
        $output .= '<div class="category-count">(' . intval($category_count) . ')</div>';
        $output .= '</a>';
        $output .= '</div>';
    }

    // Close the container div
    $output .= '</div>';
    
    // Return the output
    return $output;
}

// Register the shortcode
add_shortcode('post_categories_with_count', 'loop_post_categories_with_count');

// Add save price display
add_filter('woocommerce_get_price_html', 'display_savings_price', 10, 2);
function display_savings_price($price, $product) {
    if ( $product->is_on_sale() ) {
        $regular_price = floatval($product->get_regular_price());
        $sale_price = floatval($product->get_sale_price());

        if ($regular_price > 0) {  // Ensure regular price is not zero to avoid division by zero
            $savings = $regular_price - $sale_price;
            $savings_percentage = round((($regular_price - $sale_price) / $regular_price) * 100);

            $price .= sprintf(
                ' <div class="woocommerce-price-savings">Save ₹%s (%s%%)</div>',
                number_format($savings, 2),
                $savings_percentage
            );
        }
    }
    return $price;
}

// Display product attributes on the single product page for simple products
add_action( 'woocommerce_single_product_summary', 'display_custom_product_attributes', 25 );

function display_custom_product_attributes() {
    global $product;

    // Check if the product is a simple product
    if ( $product->is_type( 'simple' ) ) {
        // Get product attributes
        $attributes = $product->get_attributes();

        if ( ! empty( $attributes ) ) {
            echo '<table class="variations" cellspacing="0" role="presentation">
	<tbody>
		<tr>
			<th class="label"><label for="pa_languages">Medium</label></th>
			<td class="value woo-variation-items-wrapper" data-is-span-added="1" style="padding-left:0;">
				<ul role="radiogroup" aria-label="Languages" class="variable-items-wrapper button-variable-items-wrapper wvs-style-squared" data-attribute_name="attribute_pa_languages">';
            foreach ( $attributes as $attribute ) {
                // Get attribute name
                $name = wc_attribute_label( $attribute->get_name() );
                
                // Get attribute values
                $values = array();
                if ( $attribute->is_taxonomy() ) {
                    $terms = wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) );
                    $values = $terms;
                } else {
                    $values = $attribute->get_options();
                }
                
                // Join values into a string
//                 $value = implode( ', ', $values );
				foreach ( $values as $value ) {
                
				echo '<li aria-checked="true" tabindex="0" data-wvstooltip="'. esc_html( $value ) . '" class="variable-item button-variable-item  selected" title="'. esc_html( $value ) . '" data-title="'. esc_html( $value ) . '" role="radio">
						<div class="variable-item-contents"><span class="variable-item-span variable-item-span-button">'. esc_html( $value ) . '</span></div>
					</li>';
				}
            }
            echo '</ul>
			</td>
		</tr>
	</tbody>
</table>';
        }
    }
}


// Add product attributes to cart item data
add_filter('woocommerce_add_cart_item_data', 'add_product_attributes_to_cart', 10, 2);

function add_product_attributes_to_cart($cart_item_data, $product_id) {
    $product = wc_get_product($product_id);

    // Check if the product is a simple product and has attributes
    if ($product && $product->is_type('simple')) {
        $attributes = $product->get_attributes();

        if (!empty($attributes)) {
            // Get attribute values and add them to the cart item data
            foreach ($attributes as $attribute) {
                $name = wc_attribute_label($attribute->get_name());
                $value = $product->get_attribute($attribute->get_name());

                if (!empty($value)) {
                    $cart_item_data['product_attributes'][$name] = $value;
                }
            }
        }
    }

    return $cart_item_data;
}

// Display product attributes in cart
//add_filter('woocommerce_cart_item_name', 'display_product_attributes_in_cart', 10, 3);

function display_product_attributes_in_cart($product_name, $cart_item, $cart_item_key) {
    $attributes = isset($cart_item['product_attributes']) ? $cart_item['product_attributes'] : array();

    // Display product attributes in cart
    if (!empty($attributes)) {
        foreach ($attributes as $name => $value) {
            $product_name .= '<br><small>' . $name . ': ' . $value . '</small>';
        }
    }

    return $product_name;
}

// Display product attributes in order details
// add_filter('woocommerce_order_item_name', 'display_product_attributes_in_order_details', 10, 3);

function display_product_attributes_in_order_details($product_name, $item, $item_id) {
    $product = $item->get_product();
    $attributes = $product->get_attributes();

    // Display product attributes in order details
    if (!empty($attributes)) {
        foreach ($attributes as $attribute) {
            $name = wc_attribute_label($attribute->get_name());
            $value = $product->get_attribute($attribute->get_name());

            if (!empty($value)) {
                $product_name .= '<br><small>' . $name . ': ' . $value . '</small>';
            }
        }
    }

    return $product_name;
}



// Show Price of Variation and Remove Duplicate Price Variation
//remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 12 );

//add_action( 'woocommerce_single_product_summary', 'custom_variation_price_display', 10 );
add_action( 'woocommerce_before_add_to_cart_button', 'custom_variation_price_display', 10);
function custom_variation_price_display() {
    global $product;

    // Check if product is variable
    if ( $product->is_type( 'variable' ) ) {
        // Get available variations
        $available_variations = $product->get_available_variations();
        // Get the variation prices
        $min_price = $product->get_variation_price( 'min', true );
        $max_price = $product->get_variation_price( 'max', true );
		
		$regular_price = $product->get_variation_regular_price('min', true);
        $sale_price = $product->get_variation_sale_price('min', true);

        // If min and max price are same, display single price
        
        if ( $min_price === $max_price ) {
			if (!is_product()) {
			echo '<div class="c_price bac">';
            echo '<p class="price custom_by_fun"><del>' . wc_price( $regular_price ) . '</del>' . wc_price( $sale_price ) . '</p>';
			if ($regular_price > 0) {
				$savings = $regular_price - $sale_price;
				$savings_percentage = round((($regular_price - $sale_price) / $regular_price) * 100);

				$price = sprintf(
					' <div class="woocommerce-price-savings">Save ₹%s (%s%%)</div>',
					number_format($savings, 2),
					$savings_percentage
				);
			}
			echo $price;
			echo '</div>';
		}
        } else {
            // Display price range
            echo '';
        }
    } else {
        // Display regular product price
        if (! is_product() ) {
			if ($product->is_type( 'simple' ) ) {
				echo '<div class="c_price newprice">';
				echo '<p class="price custom_by_fun" style="padding:0;">' . $product->get_price_html() . '</p>';
				echo '</div>';
			}
		}
    }
}

// End
function custom_cart_button_text( $button_text, $product ) {
    if ( has_term( 'ignou-combos', 'product_cat', $product->get_id() ) ) {
        return 'Add this combo';
    }
    return $button_text;
}
add_filter( 'woocommerce_product_add_to_cart_text', 'custom_cart_button_text', 10, 2 );
add_filter( 'woocommerce_product_single_add_to_cart_text', 'custom_cart_button_text', 10, 2 );

// Add WhatsApp Button on Detail Page
function add_whatsapp_button_after_add_to_cart() {
    global $product;
	if (is_product() && !is_admin() && is_main_query() && !did_action('woocommerce_after_single_product_summary')) {
    // Get the current product URL 
    $product_url = get_permalink($product->get_id());
    // Get the current product title
    $product_title = $product->get_title();
    // Create WhatsApp message
    $whatsapp_message = "I want to buy this product: " .$product_url;
    // URL encode the message
    $whatsapp_message = urlencode($whatsapp_message);
    // Create WhatsApp URL
    $whatsapp_url = "https://api.whatsapp.com/send?phone=919991112299&text=" . $whatsapp_message;

    // Output the WhatsApp button
    echo '<div class="whatsapp-button">';
    echo '<a href="' . $whatsapp_url . '" target="_blank" class="button whatsappbtn"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512">
                <path fill="currentColor" d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"></path>
            </svg> Buy on WhatsApp</a>';
    echo '</div>';
		
	$codes = get_the_terms( $product->get_id(), 'code' );
	
$code_names = '';
if ( $codes && ! is_wp_error( $codes ) ) {
	foreach ( $codes as $codess ) {
		$code_names = $codess->slug;
		$code_titles = $codess->name;
	}
}
if ( has_term( array( 'ignou-cbcs-help-books', 'ignou-help-books' ), 'product_cat', $product->get_id() ) ) {
    
	$args = array(
		'post_type' => 'product',
		'posts_per_page' => 1, // To get just one product
		'tax_query' => array(
			'relation' => 'AND',
			array(
				'taxonomy' => 'product_cat',
				'field' => 'slug',
				'terms' => array('ignou-cbcs-solved-assignments', 'ignou-solved-assignments'),
			),
			array(
				'taxonomy' => 'code',
				'field' => 'slug',
				'terms' => array($code_names),
			),

		),
	);
	$query = new WP_Query($args);
	if ($query->have_posts()) {
		while ($query->have_posts()) {
			$query->the_post(); 
			echo '<div class="buyrelated">Also Buy Your Assignment or Readymade Projects</div>';
			echo '<div class="extra-btn">
				<a href="'.get_the_permalink().'">Buy '.$code_titles.' Assignment</a>
				<a href="'.site_url().'/ignou-projects/">Buy Readymade Projects</a>
			</div>';
		}
	}
	wp_reset_postdata();	
}

if ( has_term( array( 'ignou-solved-assignments', 'ignou-cbcs-solved-assignments' ), 'product_cat', $product->get_id() ) ) {
	$args = array(
		'post_type' => 'product',
		'posts_per_page' => 1, // To get just one product
		'tax_query' => array(
			'relation' => 'AND',
			array(
				'taxonomy' => 'product_cat',
				'field' => 'slug',
				'terms' => array('ignou-ba-help-books', 'ignou-help-books', 'ignou-cbcs-help-books'),
			),
			array(
				'taxonomy' => 'code',
				'field' => 'slug',
				'terms' => array($code_names),
			),

		),
	);
	
	$query = new WP_Query($args);;
	
	if ($query->have_posts()) {
		while ($query->have_posts()) {
			$query->the_post(); 
			echo '<div class="buyrelated">Also Buy Your Help Book or Bulk Assignments</div>';
			echo '<div class="extra-btn">
				<a href="'.get_the_permalink().'">Buy '.$code_titles.' Help Book</a>
				<a href="'.site_url().'/handwritten-scan-soft-hard-copy/">Buy Bulk Assignments (Soft or Hard) Copy</a>
			</div>';
		}
	}
	
	wp_reset_postdata();	
}

if ( has_term( array( 'ignou-projects' ), 'product_cat', $product->get_id() ) ) {
	echo '<div class="extra-btn">
			<div style="margin: 0 0 16px;">Are You Looking for Customized Project Report / Synopsis?</div>
				<a href="'.site_url().'/ignou-customized-projects/" style="margin:0!important;">Buy '.$code_titles.' Customized Project</a>
			</div>';
}

		
	}
}
add_action('woocommerce_after_add_to_cart_button', 'add_whatsapp_button_after_add_to_cart');

// Display Copyright on Footer
if ( ! function_exists( 'et_get_original_footer_credits' ) ) :
    function et_get_original_footer_credits() {
		$date = date('Y');
		$site = get_bloginfo('name');
        echo '<div class="copyright-footer"><span>&copy; '. $date . '. All Rights Reserved by <a href="'.home_url().'">'.$site.'</a></div>';
    }
  endif;
  

add_action( 'woocommerce_order_list_table_extra_tablenav', 'woaf_show_filters_content', 10, 2 );

function woaf_show_filters_content()
{
	$output = '';
		$output .= '<form action=""><div class="woaf_special_order_filter_wrapper">';
			$output .= "<div class='woaf_special_order_filter'>";
			$per_column = get_option( 'woaf_per_column' );
			$per_column = ($per_column) ? $per_column : '4';
			
			$output .= '<div class="inline_block">';
						$output .= '<div class="order_block_wrapper date_range">';
						$output .= '<input type="date" id="woaf_filter_start_date" name="woaf_filter_start_date" value="' . (isset($_GET['woaf_filter_start_date']) ? esc_attr($_GET['woaf_filter_start_date']) : '') . '"  placeholder="'.__( 'Start date', 'woaf-plugin' ).'">';
						$output .= '<input type="date" id="woaf_filter_end_date"  name="woaf_filter_end_date" value="' . (isset($_GET['woaf_filter_end_date']) ? esc_attr($_GET['woaf_filter_end_date']) : '') . '" placeholder="'.__( 'End date', 'woaf-plugin' ).'">';
						$output .= '</div>';
					
			$output .= '</div>';
			
			$output .= '<div class="filter_buttons">';
				$output .= '<input name="filter_action" class="button" value="'.__( 'Apply', 'woaf-plugin' ).'" type="submit">';
				$output .= '<input name="filter_clear" class="button" value="'.__( 'Clear', 'woaf-plugin' ).'" id="filter_clear" type="button">';
			$output .= '</div>';
// 			$output .= '<div class="cledarfix"></div>';
		$output .= '</div></form><style> .woocommerce_page_wc-orders .actions {display:flex;} .woocommerce_page_wc-orders input { height:16px !important }</style>'; // .woaf_special_order_filter_wrapper


	echo $output;
}

add_filter( 'woocommerce_order_list_table_prepare_items_query_args', 'woaf_filter_order_list_table_prepare_items_query_args' );

function woaf_filter_order_list_table_prepare_items_query_args($query_vars)
{   
	$get = $_GET;

	//order status
	if ( isset($get['post_status']) && !empty($get['post_status']) && is_array($get['post_status']) ) {
		foreach ($get['post_status'] as $key => $value) {
			$query_vars['post_status'][] = sanitize_text_field($value);
		}
	}

	if ( isset($get['woaf_filter_start_date']) && isset($get['woaf_filter_end_date']) ) {
		$from = explode( '-', sanitize_text_field( $_GET['woaf_filter_start_date'] ) );
		$to   = explode( '-', sanitize_text_field( $_GET['woaf_filter_end_date'] ) );

		$from = array_map( 'intval', $from );
		$to   = array_map( 'intval', $to );

		if ( 3 === count( $to )    && 3 === count( $from ) ) {
			list( $year_from, $month_from, $day_from ) = $from;
			list( $year_to, $month_to, $day_to )       = $to;

			$query_vars['date_query'] = 
			[
				'after' => array(
					'year'  => $year_from,
					'month' => $month_from,
					'day'   => $day_from,
				),
				'before' => array(
					'year'  => $year_to,
					'month' => $month_to,
					'day'   => $day_to,
				),
				'inclusive' => apply_filters( 'woo_orders_filterby_date_range_query_is_inclusive', true ),
				// 'column'    => apply_filters( 'woo_orders_filterby_date_query_column', 'post_date' ),
			];
		}
	}
	return $query_vars;
}
  
  
  function enqueue_otp_scripts() {
    if (is_account_page()) {
        wp_enqueue_script('otp-verification', get_stylesheet_directory_uri() . '/js/otp.js', array('jquery'), '1.1.2', true);
        wp_localize_script('otp-verification', 'otp_ajax_object', array('ajax_url' => admin_url('admin-ajax.php')));
    }
}
add_action('wp_enqueue_scripts', 'enqueue_otp_scripts');

function is_phone_number_registered($phone) {
    
    $meta_key = 'billing_phone';
    $sql = $wpdb->prepare("SELECT user_id FROM $wpdb->usermeta WHERE meta_key ='billing_phone' AND meta_value ='$phone'");
    $results = $wpdb->get_results($sql);
    return !empty($results);
}

// Add phone number and OTP fields to WooCommerce registration form
//add_action('woocommerce_register_form_start', 'add_otp_fields');

function add_otp_fields() {
    // Get the current URL
    $current_url = home_url( $_SERVER['REQUEST_URI'] );
    $target_url = 'https://www.gullybababooks.in/affiliates-registration-form/';
    
    // Check if the current URL matches the target URL
    if ( $current_url != $target_url ) {
    ?>
        <div class="loader-container">
          <div class="loader"></div>
        </div>
        <p class="form-row form-row-wide otp-form-fields">
            <label for="reg_billing_phone"><?php _e('Email', 'woocommerce'); ?> <span class="required">*</span></label>
            <div class="otp_form">
                <div>
                    <input type="text" class="input-text" name="billing_email" id="billing_email" value="<?php if (!empty($_POST['billing_email'])) echo esc_attr($_POST['billing_email']); ?>" />        
                </div>
                <div>
                </div>
            </div>
        </p>
        <p class="form-row form-row-wide otp-form-fields">
            <label for="reg_billing_phone"><?php _e('Phone ( Enter 10 digit mobile number ) ', 'woocommerce'); ?> <span class="required">*</span></label>
            
            <div class="otp_form">
                <div>
                    <input maxlength="10" placeholder="9988776655" type="text" class="input-text" name="billing_phone" id="billing_phone" value="<?php if (!empty($_POST['billing_phone'])) echo esc_attr($_POST['billing_phone']); ?>" />        
                </div>
                <div>
                    <button id="sendOtpButton" class='woocommerce-Button woocommerce-button button wp-element-button woocommerce-form-register__submit'>Send OTP</button>
                </div>
            </div>
        </p>
        <p class="form-row form-row-wide otp-form-fields">
            <label for="reg_otp"><?php _e('Enter OTP ( Received on your email or phone )', 'woocommerce'); ?> <span class="required">*</span></label>
            <div class="otp_form">
                <div>
                    <input placeholder="1234" <?php if(!$_SESSION['otp']) { echo "disabled"; } ?> type="text" class="input-text" name="otp" id="otp" value="<?php if (!empty($_POST['otp'])) echo esc_attr($_POST['otp']); ?>" />
                </div>
                <div>
                    <button id="verify_otp_button" class='woocommerce-Button woocommerce-button button wp-element-button woocommerce-form-register__submit'>Verify OTP</button>
                </div>
            </div>
        </p>
        <style>
            .loader-container {
              position: absolute;
              top: 0;
              left: 0;
              width: 100%;
              height: 100%;
              background-color: rgba(0, 0, 0, 0.5); /* Light black background */
              display: flex;
              justify-content: center;
              align-items: center;
              display:none;
              z-index:1;
            }
            
            .loader {
              border: 8px solid #f3f3f3; /* Light grey */
              border-top: 8px solid #3498db; /* Blue */
              border-radius: 50%;
              width: 50px;
              height: 50px;
              animation: spin 2s linear infinite;
              position: absolute;
              top: 50%;
              left: 50%;
            }
            
            @keyframes spin {
              0% {
                transform: rotate(0deg);
              }
              100% {
                transform: rotate(360deg);
              }
            }

        </style>
    <?php
    }
}


function send_otp() {
    session_start();
    if (isset($_POST['email']) && isset($_POST['mobile'])) {
        $email = sanitize_email($_POST['email']);
        $mobile = sanitize_text_field($_POST['mobile']);
        
        if (email_exists($email)) {
            echo json_encode(array('status' => 'error', 'message' => 'This email is already registered.'));
            wp_die();
        }
        
        global $wpdb;
    
        // Check if the phone number is already registered
        $sql = $wpdb->prepare(
            "SELECT user_id FROM $wpdb->usermeta WHERE meta_key = 'billing_phone' AND meta_value = %s",
            $mobile
        );
        
        $results = $wpdb->get_results($sql);
        
        if(strlen($mobile) != 10) {
            echo json_encode(array('status' => 'error', 'message' => 'Please enter 10 Digit mobile no.'));
            wp_die();
        }
        
        if ($results) {
            echo json_encode(array('status' => 'error', 'message' => 'Mobile number already registered.'));
            wp_die();
        }
        
        $otp = rand(1000, 9999);
        $_SESSION['otp'] = $otp;

        // Send OTP to Email
        $subject = 'Your OTP Code';
        $message = 'Your OTP is ' . $otp;
        wp_mail($email, $subject, $message);

        // Send OTP to Mobile using MSG91 API
        $apiKey = '180222AuZHMnveP59eb5851';
        $templateId = '66682760d6fc0542657e6d32';
        $msg91Url = 'https://control.msg91.com/api/v5/flow/';

        $postData = json_encode(array(
            'template_id' => $templateId,
            'short_url' => '1',
            'recipients' => array(
                array(
                    'mobiles' => '91' . $mobile,
                    'Number' => $otp,
                    // Add more variables if needed based on your template
                )
            )
        ));

        $args = array(
            'body' => $postData,
            'headers' => array(
                'authkey' => $apiKey,
                'Content-Type' => 'application/json'
            ),
        );

        $response = wp_remote_post($msg91Url, $args);

        // Handle response (Optional)
        if (is_wp_error($response)) {
            echo json_encode(array('status' => 'error', 'message' => 'Failed to send OTP'));
        } else {
            echo json_encode(array('status' => 'success', 'message' => 'OTP sent successfully'));
        }

        wp_die();
    }
}
add_action('wp_ajax_send_otp', 'send_otp');
add_action('wp_ajax_nopriv_send_otp', 'send_otp');

function verify_otp() {
    session_start();

    if (isset($_POST['otp'])) {
        $entered_otp = sanitize_text_field($_POST['otp']);

        if (isset($_SESSION['otp'])) {
            if ($entered_otp == $_SESSION['otp']) {
                echo json_encode(array('status' => 'success', 'message' => 'OTP verified successfully'));
                // Unset OTP session after successful verification
                unset($_SESSION['otp']);
            } else {
                echo json_encode(array('status' => 'error', 'message' => $_SESSION['otp']));
            }
        } else {
            echo json_encode(array('status' => 'error', 'message' => 'No OTP session found'));
        }
    }

    wp_die();
}
add_action('wp_ajax_verify_otp', 'verify_otp');
add_action('wp_ajax_nopriv_verify_otp', 'verify_otp');

function add_export_users_button() {
    if (current_user_can('manage_options')) {
        echo '<a href="' . esc_url(admin_url('?action=export_users')) . '" class="button button-primary">Export Users</a>';
    }
}
//add_action('admin_notices', 'add_export_users_button');

function export_users() {
    if (isset($_GET['action']) && $_GET['action'] == 'export_users') {
        if (!current_user_can('manage_options')) {
            return;
        }

        $users = get_users();
        $filename = 'woocommerce_users_' . date('Y-m-d') . '.csv';

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename=' . $filename);
        $output = fopen('php://output', 'w');

        // Define the CSV headers
        $headers = ['ID', 'Username', 'Email', 'First Name', 'Last Name', 'Role'];
        fputcsv($output, $headers);

        // Loop through users and write to CSV
        foreach ($users as $user) {
            $user_data = [
                $user->ID,
                $user->user_login,
                $user->user_email,
                $user->first_name,
                $user->last_name,
                implode(', ', $user->roles),
            ];
            fputcsv($output, $user_data);
        }

        fclose($output);
        exit;
    }
}
add_action('admin_init', 'export_users');

// Display attribute value for simple products in cart and checkout
add_filter( 'woocommerce_get_item_data', 'display_attribute_value_in_cart_and_checkout', 10, 2 );
function display_attribute_value_in_cart_and_checkout( $item_data, $cart_item ) {
    // Get the product ID
    $product = wc_get_product( $cart_item['product_id'] );
    
    // Check if the product is of type "simple"
    if ( $product && $product->is_type( 'simple' ) ) {
        // Get the attribute value (change 'pa_color' to your attribute slug)
        $attributes = $product->get_attributes();
        
        // Loop through attributes and get the value
        foreach ( $attributes as $attribute ) {
            if ( $attribute->get_name() == 'pa_languages' ) {
                $values = wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) );
                if ( ! empty( $values ) ) {
                    $item_data[] = array(
                        'name'  => wc_attribute_label( $attribute->get_name() ),
                        'value' => implode( ', ', $values ),
                    );
                }
            }
        }
    }

    return $item_data;
}
// Display attribute value in order details
//add_action( 'woocommerce_order_item_meta_end', 'display_attribute_value_in_order_details', 10, 4 );
function display_attribute_value_in_order_details( $item_id, $item, $order, $plain_text ) {
    // Get the product ID
    $product_id = $item->get_product_id();
    $product = wc_get_product( $product_id );

    // Check if the product is of type "simple"
    if ( $product && $product->is_type( 'simple' ) ) {
        // Get the attribute value (change 'pa_color' to your attribute slug)
        $attributes = $product->get_attributes();
        
        // Loop through attributes and get the value
        foreach ( $attributes as $attribute ) {
            if ( $attribute->get_name() == 'pa_languages' ) { // Change 'pa_color' to your attribute slug
                $values = wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) );
                if ( ! empty( $values ) ) {
                    echo '<p><strong>' . wc_attribute_label( $attribute->get_name() ) . ':</strong> ' . implode( ', ', $values ) . '</p>';
                }
            }
        }
    }
}

// Save attribute value to order item meta
add_action( 'woocommerce_checkout_create_order_line_item', 'save_attribute_value_to_order_item_meta', 10, 4 );
function save_attribute_value_to_order_item_meta( $item, $cart_item_key, $values, $order ) {
    $product = $item->get_product();

    // Check if the product is of type "simple"
    if ( $product && $product->is_type( 'simple' ) ) {
        // Get the attribute value (change 'pa_color' to your attribute slug)
        $attributes = $product->get_attributes();
        
        foreach ( $attributes as $attribute ) {
            if ( $attribute->get_name() == 'pa_languages' ) { // Change 'pa_color' to your attribute slug
                $values = wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) );
                if ( ! empty( $values ) ) {
                    $item->add_meta_data( 'Medium', implode( ', ', $values ), true );
                }
            }
        }
    }
}

// Display custom order item meta in admin order details
//add_action( 'woocommerce_admin_order_item_headers', 'add_custom_order_item_header' );
function add_custom_order_item_header() {
    echo '<th class="item_color">' . __( 'Medium', 'your-text-domain' ) . '</th>';
}

//add_action( 'woocommerce_admin_order_item_values', 'add_custom_order_item_value', 10, 3 );
function add_custom_order_item_value( $_product, $item, $item_id ) {
    $color = wc_get_order_item_meta( $item_id, 'Medium', true );
    echo '<td class="item_color">' . esc_html( $color ) . '</td>';
}

// Style the custom column
add_action( 'admin_head', 'custom_admin_order_item_styles' );
function custom_admin_order_item_styles() {
    echo '<style>
        .widefat .column-item_color {
            width: 10%;
        }
        label[for^="assign_pages["] { display: block;}
    </style>';
}
// End

/**
 * Get product codes for a given product ID.
 *
 * @param int $product_id Product ID.
 * @return array Array of product codes.
 */
function get_product_codes($product_id) {
    $terms = get_the_terms($product_id, 'code');
    $codes = array();

    if ($terms && !is_wp_error($terms)) {
        foreach ($terms as $term) {
            $codes[] = $term->name;
        }
    }

    return $codes;
}

/**
 * Get parent category name for a given product ID.
 *
 * @param int $product_id Product ID.
 * @return string Parent category name.
 */
function get_parent_category_name($product_id) {
    $categories = get_the_terms($product_id, 'product_cat');
    $parent_category_name = '';

    if ($categories && !is_wp_error($categories)) {
        foreach ($categories as $category) {
            if ($category->parent == 0) {
                $parent_category_name = $category->name;
                break;
            }
        }
    }

    return $parent_category_name;
}

/**
 * Display product title, codes, and parent category in mini cart.
 */
//add_filter('woocommerce_cart_item_name', 'display_product_title_and_codes_in_cart', 20, 3);
function display_product_title_and_codes_in_cart($product_name, $cart_item, $cart_item_key) {
    $product_id = $cart_item['product_id'];
    $codes = get_product_codes($product_id);
    $parent_category_name = get_parent_category_name($product_id);

    if (!empty($codes) || !empty($parent_category_name)) {
        $details = !empty($parent_category_name) ? 'Category: ' . $parent_category_name : '';
        $details .= !empty($codes) ? '<br>Code: ' . implode(', ', $codes) : '';
        $product_name .= '<br><small>' . $details . '</small>';
    }

    return $product_name;
}

/**
 * Display product codes and parent category in cart & checkout page.
 */
add_filter('woocommerce_get_item_data', 'display_code_value_in_cart_and_checkout', 10, 2);
function display_code_value_in_cart_and_checkout($item_data, $cart_item) {
    $product_id = $cart_item['product_id'];
    $codes = get_product_codes($product_id);
    $parent_category_name = get_parent_category_name($product_id);

    if (!empty($parent_category_name)) {
        $item_data[] = array(
            'name'  => 'Category',
            'value' => $parent_category_name,
        );
    }

    if (!empty($codes)) {
        $item_data[] = array(
            'name'  => 'Code',
            'value' => implode(', ', $codes),
        );
    }

    return $item_data;
}

/**
 * Display product codes and parent category in order details.
 */
add_action('woocommerce_order_item_meta_end', 'display_code_value_in_order_details', 10, 4);
function display_code_value_in_order_details($item_id, $item, $order, $plain_text) {
    $product_id = $item->get_product_id();
    $codes = get_product_codes($product_id);
    $parent_category_name = get_parent_category_name($product_id);

    if (!empty($parent_category_name)) {
        //echo '<p><strong>Category:</strong> ' . esc_html($parent_category_name) . '</p>';
    }

    if (!empty($codes)) {
        //echo '<p><strong>Code:</strong> ' . implode(', ', $codes) . '</p>';
    }
}

/**
 * Save product codes and parent category to order item meta.
 */
add_action('woocommerce_checkout_create_order_line_item', 'save_code_value_to_order_item_meta', 10, 4);
function save_code_value_to_order_item_meta($item, $cart_item_key, $values, $order) {
    $product_id = $item->get_product_id();
    $codes = get_product_codes($product_id);
    $parent_category_name = get_parent_category_name($product_id);

    if (!empty($parent_category_name)) {
        $item->add_meta_data('Category', $parent_category_name, true);
    }

    if (!empty($codes)) {
        $item->add_meta_data('Code', implode(', ', $codes), true);
    }
}

/**
 * Display custom order item meta in admin order details.
 */
add_action('woocommerce_admin_order_item_headers', 'add_custom_code_order_item_header');
function add_custom_code_order_item_header() {
    echo '<th class="item_category">' . __('Category', 'your-text-domain') . '</th>';
    echo '<th class="item_code">' . __('Code', 'your-text-domain') . '</th>';
}

add_action('woocommerce_admin_order_item_values', 'add_custom_code_order_item_value', 10, 3);
function add_custom_code_order_item_value($_product, $item, $item_id) {
    $category = wc_get_order_item_meta($item_id, 'Category', true);
    $code = wc_get_order_item_meta($item_id, 'Code', true);

    echo '<td class="item_category">' . esc_html($category) . '</td>';
    echo '<td class="item_code">' . esc_html($code) . '</td>';
}

/**
 * Style the custom columns.
 */
add_action('admin_head', 'custom_code_admin_order_item_styles');
function custom_code_admin_order_item_styles() {
    echo '<style>
        .widefat .column-item_category,
        .widefat .column-item_code {
            width: 10%;
        }
    </style>';
}

// Testimonial Post Type //
function testimonials_details() {
    $labels = array(
        'name' => 'Testimonials',
        'singular_name' => 'Testimonials',
        'add_new' => 'Add Testimonial',
        'add_new_item' => 'Add Testimonial',
        'edit_item' => 'Edit Testimonial',
        'new_item' => 'New Testimonial',
        'all_items' => 'All Testimonials',
        'view_item' => 'View Testimonials',
        'search_items' => 'Search Testimonials',
        'not_found' =>  'No Testimonials Found',
        'not_found_in_trash' => 'No Testimonials found in Trash', 
        'parent_item_colon' => '',
        'menu_name' => 'Testimonials',
    );
    
    // register post type
    $args = array(
        'labels' => $labels,
        'public' => false,
        'exclude_from_search' => true,
        'has_archive' => true,
        'show_ui' => true,
        'show_in_admin_bar' => true,
        'show_in_nav_menus' => true,
        'capability_type' => 'post',
        'map_meta_cap' => true,
        'hierarchical' => false,
        'rewrite' => array('slug' => 'testimonials'),
        'query_var' => true,
        'menu_icon' => 'dashicons-admin-comments',
        'menu_position' => 22,
        'supports' => array('title','editor','thumbnail')
    );
    register_post_type( 'testimonials', $args );    
  }
  add_action( 'init', 'testimonials_details' );
  
  // Add Custom Field in Testimonials
  function testimonials_custom_meta_box() {
    add_meta_box('testimonials_meta_box', 'Additional Details', 'testimonials_meta_box_callback', 'testimonials', 'normal', 'high');
  }
  add_action('add_meta_boxes', 'testimonials_custom_meta_box');
  
  function testimonials_meta_box_callback($post) {
    echo '<table width="100%"><tbody>';
    
    echo '<tr>';
    $designation = get_post_meta($post->ID, '_designation', true);
    $star = get_post_meta($post->ID, '_star', true);
    if($star=='') {
      $star='5';
    }
    echo '<td width="10%" style="text-align:right;"><label for="designation">City:</label></td>';
    echo '<td width="40%"><input type="text" id="designation" name="designation" value="' . esc_attr($designation) . '"style="width:100%"></td>';
  
    echo '<td width="10%" style="text-align:right;"><label for="star">Star:</label></td>';
    echo '<td width="40%"><input type="number" id="star" min="1" max="5" name="star" value="' . esc_attr($star) . '"style="width:100%"></td>';
  
    echo '</tr>';
    echo '</tbody></table>';
      
  }
  
  // Save Tour Additional Details in Database
  function testimonials_custom_save_meta_box($post_id) {
    if (isset($_POST['designation'])) {
      $designation = sanitize_text_field($_POST['designation']);
      update_post_meta($post_id, '_designation', $designation);
    }
    if (isset($_POST['star'])) {
      $star = sanitize_text_field($_POST['star']);
      update_post_meta($post_id, '_star', $star);
    }
  }
  add_action('save_post', 'testimonials_custom_save_meta_box');
  
// Shortcode to display testimonails
function testimonials_shortcode() {
    $args = array(
      'post_type'      => 'testimonials',
      'posts_per_page' => 15,
  );
  $testimonials = '';
  $query = new WP_Query( $args );
  if ( $query->have_posts() ) {
      while ( $query->have_posts() ) {
          $query->the_post();
          $title = get_the_title();
          $image = wp_get_attachment_url( get_post_thumbnail_id(get_the_ID()), 'thumbnail' );
          $designation  = get_post_meta(get_the_ID(), '_designation', true);
		  
          $star  = get_post_meta(get_the_ID(), '_star', true);
          $sdesc  = get_the_content();
          $testimonials .= '<div class="testimonials-column"><div class="testimonial_box">
            <div class="photo-and-star">     
            <div class="profile_pic">';
				if($image != '') {			
					$testimonials .= '<img src="'.$image.'" alt="'.$title.'">';
				}
			  	else {
					$testimonials .= '<img src="'.site_url().'/wp-content/uploads/2024/05/user.jpg" alt="'.$title.'">';
			  	}
			 $testimonials .= '</div>

          <div class="testi-card_rating">';
          
          if($star=='5') {
            $testimonials .= '<i class="et-pb-icon"></i><i class="et-pb-icon"></i><i class="et-pb-icon"></i><i class="et-pb-icon"></i><i class="et-pb-icon"></i>';
          }
          if($star=='4') {
            $testimonials .= '<i class="et-pb-icon"></i><i class="et-pb-icon"></i><i class="et-pb-icon"></i><i class="et-pb-icon"></i><i class="et-pb-icon grey"></i>';
          }
          if($star=='3') {
            $testimonials .= '<i class="et-pb-icon"></i><i class="et-pb-icon"></i><i class="et-pb-icon"></i><i class="et-pb-icon grey"></i><i class="et-pb-icon grey"></i>';
          }
          if($star=='2') {
            $testimonials .= '<i class="et-pb-icon"></i><i class="et-pb-icon"></i><i class="et-pb-icon grey"></i><i class="et-pb-icon grey"></i><i class="et-pb-icon grey"></i>';
          }
          if($star=='1') {
            $testimonials .= '<i class="et-pb-icon"></i><i class="et-pb-icon grey"></i><i class="et-pb-icon grey"></i><i class="et-pb-icon grey"></i><i class="et-pb-icon grey"></i>';
          }

          $testimonials .= '</div>          
         </div><h3>'.$title .'<small>'. $designation .'</small></h3><p class="addReadMore showlesscontent">'.$sdesc.'</p></div></div>';
      }
  	//$testimonials .= '</div>';
      return $testimonials;
      wp_reset_postdata();
  }
  }
add_shortcode('testimonials_shortcode', 'testimonials_shortcode');


// Shortcode to display testimonails
function video_testimonials() {
    $args = array(
      'post_type'      => 'video-testimonials',
      'posts_per_page' => 10,
  );
  $testimonials = '';
  $query = new WP_Query( $args );
  if ( $query->have_posts() ) {
      while ( $query->have_posts() ) {
          $query->the_post();
          $title = get_the_title();		  
		  $short = get_the_excerpt();		  
          $star  = get_post_meta(get_the_ID(), '_star', true);
		  $vurl = get_field('youtube_video_id', get_the_ID());
          
		  $testimonials .= '<div class="videobox">
		  	<div class="video_thumbnail">
				<a data-id="'.$vurl.'" class="video_id">
					<img src="https://i.ytimg.com/vi/'.$vurl.'/maxresdefault.jpg" alt="'.$title.'">
					<div class="video_overlay"><span class="et-pb-icon"></span></div>
				</a>
			</div>
			<div class="video_desc">
				<div class="video_title">'.$title.'</div>				
				<!--<div class="video_description">'.$short.'</div>
				<a href="https://www.youtube.com/watch?v='.$vurl.'" target="_blank" class="watch_btn">Watch on Youtube</a>-->
			</div>
		  </div>
		  ';
		  
      }

      return $testimonials;
      wp_reset_postdata();
  }
	
  }
add_shortcode('video_testimonials', 'video_testimonials');

// User Role Start
// Hook to add capabilities on theme setup
add_action('after_setup_theme', 'add_custom_capabilities_to_contributors');

function add_custom_capabilities_to_contributors() {
    // Add the custom role 'data_entry' if it doesn't exist
    add_role('data_entry', 'Data Entry', array(
        'read' => true,
        'upload_files' => true, // Allow uploading files (including media)
        'read_attachment' => true, // Allow reading media attachments
        // Add other capabilities as needed
    ));

    // Get the custom role
    $role = get_role('data_entry');
    
    // Check if the role exists
    if ($role) {
        // Define an array of all possible capabilities
        $capabilities = array(
            // Add other capabilities as needed
            'switch_themes', 'edit_themes', 'activate_plugins', 'edit_plugins', 'edit_users', 
            'edit_files', 'manage_options', 'moderate_comments', 'manage_categories', 
            'manage_links', 'import', 'unfiltered_html', 'edit_posts', 
            'edit_others_posts', 'edit_published_posts', 'publish_posts', 'edit_pages', 
            'edit_others_pages', 'edit_published_pages', 'publish_pages', 'edit_private_pages', 
            'read_private_pages', 'edit_private_posts', 'read_private_posts', 'delete_posts', 
            'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'delete_pages', 
            'delete_private_pages', 'delete_published_pages', 'delete_others_pages', 
            'edit_dashboard', 'update_plugins', 'delete_plugins', 'install_plugins', 
            'update_themes', 'install_themes', 'update_core', 'list_users', 'remove_users', 
            'promote_users', 'create_users', 'delete_users', 'unfiltered_upload', 
            'edit_dashboard', 'customize', 'edit_theme_options', 'edit_plugins', 
            'delete_plugins', 'edit_files', 'level_10', 'level_9', 'level_8', 
            'level_7', 'level_6', 'level_5', 'level_4', 'level_3', 'level_2', 'level_1', 
            'level_0',
            // WooCommerce Product Capabilities
            'edit_product', 'read_product', 'delete_product', 
            'edit_products', 'edit_others_products', 'publish_products', 'read_private_products', 
            'delete_products', 'delete_private_products', 'delete_published_products', 
            'delete_others_products', 'edit_private_products', 'edit_published_products', 
            // WooCommerce Order Capabilities
            'edit_shop_order', 'read_shop_order', 'delete_shop_order', 
            'edit_shop_orders', 'edit_others_shop_orders', 'publish_shop_orders', 'read_private_shop_orders', 
            'delete_shop_orders', 'delete_private_shop_orders', 'delete_published_shop_orders', 
            'delete_others_shop_orders', 'edit_private_shop_orders', 'edit_published_shop_orders', 
            // WooCommerce Coupon Capabilities
            'edit_shop_coupon', 'read_shop_coupon', 'delete_shop_coupon', 
            'edit_shop_coupons', 'edit_others_shop_coupons', 'publish_shop_coupons', 'read_private_shop_coupons', 
            'delete_shop_coupons', 'delete_private_shop_coupons', 'delete_published_shop_coupons', 
            'delete_others_shop_coupons', 'edit_private_shop_coupons', 'edit_published_shop_coupons',
            'manage_product_terms', 'edit_product_terms', 'delete_product_terms', 'assign_product_terms',
            // Custom WooCommerce Capabilities
            'view_woocommerce_reports', 'manage_woocommerce', 'view_woocommerce_orders', 
            'view_woocommerce_customers', 'view_woocommerce_abandoned_carts', 'view_woocommerce_settings'
        );

        // Add all capabilities to the custom role
        foreach ($capabilities as $cap) {
            $role->add_cap($cap);
        }
    }
}

// Hook the function to run when the theme is activated
// add_action('after_switch_theme', 'add_custom_capabilities_to_contributors');


add_action('init', 'add_custom_capabilities_to_contributors');

// This Function works on Admin Menu Main and sub Menu Start
function restrict_admin_menu_for_specific_users() {
    global $wpdb;

    // Define the meta key
    $meta_key = 'access_products';
    
    // Prepare the SQL query
    $queries = $wpdb->prepare("
        SELECT user_id
        FROM $wpdb->usermeta
        WHERE meta_key = %s
    ", $meta_key);
    
    // Execute the query
    $user_ids = $wpdb->get_col($queries);
    
    $restricted_users = $user_ids;
    
    $logged_in = wp_get_current_user(); // Check Logged in User
    
    if (in_array(get_current_user_id(), $restricted_users) && $logged_in->roles[0] == 'data_entry') {
        global $menu, $submenu;
        
        // echo "<pre>";
        // print_r($menu);
        // die;

        $userpermissions = [];
        $orderspermissions = [];
        $postPermissions = [];
        $mediaPermissions = [];
        $pagesPermissions = [];
        $formsPermissions = [];
        $exportPermissions = [];
        $pluginPermissions = [];
        $comboDiscountPermissions = [];
        $seoPermissions = [];
        $codesnippetsPermissions = [];
        $salesreportPermissions = [];
        $accessAbandonedPermissions = [];
        
        if (get_user_meta($logged_in->ID, 'access_products', true)) {
            $userpermissions = get_user_meta($logged_in->ID, 'access_products', true);
        }
        
        if (get_user_meta($logged_in->ID, 'access_orders', true)) {
            $orderspermissions = get_user_meta($logged_in->ID, 'access_orders', true);
        }
        
        if (get_user_meta($logged_in->ID, 'access_post', true)) {
            $postPermissions = get_user_meta($logged_in->ID, 'access_post', true);
        }
        
        if (get_user_meta($logged_in->ID, 'access_media', true)) {
            $mediaPermissions = get_user_meta($logged_in->ID, 'access_media', true);
        }
        
        if (get_user_meta($logged_in->ID, 'access_pages', true)) {
            $pagesPermissions = get_user_meta($logged_in->ID, 'access_pages', true);
        }
        
        if (get_user_meta($logged_in->ID, 'access_contact_form', true)) {
            $formsPermissions = get_user_meta($logged_in->ID, 'access_contact_form', true);
        }
        
        if (get_user_meta($logged_in->ID, 'access_export', true)) {
            $exportPermissions = get_user_meta($logged_in->ID, 'access_export', true);
        }
        
        if (get_user_meta($logged_in->ID, 'access_wooCommerce_affiliates_premium', true)) {
            $pluginPermissions = get_user_meta($logged_in->ID, 'access_wooCommerce_affiliates_premium', true);
        }
        
        if (get_user_meta($logged_in->ID, 'access_combo_discount', true)) {
            $comboDiscountPermissions = get_user_meta($logged_in->ID, 'access_combo_discount', true);
        }
        
        if (get_user_meta($logged_in->ID, 'access_yoast_seo', true)) {
            $seoPermissions = get_user_meta($logged_in->ID, 'access_yoast_seo', true);
        }
        
        if (get_user_meta($logged_in->ID, 'access_code_snippets', true)) {
            $codesnippetsPermissions = get_user_meta($logged_in->ID, 'access_code_snippets', true);
        }
        
        if (get_user_meta($logged_in->ID, 'access_sales_report', true)) {
            $salesreportPermissions = get_user_meta($logged_in->ID, 'access_sales_report', true);
        }
        
        if (get_user_meta($logged_in->ID, 'access_abandoned_cart', true)) {
            $accessAbandonedPermissions = get_user_meta($logged_in->ID, 'access_abandoned_cart', true);
        }
    
        if (count($userpermissions) != 0) $userpermissions[] = 'edit.php?post_type=product';
        
        if (count($orderspermissions) != 0) $orderspermissions[] = 'woocommerce';
        
        $permissions = array_merge($postPermissions, $userpermissions, $mediaPermissions, $pagesPermissions, $formsPermissions, $exportPermissions, $pluginPermissions, $orderspermissions, $comboDiscountPermissions, $seoPermissions, $codesnippetsPermissions, $salesreportPermissions, $accessAbandonedPermissions);

        // Allowed menus for the users
        $allowed_menus = $permissions;
        
        $current_user = wp_get_current_user();
        $user_email = $current_user->user_email;
        
        if ($user_email == 'pixel@gullybababooks.in') {
            $allowed_menus[] = 'woocommerce';
        }


        // Remove all menus except the allowed ones
        foreach ($menu as $key => $value) {
            if (!in_array($value[2], $allowed_menus)) {
                remove_menu_page($value[2]);
            }
        }
        
        // Products Start
        $url_to_label = [
            'post-new.php?post_type=product' => 'Add New',
            'edit.php?post_type=product' => 'All Products',
            'codes' => 'Codes',
            'course_category' => 'Course Category',
            'degree' => 'Degrees',
            'languages' => 'Language',
            'program' => 'Programmes',
            'semesters' => 'Semester',
            'subjects' => 'Subjects',
            'years' => 'Years',
            'categories' => 'Categories',
            'tag' => 'Tags',
            'attributes' => 'Attributes',
            'review' => 'Reviews',
        ];
        
        $new_permissions = [];
        $new_permissions[] = 'All Products';
        $new_permissions[] = 'Add New';
    
        foreach($userpermissions as $permission) {
            if (isset($url_to_label[$permission])) {
                $new_permissions[] = $url_to_label[$permission];
            }
        }
        // Product Ends

        // Project Start
        $url_to_label = [
            'post-new.php?post_type=project' => 'Add New',
            'edit.php?post_type=project' => 'All Projects',
        ];
        // Initialize an empty array to hold the new array
        $projects_permissions = [];
        
        // Loop through the original array and check for the existence of each URL
        foreach ($userpermissions as $permission) {
            if (isset($url_to_label[$permission])) {
                $projects_permissions[] = $url_to_label[$permission];
                $projects_permissions[] = 'Categories';
                $projects_permissions[] = 'Tags';
            }
        }
        // Project array End
        
        // Question Paper Start
        $url_to_label = [
            'post-new.php?post_type=question_paper' => 'Add New Question Paper',
            'edit.php?post_type=question_paper' => 'All Question Papers',
        ];
        // Initialize an empty array to hold the new array
        $question_permissions = [];
        
        // Loop through the original array and check for the existence of each URL
        foreach ($userpermissions as $permission) {
            if (isset($url_to_label[$permission])) {
                $question_permissions[] = $url_to_label[$permission];
                $question_permissions[] = 'Codes';
                $question_permissions[] = 'Course Category';
                $question_permissions[] = 'Degrees';
                $question_permissions[] = 'Language';
                $question_permissions[] = 'Programmes';
                $question_permissions[] = 'Semester';
                $question_permissions[] = 'Sessions';
                $question_permissions[] = 'Subjects';
                $question_permissions[] = 'Years';
            }
        }
        // Question Paper End
        
        // Post Start
        $url_to_label = [
            'add_new' => 'Add New Post',
            'category' => 'Categories',
            'tags' => 'Tags',
            'lang' => 'Language',
        ];
        // Initialize an empty array to hold the new array
        $posts_permissions = [];
        
        // Loop through the original array and check for the existence of each URL
        foreach ($postPermissions as $permission) {
            if (isset($url_to_label[$permission])) {
                $posts_permissions[] = $url_to_label[$permission];
            }
        }
        $posts_permissions[] = 'All Posts';
        // Post End
        
        // Sales Report Start
        $url_to_label = [
            'ni-sales-report' => 'Dashboard',
            'ni-order-product' => 'Order Product',
            'ni-category-report' => 'Category Report',
            'ni-summary-report' => 'Summary Report',
            'ni-monthly-sales-report' => 'Monthly Sales Report',
            'ni-analytical-sales-report' => 'Analytical Sales Report',
            'ni-order-status-report' => 'Order Status Report',
            'ni-product-analysis-report' => 'Product Analysis',
        ];
        // Initialize an empty array to hold the new array
        $report_permissions = [];
        
        // Loop through the original array and check for the existence of each URL
        foreach ($salesreportPermissions as $permission) {
            if (isset($url_to_label[$permission])) {
                $report_permissions[] = $url_to_label[$permission];
            }
        }
        // Sales Report End
        
        // Media Start
        $url_to_label = [
            'add_new' => 'Add New Media File',
        ];
        // Initialize an empty array to hold the new array
        $media_permissions = [];
        
        // Loop through the original array and check for the existence of each URL
        foreach ($mediaPermissions as $permission) {
            if (isset($url_to_label[$permission])) {
                $media_permissions[] = $url_to_label[$permission];
            }
        }
        $media_permissions[] = 'Library';
        // Media End
        
        // Pages Start
        $url_to_label = [
            'add_new' => 'Add New Page',
        ];
        // Initialize an empty array to hold the new array
        $pages_permissions = [];
        
        // Loop through the original array and check for the existence of each URL
        foreach ($pagesPermissions as $permission) {
            if (isset($url_to_label[$permission])) {
                $pages_permissions[] = $url_to_label[$permission];
            }
        }
        $pages_permissions[] = 'All Pages';
        // Pages End
        
        $url_to_label = [
            'cart' => 'Abandoned Carts',
        ];
        
        // Initialize an empty array to hold the new array
        // $wocommerce_permissions = [];
        // // Loop through the original array and check for the existence of each URL
        // foreach ($orderspermissions as $permission) {
        //     if (isset($url_to_label[$permission])) {
        //         $wocommerce_permissions[] = $url_to_label[$permission];
        //     }
        // }
        
       $exportPermissions = [
            'Export Products',
            'Export Orders',
            'Export Orders by State and City',
            'Export Abandoned Carts',
            'Export Not Downloadable Products',
            'Export Question Papers',
            'Export Posts',
        ];
        
        // Restrict submenus under Products
        $allowed_submenus = array();

        if (!empty($new_permissions)) {
            $allowed_submenus['edit.php?post_type=product'] = $new_permissions;
        }
        if (!empty($projects_permissions)) {
            $allowed_submenus['edit.php?post_type=project'] = $projects_permissions;
        }
        if (!empty($question_permissions)) {
            $allowed_submenus['edit.php?post_type=question_paper'] = $question_permissions;
        }
        if (!empty($posts_permissions)) {
            $allowed_submenus['edit.php'] = $posts_permissions;
        }
        if (!empty($media_permissions)) {
            $allowed_submenus['upload.php'] = $media_permissions;
        }
        if (!empty($pages_permissions)) {
            $allowed_submenus['edit.php?post_type=page'] = $pages_permissions;
        }

        if (!empty($exportPermissions)) {
            $allowed_submenus['custom-product-export'] = $exportPermissions;
        }
        
        if (!empty($salesreportPermissions)) {
            $allowed_submenus['ni-sales-report'] = $report_permissions;
        }
        
        unset($submenu['woocommerce'][0]);
        
        foreach ($submenu['woocommerce'] as $key => $value) {
            // Remove submenu if the link is "wpcd-category-discount"
            if ($value[2] === 'wpcd-category-discount') {
                if (!in_array('category_discount', $orderspermissions)) {
                    unset($submenu['woocommerce'][$key]);
                }
            }
        
            // Remove submenu if the title contains "Upgrade to Pro!"
            if (strpos($value[0], 'Upgrade to Pro!') !== false) {
                if (!in_array('abandoned_cart', $orderspermissions)) {
                    unset($submenu['woocommerce'][$key]);
                }
            }
        
            // Remove submenu if the description is "Pixel Manager"
            if ($value[3] === 'Pixel Manager') {
                unset($submenu['woocommerce'][$key]);
            }
            
            if ($value[0] === 'Customers') {
                unset($submenu['woocommerce'][$key]);
            }
            
            if ($value[0] === 'Settings') {
                unset($submenu['woocommerce'][$key]);
            }
            
            if ($value[0] === 'Status') {
                unset($submenu['woocommerce'][$key]);
            }
            
            if ($value[3] === 'Extensions') {
                unset($submenu['woocommerce'][$key]);
            }
            
            if ($value[0] === 'Reports') {
                unset($submenu['woocommerce'][$key]);
            }
        }
        
        // echo "<pre>";
        // print_r($submenu);
        // die;
        foreach ($submenu as $parent_slug => $submenus) {
            if (isset($allowed_submenus[$parent_slug])) {
                foreach ($submenus as $key => $submenu_item) {
                    if (!in_array($submenu_item[0], $allowed_submenus[$parent_slug])) {
                        unset($submenu[$parent_slug][$key]);
                    }
                }
            }
        }
    }
}
add_action('admin_menu', 'restrict_admin_menu_for_specific_users', 999);
// This Function works on Admin Menu Main and sub Menu End

// This Function works on Product List page Start
function filter_category_on_product_list($query) {
    global $wpdb;

    // Define the meta key
    $meta_key = 'access_products';
    
    // Prepare the SQL query
    $queries = $wpdb->prepare("
        SELECT user_id
        FROM $wpdb->usermeta
        WHERE meta_key = %s
    ", $meta_key);
    
    // Execute the query
    $user_ids = $wpdb->get_col($queries);
    $restricted_users = $user_ids;
    
    $logged_in = wp_get_current_user(); // Check Logged in User
    
    if(is_admin() && $query->is_main_query() 
        && $query->get('post_type') == 'product' 
        && in_array(get_current_user_id(), $restricted_users)
        && $logged_in->roles[0] == 'data_entry'
    ) {
        $taxonomy = 'product_cat';
            
        $manager = get_userdata($logged_in->ID); // Set Logged in User ID as Manager
        $userpermissions = get_user_meta($logged_in->ID, 'access_products', true);
        $allowed_terms = [];
        
        foreach($userpermissions as $permissions)
        {
            if ($permissions == 'add_assignments' || $permissions == 'edit_assignments') {
                $allowed_terms[] = 'ignou-solved-assignments';
                $allowed_terms[] = 'ignou-cbcs-solved-assignments';
            }
            
            if ($permissions == 'add_projects'|| $permissions == 'edit_projects') {
                $allowed_terms[] = 'ignou-customized-projects-prepared-for-you';
                $allowed_terms[] = 'ignou-projects';
            }
            
            if ($permissions == 'add_combo'|| $permissions == 'edit_combo') {
                $allowed_terms[] = 'ignou-combos';
            }
            
            if ($permissions == 'add_helpbook'|| $permissions == 'edit_helpbook') {
                $allowed_terms[] = 'ignou-help-books';
                $allowed_terms[] = 'ignou-cbcs-help-books';
            }
        }
        
        $terms = $allowed_terms;
        $term_ids = array();
        foreach ($terms as $term) {
            $term_obj = get_term_by('slug', $term, $taxonomy);
            if ($term_obj) {
                $term_id = $term_obj->term_id;
                $subcategories = get_terms(array(
                    'taxonomy' => $taxonomy,
                    'child_of' => $term_id,
                    'hide_empty' => false,
                    'fields' => 'ids',
                ));
                $term_ids = array_merge($term_ids, array($term_id), $subcategories);
            }
        }
        $query->set('tax_query', array(
            array(
                'taxonomy' => $taxonomy,
                'field' => 'term_id',
                'terms' => $term_ids,
                'operator' => 'IN'
            )
        ));
    }
}
add_action('pre_get_posts', 'filter_category_on_product_list');
// This Function works on Product List page End

function hide_other_product_categories_for_users($terms, $taxonomy, $args) {
    $restricted_users = array(83922, 83919);
    if (in_array(get_current_user_id(), $restricted_users) && $taxonomy == 'product_cat') {
        $allowed_terms = array('ignou-solved-assignments', 'ignou-cbcs-solved-assignments');
        $allowed_term_ids = array();

        foreach ($allowed_terms as $allowed_term) {
            $term_obj = get_term_by('slug', $allowed_term, 'product_cat');
            if ($term_obj) {
                $allowed_term_id = $term_obj->term_id;
                $subcategories = get_terms(array(
                    'taxonomy' => 'product_cat',
                    'child_of' => $allowed_term_id,
                    'hide_empty' => false,
                ));
                $allowed_term_ids[] = $allowed_term_id;
                $allowed_term_ids = array_merge($allowed_term_ids, wp_list_pluck($subcategories, 'term_id'));
            }
        }

        $terms = array_filter($terms, function($term) use ($allowed_term_ids) {
            return in_array($term->term_id, $allowed_term_ids);
        });
    }
    return $terms;
}
add_filter('get_terms', 'hide_other_product_categories_for_users', 10, 3);

// This Function works on PRoduct View Category Checkbox Start
function restrict_product_category_checkbox() {
    global $wpdb;

    // Define the meta key
    $meta_key = 'access_products';
    
    // Prepare the SQL query
    $queries = $wpdb->prepare("
        SELECT user_id
        FROM $wpdb->usermeta
        WHERE meta_key = %s
    ", $meta_key);
    
    // Execute the query
    $user_ids = $wpdb->get_col($queries);

    $restricted_users = $user_ids;
    global $post;
    // print_r($post->ID);
    // die;
    $logged_in = wp_get_current_user(); // Check Logged in User
    if (in_array(get_current_user_id(), $restricted_users) && $logged_in->roles[0] == 'data_entry') {
        $taxonomy = 'product_cat';
        
        $manager = get_userdata($logged_in->ID); // Set Logged in User ID as Manager
        $userpermissions = get_user_meta($logged_in->ID, 'access_products', true);
        $allowed_terms = [];
		
		// Added 31-03-2025
		if (!is_array($userpermissions)) {
			$userpermissions = [];
		}
        
        foreach($userpermissions as $permissions)
        {
            if ($permissions == 'add_assignments' || $permissions == 'edit_assignments') {
                $allowed_terms[] = 'ignou-solved-assignments';
                $allowed_terms[] = 'ignou-cbcs-solved-assignments';
            }
            
            if ($permissions == 'add_projects' || $permissions == 'edit_projects') {
                $allowed_terms[] = 'ignou-customized-projects-prepared-for-you';
                $allowed_terms[] = 'ignou-projects';
            }
            
            if ($permissions == 'add_combo' || $permissions == 'edit_combo') {
                $allowed_terms[] = 'ignou-combos';
            }
            
            if ($permissions == 'add_helpbook' || $permissions == 'edit_helpbook') {
                $allowed_terms[] = 'ignou-help-books';
                $allowed_terms[] = 'ignou-cbcs-help-books';
            }
        }
        
        $allowed_term_ids = array();
        
        $logged_in = wp_get_current_user();
        $orderspermissions = [];
        if (get_user_meta($logged_in->ID, 'access_orders', true)) {
            $orderspermissions = get_user_meta($logged_in->ID, 'access_orders', true);
        }

        foreach ($allowed_terms as $allowed_term) {
            $term_obj = get_term_by('slug', $allowed_term, $taxonomy);
            if ($term_obj) {
                $allowed_term_id = $term_obj->term_id;
                $subcategories = get_terms(array(
                    'taxonomy' => $taxonomy,
                    'child_of' => $allowed_term_id,
                    'hide_empty' => false,
                ));
                $allowed_term_ids[] = $allowed_term_id;
                $allowed_term_ids = array_merge($allowed_term_ids, wp_list_pluck($subcategories, 'term_id'));
            }
        }

        echo '<script type="text/javascript">
            jQuery(document).ready(function($) {
                $("#product_catchecklist input[type=checkbox]").each(function() {
                    if (!(' . json_encode($allowed_term_ids) . ').includes(parseInt($(this).val()))) {
                        $(this).prop("disabled", true).closest("li").hide();
                    } else {
                        $(this).prop("disabled", false);
                    }
                });
                
                if (!(' . json_encode($orderspermissions) . ').includes("edit_order_status")) {
                    $(".wc-order-status").hide();
                }
                
                if (!(' . json_encode($orderspermissions) . ').includes("edit_user_detail")) {
                    $(".edit_address").hide();
                }
                
                if (!(' . json_encode($orderspermissions) . ').includes("downloadable_product")) {
                    $("#woocommerce-order-downloads").remove();
                }
                
                if (!(' . json_encode($orderspermissions) . ').includes("send_to_shiprocket")) {
                    $("#send-to-shiprocket-btn").remove();
                }
                
                if (!(' . json_encode($orderspermissions) . ').includes("order_note")) {
                    $(".delete_note").remove();
                }
                
                if ((' . json_encode($orderspermissions) . ').includes("view_order")) {
                    $("form#order button").remove();
                    $("form#order a").remove();
                    $("form#order #order_custom").remove();
                    $("form#order input[type=hidden]").remove();
                    $("form#wc-orders-filter .bulkactions").remove();
                }
                
                if (!(' . json_encode($orderspermissions) . ').includes("woocommerce")) {
                    $("a").each(function() {
                        if ($(this).attr("href") == "admin.php?page=wc-orders") {
                            $(this).remove();
                        }
                    });
                }
                
                if (!(' . json_encode($orderspermissions) . ').includes("refund-button")) {
                    $(".refund-items").remove();
                }
            });
        </script>';
    } 
	//else if(@$post->ID && $logged_in->roles[0] == 'data_entry') {
	else if ( isset($post) && $post instanceof WP_Post && $logged_in->roles[0] == 'data_entry' ) {
        $terms = get_the_terms($post->ID, 'product_cat');
        $taxonomy = 'product_cat';

        foreach($terms as $term) {
            $allowed_terms[] = $term->slug;
        }
        
        $allowed_term_ids = array();
        foreach ($allowed_terms as $allowed_term) {
            $term_obj = get_term_by('slug', $allowed_term, $taxonomy);
            if ($term_obj) {
                $allowed_term_id = $term_obj->term_id;
                $subcategories = get_terms(array(
                    'taxonomy' => $taxonomy,
                    'child_of' => $allowed_term_id,
                    'hide_empty' => false,
                ));
                $allowed_term_ids[] = $allowed_term_id;
                $allowed_term_ids = array_merge($allowed_term_ids, wp_list_pluck($subcategories, 'term_id'));
            }
        }

        echo '<script type="text/javascript">
            jQuery(document).ready(function($) {
                $("#product_catchecklist input[type=checkbox]").each(function() {
                    if (!(' . json_encode($allowed_term_ids) . ').includes(parseInt($(this).val()))) {
                        $(this).prop("disabled", true).closest("li").hide();
                    } else {
                        $(this).prop("disabled", false);
                    }
                });
            });
        </script>';
    }
}

add_action('admin_footer', 'restrict_product_category_checkbox');
// This Function works on PRoduct View Category Checkbox Start

function restrict_category_page_view_for_users() {
    $restricted_users = array(83922, 83919);
    if (is_admin() && in_array(get_current_user_id(), $restricted_users)) {
        $screen = get_current_screen();
        if ($screen->id == 'edit-product_cat') {
            add_filter('get_terms', 'hide_other_product_categories_for_users', 10, 3);
        }
    }
}
add_action('current_screen', 'restrict_category_page_view_for_users');

// Permissions to Edit from Header
function restrict_edit_product_link($link, $post_id) {
    global $wpdb;

    // Define the meta key
    $meta_key = 'access_products';
    
    // Prepare the SQL query
    $queries = $wpdb->prepare("
        SELECT user_id
        FROM $wpdb->usermeta
        WHERE meta_key = %s
    ", $meta_key);
    
    // Execute the query
    $user_ids = $wpdb->get_col($queries);
    
    $restricted_users = $user_ids;

    $logged_in = wp_get_current_user(); // Check Logged in User
    
    if (in_array(get_current_user_id(), $restricted_users) && $logged_in->roles[0] == 'data_entry') {
        // $allowed_categories = array('ignou-solved-assignments', 'ignou-cbcs-solved-assignments');
        $taxonomy = 'product_cat';
        
        $manager = get_userdata($logged_in->ID); // Set Logged in User ID as Manager
        $userpermissions = get_user_meta($logged_in->ID, 'access_products', true);
        $allowed_terms = [];
        
        foreach($userpermissions as $permissions)
        {
            if ($permissions == 'add_assignments' || $permissions == 'edit_assignments') {
                $allowed_terms[] = 'ignou-solved-assignments';
                $allowed_terms[] = 'ignou-cbcs-solved-assignments';
            }
            
            if ($permissions == 'add_projects' || $permissions == 'edit_projects') {
                $allowed_terms[] = 'ignou-customized-projects-prepared-for-you';
                $allowed_terms[] = 'ignou-projects';
            }
            
            if ($permissions == 'add_combo' || $permissions == 'edit_combo') {
                $allowed_terms[] = 'ignou-combos';
            }
            
            if ($permissions == 'add_helpbook' || $permissions == 'edit_helpbook') {
                $allowed_terms[] = 'ignou-help-books';
                $allowed_terms[] = 'ignou-cbcs-help-books';
            }
        }
        
        $terms = wp_get_post_terms($post_id, 'product_cat', array('fields' => 'slugs'));

        $is_allowed = false;
        foreach ($allowed_terms as $allowed_category) {
            if (in_array($allowed_category, $terms)) {
                $is_allowed = true;
                break;
            }
        }

        if (!$is_allowed) {
            return '';
        }
        
        ?>
        
        <script type="text/javascript">
            // var td = document.querySelectorAll('#the-list .name .row-title');
            // td.forEach(function(row) {
            //     row.setAttribute('href', "#");
            // });
        </script>
        
        <?php
    }
    
    return $link;
}
// add_filter('get_edit_post_link', 'restrict_edit_product_link', 25, 2);
// Permissions to Edit from Header

function restrict_edit_category_link($link, $term_id) {
    $restricted_users = array(83922, 83919);
    
    if (in_array(get_current_user_id(), $restricted_users)) {
        $allowed_categories = array('ignou-solved-assignments', 'ignou-cbcs-solved-assignments');
        $term = get_term($term_id, 'product_cat');

        $is_allowed = false;
        if ($term && in_array($term->slug, $allowed_categories)) {
            $is_allowed = true;
        } else {
            foreach ($allowed_categories as $allowed_category) {
                $parent_term = get_term_by('slug', $allowed_category, 'product_cat');
                if ($parent_term && term_is_ancestor_of($parent_term->term_id, $term_id, 'product_cat')) {
                    $is_allowed = true;
                    break;
                }
            }
        }

        if (!$is_allowed) {
            return '';
        }
    }
    return $link;
}
add_filter('edit_term_link', 'restrict_edit_category_link', 10, 2);

// Edit permissions Start
function remove_edit_button_based_on_category($actions, $post) {
    global $wpdb;

    // Define the meta key
    $meta_key = 'access_products';
    
    // Prepare the SQL query
    $queries = $wpdb->prepare("
        SELECT user_id
        FROM $wpdb->usermeta
        WHERE meta_key = %s
    ", $meta_key);
    
    // Execute the query
    $user_ids = $wpdb->get_col($queries);
    
    $restricted_users = $user_ids;
    $logged_in = wp_get_current_user();
    
    if (in_array(get_current_user_id(), $restricted_users) && $logged_in->roles[0] == 'data_entry') {
        // Check if it's the custom post type you are targeting
        if ($post->post_type == 'product') {
            // Get the categories (terms) of the current post
            $terms = get_the_terms($post->ID, 'product_cat');
            $categories = array();
    
            // Loop through each term and get the category slug
            if ($terms && !is_wp_error($terms)) {
                foreach ($terms as $term) {
                    $categories[] = $term->slug;
                }
            }
    
            // Get the logged-in user information
            $userpermissions = get_user_meta($logged_in->ID, 'access_products', true);
            $allowed_terms = array();
    
            // Define allowed terms based on user permissions
            if ($userpermissions && is_array($userpermissions)) {
                foreach ($userpermissions as $permissions) {
                    if ($permissions == 'edit_assignments') {
                        $allowed_terms[] = 'ignou-solved-assignments';
                        $allowed_terms[] = 'ignou-cbcs-solved-assignments';
                    }
                    if ($permissions == 'edit_projects') {
                        $allowed_terms[] = 'ignou-customized-projects-prepared-for-you';
                        $allowed_terms[] = 'ignou-projects';
                    }
                    if ($permissions == 'edit_combo') {
                        $allowed_terms[] = 'ignou-combos';
                    }
                    if ($permissions == 'edit_helpbook') {
                        $allowed_terms[] = 'ignou-help-books';
                        $allowed_terms[] = 'ignou-cbcs-help-books';
                    }
                }
            }
    
            // Check if any of the post's categories are in the allowed terms
            foreach ($categories as $category) {
                if (in_array($category, $allowed_terms)) {
                    return $actions; // If any category is allowed, return the actions as they are
                }
            }
    
            // If none of the categories are allowed, remove the edit link
            unset($actions['edit']);
            unset($actions['inline hide-if-no-js']);
        }
    
    }
    
    return $actions;
}

add_filter('post_row_actions', 'remove_edit_button_based_on_category', 11, 2);
// Edit Permissions End

// Delete permissions Start
function remove_delete_button_based_on_category($actions, $post) {
    global $wpdb;

    // Define the meta key
    $meta_key = 'access_products';
    
    // Prepare the SQL query
    $queries = $wpdb->prepare("
        SELECT user_id
        FROM $wpdb->usermeta
        WHERE meta_key = %s
    ", $meta_key);
    
    // Execute the query
    $user_ids = $wpdb->get_col($queries);
    
    $restricted_users = $user_ids;
    $logged_in = wp_get_current_user();
    
    if (in_array(get_current_user_id(), $restricted_users) && $logged_in->roles[0] == 'data_entry') {
        // Check if it's the custom post type you are targeting
        if ($post->post_type === 'product') {
            // Get the categories (terms) of the current post
            $terms = get_the_terms($post->ID, 'product_cat');
            $categories = array();
    
            // Loop through each term and get the category slug
            if ($terms && !is_wp_error($terms)) {
                foreach ($terms as $term) {
                    $categories[] = $term->slug;
                }
            }
    
            // Get the logged-in user information
            $userpermissions = get_user_meta($logged_in->ID, 'access_products', true);
            $allowed_terms = array();
    
            // Define allowed terms based on user permissions
            if ($userpermissions && is_array($userpermissions)) {
                foreach ($userpermissions as $permissions) {
                    if ($permissions == 'delete_assignments') {
                        $allowed_terms[] = 'ignou-solved-assignments';
                        $allowed_terms[] = 'ignou-cbcs-solved-assignments';
                    }
                    if ($permissions == 'delete_projects') {
                        $allowed_terms[] = 'ignou-customized-projects-prepared-for-you';
                        $allowed_terms[] = 'ignou-projects';
                    }
                    if ($permissions == 'delete_combo') {
                        $allowed_terms[] = 'ignou-combos';
                    }
                    if ($permissions == 'delete_helpbook') {
                        $allowed_terms[] = 'ignou-help-books';
                        $allowed_terms[] = 'ignou-cbcs-help-books';
                    }
                }
            }
    
            // Check if any of the post's categories are in the allowed terms
            $allowed = false;
            foreach ($categories as $category) {
                if (in_array($category, $allowed_terms)) {
                    $allowed = true;
                    break;
                }
            }
    
            // If none of the categories are allowed, remove the 'Trash' action
            if (!$allowed) {
                unset($actions['trash']);
            }
        }
    }
    
    return $actions;
}

add_filter('post_row_actions', 'remove_delete_button_based_on_category', 12, 2);
// Delete Permissions End

function remove_add_order_button_js() {
    // Check if we're on the WooCommerce orders page in the admin
    global $wpdb;

    // Define the meta key
    $meta_key = 'access_products';
    
    // Prepare the SQL query
    $queries = $wpdb->prepare("
        SELECT user_id
        FROM $wpdb->usermeta
        WHERE meta_key = %s
    ", $meta_key);
    
    // Execute the query
    $user_ids = $wpdb->get_col($queries);
    $restricted_users = $user_ids;
    
    $logged_in = wp_get_current_user(); // Check Logged in User
    
    if (in_array(get_current_user_id(), $restricted_users) && $logged_in->roles[0] == 'data_entry') {
        $userpermissions = [];
        if ( get_user_meta($logged_in->ID, 'access_products', true) ) {
            $userpermissions = get_user_meta($logged_in->ID, 'access_products', true);
        }
        
        $permissions = [
            'add_assignments',
            'add_projects',
            'add_combo',
            'add_helpbook'
        ];
        
        // Check if the user has any of the specified permissions
        $has_permission = false;
        foreach ($permissions as $permission) {
            if (in_array($permission, $userpermissions)) {
                $has_permission = true;
                break;
            }
        }
        
        if (!$has_permission) {
            ?>
            <script type="text/javascript">
                jQuery(document).ready(function($) {
                    // Hide the "Add New" button
                    $('.page-title-action').hide();
                });
            </script>
            <?php
        }
    }
    
    global $post;
//     $terms = wp_get_post_terms($post->ID, 'product_cat', array('fields' => 'slugs'));
    $post_id = $post->ID;
	if ( $post_id ) {
		$terms = wp_get_post_terms($post_id, 'product_cat', array('fields' => 'slugs'));
	}
    $logged_in = wp_get_current_user(); // Check Logged in User
    $userpermissions = get_user_meta($logged_in->ID, 'access_products', true);
	// Added 31-03-2025
	if (!is_array($userpermissions)) {
		$userpermissions = [];
	}
    $category = "";
    
    if ($logged_in->roles[0] == 'data_entry') {
        $keys = [];
        foreach($userpermissions as $permissions)
        {
            if ($permissions == 'add_assignments' || $permissions == 'edit_assignments') {
                $keys[] = 1; // Assuming 'assignments' corresponds to key 1
            }
        
            if ($permissions == 'add_projects' || $permissions == 'edit_projects') {
                $keys[] = 2; // Assuming 'projects' corresponds to key 2
            }
        
            if ($permissions == 'add_helpbook' || $permissions == 'edit_helpbook') {
                $keys[] = 0; // Assuming 'help-books' corresponds to key 0
            }
        }
        
        // Function to check if any of the terms contain the specified string
        function contains_string($terms, $string) {
            foreach ($terms as $term) {
                if (strpos($term, $string) !== false) {
                    return true;
                }
            }
        
            return false;
        }
        
        if (contains_string($terms, 'help-books')) {
            $keys[] = 0;
        }
        
        if (contains_string($terms, 'assignments')) {
            $keys[] = 1;
        }
        
        if (contains_string($terms, 'projects')) {
            $keys[] = 2;
        }
        
        // Remove duplicate keys
        $keys = array_unique($keys);
    ?>
    
    <script type="text/javascript">
        document.addEventListener('DOMContentLoaded', function () {
            var radioButtons = document.querySelectorAll('.acf-radio-list input[type="radio"]');
            
            radioButtons.forEach(function(radio) {
                var parent = radio.parentElement;
                parent.style.display = 'none';
            });
            
            var keys = <?php echo json_encode($keys); ?>;
    
            keys.forEach(function(key) {
                if (radioButtons[key]) {
                    radioButtons[key].parentElement.style.display = 'block';
                }
            });
        });
    </script>
    
    <?php
    }
}
add_action( 'admin_footer', 'remove_add_order_button_js' );
// User Role End

add_filter('http_request_timeout', function($timeout) {
    return 30; // Increase timeout to 30 seconds
});

function add_custom_role() {
    $capabilities = array(
        'read' => true,
        'edit_posts' => true,
        'edit_pages' => true,
        'edit_others_posts' => true,
        'publish_posts' => true,
        'manage_categories' => true,
        'edit_theme_options' => true,
        'manage_options' => true,
        'delete_posts' => true,
        'delete_others_posts' => true,
        'delete_pages' => true,
        'delete_others_pages' => true,
        'upload_files' => true,
        'edit_published_posts' => true,
        'edit_published_pages' => true,
        'publish_pages' => true,
        'edit_private_pages' => true,
        'read_private_pages' => true,
        'edit_private_posts' => true,
        'read_private_posts' => true,
        'delete_private_posts' => true,
        'delete_published_posts' => true,
        'delete_private_pages' => true,
        'delete_published_pages' => true,
        'edit_dashboard' => true,
        'update_plugins' => true,
        'delete_plugins' => true,
        'install_plugins' => true,
        'update_themes' => true,
        'install_themes' => true,
        'update_core' => true,
        'list_users' => true,
        'remove_users' => true,
        'promote_users' => true,
        'create_users' => true,
        'delete_users' => true,
        'unfiltered_upload' => true,
        'customize' => true
    );
    
    add_role(
        'data_entry', // Role name (slug)
        'Data Entry', // Display name
        $capabilities
    );
}

add_action('init', 'add_custom_role');

// function remove_custom_role() {
//     remove_role('data_entrys');
// }
// add_action('init', 'remove_custom_role');

function book_widgets_init() {
    register_sidebar( array(
        'name'          => __( 'Book Short Description', 'text_domain' ),
        'id'            => 'book_srtdes',
        'description'   => __( 'Books short description with dynamic values. [course-code] for Code, [book-name] for Book Name, [category] for Programme and [subject] for Subject', 'text_domain' ),
        'before_widget' => '',
        'after_widget'  => '',
        'before_title'  => '',
        'after_title'   => '',
    ) );
}
add_action( 'widgets_init', 'book_widgets_init' );

function assignment_widgets_init() {
    register_sidebar( array(
        'name'          => __( 'Assignment Short Description', 'text_domain' ),
        'id'            => 'assignment_srtdes',
        'description'   => __( 'Assignments short description with dynamic values. [course-code] for Code, [sessions] for Sessions, [languages] for Languages', 'text_domain' ),
        'before_widget' => '',
        'after_widget'  => '',
        'before_title'  => '',
        'after_title'   => '',
    ) );
}
add_action( 'widgets_init', 'assignment_widgets_init' );

function assignment_desc_widgets_init() {
    register_sidebar( array(
        'name'          => __( 'Assignment Details Description', 'text_domain' ),
        'id'            => 'assignment_detaildes',
        'description'   => __( 'Assignments Details description with dynamic values. [course-code] for Code, [sessions] for Sessions, [languages] for Languages, [title] for Assignment Name, [type] for Assignment Type, [programme] for Degree.', 'text_domain' ),
        'before_widget' => '',
        'after_widget'  => '',
        'before_title'  => '',
        'after_title'   => '',
    ) );
}
add_action( 'widgets_init', 'assignment_desc_widgets_init');

function widget_area_shortcode($atts) {
    ob_start();
    if (is_active_sidebar('book_srtdes')) {
        dynamic_sidebar('book_srtdes');
    }
    return ob_get_clean();
}
add_shortcode('product_widget_area', 'widget_area_shortcode');

function assign_area_shortcode($atts) {
    ob_start();
    if (is_active_sidebar('assignment_srtdes')) {
        dynamic_sidebar('assignment_srtdes');
    }
    return ob_get_clean();
}
add_shortcode('assignment_widget_area', 'assign_area_shortcode');

function assign_desc_shortcode($atts) {
    ob_start();
    if (is_active_sidebar('assignment_detaildes')) {
        dynamic_sidebar('assignment_detaildes');
    }
    return ob_get_clean();
}
add_shortcode('assignmentdesc_widget_area', 'assign_desc_shortcode');

function add_widget_to_product_short_description() {
	global $product;
	$term_name= '';
	$product_id = $product->get_id();
	$product_title = $product->get_title();
	$ptype = $product->get_type();
    $short_description = $product->get_short_description();
	$prod_type = get_field('product_type', $product_id);
	$categories = get_the_terms( $product_id, 'product_cat' );
	$subcats = get_the_terms( $product_id, 'subject' );
	$assignment_sessions = [];
    $languages = [];
	$types = [];
	$typesfor = [];
	$categorylist = [];

    if ( empty( $short_description ) ) {
    if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
            // Get the first category (you can modify this logic if needed)
             foreach ( $categories as $category ) {
				
        		$categorylist[] = $category->name;
    		}
	}

	if ( ! empty( $subcats ) && ! is_wp_error( $subcats ) ) {
            // Get the first category (you can modify this logic if needed)
            $subjct = $subcats[0]->name;
	}
	
    if ( ! is_a( $product, 'WC_Product' ) ) {
        return;
    }
    $terms = wp_get_post_terms( $product_id, 'code' );
		
		$categorydegree = implode(', ', $categorylist);
//     if( has_term( array( 'ignou-cbcs-help-books', 'ignou-help-books' ), 'product_cat', $product->get_id() ) && $ptype != 'woosb'){
// 	if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
// 		$term_name = $terms[0]->name;
// 		}
// 		$search = array('[course-code]', '[book-name]', '[category]', '[subject]');
// 		$replace = array($term_name, $product_title,$categorydegree, $subjct);
// 		$shortcode = str_replace($search, $replace, do_shortcode('[product_widget_area]'));
// 	    echo $shortcode;
		
//  		echo '<div class="prodt-knows">';
// 		echo '<a href="#tab-bd_tab" class="btn btn-prod-know">Know More..</a>';
// 		echo '</div>';
		
// 	}
	if( has_term( array( 'ignou-solved-assignments', 'ignou-cbcs-solved-assignments' ), 'product_cat', $product->get_id() ) && $ptype != 'woosb'){
		
	if (is_object($product)) {
		if ($product->is_type('variable')) {
    $product_id = $product->get_id(); // Get the current product ID
    $variations = $product->get_available_variations();

	foreach ($variations as $variation) {
        $variation_attributes = $variation['attributes'];
    	$assignment_session_term = get_term_by('slug', $variation_attributes['attribute_pa_assignment-session'], 'pa_assignment-session');
        $language_term = get_term_by('slug', $variation_attributes['attribute_pa_languages'], 'pa_languages');
	    $types_term = get_term_by('slug', $variation_attributes['attribute_pa_assignment-type'], 'pa_assignment-type');

        // Add the term names to the corresponding arrays
        if ($assignment_session_term) {
            $assignment_sessions[] = $assignment_session_term->name;
        }
        if ($language_term) {
            $languages[] = $language_term->name;
        }
	 if ($types_term) {
            $types[] = $types_term->name;
        }
    }
    
    // Ensure arrays contain only unique values
    $assignment_sessions = array_unique($assignment_sessions);
    $languages = array_unique($languages);
	$typesfor = array_unique($types);
	}
	}
	
		if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
			$term_name = $terms[0]->name;
		}
		$assignment_sessions_string = implode(', ', $assignment_sessions);
        $languages_string = implode(', ', $languages);
		$type_string = implode(', ', $typesfor);
		$search = array('[course-code]', '[type]', '[sessions]', '[languages]');
		$replace = array($term_name,$type_string, $assignment_sessions_string ,$languages_string);
		$shortcode = str_replace($search, $replace, do_shortcode('[assignment_widget_area]'));
	    echo $shortcode;
 		echo '<div class="prodt-knows">';
		echo '<a href="#tab-bd_tab" class="btn btn-prod-know">Know More..</a>';
		echo '</div>';
	}
		
	}
	else {
		echo '<div class="prodt-knows">';
		echo '<a href="#tab-bd_tab" class="btn btn-prod-know">Know More..</a>';
		echo '</div>';
	}
}
add_action('woocommerce_single_product_summary', 'add_widget_to_product_short_description', 20);


// Change the content of the description tab
add_filter( 'woocommerce_product_tabs', 'custom_description_tab_content', 10 );
function custom_description_tab_content( $tabs ) {
 
        $tabs['description']['callback'] = 'custom_description_tab_content_callback';
    
    return $tabs;
}

function custom_description_tab_content_callback() {
	global $product;
	$term_name= '';
	$product_id = $product->get_id();
	$product_title = $product->get_title();
	$detail_description = $product->get_description();
	$prod_type = get_field('product_type', $product_id);
	$terms = wp_get_post_terms( $product_id, 'code' );
	if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
		$term_name = $terms[0]->name;
	}

	$categories = get_the_terms( $product_id, 'product_cat' );
	$subcats = get_the_terms( $product_id, 'subject' );
	$assignment_sessions = [];
    $languages = [];
	$types = [];
	$categorylist = [];
	$typesfor = [];
	
	//$term_name = $terms[0]->name;

	if ( has_term( array('ignou-cbcs-solved-assignments', 'ignou-solved-assignments' ), 'product_cat', $product->get_id() ) ){
		
		if (is_object($product)) {
    $product_id = $product->get_id(); // Get the current product ID
		if ($product->is_type('variable')) {
    $variations = $product->get_available_variations();
		
	foreach ($variations as $variation) {
        $variation_attributes = $variation['attributes'];
    	$assignment_session_term = get_term_by('slug', $variation_attributes['attribute_pa_assignment-session'], 'pa_assignment-session');
        $language_term = get_term_by('slug', $variation_attributes['attribute_pa_languages'], 'pa_languages');
	    $types_term = get_term_by('slug', $variation_attributes['attribute_pa_assignment-type'], 'pa_assignment-type');

        // Add the term names to the corresponding arrays
        if ($assignment_session_term) {
            $assignment_sessions[] = $assignment_session_term->name;
        }
        if ($language_term) {
            $languages[] = $language_term->name;
        }
	 if ($types_term) {
            $types[] = $types_term->name;
        }
    }
    
    // Ensure arrays contain only unique values
    $assignment_sessions = array_unique($assignment_sessions);
    $languages = array_unique($languages);
	$typesfor = array_unique($types);
	}
		}
		
		 if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
            // Get the first category (you can modify this logic if needed)
             foreach ( $categories as $category ) {
				
        		$categorylist[] = $category->name;
    		}
	}

	if ( ! empty( $subcats ) && ! is_wp_error( $subcats ) ) {
            // Get the first category (you can modify this logic if needed)
            $subjct = $subcats[0]->name;
	}
	
    if ( ! is_a( $product, 'WC_Product' ) ) {
        return;
    }
    
		
		$categorydegree = implode(', ', $categorylist);
 
		
		$assignment_sessions_string = implode(', ', $assignment_sessions);
        $languages_string = implode(', ', $languages);
		$type_string = implode(', ', $typesfor);
		$search = array('[title]','[course-code]', '[type]', '[sessions]', '[programme]', '[languages]');
		$replace = array($product_title,$term_name,$type_string, $assignment_sessions_string, $categorydegree, $languages_string);
		$shortcode = str_replace($search, $replace, do_shortcode('[assignmentdesc_widget_area]'));
		
		if(empty($detail_description)){
		echo '<h2>IGNOU '.$term_name.' ('.$assignment_sessions_string.') - Solved Assignment</h2>';
		echo '<div class="fs16">';
	    echo $shortcode;
 		echo '</div>';
	}
		else{
		echo '<h2>IGNOU - '.$term_name.' ('.$assignment_sessions_string.') Solved Assignment</h2>';
		echo '<div class="fs16">';
	    echo $detail_description;
 		echo '</div>';
	}
	}
	else{
		echo '<h2>Description</h2>';
		echo '<div class="fs16">';
	    echo $detail_description;
 		echo '</div>';
	}
}



function customize_price_for_simple_products() {
    global $product;

        // Remove the default price location for simple products
         remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_price', 10);
        // Add custom price before the add to cart button
         if($product->is_type('simple')){
        	add_action('woocommerce_single_product_summary', 'display_custom_price', 29);
		 }
	if ($product && $product->is_type('variable')) {
		remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_single_price', 10);
		add_action('woocommerce_single_variation', 'display_custom_price', 9);
	}
}
add_action('woocommerce_before_single_product_summary', 'customize_price_for_simple_products');

function display_custom_price() {
    global $product;
    $sale_price = 0;
	$regular_price = 1;
	    
    $regular_price = $product->get_regular_price();
    $sale_price = (int) $product->get_sale_price();
    
	if($product->is_type('simple')){
	    $currency_symbol = get_woocommerce_currency_symbol();
	    
        $savings_amount = (int) $regular_price - (int) $sale_price;
        $savings_percentage = ($savings_amount / $regular_price) * 100;
        
//         echo '<div class="c_price newprice simple-price">';
//         echo '<p class="price custom_by_fun" style="padding:0;">';
//         echo $product->get_price_html();
//         echo '<p>';
//         echo '</div>';
        
         echo '<div class="c_price newprice simple-price"><p class="price custom_by_fun" style="padding:0;"><del aria-hidden="true"><span class="woocommerce-Price-amount amount"><bdi><span class="woocommerce-Price-currencySymbol">' . $currency_symbol . '</span>' . number_format($regular_price, 2) . '</bdi></span></del> <span class="screen-reader-text">Original price was: ' . $currency_symbol . number_format($regular_price, 2) . '.</span><ins aria-hidden="true"><span class="woocommerce-Price-amount amount"><bdi><span class="woocommerce-Price-currencySymbol">' . $currency_symbol . '</span>' . number_format($sale_price, 2) . '</bdi></span></ins><span class="screen-reader-text">Current price is: ' . $currency_symbol . number_format($sale_price, 2) . '.</span> </p><div class="woocommerce-price-savings">Save ' . $currency_symbol . number_format($savings_amount, 2) . ' (' . round($savings_percentage) . '%)</div><p></p></div>';

    	if ( has_term( array( 'ignou-projects', 'ignou-cbcs-solved-assignments', 'ignou-solved-assignments' ), 'product_cat', $product->get_id() ) ) {
            echo '<p class="download_instant"><span><i class="et-pb-icon"></i> Instant Download in Next 2 Minutes after Payment.</span></p>';
        }
	}
	
	if ( $product->is_type( 'variable' ) ) {
        // Get available variations
        $available_variations = $product->get_available_variations();
        // Get the variation prices
        $min_price = $product->get_variation_price( 'min', true );
        $max_price = $product->get_variation_price( 'max', true );
		
		$regular_price = $product->get_variation_regular_price('min', true);
        $sale_price = $product->get_variation_sale_price('min', true);
        
        
        // If min and max price are same, display single price
        if ( $min_price === $max_price ) {
			echo '<div class="c_price equal-variant-price">';
            echo '<p class="price custom_by_fun"><del>' . wc_price( $regular_price ) . '</del>' . wc_price( $sale_price ) . '</p>';
			if ($regular_price > 0) {
				$savings = $regular_price - $sale_price;
				$savings_percentage = round((($regular_price - $sale_price) / $regular_price) * 100);

				$price = sprintf(
					' <div class="woocommerce-price-savings">Save ₹%s (%s%%)</div>',
					number_format($savings, 2),
					$savings_percentage
				);
			}
			echo $price;
			echo '</div>';
        } else {
            // Display price range
            echo '';
        }
    }
}

//Assignment Whats Included

function assignment_includes_init() {
    register_sidebar( array(
        'name'          => __( 'Assignment Whats Included', 'text_domain' ),
        'id'            => 'assignment_included',
        'description'   => __( 'Assignment Whats Included', 'text_domain' ),
        'before_widget' => '<div id="%1$s" class="assign-include-widget widget %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<h2 class="woocommerce-Reviews-title">',
   
     'after_title'   => '</h2>',
    ) );
}
add_action( 'widgets_init', 'assignment_includes_init' );

//Assignment Submission End Date

function assignment_submissionDate_init() {
    register_sidebar( array(
        'name'          => __( 'Assignment Submission End Date', 'text_domain' ),
        'id'            => 'assignment_subdate',
        'description'   => __( 'Assignment Submission End Date', 'text_domain' ),
        'before_widget' => '<div id="%1$s" class="assign-submision-widget widget %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<h2 class="woocommerce-Reviews-title">',
        'after_title'   => '</h2>',
    ) );
}
add_action( 'widgets_init', 'assignment_submissionDate_init' );

// Add custom tab to WooCommerce product pages
add_filter('woocommerce_product_tabs', 'add_whats_included');
function add_whats_included($tabs)
{
    global $product;
    if (has_term(array( 'ignou-solved-assignments', 'ignou-cbcs-solved-assignments'), 'product_cat', $product->get_id())) {
        $tabs['what_included'] = array(
            'title'     => __('What\'s Included', 'woocommerce'),
            'priority'  => 40,
            'callback'  => 'what_included_content'
        );
    }
    return $tabs;
}

// Output widget content in custom tab
function what_included_content()
{
   // Display widget content
    if (is_active_sidebar('assignment_included')) {
        dynamic_sidebar('assignment_included');
    }
}

// Assignment End Date
add_filter('woocommerce_product_tabs', 'add_assignment_enddate');
function add_assignment_enddate($tabs)
{
    global $product;
    if (has_term(array( 'ignou-solved-assignments', 'ignou-cbcs-solved-assignments'), 'product_cat', $product->get_id())) {
        $tabs['assignment_enddate'] = array(
            'title'     => __('Assignment Submission End Date', 'woocommerce'),
            'priority'  => 39,
            'callback'  => 'assignment_enddate_content'
        );
    }
    return $tabs;
}

// Output widget content in custom tab
function assignment_enddate_content()
{
   // Display widget content
    if (is_active_sidebar('assignment_subdate')) {
        dynamic_sidebar('assignment_subdate');
    }
}

function custom_woocommerce_product_query( $query ){

    $query->set( 'orderby', 'name' );
    $query->set( 'order', 'ASC' );

    $tax_query = array(
        'taxonomy' => 'code',
        'operator' => 'EXISTS'
    );
    $query->set( 'tax_query', $tax_query );
}

//add_action( 'woocommerce_product_query', 'custom_woocommerce_product_query', 10, 1 );


// add class in li of product
function add_custom_taxonomy_slug_to_list_item_classes( $classes ) {
    global $post;

    // Check karein ki post ek product hai
    if ( 'product' === $post->post_type ) {
        // Custom taxonomy ko retrieve karein (yahan 'your_taxonomy' ko apne actual taxonomy ka naam se replace karein)
        $terms = get_the_terms( $post->ID, 'code' );

        // Agar terms milte hain, toh uska first term ka slug nikalein aur class add karein
        if ( $terms && ! is_wp_error( $terms ) ) {
            $taxonomy_slug = $terms[0]->slug;
            $classes[] = 'product-list-item codeis-' . $taxonomy_slug;
        } else {
            $classes[] = 'product-list-item';
        }
    }

    return $classes;
}

add_filter( 'post_class', 'add_custom_taxonomy_slug_to_list_item_classes' );


// Add English Topic Covered tab to single product page
function add_etc_product_tab( $tabs ) {
	$etc = get_field('english_topics_covered');
	$htc = get_field('hindi_topics_covered');
	$utc = get_field('urdu_topics_covered');
	$ptc = get_field('punjabi_topics_covered');
	$btc = get_field('bangali_topics_covered');
	$stc = get_field('sanskrit_topics_covered');
	if ($etc || $htc || $utc || $ptc || $btc || $stc) {
		$tabs['topic_covered'] = array(
			'title'     => __( 'Topic Covered', 'woocommerce' ),
			'priority'  => 20,
			'callback'  => 'etc_tab_content'
		);
	}
    return $tabs;
}
add_filter( 'woocommerce_product_tabs', 'add_etc_product_tab' );
function etc_tab_content() {
	global $product;
	$code = get_the_terms( $product->get_id(), 'code' );
	$code_name = '';
	if ( $code && ! is_wp_error( $code ) ) {
		foreach ( $code as $codes ) {
			$code_name = $codes->name;
		}
	}
	$etc = get_field('english_topics_covered');
	$htc = get_field('hindi_topics_covered');
	$utc = get_field('urdu_topics_covered');
	$ptc = get_field('punjabi_topics_covered');
	$btc = get_field('bangali_topics_covered');
	$stc = get_field('sanskrit_topics_covered');
    echo '<div class="row">';
		if($etc !='') {
			echo '<div class="col-sm-6"><h2>' .$code_name. ' English Topics Covered</h2>'.$etc.'</div>';
		}
		if($htc !='') {
			echo '<div class="col-sm-6"><h2>' .$code_name. ' Hindi Topics Covered</h2>'.$htc.'</div>';
		}
		if($utc !='') {
			echo '<div class="col-sm-6"><h2>' .$code_name. ' Urdu Topics Covered</h2>'.$utc.'</div>';
		}
		if($ptc !='') {
			echo '<div class="col-sm-6"><h2>' .$code_name. ' Punjabi Topics Covered</h2>'.$ptc.'</div>';
		}
		if($btc !='') {
			echo '<div class="col-sm-6"><h2>' .$code_name. ' Bangali Topics Covered</h2>'.$btc.'</div>';
		}
		if($stc !='') {
			echo '<div class="col-sm-6"><h2>' .$code_name. ' Sanskrit Topics Covered</h2>'.$stc.'</div>';
		}
	echo '</div>';
}

// Automatically Apply Shipping When Total Price below 1000
function custom_shipping_methodsss( $rates, $package ) {
    $cart_total = WC()->cart->subtotal;

    foreach ( $rates as $rate_key => $rate ) {
        if ( 'free_shipping' === $rate->method_id && $cart_total < 1000 ) {
            unset( $rates[$rate_key] );
        }
        
        if ( 'flat_rate' === $rate->method_id && $cart_total >= 1000 ) {
            unset( $rates[$rate_key] );
        }
    }
    
    // Define parent categories (slugs) for which shipping methods should be removed
    $excluded_parent_categories = ['ignou-cbcs-solved-assignments', 'ignou-solved-assignments', 'ignou-projects', 'ignou-customized-projects-prepared-for-you']; // Replace with your category slug

    $has_excluded_category = false;
    $has_other_category = false;

    foreach (WC()->cart->get_cart() as $cart_item) {
        $product_id = $cart_item['product_id'];

        // Get all categories of the product
        $categories = wp_get_post_terms($product_id, 'product_cat');

        $is_in_excluded_category = false;

        foreach ($categories as $category) {
            $parent_category = get_ancestors($category->term_id, 'product_cat'); // Get parent categories
            $parent_category_slug = get_term(end($parent_category), 'product_cat')->slug ?? null;
            
            if (!$parent_category_slug) {
                $parent_category_slug = $category->slug;
            }

            if (in_array($parent_category_slug, $excluded_parent_categories)) {
                $is_in_excluded_category = true;
            }
        }

        if ($is_in_excluded_category) {
            $has_excluded_category = true;
        } else {
            $has_other_category = true;
        }
    }
    
    
    if ($has_excluded_category && !$has_other_category) {
        unset($rates['local_pickup:14']);
    }

    return $rates;
}
add_filter( 'woocommerce_package_rates', 'custom_shipping_methodsss', 10, 2 );

// Disable COD option for assignment and project and ebooks
// function disable_cod_for_specific_categories($available_gateways) {
//     if (is_admin()) return $available_gateways;
//     $restricted_categories = array('ignou-cbcs-solved-assignments', 'ignou-solved-assignments', 'ignou-projects', 'ignou-customized-projects-prepared-for-you','e-book-help','ebook-cbcs-help');
//     foreach (WC()->cart->get_cart() as $cart_item) {
//         $product_id = $cart_item['product_id'];
//         $product_categories = wp_get_post_terms($product_id, 'product_cat', array('fields' => 'slugs'));
//         if (array_intersect($product_categories, $restricted_categories)) {
//             unset($available_gateways['cod']);
//             break;
//         }
//     }
//     return $available_gateways;
// }
// add_filter('woocommerce_available_payment_gateways', 'disable_cod_for_specific_categories');

// COD Disbale
function disable_cod_for_specific_categories($available_gateways) {
    if (is_admin()) return $available_gateways;

    // Define restricted categories
    $restricted_categories = array('ignou-cbcs-solved-assignments', 'ignou-solved-assignments', 'ignou-projects', 'ignou-customized-projects-prepared-for-you', 'e-book-help', 'ebook-cbcs-help');

    // Check if we are on the order-pay endpoint
    if (is_wc_endpoint_url('order-pay')) {
        global $wp;
        $order_id = isset($wp->query_vars['order-pay']) ? absint($wp->query_vars['order-pay']) : 0;
		//error_log('Order ID: ' . $order_id);
        if ($order_id) {
            $order = wc_get_order($order_id);

            // Loop through order items
            foreach ($order->get_items() as $item) {
                $product_id = $item->get_product_id();
                $product_categories = wp_get_post_terms($product_id, 'product_cat', array('fields' => 'slugs'));
				//error_log('Product Categories: ' . print_r($product_categories, true));
                // If any product belongs to a restricted category, disable COD
                if (array_intersect($product_categories, $restricted_categories)) {
					//error_log('Available Gateways: ' . print_r($available_gateways, true));
                    unset($available_gateways['cod']);
                    break;
                }
				
            }
        }
    } elseif (is_checkout() && !empty(WC()->cart)) {
        // For checkout page
        foreach (WC()->cart->get_cart() as $cart_item) {
            $product_id = $cart_item['product_id'];
            $product_categories = wp_get_post_terms($product_id, 'product_cat', array('fields' => 'slugs'));
			$cart_subtotal = WC()->cart->get_subtotal();
            // If any product belongs to a restricted category, disable COD
            if (array_intersect($product_categories, $restricted_categories) && $cart_item['Demand'] != 'Handwritten Hard Copy Via Courier') {
                unset($available_gateways['cod']);
                break;
            }
// 			if (array_intersect($product_categories, $restricted_categories) || (isset($cart_item['Demand']) && $cart_item['Demand'] === 'Handwritten Hard Copy Via Courier')) {
// 				unset($available_gateways['cod']);
//                 break;
// 			}
			// Check for "Handwritten Hard Copy Via Courier"
            if (isset($cart_item['Demand']) && $cart_item['Demand'] === 'Handwritten Hard Copy Via Courier' && $cart_subtotal > 3600) {
                unset($available_gateways['cod']);
                break;
            }
        }
    }

    return $available_gateways;
}
add_filter('woocommerce_available_payment_gateways', 'disable_cod_for_specific_categories');




function add_yoast_seo_column($columns) {
    $new_columns = array();

    foreach ($columns as $key => $column) {
        $new_columns[$key] = $column;

        // Add the Yoast SEO column after the 'name' column
        if ($key === 'name') {
            $new_columns['yoast_focus_keyphrase'] = __('SEO', 'your-text-domain');
        }
    }

    return $new_columns;
}
add_filter('manage_edit-product_columns', 'add_yoast_seo_column');

function populate_yoast_seo_column($column, $post_id) {
    if ($column === 'yoast_focus_keyphrase') {
        // Get the Yoast Focus Keyphrase
        $focus_keyphrase = get_post_meta($post_id, '_yoast_wpseo_focuskw', true);

        // Display the Focus Keyphrase or "Pending" if not set
        if (!empty($focus_keyphrase)) {
            echo __('Done', 'your-text-domain');
        } else {
            echo __('Pending', 'your-text-domain');
        }
    }
}
add_action('manage_product_posts_custom_column', 'populate_yoast_seo_column', 10, 2);

function sortable_yoast_seo_column($columns) {
    $columns['yoast_focus_keyphrase'] = 'yoast_focus_keyphrase';
    return $columns;
}
add_filter('manage_edit-product_sortable_columns', 'sortable_yoast_seo_column');






//add_action('woocommerce_cart_calculate_fees', 'add_cart_weight_fee');
function add_cart_weight_fee() {
    global $woocommerce;

    // Calculate total weight of items in the cart
    $total_weight = 0.0; // Initialize as float
    foreach ($woocommerce->cart->get_cart() as $cart_item) {
        // Ensure weight and quantity are treated as numbers
        $weight = (float) $cart_item['data']->get_weight();
        $quantity = (int) $cart_item['quantity'];
        $total_weight += $weight * $quantity;
    }
    
    // Add 15 grams to each product's weight, converted to kilograms
    $total_weight += WC()->cart->get_cart_contents_count() * 0.015;

    // Add the weight as a fee to the cart
    if ($total_weight > 0) {
        $woocommerce->cart->add_fee(__('Package Weight (kg)', 'woocommerce'), $total_weight, false, '');
    }
}

function wpclever_woosb_show_total_price() {
    global $product;

    if ( is_object( $product ) && $product->is_type( 'woosb' ) ) {
        

        // Calculate the bundle discount
        $bundle_price = $product->get_price();
		$regular_price = get_post_meta(get_the_ID(), '_regular_price', true);
        $regular_price = floatval($regular_price);
        $regular_price = round($regular_price);
        
        $total_regular_price = 0;
        $total_sale_price = 0;
    
        // Check if the product is a composite or bundle
        if ($product->is_type('woosb')) {
            // Get the bundled items
            $bundled_items = $product->get_items();
            
            $i = 0;
            foreach ($bundled_items as $key => $bundled_item) {
                $item_id = $bundled_item['id'];
                $item_product = wc_get_product($item_id);
            
                // Get the 'code' taxonomy terms for the bundled item
                $codes = get_the_terms($item_id, 'code');
                $code_list = !is_wp_error($codes) && !empty($codes) ? implode(', ', wp_list_pluck($codes, 'name')) : 'N/A';
            
                if ($item_product) {
                    if (!$item_product->is_in_stock()) {
                        $outStockregular_price = (float) $item_product->get_regular_price();
                        $outStocksale_price = (float) $item_product->get_sale_price();
                    
                        $total_regular_price += $outStockregular_price;
                        $total_sale_price += $outStocksale_price;
                    }
                }
            }
        }
        
        $bundle_price = $bundle_price - $total_sale_price;
        $regular_price = $regular_price - $total_regular_price;

		echo '<div class="woosb-summary woosb-text"><span class="woosb-total"><span class="woosb-total-label">Combo Price : </span><del aria-hidden="true"><span class="woocommerce-Price-amount amount"><bdi>
'. wc_price($regular_price) .'</bdi></span></del> <span class="woosb-total-value">' . wc_price( $bundle_price ) . '</span></span></div>';
    }
}
add_action( 'woocommerce_single_product_summary', 'wpclever_woosb_show_total_price', 25 );



// Remove Description Tab when empty
function remove_description_tab_if_empty($tabs) {
	global $product;
	if ( has_term( array( 'ignou-cbcs-help-books', 'ignou-help-books' ), 'product_cat', $product->get_id() ) ) {
    global $post;
    $description = $post->post_content;
    //error_log('Product Description: ' . $description);
    if (trim(strip_tags($description)) === '') {
        //error_log('Description is empty, removing tab.');
        unset($tabs['description']);
    }
    return $tabs;
}
	return $tabs;
}
add_filter('woocommerce_product_tabs', 'remove_description_tab_if_empty', 10, 1);

// Disable 0 checkout
function disable_checkout_for_zero_cart_total() {
    if (WC()->cart->total == 0) {
        wc_add_notice(__('Checkout is disabled because the cart total is zero.', 'woocommerce'), 'error');
        remove_action('woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20);
    }
}
add_action('woocommerce_check_cart_items', 'disable_checkout_for_zero_cart_total');


// Store chosen payment method in session
add_action('woocommerce_checkout_update_order_review', 'store_chosen_payment_method');

function store_chosen_payment_method($posted_data) {
    parse_str($posted_data, $parsed_data);
    if (isset($parsed_data['payment_method'])) {
        WC()->session->set('chosen_payment_method', $parsed_data['payment_method']);
    }
}



// Redirect guest users from checkout to my-account page

// Redirect guest users from checkout to my-account page
add_action('template_redirect', 'redirect_guest_users_to_login');
function redirect_guest_users_to_login() {
    if (is_checkout() && !is_user_logged_in()) {
        // Save the checkout URL in WooCommerce session
        WC()->session->set('redirect_after_login', wc_get_checkout_url());
        wp_redirect(wc_get_page_permalink('myaccount'));
        exit;
    }
}

// Redirect users back to checkout after login
add_filter('woocommerce_login_redirect', 'redirect_to_checkout_after_login', 10, 2);
function redirect_to_checkout_after_login($redirect, $user) {
    // Check if the session variable is set
    $redirect_url = WC()->session->get('redirect_after_login');
    
    // Check if the cart has items
    if ($redirect_url && WC()->cart->get_cart_contents_count() > 0) {
        $redirect = $redirect_url;
        // Remove the session variable to avoid future redirections
        WC()->session->__unset('redirect_after_login');
    }
	else{
		WC()->session->__unset('redirect_after_login');
	}
    
    return $redirect;
}

// Redirect users back to checkout after registration
add_action('woocommerce_registration_redirect', 'redirect_to_checkout_after_registration');
function redirect_to_checkout_after_registration($redirect) {
    // Check if the session variable is set
    $redirect_url = WC()->session->get('redirect_after_login');
    
    // Check if the cart has items
    if ($redirect_url && WC()->cart->get_cart_contents_count() > 0) {
        $redirect = $redirect_url;
        // Remove the session variable to avoid future redirections
        WC()->session->__unset('redirect_after_login');
    }
	else{
		WC()->session->__unset('redirect_after_login');
	}
    
    return $redirect;
}


add_action('woocommerce_coupon_options_save', 'update_sale_price_on_coupon_edit', 10, 2);

function update_sale_price_on_coupon_edit($post_id, $coupon) {
    // Ensure we are targeting a specific coupon
    if ($coupon->get_code() === 'july10') {
        $discount_type = $coupon->get_discount_type();
        $coupon_amount = $coupon->get_amount();

        if ($discount_type == 'percent') {
            $regular_price = get_post_meta(15504, '_regular_price', true);

                // Calculate new sale price
            $new_sale_price = $regular_price - ($regular_price * ($coupon_amount / 100));

            // Update the sale price
            update_post_meta(15504, '_sale_price', $new_sale_price);
            //print_r($new_sale_price);
            die;
            // Get all products
            $args = array(
                'post_type' => 'product',
                'posts_per_page' => -1
            );
            $products = get_posts($args);

            foreach ($products as $product) {
                $product_id = $product->ID;
                $regular_price = get_post_meta($product_id, '_regular_price', true);

                // Calculate new sale price
                $new_sale_price = $regular_price - ($regular_price * ($coupon_amount / 100));

                // Update the sale price
                update_post_meta($product_id, '_sale_price', $new_sale_price);
            }
        }
    }
}


add_action('admin_menu', 'custom_category_discount_menu');

function custom_category_discount_menu() {
    add_menu_page(
        'Combo Discount',
        'Combo Discount',
        'manage_options',
        'category-discount',
        'render_category_discount_page',
        'dashicons-edit',
        20
    );
}


add_action('admin_post_update_category_discount', 'update_category_discount');

function update_category_discount() {
    if (isset($_POST['category_discount_nonce']) && wp_verify_nonce($_POST['category_discount_nonce'], 'update_category_discount_nonce')) {
        $parent_category_id = intval($_POST['parent_category']);
        $discount_percentage = floatval($_POST['discount_percentage']);

        // Fetch all child categories of the selected parent category
        $child_categories = get_terms(array(
            'taxonomy' => 'product_cat',
            'hide_empty' => false,
            'parent' => $parent_category_id
        ));

        // Add the parent category to the array
        $category_ids = array_merge(array($parent_category_id), wp_list_pluck($child_categories, 'term_id'));

        // Fetch all products in the selected categories
        $args = array(
            'post_type' => 'product',
            'posts_per_page' => -1,
            'tax_query' => array(
                array(
                    'taxonomy' => 'product_cat',
                    'field' => 'term_id',
                    'terms' => $category_ids,
                ),
            ),
        );
        $products = get_posts($args);

        foreach ($products as $product) {
            $product_id = $product->ID;
            
            $regular_price = get_post_meta($product_id, '_regular_price', true);

            // Calculate the new sale price based on the discount percentage
            $new_sale_price = (int) $regular_price - ((int) $regular_price * ($discount_percentage / 100));

            // Update the sale price for the simple product
            update_post_meta($product_id, '_price', $new_sale_price);
            update_post_meta($product_id, 'woosb_discount', $discount_percentage);
        }

        wp_redirect(admin_url('admin.php?page=category-discount&status=success'));
        exit;
    }
}

function render_category_discount_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    // Handle form submission (You can also do this in the `update_category_discount()` function)
    if (isset($_POST['category_discount_nonce']) && wp_verify_nonce($_POST['category_discount_nonce'], 'update_category_discount_nonce')) {
        update_category_discount();
    }

    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Category Discount', 'textdomain'); ?></h1>

        <?php if (isset($_GET['status']) && $_GET['status'] === 'success') : ?>
            <div class="notice notice-success is-dismissible">
                <p><?php esc_html_e('Discount applied successfully!', 'textdomain'); ?></p>
            </div>
        <?php endif; ?>

        <form method="post" action="">
            <?php wp_nonce_field('update_category_discount_nonce', 'category_discount_nonce'); ?>

            <table class="form-table">
                <tr>
                    <th scope="row"><label for="discount_percentage"><?php esc_html_e('Discount Percentage', 'textdomain'); ?></label></th>
                    <td>
                        <input type="number" name="discount_percentage" id="discount_percentage" min="0" max="100" required />
                        <p class="description"><?php esc_html_e('Enter the discount percentage to apply.', 'textdomain'); ?></p>
                    </td>
                </tr>
            </table>

            <?php submit_button(__('Apply Discount', 'textdomain')); ?>
        </form>
    </div>
    <?php
}

// Easy Password

function disable_woocommerce_password_meter() {
    if ( wp_script_is( 'wc-password-strength-meter', 'enqueued' ) ) {
        wp_dequeue_script( 'wc-password-strength-meter' );
    }
}
add_action( 'wp_print_scripts', 'disable_woocommerce_password_meter', 100 );

add_filter( 'woocommerce_min_password_strength', 'custom_woocommerce_min_password_strength' );
function custom_woocommerce_min_password_strength( $strength ) {
    return 0; // No strength requirement.
}


// Terms and condition as link
function removeaccord_woocommerce_checkout_terms_and_conditions() {
  remove_action( 'woocommerce_checkout_terms_and_conditions', 'wc_terms_and_conditions_page_content', 30 );
}
add_action( 'wp', 'removeaccord_woocommerce_checkout_terms_and_conditions' );


function check_coupon_categories($valid, $coupon, $discount) {
    $category_ids = $coupon->get_product_categories();
    
    $category_slugs = [];
    foreach ($category_ids as $category_id) {
        $term = get_term($category_id, 'product_cat');
        if ($term && !is_wp_error($term)) {
            $category_slugs[] = $term->slug;
        }
    }
    
    // Define the categories allowed for the coupon
    $allowed_categories = $category_slugs; // Replace with your category slugs

    // Get the items in the cart
    $cart_items = WC()->cart->get_cart();

    // Check if all products in the cart belong to the allowed categories
    foreach ($cart_items as $cart_item) {
        $product_id = $cart_item['product_id'];
        $product_categories = wc_get_product_terms($product_id, 'product_cat', array('fields' => 'slugs'));

        if (!array_intersect($product_categories, $allowed_categories)) {
            // If any product is not in the allowed categories, invalidate the coupon
            $valid = false;
            wc_add_notice(__('This coupon is not applicable to your cart because it includes products from other categories.', 'woocommerce'), 'error');
            break;
        }
    }

    return $valid;
}
add_filter('woocommerce_coupon_is_valid', 'check_coupon_categories', 10, 3);


// Cart and Checkout show Regular and Sale price
add_filter( 'woocommerce_cart_item_price', 'gbaba_change_cart_table_price_display', 30, 3 );
  
function gbaba_change_cart_table_price_display( $price, $values, $cart_item_key ) {
   $slashed_price = $values['data']->get_price_html();
   $is_on_sale = $values['data']->is_on_sale();
   if ( $is_on_sale ) {
      $price = $slashed_price;
   }
	if (!empty($values['custom_price'])) {
		return '<b>₹'.$values['custom_price'].'</b>';
	}
	else{
   		return $price;
	}
}

add_filter( 'woocommerce_checkout_cart_item_quantity', 'gbaba_change_checkout_table_price_display', 30, 3 );

function gbaba_change_checkout_table_price_display( $item_qty, $cart_item, $cart_item_key ) {
    $slashed_price = $cart_item['data']->get_price_html();
    $is_on_sale = $cart_item['data']->is_on_sale();
    $price = $is_on_sale ? $slashed_price : wc_price($cart_item['data']->get_price());

    //$item_qty = $price . ' ' . $item_qty;
	
	if (!empty($cart_item['custom_price'])) {
	 	$item_qty = '₹'.$cart_item['custom_price'] . ' ' . $item_qty;
		return $item_qty;
	}
	else {
		
    return $item_qty = $price . ' ' . $item_qty;
		}
}

// Cart Empty Home page 
function custom_empty_cart_button_text() { return __( 'Go TO Home', 'woocommerce' );}
add_filter( 'woocommerce_return_to_shop_text', 'custom_empty_cart_button_text' );

function custom_empty_cart_redirect_url() { return 'https://www.gullybababooks.in/';}
add_filter( 'woocommerce_return_to_shop_redirect', 'custom_empty_cart_redirect_url' );

// Weight Update Automatic when add or update product
function update_product_dimensions_and_weight($product_id) {
    if (get_post_type($product_id) !== 'product' || wp_is_post_autosave($product_id) || wp_is_post_revision($product_id)) {
        error_log("Product ID $product_id is not a product or is an autosave/revision. Skipping.");
        return;
    }

    $target_categories = ['ignou-cbcs-help-books', 'ignou-help-books'];
    $product_categories = wp_get_post_terms($product_id, 'product_cat', ['fields' => 'slugs']);
    $product = wc_get_product($product_id);

    if (!$product) {
        error_log("Product object could not be loaded for ID: $product_id");
        return;
    }

    if (!array_intersect($target_categories, $product_categories)) {
        error_log("Product ID $product_id not in target categories. Skipping.");
        return;
    }

    // ACF field map for fallback
    $acf_field_map = [
        'english'  => 'field_65f4455e0790c',
        'hindi'    => 'field_65f4466bee3af',
        'urdu'     => 'field_65f7de7034d0a',
        'punjabi'  => 'field_65f7f5a21fb99',
        'sanskrit' => 'field_65f7f69a1fba1',
        'bengali'  => 'field_65f7f9bc1fba9',
    ];

    $new_length = 21;
    $new_width = 14;
    $language = 'english';
    $parent_product_id = $product->get_parent_id() ? $product->get_parent_id() : $product_id;

    if ($product->get_type() === 'variation') {
        $attributes = $product->get_attributes();
        if (isset($attributes['pa_languages'])) {
            $language_parts = explode('-', $attributes['pa_languages']);
            $language = strtolower($language_parts[0]);
        }
    } else {
        $attributes = $product->get_attributes();
        if (isset($attributes['pa_languages'])) {
            $options = $attributes['pa_languages']->get_options();
            $term = get_term_by('id', $options[0], 'pa_languages');
            if ($term) {
                $language = strtolower(explode('-', $term->slug)[0]);
            }
        }
    }

    // Try getting page count from ACF field
    $page_count = get_field('pages_' . $language, $parent_product_id);

    // Fallback: Try to get from $_POST if ACF field is missing or zero
    if (!$page_count && isset($acf_field_map[$language]) && isset($_POST['acf'][$acf_field_map[$language]])) {
        $page_count = intval($_POST['acf'][$acf_field_map[$language]]);
        //error_log("Fallback page count used from POST for product $product_id in language $language: $page_count");
    }

    if (!$page_count) {
        error_log("No page count found for product $product_id in language $language. Skipping.");
        return;
    }

    $new_height = number_format(($page_count / 25) * 0.1, 3);
    $new_weight = number_format(($page_count * 0.76) / 1000, 3);

    update_post_meta($product_id, '_length', $new_length);
    update_post_meta($product_id, '_width', $new_width);
    update_post_meta($product_id, '_height', $new_height);
    update_post_meta($product_id, '_weight', $new_weight);

    // Update variations if product is variable
    if ($product->get_type() === 'variable') {
        foreach ($product->get_children() as $variation_id) {
            $variation = wc_get_product($variation_id);
            if (!$variation) continue;

            $var_attributes = $variation->get_attributes();
            $var_lang = isset($var_attributes['pa_languages']) ? strtolower(explode('-', $var_attributes['pa_languages'])[0]) : 'english';

            $var_page_count = get_field('pages_' . $var_lang, $product_id);

            if ((!$var_page_count || $var_page_count == 0) && isset($acf_field_map[$var_lang]) && isset($_POST['acf'][$acf_field_map[$var_lang]])) {
                $var_page_count = intval($_POST['acf'][$acf_field_map[$var_lang]]);
                error_log("Fallback variation page count used from POST for variation $variation_id ($var_lang): $var_page_count");
            }

            if (!$var_page_count) {
                error_log("No page count for variation $variation_id with lang $var_lang. Skipping.");
                continue;
            }

            $var_height = number_format(($var_page_count / 25) * 0.1, 3);
            $var_weight = number_format(($var_page_count * 0.76) / 1000, 3);

            update_post_meta($variation_id, '_length', $new_length);
            update_post_meta($variation_id, '_width', $new_width);
            update_post_meta($variation_id, '_height', $var_height);
            update_post_meta($variation_id, '_weight', $var_weight);
        }
    }
}
add_action('woocommerce_update_product', 'update_product_dimensions_and_weight');
add_action('publish_product', 'update_product_dimensions_and_weight');





function dequeue_select2_selectwoo() {
    if ( class_exists( 'woocommerce' ) ) {
		if(is_checkout()){
        wp_dequeue_script( 'selectWoo');
        wp_deregister_script('selectWoo');
		}
    } 
}

add_action( 'wp_enqueue_scripts', 'dequeue_select2_selectwoo', 100 );
add_filter( 'default_checkout_billing_country', 'change_default_checkout_country' );

function change_default_checkout_country() {
    return 'IN';
}


function custom_mobile_otp_form_shortcode() {
    ob_start();
    session_start();
    
    $mobile = $_SESSION['mobile'];
    $stored_otp = $_SESSION['otp_'.$mobile];
    $otp = sanitize_text_field($_POST['otp']);
    
    $field = '';
    if (isset($_POST['verify_otp_form']) && ($otp == $stored_otp)) {
        $field = "disabled";
    }
        
    $readonly = false;
    if (isset($mobile)) {
        $readonly = 'readonly';
    }

    if (!isset($_POST['submit_new_password'])) {
    ?>
        <form method="post" action="">
            <p class='woocommerce-form-row woocommerce-form-row--first form-row form-row-first'>
                <label for="user_mobile" style="display: flex;justify-content: space-between;"><span>Mobile Number:</span> <?php if($_SESSION['validMobile'] == 'true') { ?> <a href="<?php echo esc_url( add_query_arg( 'forget_session', 'true', "https://www.gullybababooks.in/my-account/lost-password/" ) ); ?>">Change Mobile no.</a> <?php } ?> </label>
                
                <input type="text" name="user_mobile" id="user_mobile" class="woocommerce-Input woocommerce-Input--text input-text" value="<?php echo $mobile; ?>" <?php echo $readonly; ?> <?php echo $field; ?>>
            </p>
			<?php
				if ($_SESSION['validMobile']) {
			?>
					<p class='woocommerce-form-row woocommerce-form-row--first form-row form-row-first'>
						<label for="otp">OTP:</label>
						<input type="text" name="otp" id="otp" class="woocommerce-Input woocommerce-Input--text input-text" <?php echo $field; ?>>
					</p>
			<?php
				}
			?>
            
            <p class='woocommerce-form-row form-row'>
                <?php
                    if ($mobile) {
                        echo '<button type="submit" name="verify_otp_form" value="Verify OTP" class="woocommerce-Button button button-confirm" ' . $field . '>Verify OTP</button>';
                    } else {
                        echo '<button type="submit" name="submit_otp_form" value="Send OTP" class="woocommerce-Button button button-confirm">Send OTP</button>';
                    }
                ?>
            </p>
        </form>
    <?php
    }
    
    if ($mobile && $_POST['verify_otp_form']) {
        if ($otp == $stored_otp) {
            echo '<p>OTP verified successfully. You can now reset your password.</p>';    
        ?>
        
            <form method="post" action="">
                <input type="hidden" name="user_mobile" value="<?php echo esc_attr($mobile); ?>" />
                <p class='woocommerce-form-row woocommerce-form-row--first form-row form-row-first'>
                    <label for="new_password">New Password:</label>
                    <input type="password" name="new_password" id="new_password" required class="woocommerce-Input woocommerce-Input--text input-text">
                </p>
                <p class='woocommerce-form-row woocommerce-form-row--first form-row form-row-first'>
                    <label for="confirm_password">Confirm Password:</label>
                    <input type="password" name="confirm_password" id="confirm_password" required class="woocommerce-Input woocommerce-Input--text input-text">
                </p>
                <p class='woocommerce-form-row form-row'>
                    <input type="submit" name="submit_new_password" value="Change Password" class="woocommerce-Button button">
                </p>
            </form>
        
        <?php
            unset($_SESSION['mobile']);
            unset($_SESSION['otp_' . $mobile]);
        } else {
            echo '<p>Invalid OTP. Please try again.</p>';
        }
    }
    
    
    if (isset($_POST['submit_otp_form'])) {
        $mobile_number = sanitize_text_field($_POST['user_mobile']);

        // Check if the mobile number exists in the database
        $user_query = new WP_User_Query(array(
            'meta_key' => 'billing_phone', // Assuming the mobile number is stored in the billing_phone meta field
            'meta_value' => $mobile_number,
            'number' => 1,
        ));

        $user = $user_query->get_results();

        if (!empty($mobile_number)) {
            // If user exists, send OTP
            if (send_otp_via_msg91($mobile_number)) {
                echo '<p>OTP has been sent to your mobile number.</p>';
                header("Refresh:0");
            } else {
                echo '<p>Failed to send OTP. Please try again.</p>';
            }
        } else if (strlen($mobile_number) != 10) {
            echo '<p>Please Enter 10 Digit Mobile No.</p>';
        } else {
            // If user doesn't exist, show an error message
            echo '<p>No account found with this mobile number.</p>';
        }
    }

    // Handle the new password submission
    if (isset($_POST['submit_new_password'])) {
        $mobile_number = sanitize_text_field($_POST['user_mobile']);
        $new_password = sanitize_text_field($_POST['new_password']);
        $confirm_password = sanitize_text_field($_POST['confirm_password']);

        if ($new_password === $confirm_password) {
            // Retrieve the user associated with the mobile number
            $user_query = new WP_User_Query(array(
                'meta_key' => 'billing_phone', // Assuming the mobile number is stored in the billing_phone meta field
                'meta_value' => $mobile_number,
                'number' => 1,
            ));

            $user = $user_query->get_results();

            if (!empty($user)) {
                $user_id = $user[0]->ID;

                // Update the user's password
                wp_set_password($new_password, $user_id);

                echo '<p>Your password has been successfully changed.</p>';
            } else {
                echo '<p>No user found with this mobile number.</p>';
            }
        } else {
            echo '<p>Passwords do not match. Please try again.</p>';
        }
    }

    return ob_get_clean();
}

add_shortcode('custom_mobile_otp_form', 'custom_mobile_otp_form_shortcode');


function send_otp_via_msg91($mobile_number) {
    $otp = rand(1000, 9999);

    $message = urlencode("Your OTP for password reset is " . $otp);
    
    $apiKey = '180222AuZHMnveP59eb5851';
    $templateId = '66682760d6fc0542657e6d32';
    $msg91Url = 'https://control.msg91.com/api/v5/flow/';

    $postData = json_encode(array(
        'template_id' => $templateId,
        'short_url' => '1',
        'recipients' => array(
            array(
                'mobiles' => '91' . $mobile_number,
                'Number' => $otp,
            )
        )
    ));

    $args = array(
        'body' => $postData,
        'headers' => array(
            'authkey' => $apiKey,
            'Content-Type' => 'application/json'
        ),
    );
    
    $_SESSION['otp_'.$mobile_number] = $otp;
    $_SESSION['mobile'] = $mobile_number;
    
    // wp_mail('bstteam115@gmail.com', 'OTP', $message);

    $response = wp_remote_post($msg91Url, $args);
    
    if (is_wp_error($response)) {
        return false;
    }
	
	$_SESSION['validMobile'] = true;
	
    return true;
}

function forget_session_on_link_click() {
    if ( isset( $_GET['forget_session'] ) && $_GET['forget_session'] === 'true' ) {
        // Start the session if not already started
        if ( session_status() === PHP_SESSION_NONE ) {
            session_start();
        }

        // Unset the specific session variable
        unset( $_SESSION['mobile'] );
        $_SESSION['validMobile'] = false;

        // Redirect to the same page without the query parameter
        wp_redirect( remove_query_arg( 'forget_session' ) );
        exit;
    }
}
add_action( 'init', 'forget_session_on_link_click' );


// Code by search in admin product
add_action('restrict_manage_posts', 'admin_products_by_manufacturer_filter_dropdown');
function admin_products_by_manufacturer_filter_dropdown() {
    global $typenow, $pagenow;

    $taxonomy = 'code'; // The custom taxonomy

    if( 'edit.php' === $pagenow && 'product' === $typenow && taxonomy_exists( $taxonomy ) ) {
        $info_taxonomy = get_taxonomy($taxonomy);
        $selected      = isset($_GET[$taxonomy]) ? $_GET[$taxonomy] : '';

        wp_dropdown_categories( array(
            'show_option_all' => sprintf( __("Show all %s", "woocommerce"), $info_taxonomy->label ),
            'taxonomy'        => $taxonomy,
            'name'            => $taxonomy,
            'selected'        => $selected,
            'orderby'         => 'name',
            'show_count'      => true,
            'hide_empty'      => true,
        ) );
    }
}

add_action('parse_query', 'admin_products_by_manufacturer_filter_query');
function admin_products_by_manufacturer_filter_query( $query ) {
    global $typenow, $pagenow;

    $taxonomy = 'code';

    if ( 'edit.php' === $pagenow && 'product' === $typenow && taxonomy_exists( $taxonomy ) ) {
        $q_vars = &$query->query_vars;

        if ( isset($q_vars[$taxonomy]) && is_numeric($q_vars[$taxonomy]) && $q_vars[$taxonomy] != 0 ) {
            $term = get_term_by('id', $q_vars[$taxonomy], $taxonomy);
            $q_vars[$taxonomy] = $term->slug;
        }
    }
}

// Function to calculate total MRP in cart
function calculate_total_mrp() {
    $total_mrp = 0;
    foreach (WC()->cart->get_cart() as $cart_item) {
        $product = $cart_item['data'];
        $quantity = $cart_item['quantity'];        
        if ($product->get_type() == 'woosb') {
            continue;
        }
        $mrp = $product->get_regular_price();
        // Calculate total MRP for the item based on quantity
        $total_mrp += (int) $mrp * $quantity;
    }
    
    return $total_mrp;
}

// Display the total MRP in the cart summary
add_action('woocommerce_cart_totals_before_order_total', 'display_total_mrp_in_cart_summary');
function display_total_mrp_in_cart_summary() {
    $total_mrp = calculate_total_mrp();
    
    if ($total_mrp) {
        echo '<tr class="cart-custom-row total-mrp"><th>Total MRP</th><td><b>' . wc_price($total_mrp) . '</b></td></tr>';
    }
}

// Auto-coupan apply for helpbook and combos start here..

// if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
//     $ip = $_SERVER['HTTP_CLIENT_IP'];
// } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
//     $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
// } else {
//     $ip = $_SERVER['REMOTE_ADDR'];
// }

// if ($ip == '49.36.186.45') {
    add_action('woocommerce_cart_calculate_fees', 'apply_custom_discount_based_on_mrp');
    // add_action('woocommerce_after_calculate_totals', 'apply_coupon_based_on_category', 10);

    function apply_custom_discount_based_on_mrp($cart) {
    // Ensure we're on the cart or checkout page
    if (is_admin() && !defined('DOING_AJAX')) {
        return;
    }

    // Define the allowed categories
    $allowed_categories = array('ignou-cbcs-help-books', 'ignou-help-books', 'ignou-combos');

    // Set the minimum MRP amount to apply the discount
    $minimum_mrp = 1000;
    $discount_percentage = 15; // 10% discount
    $total_mrp = 0;
    $category_subtotal = 0;

    // Loop through cart items and calculate the total MRP for eligible products
    foreach ($cart->get_cart() as $cart_item) {
        $product_id = $cart_item['product_id'];
        $product = wc_get_product($product_id);
        $terms = get_the_terms($product_id, 'product_cat');
        
        if ($product->get_type() == 'woosb') continue;

        if ($terms && !is_wp_error($terms)) {
            $product_cats = wp_list_pluck($terms, 'slug');

            // Check if the product belongs to any allowed category
            if (array_intersect($product_cats, $allowed_categories)) {
                // Get the regular price (MRP) for the product or variation
                if ($product->is_type('variable')) {
					// Get the variation ID from the cart item
					$variation_id = $cart_item['variation_id'];

					if ($variation_id) {
						$variation = wc_get_product($variation_id);

						if ($variation) {
							$mrp = $variation->get_regular_price();
							//error_log('Variation Regular Price: ' . $mrp);
						} else {
							//error_log('Variation product not found for ID: ' . $variation_id);
						}
					} else {
						error_log('Variation ID is missing for cart item.');
					}
				} else {
                    // For simple products, get the regular price directly
                    $mrp = $product->get_regular_price();
                }
            
                // Calculate the total MRP for the items
                $total_mrp += (int) $mrp * $cart_item['quantity'];
                
                // Add the item's subtotal to the category subtotal
                $category_subtotal += $cart_item['line_subtotal'];
            }
        }
    }
    
    // If the total MRP is greater than or equal to the minimum amount, apply the discount
    if ($total_mrp >= $minimum_mrp) {
        // Calculate the discount amount
        $discount = ($category_subtotal * $discount_percentage) / 100;

        // Add the custom discount to the cart
        $cart->add_fee(__('Additional (15%) Discount (Only for Help Book and Combo)', 'text-domain'), - $discount);
    }
}

add_action('woocommerce_cart_calculate_fees', 'apply_custom_discount_based_on_mrp');

// }

function add_custom_cart_row() {
    global $woocommerce;
    // Calculate total weight of items in the cart
    $total_weight = 0.0; // Initialize as float
    $pro_weight = 0;
    $hadnprod = false;
    $show_title = false; // Initially set to false
    
    // Define the categories to exclude (use category slugs)
   $excluded_categories = ['ignou-customized-projects-prepared-for-you', 'ignou-solved-assignments', 'ignou-cbcs-solved-assignments','ignou-projects'];
	//$excluded_categories = ['ignou-customized-projects-prepared-for-you', 'ignou-projects'];
    
    $other_total_weight = 0; // Initialize total weight for other products

foreach ($woocommerce->cart->get_cart() as $cart_item) {
    // Ensure weight and quantity are treated as numbers
    $pro_weight = 0; // Initialize individual product weight
	$quantity = (int) $cart_item['quantity'];
    // Check if Hard_Weight is defined for the product
    if (!empty($cart_item['Hard_Weight'])) {
        $other_total_weight = 101 * $quantity / 1000; // Convert grams to kg
        //$weight *= $quantity;
		error_log('Hard Weight :'.$weight);
    }
	else {
    	$weight = (float) $cart_item['data']->get_weight();
	}
    

    // Check if the product belongs to an excluded category
    $product_id = $cart_item['product_id'];
    $product = wc_get_product($product_id);
    $product_categories = wc_get_product_terms($product_id, 'product_cat', ['fields' => 'slugs']);

    if (isset($cart_item['Demand']) && $cart_item['Demand'] == 'Handwritten Scan Copy') {
        continue;
    }

    if (array_intersect($excluded_categories, $product_categories) && empty($cart_item['Hard_Weight'])) {
        // Skip adding the weight of this product and continue
        continue;
    }

    // If we reach here, it means the product is not in an excluded category
    $show_title = true;

    

    // If the product is a combo (woosb), calculate bundled weight
    if ($product->is_type('woosb')) {
        $bundle = wc_get_product($product->get_id());
        if ($bundle && method_exists($bundle, 'get_items')) {
            $bundled_items = $bundle->get_items();
            foreach ($bundled_items as $bundled_item) {
                $bundled_product = wc_get_product($bundled_item['id']);
                if ($bundled_product) {
                    $combo_weight = ((float)$bundled_product->get_weight() + 0.015) * $bundled_item['qty'] * $quantity;
                    $pro_weight += $combo_weight;
                }
            }
            //error_log('Combo Weight: ' . $pro_weight);
        }
    } else {
        // For other product types, add default weight with additional 15 grams
        if (empty($cart_item['Hard_Weight'])) {
			$other_weight = ($weight + 0.015) * $quantity;
			$other_total_weight += $other_weight;
		}
		//error_log('Other Weight :'.$other_weight);
    }

    // Add the product's weight to the total weight
    $total_weight += $pro_weight;
}

    $specific_categories = ['ignou-projects', 'ignou-customized-projects-prepared-for-you'];
    $contains_specific_categories = true;
    
    if (!empty($woocommerce->cart->get_cart())) {
        foreach ($woocommerce->cart->get_cart() as $cart_item) {
            $product_id = $cart_item['product_id'];
            if (!has_term($specific_categories, 'product_cat', $product_id)) {
                $contains_specific_categories = false;
                break;
            }
        }
    } else {
        $contains_specific_categories = false; // Handle empty cart case
    }

// Add the weight as a fee to the cart if applicable and show the title
if ($other_total_weight > 0 && $show_title) {
    echo '<tr class="cart-custom-row package-weight"><th>Package Weight</th><td><b>' . $other_total_weight . 'kg</b></td></tr>';
}


	
	$shipping_method = WC()->session->get('chosen_shipping_methods')[0];
    $package_rates = WC()->shipping()->get_packages();
    $shipping_cost = 0;

    foreach ($package_rates as $package) {
        foreach ($package['rates'] as $rate_id => $rate) {
            if ($rate->id === $shipping_method) {
                $shipping_cost = $rate->cost;
                break;
            }
        }
    }

    $chosen_shipping_methods = WC()->session->get('chosen_shipping_methods');
    $chosen_shipping_method = $chosen_shipping_methods[0];

    if (strpos($chosen_shipping_method, 'wbf') !== false) {
        return;
    }

    if ($shipping_cost > 0) {
        echo '<tr class="cart-custom-row shipping-charges"><th>Shipping Charges</th><td>' . wc_price($shipping_cost) . '</td></tr>';
    }
	
}
add_action('woocommerce_cart_totals_before_order_total', 'add_custom_cart_row');
add_action('woocommerce_review_order_before_order_total', 'add_custom_cart_row');

// add_action('woocommerce_shipping_init', 'custom_shipping_methods');
function custom_shipping_methods() {
    function get_cart_item_parent_categories() {
        if (!function_exists('WC') || !WC()->cart) {
            return array();
        }
        $categories = array();
        if (WC()->cart->is_empty()) {
            return $categories;
        }
        foreach (WC()->cart->get_cart() as $cart_item) {
            $product_id = $cart_item['product_id'];
            $product_categories = wp_get_post_terms($product_id, 'product_cat');
            foreach ($product_categories as $category) {
                if ($category->parent == 0) {
                    $categories[] = $category->slug;
                }
            }
        }
        $categories = array_unique($categories);
        return $categories;
    }

    if (!class_exists('WC_Custom_Shipping_Method')) {
        class WC_Custom_Shipping_Method extends WC_Shipping_Method {
            public function __construct() {
                $this->id = 'custom_shipping';
                $this->method_title = __('Custom Shipping');
                $this->method_description = __('Custom Shipping Method');
                $this->enabled = 'yes';
                $this->title = __('Custom Shipping');

                $this->init();
            }

            function init() {
                $this->init_form_fields();
                $this->init_settings();

                $this->enabled = $this->get_option('enabled');
                $this->title = $this->get_option('title');

                add_action('woocommerce_update_options_shipping_' . $this->id, array($this, 'process_admin_options'));
            }

            function init_form_fields() {
                $this->form_fields = array(
                    'enabled' => array(
                        'title' => __('Enable'),
                        'type' => 'checkbox',
                        'description' => __('Enable this shipping method'),
                        'default' => 'yes'
                    ),
                    'title' => array(
                        'title' => __('Title'),
                        'type' => 'text',
                        'description' => __('Title to be displayed on the site'),
                        'default' => __('Custom Shipping')
                    )
                );
            }

            function calculate_shipping($package = array()) {
                $weight = 0.0;
                $cost = 0.0;
                $subtotal = (float) WC()->cart->get_subtotal();

                // Add 15 grams to each product's weight
                $additional_weight = 15 / 1000; // 15 grams in kilograms

                // Get cart item parent categories
                $categories = get_cart_item_parent_categories();
                
                // Excluded categories
                $excluded_categories = array('ignou-solved-assignments', 'ignou-cbcs-solved-assignments', 'ignou-projects', 'ignou-customized-projects-prepared-for-you');
                
                // Check if any excluded category is present in the cart
                $has_excluded_category = !empty(array_intersect($categories, $excluded_categories));
                
                 $cart = WC()->cart;

                // Get the total amount including taxes, shipping, and discounts
                $total = $cart->get_total('edit');
            
                // Get the total amount of the cart contents excluding taxes, shipping, and discounts
                $cart_contents_total = $cart->get_cart_contents_total();

                // Check if there are only excluded categories
                $only_excluded_categories = empty(array_diff($categories, $excluded_categories));
                
				
                // Check if order value is above 1000
                $order_value_above_1000 = $cart_contents_total > 1000;
				// HR Custom Weight for hand written		
                $pro_weight = 0.0;
                $hadnprod = false;
                $hard_prodid = '';
                $hard_products = array(); // Initialize the two-dimensional array
                
                foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
                    if (!empty($cart_item['Hard_Weight'])) {
                        $pro_weight = $cart_item['Hard_Weight'];
                        $pro_weight = (float)$pro_weight / 1000;
                        $hard_prodid = $cart_item['product_id'];
                        $hadnprod = true;
                
                        // Add the product ID and weight to the two-dimensional array
                        $hard_products[] = array(
                            'product_id' => $hard_prodid,
                            'weight' => $pro_weight
                        );
                
                        break; // Exit the loop after the first match is found
                    } else {
                		if (!empty($cart_item['Hard_Weight'])) {
                        $pro_weight = $cart_item['Hard_Weight'];
                		}
                        $hadnprod = false;
                    }
                }

                if($hadnprod){ $has_excluded_category = false; $only_excluded_categories = false;}
    
				if (($order_value_above_1000 || ($has_excluded_category && $only_excluded_categories)) ||  ($hadnprod && $order_value_above_1000 )) 
				{
                    $rate = array(
                        'id'    => $this->id . '_free',
                        'label' => __('Free Shipping'),
                        'cost'  => 0,
                        'calc_tax' => 'per_order'
                    );
                    
                    $this->add_rate($rate);
                    
                    $specific_categories = array('ignou-help-books', 'ignou-cbcs-help-books', 'ignou-combos'); // Replace with your category slugs
                    $product_in_specific_category = false;
                
                    foreach (WC()->cart->get_cart() as $cart_item) {
                        $product_id = $cart_item['product_id'];
                        $product_categories = wp_get_post_terms($product_id, 'product_cat', array('fields' => 'slugs'));
                		
                        if (array_intersect($specific_categories, $product_categories)) {
                            $product_in_specific_category = true;
                            break;
                        }
                    }
                
                    if ($product_in_specific_category || $hadnprod) {
                        // Add shipping options with base cost only
                        $shipping_options = array(
                            'standard' => __('Standard Delivery – 5-7 Days '),
                            'express' => __('Express Delivery – 3-4 Days + Rs. 60'),
                            'speed_post' => __('Speed Post – 5-10 Days + Rs. 80'),
                            // 'instant' => __('Instant Pickup- From Store Only'),
                        );
        
                        foreach ($shipping_options as $key => $label) {
                            $rate = array(
                                'id'    => $this->id . '_' . $key,
                                'label' => $label,
                                'cost'  => ($key === 'instant') ? 0 : $cost, // Free for instant delivery
                                'calc_tax' => 'per_order'
                            );
        
                            $this->add_rate($rate);
                        }
                    }
                    
                    return;
                }
				
                foreach ($package['contents'] as $item_id => $values) {
                    $_product = $values['data'];
					$found = false;
// 					echo '<pre>';
// 					print_r($values['product_id']);
                    if ($_product->get_type() === 'woosb') {
						
                        $bundle = wc_get_product($values['product_id']);
						//$st = (int) $values['quantity'];
                        if ($bundle && method_exists($bundle, 'get_items')) {
                            $bundled_items = $bundle->get_items(); // Ensure this is the correct method or replace accordingly
                            foreach ($bundled_items as $bundled_item) {
                                $bundled_product = wc_get_product($bundled_item['id']); // Adjust if needed
                           $weight += ((float) $bundled_product->get_weight() + $additional_weight) * (int) $bundled_item['qty'] * (int)$values['quantity'];
                            }
                        }
                    } else {
                        // For regular products, add their weight
                        //$st = 'other '.$values['quantity'];
                        
						 foreach ($hard_products as $hard_product) {
                            if ($hard_product['product_id'] == $values['product_id']) {
                                // If found, use the corresponding $pro_weight
                                $weight += ((float) $hard_product['weight'] + $additional_weight) * (int) $values['quantity'];
                                $found = true;
                                break;
                            }
                        }
						if (!$found) {
        					$weight += ((float) $_product->get_weight() + $additional_weight) * (int) $values['quantity'];
    					}
						
// 						if($hard_prodid == $values['product_id']){
// 							$weight += ((float) $pro_weight + $additional_weight) * (int) $values['quantity'];
// 						}
// 						else{
//                         	$weight += ((float) $_product->get_weight() + $additional_weight) * (int) $values['quantity'];
// 						}
                    }
                }

                // Determine base shipping cost based on weight and subtotal
                if ($weight <= 0.5 && $subtotal < 1000) {
                    $cost = 50;
                } elseif ($weight <= 1 && $subtotal < 1000) {
                    $cost = 90;
                } elseif ($weight <= 1.5 && $subtotal < 1000) {
                    $cost = 150;
                } elseif ($weight <= 2 && $subtotal < 1000) {
                    $cost = 180;
                } elseif ($weight <= 2.5 && $subtotal < 1000) {
                    $cost = 200;
                }

                // Add shipping options with base cost only
                $shipping_options = array(
                    'standard' => __('Standard Delivery – 5-7 Days '),
                    'express' => __('Express Delivery – 3-4 Days + Rs. 60 '),
                    'speed_post' => __('Speed Post – 5-10 Days + Rs. 80 '),
                    // 'instant' => __('Instant Pickup- From Store Only'),
                    // 'international' => __('International Delivery Rs. 2000')
                );

                foreach ($shipping_options as $key => $label) {
                    if($key == 'international') $cost = 2000;
                    
                    $rate = array(
                        'id'    => $this->id . '_' . $key,
                        'label' => $label,
                        'cost'  => ($key === 'instant') ? 0 : $cost, // Free for instant delivery
                        'calc_tax' => 'per_order'
                    );

                    $this->add_rate($rate);
                }
            }
        }
    }
}

add_filter('woocommerce_shipping_methods', 'add_custom_shipping_method');
function add_custom_shipping_method($methods) {
    $methods['custom_shipping'] = 'WC_Custom_Shipping_Method';
    return $methods;
}


// Add extra charges based on the chosen delivery method
add_action('woocommerce_cart_calculate_fees', 'custom_shipping_fees_based_on_delivery_method');
function custom_shipping_fees_based_on_delivery_method() {
    if (is_admin() && !defined('DOING_AJAX')) {
        return;
    }

    $chosen_shipping_methods = WC()->session->get('chosen_shipping_methods');
    $chosen_shipping_method = $chosen_shipping_methods[0];

    if (strpos($chosen_shipping_method, 'custom_shipping_express') !== false) {
        WC()->cart->add_fee('Express Delivery Charge', 60);
    } elseif (strpos($chosen_shipping_method, 'custom_shipping_speed_post') !== false) {
        WC()->cart->add_fee('Speed Post Charge', 80);
    } elseif (strpos($chosen_shipping_method, 'custom_shipping_instant') !== false) {
        WC()->cart->add_fee('Instant Pickup- From Store Only', 0);
    }
}
function add_text_after_proceed_to_checkout_button() {
    ?>
    <p class="custom-checkout-message" style="text-align:center;margin-top:15px;display: block;float: left;width: 100%;">If you are facing any issue, please contact us at <a href="tel:9350849407">9350849407</a> or submit your <a href="<?=site_url();?>/feedback/">feedback</a>.</p>
    <?php
}
add_action('woocommerce_proceed_to_checkout', 'add_text_after_proceed_to_checkout_button', 20);
add_action('woocommerce_review_order_after_submit', 'add_text_after_proceed_to_checkout_button', 20);

function update_sale_price_after_regular_price_saved( $post_id ) {
    // Check if it's a product
    if ( get_post_type( $post_id ) !== 'product' ) {
        return;
    }
    
    remove_action( 'woocommerce_update_product', 'update_sale_price_after_regular_price_saved', 20 );
    
    $discounts = unserialize(get_option('wpcd_category_discount'));

    // Get the product object
    $product = wc_get_product( $post_id );
    
    // Get the product's categories
    $product_categories = $product->get_category_ids();

    // Loop through each category to check for discounts
    foreach ( $product_categories as $category_id ) {
        // Get the parent category ID
        $parent_category_id = get_ancestors( $category_id, 'product_cat' );
        $parent_category_id = !empty($parent_category_id) ? $parent_category_id[0] : $category_id;

        // Check if the parent category ID matches any key in the discount array
        if ( array_key_exists( $parent_category_id, $discounts ) ) {
            $discount = $discounts[$parent_category_id];

            // Check if the discount is active
            if ( $discount['isActive'] ) {
                if ( $product->is_type( 'variable' ) ) {
                    // Handle variable products
                    $variations = $product->get_children();

                    foreach ( $variations as $variation_id ) {
                        $variation = wc_get_product( $variation_id );
                        if ( ! $variation instanceof WC_Product_Variation ) {
                            continue;
                        }
                        
                        $regular_price = get_post_meta( $variation_id, '_regular_price')[0];

                        // Apply the discount based on its type
                        if ( $discount['type'] == '% of Price' && !empty($discount['value']) ) {
                            $new_sale_price = $regular_price - ( $regular_price * ( $discount['value'] / 100 ) );
                        } elseif ( $discount['type'] == 'Fixed Amount' && !empty($discount['value']) ) {
                            $new_sale_price = $regular_price - $discount['value'];
                        }

                        // Update the sale price only if it's different from the current sale price
                        if ( isset($new_sale_price) && $variation->get_sale_price() != $new_sale_price ) {
                            update_post_meta( $variation_id, '_price', $new_sale_price );
                            update_post_meta( $variation_id, '_sale_price', $new_sale_price );
                            
                            // $variation->set_sale_price( $new_sale_price );
                            $variation->save();
                        }
                    }
                }
                else if ($product->is_type( 'simple' )) {
                    // Handle simple products
                    $regular_price = get_post_meta( $post_id, '_regular_price')[0];
                    // $regular_price = $product->get_regular_price();

                    // Apply the discount based on its type
                    if ( $discount['type'] == '% of Price' && !empty($discount['value']) ) {
                        $new_sale_price = $regular_price - ( $regular_price * ( $discount['value'] / 100 ) );
                    } elseif ( $discount['type'] == 'Fixed Amount' && !empty($discount['value']) ) {
                        $new_sale_price = $regular_price - $discount['value'];
                    }

                    // Update the sale price only if it's different from the current sale price
                    if ( isset($new_sale_price) && $product->get_sale_price() != $new_sale_price ) {
                        update_post_meta( $post_id, '_price', $new_sale_price );
                        update_post_meta( $post_id, '_sale_price', $new_sale_price );
                        $product->save();
                    }
                }

                // Exit the loop once the sale price is updated
                break;
            }
        }
    }
    
     add_action( 'woocommerce_update_product', 'update_sale_price_after_regular_price_saved', 20 );
}

add_action( 'woocommerce_update_product', 'update_sale_price_after_regular_price_saved', 20 );


add_action('wp_ajax_my_php_function', 'my_php_function');
add_action('wp_ajax_nopriv_my_php_function', 'my_php_function');

function my_php_function() {
    // Your PHP logic here
    $response = array(
        'message' => 'This is a response from PHP',
        // Add any other data you want to send back
    );

    // Return the response as JSON
    wp_send_json_success($response);
}

function my_enqueue_script() {
    wp_enqueue_script('my-custom-js', get_stylesheet_directory_uri() . '/js/custom-script.js', array('jquery'), null, true);
    
    // Localize the script to pass AJAX URL
    wp_localize_script('my-custom-js', 'ajax_object', array(
        'ajax_url' => admin_url('admin-ajax.php')
    ));
}
add_action('wp_enqueue_scripts', 'my_enqueue_script');

function pass_user_login_status_to_js() {
    // Enqueue your script
    wp_enqueue_script('my-custom-js', get_template_directory_uri() . '/js/script.js', array(), false, true);

    // Check if the user is logged in
    $is_user_logged_in = is_user_logged_in() ? 'true' : 'false';

    // Pass login status to the custom.js file
    wp_localize_script('my-custom-js', 'userStatus', array(
        'isLoggedIn' => $is_user_logged_in,
    ));
}
add_action('wp_enqueue_scripts', 'pass_user_login_status_to_js');


// Add custom Videos tab in My Account navigation
add_filter( 'woocommerce_account_menu_items', 'add_videos_tab_my_account', 10, 1 );
function add_videos_tab_my_account( $menu_links ) {
    // Add the new "Videos" link after Orders
    $new = array( 'videos' => 'Videos' );
    $menu_links = array_slice( $menu_links, 0, 1, true ) 
                + $new 
                + array_slice( $menu_links, 1, NULL, true );

    return $menu_links;
}

// Register endpoint for Videos tab
add_action( 'init', 'add_videos_endpoint' );
function add_videos_endpoint() {
    add_rewrite_endpoint( 'videos', EP_ROOT | EP_PAGES );
}

// Content for Videos tab
add_action( 'woocommerce_account_videos_endpoint', 'videos_tab_content' );
function videos_tab_content() {
    // Get current user ID
    $current_user_id = get_current_user_id();
    
    // Query video posts that match the current user in `select_users`
    $args = array(
        'post_type'      => 'video-for-user',
        'posts_per_page' => -1, // Adjust as needed for multiple videos
        'meta_query'     => array(
            array(
                'key'     => 'select_users',
                'value'   => '"' . $current_user_id . '"',
                'compare' => 'LIKE'
            )
        )
    );
    
    $video_query = new WP_Query($args);
	
    if ($video_query->have_posts()) {
		echo '<table class="videobox_row">';
        while ($video_query->have_posts()) {
            $video_query->the_post();
            
            // Get the video ID from a custom field, assuming it's saved in an ACF field named 'video_id'
            $video_id = get_field('youtube_video_id');
            $video_title = get_the_title();

            echo '<!--<div class="videobox">
                    <div class="video_thumbnail">
                        <a data-id="' . esc_attr($video_id) . '" class="video_id">
                            <img decoding="async" src="https://i.ytimg.com/vi/' . esc_attr($video_id) . '/maxresdefault.jpg" alt="' . esc_attr($video_title) . '">
                            <div class="video_overlay"><span class="et-pb-icon"></span></div>
                        </a>
                    </div>
                    <div class="video_desc">
                        <div class="video_title">' . esc_html($video_title) . '</div>                
                    </div>
                  </div>-->
				  
				  <tr><td width="80%"><a target="_blank" href="' . esc_attr($video_id) . '" class="v_title">' . esc_html($video_title) . '</a></td><td align="right"><a target="_blank" href="' . esc_attr($video_id) . '" class="v_btn">Watch Now</a></td></tr>';
        }
		echo '</table>';
        wp_reset_postdata();
    } else {
        echo '<h3>Videos</h3><p>No videos available for you at this time.</p>';
    }
}


// Flush rewrite rules on activation
function flush_rewrite_rules_on_activation() {
    add_videos_endpoint();
	add_tracking_endpoint();
    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'flush_rewrite_rules_on_activation' );

// Add custom column for 'select_users' in the 'video-for-user' post type
add_filter('manage_video-for-user_posts_columns', 'add_select_users_column');
function add_select_users_column($columns) {
    $columns['select_users'] = 'Assigned Users';
    return $columns;
}

// Populate the 'select_users' column with user names
add_action('manage_video-for-user_posts_custom_column', 'display_select_users_column', 10, 2);
function display_select_users_column($column, $post_id) {
    if ($column === 'select_users') {
        $selected_users = get_field('select_users', $post_id);

        if ($selected_users) {
            $user_emails = array();
            foreach ($selected_users as $user) {
                // Access the email from the user object
                if (isset($user['user_email'])) {
                    $user_emails[] = $user['user_email'];
                }
            }
            echo implode(', ', $user_emails);
        } else {
            echo 'No users assigned';
        }
    }
}


function add_inline_script_to_ni_order_product_page($hook) {
    // Check if the current page is 'admin.php?page=ni-order-product'
    if (isset($_GET['page']) && $_GET['page'] === 'ni-order-product') {
        // Enqueue a dummy script to attach inline JavaScript
        wp_register_script('ni-custom-handle', '');
        wp_enqueue_script('ni-custom-handle');

        // Inline JavaScript
        $inline_script = "
            jQuery(document).ready(function($) {
                $('#select_order').append('<option value=custom>Custom</option>');
                
                $('#select_order').change(function(){
                    if($(this).val() == 'custom') {
                        $('#frmOrderItem .form-group').eq(0).after('<div class=form-group row style=display:flex><div class=col-sm-2 style=padding-left:0;><label for=select_order >Start Date</label></div><div class=col-sm-4 style=padding-left:0;><input type=date name=start_date class=form-control /></div><div class=col-sm-2><label for=order_no>End Date</label></div><div class=col-sm-4 style=padding-right:0;><input type=date name=end_date class=form-control /></div></div>');
                    } else {
                        $('#date_range').remove();
                    }
                });
                
            });
        ";

        wp_add_inline_script('ni-custom-handle', $inline_script);
    }
}
add_action('admin_enqueue_scripts', 'add_inline_script_to_ni_order_product_page');

// 1. Register multiple custom order statuses
function register_multiple_custom_order_statuses() {
    $custom_statuses = array(
        'wc-confirmed'              => 'Confirmed',
        'wc-delivered'              => 'Delivered',
        'wc-digital-orders'         => 'Digital Orders',
        'wc-in-cart'                => 'In Cart',
        'wc-in-transit'             => 'In Transit',
        'wc-pickup'                 => 'Pickup',
        'wc-refund-processed'       => 'Refund Initiated',
        'wc-returned'               => 'Returned',
        'wc-shipped'                => 'Shipped',
        'wc-undelivered'            => 'Undelivered',
        'wc-confirmation' => 'Waiting For Confirmation',
        'wc-dispatch'   => 'Waiting For Dispatch',
    );

    foreach ($custom_statuses as $status => $label) {
        register_post_status($status, array(
            'label'                     => _x($label, 'Order status', 'text-domain'),
            'public'                    => true,
            'exclude_from_search'       => false,
            'show_in_admin_all_list'    => true,
            'show_in_admin_status_list' => true,
            'label_count'               => _n_noop("$label (%s)", "$label (%s)", 'text-domain'),
        ));
    }
}
add_action('init', 'register_multiple_custom_order_statuses');

// 2. Add custom statuses to the order status dropdown
function add_custom_statuses_to_order_statuses($order_statuses) {
    $custom_statuses = array(
        'wc-confirmed'              => _x('Confirmed', 'Order status', 'text-domain'),
        'wc-delivered'              => _x('Delivered', 'Order status', 'text-domain'),
        'wc-digital-orders'         => _x('Digital Orders', 'Order status', 'text-domain'),
        'wc-in-cart'                => _x('In Cart', 'Order status', 'text-domain'),
        'wc-in-transit'             => _x('In Transit', 'Order status', 'text-domain'),
        'wc-pickup'                 => _x('Pickup', 'Order status', 'text-domain'),
        // 'wc-refund-pending'         => _x('Refund Pending', 'Order status', 'text-domain'),
        'wc-refund-processed'       => _x('Refund Initiated', 'Order status', 'text-domain'),
        'wc-returned'               => _x('Returned', 'Order status', 'text-domain'),
        'wc-shipped'                => _x('Shipped', 'Order status', 'text-domain'),
        'wc-undelivered'            => _x('Undelivered', 'Order status', 'text-domain'),
        'wc-confirmation' => _x('Waiting For Confirmation', 'Order status', 'text-domain'),
        'wc-dispatch'   => _x('Waiting For Dispatch', 'Order status', 'text-domain'),
    );

    // Insert custom statuses after 'Processing'
    $new_statuses = array();
    foreach ($order_statuses as $key => $status) {
        $new_statuses[$key] = $status;
        if ('wc-processing' === $key) {
            foreach ($custom_statuses as $custom_key => $custom_label) {
                $new_statuses[$custom_key] = $custom_label;
            }
        }
    }

    return $new_statuses;
}
add_filter('wc_order_statuses', 'add_custom_statuses_to_order_statuses');

// 3. Handle custom statuses in the admin order details page
function ensure_custom_statuses_in_admin_order_details() {
    global $post;

//     if ($post->post_type !== 'shop_order') {
//         return;
//     }
	
	if (!isset($post) || !is_object($post) || $post->post_type !== 'shop_order') {
		return;
	}
	
    $custom_statuses = array(
        'wc-confirmed'              => 'Confirmed',
        'wc-delivered'              => 'Delivered',
        'wc-digital-orders'         => 'Digital Orders',
        'wc-in-cart'                => 'In Cart',
        'wc-in-transit'             => 'In Transit',
        'wc-pickup'                 => 'Pickup',
        // 'wc-refund-pending'         => 'Refund Pending',
        'wc-refund-processed'       => 'Refund Initiated',
        'wc-returned'               => 'Returned',
        'wc-shipped'                => 'Shipped',
        'wc-undelivered'            => 'Undelivered',
        'wc-confirmation' => 'Waiting For Confirmation',
        'wc-dispatch'   => 'Waiting For Dispatch',
    );

    $order = wc_get_order($post->ID);
    if (!$order) {
        return;
    }

    // Ensure each custom status appears in the dropdown
    foreach ($custom_statuses as $status => $label) {
        echo '<script>
            jQuery(document).ready(function($) {
                $("<option>").val("' . $status . '").text("' . $label . '").appendTo("#order_status");
            });
        </script>';
    }
}
add_action('admin_footer', 'ensure_custom_statuses_in_admin_order_details');

function disable_plugin_updates( $transient ) {
    $plugin_to_disable = 'ni-woocommerce-sales-report/ni-woocommerce-sales-report.php'; // Replace with your plugin's folder and main file.

    if ( isset( $transient->response[$plugin_to_disable] ) ) {
        unset( $transient->response[$plugin_to_disable] ); // Remove the update for this specific plugin.
    }

    return $transient;
}
add_filter( 'site_transient_update_plugins', 'disable_plugin_updates' );


function custom_inline_script() {
    if (is_page('affiliates-registration-form')) {
        echo "
        <script>
            jQuery(document).ready(function($) {
                $('.register').append('<p class=\"form-row validate-required\" id=\"verify_field\" ><label for=\"profile_email\">Verify OTP<abbr class=\"required\" title=\"required\">*</abbr></label><span class=\"woocommerce-input-wrapper\"><input type=\"number\" class=\"input-text verify_otp\" disabled=\"true\" name=\"otp\" id=\"profile_otp\"><button id=\"verifyOtpButton\" class=\"woocommerce-Button woocommerce-button button wp-element-button woocommerce-form-register__submit verify_otp otp_btn\" disabled=\"true\">Verify OTP</button></span></p>');
                
                $('#profile_username_field').hide();
                $('#profile_first_name_field').hide();
                $('#profile_password_field').hide();
                $('input[name=register]').hide();
                
                $('#sendOTP').on('click', function (e) {
                    e.preventDefault(); // Prevent default form submission
                    
                    // Get the email and mobile input values
                    const email = $('#profile_email').val(); // Replace with the actual email field ID
                    const mobile = $('#profile_Phone').val(); // Replace with the actual mobile field ID
            
                    // Check if both fields are filled
                    if (!email || !mobile) {
                        alert('Please enter both email and mobile number.');
                        return;
                    }
            
                    // Send AJAX request
                    $.ajax({
                        url: ajax_object.ajax_url, // WordPress AJAX URL
                        type: 'POST',
                        data: {
                            action: 'send_otp', // Action name defined in the PHP function
                            email: email,
                            mobile: mobile,
                        },
                        beforeSend: function () {
                            // Optional: Add a loader or disable the button
                            $('#sendOtpButton').prop('disabled', true).text('Sending...');
                        },
                        success: function (response) {
                            const res = JSON.parse(response);
                            if (res.status == 'success') {
                                alert(res.message);
                                $('.verify_otp').attr('disabled', false);
                            }
                        },
                        complete: function () {
                            // Re-enable the button
                            $('#sendOtpButton').prop('disabled', false).text('Send OTP');
                        },
                        error: function () {
                            alert('An error occurred. Please try again.');
                        }
                    });
                });
                
                $('.otp_btn').on('click', function (e) {
                    e.preventDefault(); // Prevent default form submission
                    
                    const otp = $('#profile_otp').val(); // Replace with the actual mobile field ID
            
                    // Check if both fields are filled
                    if (!otp) {
                        alert('Please enter OTP.');
                        return;
                    }
            
                    // Send AJAX request
                    $.ajax({
                        url: ajax_object.ajax_url, // WordPress AJAX URL
                        type: 'POST',
                        data: {
                            action: 'verify_otp', // Action name defined in the PHP function
                            otp: otp,
                        },
                        beforeSend: function () {
                            // Optional: Add a loader or disable the button
                            $('.verify_otp').prop('disabled', true).text('Sending...');
                        },
                        success: function (response) {
                            const res = JSON.parse(response);
                            if (res.status == 'success') {
                                alert(res.message);
                                $('#profile_username_field').show();
                                $('#profile_first_name_field').show();
                                $('#profile_password_field').show();
                                $('input[name=register]').show();
                                $('#verify_field').hide();
                            }
                        },
                        complete: function () {
                            // Re-enable the button
                            $('#sendOtpButton').prop('disabled', false).text('Send OTP');
                        },
                        error: function () {
                            alert('An error occurred. Please try again.');
                        }
                    });
                });
            });
        </script>
        ";
    } else {
        echo "
        <script>
            jQuery(document).ready(function($) {
                $('#reg_username').on('blur', function () { // Trigger on field blur
                    const username = $(this).val(); // Get the username value
                    
                    if (username.trim() === '') {
                        alert('Username cannot be empty.');
                        return;
                    }
            
                    $.ajax({
                        url: 'https://www.gullybababooks.in/wp-admin/admin-ajax.php', // WordPress AJAX URL
                        type: 'POST',
                        data: {
                            action: 'check_username', // Action defined in PHP
                            username: username,
                        },
                        beforeSend: function () {
                            // Optional: Show a loader or disable the field temporarily
                            $('#username').addClass('loading');
                        },
                        success: function (response) {
                            const res = JSON.parse(response);
                            
                            if(res.status == 'error') {
                                alert(res.message); // Show the result message
                                $('#reg_username').val('');
                            }
                        },
                        complete: function () {
                            // Remove the loading state
                            $('#username').removeClass('loading');
                        },
                        error: function () {
                            alert('An error occurred. Please try again.');
                        }
                    });
                });
            })
            
            </script>
        ";
    }
}
add_action('wp_footer', 'custom_inline_script');

function check_username_exists() {
    if (isset($_POST['username'])) {
        $username = sanitize_text_field($_POST['username']);

        // Check if username exists
        if (username_exists($username)) {
            echo json_encode(array('status' => 'error', 'message' => 'Username already exists.'));
        } else {
            echo json_encode(array('status' => 'success', 'message' => 'Username is available.'));
        }
    } else {
        echo json_encode(array('status' => 'error', 'message' => 'No username provided.'));
    }

    wp_die(); // Terminate the script properly
}
add_action('wp_ajax_check_username', 'check_username_exists');
add_action('wp_ajax_nopriv_check_username', 'check_username_exists');

add_action('woocommerce_admin_order_data_after_order_details', 'add_shiprocket_button');
function add_shiprocket_button($order) {
    $order_id = $order->get_id();
	$shiprocket_status = get_post_meta($order_id, 'shiprocket_status', true);
	$speed_post = get_post_meta($order_id, '_speed_post', true);
	if($speed_post !='yes') {
		$total_weight = 0;
        foreach ($order->get_items() as $item_id => $item) {
			$product_type = '';
			$product = $item->get_product();
			if ($product) {
				$product_id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
				$categories = wp_get_post_terms($product_id, 'product_cat', array('fields' => 'slugs'));
				$allowedCategoryData = ['ignou-help-books', 'ignou-cbcs-help-books', 'ignou-combos'];
				$allowedAssignmentCategoryData = ['ignou-solved-assignments', 'ignou-cbcs-solved-assignments'];
				if (array_intersect($categories, $allowedCategoryData)) {
					$product_type = $product->get_type();
					$parent_product_id = $product->get_parent_id() ? $product->get_parent_id() : $product_id;
					if ($product_type == 'variation') {
						error_log('Variation');
						$item_quantity = $item->get_quantity();
						$weight = (float) $product->get_weight() + 0.015;
						$total_weight += $weight * $item_quantity;
					}
					else if ($product_type == 'simple') {
						error_log('Simple');
						$item_quantity = $item->get_quantity();
						$weight = (float) $product->get_weight() + 0.015;
						$total_weight += $weight * $item_quantity;
					} 
					else if ($product->is_type('woosb')) {
						$item_quantity = $item->get_quantity();
						$bundle_items = $product->get_items();
						if (!empty($bundle_items)) {
							error_log('Bundle');
							$item_quantity = 1;			
							foreach ($bundle_items as $bundle_item_id) {
								$bundle_product = wc_get_product($bundle_item_id['id']);
								if ($bundle_product->get_type() == 'variation') {
									error_log('Bundle Var');
									$weight = (float) $bundle_product->get_weight() + 0.015;
									$total_weight += $weight * $item_quantity;
								} 
								else if ($bundle_product->get_type() == 'simple') {	
									error_log('Bundle Simple');
									$weight = (float) $bundle_product->get_weight() + 0.015;
// 									error_log('Weight : '.$weight);
									$total_weight += $weight * $item_quantity;
								}
							}
						}

					}
				}
			}
		}		
    echo '<div class="shiprocket_status">';
	echo '<div class="orderweight"><label for="customer_user">Weight (kg) :</label><input type="text" name="orderweight" value="' . esc_attr($total_weight) . '"></div>';
    echo '<button id="send-to-shiprocket-btn" type="button" data-order-id="' . esc_attr($order_id) . '" data-total-weight="' . esc_attr($total_weight) . '" class="button button-primary">Send to Shiprocket</button>';
    	echo '<div class="shippingrocketstatus">Status: ' . (!empty($shiprocket_status) ? esc_html($shiprocket_status) : 'Not Sent') . '</div>';
    echo '</div>';
    echo "<script>
        jQuery(document).ready(function($) {
            $('#send-to-shiprocket-btn').on('click', function() {
                const orderId = $(this).data('order-id');
				const totalWeight = $(this).data('total-weight');
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'send_to_shiprocket',
                        order_id: orderId,
						total_weight: totalWeight,
                    },
                    success: function(response) {
                        if (response.success) {
                            alert(response.data.message);
							window.location.href = 'https://www.gullybababooks.in/wp-admin/admin.php?page=wc-orders&action=edit&id=' + orderId;
                        } else {
                            alert('Error: ' + response.data.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', error);
                        alert('AJAX request failed.');
                    }
                });
            });
        });
    </script>";
	}
}

add_action('wp_ajax_send_to_shiprocket', 'send_order_to_shiprocket');
function send_order_to_shiprocket() {
    if (!isset($_POST['order_id'])) {
        wp_send_json_error(['message' => 'Order ID not provided.']);
    }
	if (!isset($_POST['total_weight'])) {
        wp_send_json_error(['message' => 'Weight not provided.']);
    }
	$shipweight = sanitize_text_field($_POST['total_weight']);
	if (!is_numeric($shipweight) || $shipweight <= 0) {
		wp_send_json_error(['message' => 'Invalid weight provided.']);
	}

    $order_id = intval($_POST['order_id']);
    $order = wc_get_order($order_id);

    if (!$order) {
        wp_send_json_error(['message' => 'Invalid Order ID.']);
    }

    // Ensure the order is not in a failed state
    if ($order->get_status() == 'failed') {
        wp_send_json_error(['message' => 'Order status is failed.']);
    }

    // Get customer data
    $customer_id = $order->get_customer_id();
    $customer = new WC_Customer($customer_id);

    // Get country and state names
    $country = WC()->countries->countries[$order->get_billing_country()];
    $state = WC()->countries->get_states($order->get_billing_country())[$order->get_billing_state()];

    // Initialize total pages and total weight
    $total_pages = 0;
    $total_weight = 0;
    $height = 0;

    // Get order items
    $get_items = array();
    $i = 0;
    // $codeArr = [];
    
    foreach ($order->get_items() as $item_id => $item) {
        $codeArr = [];
        $product_type = '';
        // Get product object
        $product = $item->get_product();
    
        // Check if product exists and belongs to allowed categories
        if ($product) {
            $product_id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
            $codes = wp_get_post_terms($product_id, 'code', array('fields' => 'names'));
            $item_code = !empty($codes) ? implode(', ', $codes) : 'N/A';
            $categories = wp_get_post_terms($product_id, 'product_cat', array('fields' => 'slugs'));
				
            $allowedCategoryData = ['ignou-help-books', 'ignou-cbcs-help-books', 'ignou-combos'];
            
            $allowedAssignmentCategoryData = ['ignou-solved-assignments', 'ignou-cbcs-solved-assignments'];

			$itemsku = $item_code;
	
            if (array_intersect($categories, $allowedCategoryData)) {
                $length = 21;
				$breath = 14;
				
                $product_type = $product->get_type();
                $parent_product_id = $product->get_parent_id() ? $product->get_parent_id() : $product_id;
                $name = $item->get_name();
			
                // Get product language attribute and page count
                if ($product_type == 'variation') {
                    $attributes = $product->get_attributes();
                    $language = explode('-', $attributes['pa_languages']);
					$page_count = get_field('pages_'.$language[0], $parent_product_id);
					$item_quantity = $item->get_quantity();
					$total_pages += $page_count * $item_quantity;
					//$total_weight += 0.0013 * $page_count * $item_quantity;
					
					// Add by BST110
					$weight = (float) $product->get_weight() + 0.015;
					$total_weight += $weight * $item_quantity;
					
					$height = ($total_pages / 25) * 0.1;
					$sku = $itemsku;
					
                } else if ($product_type == 'simple') {
                    $attributes = $product->get_attributes();
                    $pa_languages = $attributes['pa_languages'];
                    $options = $pa_languages->get_options();
                    $term_id = $options[0];
                    $term = get_term_by('id', $term_id, 'pa_languages');
                    $language = explode('-', $term->slug);
					$page_count = get_field('pages_'.$language[0], $parent_product_id);
					$item_quantity = $item->get_quantity();
					$total_pages += $page_count * $item_quantity;
					//$total_weight += 0.0013 * $page_count * $item_quantity;
					
					// Add by BST110
					$weight = (float) $product->get_weight() + 0.015;
					$total_weight += $weight * $item_quantity;
					
					$height = ($total_pages / 25) * 0.1;
					$sku = $itemsku;
			
                } else if ($product->is_type('woosb')) {
                    $item_quantity = $item->get_quantity();
                    $sku = 'Combo_' . uniqid();

                    // Handle Smart Bundle
                    $bundle_items = $product->get_items(); // Get bundle items
                
                    if (!empty($bundle_items)) {
                        $page_count = 0;
                        $item_quantity = 0;
                        $total_pages = 0;
                        $total_weight = 0;
                        $height = 0;
                        
                        foreach ($bundle_items as $bundle_item_id) {
                            $bundle_product = wc_get_product($bundle_item_id['id']);
                            
                            if (!$bundle_product->is_in_stock()) {
                                $codes = get_the_terms( $bundle_product->get_id(), 'code' );
                                
                                foreach ($codes as $code) {
                                    $codeArr[] = $code->name;
                                    
                                    continue;
                                }
                                
                                // $name = $item->get_name() . "(Book Not included - ".implode(",", $codeArr).")";
                            }
                            
                            if ($bundle_product->get_type() == 'variation') {
                                $attributes = $bundle_product->get_attributes();
                                $language = explode('-', $attributes['pa_languages']);
            					$page_count = get_field('pages_'.$language[0], $bundle_product->parent_id);
            					$item_quantity = $item->get_quantity();
            					$total_pages += $page_count * $item_quantity;
            					//$total_weight += 0.0013 * $page_count * $item_quantity;
            					
								// Add by BST110
            					$weight = (float) $bundle_product->get_weight() + 0.015;
								$total_weight += $weight * $item_quantity;
								
            					$height = ($total_pages / 25) * 0.1;
            					$name = $item->get_name() ." - " .$language[0] ." (". $itemsku . ")";
                            } else if ($bundle_product->get_type() == 'simple') {
                                $attributes = $bundle_product->get_attributes();
                                $pa_languages = $attributes['pa_languages'];
                                $options = $pa_languages->get_options();
                                $term_id = $options[0];
                                $term = get_term_by('id', $term_id, 'pa_languages');
                                $language = explode('-', $term->slug);
            					$page_count = get_field('pages_'.$language[0], $bundle_item_id['id']);
            					$item_quantity = $item->get_quantity();
            					$total_pages += $page_count * $item_quantity;
            					//$total_weight += 0.0013 * $page_count * $item_quantity;
            					
								// Add by BST110
            					$weight = (float) $bundle_product->get_weight() + 0.015;
								$total_weight += $weight * $item_quantity;
								
            					$height = ($total_pages / 25) * 0.1;
            					$name = $item->get_name() ." - " .$language[0] ." (". $itemsku . ")";
                            }
                        }
                    }
				
                }
            } else if(array_intersect($categories, $allowedAssignmentCategoryData) && $item->get_meta_data()[0]->get_data()['value'] == 'Hard Copy Via Courier') {
                $product_type = $product->get_type();
                $parent_product_id = $product->get_parent_id() ? $product->get_parent_id() : $product_id;

                // Get product language attribute and page count
                if ($product_type == 'variable') {
					$item_quantity = $item->get_quantity();
					$total_pages += $page_count * $item_quantity;
					$total_weight += 0.55 * $item_quantity;
					$height += 2.54 * $item_quantity;
					$length += 29 * $item_quantity;
					$breath += 21 * $item_quantity;
					$itemsku = $item_code. "_" . $product->get_attributes()['pa_languages'];
                }
			
            }
			
			if ($product_type) {
			    if (count($codeArr)) {
			        $name = $name . " (Book Not Included - ".implode(', ', $codeArr).")";
			    }

                $get_items[] = array(
                    'sku' => substr($sku, 0, 45),
                    'units' => $item_quantity,
                    'selling_price' => $item->get_total(),
                    'name' => $name
                );
			}
        }
    }
    
    // echo "<pre>";
    // print_r($get_items);
    // die;
	
    // Proceed only if there are valid items
    if (empty($get_items)) {
        wp_send_json_error(['message' => 'No valid items to send to Shiprocket.']);
    }
	
	if($height < 0.5) {
		$height = 0.5;
	}
    // Login API URL
    $login_api_url = 'https://apiv2.shiprocket.in/v1/external/auth/login';
    
    // Prepare login data
    $login_data = array(
        'email' => 'kids@gullybababooks.in',
        'password' => 'Test@123'
    );
    
    // Make the login request to get the token
    $login_response = wp_remote_post($login_api_url, array(
        'method'    => 'POST',
        'body'      => json_encode($login_data),
        'headers'   => array(
            'Content-Type' => 'application/json',
        ),
    ));

    // Check if the login request is successful
    if (is_wp_error($login_response)) {
        //error_log('Failed to login to API: ' . $login_response->get_error_message());
        wp_send_json_error(['message' => 'Failed to login to Shiprocket API.']);
    } else {
        $login_body = wp_remote_retrieve_body($login_response);
        $login_data = json_decode($login_body, true);
    
        if (!empty($login_data['token'])) {
            $token = $login_data['token'];
            // Prepare order data
            $payment_method = $order->get_payment_method();
            $payment_total = $order->get_total();
    
            $create_new_order = array(
                'order_id' => $order_id . '_gb',
                'order_date' => $order->get_date_created()->date('Y-m-d H:i'),
                'order_items' => $get_items,
                'pickup_location' => 'Gullybaba',
                'billing_customer_name' => $order->get_billing_first_name(),
                'billing_last_name' => $order->get_billing_last_name(),
                'billing_address' => $order->get_billing_address_1() . ($order->get_billing_address_2() ? ', ' . $order->get_billing_address_2() : ''),
                'billing_city' => $order->get_billing_city(),
                'billing_pincode' => $order->get_billing_postcode(),
                'billing_state' => $state,
                'billing_country' => $country,
                'billing_email' => str_replace(' ', '', $order->get_billing_email()),
                'billing_phone' => $order->get_billing_phone(),
                'shipping_is_billing' => true,
                'name' => 'Order #' . $order_id,
                'units' => 1,
                'length' => $length,
                'breadth' => $breath,
                'height' => $height ?? 0,
                'weight' => $total_weight ?? 0,
                'selling_price' => $payment_total,
                'payment_method' => $payment_method != 'cod' ? 'prepaid' : 'cod',
                'sub_total' => $payment_total,
            );
            
            // echo "<pre>";
            // print_r($create_new_order);
            // die;
            
            // Prepare the API request for creating order
            $api_url = 'https://apiv2.shiprocket.in/v1/external/orders/create/adhoc';
            $response = wp_remote_post($api_url, array(
                'method'    => 'POST',
                'body'      => json_encode($create_new_order),
                'headers'   => array(
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $token,
                ),
            ));
            
            // Check for errors in the API response
            if (is_wp_error($response)) {
                //error_log('Failed to send order data to API: ' . $response->get_error_message());
                wp_send_json_error(['message' => 'Failed to send order to Shiprocket.']);
            } else {
                $body = json_decode($response['body']);
                if ($body->status == 'CANCELED') {
					//update_post_meta($order_id, 'shiprocket_status', 'Sent');
                    wp_send_json_success(['message' => 'Order already Cancelled in Shiprocket.']);
                } else if ($body->status_code == 422) {
                    $error = json_encode($body->errors);

                    wp_send_json_success(['message' => $error]);
                } else {
					
					$order = wc_get_order($order_id);
					if ($order) {
						$order->update_status('wc-dispatch');
					}
					update_post_meta($order_id, 'shiprocket_status', 'Sent');
                    wp_send_json_success(['message' => 'Order successfully sent to Shiprocket.']);
					
                }
                //error_log('Order data sent to API successfully: ' . wp_remote_retrieve_body($response));
            }
        } else {
            //error_log('Failed to retrieve API token.');
            wp_send_json_error(['message' => 'Failed to retrieve API token from Shiprocket.']);
        }
    }
}

// Add a Category column to the WooCommerce Orders page
add_filter( 'manage_woocommerce_page_wc-orders_columns', 'rudr_new_column' );
function rudr_new_column( $columns ) {
    $columns['rudr_new_column'] = 'Category';
	$columns['rudr_mob_column'] = 'Mobile';
	$columns['rudr_email_column'] = 'Email';
	if(is_admin()) {
		$columns['rudr_author_column'] = 'Updated by';
	}
	$columns['rudr_shiprocket_column'] = 'ShipRocket';
    return $columns;
}
add_action( 'manage_woocommerce_page_wc-orders_custom_column', 'rudr_display_parent_category_column', 10, 2 );
function rudr_display_parent_category_column( $column, $post_id ) {
    if ( 'rudr_new_column' === $column ) {
        $order = wc_get_order( $post_id );
        $parent_categories = [];
        foreach ( $order->get_items() as $item_id => $item ) {
            $product = $item->get_product();
            if ( !$product ) {
                continue;
            }
            $category = wc_get_order_item_meta( $item_id, 'Category', true );
            
            if ( !empty( $category ) ) {
                if ( !in_array( $category, $parent_categories ) ) {
                    $parent_categories[] = $category;
                }
            }
        }
        if ( !empty( $parent_categories ) ) {
            echo implode( ', ', $parent_categories );
        } else {
            echo '';
        }
    }
	if ( 'rudr_mob_column' === $column ) {
        $order = wc_get_order( $post_id );
        $phone = $order->get_billing_phone();
        echo $phone ? esc_html( $phone ) : '';
    }
	if ( 'rudr_email_column' === $column ) {
        $order = wc_get_order( $post_id );
        $email = $order->get_billing_email();
        echo $email ? esc_html( $email ) : '';
    }
	if(is_admin()) {
		if ('rudr_author_column' === $column) {
			if (is_object($post_id)) {
				$post_id = $post_id->get_id();
			}
			$last_updated_user_id = (int) get_post_meta($post_id, '_last_updated_user', true);

			if ($last_updated_user_id) {
				$user_info = get_userdata($last_updated_user_id);
				if ($user_info) {
					echo esc_html($user_info->display_name);
				} else {
					echo __('', 'text-domain');
				}
			} else {
				echo __('', 'text-domain');
			}
		}
	}
	if ( 'rudr_shiprocket_column' === $column ) {
        $order = wc_get_order( $post_id );
		$order_id = $order->get_id();
        $shiprocketstatus = get_post_meta($order_id, 'shiprocket_status', true);
        if (!empty($shiprocketstatus)) {
            echo '<span class="gbtn">'.$shiprocketstatus.'</span>';
        }
    }
}

// Mobile Number Validation on Checkout Page
add_action('woocommerce_checkout_process', 'custom_phone_validation_by_country');
function custom_phone_validation_by_country() {
    $billing_country = isset($_POST['billing_country']) ? $_POST['billing_country'] : '';
    $billing_phone = isset($_POST['billing_phone']) ? $_POST['billing_phone'] : '';
    if ( ! empty( $billing_phone ) && ! empty( $billing_country ) ) {
        switch ($billing_country) {
            case 'US': // United States
                if ( ! preg_match('/^\+1\d{10}$/', $billing_phone) ) {
                    wc_add_notice( __('Please enter a valid phone number of 10 digits.'), 'error' );
                }
                break;

            case 'IN': // India
                if ( ! preg_match('/^\d{10}$/', $billing_phone) ) {
                    wc_add_notice( __('Please enter a valid phone number of 10 digits.'), 'error' );
                }
                break;

            default:
                break;
        }
    }
}

// Get Shiprocket Tracking ID 
function get_shiprocket_token() {
    $login_api_url = 'https://apiv2.shiprocket.in/v1/external/auth/login';
    
    $login_data = array(
        'email'    => 'kids@gullybababooks.in', // Replace with your email
        'password' => 'Test@123'           // Replace with your password
    );

    $response = wp_remote_post( $login_api_url, array(
        'headers' => array(
            'Content-Type' => 'application/json',
        ),
        'body' => json_encode( $login_data ),
    ));

    if ( is_wp_error( $response ) ) {
        error_log( 'Shiprocket Login Error: ' . $response->get_error_message() );
        return false;
    }

    $body = wp_remote_retrieve_body( $response );
	//error_log( 'Shiprocket Login API Response: ' . $body );
    $data = json_decode( $body, true );

    if ( isset( $data['token'] ) ) {
        return $data['token'];
    }

    //error_log( 'Shiprocket Login Failed: ' . $body );
    return false;
}

function fetch_shiprocket_tracking_details( $order_id ) {
    $token = get_shiprocket_token();
    if ( ! $token ) {
        return 'Error: Unable to authenticate with Shiprocket.';
    }

    $create_shipment_api_url = 'https://apiv2.shiprocket.in/v1/external/courier/track?order_id=' . $order_id . '_gb&channel_id=417905';

    // Send GET request to fetch tracking details
    $response = wp_remote_get( $create_shipment_api_url, array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $token,
        ),
    ));

    if ( is_wp_error( $response ) ) {
        error_log( 'Shiprocket AWB Fetch Error: ' . $response->get_error_message() );
        return 'Error: Unable to fetch AWB.';
    }

    $body = wp_remote_retrieve_body( $response );
	//error_log( 'Shiprocket API Response: ' . $body );
    $data = json_decode( $body, true );

    // Check if tracking data is available
    if ( isset( $data[0]['tracking_data']['shipment_track'][0] ) ) {
        $shipment_data = $data[0]['tracking_data']['shipment_track'][0];
		//error_log( 'Shipment Data: ' . print_r( $shipment_data, true ) );
        return array(
            'awb_code'      => $shipment_data['awb_code'] ?? '',
            'pickup_date'   => $shipment_data['pickup_date'] ?? '',
            'current_status'=> $shipment_data['current_status'] ?? '',
            'courier_name'  => $shipment_data['courier_name'] ?? '',
            'edd'           => $shipment_data['edd'] ?? ''
        );
    }
	 else {
		error_log( 'No shipment tracking data found in response.' );
	}
    //error_log( 'Shiprocket AWB Fetch Failed: ' . $body );
    return 'No tracking details available.';
}

function save_shiprocket_tracking_to_order( $order_id ) {
    $tracking_details = fetch_shiprocket_tracking_details( $order_id );

    if ( is_array( $tracking_details ) && ! empty( $tracking_details['awb_code'] ) ) {
        $order = wc_get_order( $order_id );
        $order->update_meta_data( '_shiprocket_awb', $tracking_details['awb_code'] );
        $order->update_meta_data( '_shiprocket_pickup_date', $tracking_details['pickup_date'] );
        $order->update_meta_data( '_shiprocket_current_status', $tracking_details['current_status'] );
        $order->update_meta_data( '_shiprocket_courier_name', $tracking_details['courier_name'] );
        $order->update_meta_data( '_shiprocket_edd', $tracking_details['edd'] );
        $order->save();
		
		//error_log( 'Meta data saved for order: ' . $order_id );
    }
}
//add_action( 'woocommerce_process_shop_order_meta', 'save_shiprocket_tracking_to_order' );



add_action( 'woocommerce_admin_order_data_after_order_details', 'display_shiprocket_tracking_in_admin', 10, 2 );
function display_shiprocket_tracking_in_admin( $order ) {
    $awb_code = $order->get_meta( '_shiprocket_awb' );
    $pickup_date = $order->get_meta( '_shiprocket_pickup_date' );
    $current_status = $order->get_meta( '_shiprocket_current_status' );
    $courier_name = $order->get_meta( '_shiprocket_courier_name' );
    $edd = $order->get_meta( '_shiprocket_edd' );
	$sp = $order->get_meta( '_speed_post' );
	if($sp !='yes') {
	echo '
	<!--<table width="100%">
		<thead>
		<tr>
			<th>Shiprocket AWB Code</th>
			 <th>Pickup Date</th>
		<th>Current Status</th>
		<th>Courier Name</th>
		<th>Estimated Delivery Date</th>
		</tr>
		</thead>
		<tbody>
		<tr>
			<td>Shiprocket</td>
			 <td>Pickup</td>
		<td>Current</td>
		<td>Courier</td>
		<td></td>
		</tr>
		<tr>
		<td colspan="5">Shipment Tracking URL: https://www.shiprocket.in/shipment-tracking/</td>
		</tr>
		</tbody>
		</table>-->
';
    echo '<p><strong>' . __( 'Shiprocket AWB Code', 'woocommerce' ) . ':</strong> ' . esc_html( $awb_code ) . '</p>';
    echo '<p><strong>' . __( 'Pickup Date', 'woocommerce' ) . ':</strong> ' . esc_html( $pickup_date ) . '</p>';
    echo '<p><strong>' . __( 'Current Status', 'woocommerce' ) . ':</strong> ' . esc_html( $current_status ) . '</p>';
    echo '<p><strong>' . __( 'Courier Name', 'woocommerce' ) . ':</strong> ' . esc_html( $courier_name ) . '</p>';
    echo '<p><strong>' . __( 'Estimated Delivery Date', 'woocommerce' ) . ':</strong> ' . esc_html( $edd ) . '</p>';
    echo '<p>Shipment Tracking URL: <a href="https://www.shiprocket.in/shipment-tracking/" target="_blank">https://www.shiprocket.in/shipment-tracking/</a></p>';
	}
}

// Cutom Button of Get Shiprocket Details in Order Detail Page of Admin 
add_action('woocommerce_admin_order_data_after_order_details', 'get_shiprocket_detail_button');
function get_shiprocket_detail_button($order) {
    $order_id = $order->get_id();
	$speed_post = get_post_meta($order_id, '_speed_post', true);
	if($speed_post !='yes') {
    ?>
    <button id="get-shiprocket-detail-btn" type="button" data-order-id="<?php echo esc_attr($order_id); ?>" class="button button-primary">Click to Get Current Status of Shiprocket Details</button>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        $('#get-shiprocket-detail-btn').on('click', function() {
            var orderId = $(this).data('order-id');
            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                method: 'POST',
                data: {
                    action: 'fetch_shiprocket_details',
                    order_id: orderId,
                    _ajax_nonce: '<?php echo wp_create_nonce("shiprocket_nonce"); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        alert('Shiprocket details fetched and saved successfully!');
						window.location.reload();
						
                    } else {
                        alert('Error: ' + response.data);
                    }
                },
                error: function() {
                    alert('Failed to fetch Shiprocket details.');
                }
            });
        });
    });
    </script>
    <?php
	}
}

add_action('wp_ajax_fetch_shiprocket_details', 'handle_get_shiprocket_details_button');
function handle_get_shiprocket_details_button() {
    // Check nonce for security
    if ( !isset($_POST['_ajax_nonce']) || !wp_verify_nonce($_POST['_ajax_nonce'], 'shiprocket_nonce') ) {
        wp_send_json_error('Nonce verification failed');
    }
    $order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
    if ($order_id) {
        save_shiprocket_tracking_to_order($order_id);
        wp_send_json_success('Shiprocket details fetched and saved successfully!');
    } else {
        wp_send_json_error('Invalid order ID');
    }
}

// Show in my account of order page 
add_filter( 'woocommerce_account_orders_columns', 'add_tracking_id_column' );
function add_tracking_id_column( $columns ) {
    $columns['tracking_id'] = __( 'Tracking ID', 'woocommerce' );
    return $columns;
}

add_action( 'woocommerce_my_account_my_orders_column_tracking_id', 'display_tracking_id_column' );
function display_tracking_id_column( $order ) {
    $tracking_id = $order->get_meta( '_shiprocket_awb' );
    echo $tracking_id ? esc_html( $tracking_id ) : __( 'N/A', 'woocommerce' );
}

// Remove the 'Download Expiry' column from My Account page
add_filter( 'woocommerce_account_downloads_columns', 'remove_download_expires_column' );
function remove_download_expires_column( $columns ) {
    if ( isset( $columns['download-expires'] ) ) {
        unset( $columns['download-expires'] );
    }
    return $columns;
}
// Remove 'Download Expiry' from the order confirmation email
add_filter( 'woocommerce_email_order_items_table', 'remove_download_expires_from_email', 10, 2 );
function remove_download_expires_from_email( $order_items_table, $order ) {
    // Remove download expiration date from the email
    $order_items_table = preg_replace( '/<th.*?download-expires.*?<\/th>.*?<td.*?download-expires.*?<\/td>/is', '', $order_items_table );
    return $order_items_table;
}


add_action('woocommerce_order_list_table_extra_tablenav', 'woaf_show_category_filters_content', 12, 2);
function woaf_show_category_filters_content($which, $object) {
    if ('shop_order' === $which) { // Add the filter to the top navigation
        $categories = get_terms(array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => true,
        ));
        
        $parent_categories = array_filter($categories, function($category) {
            return $category->parent === 0; // Check if it's a parent category
        });

        if (!empty($parent_categories)) {
			echo '<div class="payment_type_filter_div">';
            echo '<select name="product_cat[]" id="filter_by_product_cat" class="select_multiple" data-placeholder="Filter by Category" multiple>';
            echo '<option value="">' . __('Filter by Category', 'woocommerce') . '</option>';
            $selected_cat = isset($_GET['product_cat']) ? $_GET['product_cat'] : '';
            foreach ($parent_categories as $category) {
                printf(
                    '<option value="%s" %s>%s</option>',
                    esc_attr($category->term_id),
                    selected($selected_cat, $category->term_id, false),
                    esc_html($category->name)
                );
            }
            echo '</select>
			<style>
				.select2-container--default .select2-selection--multiple .select2-selection__rendered li {
					margin: 0 !important;
				}
				.select2-container--default .select2-selection--multiple .select2-selection__rendered {
					padding: 1px 5px;
				}
				.select2-container .select2-selection--multiple .select2-selection__rendered {
					display: block;
				}
			</style>';
			
			$selected_pt = isset($_GET['payment_type_filter']) ? $_GET['payment_type_filter'] : '';
			echo '<select name="payment_type_filter" id="payment_type_filter">
					<option value="">' . esc_html__('Payment Type (All)', 'textdomain') . '</option>
					<option value="cod" ' . selected($selected_pt, 'cod', false) . '>' . esc_html__('Cash on Delivery (COD)', 'textdomain') . '</option>
					<option value="razorpay" ' . selected($selected_pt, 'ccavenue', false) . '>' . esc_html__('Prepaid', 'textdomain') . '</option>
				</select>';

            echo '<button type="submit" class="button">' . __('Filter', 'woocommerce') . '</button>';
			echo '</div>';
        }
    }
}

add_filter('woocommerce_order_list_table_prepare_items_query_args', 'woaf_filter_order_list_table_prepare_items_query_args_Category');
function woaf_filter_order_list_table_prepare_items_query_args_Category($query_vars) {
    global $wpdb;

    // Get the selected category from the dropdown
    if (!empty($_GET['product_cat']) && is_array($_GET['product_cat'])) {
        $selected_categories = array_map('intval', $_GET['product_cat']);
        $product_ids = get_posts([
            'post_type'      => 'product',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'tax_query'      => [
                [
                    'taxonomy' => 'product_cat',
                    'field'    => 'term_id',
                    'terms'    => $selected_categories,
                    'operator' => 'IN',
                ],
            ],
        ]);

        if (!empty($product_ids)) {
            $order_ids = $wpdb->get_col(
                "SELECT DISTINCT order_items.order_id 
                 FROM {$wpdb->prefix}woocommerce_order_items AS order_items
                 INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta AS order_itemmeta
                     ON order_items.order_item_id = order_itemmeta.order_item_id
                 WHERE order_itemmeta.meta_key = '_product_id'
                 AND order_itemmeta.meta_value IN (" . implode(',', array_map('intval', $product_ids)) . ")"
            );
            if (!empty($order_ids)) {
                $query_vars['post__in'] = $order_ids;
            } else {
                $query_vars['post__in'] = [0];
            }
        }
    }
	
	// Filter by payment type (COD or Online)
    if (isset($_GET['payment_type_filter']) && $_GET['payment_type_filter'] !== '') {
		
		$payment_type = sanitize_text_field($_GET['payment_type_filter']);

		// Ensure the value is properly quoted to prevent SQL injection
		$query = $wpdb->prepare(
			"SELECT post_id FROM {$wpdb->prefix}postmeta WHERE meta_key = '_payment_method' AND meta_value = '$payment_type'"
		);

		$order_ids = $wpdb->get_col($query);  
        
        if (!empty($order_ids)) {
			$query_vars['post__in'] = $order_ids;
		} else {
			$query_vars['post__in'] = array(0); // No results
		}
    }
	
	// Filter by Speed Post
    if (isset($_GET['speed_post']) && $_GET['speed_post'] !== '') {
		
		$payment_type = sanitize_text_field($_GET['speed_post']);

		// Ensure the value is properly quoted to prevent SQL injection
		$query = $wpdb->prepare(
			"SELECT post_id FROM {$wpdb->prefix}postmeta WHERE meta_key = '_speed_post' AND meta_value = 'yes'"
		);

		$order_ids = $wpdb->get_col($query);  
        
        if (!empty($order_ids)) {
			$query_vars['post__in'] = $order_ids;
		} else {
			$query_vars['post__in'] = array(0); // No results
		}
    }

    return $query_vars;
}

add_action('admin_head', 'customize_order_status_filters_dynamic');
function customize_order_status_filters_dynamic() {
    global $current_user;

    // Get the current user's order permissions
    $orderspermissions = get_user_meta($current_user->ID, 'access_orders', true);
    if (!is_array($orderspermissions)) {
		$orderspermissions = [];
	}
    //print_r($orderspermissions);
    
    //if($_GET['page'] != 'wc-orders') return;
    if (!isset($_GET['page']) || $_GET['page'] != 'wc-orders') return;
    $status = [
        'wc-failed',
        'wc-confirmed',
        'wc-processing',
        'wc-confirmed',
        'wc-refunded',
        'wc-cancelled',
        'wc-pending',
        'wc-refund-processed',
        'wc-delivered',
        'wc-in-transit',
        'wc-pickup',
        'wc-shipped',
        'wc-undelivered',
        'wc-confirmation',
        'wc-dispatch',
        'wc-on-hold'
    ];

    if ($current_user->roles[0] == 'data_entry' 
        && !array_intersect($status, $orderspermissions)
    ) {
        return;
    }
    
    // Map permissions to WooCommerce statuses
    $status_map = [
        'wc-pending' => 'wc-pending',
        'wc-failed' => 'wc-failed',
        'wc-completed' => 'wc-completed',
        'wc-processing' => 'wc-processing',
        'wc-confirmed' => 'wc-confirmed',
        'wc-on-hold' => 'wc-on-hold',
        'wc-cancelled' => 'wc-cancelled',
        'wc-refunded' => 'wc-refunded',
        'wc-refund-processed' => 'wc-refund-processed',
        'wc-delivered' => 'wc-delivered',
        'wc-in-transit' => 'wc-in-transit',
        'wc-pickup' => 'wc-pickup',
        'wc-processing' => 'wc-processing',
        'wc-shipped' => 'wc-shipped',
        'wc-undelivered' => 'wc-undelivered',
        'wc-confirmation' => 'wc-confirmation',
        'wc-dispatch' => 'wc-dispatch',
        'wc-on-hold' => 'wc-on-hold',
        'wc-custom-filter-3' => 'wc-custom-filter-3',
        'wc-custom-filter-2' => 'wc-custom-filter-2',
        'wc-custom-filter-1' => 'wc-custom-filter-1',
        'wc-custom-filter-4' => 'wc-custom-filter-4'
    ];

    // Initialize the allowed statuses array
    $allowed_statuses = [];
    foreach ($orderspermissions as $permission) {
        if (isset($status_map[$permission])) {
            $allowed_statuses[] = $status_map[$permission];
        }
    }
    
    if ($current_user->roles[0] == 'data_entry') {
        $allowed_statuses[] = 'all';
    }

    // If no allowed statuses, hide all filters
    if (empty($allowed_statuses)) return;

    ?>
    <style>
        /* Hide all order status filters by default */
        .subsubsub > li {
            display: none;
        }
    </style>
    <script type="text/javascript">
        jQuery(document).ready(function ($) {
            jQuery('a[href="admin.php?page=wc-orders"]').attr('href', 'admin.php?page=wc-orders&status=all');
            var allowedStatuses = <?php echo json_encode($allowed_statuses); ?>;

            // Ensure all filters are hidden first
            $(".subsubsub > li").hide();

            allowedStatuses.forEach(function (status) {
				$(".subsubsub > li").each(function () {
					if ($(this).hasClass(status)) {
						$(this).css('display', 'inline-block');
					}
				});
			});
			
			var filter3 = 'wc-custom-filter-3';
            if ($.inArray(filter3, allowedStatuses) !== -1) {
                setTimeout(function() {
                    document.getElementsByClassName('wc-custom-filter-3')[0].style.display = 'inline-block'
    			}, 1000)
            }
            
            var filter1 = 'wc-custom-filter-1';
            if ($.inArray(filter1, allowedStatuses) !== -1) {
                setTimeout(function() {
                    document.getElementsByClassName('wc-custom-filter-1')[0].style.display = 'inline-block'
    			}, 1000)
            }
            
            var filter2 = 'wc-custom-filter-2';
            if ($.inArray(filter2, allowedStatuses) !== -1) {
                setTimeout(function() {
                    document.getElementsByClassName('wc-custom-filter-2')[0].style.display = 'inline-block'
    			}, 1000)
            }
            
            var filter2 = 'wc-custom-filter-4';
            if ($.inArray(filter2, allowedStatuses) !== -1) {
                setTimeout(function() {
                    document.getElementsByClassName('wc-custom-filter-4')[0].style.display = 'inline-block'
    			}, 1000)
            }
        });
    </script>
    <?php
}

add_filter('woocommerce_order_list_table_prepare_items_query_args', 'permission_specific_orders');
function permission_specific_orders($query_vars) {
    global $current_user;
    $orderspermissions = get_user_meta($current_user->ID, 'access_orders', true);
    
    $status = [
        'wc-failed',
        'wc-confirmed',
        'wc-processing',
        'wc-confirmed',
        'wc-refunded',
        'wc-cancelled',
        'wc-pending',
        'wc-refund-processed',
        'wc-delivered',
        'wc-in-transit',
        'wc-pickup',
        'wc-shipped',
        'wc-undelivered',
        'wc-confirmation',
        'wc-dispatch',
        'wc-on-hold'
    ];

    if ($current_user->roles[0] == 'data_entry' 
        && array_intersect($status, $orderspermissions)
    ) {
//         if ($_GET['status'] != 'all' && isset($_GET['status'])) {
//             $query_vars['status'] = [$_GET['status']];
//         } else {
//             $query_vars['status'] = $orderspermissions;
//         }
		if (isset($_GET['status']) && $_GET['status'] != 'all') {
			$query_vars['status'] = [$_GET['status']];
		} else {
			$query_vars['status'] = $orderspermissions;
		}
        
        return $query_vars;
    }
    
    return $query_vars;
}

// Last Update by User Get
add_action('save_post_shop_order', 'track_order_last_updated_user', 10, 3);
function track_order_last_updated_user($post_id, $post, $update) {
    $current_user_id = get_current_user_id();
    if ($current_user_id) {
        update_post_meta($post_id, '_last_updated_user', $current_user_id);
    }
    else {
        //error_log("No current user found for order $post_id. Last Updated User Meta Not Saved.");
    }
}

add_action('wp_dashboard_setup', function() {
    // Remove default dashboard widgets
    remove_meta_box('dashboard_right_now', 'dashboard', 'normal'); // At a Glance
    remove_meta_box('dashboard_activity', 'dashboard', 'normal'); // Activity
    remove_meta_box('dashboard_quick_press', 'dashboard', 'side'); // Quick Draft
    remove_meta_box('dashboard_primary', 'dashboard', 'side'); // WordPress News
    remove_meta_box('dashboard_site_health', 'dashboard', 'normal'); // Site Health
    remove_meta_box('woocommerce_dashboard_status', 'dashboard', 'normal'); // WooCommerce Status
    remove_meta_box('woocommerce_dashboard_recent_reviews', 'dashboard', 'normal'); // WooCommerce Recent Reviews
});

function remove_take_over() {
    echo '<script>
            jQuery(document).ready(function($) {
                $(".notification-dialog-background").remove();
    		    $(".notification-dialog").remove();
            });
        </script>';
}
add_action('admin_footer', 'remove_take_over');

function initiate_razorpay_refund($payment_id, $amount) {
    // Razorpay API credentials
    $key_id = 'rzp_live_E1Degt6VdO1gbZ';       // Replace with your Razorpay Key ID
    $key_secret = 'Gj4vs1uRqJFSJjwrTGvzz0Q1'; // Replace with your Razorpay Key Secret

    // API endpoint for refunds
    $url = "https://api.razorpay.com/v1/payments/$payment_id/refund";

    // Refund data
    $data = [
        'amount' => $amount * 100, // Amount in paise (e.g., ₹100 = 10000 paise)
    ];

    // Initialize cURL session
    $ch = curl_init();

    // Set cURL options
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_USERPWD, $key_id . ':' . $key_secret);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
    ]);

    // Execute cURL request and fetch response
    $response = curl_exec($ch);

    // Check for errors
    if (curl_errno($ch)) {
        return 'Error:' . curl_error($ch);
    }

    // Close cURL session
    curl_close($ch);

    // Decode and return the response
    return json_decode($response, true);
}

// add_action('woocommerce_order_refunded', 'handle_razorpay_refund', 10, 2);
add_action('wp_ajax_refund_action', 'refund_action');
function refund_action($order_id) {
    $order_id = $_POST['order_id'];
    
    $order = wc_get_order($order_id);
    $payment_id = $order->get_transaction_id(); // Retrieve Razorpay Payment ID

    global $wpdb;
    
    $refund_id = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} 
             WHERE post_type = 'shop_order_refund' 
             AND post_parent = %d 
             ORDER BY post_date DESC 
             LIMIT 1",
            $order_id
        )
    );

    if (!$payment_id) {
        $order->add_order_note('Razorpay payment ID not found.'.$refund_id);
        
        wp_send_json_error(['message' => 'Razorpay payment ID not found.']);
        return;
    }
    
    $refund_amount = get_post_meta($refund_id, '_refund_amount', true); // Refund amount from meta
    
    if (!$refund_amount) {
        $order->add_order_note('Refund amount not found for Refund ID: ' . $refund_id);
        
        wp_send_json_error(['message' => 'Refund amount not found for Refund ID.']);
        
        return;
    }
    
    $refund_amount_in_paise = $refund_amount * 100;
    
    $available_to_refund = get_razorpay_available_to_refund($payment_id);

    if (is_wp_error($available_to_refund)) {
        $order->add_order_note('Error fetching refund details: ' . $available_to_refund->get_error_message());
        
        wp_send_json_error(['message' => 'Error fetching refund details.']);
        return;
    }
    
    if ($refund_amount_in_paise > $available_to_refund) {
        $order->add_order_note('Refund amount exceeds available balance in Razorpay.');
        
        wp_send_json_error(['message' => 'Refund amount exceeds available balance in Razorpay.']);
    }

    $response = initiate_razorpay_refund($payment_id, $refund_amount);
    
    // echo "<pre>";
    // print_r($response);
    // die;

    if (isset($response['id'])) {
        $order->add_order_note('Razorpay refund successful. Refund ID: ' . $response['id']);
        
        wp_send_json_error(['message' => 'Razorpay refund successful.']);
        
        $order->update_status('wc-refunded');
    } else {
        $order->add_order_note('Razorpay refund failed. Error: ' . json_encode($response));
        wp_send_json_error(['message' => 'Razorpay refund failed.']);
    }
}

function get_razorpay_available_to_refund($payment_id) {
    $key_id = 'rzp_live_E1Degt6VdO1gbZ';       // Replace with your Razorpay Key ID
    $key_secret = 'Gj4vs1uRqJFSJjwrTGvzz0Q1'; // Replace with your Razorpay Key Secret

    $url = "https://api.razorpay.com/v1/payments/$payment_id";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_USERPWD, $key_id . ':' . $key_secret);

    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        return new WP_Error('razorpay_api_error', curl_error($ch));
    }

    curl_close($ch);

    $data = json_decode($response, true);

    if (isset($data['error'])) {
        return new WP_Error('razorpay_api_error', $data['error']['description']);
    }

    // Calculate the total refundable amount
    $amount = $data['amount']; // Total amount in paise
    $amount_refunded = $data['amount_refunded']; // Amount already refunded in paise

    return $amount - $amount_refunded; // Remaining amount available for refund
}

// add_filter( 'woosb_is_fixed_price', '__return_true' );

function save_abandoned_cart_data() {
    global $wpdb;

    // Get the form data
    $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
    $product = isset($_POST['product']) ? sanitize_text_field($_POST['product']) : '';

    // Check if data is valid
    if (!empty($phone) && !empty($product)) {
        // Insert data into the database
        $table_name = $wpdb->prefix . 'abandoned_carts'; // Use wp_ prefix
        $wpdb->insert(
            $table_name,
            array(
                'phone' => $phone,
                'product' => $product
            )
        );

        echo "Thank you! We'll get in touch with you shortly.";
    } else {
        echo "Invalid data.";
    }

    // Always die in the end of AJAX functions
    wp_die();
}

add_action('wp_ajax_save_abandoned_cart', 'save_abandoned_cart_data');
add_action('wp_ajax_nopriv_save_abandoned_cart', 'save_abandoned_cart_data');

function abandoned_cart_menu() {
    add_menu_page(
        'Abandoned Carts',           // Page title
        'Abandoned Carts',           // Menu title
        'manage_options',            // Capability
        'abandoned-carts',           // Menu slug
        'display_abandoned_carts',   // Callback function
        'dashicons-cart',            // Icon
        6                            // Position
    );
}
add_action('admin_menu', 'abandoned_cart_menu');

function display_abandoned_carts() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'abandoned_carts';

    // Fetch data
    $results = $wpdb->get_results("SELECT * FROM $table_name ORDER BY created_at DESC", ARRAY_A);

    // Display table
    ?>
    <div class="wrap">
        <h1>Abandoned Carts</h1>
        
        <form method="post">
            <label for="start_date">Start Date:</label>
            <input type="date" id="start_date" name="start_date" required>
            
            <label for="end_date">End Date:</label>
            <input type="date" id="end_date" name="end_date" required>
            
            <input type="submit" name="export_csv" class="button button-primary" value="Export to CSV">
        </form>
        
        <table class="wp-list-table widefat fixed striped" style="margin-top:10px;">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Phone</th>
                    <th>Product</th>
                    <th>Created At</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($results)) : ?>
                    <?php foreach ($results as $row) : ?>
                        <tr>
                            <td><?php echo esc_html($row['id']); ?></td>
                            <td><?php echo esc_html($row['phone']); ?></td>
                            <td><?php echo esc_html($row['product']); ?></td>
                            <td><?php echo esc_html($row['created_at']); ?></td>
                            <td>
                                <input type='text' name='note' id=<?php echo $row['id']; ?>  value="<?php echo $row['notes']; ?>"/>
                                <input type='submit' class='add-note-button-cart' data-id=<?php echo $row['id']; ?> value='Save'/>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="5">No abandoned cart data found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <script>
        jQuery(document).on('click', '.add-note-button-cart', function () {
            var cartId = jQuery(this).data('id');
            var noteId = jQuery(this).attr('data-id');
    
            jQuery.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                method: 'POST',
                data: {
                    action: 'add_notes_to_custom_abandoned_cart',
                    abandoned_cart_id: cartId,
                    note: jQuery('#' + noteId).val()
                },
                success: function (response) {
                    alert(response.data);
                    location.reload();
                }
            });
        });
    </script>
    <?php
}

function handle_csv_export() {
    if (isset($_POST['export_csv'])) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'abandoned_carts';

        $start_date = sanitize_text_field($_POST['start_date']);
        $end_date = sanitize_text_field($_POST['end_date']);

        // Validate date inputs
        if (!validate_date($start_date) || !validate_date($end_date)) {
            wp_die('Invalid date format.');
        }

        // Fetch filtered data
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table_name WHERE DATE(created_at) BETWEEN %s AND %s",
                $start_date,
                $end_date
            ),
            ARRAY_A
        );

        if (!empty($results)) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=abandoned_carts.csv');

            $output = fopen('php://output', 'w');
            fputcsv($output, ['ID', 'Phone', 'Notes','Product', 'Created At']);

            foreach ($results as $row) {
                fputcsv($output, $row);
            }

            fclose($output);
            exit;
        } else {
            wp_die('No data to export for the selected date range.');
        }
    }
}

function validate_date($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

add_action('wp_ajax_add_notes_to_custom_abandoned_cart', 'add_notes_to_custom_abandoned_cart');
add_action('wp_ajax_nopriv_add_notes_to_custom_abandoned_cart', 'add_notes_to_custom_abandoned_cart');
add_action('admin_menu', 'abandoned_cart_menu');
add_action('admin_init', 'handle_csv_export');

function add_notes_to_custom_abandoned_cart() {
    global $wpdb;

    // Get the abandoned cart ID from the AJAX request
    $abandoned_cart_id = intval($_POST['abandoned_cart_id']);
    $custom_note = sanitize_text_field($_POST['note']);

    // Update the notes column in the database
    $wpdb->update(
        'gb_abandoned_carts',
        array('notes' => $custom_note),
        array('id' => $abandoned_cart_id),
        array('%s'),
        array('%d')
    );

    // Return a response
    wp_send_json_success('Note added successfully.');
}


function generate_refund_button_js() {
    ?>
    <script type="text/javascript">
        jQuery(document).ready(function($) {
            $(".wc-order-totals-items").append('<div class="d-flex generate_section"><input type="number" placeholder="Leave Blank If Refund Fully" id="refund_amt" /><button type="button" class="button generate_refund">Generate Refund</button></div>');
            
            $(".refund-actions").append('<button type="button" class="button button-primary refund_btn">Refund manually</button>');
            
            $("#wcal-abandoned-orders .tablenav").css('display', 'flex');
            
            $("#wcal-abandoned-orders .tablenav").append(
                '<div class="alignleft actions">' +
                '<label for="filter-by-category" class="screen-reader-text">Filter by Category</label>' +
                '<select name="filter_category" id="filter-by-category">' +
                '<option value="">All Categories</option>' +
                '</select>' +
                '</div>'
            );
        
            // AJAX request to get WooCommerce product categories
            $.ajax({
                url: ajaxurl,
                method: 'POST',
                data: {
                    action: 'get_woocommerce_categories'
                },
                success: function(response) {
                    if (response.success) {
                        var categories = response.data;
                        $.each(categories, function(index, category) {
                            $('#filter-by-category').append(
                                '<option value="' + category.term_id + '">' + category.name + '</option>'
                            );
                        });
                        
                        var currentUrl = new URL(window.location.href);
                        
                        $("#filter-by-category").val(currentUrl.searchParams.get('filter_category'));
                    }
                }
            });
            
            $(document).on('change', '#filter-by-category', function() {
                var selectedCategory = $(this).val();
                var currentUrl = new URL(window.location.href);
                
                if (selectedCategory) {
                    currentUrl.searchParams.set('filter_category', selectedCategory);
                } else {
                    currentUrl.searchParams.delete('filter_category');
                }
        
                // Reload the page with the updated URL
                window.location.href = currentUrl.toString();
            });
            
            $(".do-manual-refund").remove();
            $(".do-api-refund").remove();
            
            $(".refund-items").css({
                'padding': '7px',
                'width': '100px'
            });
            
            $(document.body).on('click', '.generate_refund', function() {
                var order_id = $('#post_ID').val();
                var refund_amt = $('#refund_amt').val();

                if (!confirm('Are you sure you want to generate a refund?')) {
                    return;
                }

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'generate_refund_action',
                        order_id: order_id,
                        refund_amt: refund_amt
                    },
                    success: function(response) {
                        alert(response.data.message);
                        location.reload();
                    },
                    error: function() {
                        alert('Something went wrong. Please try again.');
                    }
                });
            });
            
            $(document.body).on('click', '.refund_btn', function() {
                var order_id = $('#post_ID').val();
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'refund_action',
                        order_id: order_id
                    },
                    success: function(response) {
                        alert(response.data.message);
                    },
                    error: function() {
                        alert('Something went wrong. Please try again.');
                    }
                });
            });
            
            $('.abandoned_order_ids .delete').remove();
        });
    </script>
    <?php
}

add_action('admin_footer', 'generate_refund_button_js');

add_action('wp_ajax_generate_refund_action', 'generate_refund_action');
function generate_refund_action() {
    $order_id = intval($_POST['order_id']);
    $refund_amt = intval($_POST['refund_amt']);
    
    $order = wc_get_order($order_id);

    if (!$order) {
        wp_send_json_error(['message' => 'Order not found.']);
    }

    // Calculate the refund amount (you can adjust the logic as needed)
    if(!$refund_amt) {
        $total_refundable = $order->get_total() - $order->get_total_refunded();
    } else {
        $total_refundable = $refund_amt;
    }

    if ($total_refundable <= 0) {
        wp_send_json_error(['message' => 'No amount available for refund.']);
    }

    // Create a new refund post in the wp_posts table
    $refund_post_id = wp_insert_post([
        'post_type'   => 'shop_order_refund',
        'post_status' => 'wc-completed',
        'post_parent' => $order_id,
        'post_title'  => 'Refund for Order #' . $order_id,
        'post_content' => '',
    ]);

    if (is_wp_error($refund_post_id)) {
        wp_send_json_error(['message' => 'Failed to generate refund.']);
    }

    // Save the refund amount as post meta
    update_post_meta($refund_post_id, '_refund_amount', $total_refundable);

    // Add an order note
    $order->add_order_note('Refund generated successfully. Refund Amount: ' . wc_price($total_refundable));

    wp_send_json_success(['message' => 'Refund generated successfully!']);
}

add_filter('woocommerce_order_actions', function($actions, $order) {
    // Check if the order is COD
    if ($order->get_payment_method() === 'cod') {
        ?>
            <script>
                jQuery(document).ready(function(){
                        jQuery(".wc-order-bulk-actions").remove();
                })
            </script>
        <?php
    }
    
    global $current_user;
    $orderspermissions = get_user_meta($current_user->ID, 'access_orders', true);
    global $wpdb;
    
    $refund_id = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} 
             WHERE post_type = 'shop_order_refund' 
             AND post_parent = %d 
             ORDER BY post_date DESC 
             LIMIT 1",
            $order->id
        )
    );
    
    $refund_amount = get_post_meta($refund_id, '_refund_amount', true); // Refund amount from meta
    
    if ($current_user->roles[0] == 'data_entry' && array_intersect(['wc-refund-processed'], $orderspermissions)) {
        ?>
            <script>
                jQuery(document).ready(function() {
                    setTimeout(function(){
                        var amount = <?php echo $refund_amount; ?>;
                        jQuery('.wc-order-totals tbody').append('<tr><td class="label">Refund Amount:</td><td width="1%"></td><td class="total"><span class="woocommerce-Price-amount amount"><bdi><span class="woocommerce-Price-currencySymbol">₹</span>' + amount + '</bdi></span></td></tr>');
                        
                        jQuery(".generate_section").remove();
                    }, 1000)
                })
            </script>
        <?php
    }
    
    return $actions;
}, 10, 2);


// Add a author column for the last updated by in the product list of admin
function add_author_column_to_product_list( $columns ) {
    $columns['author'] = __( 'Author', 'textdomain' );
    return $columns;
}
add_filter( 'manage_edit-product_columns', 'add_author_column_to_product_list' );

// Check out of stock product for combo and alert to the users
function custom_inline_scripts() {
        echo "
        <script>
        jQuery(document).ready(function($) {
            $('.product-type-woosb .single_add_to_cart_button').click(function() {
                var productId = $(this).val();
                $.ajax({
                    url: 'https://www.gullybababooks.in/wp-admin/admin-ajax.php',
                    type: 'POST',
                    data: {
                        action: 'get_product_info',
                        product_id: productId
                    },
                    success: function(response) {
                        if (response.success) {
                            if (response.data.out_of_stock_items.length > 0) {
                                var outOfStockNames = response.data.out_of_stock_items.map(function(item) {
                                    return item.name + ' (Code: ' + item.code + ')';
                                }).join(', ');
                    
                                alert('The following items are out of stock: ' + outOfStockNames);
                            }
                        } else {
                        }
                    },
                    error: function() {
                    }
                });
            })
            
            $('.combo_cart_btn .add_to_cart_button').click(function() {
                var productId = $(this).attr('data-product_id');
                $.ajax({
                    url: 'https://www.gullybababooks.in/wp-admin/admin-ajax.php',
                    type: 'POST',
                    data: {
                        action: 'get_product_info',
                        product_id: productId
                    },
                    success: function(response) {
                        if (response.success) {
                            if (response.data.out_of_stock_items.length > 0) {
                                var outOfStockNames = response.data.out_of_stock_items.map(function(item) {
                                    return item.name + ' (Code: ' + item.code + ')';
                                }).join(', ');
                    
                                alert('The following items are out of stock: ' + outOfStockNames);
                            }
                        } else {
                        }
                    },
                    error: function() {
                    }
                });
            })
        })
        </script>
    ";
}
add_action('wp_footer', 'custom_inline_scripts');

add_action('wp_ajax_add_notes_to_abandoned_cart', 'add_notes_to_abandoned_cart');
add_action('wp_ajax_nopriv_add_notes_to_abandoned_cart', 'add_notes_to_abandoned_cart');
function add_notes_to_abandoned_cart() {
    global $wpdb;
    
    // Get the abandoned cart ID from the AJAX request
    $abandoned_cart_id = intval($_POST['abandoned_cart_id']);
    $custom_note = sanitize_text_field($_POST['note']);

    // Update the notes column in the database
    $wpdb->update(
        'gb_ac_abandoned_cart_history_lite',
        array('notes' => $custom_note),
        array('id' => $abandoned_cart_id),
        array('%s'),
        array('%d')
    );
    
    // Return a response
    wp_send_json_success('Note added successfully.');
}

add_action('wcal_abandoned_orders_columns', 'new_columns');
function new_columns() {
    $columns = array(
        'cb'          => '<input type="checkbox" />',
		'id'          => __( 'Id', 'woocommerce-abandoned-cart' ),
		'email'       => __( 'Email Address', 'woocommerce-abandoned-cart' ),
		'customer'    => __( 'Customer', 'woocommerce-abandoned-cart' ),
		'order_total' => __( 'Order Total', 'woocommerce-abandoned-cart' ),
		'date'        => __( 'Abandoned Date', 'woocommerce-abandoned-cart' ),
		'status'      => __( 'Status of Cart', 'woocommerce-abandoned-cart' ),
		'notes'      => __( 'Notes', 'woocommerce-abandoned-cart' ),
	);
    
	return $columns;
}

add_action('wp_ajax_get_woocommerce_categories', 'get_woocommerce_categories');

function get_woocommerce_categories() {
    $categories = get_terms([
        'taxonomy' => 'product_cat',
        'hide_empty' => false,
        'parent' => 0, // Only parent categories
    ]);

    if (!is_wp_error($categories)) {
        wp_send_json_success($categories);
    } else {
        wp_send_json_error('Failed to fetch categories');
    }
}

// Hide Bundle Items and Show Total Price of Combo for Admin
if ( is_admin()) {
add_filter( 'woocommerce_order_get_items', function ( $items ) {
    if ( is_admin() && isset( $_GET['page'] ) && $_GET['page'] === 'wc-orders' ) {
        foreach ( $items as $key => $item ) {
            if ( $item->meta_exists( '_woosb_parent_id' ) || $item->meta_exists( 'woosb_parent_id' ) ) {
                unset( $items[ $key ] );
				
            }
        }
    }
    return $items;
} );
}
add_filter( 'woocommerce_order_get_items', function ( $items, $order ) {
    foreach ( $items as $key => $item ) {
        // Remove bundled child items
        if ( $item->meta_exists('_woosb_parent_id') || $item->meta_exists('woosb_parent_id') ) {
            unset($items[$key]);
            continue;
        }

        // Handle bundle parent item pricing
        if ( $item->meta_exists('_woosb_ids') ) {
	
            $product_id = $item->get_product_id();
            $product = wc_get_product($product_id);
            $discount_combo = get_post_meta($product_id, 'woosb_discount', true);

            if ($product && is_numeric($discount_combo)) {
                $sale_price_total = 0;
                $regular_price_total = 0;

                if (method_exists($product, 'get_items')) {
                    $bundled_items = $product->get_items();
                    foreach ($bundled_items as $bundled_item) {
                        $bundled_product = wc_get_product($bundled_item['id']);
                        if ($bundled_product && $bundled_product->is_in_stock()) {
                            $sale_price = $bundled_product->get_sale_price() ?: $bundled_product->get_regular_price();
                            $regular_price_total += (int) $bundled_product->get_regular_price() * (int) $bundled_item['qty'];
                            $sale_price_total += (int) $sale_price * (int) $bundled_item['qty'];
                        }
                    }
                }

                // Calculate base price with discount
                $base_price = $regular_price_total * ($discount_combo / 100);

                // Handle coupons
                $coupons = $order->get_coupon_codes();
                $coupon_discount_total = 0;

                if (!empty($coupons)) {
                    foreach ($coupons as $code) {
                        $coupon = new WC_Coupon($code);
                        $discount_amount = $coupon->get_amount();

                        if ($coupon->get_discount_type() === 'percent') {
                            $coupon_discount_total += ($base_price * $discount_amount / 100);
                        } else {
                            $coupon_discount_total += $discount_amount;
                        }
                    }
                }

                // Calculate final price, ensuring it's never negative
                $final_price = max(0, $base_price - $coupon_discount_total);

                // Set price and total for the item
                $item->set_subtotal($base_price * $item->get_quantity());
				$item->set_total($final_price * $item->get_quantity());
            }
        }
    }

    return $items;
}, 10, 2);


function adminFooterScript() {
    ?>  
    <script>
            jQuery('tr.item').each(function () {
                var url = jQuery(this).find('.name a').attr('href');

                // Create a URLSearchParams object
                var urlParams = new URLSearchParams(url.split('?')[1]);
            
                // Get the 'post' parameter
                var postId = urlParams.get('post');
        
                if (postId) {
                    jQuery.ajax({
                        url: 'https://www.gullybababooks.in/wp-admin/admin-ajax.php',
                        method: 'POST',
                        data: {
                            action: 'get_product_info',
                            product_id: postId
                        },
                        success: (response) => {
                            if (response.success) {
                                var outOfStockItems = response.data.out_of_stock_items;
        
                                if (outOfStockItems.length > 0) {
                                    var outOfStockNames = response.data.out_of_stock_items.map(function(item) {
                                        return '(Book Not included: ' + item.code + ')';
                                    }).join(', ');
                        
                                    outOfStockHtml = '<br><span style="font-size: 12px;color:red;">' + outOfStockNames + '</span>';
                                    
                                    jQuery(this).find('.wc-order-item-name').append(outOfStockHtml)
                                }
                            }
                        }
                    });
                }
            });
            
            jQuery(document).on('click','.add-note-button',function () {
                var cartId = jQuery(this).parent().parent().find('.id a').html();
                var note = jQuery(this).parent().find('input').val();
        
                jQuery.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    method: 'POST',
                    data: {
                        action: 'add_notes_to_abandoned_cart',
                        abandoned_cart_id: cartId,
                        note: note
                    },
                    success: function (response) {
                        alert(response.data);
                        location.reload();
                    }
                });
            });
    </script>
    
    <?php
}
add_action('admin_footer', 'adminFooterScript');

// AJAX handler to get product info and check stock status
function get_product_info() {
    $product_id = intval($_POST['product_id']);
    
    if (isset($_POST['url'])) {
        $product_id = url_to_postid($_POST['url']);
    }
    
    if (!isset($product_id)) {
        wp_send_json_error('Product ID not provided');
    }
    
    $product = wc_get_product($product_id);

    if (!$product) {
        wp_send_json_error('Product not found');
    }

    // Initialize arrays for stock status
    $in_stock_items = [];
    $out_of_stock_items = [];

    // Check if the product is a composite or bundle
    if ($product->is_type('woosb')) {
        // Get the bundled items
        $bundled_items = $product->get_items();
        
        $i = 0;
        foreach ($bundled_items as $key => $bundled_item) {
            $item_id = $bundled_item['id'];
            $item_product = wc_get_product($item_id);
            
            $code = get_the_terms( $item_product->get_id(), 'code' );
			
			if (!empty($code) && is_array($code) && isset($code[0]->name)) {
				$code_name = $code[0]->name;
			} else {
				$code_name = '';
			}
			
            if ($item_product) {
                if ($item_product->is_in_stock()) {
                    $in_stock_items[] = [
                        'id' => $item_product->get_id(),
                        'name' => $item_product->get_name(),
                        'code' => $code_name,
                    ];
                } else {
                    if(!$code) {
                        $code = get_the_terms( $product_id, 'code' );
                        $codes = $code[$i]->name;
                    } else {
                        $codes = $code[0]->name;
                    }
                    
                    $out_of_stock_items[] = [
                        'id' => $item_product->get_id(),
                        'name' => $item_product->get_name(),
                        'code' => $codes,
                    ];
                }
            }
            
            $i++;
        }
    }

    // Prepare the response data
    $response_data = [
        'product_id' => $product_id,
        'in_stock_items' => $in_stock_items,
        'out_of_stock_items' => $out_of_stock_items,
    ];
    
    // echo "<pre>";
    // print_r($response_data);
    // die;
    
    

    // Send the response
    wp_send_json_success($response_data);
}
add_action('wp_ajax_get_product_info', 'get_product_info');
add_action('wp_ajax_nopriv_get_product_info', 'get_product_info');

add_filter('woocommerce_order_item_name', 'customize_product_name_in_email', 10, 2);
function customize_product_name_in_email($product_name, $item) {
    $product = $item->get_product();
    
    $product_id = $item->get_product_id();
    
    $product = wc_get_product($product_id);
    
    // Initialize arrays for stock status
    $in_stock_items = [];
    $out_of_stock_items = [];

    // Check if the product is a composite or bundle
    if ($product->is_type('woosb')) {
        // Get the bundled items
        $bundled_items = $product->get_items();
        
        $i = 0;
        foreach ($bundled_items as $key => $bundled_item) {
            $item_id = $bundled_item['id'];
            $item_product = wc_get_product($item_id);
            
            $code = get_the_terms( $item_product->get_id(), 'code' );
			
			// Added 31-03-2025
			if (!empty($code) && is_array($code) && isset($code[0]->name)) {
				$code_name = $code[0]->name;
			} else {
				$code_name = '';
			}
			
            if ($item_product) {
                if ($item_product->is_in_stock()) {
                    $in_stock_items[] = [
                        'id' => $item_product->get_id(),
                        'name' => $item_product->get_name(),
                        'code' => $code_name,
                    ];
                } else {
                    if(!$code) {
                        $code = get_the_terms( $product_id, 'code' );
                        $codes = $code[$i]->name;
                    } else {
                        $codes = $code[0]->name;
                    }
                    
                    $out_of_stock_items[] = [
                        'id' => $item_product->get_id(),
                        'name' => $item_product->get_name(),
                        'code' => $codes,
                    ];
                }
            }
            
            $i++;
        }
    }
    
    if (!empty($out_of_stock_items)) {
        $out_of_stock_names = array_column($out_of_stock_items, 'name');
        $out_of_stock_code = array_column($out_of_stock_items, 'code');
        $product_name .= '<br><span style="font-size: 12px;color:red;">Book Not included: (Code:  ' . implode(', ', $out_of_stock_code) .')</span>';
    }

    return $product_name;
}

add_filter('woocommerce_cart_item_name', 'customize_cart_product_name', 10, 3);
function customize_cart_product_name($product_name, $cart_item, $cart_item_key) {
    $product_id = $cart_item['product_id'];
    
    $product = wc_get_product($product_id);
    
    // Initialize arrays for stock status
    $in_stock_items = [];
    $out_of_stock_items = [];

    // Check if the product is a composite or bundle
    if ($product->is_type('woosb')) {
        // Get the bundled items
        $bundled_items = $product->get_items();
        
        $i = 0;
        foreach ($bundled_items as $key => $bundled_item) {
            $item_id = $bundled_item['id'];
            $item_product = wc_get_product($item_id);
            
            $code = get_the_terms( $item_product->get_id(), 'code' );
			
			// Added 31-03-2025
			if (!empty($code) && is_array($code) && isset($code[0]->name)) {
				$code_name = $code[0]->name;
			} else {
				$code_name = '';
			}

            if ($item_product) {
                if ($item_product->is_in_stock()) {
                    $in_stock_items[] = [
                        'id' => $item_product->get_id(),
                        'name' => $item_product->get_name(),
                        'code' => $code_name,
                    ];
                } else {
                    if(!$code) {
                        $code = get_the_terms( $product_id, 'code' );
                        $codes = $code[$i]->name;
                    } else {
                        $codes = $code[0]->name;
                    }
                    
                    $out_of_stock_items[] = [
                        'id' => $item_product->get_id(),
                        'name' => $item_product->get_name(),
                        'code' => $codes,
                    ];
                }
            }
            
            $i++;
        }
    }
    
    if (!empty($out_of_stock_items)) {
        $out_of_stock_names = array_column($out_of_stock_items, 'name');
        $out_of_stock_code = array_column($out_of_stock_items, 'code');
        $product_name .= '<br><span style="font-size: 12px;color:red;">Book Not included: (Code:  ' . implode(', ', $out_of_stock_code) .')</span>';
    }

    return $product_name;
}

add_action('woocommerce_cart_calculate_fees', 'add_custom_shipping_fee', 10, 1);
function add_custom_shipping_fee($cart) {
    global $woocommerce;
    
    $shipping_postcode = WC()->customer->get_shipping_postcode();
    
    if (empty($shipping_postcode)) {
        $shipping_postcode = WC()->customer->get_billing_postcode();
    }
    
    $total_weight = 0;
    
    foreach ($woocommerce->cart->get_cart() as $cart_item) {
        // Ensure weight and quantity are treated as numbers
        $weight = (float) $cart_item['data']->get_weight();
        $quantity = (int) $cart_item['quantity'];
    
        $total_weight += $weight * $quantity;
    
        // Add 15 grams to each non-excluded product's weight, converted to kilograms
        // $total_weight += 0.015 * $quantity;
        
        if (isset($cart_item['Demand']) && $cart_item['Demand'] == 'Handwritten Hard Copy Via Courier') {
            $total_weight += 0.25 * $quantity;
        } else {
            // Add 15 grams to each non-excluded product's weight, converted to kilograms
            $total_weight += 0.015 * $quantity;
        }
    }
    
    $shipping_price = get_shipping_price($shipping_postcode, $total_weight);
    
    $specific_categories = ['ignou-projects', 'ignou-customized-projects-prepared-for-you', 'ignou-solved-assignments', 'ignou-cbcs-solved-assignments'];
    $contains_specific_categories = true;
    
    if (!empty($cart->get_cart())) {
        foreach ($cart->get_cart() as $cart_item) {
            $product_id = $cart_item['product_id'];
            //if (!has_term($specific_categories, 'product_cat', $product_id) || $cart_item['Demand'] === 'Handwritten Hard Copy Via Courier') {
            if (!has_term($specific_categories, 'product_cat', $product_id) || (isset($cart_item['Demand']) && $cart_item['Demand'] === 'Handwritten Hard Copy Via Courier')) {    
				$contains_specific_categories = false;
                break;
            }
        }
    } else {
        $contains_specific_categories = false; // Handle empty cart case
    }
    
    $chosen_shipping_methods = WC()->session->get('chosen_shipping_methods');
    $chosen_shipping_method = $chosen_shipping_methods[0];

    if (strpos($chosen_shipping_method, 'local_pickup:14') !== false) {
        return;
    }

    
    if($cart->get_subtotal() >= 1000 || !$total_weight || $contains_specific_categories) {
        return;
    }
    if (is_user_logged_in()) {
		if (is_numeric($shipping_price)) {
			$cart->add_fee('Shipping Charges', $shipping_price, true, '');
		}
		else {
			$cart->add_fee('Shipping Charges', 60, true, '');
		}
	}
}

function get_shipping_price($pincode, $weight) {
	global $woocommerce;
	$total_weight = 0.0;
    $pro_weight = 0;
	$other_total_weight = 0;
    $shipping_prices = get_field('pincode_&_weight_wise_shipping', 49920);
    
    if (!$shipping_prices) {
        error_log('Shipping prices not found');
        return 0;
    }

    foreach ($woocommerce->cart->get_cart() as $cart_item) {
		// Ensure weight and quantity are treated as numbers
		if (empty($cart_item['Hard_Weight'])) {
			$weight = (float) $cart_item['data']->get_weight();
		}
		$quantity = (int) $cart_item['quantity'];

		// Check if the product belongs to an excluded category
		$product_id = $cart_item['product_id'];
		$product = wc_get_product($product_id);
		$product_categories = wc_get_product_terms($product_id, 'product_cat', ['fields' => 'slugs']);

		$pro_weight = 0;

		// Check if Hard_Weight is defined for the product
		if (!empty($cart_item['Hard_Weight'])) {
			$pro_weight = 101 * $quantity / 1000;
			//error_log('Hard Weights :'.$pro_weight);
			//$pro_weight *= $quantity;
		}

		// If the product is a combo (woosb), calculate bundled weight
		if ($product->is_type('woosb')) {
			$bundle = wc_get_product($product->get_id());
			if ($bundle && method_exists($bundle, 'get_items')) {
				$bundled_items = $bundle->get_items();
				foreach ($bundled_items as $bundled_item) {
					$bundled_product = wc_get_product($bundled_item['id']);
					if ($bundled_product) {
						$combo_weight = ((float)$bundled_product->get_weight() + 0.015) * $bundled_item['qty'] * $quantity;
						$pro_weight += $combo_weight;
					}
				}
				//error_log('Combo Weight: ' . $pro_weight);
			}
		} else {
			// For other product types, add default weight with additional 15 grams
			if (empty($cart_item['Hard_Weight'])) {
				$other_weight = ($weight + 0.015) * $quantity;
				$total_weight += $other_weight;
				//error_log('Other Weights :'.$total_weight);
			}
		}
		
		if (isset($cart_item['Demand']) && $cart_item['Demand'] == 'Handwritten Hard Copy Via Courier') {
            $total_weight += $pro_weight;
        }

		// Add the product's weight to the total weight
		//$total_weight += $pro_weight;
	}

    
    // Find the shipping price based on pincode and weight
    foreach ($shipping_prices as $shipping) {
        $from_pincode = intval($shipping['from']);
        $to_pincode = intval($shipping['to']);
        
        if ($pincode >= $from_pincode && $pincode <= $to_pincode) {
            if ($total_weight <= 0.5) {
                return $shipping['05kg_price'];
            } elseif ($total_weight > 0.5 && $total_weight <= 1) {
                return $shipping['1kg_price'];
            } elseif ($total_weight > 1 && $total_weight <= 1.5) {
                return $shipping['1_5kg_price'];
            } elseif ($total_weight > 1.5 && $total_weight <= 2) {
                return $shipping['2kg_price'];
            } elseif ($total_weight > 2 && $total_weight <= 2.5) {
                return $shipping['2_5kg_price_copy'];
            } elseif ($total_weight > 2.5 && $total_weight <= 3) {
                return $shipping['3kg_price'];
            }  elseif ($total_weight > 3 && $total_weight <= 3.5) {
                return $shipping['3_5kg_price'];
            } elseif ($total_weight > 3.5 && $total_weight <= 4) {
                return $shipping['4kg_price'];
            } elseif ($total_weight > 4 && $total_weight <= 4.5) {
                return $shipping['4_5kg_price'];
            } elseif ($total_weight > 4.5 && $total_weight <= 5) {
                return $shipping['5kg_price'];
            } elseif ($total_weight > 5.5 && $total_weight <= 6) {
                return $shipping['5_5kg_price'];
            } elseif ($total_weight > 6 && $total_weight <= 10) {
                return $shipping['10kg_price'];
            } else {
                return $shipping['10kg_price']; // Fallback for weights above 10kg
            }
        }
    }
}


add_action('admin_menu', function () {
    global $submenu;

    // Remove "Add New" from the Shipping Price post type menu
    if (isset($submenu['edit.php?post_type=shipping-price'])) {
        foreach ($submenu['edit.php?post_type=shipping-price'] as $key => $menu_item) {
            if ($menu_item[0] === 'Add New') {
                unset($submenu['edit.php?post_type=shipping-price'][$key]);
            }
        }
    }
});

add_filter('post_row_actions', function ($actions, $post) {
    if ($post->post_type === 'shipping-price') {
        unset($actions['view']);
        unset($actions['trash']);
    }
    return $actions;
}, 10, 2);

add_action('admin_enqueue_scripts', function () {
    // Hide "Add New" button on the Shipping Price list page
    $screen = get_current_screen();
    if ($screen->post_type === 'shipping-price') {
        echo '<style>
            .page-title-action,li#menu-posts-shipping-price ul li:last-child { display: none !important; }
			
        </style>';
    }
});

// Start - Hide Shipping Method of Woocommerce From order 21-01-2025
add_filter('woocommerce_order_get_items', 'remove_flat_rate_from_admin_orders', 10, 2);
function remove_flat_rate_from_admin_orders($items, $order) {
    foreach ($items as $key => $item) {
        if ($item->get_type() === 'shipping' && $item->get_method_id() === 'flat_rate') {
            unset($items[$key]);
        }
    }
    return $items;
}
add_filter('woocommerce_email_order_items', 'remove_flat_rate_from_emails', 10, 2);
function remove_flat_rate_from_emails($items, $order) {
    foreach ($items as $key => $item) {
        if ($item->get_type() === 'shipping' && $item->get_method_id() === 'flat_rate') {
            unset($items[$key]);
        }
    }
    return $items;
}
add_action('wp_footer', 'add_persistent_class_to_shipping_row');
function add_persistent_class_to_shipping_row() {
    ?>
    <script>
        function handleShippingRowClass() {
            const shippingRows = document.querySelectorAll('.woocommerce-shipping-totals.shipping');
            shippingRows.forEach(row => {
                const flatRateExists = Array.from(row.querySelectorAll('label')).some(label => 
                    label.innerText.toLowerCase().includes('flat rate')
                );

                if (flatRateExists) {
                    row.classList.add('flat-rate-active');
                } else {
                    row.classList.remove('flat-rate-active');
                }
            });
        }
        document.addEventListener('DOMContentLoaded', handleShippingRowClass);
        jQuery(document.body).on('updated_cart_totals updated_checkout', handleShippingRowClass);
    </script>
    <?php
}

function get_zoho_access_token() {
    $client_id = '1000.UP7CHX9PID3MJMSSSSY5MQN5OVLNYX'; // Replace with your client ID
    $client_secret = 'f2212523a84dd6fc6879b0ca7a62be08c1b9d86413'; // Replace with your client secret
    $refresh_token = '1000.3214b2236ce48ab817450ce5fabe7491.97160fe90f0163ae914285a2019e3397'; // Replace with your refresh token
    $token_url = 'https://accounts.zoho.in/oauth/v2/token';

    // Check if an access token is stored in the database
    $access_token = get_option('zoho_access_token');
    $expiry_time = get_option('zoho_access_token_expiry');

    // If no access token or token has expired, refresh it
    if (!$access_token || time() >= $expiry_time) {
        $response = wp_remote_post($token_url, [
            'body' => [
                'refresh_token' => $refresh_token,
                'client_id'     => $client_id,
                'client_secret' => $client_secret,
                'grant_type'    => 'refresh_token',
            ],
        ]);

        if (is_wp_error($response)) {
            error_log('Zoho Token Error: ' . $response->get_error_message());
            return false;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (isset($body['access_token'])) {
            // Store the new access token and expiry time in the database
            $access_token = $body['access_token'];
            update_option('zoho_access_token', $access_token);
            update_option('zoho_access_token_expiry', time() + $body['expires_in'] - 60); // Buffer of 1 minute
        } else {
            error_log('Zoho Token Response Error: ' . print_r($body, true));
            return false;
        }
    }

    return $access_token;
}


function send_incart_data_to_zoho() {
    $access_token = get_zoho_access_token(); // Dynamically fetch token
    
    if (!$access_token) {
        error_log('Zoho Access Token not available.');
        return;
    }
    
    $zoho_url = 'https://www.zohoapis.in/crm/v2/Leads/upsert'; // Use the upsert endpoint
    
    $cart_items_info = [];
    $subtotal = 0;

    if ( WC()->cart ) {
        foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
            // Get product details
            $product = wc_get_product($cart_item['product_id']);
            
            if ($product->is_type('variable') || $product->is_type('variation')) {
                $product = wc_get_product($cart_item['variation_id']);
            }
            
            $quantity = $cart_item['quantity'];
            $price = $product->get_price();
            $total = $price * $quantity;
            $subtotal += $total;
            
            $product_categories = get_parent_category_name($product->id);
            $code = get_the_terms( $product->id, 'code' );
            
            // Store the data in the array
            $cart_items_info[] = [
                'Name1'   => $product->get_name(),
                'item_qty' => (string) $quantity,
                'Price'  => $price,
                'Total'  => (string) $total,
                'Code' => $code[0]->name,
                'Category' => $product_categories
            ];
        }
    }
    
    // echo "<pre>";
    // print_r($cart_items_info);
    // die;

    $current_user = wp_get_current_user();
    $user_name = explode(" ", $current_user->display_name);
    $user_email = $current_user->user_email; // Assuming email is unique for the user

    // Prepare Incart data
    $data = [
        'data' => [
            [
                'First_Name' => $user_name[0],
                'Last_Name' => $user_name[1]??$user_name[0],
                'Lead_Status' => 'In Cart',
                'Amount' => $subtotal,
                'Email' => $user_email, // Use this as a unique identifier
                'Items' => $cart_items_info,
            ]
        ],
        'duplicate_check_fields' => ['Email'],
    ];

    // Send data to ZOHO API
    $response = wp_remote_post($zoho_url, [
        'headers' => [
            'Authorization' => 'Zoho-oauthtoken ' . $access_token,
            'Content-Type' => 'application/json',
        ],
        'body' => json_encode($data),
    ]);
    
    // echo "<pre>";
    // print_r($response);
    // die;

    if (is_wp_error($response)) {
        error_log('ZOHO API Error: ' . $response->get_error_message());
    } else {
        $body = wp_remote_retrieve_body($response);
        error_log('ZOHO API Response: ' . $body);
    }
}

// add_action('woocommerce_cart_updated', 'send_incart_data_to_zoho');

add_filter('woocommerce_available_payment_gateways', 'remove_cod_on_cart_page');
function remove_cod_on_cart_page($available_gateways) {
    // Check if the user is on the cart page
    // if (is_cart()) {
    //     // Unset the COD payment method
    //     unset($available_gateways['cod']);
    // }
    
    $chosen_shipping_methods = WC()->session?->get('chosen_shipping_methods')??'';
	if (!empty($chosen_shipping_methods) && isset($chosen_shipping_methods[0])) {
		$chosen_shipping_method = $chosen_shipping_methods[0];
	} else {
		$chosen_shipping_method = '';
	}
    //$chosen_shipping_method = $chosen_shipping_methods[0];

    if (strpos($chosen_shipping_method, 'local_pickup:14') !== false) {
        unset($available_gateways['cod']);
    }
    

    return $available_gateways;
}

function custom_downloadable_statuses($allowed, $order) {
    $allowed_statuses = ['confirmed', 'completed'];

    if (in_array($order->get_status(), $allowed_statuses)) {
        return true;
    }

    return $allowed;
}
add_filter('woocommerce_order_is_download_permitted', 'custom_downloadable_statuses', 10, 2);

function get_todays_orders() {
    $args = array(
        'post_type'      => 'shop_order',
        'post_status'    => array('wc-processing', 'wc-completed', 'wc-pending'),
        'date_query'     => array(
            array(
                'after' => 'today',
            ),
        ),
        'posts_per_page' => -1,
    );

    $orders = get_posts($args);
    $order_ids = [];

    foreach ($orders as $order_post) {
        $order = wc_get_order($order_post->ID);
        $order_ids[] = $order->get_id();
    }

    return $order_ids;
}

function check_orders_in_shiprocket($order_ids) {
    $login_api_url = 'https://apiv2.shiprocket.in/v1/external/auth/login';
    
    // Prepare login data
    $login_data = array(
        'email' => 'kids@gullybababooks.in',
        'password' => 'Test@123'
    );
    
    // Make the login request to get the token
    $login_response = wp_remote_post($login_api_url, array(
        'method'    => 'POST',
        'body'      => json_encode($login_data),
        'headers'   => array(
            'Content-Type' => 'application/json',
        ),
    ));
    
    // Check if the login request is successful
    if (is_wp_error($login_response)) {
        //error_log('Failed to login to API: ' . $login_response->get_error_message());
        wp_send_json_error(['message' => 'Failed to login to Shiprocket API.']);
    } else {
        $login_body = wp_remote_retrieve_body($login_response);
        $login_data = json_decode($login_body, true);
    }
    
    if (!empty($login_data['token'])) {
        $token = $login_data['token'];
    }
    
    $shiprocket_token = $token;

    $headers = [
        'Authorization' => 'Bearer ' . $shiprocket_token,
        'Content-Type' => 'application/json'
    ];

    $missing_orders = [];

    foreach ($order_ids as $order_id) {
        $url = "https://apiv2.shiprocket.in/v1/external/orders/show/$order_id";

        $response = wp_remote_get($url, array(
            'headers' => $headers
        ));

        if (is_wp_error($response)) {
            continue;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (empty($body) || isset($body['message'])) {
            if ($order_id == '54317') {
                $missing_orders[] = $order_id;
            }
        }
    }

    return $missing_orders;
}


// add_action('admin_menu', function () {
//     add_menu_page('Shiprocket Order Check', 'Shiprocket Check', 'manage_options', 'shiprocket-check', 'show_shiprocket_check');
// });
function show_shiprocket_check() {
    $orders = get_todays_orders();
    $missing_orders = check_orders_in_shiprocket($orders);

    echo "<h2>Orders not found in Shiprocket:</h2>";
    if (!empty($missing_orders)) {
        echo "<ul>";
        foreach ($missing_orders as $order_id) {
            $order = wc_get_order($order_id);
            if ($order) {
                $orderDetail = new WC_Order( $order_id );
                $orderDetail->update_status("wc-waiting-for-dispatch", 'Waiting For Dispatch', TRUE);

                // $order->update_status('wc-waiting-for-dispatch', 'Updated by Shiprocket API');
                echo "<li>Order ID: $order_id</li>";
            }
        }
        echo "</ul>";
    } else {
        echo "<p>All orders exist in Shiprocket.</p>";
    }
}

add_action('woocommerce_order_list_table_extra_tablenav', 'woaf_custom_filter_demand_assignment', 12, 1);
function woaf_custom_filter_demand_assignment($which) {    
        $selected_pt = isset($_GET['demand_type_filter']) ? $_GET['demand_type_filter'] : '';
        echo '<div class="demand_type_filter_div"><select name="demand_type_filter" id="demand_type_filter">
                <option value="">' . esc_html__('Select Demand Type', 'textdomain') . '</option>
                <option value="Handwritten Scan Copy" ' . selected($selected_pt, 'Handwritten Scan Copy', false) . '>' . esc_html__('Handwritten Scan Copy', 'textdomain') . '</option>
                <option value="Handwritten Hard Copy Via Courier" ' . selected($selected_pt, 'Handwritten Hard Copy Via Courier', false) . '>' . esc_html__('Handwritten Hard Copy Via Courier', 'textdomain') . '</option>
				<option value="1" ' . selected($selected_pt, '1', false) . '>' . esc_html__('Not Available', 'textdomain') . '</option>
            </select>';
        echo '<input type="submit" class="button" value="' . __('Filter', 'woocommerce') . '"></div>';    
}

add_filter('woocommerce_order_list_table_prepare_items_query_args', 'woaf_custom_filter_demand_assignment_query');
function woaf_custom_filter_demand_assignment_query($query_vars) {
    global $wpdb;
    if (!empty($_GET['demand_type_filter'])) {
        $demand_type = sanitize_text_field($_GET['demand_type_filter']);
		if($demand_type === '1') {
			$query = $wpdb->prepare(
				"SELECT DISTINCT order_id FROM {$wpdb->prefix}woocommerce_order_items
				 WHERE order_item_id IN (
					SELECT DISTINCT order_item_id FROM {$wpdb->prefix}woocommerce_order_itemmeta
					WHERE meta_key = 'Other' AND meta_value = %s
				 )",
				$demand_type
			);
		}
		else {
			$query = $wpdb->prepare(
				"SELECT DISTINCT order_id FROM {$wpdb->prefix}woocommerce_order_items
				 WHERE order_item_id IN (
					SELECT DISTINCT order_item_id FROM {$wpdb->prefix}woocommerce_order_itemmeta
					WHERE meta_key = 'Demand' AND meta_value = %s
				 )",
				$demand_type
			);
		}

        $order_ids = $wpdb->get_col($query);

        if (!empty($order_ids)) {
            $query_vars['post__in'] = $order_ids;
        }
    }
    return $query_vars;
}
function get_product_variations() {
    if (isset($_POST['product_id'])) {
        $product_id = intval($_POST['product_id']);
        $product = wc_get_product($product_id);

        if ($product && $product->is_type('variable')) {
            $variations = $product->get_available_variations();
            $options = [];

            if (!empty($variations)) {
                echo '<option value="">Select Variation</option>';
                foreach ($variations as $variation) {
                    if ($variation['attributes']['attribute_pa_assignment-type'] == 'handwritten-assignment') {
                        $value = esc_attr($variation['attributes']['attribute_pa_assignment-session']);
                        $label = ucwords(str_replace('-', ' ', $value));
    
                        if (!in_array($value, $options)) {
                            echo '<option value="' . $value . '" data-slug="' . $label . '">' . $label . '</option>';
                            $options[] = $value;
                        }
                    }
                }
				echo '<option value="Other Session" data-slug="Other Session">Other Session</option>';
            } else {
                echo '<option value="">No Variations Found</option>';
            }
        } else {
            echo '<option value="">No Variations Available</option>';
        }
    }
    wp_die();
}
add_action('wp_ajax_get_product_variations', 'get_product_variations');
add_action('wp_ajax_nopriv_get_product_variations', 'get_product_variations');

function get_product_languages() {
    if (isset($_POST['product_id'])) {
        $product_id = intval($_POST['product_id']);
        $product = wc_get_product($product_id);
		$sess = $_POST['sess'];
        if ($product && $product->is_type('variable')) {
            $variations = $product->get_available_variations();
            
            $options = [];

            if (!empty($variations)) {
                echo '<option value="">Select Languages</option>';
                foreach ($variations as $variation) {
					if ($variation['attributes']['attribute_pa_assignment-type'] == 'handwritten-assignment' && $variation['attributes']['attribute_pa_assignment-session'] == $sess) {
						$value = esc_attr($variation['attributes']['attribute_pa_languages']);
						$label = ucwords(str_replace('-', ' ', $value));

						if (!in_array($value, $options)) {
							echo '<option value="' . $value . '" data-slug="' . $label . '">' . $label . '</option>';
							$options[] = $value;
						}
					}
                }
            } else {
                echo '<option value="">No Languages Found</option>';
            }
        } else {
            echo '<option value="">No Languages Available</option>';
        }
    }
    wp_die();
}
add_action('wp_ajax_get_product_languages', 'get_product_languages');
add_action('wp_ajax_nopriv_get_product_languages', 'get_product_languages');

// Add custom text to WooCommerce My Account dashboard
add_action( 'woocommerce_account_dashboard', 'add_custom_text_to_my_account', 5 );
function add_custom_text_to_my_account() {
    if ( is_user_logged_in() ) {
		echo '<style>
			.custom-my-account-text {
				padding: 15px;
				background-color: #ffffff;
				border: 1px solid #ddd;
				margin-top: 30px;
			}
			.custom-my-account-text h3 {
				font-weight:600;
			}
			.custom-my-account-text .flex-btns {
				display: flex;
				flex-wrap: wrap;
				gap: 10px;
			}
			.flex-btns a {
				display: flex;
				align-items: center;
				justify-content: center;
				padding: 0.6rem 1.4rem;
				background: var(--red);
				border-radius: 4px;
				color: #fff;
			}
			@media(max-width:767px) {
				.woocommerce-account.woocommerce-page.woocommerce-dashboard .woocommerce {
					display: flex;
    				flex-direction: column;
				}
				.woocommerce-account.woocommerce-page.woocommerce-dashboard .woocommerce>nav {
					order:2;
					margin-top:5px;
				}
			}
		</style>';
        echo '<div class="custom-my-account-text">';
        echo '<h3>Please check your registered email address to Reset Your Password.</h3>';
		echo '<div class="flex-btns">
			<a href="'.site_url().'/my-account/edit-address/">Add Shipping & Billing Address</a>
		</div>';
        echo '</div>';
    }
}

// Email and WhatsApp Notification to Customer When Order Status Changes by Admin
function send_custom_order_status_email($order_id, $old_status, $new_status) {
    $order = wc_get_order($order_id);
    $customer_email = $order->get_billing_email();
    $customer_name = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
	
	$billing_address = $order->get_billing_address_1();
	$billing_address2 = $order->get_billing_address_2();
	$billing_city = $order->get_billing_city();
	$billing_state = $order->get_billing_state();
	$billing_postcode = $order->get_billing_postcode();
	$billing_country = $order->get_billing_country();

	$full_billing_address = $billing_address;
	if (!empty($billing_address2)) {
		$full_billing_address .= ', ' . $billing_address2;
	}
	$full_billing_address .= ', ' . $billing_city . ', ' . $billing_state . ' ' . $billing_postcode . ', ' . $billing_country;
	
    $phone_number = get_post_meta($order_id, '_billing_phone', true);
	
	$total_paid = $order->get_total();
	$product_names = [];
    foreach ($order->get_items() as $item) {
        $product_names[] = $item->get_name();
    }
    $product_list = implode(', ', $product_names);

    if (!$customer_email) {
        return;
    }

    $custom_statuses = [
		'wc-cancelled'             	=> 'Cancelled',
		'wc-pending'             	=> 'Pending Payment',
		'wc-processing'             => 'Processing',
        'wc-confirmed'              => 'Confirmed',
        'wc-delivered'              => 'Delivered',
        'wc-in-transit'             => 'In Transit',
        'wc-pickup'                 => 'Pickup',
        'wc-refund-processed'       => 'Refund Processed',
        'wc-returned'               => 'Returned',
        'wc-shipped'                => 'Shipped',
        'wc-undelivered'            => 'Undelivered',
        'wc-confirmation'           => 'Waiting For Confirmation',
        'wc-dispatch'               => 'Waiting For Dispatch',
    ];

    $new_status = 'wc-' . trim(strtolower($new_status));
	
    if (!array_key_exists($new_status, $custom_statuses)) {
        return;
    }
    $subject = "Your Order #$order_id Status Updated";
    
	$subject = "Your Order #$order_id Status Updated";
	
	if ($new_status == 'wc-pending') {
	$message = "
		<html>
		<head>
			<title>Order Status Updated</title>
		</head>
		<body>
			<h3>⏳ <strong>Action Required:</strong> Your Order is Pending</h3>
			<p>Dear <strong>{$customer_name}</strong>,</p>
			<p>We noticed that your order is currently in <strong>pending</strong> due to incomplete payment.</p>
			<p><strong>To proceed please complete your payment</strong></p>
			
			<h3>Order Details</h3>
			<table width='100%' style='border-collapse: collapse;border-spacing: 0;'>
				<tbody>
					<tr>
						<td width='20%' style='border: 1px solid #ddd;padding: 10px;'><strong>🛍️ Order ID:</strong></td>
						<td style='border: 1px solid #ddd;padding: 10px;'>#{$order_id}</td>
					</tr>
					<tr>
						<td width='20%' style='border: 1px solid #ddd;padding: 10px;'><strong>📖 Items:</strong></td>
						<td style='border: 1px solid #ddd;padding: 10px;'>{$product_list}</td>
					</tr>
					<tr>
						<td width='20%' style='border: 1px solid #ddd;padding: 10px;'><strong>💰 Amount:</strong></td>
						<td style='border: 1px solid #ddd;padding: 10px;'>INR {$total_paid}</td>
					</tr>
				<tbody>
			</table>
			<h4>Need help, contact our support team or visit <a href='https://www.gullybababooks.in/' target='_blank'>www.gullybababooks.in</a>.</h4>
		</body>
		</html>
	";
	}
	
	if ($new_status == 'wc-confirmed') {
	$message = "
		<html>
		<head>
			<title>Order Status Updated</title>
		</head>
		<body>
			<p>Hi <strong>{$customer_name}</strong>,</p>
			<p><strong>Thank you! Your order has been placed successfully.</strong></p>
			
			<h3>Order Details</h3>
			<table width='100%' style='border-collapse: collapse;border-spacing: 0;'>
				<tbody>
					<tr>
						<td width='20%' style='border: 1px solid #ddd;padding: 10px;'><strong>🛍️ Order ID:</strong></td>
						<td style='border: 1px solid #ddd;padding: 10px;'>#{$order_id}</td>
					</tr>
					<tr>
						<td width='20%' style='border: 1px solid #ddd;padding: 10px;'><strong>📖 Items:</strong></td>
						<td style='border: 1px solid #ddd;padding: 10px;'>{$product_list}</td>
					</tr>
					<tr>
						<td width='20%' style='border: 1px solid #ddd;padding: 10px;'><strong>💰 Amount:</strong></td>
						<td style='border: 1px solid #ddd;padding: 10px;'>INR {$total_paid}</td>
					</tr>
				<tbody>
			</table>
			<h4><strong>Need any assistance? we’re happy to help you!</strong> 😊</h4>
			<h4>Thanks for choosing Gullybaba!</h4>
		</body>
		</html>
	";
	}
	
	if ($new_status == 'wc-dispatch') {
	$message = "
		<html>
		<head>
			<title>Order Status Updated</title>
		</head>
		<body>
			<h3><strong>📦 Your Order is Being Prepared!</strong></h3>
			<p>Hi <strong>{$customer_name}</strong>,</p>
			<p><strong>Your order is confirmed and is currently being packed with care.</strong></p>
			<p><strong>🛍️ It will be dispatched soon!</strong></p>
			
			<h3>Order Details</h3>
			<table width='100%' style='border-collapse: collapse;border-spacing: 0;'>
				<tbody>
					<tr>
						<td width='20%' style='border: 1px solid #ddd;padding: 10px;'><strong>🛍️ Order ID:</strong></td>
						<td style='border: 1px solid #ddd;padding: 10px;'>#{$order_id}</td>
					</tr>
					<tr>
						<td width='20%' style='border: 1px solid #ddd;padding: 10px;'><strong>📖 Items:</strong></td>
						<td style='border: 1px solid #ddd;padding: 10px;'>{$product_list}</td>
					</tr>
					<tr>
						<td width='20%' style='border: 1px solid #ddd;padding: 10px;'><strong>🚚 Status:</strong></td>
						<td style='border: 1px solid #ddd;padding: 10px;'>Preparing for Dispatch</td>
					</tr>
				<tbody>
			</table>
		</body>
		</html>
	";
	}
	
	if ($new_status == 'wc-delivered') {
	$message = "
		<html>
		<head>
			<title>Order Status Updated</title>
		</head>
		<body>
			<h3><strong>📦 Your Order Has Been Delivered!</strong></h3>
			<p>Dear <strong>{$customer_name}</strong>,</p>
			<p><strong>We’re happy to inform you that your order has been successfully delivered. 🎉</strong></p>
			
			<h3>Order Details</h3>
			<table width='100%' style='border-collapse: collapse;border-spacing: 0;'>
				<tbody>
					<tr>
						<td width='20%' style='border: 1px solid #ddd;padding: 10px;'><strong>🛍️ Order ID:</strong></td>
						<td style='border: 1px solid #ddd;padding: 10px;'>#{$order_id}</td>
					</tr>
					<tr>
						<td width='20%' style='border: 1px solid #ddd;padding: 10px;'><strong>📖 Items:</strong></td>
						<td style='border: 1px solid #ddd;padding: 10px;'>{$product_list}</td>
					</tr>
					<tr>
						<td width='20%' style='border: 1px solid #ddd;padding: 10px;'><strong>📌 Delivered To:</strong></td>
						<td style='border: 1px solid #ddd;padding: 10px;'>{$full_billing_address}</td>
					</tr>
				<tbody>
			</table>
			<h4><strong>Thank you for choosing Gullybaba!</strong> 😊</h4>
		</body>
		</html>
	";
	}
	
	if ($new_status == 'wc-in-transit') {
	$message = "
		<html>
		<head>
			<title>Order Status Updated</title>
		</head>
		<body>
			<p>Dear <strong>{$customer_name}</strong>,</p>
			<p><strong>📦 Your Order is On the Way and will arrive soon.</strong></p>
			
			<h3>Order Details</h3>
			<table width='100%' style='border-collapse: collapse;border-spacing: 0;'>
				<tbody>
					<tr>
						<td width='20%' style='border: 1px solid #ddd;padding: 10px;'><strong>🛍️ Order ID:</strong></td>
						<td style='border: 1px solid #ddd;padding: 10px;'>#{$order_id}</td>
					</tr>
					<tr>
						<td width='20%' style='border: 1px solid #ddd;padding: 10px;'><strong>🚗 Current Status:</strong></td>
						<td style='border: 1px solid #ddd;padding: 10px;'>In Transit</td>
					</tr>
				<tbody>
			</table>
			<h4><strong>Thank you for choosing Gullybaba!</strong> 😊</h4>
		</body>
		</html>
	";
	}
	
	if ($new_status == 'refunded') {
	$message = "
		<html>
		<head>
			<title>Order Status Updated</title>
		</head>
		<body>
			<p>Dear <strong>{$customer_name}</strong>,</p>
			<p><strong>Your refund request has been processed, The amount will be credited in your account within 5-7 business days</strong></p>
			<h4><strong>Thank you for choosing Gullybaba!</strong> 😊</h4>
		</body>
		</html>
	";
	}
	
	if ($new_status == 'wc-cancelled') {
	$message = "
		<html>
		<head>
			<title>Order Status Updated</title>
		</head>
		<body>
			<p>Dear <strong>{$customer_name}</strong>,</p>
			<p><strong>⚠️ Order Cancelled - Your Satisfaction Matters to Us!</strong></p>
			<p><strong>Your order #{$order_id} has been cancelled as per your request.</strong></p>
			<h3>Order Details</h3>
			<table width='100%' style='border-collapse: collapse;border-spacing: 0;'>
				<tbody>
					<tr>
						<td width='20%' style='border: 1px solid #ddd;padding: 10px;'><strong>📖 Items:</strong></td>
						<td style='border: 1px solid #ddd;padding: 10px;'>{$product_list}</td>
					</tr>
				<tbody>
			</table>
			<h4><strong>If you didn’t request this contact us immediately.</strong> 😊</h4>
			<h4><strong>ℹ️ Need help? Contact Us</strong></h4>
		</body>
		</html>
	";
	}
	
	
	if ($new_status == 'wc-pending' || $new_status == 'wc-confirmed' || $new_status == 'wc-dispatch' || $new_status == 'wc-delivered' || $new_status == 'wc-in-transit' || $new_status == 'refunded' || $new_status == 'wc-cancelled') {
		wp_mail($customer_email, $subject, $message, ['Content-Type: text/html; charset=UTF-8']);
	}
	
    if (!$phone_number) {
        return;
    }
    // Prevent duplicate WhatsApp notifications
    if (get_transient('whatsapp_sent_for_order_' . $order_id)) {
        return;
    }
    // If status is not processing, return
    if ($new_status !== 'wc-processing') {
        return;
    }

    // Set transient flag for 1 hour to prevent duplicate messages
    set_transient('whatsapp_sent_for_order_' . $order_id, true, HOUR_IN_SECONDS);

    // Get Product Names
    $product_names = [];
    foreach ($order->get_items() as $item) {
        $product_names[] = $item->get_name();
    }
    $product_list = implode(', ', $product_names);

    $api_url = "https://backend.api-wa.co/campaign/digintra/api/v2";
    $api_key = "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpZCI6IjY2OGU2ZDE4YWFiZmZkN2Q1Njg3MWNhZiIsIm5hbWUiOiJHdWxseWJhYmEgUHVibGlzaGluZyBIb3VzZSBQVlQuIExURC4iLCJhcHBOYW1lIjoiQWlTZW5zeSIsImNsaWVudElkIjoiNjY4ZTZhZmFhZGI4OGM3YzkwZjFiMTc1IiwiYWN0aXZlUGxhbiI6Ik5PTkUiLCJpYXQiOjE3MjA2MTAwNzJ9.95whh5CiFaU4SadSc-7Xy25tYsI8WPoZVToz7UNmQOw";
    $campaign_name = "Order_Confirmation";

    // WhatsApp Message Template Parameters
    $template_params = [
        $customer_name,     // {{1}} -> Customer Name
        (string) $order_id, // {{2}} -> Order ID
        $product_list
    ];

    // API Request Data
    $data = [
        "apiKey"         => $api_key,
        "campaignName"   => $campaign_name,
        "destination"    => "91" . $phone_number,
        "userName"       => $customer_name,
        "templateParams" => $template_params,
    ];

    // Send API Request
    $response = wp_remote_post($api_url, [
        'method'    => 'POST',
        'body'      => json_encode($data),
        'headers'   => [
            'Content-Type' => 'application/json'
        ]
    ]);

    if (is_wp_error($response)) {
        error_log('WhatsApp message failed: ' . $response->get_error_message());
    } else {
        //error_log('Order Status Changed');
    }
}
add_action('woocommerce_order_status_changed', 'send_custom_order_status_email', 10, 3);
// End Here

// Send New Order Notification on WhatsApp to Customer
function send_whatsapp_notification_new_order($order_id) {
    if (!$order_id) {
        return;
    }
    $order = wc_get_order($order_id);

    // If already processed, avoid duplicate messages
    if ($order->get_status() !== 'processing' || get_transient('whatsapp_sent_for_order_' . $order_id)) {
        return;
    }

    // Set transient flag for 1 hour to prevent duplicate messages
    set_transient('whatsapp_sent_for_order_' . $order_id, true, HOUR_IN_SECONDS);

    $customer_name = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
    $phone_number = get_post_meta($order_id, '_billing_phone', true);
    if (!$phone_number) {
        return;
    }

    // Get Product Names
    $product_names = [];
    foreach ($order->get_items() as $item) {
        $product_names[] = $item->get_name();
    }
    $product_list = implode(', ', $product_names);

    $api_url = "https://backend.api-wa.co/campaign/digintra/api/v2";
    $api_key = "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpZCI6IjY2OGU2ZDE4YWFiZmZkN2Q1Njg3MWNhZiIsIm5hbWUiOiJHdWxseWJhYmEgUHVibGlzaGluZyBIb3VzZSBQVlQuIExURC4iLCJhcHBOYW1lIjoiQWlTZW5zeSIsImNsaWVudElkIjoiNjY4ZTZhZmFhZGI4OGM3YzkwZjFiMTc1IiwiYWN0aXZlUGxhbiI6Ik5PTkUiLCJpYXQiOjE3MjA2MTAwNzJ9.95whh5CiFaU4SadSc-7Xy25tYsI8WPoZVToz7UNmQOw";
    $campaign_name = "Order_Confirmation";

    // WhatsApp Message Template Parameters
    $template_params = [
        $customer_name,     // {{1}} -> Customer Name
        (string) $order_id, // {{2}} -> Order ID
        $product_list
    ];

    // API Request Data
    $data = [
        "apiKey"         => $api_key,
        "campaignName"   => $campaign_name,
        "destination"    => "91" . $phone_number,
        "userName"       => $customer_name,
        "templateParams" => $template_params,
    ];

    // Send API Request
    $response = wp_remote_post($api_url, [
        'method'    => 'POST',
        'body'      => json_encode($data),
        'headers'   => [
            'Content-Type' => 'application/json'
        ]
    ]);

    if (is_wp_error($response)) {
        error_log('WhatsApp message failed: ' . $response->get_error_message());
    } else {
        //error_log('New Order');
    }
}
add_action('woocommerce_thankyou', 'send_whatsapp_notification_new_order', 10, 1);
// End Here

// Order Status Automatically Change for Specific Parent Category
function schedule_auto_confirm_order($order_id) {
    $order = wc_get_order($order_id);
    if (!$order) {
        error_log("❌ Order $order_id does not exist.");
        return;
    }
    $order_status = $order->get_status();
    error_log("🔍 Order $order_id Current Status: $order_status");

    if ($order_status !== 'processing') {
        error_log("⚠️ Order $order_id is not in 'processing', skipping...");
        return;
    }
	
	// Check if meta key 'Demand' has the value 'Handwritten Hard Copy Via Courier'
    global $wpdb;
	$demand_type = 'Handwritten Hard Copy Via Courier';
	$other_type = '1';

	// Combine both queries into one to reduce database hits
	$query = $wpdb->prepare(
		"SELECT DISTINCT order_id 
		FROM {$wpdb->prefix}woocommerce_order_items 
		WHERE order_item_id IN (
			SELECT DISTINCT order_item_id 
			FROM {$wpdb->prefix}woocommerce_order_itemmeta 
			WHERE (meta_key = 'Demand' AND meta_value = %s) 
			   OR (meta_key = 'Other' AND meta_value = %s)
		) AND order_id = %d",
		$demand_type,
		$other_type,
		$order_id
	);

	// Fetch result
	$has_meta = $wpdb->get_var($query);

	// If either meta is found, stop execution
	if ($has_meta) {
		error_log("🚫 Order $order_id has 'Demand' or 'Other' meta, skipping auto-confirm.");
		return;
	}


    // Fetch only parent product categories in the order
    $parent_categories = [];
    foreach ($order->get_items() as $item) {
        $product_id = $item->get_product_id();
        $categories = get_terms([
            'taxonomy'   => 'product_cat',
            'fields'     => 'slugs',
            'object_ids' => [$product_id],
            'parent'     => 0,
        ]);
        $parent_categories = array_merge($parent_categories, $categories);
    }

    // Remove duplicate categories
    $parent_categories = array_unique($parent_categories);
    error_log("🔍 Order $order_id Parent Categories: " . implode(', ', $parent_categories));

    // Target parent categories that allow auto-confirm
    $target_categories = ['ignou-solved-assignments', 'ignou-cbcs-solved-assignments', 'ignou-projects'];

    // Auto-confirm only if all parent categories are in $target_categories
    if (!array_diff($parent_categories, $target_categories)) { 
        if (!wp_next_scheduled('auto_confirm_order_event', [$order_id])) {
            wp_schedule_single_event(time() + 600, 'auto_confirm_order_event', [$order_id]); // 10 min
            error_log("✅ Cron Scheduled for Order $order_id in 10 min.");
        } else {
            error_log("⚠️ Cron already scheduled for Order $order_id.");
        }
    } else {
        error_log("❌ Order $order_id contains other categories, skipping auto-confirm.");
    }
}
add_action('woocommerce_thankyou', 'schedule_auto_confirm_order', 10, 1);

// Function to Change Order Status After 1 Minute
function auto_confirm_order_status($order_id) {
    $order = wc_get_order($order_id);
    
    if ($order) {
        $current_status = $order->get_status();
        error_log("🔄 Auto-Confirm Check: Order $order_id is in '$current_status' status.");

        if ($current_status === 'processing') {
            $order->update_status('wc-confirmed');
            error_log("✅ Order $order_id successfully changed to 'wc-confirmed'.");
        } else {
            error_log("⚠️ Order $order_id was not in 'on-hold', no change made.");
        }
    } else {
        error_log("❌ Order $order_id does not exist in cron function.");
    }
}
add_action('auto_confirm_order_event', 'auto_confirm_order_status', 10, 1);



// Add Speed Post Field to WooCommerce Admin Order Edit Page
add_action('woocommerce_admin_order_data_after_order_details', function ($order) {
    $speed_post = get_post_meta($order->get_id(), '_speed_post', true);
    $tracking_id = get_post_meta($order->get_id(), '_speed_tracking_id', true);
    ?>
	<div class="speed_post_details" style="float: left;background: #d7cad2;padding: 0 20px;margin-top: 30px;border-radius: 10px;">
		<h3>Speed Post Details</h3>
		<div class="flex-inputs" style="display: flex;gap: 10px;flex-wrap: wrap;">
			<p class="form-field">
				<label for="speed_post">Speed Post:</label>
				<select id="speed_post" name="speed_post">
					<option value="no" <?php selected($speed_post, 'no'); ?>>No</option>
					<option value="yes" <?php selected($speed_post, 'yes'); ?>>Yes</option>
				</select>
			</p>

			<p class="form-field tracking-id-field" style="display: <?php echo ($speed_post === 'yes') ? 'block' : 'none'; ?>;">
				<label for="speed_tracking_id">Tracking ID:</label>
				<input type="text" id="speed_tracking_id" name="speed_tracking_id" value="<?php echo esc_attr($tracking_id); ?>" placeholder="Enter Tracking ID">
			</p>

		</div>
		<p>Speed Post Tracking URL: <a href="https://www.17track.net/en" target="_blank">https://www.17track.net/en/</a></p>
	</div>
    <script>
        jQuery(document).ready(function($) {
            $('#speed_post').change(function() {
                if ($(this).val() === 'yes') {
                    $('.tracking-id-field').show();
                } else {
                    $('.tracking-id-field').hide();
                }
            });
        });
    </script>
    <?php
});

// Save Speed Post Field when the order is updated
add_action('woocommerce_process_shop_order_meta', function ($order_id) {
    $order = wc_get_order($order_id);
    if (isset($_POST['speed_post'])) {
        $speed_post_val = sanitize_text_field($_POST['speed_post']);
        $order->update_meta_data('_speed_post', $speed_post_val);
    }
    if (isset($_POST['speed_tracking_id'])) {
        $speed_tracking_id = sanitize_text_field($_POST['speed_tracking_id']);
        $order->update_meta_data('_speed_tracking_id', $speed_tracking_id);
    }
    $order->save();
});

// Change Text of Town / City on Checkout and Edit Address of My Account
add_action( 'wp_footer', 'add_checkout_label_change_script' );
function add_checkout_label_change_script() {
    if (is_checkout() || is_account_page() && is_user_logged_in()) : ?>
        <script type="text/javascript">
            jQuery(function($){
                $( document.body ).on( 'updated_checkout', function() {
                    $('label[for="billing_city"]').html('District / City <span class="required" aria-hidden="true">*</span>');
                });
				$( document ).ready(function() {
                    $('label[for="billing_city"]').html('District / City <span class="required" aria-hidden="true">*</span>');
                });
            });
        </script>
    <?php endif;
}

// Hide "Other" from frontend (Cart/Checkout) and backend (Order details)
add_filter('woocommerce_get_item_data', function ($item_data, $cart_item) {
    if (isset($cart_item['Other'])) {
        foreach ($item_data as $key => $data) {
            if (isset($data['key']) && $data['key'] === 'Other') {
                unset($item_data[$key]);
            }
        }
    }
    return $item_data;
}, 10, 2);

add_filter('woocommerce_order_item_get_formatted_meta_data', function ($formatted_meta, $item) {
    foreach ($formatted_meta as $key => $meta) {
        if (isset($meta->key) && $meta->key === 'Other') {
            unset($formatted_meta[$key]);
        }
    }
    return $formatted_meta;
}, 10, 2);



// Add Date & Phone Number Columns
function add_custom_user_columns($columns) {
    $new_columns = [];

    // "Date" column Username se pehle add karna
    

    foreach ($columns as $key => $value) {
        $new_columns[$key] = $value;
        if ($key == 'email') { 
            $new_columns['phone_number'] = __('Mobile', 'textdomain');
        }
		if ($key == 'username') { 
            $new_columns['registration_date'] = __('Date', 'textdomain');
        }
    }

    return $new_columns;
}
add_filter('manage_users_columns', 'add_custom_user_columns');

// Show Date & Phone Number Columns in Users Post Type
function show_custom_user_column_content($value, $column_name, $user_id) {
    if ($column_name == 'registration_date') {
        $user = get_userdata($user_id);
        return date('d M, Y', strtotime($user->user_registered));
    }
    if ($column_name == 'phone_number') {
        return get_user_meta($user_id, 'billing_phone', true);
    }
    return $value;
}
add_filter('manage_users_custom_column', 'show_custom_user_column_content', 10, 3);

// Date Range Filter
function add_date_filter_to_users($which) {
    if ($which !== 'top') return;

    $start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
    $end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';

    echo '<input type="date" name="start_date" value="' . esc_attr($start_date) . '" placeholder="Start Date">';
    echo '<input type="date" name="end_date" value="' . esc_attr($end_date) . '" placeholder="End Date">';
    echo '<input type="submit" value="Filter" class="button">';
}
add_action('restrict_manage_users', 'add_date_filter_to_users', 10, 1);

// Filter Users by Registration Date
function filter_users_by_registration_date($query) {
    global $pagenow;
    if (is_admin() && $pagenow == 'users.php' && isset($_GET['start_date']) && isset($_GET['end_date'])) {
        $start_date = sanitize_text_field($_GET['start_date']);
        $end_date = sanitize_text_field($_GET['end_date']);

        if (!empty($start_date) && !empty($end_date)) {
            $query->query_vars['date_query'] = [
                [
                    'after' => $start_date,
                    'before' => $end_date,
                    'inclusive' => true,
                ],
            ];
        }
    }
	if (!isset($_GET['orderby'])) {
		$query->query_vars['orderby'] = 'registered';
		$query->query_vars['order'] = 'DESC';
	}
}
add_action('pre_get_users', 'filter_users_by_registration_date');
// End

// Disable right-click and text selection on single product pages
function disable_right_click_on_product_page() {
    if (is_product()) {
        echo '
        <script>
            document.addEventListener("contextmenu", function(e) {
                e.preventDefault();
            });

            document.addEventListener("selectstart", function(e) {
                e.preventDefault();
            });

            document.addEventListener("dragstart", function(e) {
                e.preventDefault();
            });
        </script>
        <style>
            body {
                user-select: none;
            }
        </style>';
    }
}
add_action("wp_footer", "disable_right_click_on_product_page");

// State Based Coupon - Start
add_action('woocommerce_coupon_options', 'add_state_field_to_coupon');
function add_state_field_to_coupon() {
    $indian_states = WC()->countries->get_states('IN');
    $saved = get_post_meta(get_the_ID(), 'state_restriction', true);
    $selected_states = !empty($saved) ? explode(',', $saved) : [];

    echo '<p class="form-field state_restriction_field">
        <label for="state_restriction">' . __('Allowed States Only', 'woocommerce') . '</label>
        <select id="state_restriction" name="state_restriction[]" multiple="multiple" class="select_multiple" style="width:100%;">';

    foreach ($indian_states as $state_code => $state_name) {
        $selected = in_array($state_code, $selected_states) ? 'selected="selected"' : '';
        echo '<option value="' . esc_attr($state_code) . '" ' . $selected . '>' . esc_html($state_name) . '</option>';
    }

    echo '</select>
        <span class="description">' . __('Select the states allowed for this coupon. Leave empty to allow all.', 'woocommerce') . '</span>
    </p>';
}

// Save selected states
add_action('woocommerce_coupon_options_save', 'save_state_field_to_coupon');
function save_state_field_to_coupon($post_id) {
    if (isset($_POST['state_restriction'])) {
        $states = array_map('sanitize_text_field', (array) $_POST['state_restriction']);
        update_post_meta($post_id, 'state_restriction', implode(',', $states));
    } else {
        delete_post_meta($post_id, 'state_restriction');
    }
}

// Validate coupons against allowed states
add_filter('woocommerce_coupon_is_valid', 'restrict_coupon_to_allowed_states', 10, 2);
function restrict_coupon_to_allowed_states($valid, $coupon) {
    $allowed_states = get_post_meta($coupon->get_id(), 'state_restriction', true);
    $chosen_state   = WC()->customer->get_shipping_state();

    if (!empty($allowed_states)) {
        $allowed_states_array = array_map('trim', explode(',', $allowed_states));
        if (!in_array($chosen_state, $allowed_states_array)) {
            wc_add_notice(__('This coupon is not available for your state.', 'woocommerce'), 'error');
            return false;
        }
    }

    return $valid;
}

// Remove invalid coupons on state change or cart update
add_action('woocommerce_checkout_update_order_review', 'recheck_coupons_on_state_change');
add_action('woocommerce_cart_updated', 'recheck_coupons_on_state_change');
function recheck_coupons_on_state_change() {
    $chosen_state = WC()->customer->get_shipping_state();
    $applied_coupons = WC()->cart->get_applied_coupons();

    foreach ($applied_coupons as $coupon_code) {
        $coupon = new WC_Coupon($coupon_code);
        $allowed_states = get_post_meta($coupon->get_id(), 'state_restriction', true);
        if (!empty($allowed_states)) {
            $allowed_states_array = array_map('trim', explode(',', $allowed_states));
            if (!in_array($chosen_state, $allowed_states_array)) {
                WC()->cart->remove_coupon($coupon_code);
            }
        }
    }
}

// State Based Coupon - End

// Cart Count or Cart Total Update on header
add_filter('woocommerce_add_to_cart_fragments', 'custom_cart_fragments');
function custom_cart_fragments($fragments) {
    ob_start();
    ?>
    <span class="cartcount"><?php echo WC()->cart->get_cart_contents_count(); ?></span>
    <?php
    $fragments['.cartcount'] = ob_get_clean();

    ob_start();
    ?>
    <span class="carttotal"><?php echo WC()->cart->get_cart_total(); ?></span>
    <?php
    $fragments['.carttotal'] = ob_get_clean();

    return $fragments;
}

// Weight column on product list in admin
// 1. Add "Weight" column
add_filter('manage_edit-product_columns', 'add_weight_column_for_specific_categories');
function add_weight_column_for_specific_categories($columns) {
    $new_columns = [];

    foreach ($columns as $key => $value) {
        $new_columns[$key] = $value;
        if ($key === 'price') { // place after SKU column
            $new_columns['product_weight'] = __('Weight', 'woocommerce');
        }
    }

    return $new_columns;
}

// 2. Display weight in column if category ID is 15 or 30
add_action('manage_product_posts_custom_column', 'show_weight_column_for_specific_categories', 10, 2);
function show_weight_column_for_specific_categories($column, $post_id) {
    if ($column === 'product_weight') {
        $product = wc_get_product($post_id);
        $product_cat_ids = wc_get_product_term_ids($post_id, 'product_cat');

        if (in_array(15, $product_cat_ids) || in_array(30, $product_cat_ids)) {
			if ($product->is_type('variable')) {
				$variations = $product->get_children();
				$weights_by_language = [];

				foreach ($variations as $variation_id) {
					$variation = wc_get_product($variation_id);
					$variation_weight = $variation->get_weight();

					// Get language attribute from variation
					$lang = $variation->get_attribute('pa_languages');

					if ($lang && $variation_weight) {
						$weights_by_language[] = strtoupper(substr($lang, 0, 1)) . ': ' . floatval($variation_weight) . ' ' . get_option('woocommerce_weight_unit');
					}
				}

				if (!empty($weights_by_language)) {
					echo implode('<br>', $weights_by_language); // Show as separate lines
				} else {
					echo __('N/A');
				}

			} else {
				$weight = $product->get_weight();
				echo $weight ? esc_html($weight) . ' ' . get_option('woocommerce_weight_unit') : __('N/A');
			}
		}

    }
}

// 3. Make the column sortable
add_filter('manage_edit-product_sortable_columns', 'make_weight_column_sortable');
function make_weight_column_sortable($columns) {
    $columns['product_weight'] = 'product_weight';
    return $columns;
}

// 4. Apply ordering by weight
add_action('pre_get_posts', 'weight_column_orderby_query');
function weight_column_orderby_query($query) {
    if (!is_admin() || !$query->is_main_query()) {
        return;
    }

    if ($query->get('orderby') === 'product_weight') {
        $query->set('meta_key', '_weight');
        $query->set('orderby', 'meta_value_num');
    }
}