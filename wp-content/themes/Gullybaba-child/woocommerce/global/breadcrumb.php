<?php
/**
 * Shop breadcrumb
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/global/breadcrumb.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see         https://woocommerce.com/document/template-structure/
 * @package     WooCommerce\Templates
 * @version     2.3.0
 * @see         woocommerce_breadcrumb()
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $product;
$delimiter = '<span class="et-pb-icon">5</span>';

// Fetch the product categories
$product_cats = get_the_terms( get_the_ID(), 'code' );

// Display product categories before the title
if ( ! is_wp_error( $product_cats ) && ! empty( $product_cats ) ) {
	$cat_names = array();
	foreach ( $product_cats as $cat ) {
		$cat_names[] = $cat->name;
	}
	if ( has_term( array( 'ignou-projects' ), 'product_cat', get_the_ID() ) ) {
		echo '<h1 class="product_title entry-title">IGNOU <span>' . implode( ' + ', $cat_names ) . '</span> Project - ' . get_the_title() . '</h1>';
	}
	elseif ( has_term( array( 'ignou-help-books' ), 'product_cat', get_the_ID() ) ) {
		echo '<h1 class="product_title entry-title">IGNOU <span>' . implode( ' + ', $cat_names ) . '</span> ' . get_the_title() . ' - Study Material & Helpbook (Latest)</h1>';
	}
	elseif ( has_term( array( 'ignou-cbcs-help-books' ), 'product_cat', get_the_ID() ) ) {
		echo '<h1 class="product_title entry-title">IGNOU <span>' . implode( ' + ', $cat_names ) . '</span> ' . get_the_title() . ' - Study Material & Helpbook (CBCS-Latest)</h1>';
	}
	elseif ( has_term( array( 'ignou-cbcs-solved-assignments', 'ignou-solved-assignments' ), 'product_cat', get_the_ID() ) ) {
		echo '<h1 class="product_title entry-title">IGNOU <span>' . implode( ' + ', $cat_names ) . '</span> ' . get_the_title() . ' - IGNOU Solved Assignment (Latest)</h1>';
	}
	else {
		echo '<h1 class="product_title entry-title">IGNOU <span>' . implode( ' + ', $cat_names ) . '</span> ' . get_the_title() . '</h1>';
	}
}

//the_title( '<h1 class="product_title entry-title">', '</h1>' );
if ( ! empty( $breadcrumb ) ) {

	echo $wrap_before;

	foreach ( $breadcrumb as $key => $crumb ) {

		echo $before;

		if ( ! empty( $crumb[1] ) && sizeof( $breadcrumb ) !== $key + 1 ) {
			echo '<a href="' . esc_url( $crumb[1] ) . '">' . esc_html( $crumb[0] ) . '</a>';
		} else {
			echo esc_html( $crumb[0] );
		}

		echo $after;

		if ( sizeof( $breadcrumb ) !== $key + 1 ) {
			echo $delimiter;
		}
	}

	echo $wrap_after;

}
