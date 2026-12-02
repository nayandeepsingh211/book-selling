<?php
/**
 * Template Name: HandWritten Soft & Hard Copy
 */
get_header();
$degree = $_POST['degree'];
$category_slug = 'ignou-solved-assignments';
$subcategory_slug = 'ignou-ba-assignments';
?>

<div id="primary" class="content-area">
    <main id="main" class="site-main" role="main">
        <div class="et_pb_section et_pb_section_5 et_pb_with_background et_section_regular" style="padding-bottom:60px;background:#ffedee!important;">
			<div class="container">				
			
			<?php
				$args = array(
    'post_type' => 'product',
    'posts_per_page' => -1,
    'tax_query' => array(
        'relation' => 'AND',
        array(
            'taxonomy' => 'product_cat',
            'field'    => 'slug',
            'terms'    => $category_slug,
        ),
        array(
            'taxonomy' => 'product_cat',
            'field'    => 'slug',
            'terms'    => $subcategory_slug,
        ),
    ),
);

$query = new WP_Query( $args );

// Check if there are any products
if ( $query->have_posts() ) {
    echo '<table width="100%" class="custom_table">';
    echo '<thead><tr><th align="center">S. No.</th><th>Code</th><th>Subject</th><th align="center">Select</th></tr></thead><tbody>';
    $i=1;
    while ( $query->have_posts() ) {
        $query->the_post();
        // Display product name
        $terms = get_the_terms( get_the_ID(), 'code' );
        $subjects = get_the_terms( get_the_ID(), 'subject' );
        if ( $terms && ! is_wp_error( $terms ) && $subjects && ! is_wp_error( $subjects ) ) {
            foreach ( $terms as $term ) {
                foreach ( $subjects as $subject ) {
                    echo '<tr>';
						echo '<td data-th="S. No." align="center">' . $i . '</td>';
                        echo '<td data-th="Code">' . $term->name . '</td>';
                        echo '<td data-th="Subject">' . $subject->name . '</td>';
                        echo '<td data-th="Select" align="center"><input type="checkbox" name="code[]" value="' . $term->name . '"></td>';
                    echo '</tr>';
                }
            }
        }
	$i++;
    }
    echo '</tbody><tfoot><tr><th>Code</th><th>Subject</th><th>Select</th></tr></tfoot></table>';
    // Restore original post data
    wp_reset_postdata();
} else {
    // If no products found
    echo 'No products found.';
}

			?>
           </div>
        </div>
    </main><!-- #main -->
</div><!-- #primary -->

<?php get_footer(); ?>
