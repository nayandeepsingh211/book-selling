<?php
/*
* Template Name: Search Page
* Template Post Type: search_page
*/

get_header();
?>


<div id="primary" class="content-area">
    <main id="main" class="site-main" role="main">
        <div class="et_pb_section et_pb_with_background et_section_regular ">
			
            <div class="et_pb_row et_pb_row_6 et_pb_row_3-4_1-4 m-auto">
                 <header class="entry-header">
                 <?php the_title( '<h1 class="entry-title">IGNOU ', ' Question Papers</h1>' ); ?> 
            </header><!-- .entry-header -->
                
                <?php
                /****** product showing start here ******/
                
           $args = array(
    'post_type' => 'product',
    'posts_per_page' => -1, // To get all products
    'tax_query' => array(
        array(
            'taxonomy' => $qp_code->taxonomy, // Change 'product_cat' to your desired taxonomy
            'field'    => 'id', // You can use 'id', 'slug', or 'name'
            'terms'    =>  $qp_code->term_id, // Your desired taxonomy term
        ),
    ),
);

$query = new WP_Query( $args );
?>


<div id="code-questionproducts">
<ul class="products columns-4">
<?php
    // Check if there are posts
    if ( $query->have_posts() ) {
        $titles = array();
        while ( $query->have_posts() ) {
            $query->the_post();
            
            wc_get_template_part( 'content', 'product' );
            
            
            $titles[] = get_the_title();
            
        }
    } else {
        echo 'No Books found';
    }

    /******** Product showing end here *********/
    ?>
  </ul>  
  </div>
  
  </div>
  </div>
  </main>
  </div>

<?php

get_footer();

?>