<?php
/**
 * Template Name: Degrees
 */
get_header();
$url = (empty($_SERVER['HTTPS']) ? 'http' : 'https') . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
$path = parse_url($url, PHP_URL_PATH);
$category_slug = basename($path);
$catname = isset($_POST['catname']) ? $_POST['catname'] : '';
$catslug = isset($_POST['catslug']) ? $_POST['catslug'] : '';
?>

<div id="primary" class="content-area">
    <main id="main" class="site-main" role="main">
        <div class="et_pb_section et_pb_section_5 et_pb_with_background et_section_regular" style="padding-bottom:60px;">
			<?php
				// Get subcategory names from products where product_cat='ignou-help-books' and degree='bachelors-degree'
				function get_subcategory_names() {
					// Define the arguments for WP_Query
					$args = array(
						'post_type'      => 'product',
						'posts_per_page' => -1,
						'tax_query'      => array(
							'relation' => 'AND',
							array(
								'taxonomy' => 'product_cat',
								'field'    => 'slug',
								'terms'    => 'ignou-help-books',
							),
							array(
								'taxonomy' => 'degree',
								'field'    => 'slug',
								'terms'    => 'bachelors-degree',
							),
						),
					);

					// Create a new WP_Query
					$products_query = new WP_Query( $args );

					// Check if any products were found
					if ( $products_query->have_posts() ) {
						// Initialize an empty array to store subcategory names
						$subcategory_names = array();

						// Loop through the products
						while ( $products_query->have_posts() ) {
							$products_query->the_post();

							// Get the product's categories
							$product_categories = wp_get_post_terms( get_the_ID(), 'product_cat' );

							// Loop through the categories and extract subcategory names
							foreach ( $product_categories as $product_category ) {
								if ( $product_category->parent != 0 ) {
									// This is a subcategory
									$subcategory_names[] = $product_category->name;
								}
							}
						}

						// Reset post data
						wp_reset_postdata();

						// Remove duplicate values from the array
						$subcategory_names = array_unique( $subcategory_names );

						// Return the array of unique subcategory names
						return $subcategory_names;
					} else {
						// If no products found, return a message
						return 'No products found for the specified criteria.';
					}
				}

				// Usage example
				$subcategory_names = get_subcategory_names();

				// Output the results
				if ( is_array( $subcategory_names ) ) {
					foreach ( $subcategory_names as $subcategory_name ) {
						echo $subcategory_name . '<br>';
					}
				} else {
					echo $subcategory_names;
				}



			?>
        </div>
    </main><!-- #main -->
</div><!-- #primary -->

<?php get_footer(); ?>
