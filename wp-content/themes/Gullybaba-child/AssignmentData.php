<?php
define('WP_USE_THEMES', false);
require_once('../../../wp-load.php');
global $product;
global $wpdb;
//$product_ids=$_POST["selectedValues"];
$product_ids = array(3697, 3722, 3653);
$product_ids;
$val = "<option value='0' selected disabled>Select Session</option>";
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
				$sessions = explode(',', $assignment_sessions);
				foreach ($sessions as $session) {
					$slugified_session = strtolower(preg_replace('/-+/', '-', preg_replace('/\s+/', '-', $session)));
					$val .= "<option value='$slugified_session'>$session</option>";
				}
				break;
			}
		}
	}
}
return $val;
?>