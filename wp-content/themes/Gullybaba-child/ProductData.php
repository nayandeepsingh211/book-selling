<?php
define('WP_USE_THEMES', false);
require_once('../../../wp-load.php');
global $product;
global $wpdb;
$term=$_GET["term"];

$args = array(
    'post_type'      => 'product', // Ensure that we're querying products
    'posts_per_page' => -1, // -1 will display all matching products
    'tax_query'      => array(
        'relation' => 'OR', // Use OR relation for taxonomies
        array(
            'taxonomy' => 'product_cat', // Your taxonomy name
            'field'    => 'name', // Search by term name
            'terms'    => $search_query,
            'operator' => 'LIKE' // Use LIKE operator for partial matches
        )
    ),
);

$products_query = new WP_Query($args);

if ($products_query->have_posts()) :
    while ($products_query->have_posts()) : $products_query->the_post();
	$product_categories = get_the_terms(get_the_ID(), 'product_cat');
        $category_names = array();
        if ($product_categories) {
            foreach ($product_categories as $category) {
                $category_names[] = $category->name;
            }
        }
        ?>
        <div class="product">
            <h2><?php the_title(); ?> - <?php echo implode(', ', $category_names);?></h2>
            <div class="product-price">
                <?php echo wc_price(get_post_meta(get_the_ID(), '_price', true)); ?>
            </div>
        </div>
        <?php
    endwhile;
    wp_reset_postdata();
else :
    echo 'No products found';
endif;

?>