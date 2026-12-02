<?php
/**
 * Single product short description
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/single-product/short-description.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

global $post;

$product = wc_get_product( $post->ID );

$short_description = apply_filters( 'woocommerce_short_description', $product->get_short_description() );

// if ( ! $short_description ) {
// 	return;
// }

$code = get_the_terms( $product->get_id(), 'code' );
$subjects = get_the_terms( $product->get_id(), 'subject' );

$preview_english = get_field('preview_english_sample', $product->get_id());
$preview_hindi = get_field('preview_hindi_sample', $product->get_id());
$preview_urdu = get_field('preview_urdu_sample', $product->get_id());
$preview_punjabi = get_field('preview_punjabi_sample', $product->get_id());
$preview_sanskrit = get_field('preview_sanskrit_sample', $product->get_id());
$preview_bengali = get_field('preview_bengali_sample', $product->get_id());

// Define the categories for which the short description should be hidden
$hidden_category_ids = [15, 30]; // Replace with your actual category IDs

$product_id = $product->get_id();
$has_hidden_category = false;

foreach ( $hidden_category_ids as $category_id ) {
    if ( has_term( $category_id, 'product_cat', $product_id ) ) {
        $has_hidden_category = true;
        break;
    }
}
// Check if the product belongs to any of the hidden categories
if ($has_hidden_category) {

    ?>
    <div class="woocommerce-product-details__short-description">
		<p><b><?php if ( $code && ! is_wp_error( $code ) ) {foreach($code as $codes) {$code_name = $codes->name;echo $code_name;}}?></b> Top quality (Latest) Book with solved PYQ to Score High in Less Time, <b><?php if ( $code && ! is_wp_error( $code ) ) {foreach($code as $codes) {$code_name = $codes->name;echo $code_name;}}?></b> <?=get_the_title();?> for IGNOU <b><?php $product_categories = get_the_terms($post->ID, 'product_cat');if ($product_categories && !is_wp_error($product_categories)) {foreach ($product_categories as $product_category) {
						$args = array(
							'taxonomy'   => 'product_cat',
							'parent'     => $product_category->term_id,
							'hide_empty' => false,
						);
						$subcategories = get_terms($args);
						if (!empty($subcategories)) {
						$subcategories_links = array();
						foreach ($subcategories as $subcategory) {
							if (has_term($subcategory->term_id, 'product_cat', $post->ID)) {
								$subcategories_links[] = esc_html($subcategory->name);
							}
						}
						if (!empty($subcategories_links)) {
							echo implode(', ', $subcategories_links);
						}
					}
					}}?></b> <?php if($subjects && ! is_wp_error($subjects )){foreach($subjects as $subjects){$sub_name = $subjects->name;echo $sub_name;}}?>.</p>
        <ul class="no-bullets">
            <li class="bold"><i class="fa fa-check red"></i>&nbsp;Affordable Pricing</li>
            <li class="bold"><i class="fa fa-check red"></i>&nbsp;Up-to-Date Content</li>
            <li class="bold"><i class="fa fa-check red"></i>&nbsp;Easy to Understand</li>
            <li class="bold"><i class="fa fa-check red"></i>&nbsp;University Syllabus Coverage</li>
            <li class="bold"><i class="fa fa-check red"></i>&nbsp;Score High in Less Time & Efforts</li>
        </ul>
    </div>
    <?php
} else {
	
    ?>
    <div class="woocommerce-product-details__short-description">
        <?php echo $short_description; // WPCS: XSS ok. ?>
    </div>
    <?php
}
if($preview_english || $preview_hindi || $preview_urdu || $preview_punjabi || $preview_sanskrit || $preview_bengali){
echo "<button class='trigger btn et_pb_button_0 et_pb_bg_layout_light'";
if($preview_english != '') {
    echo " data-en-file='".$preview_english."'";
}
if($preview_hindi != '') {
    echo " data-hi-file='".$preview_hindi."'";
}
if($preview_urdu != '') {
    echo " data-ur-file='".$preview_urdu."'";
}
if($preview_punjabi != '') {
    echo " data-pa-file='".$preview_punjabi."'";
}
if($preview_sanskrit != '') {
    echo " data-sa-file='".$preview_sanskrit."'";
}
if($preview_bengali != '') {
    echo " data-bn-file='".$preview_bengali."'";
}

echo "><svg viewBox='0 0 24 24' width='16' height='16' stroke='currentColor' stroke-width='2' fill='none' stroke-linecap='round' stroke-linejoin='round' class='css-i6dzq1'><path d='M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z'></path><polyline points='13 2 13 9 20 9'></polyline></svg> See Preview</button>";
	}
?>
