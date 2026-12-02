<?php
if(!is_front_page()) {
	//echo do_shortcode('[et_pb_section global_module="283"][/et_pb_section]');
	//echo do_shortcode('[et_pb_section global_module="284"][/et_pb_section]');
	//echo do_shortcode('[et_pb_section global_module="285"][/et_pb_section]');
}
// $phoneone = do_shortcode('[phone_one]');
// $phonetwo = do_shortcode('[phone_two]');
// $emailone = do_shortcode('[email_one]');
// $emailtwo = do_shortcode('[email_two]');
// $addressone = do_shortcode('[address_one]');
// $time = do_shortcode('[time]');
if ( et_theme_builder_overrides_layout( ET_THEME_BUILDER_HEADER_LAYOUT_POST_TYPE ) || et_theme_builder_overrides_layout( ET_THEME_BUILDER_FOOTER_LAYOUT_POST_TYPE ) ) {
    // Skip rendering anything as this partial is being buffered anyway.
    // In addition, avoids get_sidebar() issues since that uses
    // locate_template() with require_once.
    return;
}

/**
 * Fires after the main content, before the footer is output.
 *
 * @since 3.10
 */
do_action( 'et_after_main_content' );

if ( 'on' === et_get_option( 'divi_back_to_top', 'false' ) ) : ?>

	<span class="et_pb_scroll_top et-pb-icon"></span>

<?php endif;

if ( ! is_page_template( 'page-template-blank.php' ) ) : ?>

			<footer id="main-footer">
				<?php get_sidebar( 'footer' ); ?>


		<?php
			if ( has_nav_menu( 'footer-menu' ) ) : ?>

				

			<?php endif; ?>
				
				<div class="addition_footer">
					<div class="container">
						<div class="two_columns">
							<div class="book_source" style="grid-gap: 10px;">
								<div>Follow us on</div>
								<div><a href="https://www.facebook.com/gphbooks/" target="_blank"><img src="<?=site_url();?>/wp-content/uploads/2024/06/facebook.webp" alt="Facebook"></a></div>
<!-- 								<div><a href="https://twitter.com/gphbook" target="_blank"><img src="<?=site_url();?>/wp-content/uploads/2024/06/twitter.webp" alt="Twitter"></a></div> -->
								<div><a href="https://in.linkedin.com/company/gphbook" target="_blank"><img src="<?=site_url();?>/wp-content/uploads/2024/06/linkedin.webp" alt="Linkedin"></a></div>
								<div><a href="https://www.instagram.com/gphbooks/" target="_blank"><img src="<?=site_url();?>/wp-content/uploads/2024/06/instagram.webp" alt="Instagram"></a></div>
								<div><a href="https://www.youtube.com/c/gullybabapublishinghouse" target="_blank"><img src="<?=site_url();?>/wp-content/uploads/2024/06/youtube.webp" alt="Youtube"></a></div>
<!-- 								<div><a href=""><img src="<?=site_url();?>/wp-content/uploads/2024/03/amazon.svg" alt="Amazon"></a></div>
								<div><a href=""><img src="<?=site_url();?>/wp-content/uploads/2024/03/flipkart.svg" alt="Flipkart"></a></div>
								<div><a href=""><img src="<?=site_url();?>/wp-content/uploads/2024/03/Kopykitab.webp" alt="Kopykitab"></a></div> -->
							</div>
							<div class="whatsappgroup ss_foot_btm_what">
								<a href="<?=site_url();?>/join-us/"><img src="https://www.gullybababooks.in/wp-content/uploads/2024/12/whatsapp-icon1.svg" /> Join Our WhatsApp Groups</a>
							</div>
						</div>
					</div>
				</div>

				<div id="footer-bottom">
					<div class="container clearfix">
						<div class="two_col">				
						
						<?php
							
							// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
							echo et_core_fix_unclosed_html_tags( et_core_esc_previously( et_get_footer_credits() ) );
							// phpcs:enable
							
							if (has_nav_menu( 'footer-menu' ) ) {
								wp_nav_menu( array(
									'theme_location' => 'footer-menu',
									'depth'          => '1',
									'menu_class'     => 'bottom-nav',
									'container'      => '',
									'fallback_cb'    => '',
								));
							}
						?>
					</div>
						</div>
				</div>
			</footer>
		</div>

<?php endif; // ! is_page_template( 'page-template-blank.php' ) ?>

	</div>

<!------------------------ Help Section ----------------------->
<div class="help_secion">
	<div class="help_icon"><img src="<?=site_url();?>/wp-content/uploads/2025/01/any-help-gullybaba.webp" alt="Help"></div>
	<!--<div class="help_text">Any Help ?</div>-->
</div>


<!------------------------ WhatsApp Start ----------------------->

<div class="whtsapp-enquiry">
        <a href="https://wa.me/919350849407?text=Hi%20Gullybaba!" target="_blank" rel="noopener">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 175.216 175.552"><defs><linearGradient id="b" x1="85.915" x2="86.535" y1="32.567" y2="137.092" gradientUnits="userSpaceOnUse"><stop offset="0" stop-color="#57d163"></stop><stop offset="1" stop-color="#23b33a"></stop></linearGradient><filter id="a" width="1.115" height="1.114" x="-.057" y="-.057" color-interpolation-filters="sRGB"><feGaussianBlur stdDeviation="3.531"></feGaussianBlur></filter></defs><path fill="#b3b3b3" d="m54.532 138.45 2.235 1.324c9.387 5.571 20.15 8.518 31.126 8.523h.023c33.707 0 61.139-27.426 61.153-61.135.006-16.335-6.349-31.696-17.895-43.251A60.75 60.75 0 0 0 87.94 25.983c-33.733 0-61.166 27.423-61.178 61.13a60.98 60.98 0 0 0 9.349 32.535l1.455 2.312-6.179 22.558zm-40.811 23.544L24.16 123.88c-6.438-11.154-9.825-23.808-9.821-36.772.017-40.556 33.021-73.55 73.578-73.55 19.681.01 38.154 7.669 52.047 21.572s21.537 32.383 21.53 52.037c-.018 40.553-33.027 73.553-73.578 73.553h-.032c-12.313-.005-24.412-3.094-35.159-8.954zm0 0" filter="url(#a)"></path><path fill="#fff" d="m12.966 161.238 10.439-38.114a73.42 73.42 0 0 1-9.821-36.772c.017-40.556 33.021-73.55 73.578-73.55 19.681.01 38.154 7.669 52.047 21.572s21.537 32.383 21.53 52.037c-.018 40.553-33.027 73.553-73.578 73.553h-.032c-12.313-.005-24.412-3.094-35.159-8.954z"></path><path fill="url(#linearGradient1780)" d="M87.184 25.227c-33.733 0-61.166 27.423-61.178 61.13a60.98 60.98 0 0 0 9.349 32.535l1.455 2.312-6.179 22.559 23.146-6.069 2.235 1.324c9.387 5.571 20.15 8.518 31.126 8.524h.023c33.707 0 61.14-27.426 61.153-61.135a60.75 60.75 0 0 0-17.895-43.251 60.75 60.75 0 0 0-43.235-17.929z"></path><path fill="url(#b)" d="M87.184 25.227c-33.733 0-61.166 27.423-61.178 61.13a60.98 60.98 0 0 0 9.349 32.535l1.455 2.313-6.179 22.558 23.146-6.069 2.235 1.324c9.387 5.571 20.15 8.517 31.126 8.523h.023c33.707 0 61.14-27.426 61.153-61.135a60.75 60.75 0 0 0-17.895-43.251 60.75 60.75 0 0 0-43.235-17.928z"></path><path fill="#fff" fill-rule="evenodd" d="M68.772 55.603c-1.378-3.061-2.828-3.123-4.137-3.176l-3.524-.043c-1.226 0-3.218.46-4.902 2.3s-6.435 6.287-6.435 15.332 6.588 17.785 7.506 19.013 12.718 20.381 31.405 27.75c15.529 6.124 18.689 4.906 22.061 4.6s10.877-4.447 12.408-8.74 1.532-7.971 1.073-8.74-1.685-1.226-3.525-2.146-10.877-5.367-12.562-5.981-2.91-.919-4.137.921-4.746 5.979-5.819 7.206-2.144 1.381-3.984.462-7.76-2.861-14.784-9.124c-5.465-4.873-9.154-10.891-10.228-12.73s-.114-2.835.808-3.751c.825-.824 1.838-2.147 2.759-3.22s1.224-1.84 1.836-3.065.307-2.301-.153-3.22-4.032-10.011-5.666-13.647"></path></svg>
        </a>
    </div>
<!------------------------ WhatsApp End ----------------------->

	<div class="btt ">Back to Top <span class="et-pb-icon">$</span></div>


	<?php 
		if (!is_cart()) {
		//if (!WC()->cart->is_empty()) {
	?>
		<div class="cartdropdown"><?php dynamic_sidebar('header-cart-dropdown');?></div>
	<?php }
		echo do_shortcode('[last_viewed_products limit="4"]');
		//echo do_shortcode('[notificationx_inline id=1]');
		//echo do_shortcode('[notificationx_inline id=3]');
	?>
<?php if ( is_front_page() || is_page('my-account') ) { ?>
<div class="video_poup">
	<div class="frame_video">
		<iframe width="100%" height="415" src="" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
	<a class="closevideopopup"><span class="et-pb-icon">M</span></a>
	</div>
	
</div>
<?php }?>	
	<?php wp_footer(); ?>
<!-- Preview Modal for books Start here -->
<div class="preview-modal modal">
    <div class="modal-content">
        <span class="close-button">×</span>
		<iframe width="100%" height="95%" src=""></iframe>
    </div>
</div>
<!-- Preview Modal for books end here -->
 <script src='<?php echo get_stylesheet_directory_uri() . '/js/owl.carousel.min.js?v=2.3.4'?>'></script>
<script>
function restartMarquee(marquee) {
    setTimeout(function() {
        marquee.start();
    }, 1000); 
}
<?php
if (!isset($_GET['et_fb']) || $_GET['et_fb'] != '1') { ?>
// jQuery('html,body').css('overflow', 'hidden');
// // jQuery('html,body').css('height', '100%');
// jQuery('body').css('padding-top', '0');	
// jQuery(document).ready(function($) {
// 	//$('html,body').css('overflow', 'auto');
// 	setTimeout(function() {
// // 		$('html').css('overflow', 'inherit');
//  		$('html,body').removeAttr('style');
// 	}, 1000);
// });

<?php } ?>
	
</script>
<script>
jQuery(document).ready(function($) {
		$(function() {
			var productList = $('.products.columns-4');
			var x = 20;
			$('.products.columns-4 > li').addClass('hide');
			$('.products.columns-4 > li').slice(0, x).removeClass('hide');
			$(document).on('click', '#load-more-btn', function(e) {
			  e.preventDefault();
			  x = x + 12;
			  $('.products.columns-4 > li').slice(0, x).removeClass('hide');
			  if (productList.find('li:hidden').length === 0) {
				$('#load-more-btn').hide();
			  }
			});
			if (productList.children('li').length > 20) {
			  productList.after('<div align="center"><button id="load-more-btn">Load More Products</button></div>');
			}
	  });
    $('.add-to-cart-btns').on('click', function(e) {
        e.preventDefault();
        
		var product_ids = [];
		$('.assignments option:selected').each(function() {
            var product_id = $(this).val();
            product_ids.push(product_id);
        });
        
		var customPrices = $('.hcvc_price').val();
        var productLanguage = $('.product_language').val();
        var assignmentSession = $('.assignment_session').val();
		var variation_ids = [];
        
        $('.responsedata input[name="vid[]"]').each(function() {
            var variation_id = $(this).val();
            variation_ids.push(variation_id);
        });
		
		if (product_ids.length === 0) {
        	alert('Please select at least 1 code.');
        	return false;
		}
		
		if (!assignmentSession || assignmentSession === '0') {
			alert('Please select session.');
			return false;
		}
		
		if (!productLanguage || productLanguage === '0') {
			alert('Please select language.');
			return false;
		}
		
		if (!customPrices || customPrices === '0') {
			alert('Please select delivery type.');
			return false;
		}
		
		$.each(product_ids, function(index, product_id) {
			$.ajax({
				url: custom_ajax.ajaxurl,
				type: 'POST',
				data: {
					action: 'custom_add_to_cart_multiple',
					product_ids: product_ids,
					custom_prices: customPrices,
					product_language: productLanguage,
					assignment_session: assignmentSession,
					variation_ids: variation_ids
				},
				success: function(response) {
					if (response.success) {
						// Redirect to the cart page or any other page
						//window.location.href = '<?php //echo esc_url(wc_get_cart_url()); ?>';	
						$('.cartdropdown').addClass('activecart');	
						jQuery(document.body).trigger('wc_fragment_refresh');
					} else {
						alert('Error: ' + response.data.message);
					}
				},
				error: function(xhr, status, error) {
					console.error(xhr.responseText);
				}
			});
    	});
	});
	
	$('.single_assign').on('click', function(e) {
        e.preventDefault();
        
        var product_ids = [];
		$('.subject_code option:selected').each(function() {
            var product_id = $(this).val();
            product_ids.push(product_id);
        });
        
		var customPrices = $('.cp_single').val();
        var productLanguage = $('.language').val();
        var assignmentSession = $('.session').val();
		if(assignmentSession == 'Other Session') {
			var otherType = '1';
			var otherSession = $('.other_session').val();
			var assignmentSession = otherSession; 
		}
        // var subjectCode = $('.subject_code').val();
		var variation_ids = [];
        
        $('.responsedatas input[name="vid[]"]').each(function() {
            var variation_id = $(this).val();
            variation_ids.push(variation_id);
        });
		
		if (product_ids.length === 0) {
        	alert('Please select at least 1 code.');
        	return false;
		}
		
		if (!assignmentSession || assignmentSession === '0') {
			alert('Please select session.');
			return false;
		}
		
		if (!productLanguage || productLanguage === '0') {
			alert('Please select language.');
			return false;
		}
		
		if (!customPrices || customPrices === '0') {
			alert('Please select delivery type.');
			return false;
		}
		
		$.each(product_ids, function(index, product_id) {
			$.ajax({
				url: custom_ajax.ajaxurl,
				type: 'POST',
				data: {
					action: 'custom_add_to_cart_multiple',
					product_ids: product_ids,
					custom_prices: customPrices,
					product_language: productLanguage,
					assignment_session: assignmentSession,
					variation_ids: variation_ids,
					other_type: otherType,
				},
				success: function(response) {
					if (response.success) {
						// Redirect to the cart page or any other page
						//window.location.href = '<?php //echo esc_url(wc_get_cart_url()); ?>';	
						$('.cartdropdown').addClass('activecart');	
						jQuery(document.body).trigger('wc_fragment_refresh');
					} else {
						alert('Error: ' + response.data.message);
					}
				},
				error: function(xhr, status, error) {
					console.error(xhr.responseText);
				}
			});
    	});
	});
	$('.add-to-cart-btns_projects').on('click', function(e) {
		var id = $('.degree_select option:selected').data('id');
		var project = $('.degree_select').val();
		var medium = $('select[name="medium"]').val();
		var entrollment = $('input[name="entrollment_no"]').val();
		var city = $('input[name="city"]').val();
		var payment = $('select[name="payment_type"]').val();
		e.preventDefault();
		$.ajax({
			type: 'POST',
			url: ajax_object.ajax_url,
			data: {
				action: 'cp_add_to_cart', id: id, project: project, medium: medium, entrollment: entrollment, city: city, payment: payment
			},
			success: function(response){				
				//window.location.href = '<?php echo esc_url(wc_get_cart_url()); ?>';	
				$('.cartdropdown').addClass('activecart');
				jQuery(document.body).trigger('wc_fragment_refresh');
			},
			error: function(xhr, status, error){
				console.error(xhr.responseText);
			}
		});
	});	
});

</script>
<script src="<?php echo get_stylesheet_directory_uri().'/js/select2.min.js?ver=4.0.3'?>" type="text/javascript" defer></script>
<script src='<?php echo get_stylesheet_directory_uri() . '/js/script.js?ver=1.1.2'?>'></script>


<script type="text/javascript">

jQuery(document).ready(function($) {
	$('input[name="billing_phone"]').on('change', function () {
        var phone = $(this).val();
        var phoneRegex = /^[0-9]{10}$/;
        var placeOrderBtn = $('button[name="woocommerce_checkout_place_order"]');
		var saveBtn = $('button[name="save_address"]');

        if (!phoneRegex.test(phone)) {
            alert('Please enter a valid 10-digit mobile number.');
            $(this).focus();
            placeOrderBtn.prop('disabled', true);
			saveBtn.prop('disabled', true);
        } else {
            placeOrderBtn.prop('disabled', false);
			saveBtn.prop('disabled', false);
        }
    });
	$(".select2").select2({minimumInputLength: 2});
	$(".custom_select").select2();
	$(".custom_selects").select2({dropdownCssClass: 'custom-dropdowns'});
	$('body').addClass('woocommerce');
    // Function to update cart information
    function updateCartInfo() {
        $.ajax({
            url: ajax_object.ajax_url,
            type: 'POST',
            data: {
                action: 'update_cart_info'
            },
            success: function(response) {
                $('.carttotal').html(response);
            }
        });
    }
	function updateCartCount() {
        $.ajax({
            url: ajax_object.ajax_url,
            type: 'POST',
            data: {
                action: 'update_cart_count'
            },
            success: function(response) {
                $('.cartcount').html(response);
            }
        });
    }

    // Update cart information on page load
    //updateCartInfo();
	//updateCartCount();

    // Update cart information when a product is added to the cart
    $(document.body).on('added_to_cart removed_from_cart', function() {
        updateCartInfo();
		updateCartCount();
    });
	 $('.buytype').on('change', function() {
        var type = $('.buytype option:selected').val();
        $.ajax({
            url: '<?php echo get_stylesheet_directory_uri();?>/FindSubject.php',
            type: 'post',
            dataType: 'html',
            data: {type: type, degree: 0},
            success: function(response) {
				$('form.search_list .degree-type').show();
                $('.buydegree').html(response);
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
            }
        });
    });
	$('.buydegree').on('change', function() {
        var type = $('.buytype option:selected').val();
		var degree = $('.buydegree option:selected').val();
        $.ajax({
            url: '<?php echo get_stylesheet_directory_uri();?>/FindSubject.php',
            type: 'post',
            dataType: 'html',
            data: {type: type, degree: degree},
            success: function(response) {
				$('form.search_list .code-type').show();
                $('.buycode').html(response);
				$('.buycode').select2({ placeholder: 'Select Code'});
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
            }
        });
    });
	$('.buysubject').on('change', function() {
        var type = $('.buytype option:selected').val();
		var degree = $('.buydegree option:selected').val();
		var subject = $('.buysubject option:selected').val();
        $.ajax({
            url: '<?php echo get_stylesheet_directory_uri();?>/FindSubject.php',
            type: 'post',
            dataType: 'html',
            data: {type: type, degree: degree, subject: subject},
            success: function(response) {
                $('.buycode').html(response);
				$('.buycode').select2({ placeholder: 'Select Code'});
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
            }
        });
    });
	$('.js-example-data-ajax').select2({
    placeholder: 'Search Books, Assignments or Projects',
    ajax: {
        url: '<?php echo get_stylesheet_directory_uri();?>/FindProduct.php',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function(params) {
            return {
                keyword: params.term,
            };
        },
        processResults: function(data) {
            return {
                results: data.map(function(item) {
                    return {
                        id: item.id,
                        text: item.text // Display the formatted text
                    };
                })
            };
        },
        cache: true,
		language: {
            errorLoading: function () {
                return 'Please wait...'; // Custom message to display
            }
        }
    },
    minimumInputLength: 2
}).on('select2:select', function (e) {
    var productId = e.params.data.id;
    
    // Ajax to get the permalink based on the product ID
    $.ajax({
        url: '<?php echo get_stylesheet_directory_uri();?>/FindProduct.php',
        type: 'POST',
        dataType: 'json',
        data: { productId: productId },
        success: function(response) {
            if (response && response.permalink) {
                window.location.href = response.permalink; // Redirect to the product permalink
            }
        },
        error: function(xhr, status, error) {
            console.error(error);
        }
    });
});
	
	
$('.wws-popup__open-btn').click(function() {
   $('.wws-popup').slideToggle('slow'); 
});
$('.wws-popup__close-btn').click(function() {
   $('.wws-popup').slideToggle('slow'); 
});
$(".whatsappicon").submit(function(e) {
e.preventDefault();
var msg = $('.wws-popup__input').val();
$.ajax({
    type: "POST",
    data: "msg="+msg,
    success: function(data)
    {
      window.open("https://api.whatsapp.com/send?phone=919350849407&text="+msg,'_blank');
    }
});
});	
//Start of Tawk.to Script
// var Tawk_API=Tawk_API||{}, Tawk_LoadStart=new Date();
// (function(){
// 	var s1=document.createElement("script"),s0=document.getElementsByTagName("script")[0];
// 	s1.async=true;
// 	s1.src='https://embed.tawk.to/666931629a809f19fb3ca7ce/1i05ehqs1';
// 	s1.charset='UTF-8';
// 	s1.setAttribute('crossorigin','*');
// 	s0.parentNode.insertBefore(s1,s0);
// })();
//End of Tawk.to Script	

	jQuery("#billing_country, #billing_state").select2();
});

	
</script>
<script>
var modal = document.querySelector(".modal");
var trigger = document.querySelector(".trigger");
var closeButton = document.querySelector(".close-button");
var iframe = document.querySelector(".modal iframe");
var languageSelect = jQuery("#pa_languages option:selected").val();
	console.log(languageSelect);
function toggleModal() {
    modal.classList.toggle("show-modal");
}

function windowOnClick(event) {
    if (event.target === modal) {
        toggleModal();
    }
}

function handleTriggerClick() {
	
    var fileUrl = "";
if (languageSelect) {
	var selectedLanguage = languageSelect;
    if (selectedLanguage === "bengali-medium") {
        fileUrl = trigger.getAttribute("data-bn-file");
    } else if (selectedLanguage === "hindi-medium") {
        fileUrl = trigger.getAttribute("data-hi-file");
    } else if (selectedLanguage === "punjabi-medium	") {
        fileUrl = trigger.getAttribute("data-pa-file");
    } else if (selectedLanguage === "sanskrit-medium") {
        fileUrl = trigger.getAttribute("data-sa-medium");
    } else if (selectedLanguage === "urdu-medium") {
        fileUrl = trigger.getAttribute("data-ur-medium");
    } else{
        fileUrl = trigger.getAttribute("data-en-file");
    }
 }
	else{
		fileUrl = trigger.getAttribute("data-en-file");
	}
    //var fileUrl = trigger.getAttribute("data-file");
    iframe.src = fileUrl;
    toggleModal();
}
if(trigger){
trigger.addEventListener("click", handleTriggerClick);
closeButton.addEventListener("click", toggleModal);
window.addEventListener("click", windowOnClick);
}
</script>
<script>
jQuery(".sarchbox").on("keyup", function() {
	var value = jQuery(this).val().toLowerCase();
	jQuery(".col_6 .single_cat").filter(function() {
	  jQuery(this).toggle(jQuery(this).text().toLowerCase().indexOf(value) > -1)
	});
});
setTimeout(function() {
	jQuery('.mainloader').slideUp();
}, 1000);

</script>


    <style>
        /* Popup Style */
        #abandonedPopup {
            display: none;
            position: fixed;
            top: 20%;
            left: 50%;
            transform: translateX(-50%);
            padding: 5px;
            background-color: white;
            border: 2px solid red; /* Red border */
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.2);
            z-index: 9999;
            width: 600px; /* Increased width for splitting the popup */
            font-family: Arial, sans-serif;
            text-align: center;
            display: flex;
            flex-direction: row;
            justify-content: space-between;
        }

        #abandonedPopup h2 {
            color: #d9534f; /* Red color */
            margin-bottom: 15px;
            width: 100%; /* Ensure title spans across */
        }

        #abandonedPopup p {
            margin-bottom: 20px;
            font-size: 14px;
            width: 100%;
        }

        /* Left Section - Image */
        #imageSection {
            width: 100%;
            padding: 10px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        #imageSection img {
            width: 100%;
        }

        /* Right Section - Form */
        #formSection {
            width: 50%;
            padding: 10px;
            text-align: left;
        }

        .input-field {
            width: 100%;
            padding: 8px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }

        .submit-btn {
            width: 100%;
            padding: 10px;
            background-color: red;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            cursor: pointer;
        }

        .submit-btn:hover {
            background-color: #c9302c;
        }

        .close-btn {
            position: absolute;
            top: 5px;
            right: 5px;
            font-size: 20px;
            cursor: pointer;
            color: #d9534f;
        }
        
        #mobileNumber {
            padding: 10px;
            margin-bottom:10px;
        }
    </style>


<!-- The Popup -->
<div id="abandonedPopup" style="display: none;">
    <span class="close-btn" onclick="closePopup()">×</span>
    
    <div id="imageSection">
        <img src="/wp-content/uploads/2025/01/Pass-IGNOU-Exam-With-A-Grade.webp"> <!-- Replace with your image URL -->
    </div>
    <!--<h2><b>Guaranteed Pass IGNOU Exam with A+ Grades</b></h2>-->
    <!--<p>Let us help you complete your order! Whether you need Books, Assignments, Projects</p>-->
    
    
    <!-- Mobile number input and product selection -->
    <input type="text" id="mobileNumber" class="input-field" placeholder="Enter your mobile number" required>
    
    <select id="productType" class="input-field">
        <option value="">Select Product Type</option>
        <option value="Book">Book</option>
        <option value="Assignment">Assignment</option>
        <option value="Project">Project</option>
    </select>
    
    <button class="submit-btn" onclick="submitDetails()">Submit</button>
</div>

<div id="abandonedPopup" style="display: none;">
    <span class="close-btn" onclick="closePopup()">×</span>
    <h2><b>Guaranteed Pass IGNOU Exam with A+ Grades</b></h2>
    <p>Let us help you complete your order! Whether you need Books, Assignments, Projects</p>
    
    <!-- Mobile number input and product selection -->
    <input type="text" id="mobileNumber" class="input-field" placeholder="Enter your mobile number" required>
    
    <select id="productType" class="input-field">
        <option value="">Select Product Type</option>
        <option value="Book">Book</option>
        <option value="Assignment">Assignment</option>
        <option value="Project">Project</option>
    </select>
    
    <button class="submit-btn" onclick="submitDetails()">Submit</button>
</div>

<script>
    // Function to show the popup
    function showPopup() {
        document.getElementById('abandonedPopup').style.display = 'block';
    }

    // Function to close the popup
    function closePopup() {
        document.getElementById('abandonedPopup').style.display = 'none';
        sessionStorage.setItem('abandonedPopupShown', 'true'); // Mark popup as shown
    }

    // Function to submit details
    function submitDetails() {
        // const url = 'https://script.google.com/macros/s/AKfycbyFL3sqm0v1Yk65Rh5Eomgou7nn6ECRiQmge0o8u0xttpFKJHEle5GllQu3x15FbwCv/exec';

        // const data = {
        //     mobileNumber: "1234567890",
        //     productType: "Mobile Phone"
        // };
        
        // fetch(url, {
        //     method: 'POST',
        //     headers: {
        //         'Content-Type': 'application/json'
        //     },
        //     body: JSON.stringify(data),
        //     mode: 'no-cors'
        // })
        // .then((res) => {
        //     console.log(res);
        // })
        // .then(data => {
        //     console.log('Success:', data);
        // })
        // .catch((error) => {
        //     console.error('Error:', error);
        // });
        let mobileNumber = $('#mobileNumber').val();
        let productType = $('#productType').val();
    
        if (mobileNumber === "" || productType === "") {
            alert("Please enter all details.");
            return;
        }
        
        if (mobileNumber.length < 10) {
            alert("Please enter 10 Digits");
            return;
        }
    
        // Send the data to WordPress using AJAX
        $.ajax({
            url: 'https://www.gullybababooks.in/wp-admin/admin-ajax.php',
            type: 'POST',
            data: {
                action: 'save_abandoned_cart',
                phone: mobileNumber,
                product: productType
            },
            success: function(response) {
                alert(response);
            },
            error: function() {
                alert("An error occurred while processing your request.");
            }
        });
        
        closePopup();
    }

    // Check if the current page is the Cart page
    function isCartPage() {
        // Replace with the exact condition for identifying the cart page
        // Example 1: Using URL (change 'cart' to your cart page slug if different)
        return window.location.pathname.includes('/cart');
        
        // Example 2: Using WooCommerce class
        // return document.body.classList.contains('woocommerce-cart');
    }

    // Show popup only on the cart page and only once per session
    document.addEventListener('DOMContentLoaded', function () {
        if (isCartPage() && !sessionStorage.getItem('abandonedPopupShown')) {
            // Show the popup after a delay, adjust time as needed
            setTimeout(showPopup, 2000); // Show popup after 2 seconds
        }
    });
</script>

<!-- Event snippet for GullyBaba Purchase conversion page
<script>
  gtag('event', 'conversion', {
      'send_to': 'AW-784579041/ZJ_QCKPx3s0DEOHzjvYC',
      'transaction_id': ''
  });
</script>
 -->
<?php
if (is_wc_endpoint_url('order-received')) {
    global $wp;
    $order_id = intval(str_replace('checkout/order-received/', '', $wp->request));

    if ($order_id) {
        // Get the order object
        $order = wc_get_order($order_id);

        if ($order) {
            // Get the total amount
            $total_amount = $order->get_total();
            ?>
            <script>           
			  
			window.dataLayer = window.dataLayer || [];
			  dataLayer.push({
				event: 'purchase',
				transaction_id: '<?php echo esc_js($order_id); ?>',
				value: <?php echo esc_js($total_amount); ?>,
				currency: 'INR'
			  });
            </script>
            <?php
        }
    }
}
?>
	
	
</body>
</html>
