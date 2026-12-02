<?php
/**
 * Template Name: Subject
 */
get_header();
$cat = $_GET['cat'];
$subcat = $_GET['degree'];

// Retrieve the terms based on the slugs
$category_term = get_term_by('slug', $cat, 'product_cat');
$subcategory_term = get_term_by('slug', $subcat, 'product_cat');

if( ! $cat ) {
    header("Location: " . site_url() . "/404/");
    exit;
}


$args = array(
    'post_type' => 'product',
	'posts_per_page' => -1,
    'tax_query' => array(
        'relation' => 'AND',
        array(
            'taxonomy' => 'product_cat',
            'field'    => 'slug',
            'terms'    => $cat, // Category slug
        ),
        array(
            'taxonomy' => 'product_cat',
            'field'    => 'slug',
            'terms'    => $subcat, // Subcategory slug
        ),
    ),
    'orderby' => 'name',
    'order' => 'asc',
);
?>

<div id="primary" class="content-area subject-template">
    <main id="main" class="site-main" role="main">
        <div class="et_pb_section et_pb_with_background et_section_regular" style="background-color: #ffedee !important;padding:60px 0;">
			<?php
				$query = new WP_Query( $args );
				$subjects = array();
				if ( $query->have_posts() ) {
							while ( $query->have_posts() ) {
								$query->the_post();
								
								$subjects = get_the_terms(get_the_ID(), 'subject');
								$codes = get_the_terms(get_the_ID(), 'code');
								// If subjects exist, add them to the array of all subjects along with code prefixes
								if (!empty($subjects)) {
									foreach ($subjects as $subject) {
										// Extract unique code prefixes for this subject
										$code_prefixes = array();
										if (!empty($codes)) {
											foreach ($codes as $code) {
												$code_parts = explode('-', $code->name);
												$code_prefixes[] = $code_parts[0];
											}
										}
										// Remove duplicates from code prefixes
										$code_prefixes = array_unique($code_prefixes);
										// Sort code prefixes alphabetically
										sort($code_prefixes);

										// Add subject along with code prefixes to the array of all subjects
										if (!isset($all_subjects[$subject->term_id])) {
											$all_subjects[$subject->term_id] = array(
												'subject' => $subject->name,
												'sslug' => $subject->slug,
												'code_prefixes' => $code_prefixes,
											);
										} else {
											$all_subjects[$subject->term_id]['code_prefixes'] = array_merge($all_subjects[$subject->term_id]['code_prefixes'], $code_prefixes);
										}
									}
								}
							}
							// Reset post data
							wp_reset_postdata();

							// Sort subjects alphabetically by name
							usort($all_subjects, function($a, $b) {
								return strcmp($a['subject'], $b['subject']);
							});
							}
						
			?>
			<div class="container">
				
			
			<div class="row subject-row title-row">
				<div class="col-sm-8">
					<div class="et_pb_module et_pb_text et_pb_text_0  et_pb_text_align_left et_pb_bg_layout_light">
						<div class="et_pb_text_inner">
							<h3><b><?php if ($category_term && $subcategory_term) {
                                        echo esc_html($subcategory_term->name) . ' - ' . esc_html($category_term->name);
                                    } ?></b></h3>
							<h4><span>Please select your course and find the right book for you.</span></h4>
						</div>
					</div>
				</div>
				<div class="col-sm-4">
					<div class="et_pb_module et_pb_code et_pb_code_0">
						<div class="et_pb_code_inner">
							<div class="searchicon"><input type="text" name="programsearchs" class="sarchbox" placeholder="Search by subject"></div>
						</div>
					</div>
				</div>
			</div>
			<div class="row filter_course_2">
				<div class="col-lg-12">
					<div class="et_pb_module et_pb_code et_pb_code_1 col_6">
						<div class="et_pb_code_inner">
							<?php 
							if (!empty($all_subjects)) {
								foreach ($all_subjects as $subject_data) {
									// Remove duplicate code prefixes
									$code_prefixes = array_unique($subject_data['code_prefixes']);
									// Sort code prefixes alphabetically
									sort($code_prefixes);
							?>
							
							<div class="single_cat">
								<div class="degreeform">
									<a href="<?=site_url();?>/product-category/<?=$cat;?>/<?=$subcat;?>/?subject=<?=$subject_data['sslug'];?>">
										<div class="cattitle">
											<span><?=$subject_data['subject'];?></span>
											<?php
												if (!empty($code_prefixes)) {
													echo '<small>' . implode(', ', $code_prefixes) . '</small>';
												}
											?>
											
										</div>
										<span class="et-pb-icon">5</span>
									</a>
								</div>
							</div>
							
							<?php }}?>


						</div>
					</div>
				</div>
			</div>
			</div>
			
</div>
    </main><!-- #main -->
</div>



<!-- #primary -->

<?php get_footer(); ?>
<script>
jQuery(document).ready(function($) {	
$('.assignments').change(function(){
	var selectedCount = $(this).val() ? $(this).val().length : 0;
	var selectedValues = $(this).val();
	var selectedValue = selectedValues.join(', ');
	//alert(selectedValue);
	if(selectedCount>0) {
		$('.table_filter').show('slow');   
	}else {
		$('.table_filter').hide('slow');  
	}
    $('.totalassign').text(selectedCount);
	//$('.totalcode').text(selectedValue);
		$.ajax({
			url: '<?php echo get_stylesheet_directory_uri();?>/get_product_links.php',
			type: 'POST',
			dataType: 'json',
			data: {selectedValues: selectedValues},
			success: function(response) {
				var totalLinks = response.length;
				$('.totalcode').empty();
				$.each(response, function(index, product) {
					var permalink = product.permalink;
					var name = product.taxonomy[0].name;
					$('.totalcode').append('<a href="' + permalink + '">' + name + '</a>');
					if (index < totalLinks - 1) {
						$('.totalcode').append(' + ');
					}
        		});
			},
			error: function(xhr, status, error) {
				console.error('error');
			}
		});
		
});
$('#product_language').change(function(){
    var selectedOption = $(this).find('option:selected');
    var dataSlug = selectedOption.data('slug');
    $('.totallang').text(dataSlug);
});
$('#assignment_session').change(function(){
    var selectedOption = $(this).find('option:selected');
    var dataSlug = selectedOption.data('slug');
    $('.totalyear').text(dataSlug);
});
$('#custom_prices, .assignments').change(function(){
	var selectedCounts = $('#custom_prices').val();
	var atotal = $('.totalassign').text();
	if(selectedCounts=='1') {
		$('.deliverytype').text('Soft Copy');  
		var price = 100;
	}
	else if(selectedCounts=='2') {
		$('.deliverytype').text('Hard Copy');  
		var price = 450;
	}
	else {
		$('.deliverytype').text('');  
		var price = 0;
	}
	
    $('.aprice').text(atotal * price);
});
$('body').addClass('woocommerce');
$('.assignments, .assignment_session, .product_language, .custom_prices').change(function(){
	var code = $('.assignments').val();
    var sess = $('.assignment_session').val();
    var lang = $('.product_language').val();
	var price = $('.custom_prices option:selected').val();
    $.ajax({
		url: custom_ajax.ajaxurl,
		type: 'POST',
		dataType: 'html',
		data: {
			action: 'get_assignment_vid', code: code, sess: sess, lang: lang, price: price
		},
		success: function(response) {
			$('.responsedata').html(response);
		},
		error: function(xhr, status, error) {
			console.error(error);
		}
	});
});
});
</script>

