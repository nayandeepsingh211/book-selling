<?php
/*
* Template Name: Question Paper Codes
*/

get_header();

// $slug = $_POST['catslug'];
// $cname = $_POST['catname'];
// $pname = $_POST['pname'];
// $pslug = $_POST['pslug'];
// 
// 
$current_url = "https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
$path = parse_url($current_url, PHP_URL_PATH);
$path_segments = explode('/', trim($path, '/'));
if (count($path_segments) >= 2) {
	$slugs = $path_segments[count($path_segments) - 2];
	$slugss = $path_segments[count($path_segments) - 1];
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
		$pname = $name;
	}
}
$args = array(
    'post_type' => 'question_paper',
    'posts_per_page' => -1, // Get all posts
    'tax_query' => array(
        array(
            'taxonomy' => 'subject',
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
        $terms = wp_get_post_terms($post_id, 'subject', array('fields' => 'id=>slug'));

        foreach ($terms as $term_id => $slug) {
            $term = get_term_by('id', $term_id, 'subject');
            if ($term) {
                $subjects[$term->name] = $slug;
            }
        }
    }
}
foreach ($subjects as $name => $slug) {
	if($slug==$slugss) {
		$cname = $name;
	}
}
?>

<div id="primary" class="content-area">
    <main id="main" class="site-main" role="main">
        <div class="et_pb_section et_pb_with_background et_section_regular " style="background-color: #ffedee !important;padding:60px 0;">
			<div class="container">
				<div class="row">		
					<div class="col-sm-7">
						<header class="entry-header">
							<h3 class="entry-title" style="margin-bottom:15px;"><b>IGNOU <?=$pname;?> <?=$cname;?> Question Papers</b></h3>
						</header>
					</div>
					<div class="col-sm-5">
						<div class="searchicon"><input type="text" name="programsearch" class="sarchbox" placeholder="Search by course code"></div>
					</div>
				</div>
			</div>
			
            <div class="et_pb_row m-auto col_6">
                
				<div class="et_pb_code_inner">				

					<?php
					// First, query the posts
						$args = array(
						'post_type' => 'question_paper',
						'posts_per_page' => -1,	
						'tax_query' => array(
							'relation' => 'AND',
							array(
								'taxonomy' => 'programme',
								'field'    => 'slug',
								'terms'    => $slugs,
							),
							array(
								'taxonomy' => 'subject',
								'field'    => 'slug',
								'terms'    => $slugss,
							),
						),
						'orderby' => 'name',
    					'order' => 'ASC',
					);

					$query = new WP_Query( $args );

					// Check if there are any posts found
					if ( $query->have_posts() ) {
						while ( $query->have_posts() ) {
							$query->the_post();
							$taxonomy_terms = get_the_terms( get_the_ID(), 'code' );
							if ( !empty( $taxonomy_terms ) ) {
								foreach ( $taxonomy_terms as $term ) {
									$taxonomy_slug = $term->slug;
									$taxonomy_name = $term->name;
								echo '<div class="single_cat"><div class="degreeform"><a href="' . site_url() . '/ignou-question-papers/'.$taxonomy_slug.'"><div class="cattitle"><span>' . $taxonomy_name . '</span><small>'.get_the_title().'</small></div><span class="et-pb-icon">5</span></a></div></div>';
								}
							} 
							else {
								echo '<div class="no_found">
										<h3>No Data found, but don\'t worry we are here to help you.</h3>
										<div class="contact_nofound">
											<a href="https://api.whatsapp.com/send?phone=919350849407&text=Hi, I need some help from Gullybaba." class="whatsapp" target="_blank"><span class="et-pb-icon"></span> 9350 849 407</a>
											<a href="tel:9350849407" class="call"><span class="et-pb-icon"></span> 9350 849 407</a>
										</div>
										</div>';
							}
						}
							
					} else {
						echo '<div class="no_found">
									<h3>No question papers found, but don\'t worry we are here to help you.</h3>
									<div class="contact_nofound">
										<a href="https://api.whatsapp.com/send?phone=919350849407&text=Hi, I need some help from Gullybaba." class="whatsapp" target="_blank"><span class="et-pb-icon"></span> 9350 849 407</a>
										<a href="tel:9350849407" class="call"><span class="et-pb-icon"></span> 9350 849 407</a>
									</div>
									</div>';
					}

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