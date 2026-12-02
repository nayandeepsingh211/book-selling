<?php
/*
* Template Name: Combo Subjects
*/

get_header();

$slug = $_GET['url'];
$cname = $_GET['degree'];

if( ! $slug ) {
    header("Location: " . site_url() . "/404/");
    exit;
}

?>

<div id="primary" class="content-area">
    <main id="main" class="site-main" role="main">
        <div class="et_pb_section et_pb_with_background et_section_regular " style="background-color: #ffedee !important;padding:60px 0;">
			<div class="container">
				<div class="row subject-row title-row">		
					<div class="col-sm-8">
						<header class="entry-header">
							<h3 class="entry-title" style="margin-bottom:15px;"><b>IGNOU <?=$cname;?> Combos</b></h3>
						</header>
					</div>
					<div class="col-sm-4">
						<div class="searchicon"><input type="text" name="programsearch" class="sarchbox" placeholder="Search by subject"></div>
					</div>
				</div>
			</div>
			
            <div class="et_pb_row m-auto col_6">
                
				<div class="et_pb_code_inner">				
			<?php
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
        array(
            'taxonomy' => 'product_cat',
            'field'    => 'slug',
            'terms'    => $slug, // Subcategory slug
        ),
    ),
    'orderby' => 'name',
    'order' => 'asc',
);

$query = new WP_Query( $args );

$subjects = array();

if ( $query->have_posts() ) {
    while ( $query->have_posts() ) {
        $query->the_post();
        $post_subjects = wp_get_post_terms( get_the_ID(), 'subject' );
        foreach ( $post_subjects as $post_subject ) {
            $subject_name = $post_subject->name;
            $subject_slug = get_the_permalink();
            // Check if subject name already exists
            if ( !isset( $subjects[ $subject_name ] ) ) {
                // Add subject to array if it doesn't exist
                $subjects[ $subject_name ] = array(
                    'name' => $subject_name,
                    'slug' => $subject_slug,
                );
            }
        }
    }
}

// Output the subject names and slugs
foreach ( $subjects as $subject ) {
    //echo '<div class="single_cat"><form class="degreeform" method="post" action="' . $subject['slug'] . '"><a href="' . $subject['slug'] . '"><div class="cattitle"><span>' . $subject['name'] . '</span></div><span class="et-pb-icon">5</span></a><input type="submit" name="submit" value="submit"></form></div>';
    echo '<div class="single_cat"><div class="degreeform"><a href="'.site_url().'/combo-product/?degree='.$cname.'&url='.$slug.'&subject=' . $subject['name'] . '"><div class="cattitle"><span>' . $subject['name'] . '</span></div><span class="et-pb-icon">5</span></a></div></div>';
}

// Restore original post data
wp_reset_postdata();

?>
 
					
				</div>
      		</div>
        </div>
    </main><!-- #main -->
</div><!-- #primary -->
<?php
get_footer();
?>
