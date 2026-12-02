<?php
/**
 * Related Products
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/single-product/related.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see         https://woocommerce.com/document/template-structure/
 * @package     WooCommerce\Templates
 * @version     9.6.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $product;

if ( ! $product ) {
    return;
}

// Get the current URL
$current_url = "https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

// Parse the URL to get its path
$path = parse_url($current_url, PHP_URL_PATH);

// Split the path into segments
$path_segments = explode('/', trim($path, '/'));

// Assuming the last segment is the product name and the second last is the subcategory
if (count($path_segments) >= 3) {
    $category = $path_segments[count($path_segments) - 3];
    $subcategory = $path_segments[count($path_segments) - 2];
}

$terms = get_the_terms($product->get_id(), 'product_cat');
if ( ! $terms || is_wp_error($terms) ) {
    return;
}

$category_ids = array();
$subcategory_ids = array();

foreach ($terms as $term) {
	
    if ($term->parent == 0) {
    $category_ids[] = $term->slug;
    } else {
     $subcategory_ids[] = $term->slug;
    }
}

$prid = $product->get_id();
$terms = wp_get_post_terms($prid, 'subject');
// echo '<pre>';
// print_r($terms);
$termname = '';
if (!is_wp_error($terms) && !empty($terms)) {
    foreach ($terms as $term) {
       $termname = $term->name;
    }
}

$args = array(
    'post_type'           => 'product',
    'posts_per_page'      => 4,
    'post__not_in'        => array($prid),
    'tax_query'           => array(
        'relation' => 'AND',
        array(
            'relation' => 'AND',
            array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => $category_ids,
            ),
            array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => $subcategory_ids,
            ),
        ),
        array(
            'taxonomy' => 'subject',
            'field'    => 'slug',
            'terms'    => $termname,
        ),
    ),
    'orderby'             => 'code', // Order by numeric value
    'order'               => 'ASC', // Or 'DESC' depending on your needs
);

$related_products = new WP_Query($args);

if (!$related_products->have_posts()) {
	//echo 'Second list started here';
    // Fallback query if no related products found
    $args = array(
        'post_type'           => 'product',
        'posts_per_page'      => 4,
        'post__not_in'        => array($prid),
        'tax_query'           => array(
            'relation' => 'OR',
            array(
                'relation' => 'AND',
                array(
                    'taxonomy' => 'product_cat',
                    'field'    => 'slug',
                    'terms'    => $category,
                ),
                array(
                    'taxonomy' => 'product_cat',
                    'field'    => 'slug',
                    'terms'    => $subcategory,
                ),
            ),
        ),
        'orderby'             => 'code', // Order by numeric value
        'order'               => 'ASC', // Or 'DESC' depending on your needs
    );

    $related_products = new WP_Query($args);
}

if ($related_products->have_posts()) : ?>

    <section class="related products">

        <h2><?php esc_html_e('Related products', 'woocommerce'); ?></h2>

        <?php woocommerce_product_loop_start(); ?>

            <?php while ($related_products->have_posts()) : $related_products->the_post(); ?>
			   <?php 
				$product_id = get_the_ID();
				$product = wc_get_product($product_id); 
			?>
			
				<?php if ( has_term( 'ignou-combos', 'product_cat', $related_products->get_id() ) ) { ?>
		<!-- Related for Combo start here-->
		
		<div class="combo_lists w-100 ">
		 <div class="product_combo col-sm-12 mb-3 p-0">
			<div class="combo_boxes">
				<?php
					$thumbnail_id = get_post_thumbnail_id(get_the_ID());
					$fimg = wp_get_attachment_image_url($thumbnail_id, 'full');
					if($fimg=='') {
						$fimg = site_url().'/wp-content/uploads/2024/10/dummy-combo.webp';
					}																				 
				?>
				<figure><img src="<?=$fimg;?>" alt="<?php the_title(); ?>" width="80"></figure>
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
							$sale_price = get_post_meta(get_the_ID(), '_price', true);
							//$sale_price = get_post_meta(get_the_ID(), '_sale_price', true);
							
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
						// Add to cart button
						echo apply_filters(
						'woocommerce_loop_add_to_cart_link',
						sprintf(
							'<a href="?add-to-cart='. $product_id .'" data-product_id="%s" data-product_sku="%s" class="button %s add-to-cart-ajax">%s</a>',
							
							esc_attr( $product->get_id() ),
							esc_attr( $product->get_sku() ),
							$product->is_purchasable() ? 'add_to_cart_button' : '',
							esc_html( $product->add_to_cart_text() )
						),
						$product
					);
					?>
					<a href="<?php the_permalink(); ?>" class="btn-green">View Details</a>
				</div>
            
				
        </div>
			</div>
		</div>
	<!-- Related for Combo end here-->
		
			<?php } else { ?>
		<?php 
			
			 if ( $product->is_type('simple') ) : 
		 $regular_price = $product->get_regular_price();
        $sale_price = $product->get_sale_price();
        $saving_amount = $regular_price - $sale_price;
        $saving_percentage = ($saving_amount / $regular_price) * 100;
			
		?>
			
				<li class="product-list-item codeis-begla-135 product type-product post-<?php echo $product_id; ?> status-publish instock has-post-thumbnail <?php echo ($product->is_on_sale()) ? 'sale' : ''; ?> taxable shipping-taxable purchasable product-type-simple">
            <a href="<?php the_permalink(); ?>" class="woocommerce-LoopProduct-link woocommerce-loop-product__link">
                <?php if ( $product->is_on_sale() ) : ?>
                    <span class="onsale">Sale!</span>
                <?php endif; ?>
                <span class="et_shop_image">
                    <?php echo get_the_post_thumbnail($product_id, 'woocommerce_thumbnail'); ?>
                    <span class="et_overlay"></span>
                </span>
                <div class="subcode">
					<?php
                            $custom_taxonomy_terms = wp_get_post_terms( get_the_ID(), 'code' );
                            if ( !empty( $custom_taxonomy_terms ) && !is_wp_error( $custom_taxonomy_terms ) ) {
                                foreach ( $custom_taxonomy_terms as $term ) {
                                    echo '<div class="custom-taxonomy-code">' . $term->name . '</div>';
                                }
                            }
                        ?>
				</div>
                <h2 class="woocommerce-loop-product__title"><?php the_title(); ?></h2>
            </a>
           
            <form class="cart" action="<?php echo esc_url($product->add_to_cart_url()); ?>" method="post" enctype="multipart/form-data">
                <div class="c_price equal-variant-price">
                <p class="price custom_by_fun">
                    <?php if ( $product->is_on_sale() ) : ?>
                        <del>
                            <span class="woocommerce-Price-amount amount">
                                <bdi><span class="woocommerce-Price-currencySymbol">₹</span><?php echo number_format($regular_price, 2); ?></bdi>
                            </span>
                        </del>
                        <span class="woocommerce-Price-amount amount">
                            <bdi><span class="woocommerce-Price-currencySymbol">₹</span><?php echo number_format($sale_price, 2); ?></bdi>
                        </span>
                    <?php else : ?>
                        <span class="woocommerce-Price-amount amount">
                            <bdi><span class="woocommerce-Price-currencySymbol">₹</span><?php echo number_format($regular_price, 2); ?></bdi>
                        </span>
                    <?php endif; ?>
                </p> 
                <?php if ( $product->is_on_sale() ) : ?>
                    <div class="woocommerce-price-savings">Save ₹<?php echo number_format($saving_amount, 2); ?> (<?php echo round($saving_percentage); ?>%)</div>
                <?php endif; ?>
            </div>
                <button type="submit" name="add-to-cart" value="<?php echo $product_id; ?>" class="single_add_to_cart_button button alt">Add to cart</button>
            </form>
        </li>
		    
             <?php else : ?>
		
             <?php wc_get_template_part('content', 'product'); ?>
		
             <?php endif; ?>
				<?php } ?>
            <?php endwhile; ?>

        <?php woocommerce_product_loop_end(); ?>

    </section>

<?php endif; ?>

<?php
// Restore original Post Data
wp_reset_postdata();
