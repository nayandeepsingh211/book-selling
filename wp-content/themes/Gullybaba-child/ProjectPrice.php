<?php
define('WP_USE_THEMES', false);
require_once('../../../wp-load.php');
include_once( WC_ABSPATH . 'includes/wc-product-functions.php' );

global $product;
$id = $_POST['id'];
$ptype = $_POST['ptype'];
$product = wc_get_product($id);
if ( $product ) {
    $regular_price = $product->get_regular_price();
	if ($ptype == 'full') {
		$price = $regular_price * .90; // Give 10% Discount
		echo '<div class="cp_price">&#8377; ' . $price . ' <del>'. $regular_price .'</del> <span class="amount-saved">You Saved 10%</span></div>';	
	} elseif($ptype == 'half') {
		$price = $regular_price * .50;
		$saveprice = $regular_price * 10 / 100;
		echo '<div class="cp_price">&#8377;' . $price . ' <del>&#8377;'. $regular_price .'</del> <span class="chance">You still have chance to <b style="color:var(--red);">Save 10% ('.$saveprice.') Extra</b>. Choose full payment option.</span></div>';
	}
	else {
		echo '<div class="cp_price">&#8377; ' . $regular_price . '</div>';
	}
    
} 
else {
    echo "Product not found.";
}	

?>