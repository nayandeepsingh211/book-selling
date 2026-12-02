<?php

if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
    $ip = $_SERVER['HTTP_CLIENT_IP'];
} elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
} else {
    $ip = $_SERVER['REMOTE_ADDR'];
}

/*
* Template Name: Customized Projects
*/
get_header();
echo '<style>@media(min-width:480px) {
	body .custom-dropdowns {
		width:470px !important
	}
}</style>';
if (isset($_POST['step_2'] )) {
    $degree = explode(";", $_POST['degree']);
    
    $get_price = $degree[1];
    
    $mrp = get_post_meta($post->ID, 'mrp', true);
    
    $get_discount = get_post_meta($post->ID, 'discount', true);
    
    if ($get_discount) {
        $discount = 100 - get_post_meta($post->ID, 'discount', true);
    } else {
        $discount = 100 - get_post_meta(222, 'discount_projects', true); // Get DIscount from the Master DB
    }
    
    $price = $mrp * $discount / 100;
        
    if ($_POST['payment_type'] == 'full') {
        $price = $get_price * .90; // Give 10% Discount
    } else {
        $price = $get_price * .50; // Full Price
    }
}

?>

<?php
    // if ($ip == '49.36.184.179') {
        ?>
        <div id="primary" class="content-area">
                <main id="main" class="site-main" role="main">
                    <div class="et_pb_section et_pb_with_background et_section_regular" style="background-color: #ffedee !important;">
                        <div class="container">
                            <div class="row">
                                <div class="col-sm-12">
                                    <div class="project_form">
                                        <h3><b>Select Your Project Details</b></h3>
                                        <p>Check availability of the project for your course by selecting the appropriate options.</p>
                                        <form method="post" class="row project_forms" autocomplete="off">
                                            
                                            <div class="form-group col-sm-12 col-md-12 col-lg-2">
                                                <select name="degree" id="degree" class="form-control degree_select custom_selects" required>
                                                    <option value="0" selected disabled>Select Degree or Code</option>
                                                    <?php
														if (isset($_GET['id'])) {
															$pid = $_GET['id'];
														}
														else {
															$pid = '';
														}
                                                        $args = array(
                                                            'post_type'      => 'product',
                                                            'posts_per_page' => -1,
                                                            'tax_query'      => array(
                                                                array(
                                                                    'taxonomy' => 'product_cat',
                                                                    'field'    => 'slug',
                                                                    'terms'    => 'ignou-customized-projects-prepared-for-you',
                                                                ),
                                                            ),
                                                        );
            
                                                        $products = new WP_Query($args);
            
                                                        if ($products->have_posts()) {
                                                            while ($products->have_posts()) {
                                                                $products->the_post();
                                                    ?>
                                                        <option value="<?= get_the_title(); ?>" data-id="<?= get_the_ID(); ?>"  <?php if($pid==get_the_ID()){echo 'selected';} ?>>
                                                            <?= get_the_title(); ?> - <?php echo wc_price(get_post_meta(get_the_ID(), '_regular_price', true)); ?>
                                                        </option>
                                                    <?php
                                                            }
                                                        }
                                                        wp_reset_postdata();
                                                    ?>
                                                </select>
                                            </div>
            
                                            <div class="form-group col-sm-12 col-md-12 col-lg-2">
                                                <select name="medium" class="form-control medium_field" required>
                                                    <option value="0" selected disabled>Select Medium</option>
                                                    <option value="English">English</option>
                                                    <option value="Hindi">Hindi</option>
                                                </select>
                                                
                                            </div>
            
                                            <div class="form-group col-sm-12 col-md-12 col-lg-2 mgt20">
                                                <input type="text" class="form-control entrollment_field" name="entrollment_no" required placeholder="Valid Enrollment No.">
                                                
                                            </div>
            
                                            <div class="form-group col-sm-12 col-md-12 col-lg-2 mgt20">
                                                <input type="text" class="form-control city_field" name="city" required placeholder="Your City">
                                                
                                            </div>
            
                                            <div class="form-group col-sm-12 col-md-12 col-lg-2 mgt20">
                                                <select name="payment_type" class="form-control payment_field" required>
                                                    <option value="0" selected disabled>Select Payment Mode</option>
                                                    <option value="full">Full Payment - Get 10% Discount</option>
													<option value="half">Pay in Installments - 50% of Project cost</option>
                                                </select>
                                            </div>
                                            
                                            <div class="col-sm-12 col-md-12 col-lg-2 mgt10" style="display: grid;align-items: center;">
                                                <button type="button" class="fetch-data-btn et_pb_button et_pb_button_0 et_pb_bg_layout_light" >Submit </button>
                                            </div>
            
                                            <!-- Table to display project details -->
                                            <div class="mt-3 table_filter col-sm-12" style="display:none;">
                                                <p><span style="color:var(--red);"><b>Note :</b></span> Verify all information before submitting.</p>							
                                                <table class="table table-bordered">
                                                    <tbody>
                                                        <tr>
                                                            <td width="35%">Project</td>
                                                            <td width="5%">:</td>
                                                            <td><strong class="project"></strong></td>
                                                        </tr>
                                                        <tr>
                                                            <td>Medium</td>
                                                            <td>:</td>
                                                            <td><strong class="medium"></strong></td>
                                                        </tr>
                                                        <tr>
                                                            <td>Enrollment No.</td>
                                                            <td>:</td>
                                                            <td><strong class="enrollment"></strong></td>
                                                        </tr>
                                                        <tr>
                                                            <td>City</td>
                                                            <td>:</td>
                                                            <td><strong class="city"></strong></td>
                                                        </tr>	
                                                        <tr>
                                                            <td>Delivery</td>
                                                            <td>:</td>
                                                            <td><strong class="deliverytype">10-12 Working Days</strong></td>
                                                        </tr>
                                                        <tr>
                                                            <td>Price</td>
                                                            <td>:</td>
                                                            <td><strong class="price"></strong></td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
            
                                            <div class="col-sm-12 col-md-12 col-lg-2 mgt10" style="display: grid;align-items: center;margin-top: 10px;">
                                                <!--<button type="button" class="fetch-data-btn et_pb_button et_pb_button_0 et_pb_bg_layout_light" >Submit </button>-->
                                                
                                                <input type="submit" name="step_1" class="add-to-cart-btns_projects et_pb_button et_pb_button_0 et_pb_bg_layout_light" value="Add to Cart" style='display:none;' >
                                            </div>
            
                                            <!--<div class="col-sm-12 col-md-12 col-lg-2 mgt10">-->
                                            <!--</div>-->
                                        </form>
                                    </div>
                                </div>
                                <div class="col-sm-12">
                                    <?php while (have_posts()) : the_post(); ?>
                                        <div class="content ss-pjt-cnt-sec">
                                            <?= the_content(); ?>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            </div>
                        </div> 
						
						
<!-- 						<div>
    <?php echo do_shortcode('[et_pb_section global_module="48645"][/et_pb_section]'); ?>
</div>
						 -->
						
                    </div>
                </main>
            </div>
            
        <script>
            jQuery(document).ready(function($) {
                $('.fetch-data-btn').on('click', function() {
                    // Check if all fields are filled
                    var isValid = true;
                    $('.degree_select, .medium_field, .entrollment_field, .city_field, .payment_field').each(function() {
                        if ($(this).val() === null || $(this).val() === '' || $(this).val() === '0') {
                            isValid = false;
                            $(this).focus(); // Focus on the first empty field
                            return false; // Break out of the loop
                        }
                    });
            
                    if (isValid) {
                        var projectval = $('.degree_select').val() ? $('.degree_select').val().length : 0;
                        var project = $('.degree_select').val();
                        var id = $('.degree_select option:selected').data('id');
            
                        $('.table_filter').show('slow');
            
                        var medium = $('select[name="medium"]').val();
                        var entrollment = $('input[name="entrollment_no"]').val();
                        var city = $('input[name="city"]').val();
                        var payment = $('select[name="payment_type"]').val();
            
                        $('.project').text(project);
                        $('.medium').text(medium);
                        $('.enrollment').text(entrollment);
                        $('.city').text(city);
                        $('.payment').text(payment);
            
                        $.ajax({
                            url: '<?php echo get_stylesheet_directory_uri();?>/ProjectPrice.php',
                            type: 'post',
                            dataType: 'html',
                            data: { id: id, ptype: payment },
                            success: function(response) {
                                $('.price').html(response);
                                $('.add-to-cart-btns_projects').show();
                            },
                            error: function(xhr, status, error) {
                                console.error('AJAX Error:', status, error);
                            }
                        });
                    } else {
                        alert("All fields are mandatory");
                    }
                });
            });


        </script>

   <?php
    // }
        
    get_footer();
?>
























