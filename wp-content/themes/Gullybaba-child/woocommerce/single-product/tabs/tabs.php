<?php
/**
 * Single Product tabs
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/single-product/tabs/tabs.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.6.0
 */

global $product;
if ( has_term( 496, 'product_cat', $product->get_id() ) ) {
	//echo '<div>'.do_shortcode('[et_pb_section global_module="40950"][/et_pb_section]').'</div>';
}

if ( ! has_term( 527, 'product_cat', $product->get_id() ) ) {
$langname = get_field('languages_name', $product->get_id());
if ( !empty($langname) && is_array($langname) ) {
	$langname = implode( ', ', $langname );
}
$code = get_the_terms( $product->get_id(), 'code' );
$code_name = '';
if ( $code && ! is_wp_error( $code ) ) {
	foreach ( $code as $codes ) {
		$code_name = $codes->slug;
		$code_id = $codes->term_id;
		$code_title = $codes->name;
	}
}
				
// Define your arguments
$args = array(
    'post_type' => 'product',
	'posts_per_page' => 5,
    'tax_query' => array(
        'relation' => 'AND',
        array(
            'taxonomy' => 'product_cat',
            'field'    => 'term_id',
            'terms'    => 527,
        ),
        array(
            'taxonomy' => 'code',
            'field'    => 'term_id',
            'terms'    => $code_id,
        ),
    ),
    'orderby' => 'name',
    'order' => 'asc',
);

// Query products
$products_query = new WP_Query( $args );

// Check if there are any products found
if ( $products_query->have_posts() ) {
	echo '<div class="combo-title-btn">';
	echo '<h3 class="text-center"><b>BUY '.$code_title.' COMBO and <span style="color:var(--red);">Save upto 50%</span></b></h3>';
	echo '</div>';
    echo '<div class="row combo_lists prod-combo">';
    while ( $products_query->have_posts() ) {
        $products_query->the_post();
		$coproduct = wc_get_product(get_the_ID());
        ?>
        <div class="product_combo col-sm-12 mb-3">
			<div class="combo_boxes">
				<div class="product_title_code">
<!-- 					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2> -->
					<div class="product-code">
						<?php
                            $custom_taxonomy_terms = wp_get_post_terms( get_the_ID(), 'code' );
                            if ( !empty( $custom_taxonomy_terms ) && !is_wp_error( $custom_taxonomy_terms ) ) {
                                foreach ( $custom_taxonomy_terms as $term ) {
                                    echo '<div class="custom-taxonomy-code">' . $term->name . '</div>';
                                }
                            }
                        ?>
					</div>
					<div class="combo_metas">					
					
						<div class="product-language">
							<div class="subtitles">Language :&nbsp;</div>
							<?php
								$lang = get_field('languages_name', get_the_ID());
							?>
							<div class="custom-taxonomy-lang">
							<?php
								if (is_array($lang)) {
									foreach ($lang as $language) {
										echo esc_html($language);
									}
								} else {
									echo 'No languages found.';
								}
							?>
							</div>
						</div>
						
						<div class="product-language">
							<div class="subtitles">Semester :&nbsp;</div>
							<?php
								$custom_taxonomy_terms = wp_get_post_terms( get_the_ID(), 'product_semester' );
								if ( !empty( $custom_taxonomy_terms ) && !is_wp_error( $custom_taxonomy_terms ) ) {
									$previous_term_number = null;
									foreach ( $custom_taxonomy_terms as $term ) {
										echo '<div class="custom-taxonomy-codes">';
										// Check if the term is numeric
										if (is_numeric($term->name)) {
											$current_term_number = (int) $term->name;

											// If the previous term was also numeric and the difference is 1,
											// or if this is the first term, don't add a comma
											if ($previous_term_number !== null && ($current_term_number - $previous_term_number === 1)) {
												//echo ', ';
											}

											// Set the current term as the previous for the next iteration
											$previous_term_number = $current_term_number;
										}
										if ($term->name == '1') {
											echo '1st';
										} elseif ($term->name == '2') {
											echo '2nd';
										} elseif ($term->name == '3') {
											echo '3rd';
										} elseif ($term->name == '4') {
											echo '4th';
										} elseif ($term->name == '5') {
											echo '5th';
										} elseif ($term->name == '6') {
											echo '6th';
										} elseif ($term->name == '7') {
											echo '7th';
										} elseif ($term->name == '8') {
											echo '8th';
										} else {
											echo $term->name;
										}
										echo '</div>';
									}
								}
							?>
						</div>
						
						<div class="product-language">
							<div class="subtitles">Year :&nbsp;</div>
							<?php
								$custom_taxonomy_terms = wp_get_post_terms( get_the_ID(), 'product_year' );
								if ( !empty( $custom_taxonomy_terms ) && !is_wp_error( $custom_taxonomy_terms ) ) {
									foreach ( $custom_taxonomy_terms as $term ) {
										echo '<div class="custom-taxonomy-codes">';
										if ($term->name == '1') {
											echo '1st';
										} elseif ($term->name == '2') {
											echo '2nd';
										} elseif ($term->name == '3') {
											echo '3rd';
										} elseif ($term->name == '4') {
											echo '4th';
										} elseif ($term->name == '5') {
											echo '5th';
										} elseif ($term->name == '6') {
											echo '6th';
										} elseif ($term->name == '7') {
											echo '7th';
										} elseif ($term->name == '8') {
											echo '8th';
										} else {
											echo $term->name;
										}
										echo '</div>';
									}
								}
							?>
						</div>
						
					</div>
				</div>      	
            	<div class="comboprice">
					<span class="comprice">
						<?php 
							$regular_price = get_post_meta(get_the_ID(), '_regular_price', true);
							//$sale_price = get_post_meta(get_the_ID(), '_sale_price', true);
							$sale_price = get_post_meta(get_the_ID(), '_price', true);
		
							
							// Convert the string to a float
							$regular_price = floatval($regular_price);
							$sale_price = floatval($sale_price);

							// Round the float to the nearest whole number										
							$regular_price = round($regular_price);
							$sale_price = round($sale_price);

							if ($sale_price) {
								// If the product is on sale, display regular and sale prices with strike-through
								echo '<div class="sale-price">' . wc_price($sale_price) . '</div>';
								echo '<div class="regular-price"><del>' . wc_price($regular_price) . '</del></div>';
								
								// Calculate the amount saved
								$amount_saved = $regular_price - $sale_price;
								$amount_saved = floatval($amount_saved);
								$amount_saved = round($amount_saved);
								echo '<div class="amount-saved">' . sprintf(__('Save %s', 'woocommerce'), wc_price($amount_saved)) . '</div>';
								
							} else {
								// If there is no sale, display only the regular price
								echo wc_price($regular_price);
							} ?>
					</span>
				</div>
				<div class="combo_cart_btn">
					<?php
						if ($product->is_purchasable()) {
							// Add to cart button
							echo apply_filters(
								'woocommerce_loop_add_to_cart_link',
								sprintf(
									'<a href="%s" data-product_id="%s" data-product_sku="%s" class="button %s add-to-cart-ajax">%s</a>',
									esc_url(add_query_arg( 'add-to-cart', $coproduct->get_id(), wc_get_cart_url() )),
									esc_attr($product->get_id()),
									esc_attr($product->get_sku()),
									'add_to_cart_button',
									esc_html('Add This Combo')
								),
								$product
							);
						}
					?>
					<a href="<?php the_permalink(); ?>" class="btn-green">View Details</a>
				</div>
            
				
        </div>
			</div>
        <?php
    }?>
<div class="col-sm-12 mb-3 text-center"> <a href="/combo-product/?code=<?php echo $code_name; ?>" class="view-combo">View More Combos</a> </div>
<?php
	
	echo '</div>';
    // Restore original post data
    wp_reset_postdata();
}
}
?>


<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Filter tabs and allow third parties to add their own.
 *
 * Each tab is an array containing title, callback and priority.
 *
 * @see woocommerce_default_product_tabs()
 */
$product_tabs = apply_filters( 'woocommerce_product_tabs', array() );

if ( ! empty( $product_tabs ) ) : ?>

	<div class="woocommerce-tabs wc-tabs-wrapper">
		<ul class="tabs wc-tabs" role="tablist">
			<?php foreach ( $product_tabs as $key => $product_tab ) : ?>
				<li class="<?php echo esc_attr( $key ); ?>_tab" id="tab-title-<?php echo esc_attr( $key ); ?>" role="tab" aria-controls="tab-<?php echo esc_attr( $key ); ?>">
					<a href="#tab-<?php echo esc_attr( $key ); ?>">
						<?php 
						    if(isset($product_tab['title'])) {
						        echo wp_kses_post( apply_filters( 'woocommerce_product_' . $key . '_tab_title', $product_tab['title'], $key ) ); 
						    }
					    ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php foreach ( $product_tabs as $key => $product_tab ) : ?>
			<div class="woocommerce-Tabs-panel woocommerce-Tabs-panel--<?php echo esc_attr( $key ); ?> panel entry-content wc-tab" id="tab-<?php echo esc_attr( $key ); ?>" role="tabpanel" aria-labelledby="tab-title-<?php echo esc_attr( $key ); ?>">
				<?php
				if ( isset( $product_tab['callback'] ) ) {
					call_user_func( $product_tab['callback'], $key, $product_tab );
				}
				?>
			</div>
		<?php endforeach; ?>

		<?php do_action( 'woocommerce_product_after_tabs' ); ?>
	</div>

<?php endif; 
?>
