<?php
define('WP_USE_THEMES', false);
require_once('../../../wp-load.php');
global $product;
global $wpdb;
$product_ids = $_POST['selectedValues'];
$attachement = $_POST['attachement'];

if(!$attachement) {
	$product_names = array();

	foreach ($product_ids as $product_id) {
		$product = wc_get_product($product_id);
		if ($product) {
			$product_data[] = array(
				'permalink' => $product->get_permalink(),
				'taxonomy' => get_the_terms($product_id, 'code')
			);
		}
	}
	foreach ($product_data as $name) {
		$name . ", ";
		$product_links[] = $name;
	}
}	
else {
	$product = wc_get_product($product_ids);
	if ($product) {
		$product_data[] = array(
			'permalink' => $product->get_permalink(),
			'taxonomy' => get_the_terms($product_ids, 'code')
		);
		foreach ($product_data as $name) {
			$name;
			$product_links[] = $name;
		}
	}
}
// Return product links as JSON
echo json_encode($product_links);

// Don't forget to properly handle errors and sanitize input
?>