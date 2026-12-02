<?php
/**
 * Template Name: HandWritten Assignments Template
 */
get_header();

?>
<style>
.dynamic_forms .select2-container {
    margin: 10px 0;
}

form.dynamic_forms {
    width: 100%;
    padding: 1rem;
    /* 		background: #fff;
		border-radius: 20px;
		box-shadow: 0 0 20px rgba(0,0,0,0.1); */
    height: 100%;
}

form.dynamic_forms input:not(.select2-search__field),
form.dynamic_forms select:not(.select2) {
    width: 100%;
    color: #4e4e4e;
    height: 44px;
    padding: 0 15px;
    border: 1px solid #d9d9d9;
    border-radius: 4px;
    -webkit-appearance: none;
    -moz-appearance: none;
    margin: 10px 0;
}

form.dynamic_forms select {
    background-image: url('../wp-content/uploads/2024/04/down.webp');
    background-size: 13px;
    background-repeat: no-repeat;
    background-position: 97% 50%;
}

form.dynamic_forms .dynamic-cols {
    display: flex;
    gap: 20px;
}

.pl-0 {
    padding-left: 0 !important;
}

.ss-feed-bck-form label span {
    color: var(--red);
}

.single_assign {
    /*background: var(--red) !important;*/
    border-color: var(--red) !important;
    /*color: white !important;*/
    /*font-weight: revert;*/
}

.bg-whites {
    padding: 2rem !important;
    background: #fff;
}
</style>
<div id="primary" class="content-area">
    <main id="main" class="site-main" role="main">
        <div class="et_pb_section et_pb_section_5 et_pb_with_background et_section_regular"
            style="padding-bottom:0px;background:#ffedee!important;">

            <div class="et_pb_row et_pb_row_3-4_1-4" style="padding-top:0">
				
				<h1 align="center" style="margin-bottom:20px;font-size: 1.4rem;"><b> IGNOU Handwritten Assignment  for All Courses – 100% Guaranteed Pass 📝 </b></h1>
				
                <div class="row  bg-whites">


                    <div class="col-sm-12 col-md-12 col-lg-6 pl-0">
                        <form method="post" class="dynamic_forms">
                            <h3>Buy IGNOU Handwritten Assignment<br><b>in Scan <span style="color:var(--red);">Soft Copy</span> (PDF)</b></h3>

                            <div>
                                <select name="title" class="custom_select subject_code" data-placeholder="Select Subject Code" required></select>
                            </div>

                            <div>
                                <select class="form-control custom_select session" data-placeholder="Select Session"
                                    name="assignment_session" required>
                                    <option value="0" selected disabled>Select Session</option>
                                </select>
                            </div>
							
							<div class="other-session" style="display:none;">
								<select class="form-control custom_select other_session" data-placeholder="Select Session" name="assignment_session" required>
                                    <option value="" selected disabled>Select Session</option>
                                    <option value="January 2025">January 2025</option>
                                    <option value="July 2024">July 2024</option>
                                    <option value="January 2024">January 2024</option>
                                    <option value="July 2023">July 2023</option>
                                    <option value="January 2023">January 2023</option>
                                </select>
							</div>

                            <div>
                                <select name="product_language" data-placeholder="Select Language"
                                    class="custom_select language" required>
                                    <option value="0" selected disabled>Select Language</option>
                                </select>
                            </div>

                            <div>
                                <select name="custom_prices" class="form-control custom_select custom_prices cp_single"
                                    required>
                                    <!--<option value="0" selected disabled>Select Delivery</option>-->
                                    <option value="1" selected>Scan Soft Copy (PDF) Start ₹-100</option>
                                    <!--<option value="2">Hard Copy Via Courier - ₹-450 Each</option>-->
                                </select>
                            </div>

                            <div class="mt-3 table_filters" style="display:none;">
                                <p><span style="color:var(--red);"><b>Note :</b></span>Verify all information before
                                    submitting this form.</p>

                                <table class="table table-bordered">
                                    <tbody>
                                        <tr>
                                            <td width="20%">Total</td>
                                            <td width="5%">:</td>
                                            <td><strong class="totalassigns">3</strong></td>
                                        </tr>
                                        <tr>
                                            <td>Code</td>
                                            <td>:</td>
                                            <td><strong class="totalcodes"></strong></td>
                                        </tr>

                                        <tr>
                                            <td>Language</td>
                                            <td>:</td>
                                            <td><strong class="totallangs"></strong></td>
                                        </tr>
                                        <tr>
                                            <td>Session</td>
                                            <td>:</td>
                                            <td><strong class="totalyears"></strong></td>
                                        </tr>
                                        <tr>
                                            <td>Type</td>
                                            <td>:</td>
                                            <td><strong class="deliverytypes"></strong></td>
                                        </tr>
                                        <tr>
                                            <td>Delivery</td>
                                            <td>:</td>
                                            <td><strong class="deliveries"></strong></td>
                                        </tr>
                                        <tr>
                                            <td>Price</td>
                                            <td>:</td>
                                            <td>&#8377; <strong class="aprices"></strong></td>
                                        </tr>
                                    </tbody>
                                </table>

                                <p style="margin-top:15px;">Verify all information before submitting this form. For
                                     year/session/subject codes ordered, there will be no refunds or
                                    replacements. For Handwritten Scan PDF: If ready, you can expect to receive your
                                    assignments within 1 to 3 hours, otherwise 10 Days (Depending on the number of
                                    Assignments).  If we do not have your
                                    assignments, we will refund your payment.
                                </p>

                                <p style="margin-bottom:15px;">As per IGNOU rules, if you forgot to submit your
                                    assignment and you are from an older session, you must choose "Current Session" in
                                    order to submit the latest assignment.</p>
                            </div>

                            <span class="responsedatas"></span>
                            <input type="submit" name="submit"
                                class="et_pb_button et_pb_button_0 et_pb_bg_layout_light single_assign"
                                value="Add to Cart"
                                style="background: var(--red) !important;color: white !important;font-weight: revert;height: 49px !important;">

                        </form>
                    </div>

                    <div class="col-sm-12 col-md-12 col-lg-6 pl-0">
                        <form method="post" class="dynamic_forms assignment_forms">
							<h3>Buy IGNOU Handwritten Assignment<br><b>in <span style="color:var(--red);">Hard Copy</span> through Courier</b></h3>

                            <div>
                                <select name="title" class="assignments custom_select" multiple data-placeholder="Select Subject Code" required>
                                    
                                </select>
                            </div>

                            <div>
                                <select class="form-control custom_select assignment_session"
                                    data-placeholder="Select Session" name="assignment_session" required>
                                    <option value="" selected disabled>Select Session</option>
                                    <option value="January 2025">January 2025</option>
                                    <option value="July 2024">July 2024</option>
                                    <option value="January 2024">January 2024</option>
                                    <option value="July 2023">July 2023</option>
                                    <option value="January 2023">January 2023</option>
                                </select>
                            </div>

                            <div>
                                <select name="product_language" data-placeholder="Select Language"
                                    class="custom_select product_language" required>
                                    <option value="0" selected disabled>Select Language</option>
                                    <?php
										$terms = get_terms(array(
											'taxonomy' => 'pa_languages',
											'hide_empty' => true,
										));
										if (!empty($terms)) {
											foreach ($terms as $term) {
												echo '<option value="'.$term->slug.'" data-slug="'.$term->name.'">'.$term->name.'</option>';
											}
										} else {
											echo '<option value="0">No data found!</option>';
										}
									?>
                                </select>
                            </div>

                            <div>
                                <select name="custom_prices" class="form-control custom_select custom_prices hcvc_price"
                                    required>
                                    <!--<option value="0" selected disabled>Select Delivery</option>-->
                                    <!--<option value="1">Scan Soft Copy (PDF) Start ₹-100</option>-->
                                    <option value="2" selected>Hard Copy Via Courier - ₹-450 Each</option>
                                </select>
                            </div>

                            <div class="mt-3 table_filter" style="display:none;">

                                <p><span style="color:var(--red);"><b>Note :</b></span>Verify all information before
                                    submitting this form.</p>

                                <table class="table table-bordered">
                                    <tbody>
                                        <tr>
                                            <td width="20%">Total</td>
                                            <td width="5%">:</td>
                                            <td><strong class="totalassign">3</strong></td>
                                        </tr>
                                        <tr>
                                            <td>Code</td>
                                            <td>:</td>
                                            <td><strong class="totalcode"></strong></td>
                                        </tr>

                                        <tr>
                                            <td>Language</td>
                                            <td>:</td>
                                            <td><strong class="totallang"></strong></td>
                                        </tr>
                                        <tr>
                                            <td>Session</td>
                                            <td>:</td>
                                            <td><strong class="totalyear"></strong></td>
                                        </tr>
                                        <tr>
                                            <td>Type</td>
                                            <td>:</td>
                                            <td><strong class="deliverytype"></strong></td>
                                        </tr>
                                        <tr>
                                            <td>Delivery</td>
                                            <td>:</td>
                                            <td><strong class="delivery"></strong></td>
                                        </tr>
                                        <tr>
                                            <td>Price</td>
                                            <td>:</td>
                                            <td>&#8377; <strong class="aprice"></strong></td>
                                        </tr>
                                    </tbody>
                                </table>

                                <p style="margin-top:15px;">Verify all information before submitting this form. For
                                    incorrect year/session/subject codes ordered, there will be no refunds or
                                    replacements. For Handwritten Scan PDF: If ready, you can expect to receive your
                                    assignments within 1 to 3 hours, otherwise 10 Days (Depending on the number of
                                    Assignments). For Handwritten HardCopy through Courier: It will take 20 to 22 days
                                    (Including preparation and courier time) to reach your address. If you do not get a
                                    call from us within 12 hours, you can contact us via WhatsApp: <a
                                        href="https://api.whatsapp.com/send/?phone=919350849407&text=Hi+Gullybaba"
                                        target="_blank">+91 9350849407</a> or email: <a
                                        href="mailto:hello@dev.gullybababooks.in">hello@dev.gullybababooks.in</a> and our
                                    customer support team will be happy to assist you! If we do not have your
                                    assignments, we will refund your payment. You must be sure that your assignment is
                                    available on our website before placing your order.
                                </p>

                                <p style="margin-bottom:15px;">As per IGNOU rules, if you forgot to submit your
                                    assignment and you are from an older session, you must choose "Current Session" in
                                    order to submit the latest assignment.</p>
                            </div>

                            <span class="responsedata"></span>
                            <input type="submit" name="submit"
                                class="add-to-cart-btns et_pb_button et_pb_button_0 et_pb_bg_layout_light"
                                value="Add to Cart">

                        </form>
                    </div>

                    <div class="col-sm-12 col-md-12 col-lg-12 d-flex">
                        <div>
                            <h1>
                                <b><span style="color:red;">IGNOU Handwritten Assignments</span></b>
                            </h1>
                            <p>Are you struggling with your IGNOU assignments and looking for high-quality <b>IGNOU
                                    Handwritten Assignment?</b></p>
                            <p>Look no further! Our specialized handwritten assignments help you to achieve <b>Top
                                    Grades</b> in Your IGNOU Exams Don’t let the stress of IGNOU assignments Interfere
                                your academic progress.</p>

                            <p>Invest in high-quality IGNOU Handwritten assignments and take a step towards academic
                                excellence. place your order today & get Timely Delivery</p>

                            <p><b>Why to Choose Gullybaba Handwritten Assignments?</b></p>
                            <ul>
                                <li><b>100% Success Guarantee: Get Refund if You Don’t Pass</b></li>
                                <li><b>Achieve Top Grades</b></li>
                                <li><b>Timely Delivery</b></li>
                                <li><b>Affordable Pricing</b></li>
                            </ul>
                            <div style="text-align:center; margin-top: 20px;">
                                <div
                                    style="padding: 10px 20px; font-size: 14px; margin: 5px; background-color: #4CAF50; color: white; border-radius: 5px; display: inline-block;">
                                    Select Your Code/Session/Language
                                </div>
                                <div
                                    style="padding: 10px 20px; font-size: 14px; margin: 5px; background-color: #4CAF50; color: white; border-radius: 5px; display: inline-block;">
                                    Place Your Order
                                </div>
                                <div
                                    style="padding: 10px 20px; font-size: 14px; margin: 5px; background-color: #4CAF50; color: white; border-radius: 5px; display: inline-block;">
                                    Assignment Delivered to You
                                </div>
                            </div>

                            <p><b><span style="color: red;">- For Accurate Delivery, Please Send Your Assignment
                                        Question to <a href="https://wa.me/9350849407"
                                            target="_blank">9350849407</a></span></b></p>
                            <p><b><span style="color: red;">- Currently Assignments for IGNOU Online (OL) courses are
                                        not available</span></b></p>
                            <p><b><span style="color: red;">- For delivering accurate solutions order in the same
                                        language as your chosen study medium</span></b></p>
                            <p><b><span style="color: red;">- For orders above ₹3600, please choose alternative payment
                                        methods such as UPI or Netbanking</span></b></p>
                        </div>
                    </div>
                </div>

                <!-- Unavailabel Assignment Form start here -->
                <div class="col-sm-12 col-md-12 d-flex assign-form">
                    <?php echo do_shortcode( '[contact-form-7 id="752e128" title="Unavailable Handwritten Solved Assignments"]'); ?>
                </div>
            </div>

        </div>


        <!----------gallery images--------------->

        <div class="ss-hand-written-gallery">
            <?php echo do_shortcode('[et_pb_section global_module="41169"]'); ?>
        </div>

        <div class="ss_hand_soft_para">
            <div class="et_pb_row et_pb_row_0 et_pb_row_4col">

                <div style="text-align: left;">
                    <p><b>Are you struggling to meet deadlines for your IGNOU assignments? We provide IGNOU handwritten
                            assignments for all courses that guarantee passing marks., We offer the best quality IGNOU
                            solved assignments and handwritten assignments that ensure top marks in your IGNOU exams.
                            Our assignments are 100% aligned with IGNOU guidelines.</b></p>
                    <p><b>100% Guarantee: Your assignment will be accepted by IGNOU, or we’ll give you a full
                            refund.</b></p>
                    <p><b>Your assignments are handwritten by specialists who ensure neat, clear, and professional
                            presentation.</b></p>
                    <br>
                    <h2>
                        <b>Get Expert solution for:</b>
                    </h2>
                    <ul>
                        <li><b>- How to download IGNOU assignment questions?</b></li>
                        <li><b>- What is the last date for submitting IGNOU assignments?</b></li>
                        <li><b>- How to get good marks in IGNOU assignments?</b></li>
                        <li><b>- What happens if I miss the assignment submission deadline?</b></li>
                        <li><b>- Can I submit assignments online?</b></li>
                        <li><b>- Where do I submit my IGNOU assignment?</b></li>
                        <li><b>- When will IGNOU update assignment marks?</b></li>
                        <li><b>- What if I fail in an IGNOU assignment?</b></li>
                        <li><b>- How can I check my IGNOU assignment result?</b></li>
                    </ul>

                </div>


            </div>
        </div>

</main><!-- #main -->
</div>


<!-- #primary -->
<?php get_footer(); ?>
<span class="pprice" style="display:none;"></span>
<script>
function loadSubjectCodes() {
	jQuery.ajax({
		url: '<?php echo admin_url("admin-ajax.php"); ?>',
		type: 'POST',
		data: {
			action: 'get_subject_codes'
		},
		cache:true,
		beforeSend: function() {
			jQuery('.subject_code').html('<option>Please Wait...</option>');
		},
		success: function(response) {
			if (response.success) {
				jQuery('.subject_code').html(response.data);
			} else {
				jQuery('.subject_code').html('<option value="">No code found</option>');
			}
		},
		error: function() {
			jQuery('.subject_code').html('<option value="">Error loading codes</option>');
		}
	});
}
jQuery(document).ready(function() {
    setTimeout(loadSubjectCodes, 500);  // Slight delay for smoother UX
});

function loadAssignmentSubjects() {
	jQuery.ajax({
		url: '<?php echo admin_url("admin-ajax.php"); ?>',
		type: 'POST',
		data: {
			action: 'get_multiple_assignments'
		},
		cache: true,
		beforeSend: function() {
			jQuery('.assignments').html('<option value="">Please Wait...</option>');
		},
		success: function(response) {
			if (response.success) {
				jQuery('.assignments').html(response.data);
			} else {
				jQuery('.assignments').html('<option value="">No codes found</option>');
			}
		},
		error: function() {
			jQuery('.assignments').html('<option value="">Error loading codes</option>');
		}
	});
}

loadAssignmentSubjects();	
jQuery(document).ready(function($) {
	
    $('.assignments').change(function() {
        var selectedCount = $(this).val() ? $(this).val().length : 0;
        var selectedValues = $(this).val();
        var selectedValue = selectedValues.join(', ');
        //alert(selectedValue);
        if (selectedCount > 0) {
            $('.table_filter').show('slow');
        } else {
            $('.table_filter').hide('slow');
        }

        $('.totalassign').text(selectedCount);
        $.ajax({
            url: '<?php echo get_stylesheet_directory_uri();?>/get_product_links.php',
            type: 'POST',
            dataType: 'json',
            data: {
                selectedValues: selectedValues
            },
            success: function(response) {
                var totalLinks = response.length;
                $('.totalcode').empty();
                $.each(response, function(index, product) {
                    var permalink = product.permalink;
                    var name = product.taxonomy[0].name;
                    $('.totalcode').append('<a href="' + permalink + '">' + name +
                        '</a>');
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

    $('.product_language').change(function() {
        var selectedOption = $(this).find('option:selected').data('slug');
//         var dataSlug = selectedOption.data('slug');
        $('.totallang').text(selectedOption);
    });

    $('.assignment_session').change(function() {
        var selectedOption = $('.assignment_session option:selected').val();
        //var dataSlug = selectedOption.data('slug');
        $('.totalyear').text(selectedOption);
    });

    $('.assignments, .assignment_session, .product_language, .hcvc_price').change(function() {
        var code = $('.assignments').val();
        var sess = $('.assignment_session option:selected').val();
        var lang = $('.product_language option:selected').val();
        var price = $('.hcvc_price option:selected').val();

        var selectedCounts = $('.hcvc_price option:selected').val();
        var atotal = $('.totalassign').text();

        $.ajax({
            url: custom_ajax.ajaxurl,
            type: 'POST',
            dataType: 'html',
            data: {
                action: 'get_assignment_price',
                code: code,
                sess: sess,
                lang: lang,
                price: price
            },
            success: function(response) {
                //console.log('AJAX Response:', response);
                if (selectedCounts == '1') {
                    $('.aprice').html(response);
                } else if (selectedCounts == '2') {
                    var price = 450;
                    $('.aprice').text(atotal * price);
                } else {
                    var price = 0;
                    $('.aprice').text(atotal * price);
                }
            },
            error: function(xhr, status, error) {
                console.error(error);
            }
        });
    });

    $('.hcvc_price, .assignments').change(function() {
        var selectedCounts = $('.hcvc_price option:selected').val();
        var atotal = $('.totalassign').text();
        if (selectedCounts == '1') {
            $('.deliverytype').text('Soft Copy');
            $('.delivery').text('Instant Download');
            //var price = 100;
        } else if (selectedCounts == '2') {
            $('.deliverytype').text('Hard Copy');
            $('.delivery').text('5-7 Working Days');
            //var price = 450;
        } else {
            $('.deliverytype').text('');
            $('.delivery').text('');
            var price = 0;
        }

        //$('.aprice').text(atotal * price);
    });
	
	$('.subject_code').change(function() {
        //var selectedCount = $(this).val() ? $(this).val().length : 0;
        var selectedValues = $(this).val();
		//var selectedValue = selectedValues.join(', ');
        //alert(selectedValue);
        if (selectedValues) {
            $('.table_filters').show('slow');
        } else {
            $('.table_filters').hide('slow');
        }

        $('.totalassigns').text('1');
        $.ajax({
            url: '<?php echo get_stylesheet_directory_uri();?>/get_product_links.php',
            type: 'POST',
            dataType: 'json',
            data: {
                selectedValues: selectedValues,
				attachement : 'true',
            },
            success: function(response) {
                var totalLinks = response.length;
                $('.totalcodes').empty();
                $.each(response, function(index, product) {
                    var permalink = product.permalink;
                    var name = product.taxonomy[0].name;
                    $('.totalcodes').append('<a href="' + permalink + '">' + name + '</a>');
                    if (index < totalLinks - 1) {
                        $('.totalcodes').append(' + ');
                    }
                });
            },
            error: function(xhr, status, error) {
                console.error('error');
            }
        });
    });

    $('.language').change(function() {
        var selectedOption = $(this).find('option:selected').val();
        var dataSlug =  $(this).find('option:selected').data('slug');
        $('.totallangs').text(dataSlug);
    });

    $('.session').change(function() {
        var selectedOption = $(this).find('option:selected').val();
		//console.log(selectedOption);
		if(selectedOption === 'Other Session') {
			var dataSlug = '';	
		}
		else {
        	var dataSlug = $(this).find('option:selected').data('slug');
		}	
        $('.totalyears').text(dataSlug);
    });
	
	$('.other_session').change(function() {
        var osOption = $(this).find('option:selected').val();
        $('.totalyears').text(osOption);
    });

    $('.subject_code, .session, .language, .cp_single').change(function() {
        var code = $('.subject_code option:selected').val();
        var sess = $('.session option:selected').val();
        var lang = $('.language option:selected').val();
        var price = $('.cp_single option:selected').val();

        var selectedCounts = $('.cp_single option:selected').val();
        var atotal = $('.totalassigns').text();
		$('.aprices').text('100');
        /*$.ajax({
            url: custom_ajax.ajaxurl,
            type: 'POST',
            dataType: 'html',
            data: {
                action: 'get_assignment_price',
                code: code,
                sess: sess,
                lang: lang,
                price: price
            },
            success: function(response) {
                //console.log('AJAX Response:', response);
                if (selectedCounts == '1') {
                    $('.aprices').html(response);
                } else if (selectedCounts == '2') {
                    var price = 450;
                    $('.aprices').text(atotal * price);
                } else {
                    var price = 0;
                    $('.aprices').text(atotal * price);
                }
            },
            error: function(xhr, status, error) {
                console.error(error);
            }
        });*/
    });

    $('.cp_single, .subject_code').change(function() {
        var selectedCounts = $('.cp_single option:selected').val();
        var atotal = $('.totalassigns').text();
        if (selectedCounts == '1') {
            $('.deliverytypes').text('Soft Copy');
            $('.deliveries').text('Instant Download');
            //var price = 100;
        } else if (selectedCounts == '2') {
            $('.deliverytypes').text('Hard Copy');
            $('.deliveries').text('5-7 Working Days');
            //var price = 450;
        } else {
            $('.deliverytypes').text('');
            $('.deliveries').text('');
            var price = 0;
        }

        //$('.aprice').text(atotal * price);
    });

    $('body').addClass('woocommerce');

    /*$('.assignments, .assignment_session, .product_language, .custom_prices').change(function() {
        var code = $('.assignments').val();
        var sess = $('.assignment_session').val();
        var lang = $('.product_language').val();
        var price = $('.custom_prices option:selected').val();
        $.ajax({
            url: custom_ajax.ajaxurl,
            type: 'POST',
            dataType: 'html',
            data: {
                action: 'get_assignment_vid',
                code: code,
                sess: sess,
                lang: lang,
                price: price
            },
            success: function(response) {
                $('.responsedata').html(response);
            },
            error: function(xhr, status, error) {
                console.error(error);
            }
        });
    });*/
    $('.cp_single, .subject_code, .session, .language').change(function() {
        var code = $('.subject_code option:selected').val();
        var sess = $('.session option:selected').val();
        var lang = $('.language option:selected').val();
        var price = $('.cp_single option:selected').val();
        $.ajax({
            url: custom_ajax.ajaxurl,
            type: 'POST',
            dataType: 'html',
            data: {
                action: 'get_assignment_vid',
                code: code,
                sess: sess,
                lang: lang,
                price: price
            },
            success: function(response) {
                $('.responsedatas').html(response);
            },
            error: function(xhr, status, error) {
                console.error(error);
            }
        });
    });
});
</script>

<script>
jQuery(document).ready(function($) {
    $('.subject_code').on('change', function() {
        var product_id = $(this).val();
        $('.session').html('<option value="">Loading...</option>'); // Show loading state
        if (product_id) {
            $.ajax({
                url: '<?php echo admin_url("admin-ajax.php"); ?>',
                type: 'POST',
				cache: true,
                data: {
                    action: 'get_product_variations',
                    product_id: product_id
                },
                success: function(response) {
                    $('.session').html(response);
                }
            });
        } else {
            $('.session').html(
            '<option value="">Select Variation</option>'); // Reset if no product selected
        }
    });
	let addedOptions = [];
	$('.session').on('change', function() {
		var product_id = $('.subject_code').val();
		var sessval = $(this).val();
		if (sessval !== 'Other Session') {
			$('.language').html('<option value="">Loading...</option>');		
			if (product_id) {
				$.ajax({
					url: '<?php echo admin_url("admin-ajax.php"); ?>',
					type: 'POST',
					data: {
						action: 'get_product_languages',
						product_id: product_id,
						sess: sessval
					},
					success: function(response) {
						$('.language').html(response);
					}
				});
			} else {
				$('.language').html('<option value="">Select Language</option>');
			}
			$('.other-session').slideUp();
            $.each(addedOptions, function(index, value) {
                $(`.language option[value="${value}"][data-temp="yes"]`).remove();
            });
            addedOptions = [];
		}
		if (sessval === 'Other Session') {
			$('.other-session').slideDown();

			// Define new options
			const extraOptions = [
				{ value: "english-medium", label: "English Medium" },
				{ value: "hindi-medium", label: "Hindi Medium" },
				{ value: "bengali-medium", label: "Bengali Medium" },
				{ value: "punjabi-medium", label: "Punjabi Medium" },
				{ value: "sanskrit-medium", label: "Sanskrit Medium" },
				{ value: "urdu-medium", label: "Urdu Medium" }
			];

			$.each(extraOptions, function(index, option) {
                if (!$(`.language option[value="${option.value}"]`).length) {
                    const newOption = `<option value="${option.value}" data-temp="yes">${option.label}</option>`;
                    $('.language').append(newOption);
                    addedOptions.push(option.value);
                }
            });

		} else {
			$('.other-session').slideUp();

			// Remove only tracked options
			$.each(addedOptions, function(index, value) {
				$(`.language option[value="${value}"][data-temp="yes"]`).remove();
			});

			// Clear tracking array
			addedOptions = [];
		}
	});
	
});
</script>