<?php
/*
* Template Name: Combo Product Thumbnail
*/

get_header();

// $slug = $_GET['url'];
// $cname = $_GET['degree'];
// $pname = $_GET['subject'];
// $pnames = $_GET['subject'];
// $pslug = $_GET['pslug'];
// $ccode = $_GET['code'];

$slug = isset($_GET['url']) ? $_GET['url'] : '';
$cname = isset($_GET['degree']) ? $_GET['degree'] : '';
$pname = isset($_GET['subject']) ? $_GET['subject'] : '';
$pname = strtolower(str_replace(' ', '-', $pname));
$pnames = isset($_GET['subject']) ? $_GET['subject'] : '';
$pslug = isset($_GET['pslug']) ? $_GET['pslug'] : '';
$ccode = isset($_GET['code']) ? $_GET['code'] : '';

?>

<div id="primary" class="content-area">
    <main id="main" class="site-main" role="main">
        <div class="et_pb_section et_pb_with_background et_section_regular " style="background-color: #ffedee !important;">
			<div class="container">
				<div class="row subject-row title-row">		
					<div class="col-sm-8">
						<header class="entry-header">
							<h3 class="entry-title" style="margin-bottom:15px;"><b>IGNOU <?=$cname;?> <?=$pnames;?> Combos</b></h3>
						</header>
					</div>
					<div class="col-sm-4">
						<div class="searchicon"><input type="text" name="programsearch" class="sarchbox" placeholder="Search by code"></div>
					</div>
				</div>
			</div>
			<div class="container">
				
			
            <div class="row combo_lists">
                
<?php
				
//$paged = ( get_query_var( 'paged' ) ) ? get_query_var( 'paged' ) : 1;
$args = array(
    'post_type' => 'product',
	'posts_per_page' => -1,
    'tax_query' => array(
        'relation' => 'AND',
        array(
            'taxonomy' => 'product_cat',
            'field'    => 'slug',
            'terms'    => 'ignou-combos', // Category slug
        ),
    ),
    'orderby' => 'title',
    'order' => 'asc',
);

if (!empty($slug)) {
    $args['tax_query'][] = array(
            'taxonomy' => 'product_cat',
            'field'    => 'slug',
            'terms'    => $slug, // Subcategory slug
        );
}
				
if (!empty($pname)) {
    $args['tax_query'][] = array(
        'taxonomy' => 'subject',
        'field'    => 'slug',
        'terms'    => $pname, // Subject slug
    );
}

if (!empty($ccode)) {
    $args['tax_query'][] = array(
        'taxonomy' => 'code',
        'field'    => 'slug',
        'terms'    => $ccode,
    );
}
// Query products
$products_query = new WP_Query( $args );

// Check if there are any products found
if ( $products_query->have_posts() ) {
    // Start the loop
    while ( $products_query->have_posts() ) {
        $products_query->the_post();
		$thumbnail_id = get_post_thumbnail_id(get_the_ID());
        $fimg = wp_get_attachment_image_url($thumbnail_id, 'full');
		if($fimg=='') {
			$fimg = site_url().'/wp-content/uploads/2024/10/dummy-combo.webp';
		}
        ?>
        <div class="product_combo col-sm-12 mb-3">
			<div class="combo_boxes">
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
							global $post;
							$product = wc_get_product( get_the_ID() );		
		
							if ( $product ) {
    							$regular_price = $product->get_regular_price();
    							$sale_price = $product->get_sale_price();
		
							//$regular_price = get_post_meta(get_the_ID(), '_regular_price', true);
							//$sale_price = get_post_meta(get_the_ID(), '_sale_price', true);
							}
							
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
                                
                                $sale_price = $sale_price - $total_sale_price;
                                $regular_price = $regular_price - $total_regular_price;
							
							// Convert the string to a float
// 							$regular_price = floatval($regular_price);
// 							$sale_price = floatval($sale_price);

							// Round the float to the nearest whole number										
// 							$regular_price = $regular_price;
// 							$sale_price = $sale_price;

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
							'<a href="%s" data-product_id="%s" data-product_sku="%s" class="button %s add-to-cart-ajax">%s</a>',
							esc_url( $product->add_to_cart_url() ),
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
        <?php
    }
	
	
	
    // Restore original post data
    wp_reset_postdata();
} else {
    // No products found
    echo 'No products found.';
}				
?>

		</div>
				
				<?php
					// Pagination
// 					echo '<div class="pagination">';
// 					echo paginate_links( array(
// 						'total' => $products_query->max_num_pages,
// 						'current' => max( 1, get_query_var( 'paged' ) ),
// 					) );
// 					echo '</div>';
				?>
				
				
      		</div>
        </div>
    </main><!-- #main -->
</div><!-- #primary -->
<?php
get_footer();
?>
<script>

jQuery(function($) {
	$(".sarchbox").on("keyup", function() {
	var value = $(this).val().toLowerCase();
	$(".combo_lists .product_combo").filter(function() {
	  $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
	});
});
    // Handle click event of add to cart button
    $('body').on('click', '.add-to-cart-ajax', function(e) {
        e.preventDefault();

        var $button = $(this);
        var data = {
            action: 'custom_add_to_cart',
            product_id: $button.attr('data-product_id'),
            quantity: $button.attr('data-quantity') || 1
        };

        // AJAX request
        $.post(wc_add_to_cart_params.ajax_url, data, function(response) {
            if (response.success) {
                // Update cart
                $(document.body).trigger('added_to_cart', [response.fragments, response.cart_hash, $button]);
				jQuery(document.body).trigger('wc_fragment_refresh');
            }
        });
    });
});
	
</script>