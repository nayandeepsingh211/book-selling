<!DOCTYPE html>
<html <?php language_attributes(); ?>>

<head>

	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta charset="<?php bloginfo('charset'); ?>" />
	<?php
	elegant_description();
	elegant_keywords();
	elegant_canonical();

	/**
	 * Fires in the head, before {@see wp_head()} is called. This action can be used to
	 * insert elements into the beginning of the head before any styles or scripts.
	 *
	 * @since 1.0
	 */
	do_action('et_head_meta');

	$template_directory_uri = get_template_directory_uri();

	?>
	

	<link rel="pingback" href="<?php bloginfo('pingback_url'); ?>" />

	<script type="text/javascript">
		document.documentElement.className = 'js';
	</script>

	<?php wp_head(); ?>
	<style>
		:root {
			--red:#ed1c24;
		}
		
	</style>
	<link rel="preload" href="https://fonts.gstatic.com/s/poppins/v20/pxiEyp8kv8JHgFVrJJfecg.woff2" as="font" type="font/woff2" crossorigin>
	<link rel="preload" href="https://fonts.gstatic.com/s/poppins/v20/pxiByp8kv8JHgFVrLCz7Z1xlFQ.woff2" as="font" type="font/woff2" crossorigin>
	<link rel="preload" href="https://fonts.gstatic.com/s/poppins/v20/pxiByp8kv8JHgFVrLGT9Z1xlFQ.woff2" as="font" type="font/woff2" crossorigin>
	<link rel="preload" href="<?=site_url();?>/wp-content/themes/Gullybaba/core/admin/fonts/modules/all/modules.ttf" as="font" type="font/ttf" crossorigin>
	<link rel="preload" href="https://fonts.gstatic.com/s/poppins/v20/pxiByp8kv8JHgFVrLEj6Z1xlFQ.woff2" as="font" type="font/woff2" crossorigin>
	<link rel="preload" href="<?=site_url();?>/wp-content/themes/Gullybaba/core/admin/fonts/fontawesome/fa-brands-400.woff2" as="font" type="font/woff2" crossorigin>
	<?php if(is_front_page()){?>
	<meta name="keywords" content="ignou help book,ignou solved assignment,ignou project,ignou study materials">
	<?php }?>
	<style>
.category-listing .products.columns-4 li.hide{display:none !important;}#loadMore{color:green;cursor:pointer}#loadMore:hover{color:#000}.et_fixed_nav.et_show_nav #page-container{padding-top:0!important}.et_fixed_nav #main-header{position:relative!important}.et_header_style_left .logo_container{width:auto!important}:root :where(a:where(:not(.wp-element-button))){text-decoration:none!important}
	<?php
		if(@$_GET["et_fb"]=='1') {
			echo '
				body #bestselling-products ul.products li.product.item, #bestselling-assignments ul.products li.product.item {
					max-width: 17% !important;
					flex: 0 0 17%;
				}
				.mainloader{
					display:none;
				}
			';
		}	
		if (!isset($_GET['et_fb']) || $_GET['et_fb'] != '1') {
				echo ' /*body,html {
		 				overflow: hidden;
		  				height: 100%;
					}*/
		';
		}
			
	?>
	</style>
    
</head>

<?php
$current_user = wp_get_current_user();
$email = $current_user->user_email; 
$phone = get_user_meta($current_user->ID, 'billing_phone', true);
?>


<div class="insert-instruction" style="max-width:50%">
    <div class="pa-instructionsHeader-1-2-1927">

    </div>
    <div class="pa-bodyText-1-2-1942">
        <p class="notranslate"></p></div></div>
        <div class="R-codeSnippetContainer-1-2-1961 code-snippet" role="region" translate="no">
    
    <script>;
         window.uetq = window.uetq || []; window.uetq.push('set', { 'pid': { em: '<?php echo $email ?>', ph: '<?php echo $phone ?>', }});
    </script>

</div>

<meta name="google-site-verification" content="f790nJKl74Dq0IJkVCzusE3qjxa7tgLOxuj7UnrfP6k" />

<body <?php body_class(); ?>>
	<?php 
		if(is_front_page()) {
	?>
	<!--<div class="mainloader">
		<div>
			<div><img src="<?=site_url();?>/wp-content/uploads/2024/12/loader.webp" alt="loader" width="150"></div>
			<div>Welcome to Gullybaba</div>
		</div>
		
	</div>-->
	<?php }?>
	
	<?php
	wp_body_open();

	$product_tour_enabled = et_builder_is_product_tour_enabled();
	$page_container_style = $product_tour_enabled ? ' style="padding-top: 0px;"' : ''; ?>
	<div id="page-container" <?php echo et_core_intentionally_unescaped($page_container_style, 'fixed_string'); ?>>
		<?php
		if ($product_tour_enabled || is_page_template('page-template-blank.php')) {
			return;
		}

		$et_secondary_nav_items = et_divi_get_top_nav_items();

		$et_phone_number = $et_secondary_nav_items->phone_number;

		$et_email = $et_secondary_nav_items->email;

		$et_contact_info_defined = $et_secondary_nav_items->contact_info_defined;

		$show_header_social_icons = $et_secondary_nav_items->show_header_social_icons;

		$et_secondary_nav = $et_secondary_nav_items->secondary_nav;

		$et_top_info_defined = $et_secondary_nav_items->top_info_defined;

		$et_slide_header = 'slide' === et_get_option('header_style', 'left') || 'fullscreen' === et_get_option('header_style', 'left') ? true : false;

		$show_search_icon = (false !== et_get_option('show_search_icon', true) && !$et_slide_header) || is_customize_preview();
		?>

		<?php if ($et_top_info_defined && !$et_slide_header || is_customize_preview()) : ?>
			<?php ob_start(); ?>
			<div id="top-header" <?php echo $et_top_info_defined ? '' : 'style="display: none;"'; ?>>
				<div class="container clearfix">

					<?php if ($et_contact_info_defined) : ?>

						<div id="et-info">
							<?php if (!empty($et_phone_number = et_get_option('phone_number'))) : ?>
								<span id="et-info-phone"><?php echo et_core_esc_previously(et_sanitize_html_input_text(strval($et_phone_number))); ?></span>
							<?php endif; ?>

							<?php if (!empty($et_email = et_get_option('header_email'))) : ?>
								<a href="<?php echo esc_attr('mailto:' . $et_email); ?>"><span id="et-info-email"><?php echo esc_html($et_email); ?></span></a>
							<?php endif; ?>

							<?php
							if (true === $show_header_social_icons) {
								get_template_part('includes/social_icons', 'header');
							} ?>
						</div>

					<?php endif; // true === $et_contact_info_defined 
					?>

					<div id="et-secondary-menu">
						<?php
						if (!$et_contact_info_defined && true === $show_header_social_icons) {
							get_template_part('includes/social_icons', 'header');
						} else if ($et_contact_info_defined && true === $show_header_social_icons) {
							ob_start();

							get_template_part('includes/social_icons', 'header');

							$duplicate_social_icons = ob_get_contents();

							ob_end_clean();

							printf(
								'<div class="et_duplicate_social_icons">
								%1$s
							</div>',
								et_core_esc_previously($duplicate_social_icons)
							);
						}

						if ('' !== $et_secondary_nav) {
							echo et_core_esc_wp($et_secondary_nav);
						}

						et_show_cart_total();
						?>
					</div>

				</div>
			</div>
			<?php
			$top_header = ob_get_clean();

			/**
			 * Filters the HTML output for the top header.
			 *
			 * @since 3.10
			 *
			 * @param string $top_header
			 */
			echo et_core_intentionally_unescaped(apply_filters('et_html_top_header', $top_header), 'html');
			?>
		<?php endif; // true ==== $et_top_info_defined 
		?>

		<?php if ($et_slide_header || is_customize_preview()) : ?>
			<?php ob_start(); ?>
			<div class="et_slide_in_menu_container">
				<?php if ('fullscreen' === et_get_option('header_style', 'left') || is_customize_preview()) { ?>
					<span class="mobile_menu_bar et_toggle_fullscreen_menu"></span>
				<?php } ?>

				<?php
				if ($et_contact_info_defined || true === $show_header_social_icons || false !== et_get_option('show_search_icon', true) || class_exists('woocommerce') || is_customize_preview()) { ?>
					<div class="et_slide_menu_top">

						<?php if ('fullscreen' === et_get_option('header_style', 'left')) { ?>
							<div class="et_pb_top_menu_inner">
							<?php } ?>
						<?php }

					if (true === $show_header_social_icons) {
						get_template_part('includes/social_icons', 'header');
					}

					et_show_cart_total();
						?>
						<?php if (false !== et_get_option('show_search_icon', true) || is_customize_preview()) : ?>
							<?php if ('fullscreen' !== et_get_option('header_style', 'left')) { ?>
								<div class="clear"></div>
							<?php } ?>
							<form role="search" method="get" class="et-search-form" action="<?php echo esc_url(home_url('/')); ?>">
								<?php
								printf(
									'<input type="search" class="et-search-field" placeholder="%1$s" value="%2$s" name="s" title="%3$s" />',
									esc_attr__('Search &hellip;', 'Divi'),
									get_search_query(),
									esc_attr__('Search for:', 'Divi')
								);

								/**
								 * Fires inside the search form element, just before its closing tag.
								 *
								 * @since ??
								 */
								do_action('et_search_form_fields');
								?>
								<button type="submit" id="searchsubmit_header"></button>
							</form>
						<?php endif; // true === et_get_option( 'show_search_icon', false ) 
						?>

						<?php if ($et_contact_info_defined) : ?>

							<div id="et-info">
								<?php if (!empty($et_phone_number = et_get_option('phone_number'))) : ?>
									<span id="et-info-phone"><?php echo et_core_esc_previously(et_sanitize_html_input_text(strval($et_phone_number))); ?></span>
								<?php endif; ?>

								<?php if (!empty($et_email = et_get_option('header_email'))) : ?>
									<a href="<?php echo esc_attr('mailto:' . $et_email); ?>"><span id="et-info-email"><?php echo esc_html($et_email); ?></span></a>
								<?php endif; ?>
							</div>

						<?php endif; // true === $et_contact_info_defined 
						?>
						<?php if ($et_contact_info_defined || true === $show_header_social_icons || false !== et_get_option('show_search_icon', true) || class_exists('woocommerce') || is_customize_preview()) { ?>
							<?php if ('fullscreen' === et_get_option('header_style', 'left')) { ?>
							</div>
						<?php } ?>

					</div>
				<?php } ?>

				<div class="et_pb_fullscreen_nav_container">
					<?php
					$slide_nav = '';
					$slide_menu_class = 'et_mobile_menu';

					$slide_nav = wp_nav_menu(array('theme_location' => 'primary-menu', 'container' => '', 'fallback_cb' => '', 'echo' => false, 'items_wrap' => '%3$s'));
					$slide_nav .= wp_nav_menu(array('theme_location' => 'secondary-menu', 'container' => '', 'fallback_cb' => '', 'echo' => false, 'items_wrap' => '%3$s'));
					?>

					<ul id="mobile_menu_slide" class="<?php echo esc_attr($slide_menu_class); ?>">

						<?php
						if ('' === $slide_nav) :
						?>
							<?php if ('on' === et_get_option('divi_home_link')) { ?>
								<li <?php if (is_home()) echo ('class="current_page_item"'); ?>><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Home', 'Divi'); ?></a></li>
							<?php }; ?>

							<?php show_page_menu($slide_menu_class, false, false); ?>
							<?php show_categories_menu($slide_menu_class, false); ?>
						<?php
						else :
							echo et_core_esc_wp($slide_nav);
						endif;
						?>

					</ul>
				</div>
			</div>
			<?php
			$slide_header = ob_get_clean();

			/**
			 * Filters the HTML output for the slide header.
			 *
			 * @since 3.10
			 *
			 * @param string $top_header
			 */
			echo et_core_intentionally_unescaped(apply_filters('et_html_slide_header', $slide_header), 'html');
			?>
		<?php endif; // true ==== $et_slide_header 
		?>

		<?php ob_start(); ?>
		<div class="top_bar">
				<div class="container clearfix">
					<div class="top_bar_text">
<!-- 						<marquee behavior="alternate" scrollamount="5" onmouseover="this.stop();" onmouseout="restartMarquee(this);"> -->
						<?php dynamic_sidebar('header-top-bar-content');?>
<!-- 						</marquee> -->
					</div>
				</div>
			</div>
		<header id="main-header" data-height-onload="<?php echo esc_attr(et_get_option('menu_height', '66')); ?>" style='top:0px !important;'>
			
			<div class="container clearfix et_menu_container">
				<?php
				$logo = ($user_logo = et_get_option('divi_logo')) && !empty($user_logo)
					? $user_logo
					: $template_directory_uri . '/images/logo.svg';

				// Get logo image size based on attachment URL.
				$logo_size   = et_get_attachment_size_by_url($logo);
				$logo_width  = (!empty($logo_size) && is_numeric($logo_size[0]))
					? $logo_size[0]
					: '93'; // 93 is the width of the default logo.
				$logo_height = (!empty($logo_size) && is_numeric($logo_size[1]))
					? $logo_size[1]
					: '43'; // 43 is the height of the default logo.

				ob_start();
				?>
				<div class="logo_container">
					<div class="mobile_toggle_menus"><span class="et-pb-icon">a</span></div>
<!-- 					<span class="logo_helper"></span> -->
					<a href="<?php echo esc_url(home_url('/')); ?>">
						<img src="<?php echo esc_attr($logo); ?>" width="<?php echo esc_attr($logo_width); ?>" height="<?php echo esc_attr($logo_height); ?>" alt="<?php echo esc_attr(get_bloginfo('name')); ?>" id="logo" data-height-percentage="<?php echo esc_attr(et_get_option('logo_height', '54')); ?>" />
					</a>
				</div>
				<?php
				$logo_container = ob_get_clean();

				/**
				 * Filters the HTML output for the logo container.
				 *
				 * @since 3.10
				 *
				 * @param string $logo_container
				 */
				echo et_core_intentionally_unescaped(apply_filters('et_html_logo_container', $logo_container), 'html');
				?>
				<div id="et-top-navigation" data-height="<?php echo esc_attr(et_get_option('menu_height', '66')); ?>" data-fixed-height="<?php echo esc_attr(et_get_option('minimized_menu_height', '40')); ?>">
					<?php if (!$et_slide_header || is_customize_preview()) : ?>
						<nav id="top-menu-nav">
							<?php
							$menuClass = 'nav';
							if ('on' === et_get_option('divi_disable_toptier')) $menuClass .= ' et_disable_top_tier';
							$primaryNav = '';

							$primaryNav = wp_nav_menu(array('theme_location' => 'primary-menu', 'container' => '', 'fallback_cb' => '', 'menu_class' => $menuClass, 'menu_id' => 'top-menu', 'echo' => false));
							if (empty($primaryNav)) :
							?>
								<ul id="top-menu" class="<?php echo esc_attr($menuClass); ?>">
									<?php if ('on' === et_get_option('divi_home_link')) { ?>
										<li <?php if (is_home()) echo ('class="current_page_item"'); ?>><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Home', 'Divi'); ?></a></li>
									<?php }; ?>

									<?php show_page_menu($menuClass, false, false); ?>
									<?php show_categories_menu($menuClass, false); ?>
								</ul>
							<?php
							else :
								echo et_core_esc_wp($primaryNav);
							endif;
							?>
						</nav>
					<?php endif; ?>
					
					<?php
// 					if (!$et_top_info_defined && (!$et_slide_header || is_customize_preview())) {
// 						et_show_cart_total(array(
// 							'no_text' => true,
// 						));
// 					}
					?>
					<div class="advancesearchpro">
						<a href="<?=site_url();?>/search-product/" class="advancesearchproicon"><div class="ma_icon"><span class="et-pb-icon">U</span></div></a>
						
					</div>
					
					
					
					<div class="my-profile">
						<a href="<?=site_url();?>/my-account/" class="myaccounts">
							<div class="ma_icon"><img src="<?=site_url();?>/wp-content/uploads/2024/03/user.svg" alt="user" width="22" class="userimg"></div> 
							<div class="carttext">
								<?php if ( is_user_logged_in() ) {?>
									<small>Welcome</small> 
									<span><?php $current_user = wp_get_current_user(); echo $current_user->first_name;?></span>
								<?php }else{?>
									<small>My Account</small> 
									<span>Sign In</span>
								<?php }?>
							</div>
							
						</a>
					</div>
					<?php if (!is_cart() && !is_checkout()) { ?>
					<div class="help">
						<div class="cartdata">
							<div>
								<div class="mycart">
									<span class="cartcount">0</span>
									<img src="<?=site_url();?>/wp-content/uploads/2024/04/cart.svg" alt="user" width="22" class="userimg">
								</div>
							</div>
							<div class="carttext"><small>My Cart</small> <span class="carttotal">0.00</span></div>
						</div>						
					</div>
					<?php }?>
					
					<?php if ($et_slide_header || is_customize_preview()) : ?>
						<span class="mobile_menu_bar et_pb_header_toggle et_toggle_<?php echo esc_attr(et_get_option('header_style', 'left')); ?>_menu"></span>
					<?php endif; ?>

					<?php if ($show_search_icon) : ?>
						<div id="et_top_search">
							<span id="et_search_icon"></span>
						</div>
					<?php endif; ?>

					<?php

					/**
					 * Fires at the end of the 'et-top-navigation' element, just before its closing tag.
					 *
					 * @since 1.0
					 */
					do_action('et_header_top');

					?>
				</div> <!-- #et-top-navigation -->
			</div> <!-- .container -->
			<?php if ($show_search_icon) : ?>
				<div class="et_search_outer">
					<div class="container et_search_form_container">
						<form role="search" method="get" class="et-search-form" action="<?php echo esc_url(home_url('/')); ?>">
							<?php
							printf(
								'<input type="search" class="et-search-field" placeholder="%1$s" value="%2$s" name="s" title="%3$s" />',
								esc_attr__('Search &hellip;', 'Divi'),
								get_search_query(),
								esc_attr__('Search for:', 'Divi')
							);

							/**
							 * Fires inside the search form element, just before its closing tag.
							 *
							 * @since ??
							 */
							do_action('et_search_form_fields');
							?>
						</form>
						<span class="et_close_search_field"></span>
					</div>
				</div>
			<?php endif; ?>
		</header> <!-- #main-header -->
		<?php
		$main_header = ob_get_clean();

		/**
		 * Filters the HTML output for the main header.
		 *
		 * @since 3.10
		 *
		 * @param string $main_header
		 */
		echo et_core_intentionally_unescaped(apply_filters('et_html_main_header', $main_header), 'html');
		?>
		
		<!-- Mobile Menu Custom -->
		<?php
// 		if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
// 			$ip = $_SERVER['HTTP_CLIENT_IP'];
// 		} elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
// 			$ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
// 		} else {
// 			$ip = $_SERVER['REMOTE_ADDR'];
// 		}

// 		if ($ip == '103.212.146.234') {?>
			<div class="mobile-menu-custom">
				<div class="close_menu"><span class="et-pb-icon">M</span></div>
				<div class="user_meta_data">
					
					<a href="<?=site_url();?>/my-account/" class="user_login_details">
						<div><img src="<?=site_url();?>/wp-content/uploads/2024/09/15329351.webp" alt="User"></div>
						<div>
							<div class="user_desc_custom"><?php  if(is_user_logged_in()){$current_user = wp_get_current_user();echo 'Welcome <small>'.$current_user->first_name.'</small>';}else{echo 'Hi there! <small>Login/Sign Up</small>';}?></div>
						</div>
					</a>
<!-- 					<div class="user_arrow"><span class="et-pb-icon">5</span></div>					 -->
				</div>
				<div class="menu_listiing">
					<ul id="mobile_menus" class="et_mobile_menus">
						<?php echo wp_nav_menu(array('theme_location' => 'primary-menu', 'container' => '', 'fallback_cb' => '', 'echo' => false, 'items_wrap' => '%3$s')); ?>	
						<?php  if(is_user_logged_in()){$logout_url = wp_logout_url(site_url());?>
							<li class="menu-item menu-item-type-post_type menu-item-object-page menu-item-has-children"><a href="javascript:void(0);">My Accounts<span class="toggle-icons"></span></a>
						<ul class="sub-menu">
							<li class="menu-item menu-item-type-taxonomy menu-item-object-category"><a href="<?=site_url();?>/my-account/orders/">My Orders</a></li>
							<li class="menu-item menu-item-type-taxonomy menu-item-object-category"><a href="<?=site_url();?>/my-account/downloads/">Downloads</a></li>
							<li class="menu-item menu-item-type-taxonomy menu-item-object-category"><a href="<?=site_url();?>/my-account/edit-address/">Addresses</a></li>
							<li class="menu-item menu-item-type-taxonomy menu-item-object-category"><a href="<?=site_url();?>/my-account/edit-account/">Edit Account</a></li>
							<li class="menu-item menu-item-type-taxonomy menu-item-object-category"><a href="<?=$logout_url;?>">Log out</a></li>
						</ul>
						</li>
						<?php }?>
					</ul>
				</div>
				<div class="user_meta_data">
					<a class="user_login_details" href="tel:9991112299">
						<div><img src="<?=site_url();?>/wp-content/uploads/2024/09/3771518.webp" alt="Call"></div>
						<div>
							<div class="user_desc_custom">Facing any issue?<small>+91 - 999 111 2299</small></div>
						</div>
					</a>
					<div class="user_arrow"><a class="user_login_details" href="tel:9991112299"><span class="et-pb-icon">5</span></a></div>					
				</div>
				<div class="user_meta_data">
					<a href="https://api.whatsapp.com/send/?phone=919991112299&text=Hi Gullybaba Team" class="user_login_details">
						<div><img src="<?=site_url();?>/wp-content/uploads/2024/09/2504957.webp" alt="WhatsApp"></div>
						<div>
							<div class="user_desc_custom">Order on WhatsApp<small>+91 - 999 111 2299</small></div>
						</div>
					</a>
					<div class="user_arrow"><a href="https://api.whatsapp.com/send/?phone=919350849407&text=Hi Gullybaba Team" class="user_login_details"><span class="et-pb-icon">5</span></a></div>					
				</div>
			</div>
		<?php //}?>
		
		<div id="et-main-area">
			<div class="mobile_cart_user_help">
				<div class="mob-cart">
				<a href="<?=site_url();?>/cart/" class="et-cart-info">
					<span class="cartcount itm-carts"><?php echo WC()->cart->get_cart_contents_count(); ?></span> Items
				</a>
				<?php
// 						if (!$et_top_info_defined && (!$et_slide_header || is_customize_preview())) {
// 							et_show_cart_total(array(
// 								'no_text' => false,
// 							));
// 						}
						?>
				</div>

				<div class="my-profile">
					<a href="<?=site_url();?>/my-account/"><img src="<?=site_url();?>/wp-content/uploads/2024/03/user.svg" alt="user" class="userimg"><?php if ( is_user_logged_in() ) {$current_user = wp_get_current_user(); echo $current_user->first_name;} else{echo 'Account';}?></a>
				</div>

				<div class="help">
					<?php if ( is_user_logged_in() ) {$logout_url = wp_logout_url(site_url());?>
						<a href="<?=$logout_url;?>"><img src="<?=site_url();?>/wp-content/uploads/2024/09/logout-2-svgrepo-com-1.svg" alt="logout"> Logout</a>
					<?php }else{?>
					<a href="<?=site_url();?>/faq/"><img src="<?=site_url();?>/wp-content/uploads/2024/03/help.svg" alt="Help"> Help?</a>
					<?php }?>
				</div>

			</div>
	<?php if (pathinfo( get_page_template(), PATHINFO_FILENAME ) != 'search-product'){ ?>
		<div class="search_box <?php if ( !is_product_category() ) {echo 'searchfixed'; } ?>">
			<div class="container">
				<form method="post" class="search_list" action="#">
    <div class="search_text">Super Sale is Live – Shop Now</div>
	<div class="prod-type">
<!-- 		<div class="arrows"><input type="text" name="txtpname" class="txtpname"><div id="selected-value"></div></div> -->
        	<div class="arrows">
            <select name="type" class="txtpname buytype custom_select" required>
                <option value="0" selected disabled>I want to buy ?</option>
                <?php
                $args = array(
					'taxonomy'   => 'product_cat',
					'parent'     => 0,
					'hide_empty' => true,
					'orderby'    => 'name', // Default order
					'order'      => 'ASC',
					'exclude'      => array(30, 1089, 42),
				);

				$categories = get_categories($args);

				if (!empty($categories)) {
					// Custom sorting function
					usort($categories, function($a, $b) {
						$order_a = get_field('order', 'product_cat_' . $a->term_id);
						$order_b = get_field('order', 'product_cat_' . $b->term_id);

						// If the order field is not set, default to 0
						$order_a = ($order_a === null) ? 0 : (int)$order_a;
						$order_b = ($order_b === null) ? 0 : (int)$order_b;

						// Compare the order field
						if ($order_a == $order_b) {
							return 0;
						}

						return ($order_a < $order_b) ? -1 : 1;
					});

					// Display the sorted categories
					foreach ($categories as $category) {
						if($category->name=='IGNOU Help Books') {
							$cnames = 'IGNOU Books';
						}
						elseif($category->name=='IGNOU Solved Assignments') {
							$cnames = 'IGNOU Assignments';
						}
						elseif($category->name=='Projects') {
							$cnames = 'IGNOU Projects';
						}
						else {
							$cnames = 'Combo Pack';
						}
						echo '<option value="' . $category->term_id . '">' . $cnames . '</option>';
					}
				} else {
					echo '<option value="0">Not Category Found.</option>';
				}

			?>
            </select>
        </div>
    </div>
	<div class="degree-type">
        <div class="arrows">
            <select name="degree" class="buydegree custom_select" required>
                <option value="0" selected disabled>Select Degree</option>
                
            </select>
        </div>
    </div>					
<!--     <div>
        <div class="arrows">
            <select name="subject" class="buysubject custom_select" required>
                <option value="0" selected disabled>Select Subject</option>
            </select>
        </div>
    </div> -->
	<div class="code-type">
        <div class="arrows slt-code">
            <select name="code" class="buycode" required>
                <option value="0" selected disabled>Select Code</option>
            </select>
        </div>
    </div>
    
    <div>
        <input type="submit" name="submit" value="Search">
    </div>
</form>

				</div>
			</div>
			<?php } ?>
			
		</div>
			<?php
			/**
			 * Fires after the header, before the main content is output.
			 *
			 * @since 3.10
			 */
			do_action('et_before_main_content');
