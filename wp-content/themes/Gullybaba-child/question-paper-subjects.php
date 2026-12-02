<?php
/*
* Template Name: Question Paper Subjects
*/

get_header();
$url_param = get_query_var('url');
$current_url = "https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
$path = parse_url($current_url, PHP_URL_PATH);
$path_segments = explode('/', trim($path, '/'));
if (count($path_segments) >= 2) {
	$slugs = $path_segments[count($path_segments) - 1];
}

if( ! $slugs ) {
    header("Location: " . site_url() . "/404/");
    exit;
}

$args = array(
    'post_type' => 'question_paper',
    'posts_per_page' => -1, // Get all posts
    'tax_query' => array(
        array(
            'taxonomy' => 'programme',
            'field' => 'slug',
            'operator' => 'EXISTS', // Ensures that only terms with posts are returned
        ),
    ),
    'fields' => 'ids', // Fetch only post IDs to optimize query performance
);
$query = new WP_Query($args);
$subjects = array();
if ($query->have_posts()) {
    foreach ($query->posts as $post_id) {
        $terms = wp_get_post_terms($post_id, 'programme', array('fields' => 'id=>slug'));

        foreach ($terms as $term_id => $slug) {
            $term = get_term_by('id', $term_id, 'programme');
            if ($term) {
                $subjects[$term->name] = $slug;
            }
        }
    }
}
foreach ($subjects as $name => $slug) {
	if($slug==$slugs) {
		$cname = $name;
	}
}
?>

<div id="primary" class="content-area">
    <main id="main" class="site-main" role="main">
        <div class="et_pb_section et_pb_with_background et_section_regular " style="background-color: #ffedee !important;padding:60px 0;">
			<div class="container">
				<div class="row subject-row title-row">
				<div class="col-sm-8">
							<h3 class="entry-title" style="margin-bottom:15px;"><b>IGNOU <?=$cname;?> Question Papers</b></h3>
				</div>
				<div class="col-sm-4">
						<div class="searchicon"><input type="text" name="programsearch" class="sarchbox" placeholder="Search by course name"></div>
				</div>
				</div>
			</div>
			
            <div class="et_pb_row m-auto col_6">
                
			<div class="et_pb_code_inner">				
			<?php
			$args = array(
				'post_type' => 'question_paper',
				'posts_per_page' => -1,
				'tax_query' => array(
					array(
						'taxonomy' => 'programme',
						'field'    => 'slug',
						'terms'    => $slugs,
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
						$subjects[] = array(
							'name' => $post_subject->name,
							'slug' => $post_subject->slug, // Get the slug here
						);
					}
				}
				$subjects = array_unique( $subjects, SORT_REGULAR ); // Remove duplicates while preserving keys
			}

			// Output the subject names and slugs
			foreach ( $subjects as $subject ) {
				echo '<div class="single_cat"><div class="degreeform"><a href="' . site_url() . '/question-paper-codes/' . $slugs . '/' . $subject['slug'] . '"><div class="cattitle"><span>' . $subject['name'] . '</span><small></small></div><span class="et-pb-icon">5</span></a></div></div>';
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
<script>
$(".sarchbox").on("keyup", function() {
	var value = $(this).val().toLowerCase();
	$(".col_6 .single_cat").filter(function() {
	  $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
	});
});
</script>