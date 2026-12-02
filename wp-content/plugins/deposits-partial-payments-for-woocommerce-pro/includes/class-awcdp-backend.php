<?php
if (!defined('ABSPATH')){
  exit;
}
use Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController;
// use Automattic\WooCommerce\Utilities\OrderUtil;    

class AWCDP_Backend
{
    /**
     * @var    object
     * @access  private
     * @since    1.0.0
    */
    private static $_instance = null;

    /**
     * The version number.
     * @var     string
     * @access  public
     * @since   1.0.0
    */
    public $_version;

    /**
     * The token.
     * @var     string
     * @access  public
     * @since   1.0.0
    */
    public $_token;

    /**
     * The main plugin file.
     * @var     string
     * @access  public
     * @since   1.0.0
    */
    public $file;

    /**
     * The main plugin directory.
     * @var     string
     * @access  public
     * @since   1.0.0
    */
    public $dir;

    /**
     * The plugin assets directory.
     * @var     string
     * @access  public
     * @since   1.0.0
    */
    public $assets_dir;

    /**
     * Suffix for Javascripts.
     * @var     string
     * @access  public
     * @since   1.0.0
    */
    public $script_suffix;

    /**
     * The plugin assets URL.
     * @var     string
     * @access  public
     * @since   1.0.0
    */
    public $assets_url;
    public $hook_suffix = array();

    /**
     * Constructor function.
     * @access  public
     * @return  void
     * @since   1.0.0
    */
    public function __construct( $file = '', $version = '1.0.0' )
    {
        $this->_version = $version;
        $this->_token = AWCDP_TOKEN;
        $this->file = $file;
        $this->dir = dirname( $this->file );
        $this->assets_dir = trailingslashit( $this->dir ) . 'assets';
        $this->assets_url = esc_url( trailingslashit( plugins_url( '/assets/', $this->file ) ) );
        $this->script_suffix = defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ? '' : '.min';

        if ($this->check_woocommerce_active()) {
        //reg activation hook
        register_activation_hook( $this->file, array( $this, 'install' ) );
        register_deactivation_hook( $this->file, array($this, 'awcdp_plugin_deactivated'));
        //reg admin menu
        add_action( 'admin_menu', array( $this, 'register_root_page' ) );
        //enqueue scripts & styles
        add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ), 10, 1 );
        add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_styles' ), 10, 1 );
        add_action('admin_head', array( $this, 'awcdp_custom_styles') );

        $plugin = plugin_basename($this->file);
        //add action links to link to link list display on the plugins page
        add_filter( "plugin_action_links_$plugin", array( $this, 'add_settings_link' ) );

        add_action('admin_notices', array($this, 'admin_notices'));
        $updater = new AWCDP_Updater ( AWCDP_STORE_URL, AWCDP_FILE, array(
              'version' => AWCDP_VERSION, // current version number
              'license' => get_option('awcdp_license_key'), // license key (used get_option above to retrieve from DB)
              'item_id' => AWCDP_ITEM_ID, // id of this product in EDD
              'author' => 'Acowebs', // author of this plugin
              'url' => home_url()
          )
        );


        // add_action('woocommerce_product_write_panel_tabs', array($this, 'awcdp_tab_panel_tabs'));
        add_filter( 'woocommerce_product_data_tabs', array($this, 'awcdp_custom_product_tab'), 10, 1 );
        add_action('woocommerce_product_data_panels', array($this, 'awcdp_tab_data_panels'));

        /*  order */
        add_filter( 'admin_body_class', array( $this, 'awcdp_admin_body_class') );
        add_action('admin_footer', array($this, 'awcdp_remove_statuses_deposit'));
        add_action('woocommerce_admin_order_totals_after_total', array($this, 'awcdp_admin_order_totals_after_total'));

        add_action('add_meta_boxes', array($this, 'awcdp_partial_payments_metabox'), 31, 2);
        add_action('wp_ajax_awcdp_reload_payments_metabox', array($this, 'ajax_partial_payments_summary'), 10);
        add_action('woocommerce_ajax_add_order_item_meta', array($this, 'awcdp_add_order_item_meta'), 10, 2);
        add_action('woocommerce_order_after_calculate_totals', array($this, 'awcdp_recalculate_totals'), 10, 2);

        
        add_filter('woocommerce_order_actions', array($this, 'awcdp_order_actions'));
        // add_filter('woocommerce_resend_order_emails_available', array($this, 'awcdp_resend_order_emails_available'));
        add_filter('wpo_wcpdf_resend_order_emails_available', array($this, 'awcdp_resend_order_emails_available'));
        add_action('woocommerce_order_action_awcdp_payment_reminder', array($this, 'awcdpcustomer_payment_reminder'));

        add_action('woocommerce_process_product_meta', array($this, 'awcdp_process_product_meta'));

        $awcdp_as = get_option('awcdp_advanced_settings');
        if( isset($awcdp_as['show_deposit_order_column']) && $awcdp_as['show_deposit_order_column'] == 'yes'){
          // if ( class_exists('OrderUtil') && OrderUtil::custom_orders_table_usage_is_enabled() ) {
            add_filter('manage_woocommerce_page_wc-orders_columns',array($this,'awcdp_add_deposit_column'));
            add_action( 'manage_woocommerce_page_wc-orders_custom_column', array($this,'awcdp_populate_deposit_column'), 10, 2);
          // } else {
            add_filter('manage_edit-shop_order_columns',array($this,'awcdp_add_deposit_column'));
            add_action( 'manage_shop_order_posts_custom_column', array($this,'awcdp_populate_deposit_column'), 10, 2);
          // }
        }


        add_action('woocommerce_product_after_variable_attributes', array($this, 'awcdp_variation_deposit'), 10, 3);
        add_action('woocommerce_save_product_variation', array($this, 'awcdp_save_variation_deposit'), 10, 2);

        add_filter( 'bulk_actions-woocommerce_page_wc-orders', array($this, 'awcdp_bulk_actions_edit_order'), 20, 1 );
        add_filter( 'handle_bulk_actions-woocommerce_page_wc-orders', array($this, 'awcdp_handle_bulk_action_edit_shop_order'), 10, 3 );
		
        add_filter( 'bulk_actions-edit-shop_order', array($this, 'awcdp_bulk_actions_edit_order'), 20, 1 );
        add_filter( 'handle_bulk_actions-edit-shop_order', array($this, 'awcdp_handle_bulk_action_edit_shop_order'), 10, 3 );
        add_action( 'admin_notices', array($this, 'awcdp_bulk_actions_edit_order_notice') );

        add_action('woocommerce_process_shop_order_meta', array($this, 'update_deposit_datepicker'));

        add_action('woocommerce_order_item_add_action_buttons', array($this, 'awcdp_button_recalculate_deposit'));
        add_action('wp_ajax_awcdp_recalculate_form', array($this, 'awcdp_recalculate_form'));
		    add_action('wp_ajax_awcdp_deposits_recalculate_deposit', array($this, 'recalculate_deposit'));
		

      }

    }

    /**
     *
     *
     * Ensures only one instance of AWCDP is loaded or can be loaded.
     *
     * @return Main AWCDP instance
     * @see WordPress_Plugin_Template()
     * @since 1.0.0
     * @static
    */
    public static function instance($file = '', $version = '1.0.0')
    {
        if (is_null(self::$_instance)) {
            self::$_instance = new self($file, $version);
        }
        return self::$_instance;
    }

    public function check_woocommerce_active() {
      if (in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
        return true;
      }
      if (is_multisite()) {
        $plugins = get_site_option('active_sitewide_plugins');
        if (isset($plugins['woocommerce/woocommerce.php'])){
          return true;
        }
      }
      return false;
    }

    /**
     * Creating admin pages
     */
    public function register_root_page()
    {

        $this->hook_suffix[] = add_menu_page( esc_html__('Deposits For WooCommerce', 'deposits-partial-payments-for-woocommerce'), esc_html__('Deposits', 'deposits-partial-payments-for-woocommerce'), 'manage_woocommerce', AWCDP_TOKEN.'_admin_ui', array($this, 'admin_ui'), esc_url($this->assets_url) . '/images/icon.png', 25);
        $this->hook_suffix[] = add_submenu_page( AWCDP_TOKEN.'_admin_ui', __('Payment plans', 'deposits-partial-payments-for-woocommerce'), __('Payment plans', 'deposits-partial-payments-for-woocommerce'), 'manage_woocommerce', AWCDP_TOKEN.'_payment_plans', array($this, 'admin_ui_payment_plans'));


    }

    /**
     * Calling view function for admin page components
    */
    public function admin_ui()
    {
        AWCDP_Backend::view('admin-root', []);
    }

    public function admin_ui_payment_plans()
    {
        AWCDP_Backend::view('admin-plans', []);
    }

    /**
     * Adding new link(Configure) in plugin listing page section
    */
    public function add_settings_link($links)
    {
        $settings = '<a href="' . admin_url( 'admin.php?page='.AWCDP_TOKEN.'_admin_ui#/' ) . '">' . esc_html__( 'Settings', 'deposits-partial-payments-for-woocommerce' ) . '</a>';
        array_push( $links, $settings );
        return $links;
    }

    /**
     * Including View templates
    */
    static function view( $view, $data = array() )
    {
        //extract( $data );
        include( plugin_dir_path(__FILE__) . 'views/' . $view . '.php' );
    }


    function awcdp_admin_body_class( $classes ) {
      $current_screen = get_current_screen();
      if( $current_screen->id == 'edit-awcdp_payment' ){
        return "$classes post-type-shop_order";
      } else {
  		    return $classes;
  	  }
    }


    /**
     * Load admin CSS.
     * @access  public
     * @return  void
     * @since   1.0.0
     */
    public function admin_enqueue_styles($hook = '')
    {

      $currentScreen = get_current_screen();
      $screenID = $currentScreen->id; //
      if (strpos($screenID, 'awcdp_') !== false) {

        wp_register_style($this->_token . '-admin', esc_url($this->assets_url) . 'css/backend.css', array(), $this->_version);
        wp_enqueue_style($this->_token . '-admin');

      }

    }

    /**
     * Load admin Javascript.
     * @access  public
     * @return  void
     * @since   1.0.0
    */
    public function admin_enqueue_scripts($hook = '')
    { 
        if (!isset($this->hook_suffix) || empty($this->hook_suffix)) {
            return;
        }

        $screen = get_current_screen();

        wp_enqueue_script('jquery');

        $payment_gateways = WC()->payment_gateways->payment_gateways();
        $payment_gateway_options = array();
        foreach ( $payment_gateways as $gateway ) {
          $payment_gateway_options[ $gateway->id ] = $gateway->get_title();
        }
        $payment_gateway_options = array_map(function ($k, $v) {
            return array( 'id' => $k, 'name'  => $v );
        }, array_keys($payment_gateway_options), $payment_gateway_options);

        $payment_plans = $this->awcdp_get_all_plans();
        $payment_plans = array_map(function ($k, $v) {
            return array( 'id' => $k, 'name'  => $v );
        }, array_keys($payment_plans), $payment_plans);

        $wp_roles = new WP_Roles();
        $user_roles = array_map(function ($v) {
            return $v['name'];
        }, $wp_roles->roles);

        // Categories
        // $WooCategories = get_terms('product_cat', ['taxonomy' => 'product_cat', 'hide_empty' => false, 'fields' => 'id=>name']);
        // $WooCategories = array_map(function ($k, $v) {
        //     return array( 'id' => "$k", 'name'  => $v );
        // }, array_keys($WooCategories), $WooCategories);

        if ( in_array( $screen->id, $this->hook_suffix ) ) {
            if ( !wp_script_is( 'wp-i18n', 'registered' ) ) {
                wp_register_script( 'wp-i18n', esc_url( $this->assets_url ) . 'js/i18n.min.js', array('jquery'), $this->_version, true );
            }
            wp_enqueue_script( $this->_token . '-backend', esc_url( $this->assets_url ) . 'js/backend.js', array('wp-i18n'), $this->_version, true );

            wp_localize_script( $this->_token . '-backend', 'awcdp_object', array(
                    'api_nonce' => wp_create_nonce('wp_rest'),
                    'root' => rest_url('awcdp/v1/'),
                    'text_domain' => 'deposits-partial-payments-for-woocommerce',
                    'assets_url' => $this->assets_url,
                    'security' => wp_create_nonce('awcdp-deposits-partial-payments-refresh'),
                    'payment_gateways' => (array)$payment_gateway_options,
                    'payment_plans' => (array)$payment_plans,
                    'user_roles' => (array)$user_roles,
                    // 'category_list' => (array)$WooCategories,
                    'emails_url' => admin_url('admin.php?page=wc-settings&tab=email'),
                )
            );

			wp_set_script_translations($this->_token . '-backend', 'deposits-partial-payments-for-woocommerce' );
        }
		
		
					
			$is_order_editor = false;

        if (function_exists('get_current_screen')) {
          $screen = get_current_screen();
          if ($screen){
            $is_order_editor = ($screen->id === 'shop_order' || $screen->id === 'woocommerce_page_wc-orders');
          }
        } 
        if ($is_order_editor) { 
          wp_enqueue_script( $this->_token . '-backend-orders', esc_url( $this->assets_url ) . 'js/awcdp-order.js', array('wp-i18n'), $this->_version, true );
        }
			
		
		
    }

    function awcdp_custom_styles(){
      echo '<style>
    li.awcdp_deposits_tab a:before {
      content: "\e01e" !important;
      font-family: woocommerce !important;
    }
    body.body-awcdp-details .awcdp_head_title{ display: none; }
    body.body-awcdp-details .awcdp_add_button{ display: none; }
    body.body-awcdp-listing .awcdp_back_button{ display: none; }

    .wc-orders-list-table-awcdp_payment .column-order_number a.order-preview { display: none; }
	
	.awcdp-hidden { display: none !important; }
  </style>';
    }

    function awcdp_remove_statuses_deposit(){

      $current_screen = get_current_screen();
      if( $current_screen->id == 'awcdp_payment' || $current_screen->id == 'woocommerce_page_wc-orders--awcdp_payment'){
        ?>
        <script>
            jQuery(document).ready(function ($) {
                jQuery('select#order_status').find('option[value="wc-partially-paid"]').remove();
                jQuery('select#order_status').find('option[value="wc-processing"]').remove();
            })
        </script>
        <?php
      }
      if( $current_screen->id == 'product' ){
        ?>
        <script>
        jQuery('#_awcdp_deposit_type').change(function () {
            if (jQuery(this).val() == 'payment_plan') {
                jQuery('._awcdp_deposits_payment_plans_field').removeClass('hidden');
                jQuery('._awcdp_deposits_deposit_amount_field ').addClass('hidden');
            } else {
                jQuery('._awcdp_deposits_payment_plans_field').addClass('hidden');
                jQuery('._awcdp_deposits_deposit_amount_field ').removeClass('hidden');
            }
        });

        jQuery('#woocommerce-product-data').on('woocommerce_variations_loaded', load_deposit_variation);
        jQuery('#variable_product_options').on('woocommerce_variations_added', load_deposit_variation);

        function load_deposit_variation(){

          var update_plan = function (loop, amount_type) {
            if (jQuery('#_awcdp_deposits_override_product_settings' + loop).is(':checked')) {
              if (amount_type == 'payment_plan') {
                jQuery('._awcdp_deposits_variation_plans' + loop + '_field').removeClass('hidden');
                jQuery('._awcdp_deposits_variation_amount' + loop + '_field ').addClass('hidden');
              } else {
                jQuery('._awcdp_deposits_variation_plans' + loop + '_field').addClass('hidden');
                jQuery('._awcdp_deposits_variation_amount' + loop + '_field ').removeClass('hidden');
              }
            }
          };

          jQuery('.awcdp_deposits_override_product_settings').change(function () {
            var loop = jQuery(this).data('loop');
            if (jQuery(this).is(':checked')) {
              jQuery('.awcdp_deposits_field' + loop).removeClass('hidden');
              jQuery(this).parent().parent().find('.awcdp_deposits_varitaion_amount_type').trigger('change');
            } else {
              jQuery('.awcdp_deposits_field' + loop).addClass('hidden');
            }
          });

          jQuery('.awcdp_deposits_override_product_settings').trigger('change');

          jQuery('.awcdp_deposits_varitaion_amount_type').change(function () {
            var loop = jQuery(this).data('loop');
            update_plan(loop, jQuery(this).val());
          });

          jQuery('.awcdp_deposits_varitaion_amount_type').trigger('change');

        }


        jQuery("#_awcdp_deposits_payment_plans").on("select2:select", function (evt) {
          var element = evt.params.data.element;
          var $element = jQuery(element);
          $element.detach();
          jQuery(this).append($element);
          jQuery(this).trigger("change");
        });
        </script>
        <?php
      }

    }

    function awcdp_get_all_plans(){

        $plans = array();
        $args = array(
          'post_status' => array( 'publish'),
          'post_type' => AWCDP_PLAN_TYPE,
          'posts_per_page' => -1,
          'fields' => 'ids',
          // 'order' => 'ASC',
        );
        $the_query = new WP_Query($args);
        if( $the_query && $the_query->posts ){
  				foreach($the_query->posts as $plan) {
            $plans[$plan] = get_the_title( $plan );
          }
        }
        return $plans;
    }

    function awcdp_custom_product_tab($default_tabs){
      $default_tabs['awcdp_deposits'] = array(
          'label'   =>  __( 'Deposits', 'deposits-partial-payments-for-woocommerce' ),
          'target'  =>  'awcdp_deposits_tab_data',
          'priority' => 90,
          'class'   => array('awcdp_deposits_tab')
      );
      return $default_tabs;
    }

    function awcdp_tab_panel_tabs(){
      ?>
        <li class="awcdp_deposits_tab"><a href="#awcdp_deposits_tab_data"><span><?php esc_html_e('Deposits', 'deposits-partial-payments-for-woocommerce'); ?></span></a></li>
      <?php
    }

    function awcdp_tab_data_panels(){

      $awcdp_gs = get_option('awcdp_general_settings');
      if( isset($awcdp_gs['enable_deposits']) && $awcdp_gs['enable_deposits'] == 1){

        if( $this->awcdp_checkout_mode() ){
          ?>
          <div id="awcdp_deposits_tab_data" class="panel woocommerce_options_panel">
            <div class="options_group" style="padding: 20px;" >
              <h3><?php echo esc_html__('Checkout Mode Enabled ', 'deposits-partial-payments-for-woocommerce'); ?></h3>
            </div>
          </div>
          <?php
        } else {
		    global $post;
        $product = wc_get_product( $post->ID );
        if($product){

          $plans = $this->awcdp_get_all_plans();

          $display_plan_field = $product->get_meta('_awcdp_deposit_type') == 'payment_plan' ? '' : 'hidden';
          $display_amount_field = $display_plan_field == 'hidden' ? '' : 'hidden';
        ?>
        <div id="awcdp_deposits_tab_data" class="panel woocommerce_options_panel">
            <div class="options_group">
                <p class="form-field">
                    <?php
                    woocommerce_wp_select(array(
                      'id' => '_awcdp_deposit_enabled',
                      'label' => esc_html__('Enable Deposit ', 'deposits-partial-payments-for-woocommerce'),
                      'options' => array(
                        'yes' => esc_html__('Yes', 'deposits-partial-payments-for-woocommerce'),
                        'no' => esc_html__('No', 'deposits-partial-payments-for-woocommerce'),
                      ),
                      'description' => esc_html__('Allow customers to pay a deposit for this product.', 'deposits-partial-payments-for-woocommerce'),
                      'desc_tip' => true,
                    ));

                    woocommerce_wp_checkbox(array(
                      'id' => '_awcdp_deposit_force_deposit',
                      'label' => esc_html__('Force deposit', 'deposits-partial-payments-for-woocommerce'),
                      'description' => esc_html__('If you enable this, the customer will not be allowed to make a full payment.', 'deposits-partial-payments-for-woocommerce'),
                      'desc_tip' => true
                    ));

                    woocommerce_wp_select(array(
                      'id' => '_awcdp_deposit_type',
                      'label' => esc_html__('Deposit type', 'deposits-partial-payments-for-woocommerce'),
                      'options' => array(
                        '' => esc_html__('Select', 'deposits-partial-payments-for-woocommerce'),
                        'fixed' => esc_html__('Fixed', 'deposits-partial-payments-for-woocommerce'),
                        'percent' => esc_html__('Percentage', 'deposits-partial-payments-for-woocommerce'),
                        'payment_plan' => __('Payment plan', 'deposits-partial-payments-for-woocommerce')
                      )
                    ));

                    woocommerce_wp_text_input(array(
                      'id' => '_awcdp_deposits_deposit_amount',
                      'label' => esc_html__('Deposit Amount', 'deposits-partial-payments-for-woocommerce'),
                      'description' => esc_html__('The amount of deposit needed. Do not include currency or percent symbols.', 'deposits-partial-payments-for-woocommerce'),
                      'desc_tip' => true,
                      'type' => 'number',
                      'wrapper_class' => $display_amount_field,
                      'custom_attributes' => array(
                          'min' => '0.0',
                          'step' => '0.01'
                      )
                    ));

                    $plans_new = $this->SortByKeyList($plans,$product->get_meta('_awcdp_deposits_payment_plans'));

                    woocommerce_wp_select(array(
                      'id' => "_awcdp_deposits_payment_plans",
                      'name' => "_awcdp_deposits_payment_plans[]",
                      'label' => __('Payment plan(s)', 'deposits-partial-payments-for-woocommerce'),
                      'value' => $product->get_meta('_awcdp_deposits_payment_plans'),
                      // 'options' => $plans,
                      'options' => $plans_new,
                      'style' => 'width:50%;',
                      'class' => 'wc-enhanced-select ',
                      'wrapper_class' => $display_plan_field,
                      'custom_attributes' => array(
                          'multiple' => 'multiple'
                      )
                    ));
                    ?>
                </p>
            </div>
        </div>
        <?php
        }
      }
      } else {
        ?>
        <div id="awcdp_deposits_tab_data" class="panel woocommerce_options_panel">
          <div class="options_group" style="padding: 20px;" >
            <h3><?php echo esc_html__('Deposit Disabled ', 'deposits-partial-payments-for-woocommerce'); ?></h3>
            <p style="padding-left: 0px;" >Please enable the deposit option from our <a href="<?php echo admin_url('admin.php?page=awcdp_admin_ui#/'); ?>" target="_blank" >settings</a> page.</p>
          </div>
        </div>
        <?php
      }
    }

    public function sortByKeyList($items,$seq){
        $ret=array();
        if(empty($items) || empty($seq)) return $items;
        foreach($seq as $key){$ret[$key]=$items[$key];}

        $diff = array_diff_key($items,$ret);
        $ret = $ret+$diff;
        return $ret;
    }

    function awcdp_variation_deposit( $loop, $variation_data, $variation ){

      if( !$this->awcdp_checkout_mode() ){

      $prod_variation = wc_get_product($variation->ID);
      $display = $prod_variation->get_meta('_awcdp_deposits_override_product_settings', true) == 'yes' ? '' : 'hidden';
      ?>
      <p class="form-field form-row form-row-full">
      <hr/>
      <strong><span><?php echo esc_html__('Deposit settings', 'deposits-partial-payments-for-woocommerce'); ?></span></strong>
      </p>
      <?php

        woocommerce_wp_checkbox(array(
          'id' => "_awcdp_deposits_override_product_settings{$loop}",
          'class' => 'checkbox awcdp_deposits_override_product_settings',
          'name' => "_awcdp_deposits_override_product_settings[{$loop}]",
          'value' => $prod_variation->get_meta('_awcdp_deposits_override_product_settings', true),
          'wrapper_class' => 'form-row form-row-full',
          'custom_attributes' => array(
            'data-loop' => $loop,
          ),
          'style' => 'float:left;',
          'label' => esc_html__('Override product deposits settings', 'deposits-partial-payments-for-woocommerce'),
          'description' => esc_html__('This will override parent deposit settings', 'deposits-partial-payments-for-woocommerce'),
          'desc_tip' => true
        ));

        woocommerce_wp_select(array(
          'id' => "_awcdp_deposits_enable_deposit{$loop}",
          'name' => "_awcdp_deposits_enable_deposit[{$loop}]",
          'options' => array(
            'no' => esc_html__('No', 'deposits-partial-payments-for-woocommerce'),
            'yes' => esc_html__('Yes', 'deposits-partial-payments-for-woocommerce')
          ),
          'value' => $prod_variation->get_meta('_awcdp_deposits_enable_deposit', true),
          'class' => '',
          'wrapper_class' => "form-row form-row-first  awcdp_deposits_field{$loop} $display ",
          'label' => esc_html__('Enable deposit', 'deposits-partial-payments-for-woocommerce'),
          'description' => esc_html__('', 'deposits-partial-payments-for-woocommerce'),
          'desc_tip' => false
        ));

        woocommerce_wp_select(array(
          'id' => "_awcdp_deposits_force_deposit{$loop}",
          'name' => "_awcdp_deposits_force_deposit[{$loop}]",
          'options' => array(
            'no' => esc_html__('No', 'deposits-partial-payments-for-woocommerce'),
            'yes' => esc_html__('Yes', 'deposits-partial-payments-for-woocommerce')
          ),
          'value' => $prod_variation->get_meta('_awcdp_deposits_force_deposit', true),
          'class' => '',
          'wrapper_class' => " form-row form-row-last  awcdp_deposits_field{$loop} $display ",
          'label' => esc_html__('Force deposit', 'deposits-partial-payments-for-woocommerce'),
          'description' => esc_html__('', 'deposits-partial-payments-for-woocommerce'),
          'desc_tip' => false
        ));

        woocommerce_wp_select(array(
          'id' => "_awcdp_deposits_amount_type{$loop}",
          'name' => "_awcdp_deposits_amount_type[{$loop}]",
          'value' => $prod_variation->get_meta('_awcdp_deposits_amount_type', true),
          'class' => 'awcdp_deposits_varitaion_amount_type',
          'custom_attributes' => array(
            'data-loop' => $loop,
          ),
          'wrapper_class' => "form-row form-row-first awcdp_deposits_field{$loop} $display ",
          'label' => esc_html__('Deposit type', 'deposits-partial-payments-for-woocommerce'),
          'options' => array(
            'fixed' => esc_html__('Fixed', 'deposits-partial-payments-for-woocommerce'),
            'percent' => esc_html__('Percentage', 'deposits-partial-payments-for-woocommerce'),
            'payment_plan' => __('Payment plan', 'deposits-partial-payments-for-woocommerce')
          )
        ));

        $plans = $this->awcdp_get_all_plans();

        woocommerce_wp_select(array(
          'id' => "_awcdp_deposits_variation_plans{$loop}",
          'name' => "_awcdp_deposits_variation_plans[{$loop}][]",
          'label' => esc_html__('Payment plan', 'deposits-partial-payments-for-woocommerce'),
          'description' => esc_html__('', 'deposits-partial-payments-for-woocommerce'),
          'value' => $prod_variation->get_meta('_awcdp_deposits_variation_plans'),
          'wrapper_class' => "form-row form-row-last awcdp_deposits_field{$loop}",
          'class' => "wc-enhanced-select",
          'options' => $plans,
          'desc_tip' => false,
          'style' => 'width:100%;',
          'custom_attributes' => array(
            'multiple' => 'multiple'
          )
        ));

        woocommerce_wp_text_input(array(
          'id' => "_awcdp_deposits_variation_amount{$loop}",
          'name' => "_awcdp_deposits_variation_amount[{$loop}]",
          'value' => $prod_variation->get_meta('_awcdp_deposits_variation_amount', true),
          'wrapper_class' => " form-row form-row-last  awcdp_deposits_field{$loop} $display ",
          'label' => esc_html__('Deposit Amount', 'deposits-partial-payments-for-woocommerce'),
          //'description' => wp_kses(__('', 'deposits-partial-payments-for-woocommerce'), array('br' => array())),
          'type' => 'number',
          'desc_tip' => true,
          'custom_attributes' => array(
            'min' => '0.0',
            'step' => '0.01'
          )
        ));
      }
    }

    function awcdp_save_variation_deposit($variation_id, $i){

      $variation = wc_get_product($variation_id);
      $override = isset($_POST['_awcdp_deposits_override_product_settings'][$i]) ? 'yes' : 'no';
      $enable = (isset($_POST['_awcdp_deposits_enable_deposit'][$i]) && ($_POST['_awcdp_deposits_enable_deposit'][$i] == 'yes') )? 'yes' : 'no';
      $force = (isset($_POST['_awcdp_deposits_force_deposit'][$i]) && ($_POST['_awcdp_deposits_force_deposit'][$i] == 'yes') )? 'yes' : 'no';
      $type = isset($_POST['_awcdp_deposits_amount_type'][$i]) ? $_POST['_awcdp_deposits_amount_type'][$i] : 'fixed';
      $amount = isset($_POST['_awcdp_deposits_variation_amount'][$i]) &&
      is_numeric($_POST['_awcdp_deposits_variation_amount'][$i]) ? floatval($_POST['_awcdp_deposits_variation_amount'][$i]) : 0.0;
      $payment_plan = isset($_POST['_awcdp_deposits_variation_plans'][$i]) ? $_POST['_awcdp_deposits_variation_plans'][$i] : array();

      $variation->update_meta_data("_awcdp_deposits_override_product_settings", $override);
      $variation->update_meta_data("_awcdp_deposits_enable_deposit", $enable);
      $variation->update_meta_data("_awcdp_deposits_force_deposit", $force);
      $variation->update_meta_data("_awcdp_deposits_amount_type", $type);
      $variation->update_meta_data("_awcdp_deposits_variation_amount", $amount);
      $variation->update_meta_data('_awcdp_deposits_variation_plans', $payment_plan);
      $variation->save();
    }

    
    function awcdp_bulk_actions_edit_order( $actions ){
      $actions['acowebs_payment_reminder'] = __( 'Acowebs Payment Reminder', 'deposits-partial-payments-for-woocommerce' );
      return $actions;
    }

    function awcdp_handle_bulk_action_edit_shop_order( $redirect_to, $action, $post_ids ) {
      if ( $action !== 'acowebs_payment_reminder' ){
          return $redirect_to; 
        }
      
      $processed_ids = array();
  
      foreach ( $post_ids as $post_id ) {
        $order = wc_get_order( $post_id );
        $this->awcdpcustomer_payment_reminder($order);
        $processed_ids[] = $post_id;
      }
  
      return $redirect_to = add_query_arg( array(
          'payment_reminder' => '1',
          'processed_count' => count( $processed_ids ),
          'processed_ids' => implode( ',', $processed_ids ),
      ), $redirect_to );
    }

    function awcdp_bulk_actions_edit_order_notice(){
      if ( empty( $_REQUEST['payment_reminder'] ) ) { return;  }

      $count = intval( $_REQUEST['processed_count'] );

      printf( '<div id="message" class="updated fade"><p>' .
          _n( 'Processed %s Order reminder.',
          'Processed %s Orders reminder.',
          $count,
          'payment_reminder'
      ) . '</p></div>', $count );

    }


    function awcdp_order_actions($emails_available){

      // global $post;
      // $order = wc_get_order($post->ID);
      $order = wc_get_order(get_the_id());

      if ($order){
        if ($order->get_type() != AWCDP_POST_TYPE){
          $has_deposit = $order->get_meta('_awcdp_deposits_order_has_deposit', true);
          if ($has_deposit == 'yes') {
            $emails_available['awcdp_payment_reminder'] = esc_html__('Email Partial Payment Reminder', 'deposits-partial-payments-for-woocommerce');
          }
        }
      }
      return $emails_available;
    }

    function awcdp_resend_order_emails_available($emails_available){
      $emails_available[] = 'awcdp_partial_paid';
      $emails_available[] = 'awcdp_payment_reminder';
      return $emails_available;
    }

    function awcdpcustomer_payment_reminder($order){
      do_action('woocommerce_before_resend_order_emails', $order, 'second_payment_reminder');
      // Send reminder email
      do_action('awcdp_deposits_partial_payment_reminder_email', $order->get_id());
      // Note the event.
      $order->add_order_note(esc_html__('Partial Payment reminder email manually sent to customer.', 'deposits-partial-payments-for-woocommerce'), false, true);
      do_action('woocommerce_after_resend_order_email', $order, 'second_payment_reminder');
    }


    function awcdp_process_product_meta($post_id){

        $product = wc_get_product($post_id);
        $product_type = $product->get_type();

        $enable = isset($_POST['_awcdp_deposit_enabled']) ? sanitize_text_field($_POST['_awcdp_deposit_enabled']) : 'no';
        $forced = isset($_POST['_awcdp_deposit_force_deposit']) ? 'yes' : 'no';
        $type = isset($_POST['_awcdp_deposit_type']) ? sanitize_text_field($_POST['_awcdp_deposit_type']) : '';
        $amount = isset($_POST['_awcdp_deposits_deposit_amount']) &&
        is_numeric($_POST['_awcdp_deposits_deposit_amount']) ? floatval(sanitize_text_field($_POST['_awcdp_deposits_deposit_amount'])) : '';
        $plans = isset($_POST['_awcdp_deposits_payment_plans']) ? $_POST['_awcdp_deposits_payment_plans'] : array();

        $product->update_meta_data(AWCDP_DEPOSITS_META_KEY, $enable);
        $product->update_meta_data(AWCDP_DEPOSITS_FORCE, $forced);
        $product->update_meta_data(AWCDP_DEPOSITS_TYPE, $type);
        $product->update_meta_data(AWCDP_DEPOSITS_AMOUNT, $amount);
        $product->update_meta_data(AWCDP_DEPOSITS_PLAN, $plans);
        $product->save();
    }


    function awcdp_admin_order_totals_after_total($order_id){
        $order = wc_get_order($order_id);
        if ($order->get_type() == AWCDP_POST_TYPE) {
          return;
        }
        $has_deposit = $order->get_meta('_awcdp_deposits_order_has_deposit', true);
        if ($has_deposit == 'yes') {
        $payments = $this->awcdp_get_order_partial_payments($order_id);
        $deposit = 0; $remaining = 0;
        
        if ($payments) {
          foreach ($payments as $payment) { 
            if ($payment->get_meta('_awcdp_deposits_payment_type', true) == 'deposit') {
              $deposit += $payment->get_total() - $payment->get_total_refunded();
            } else {
              $remaining += $payment->get_total() - $payment->get_total_refunded();
            }
          }
        }

        ?>
        <tr>
          <td class="label"><?php esc_html_e('Deposit', 'deposits-partial-payments-for-woocommerce'); ?> : </td>
          <td width="1%"></td>
          <td class="total paid"><?php echo wp_kses_post( wc_price($deposit, array('currency' => $order->get_currency()))); ?></td>
        </tr>
        <tr class="awcdp-remaining">
          <td class="label"><?php esc_html_e('Future Payments', 'deposits-partial-payments-for-woocommerce'); ?>:</td>
          <td width="1%"></td>
          <td class="total balance"><?php echo wp_kses_post( wc_price($remaining, array('currency' => $order->get_currency()))); ?></td>
        </tr>

        <?php
      }
    }

    function awcdp_get_order_partial_payments($order_id, $args = array(), $object = true){
      $orders = array();
      $parent = wc_get_order($order_id);
      $schedule = $parent->get_meta('_awcdp_deposits_payment_schedule', true);
        $default_args = array(
          'post_type' => AWCDP_POST_TYPE,
          'post_parent' => $order_id,
          'post_status' => 'any',
          'numberposts' => -1,
        );
        $args = ($args) ? wp_parse_args($args, $default_args) : $default_args;
        //$payments = get_posts($args);
        $payments = wc_get_orders($args);
        if ( $payments ) {
          foreach ( $payments as $payment) {
            if( $this->awcdp_Check_Id_Exists($schedule, $payment->get_id()) ){
            //$orders[] = ($object) ? wc_get_order($payment->ID) : $payment->ID;
            $orders[] = ($object) ? wc_get_order($payment->get_id()) : $payment->ID;
            }
          }
        } 
        return $orders;
    }

    function awcdp_Check_Id_Exists($array, $id) {
      foreach ($array as $item) {
        if (isset($item['id']) && $item['id'] == $id) {
          return true;
        }
      }
      return false;
    }

    function awcdp_partial_payments_metabox( $post_type, $post_or_order_object ){
      // global $post;
      // $order = wc_get_order($post->ID);

      $order = ( $post_or_order_object instanceof \WP_Post ) ? wc_get_order( $post_or_order_object->ID ) : wc_get_order( get_the_id() );

      $screen = wc_get_container()->get( CustomOrdersTableController::class )->custom_orders_table_usage_is_enabled() ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';
      $screen1 = wc_get_container()->get( CustomOrdersTableController::class )->custom_orders_table_usage_is_enabled() ? 'woocommerce_page_wc-orders--awcdp_payment' : AWCDP_POST_TYPE ;

      if ($order) {
        if ($order->get_type() == AWCDP_POST_TYPE) {
          add_meta_box(
            'awcdp_deposits_partial_payments',
            esc_html__('Partial Payments', 'deposits-partial-payments-for-woocommerce'),
            array($this, 'awcdp_original_order_details'),
            $screen1,  
            'side',
            'high'
          );

          $pay_type = $order->get_meta('_awcdp_deposits_payment_type', true);
          if( $pay_type != 'deposit' ){
            add_meta_box(
              'awcdp_deposits_partial_payments1',
              esc_html__('Partial Payment Due date', 'deposits-partial-payments-for-woocommerce'),
              array($this, 'awcdp_original_order_details_due'),
              $screen1,  
              'side',
              'high'
            );
          }

        } else {
          $has_deposit = $order->get_meta('_awcdp_deposits_order_has_deposit', true) == 'yes';
          if ($has_deposit || $order->is_editable()) {
            add_meta_box(
              'awcdp_deposits_partial_payments',
              esc_html__('Partial payment details', 'deposits-partial-payments-for-woocommerce'),
              array($this, 'partial_payments_summary'),
              $screen,
              'normal',
              'high'
            );
          }
        }
      }

    }


    function partial_payments_summary($post_or_order_object){

      // global $post;
      // $order = wc_get_order($post->ID);

      $order = ( $post_or_order_object instanceof WP_Post ) ? wc_get_order( $post_or_order_object->ID ) : wc_get_order( get_the_id() );
		  $post_or_order_object;

      $atts = array(
        'order' => $order,
      );
      $wsettings = new AWCDP_Deposits();
      echo $return_string = $wsettings->awcdp_get_template('admin/order-partial-payments.php', $atts );

    }

    function ajax_partial_payments_summary(){

      check_ajax_referer('awcdp-deposits-partial-payments-refresh', 'security');
      if (!current_user_can('edit_shop_orders')) {
        wp_die(-1);
      }
      $order_id = absint(sanitize_text_field($_POST['order_id']));
      $order = wc_get_order($order_id);
      if($order) {
        ob_start();
        $atts = array(
          'order' => $order,
        );
        $wsettings = new AWCDP_Deposits();
        echo $return_string = $wsettings->awcdp_get_template('admin/order-partial-payments.php', $atts );
        $html = ob_get_clean();
        wp_send_json_success(array('html' => $html));
      }
      wp_die();

    }

    function awcdp_original_order_details_due(){
      // global $post;
      //$order = wc_get_order($post->ID); 
      $order = wc_get_order( get_the_id() ); 
      if ($order){
        $parent = wc_get_order($order->get_parent_id());
        if ($parent){
          $payment_date = $order->get_meta('_awcdp_deposits_partial_payment_date', true);
          ?>
          <label for="deposit_datepicker">
            <?php esc_html_e('Due date : ', 'deposits-partial-payments-for-woocommerce') ?>
          </label>
          <input type="date" min="<?php echo date('Y-m-d'); ?>" id="deposit_datepicker" value="<?php echo is_numeric($payment_date) ? date('Y-m-d', $payment_date) : ''; ?>" name="awcdp_deposit_datepicker_date" />
          <?php
        }
      }
    }

    function update_deposit_datepicker( $post_id ){

      $partial_payment = wc_get_order($post_id);
      if (!$partial_payment || $partial_payment->get_type() !== AWCDP_POST_TYPE) {
        return;
      }

      $partial_payment_date = isset($_POST['awcdp_deposit_datepicker_date']) ? $_POST['awcdp_deposit_datepicker_date'] : '';
      $current_date = $partial_payment->get_meta('_awcdp_deposits_partial_payment_date', true);

      if (!empty($partial_payment_date) && intval($current_date) !== strtotime($partial_payment_date)) {
          $new_timestamp = strtotime($partial_payment_date);

          $parent = wc_get_order($partial_payment->get_parent_id());
          $payment_schedule = $parent->get_meta('_awcdp_deposits_payment_schedule', true);
          foreach ($payment_schedule as $key => $single_payment) {
              if ($partial_payment->get_id() == $single_payment['id']) {
                  $payment_schedule[$key]['timestamp'] = $new_timestamp;
                  $payment_schedule[$key]['type'] = 'partial_payment';
              }
          }

          $parent->update_meta_data('_awcdp_deposits_payment_schedule', $payment_schedule);
          $parent->save();

          $partial_payment->update_meta_data('_awcdp_deposits_partial_payment_date', $new_timestamp);
          $partial_payment->save();
      }


      /*
      $partial_order = wc_get_order($post_id);
      if (!$partial_order || $partial_order->get_type() !== AWCDP_POST_TYPE) {
        return;
      }

      $payment_date = isset($_POST['awcdp_deposit_datepicker_date']) ? $_POST['awcdp_deposit_datepicker_date'] : '';

      if (!empty($payment_date)) {
          $new_timestamp = strtotime($payment_date);
          $parent = wc_get_order($partial_order->get_parent_id());
          $payment_schedule = $parent->get_meta('_awcdp_deposits_payment_schedule', true);

          if (isset($payment_schedule[$new_timestamp])) {
            if ($payment_schedule[$new_timestamp]['id'] !== $partial_order->get_id()) {
              wp_die(sprintf(wp_kses(__('Error saving. A payment with this date already exist. <a href="%s"> Return </a>', 'deposits-partial-payments-for-woocommerce'),array('a' =>array('href'))), $partial_order->get_edit_order_url()));
            }
          } else {

              foreach ($payment_schedule as $key => $single_payment) {
                  if ($partial_order->get_id() == $single_payment['id']) {
                      $single_payment['timestamp'] = $new_timestamp;
                      $payment_schedule[$new_timestamp] = $single_payment;
                      unset($payment_schedule[$key]);
                  }
              }

              $timestamps = array();

              foreach (array_keys($payment_schedule) as $key => $node) {
                  $timestamps[$key] = $node;
              }

              $sorted_schedule = array();
              foreach ($timestamps as $timestamp) {
                  $sorted_schedule[$timestamp] = $payment_schedule[$timestamp];
              }

              $parent->update_meta_data('_awcdp_deposits_payment_schedule', $sorted_schedule);
              $parent->save();

              $partial_order->update_meta_data('_awcdp_deposits_partial_payment_date', $timestamp);
              $partial_order->save();
          }


      }
      */



    }

    function awcdp_original_order_details(){
      // global $post;
      //$order = wc_get_order($post->ID); 
      $order = wc_get_order( get_the_id() ); 
      if ($order){
        $parent = wc_get_order($order->get_parent_id());
        if ($parent){
          ?>
          <p><?php echo wp_kses_post( sprintf(__('This is a partial payment for order %s', 'deposits-partial-payments-for-woocommerce'), $parent->get_order_number()) ); ?></p>
          <a class="button btn" href="<?php echo esc_url($parent->get_edit_order_url()); ?> "> <?php esc_html_e('View', 'deposits-partial-payments-for-woocommerce'); ?> </a>
          <?php
        }
      }
    }

    function awcdp_add_order_item_meta($item_id, $item){

      $product = $item->get_product();
      $awcdp_gs = get_option('awcdp_general_settings');
      $default_checked = ( isset($awcdp_gs['default_selected']) ) ? $awcdp_gs['default_selected'] : 'deposit';

      if ( $default_checked != 'full' && !$this->awcdp_checkout_mode() ){

        $wfontend = new AWCDP_Front_End();
        $deposit_enabled = $wfontend->awcdp_deposits_enabled( $product->get_id() );

        if ( $deposit_enabled ) {
          $deposit = $this->awcdp_calculate_product_deposit($product);
          $price_include_tax = get_option('woocommerce_prices_include_tax');
          if ($price_include_tax == 'yes') {
            $amount = wc_get_price_including_tax($product);
          } else {
            $amount = wc_get_price_excluding_tax($product);
          }
          $deposit = $deposit * $item->get_quantity();
          $amount = $amount * $item->get_quantity();

          if ($deposit < $amount && $deposit > 0) {
            $deposit_meta['enable'] = 'yes';
            $deposit_meta['deposit'] = $deposit;
            $deposit_meta['remaining'] = $amount - $deposit;
            $deposit_meta['total'] = $amount;
            $item->add_meta_data('awcdp_deposit_meta', $deposit_meta, true);
            $item->save();
          }
        }
      }

    }

    function awcdp_calculate_product_deposit($product){

      $wfontend = new AWCDP_Front_End();
      $deposit_enabled = $wfontend->awcdp_deposits_enabled( $product->get_id() );
      $product_type = $product->get_type();
      if ($deposit_enabled) {

        $deposit = $wfontend->awcdp_get_deposit_amount($product->get_id());
        $type = $wfontend->awcdp_get_deposit_type($product->get_id());

        $price_include_tax = get_option('woocommerce_prices_include_tax');
        if ($price_include_tax == 'yes') {
          $amount = wc_get_price_including_tax($product);
        } else {
          $amount = wc_get_price_excluding_tax($product);
        }

        switch ($product_type) {
            case 'subscription' :
                if (class_exists('WC_Subscriptions_Product')) {
                  $amount = \WC_Subscriptions_Product::get_sign_up_fee($product);
                  if ($type == 'fixed') {
                  } else {
                    $deposit = $amount * ($deposit / 100.0);
                  }
                }
                break;
            case 'yith_bundle' :
                $amount = $product->price_per_item_tot;
                if ($type == 'fixed') {
                } else {
                    $deposit = $amount * ($deposit / 100.0);
                }
                break;
            case 'variable' :
                if ($type == 'fixed') {
                } else {
                  $deposit = $amount * ($deposit / 100.0);
                }
                break;
            default:
                if ($type != 'fixed') {
                  $deposit = $amount * ($deposit / 100.0);
                }
                break;
        }
        return floatval($deposit);
      }
    }

    function awcdp_recalculate_totals($and_taxes, $order){

      $schedule = $order->get_meta('_awcdp_deposits_payment_schedule', true);
       if (!empty($schedule) && is_array($schedule)) {
           $payment = null; $second_payment_order = null;
           $total = 0.0;
           $due_payments = array();
           $due_payments_total = 0.0;

           foreach ($schedule as $payment) {
             $payment_order = wc_get_order($payment['id']);
             if ($payment['type'] !== 'deposit' && $payment_order->get_status() !== 'completed') {
               $due_payments[] = $payment_order;
               $due_payments_total += floatval($payment_order->get_total());
             }
             $total += floatval($payment_order->get_total());
           }

           $difference = floatval($order->get_total()) - $total;
           if ($difference > 0 || $difference < 0) {
               $positive = $difference > 0;
               $difference = abs($difference);
               $diff_record = $difference;
               $count = 0;
               foreach ($due_payments as $key => $due_payment) {
                   $count++;
                   $percentage = floatval($due_payment->get_total()) / $due_payments_total * 100;
                   $amount = $difference / 100 * $percentage;
                   if (count($due_payments) === $count) {
                     $amount = $diff_record;
                   } else {
                     $diff_record -= $amount;
                   }
                   if ($positive) {
                     foreach ($due_payment->get_fees() as $item) {
                       $item->set_total(floatval($item->get_total()) + $amount);
                       $item->save();
                     }
                   } else {
                     foreach ($due_payment->get_fees() as $item) {
                       $item->set_total(floatval($item->get_total()) - $amount);
                       $item->save();
                     }
                   }
                   $due_payment->calculate_totals(false);
                   $due_payment->save();
               }
               $second_payment = $order->get_meta('_awcdp_deposits_second_payment', true);
               if ($positive) {
                 $second_payment += $difference;
               } else {
                 $second_payment -= $difference;
               }
               $order->update_meta_data('_awcdp_deposits_second_payment', wc_format_decimal(floatval($second_payment)));
               $order->save();
           }
       }

    }


    function awcdp_checkout_mode(){

      $awcdp_gs = get_option('awcdp_general_settings');
      $checkout_mode = ( isset($awcdp_gs['checkout_mode']) ) ? $awcdp_gs['checkout_mode'] : false;
      return $checkout_mode;

    }


    function awcdp_add_deposit_column($columns){
      $new_columns = array();
      $screen = get_current_screen(); 
      if($screen && $screen->id == 'edit-shop_order' && isset($_GET['post_status']) && $_GET['post_status'] == 'trash'){
        return $columns;
      }
      foreach($columns as $key => $column){
        if($key == 'order_total'){
          $new_columns['awcdp_deposits_column'] = esc_html__('Deposit','deposits-partial-payments-for-woocommerce');
        }
        $new_columns[$key] = $column;
      }
      return $new_columns;
    }

    function awcdp_populate_deposit_column($column, $post_or_order_object){
      if ( 'awcdp_deposits_column' == $column ) {

      $order   = ( $post_or_order_object instanceof WP_Post ) ? wc_get_order( $post_or_order_object->ID ) : $post_or_order_object;
		  $post_id = ( $order instanceof \WC_Order ) ? $order->get_id() : $post_or_order_object;
      $order = wc_get_order( $post_id );
        // global $post;
        // $order = wc_get_order($post->ID);
        if($order){
          $has_deposit = $order->get_meta( '_awcdp_deposits_order_has_deposit' , true );
          if($has_deposit == 'yes'){
            echo '<span class="button awcdp_has_deposit">'.esc_html__('Yes','deposits-partial-payments-for-woocommerce').'</span>';
          } else {
            echo '<span class="button awcdp_no_deposit">'.esc_html__('No','woocommerce').'</span>';
          }
        }
      }
    }


    /* ** */

    
    function awcdp_button_recalculate_deposit( $order ){

      if ( $order->is_editable() ){

        //add_thickbox();
        ?>

        <!-- <div id="awcdp-calculate-deposit" style="display:none;"></div> -->

        <button data-order-id="<?php echo $order->get_id(); ?>" id="awcdp-calculate-action" title="<?php esc_html_e( 'Recalculate Deposit', 'deposits-partial-payments-for-woocommerce' ); ?>" class="button button-primary"><?php esc_html_e( 'Recalculate Deposit', 'deposits-partial-payments-for-woocommerce' ); ?></button>	
        
        <?php  if ($order->get_meta('_awcdp_deposits_order_has_deposit', true) == 'yes') { ?>
        <button data-order-id="<?php echo $order->get_id(); ?>" id="awcdp-remove-deposit" class="awcdp_remove_deposit button1 button-primary"><?php esc_html_e('Remove Deposit ', 'deposits-partial-payments-for-woocommerce'); ?></button>
        <?php } ?>
          <script>  
            jQuery(document).ready(function ($) {
              'use strict';
              var request = false; 
              jQuery('#awcdp-calculate-action').on('click', function () {
                if (request !== false) return false;
                var order_id = jQuery(this).data('order-id');  
                jQuery('#woocommerce-order-items').block({
                    message: null,
                    overlayCSS: {
                        background: '#fff',
                        opacity: 0.6
                    }
                });
				        var btn = jQuery(this);	
                var data = {
                    action: 'awcdp_recalculate_form',
                    order_id: order_id
                };
                request = jQuery.ajax({
                  url: '<?php echo admin_url('admin-ajax.php'); ?>',
                  type: 'POST',
                  data: data,
                  beforeSend: function () {
                  },
                  success: function(response) {  
                    jQuery('#woocommerce-order-items').unblock();
                    if (response.success) {
                      delete window.wp.template.cache["awcdp-recalculate-deposit-modal"];
                      $('#tmpl-awcdp-recalculate-deposit-modal').html(response.data.html);
                      btn.WCBackboneModal({
                        template: 'awcdp-recalculate-deposit-modal',
                        events: {
                          'click .modal-close': 'closeButton',
                          'click .awcdp_recalculate_deposit_confirm': 'addButton',
                          'touchstart .awcdp_recalculate_deposit_confirm': 'addButton',
                        },
                      });
                      request = false;
                    } else {
                      alert(response.data);
                    }

                  }
                });
				        return false;
              })
            });

            jQuery('#awcdp-remove-deposit').on('click', function (e) {
              e.preventDefault(); 
              if (!window.confirm('Are you sure?')) { return; }
              var order_id = jQuery(this).data('order-id'); 
              let data = {
                  action: 'awcdp_deposits_recalculate_deposit',
                  order_id: order_id,
                  awcdp_remove_deposit_data: 'yes'
              };
              jQuery.ajax({
                  url: '<?php echo admin_url('admin-ajax.php'); ?>',
                  data: data,
                  type: 'POST',
                  success: function (response) {
                    location.reload();
                  }
              });

            });
          </script>
        <?php

      }

    }

      function awcdp_recalculate_form(){

        if (!current_user_can('edit_shop_orders')) {
            wp_die(-1);
        }
		    $order_id = absint($_POST['order_id']);
        $order = wc_get_order($order_id);
        if ($order) {
          if ($order->get_status() === 'draft' || $order->get_status() === 'auto-draft') {
            wp_send_json_error(esc_html__('Save order before calculating deposit.','deposits-partial-payments-for-woocommerce'));
            wp_die();
          }

          $atts = array(
                'order' => $order,
              );
          
          $wsettings = new AWCDP_Deposits();
          $return_string = $wsettings->awcdp_get_template('admin/order-recalculate-deposit-modal.php', $atts );
          wp_send_json_success(array('html' => $return_string));

        }
        wp_die();
		
      }

	function recalculate_deposit(){
	
        if (!current_user_can('edit_shop_orders')) { wp_die(-1); }

        $order_id = isset($_POST['order_id']) && !empty($_POST['order_id']) ? sanitize_text_field($_POST['order_id']) : false;

        if (!$order_id) {
            wp_send_json_error();
            wp_die();
        }

        if (isset($_POST['awcdp_remove_deposit_data']) && $_POST['awcdp_remove_deposit_data'] === 'yes') {
          $order = wc_get_order($order_id);
          $this->order_remove_deposit_data($order);
          wp_send_json_success();
          wp_die();
        }

        $order = wc_get_order($order_id);
        $items = $order->get_items();
        if (empty($items)) {
            wp_send_json_error();
            wp_die();
        }
		
        $recalculated_deposit = 0.0;
        $deposit_enabled = true;
        if (isset($_POST['order_items'])) {
            $form_data = $_POST['order_items'];
            if($this->awcdp_checkout_mode()) {
                $deposit_amount = $form_data['awcdp_deposit_amount_checkout_mode'];
                $amount_type = $form_data['awcdp_deposit_amount_type_checkout_mode'];
                $subtotal = $order->get_subtotal();
                if ($subtotal > 0) {
                    if ($amount_type == 'fixed') {
						$recalculated_deposit = floatval($deposit_amount);
                    } elseif ($amount_type === 'percentage') {
                        $recalculated_deposit += floatval(($subtotal * $deposit_amount) / 100);
                    } else {
                        $selected_plan = $form_data['awcdp_deposits_payment_plan_checkout_mode'];
                        $deposit_percentage = get_post_meta( $selected_plan, 'deposit_percentage', true );
                        $recalculated_deposit = ($order->get_subtotal() * $deposit_percentage) / 100;
                        $total_percentage = floatval($deposit_percentage);
                        $plan_lines = get_post_meta( $selected_plan, 'payment_details', true );
                        // $plan_lines = json_decode($plan_lines, true);
                        if (empty($plan_lines)) { return; }
                        foreach ($plan_lines as $plan_id => $plan_detail) {
                            $total_percentage += floatval($plan_detail['percentage']);
                        }
                        if ($total_percentage != 100) {
                            foreach ($order->get_items() as $order_item) {
                                $price = $order_item->get_subtotal('edit') / 100 * $total_percentage;
                                $order_item->set_subtotal($price);
                                $order_item->set_total($price);
                                $order_item->save();
                            }
                            $order->calculate_totals();
                        }
                    }
                }
            } else { 
                foreach ($order->get_items() as $order_item) {
					          $order_item->delete_meta_data('awcdp_deposit_meta');
                    if (isset($form_data['awcdp_deposits_deposit_enabled_'. $order_item->get_id()]) && $form_data['awcdp_deposits_deposit_enabled_'. $order_item->get_id()] == 'yes') {
                        $item_amount = $form_data['awcdp_deposits_deposit_amount_'. $order_item->get_id()];
                        $item_amount_type = $form_data['awcdp_deposits_deposit_amount_type_'. $order_item->get_id()];
                        $schedule = array();
                        if ($item_amount_type == 'payment_plan') {
                           $selected_plan = $form_data['awcdp_deposits_payment_plan_'. $order_item->get_id()]; 
						                $plan_lines = get_post_meta( $selected_plan, 'payment_details', true );  
                            // $plan_lines = json_decode($plan_lines, true);
                            if (!is_array($plan_lines)) { continue; }
                            $deposit_percentage = get_post_meta( $selected_plan, 'deposit_percentage', true );
                            $item_deposit_amount = $order_item->get_subtotal('edit') / 100 * $deposit_percentage;
                            $total_percentage = floatval($deposit_percentage);
                            $payment_date = current_time('timestamp');
                            $price_total = floatval($item_deposit_amount);
                            $product = $order_item->get_product();
                            if (!$product) { continue; }
                            foreach ($plan_lines as $plan_id => $plan_detail) {
                                $total_percentage += floatval($plan_detail['percentage']);
                                if(  isset($plan_detail['date_term']) && $plan_detail['date_term'] == 'ondate' && isset($plan_detail['date']) && !empty($plan_detail['date'])){
                                    $payment_date = strtotime($plan_detail['date']);
                                }else {
                                  $after = $plan_detail['after'];
                                  $after_term = $plan_detail['after_term'];
                                  $payment_date = strtotime(date('Y-m-d', $payment_date) . "+{$after} {$after_term}s");
                                }
                                if (!isset($schedule[$payment_date])) {
                                   $schedule[$payment_date] = array();
                                }
                                $schedule[$payment_date]['amount'] = ($order_item->get_subtotal('edit') / 100 * $plan_detail['percentage']);
                                $price_total += $schedule[$payment_date]['amount'];
                            }
                            if ($total_percentage != 100) {
                                $order_item->read_meta_data();
                                $order_item->set_subtotal($price_total * $order_item->get_quantity());
                                $order_item->set_total($price_total * $order_item->get_quantity());
                                $order_item->save();
                            }

                        } elseif ($item_amount_type == 'percentage') {
                            $item_deposit_amount = floatval($order_item->get_subtotal('edit') / 100 * $item_amount); //qwe
                        } elseif ($item_amount_type == 'fixed') {
                            $item_deposit_amount = floatval($item_amount);
                        }
                        $deposit_meta['enable'] = 'yes';
                        $deposit_meta['type'] = $item_amount_type;
                        $deposit_meta['deposit'] = $item_deposit_amount;
                        $deposit_meta['remaining'] = $order_item->get_subtotal('edit') - $item_deposit_amount; //qwe
                        $deposit_meta['total'] = $order_item->get_subtotal('edit');
                        if ($schedule && is_array($schedule) && !empty($schedule)) {
                            $deposit_meta['payment_schedule'] = $schedule;
                        }
                        $order_item->add_meta_data('awcdp_deposit_meta', $deposit_meta, true);
                        $order_item->save();
                        $recalculated_deposit += $item_deposit_amount;  
                    } else {
                        $recalculated_deposit += $order_item->get_total('edit'); 
                    }
                }
            }
            $order->calculate_totals();
        } else {
            $deposit_enabled = false;
            $this->order_remove_deposit_data($order);
        }
        if ($deposit_enabled) {
			
			$awcdp_as = get_option('awcdp_advanced_settings');
			$fee_hand = ( isset($awcdp_as['fee_collection']) ) ? $awcdp_as['fee_collection'] : 'full';
			$tax_hand = ( isset($awcdp_as['tax_collection']) ) ? $awcdp_as['tax_collection'] : 'full';
			$ship_hand = ( isset($awcdp_as['shipping_handling']) ) ? $awcdp_as['shipping_handling'] : 'full';
			$shiptax_hand = ( isset($awcdp_as['shipping_tax']) ) ? $awcdp_as['shipping_tax'] : 'full';
			$disc_hand = ( isset($awcdp_as['coupon_handling']) ) ? $awcdp_as['coupon_handling'] : 'full';
			
            $cart_items_deposit = $recalculated_deposit;
            $fees_handling = isset($form_data['awcdp_deposits_fees_handling']) ? $form_data['awcdp_deposits_fees_handling'] : $fee_hand;
            $taxes_handling = isset($form_data['awcdp_deposits_taxes_handling']) ? $form_data['awcdp_deposits_taxes_handling'] : $tax_hand;
            $shipping_handling = isset($form_data['awcdp_deposits_shipping_handling']) ? $form_data['awcdp_deposits_shipping_handling'] : $ship_hand;
            $shipping_taxes_handling = isset($form_data['awcdp_deposits_shipping_taxes_handling']) ? $form_data['awcdp_deposits_shipping_taxes_handling'] : $shiptax_hand;

            $deposit_fees = 0.0;
            $deposit_taxes = 0.0;
            $deposit_shipping = 0.0;
            $deposit_shipping_taxes = 0.0;

            $deposit_percentage = round($recalculated_deposit * 100 / floatval($order->get_subtotal() - $order->get_total_discount()),1);

            // Fees handling.
            $total_fees = 0;
            foreach ($order->get_fees() as $fee) {
                $total_fees += floatval($fee->get_total());
            }
            switch ($fees_handling) {
                case 'deposit' :
                    $deposit_fees = $total_fees;
                    break;
                case 'split' :
                    $deposit_fees = $total_fees * $deposit_percentage / 100;
                    break;
            }

            // Taxes handling.
            switch ($taxes_handling) {
				case 'deposit' :
					$deposit_taxes = $order->get_total_tax() - $order->get_shipping_tax();
					break;
				case 'split' :
					$deposit_taxes = ($order->get_total_tax() - $order->get_shipping_tax()) * $deposit_percentage / 100;
					break;
            }

            // Shipping handling.
            switch ($shipping_handling) {
                case 'deposit' :
                    $deposit_shipping = $order->get_shipping_total();
                    break;
                case 'split' :
                   $deposit_shipping = $order->get_shipping_total() * $deposit_percentage / 100;
                   break;
            }

            // Shipping tax handling.
            switch ($shipping_taxes_handling) {
                case 'deposit' :
                    $deposit_shipping_taxes = $order->get_shipping_tax();
                    break;
                case 'split' :
                    $deposit_shipping_taxes = $order->get_shipping_tax() * $deposit_percentage / 100;
                    break;
            }

            $deposit_breakdown = array(
                'cart_items' => $cart_items_deposit,
                'fees' => $deposit_fees,
                'taxes' => $deposit_taxes,
                'shipping' => $deposit_shipping,
                'shipping_taxes' => $deposit_shipping_taxes,
            );
            $order->update_meta_data('_awcdp_deposits_deposit_breakdown', $deposit_breakdown);
            $recalculated_deposit += $deposit_fees + $deposit_taxes + $deposit_shipping + $deposit_shipping_taxes;
            $discount_from_deposit = isset($form_data['awcdp_deposits_coupons_handling']) ? $form_data['awcdp_deposits_coupons_handling'] : $disc_hand;
            $discount_total = $order->get_total_discount();
            $deposit_discount = 0;
            if ($discount_from_deposit == 'deposit') {
                $deposit_discount = $discount_total;
                $recalculated_deposit -= $discount_total;
            } elseif ($discount_from_deposit == 'split') {
                $deposit_discount = $order->get_total_discount() / 100 * $deposit_percentage;
                $recalculated_deposit -= $deposit_discount;
            }
        }
        $remaining_discount = $discount_total - $deposit_discount;
        $recalculated_deposit = round($recalculated_deposit, wc_get_price_decimals());
        if ($deposit_enabled && is_numeric($recalculated_deposit) && $recalculated_deposit < floatval($order->get_total())) {
            $order->update_meta_data('_awcdp_deposits_order_has_deposit', 'yes');
            $this->order_delete_current_schedule($order);
            $remaining_amounts = array();
            $remaining_amounts['fees'] = $total_fees - $deposit_fees;
            $remaining_amounts['taxes'] = ($order->get_total_tax() - $order->get_shipping_tax()) - $deposit_taxes;
            $remaining_amounts['shipping'] = $order->get_shipping_total() - $deposit_shipping;
            $remaining_amounts['shipping_taxes'] = $order->get_shipping_tax() - $deposit_shipping_taxes;
            $remaining_amounts['discounts'] = $remaining_discount;

            $partial_payments_schedule = $this->awcdp_build_payment_schedule($remaining_amounts, $order, $recalculated_deposit, $cart_items_deposit);

            $deposit_data = array(
                'id' => '',
                'title' => esc_html__('Deposit', 'deposits-partial-payments-for-woocommerce'),
                'type' => 'deposit',
                'total' => $recalculated_deposit,
            );
            $partial_payments_schedule = array('deposit' => $deposit_data) + $partial_payments_schedule;
            $schedule = $this->create_new_payment_schedule($order, $partial_payments_schedule);
            $order->update_meta_data('_awcdp_deposits_payment_schedule', $schedule);
            $second_payment = $order->get_total() - $recalculated_deposit;
            $order->update_meta_data('_awcdp_deposits_deposit_amount', wc_format_decimal($recalculated_deposit));
            $order->update_meta_data('_awcdp_deposits_second_payment', wc_format_decimal($second_payment));
            $schedule_total = array_sum(array_column($schedule, 'total'));
        } else {
            //wc_deposits_delete_current_schedule($order);
            $this->order_delete_current_schedule($order);
            $order->update_meta_data('_awcdp_deposits_order_has_deposit', 'no');
            $order->update_meta_data('_awcdp_deposits_deposit_amount', 0);
            $order->update_meta_data('_awcdp_deposits_second_payment', 0);
            $recalculated_deposit = 0;
            $second_payment = 0;
        } 
        $order->save();
        ob_start();
        wp_send_json_success(array(
            'deposit_html' => wc_price($recalculated_deposit),
            'remaining_html' => wc_price($second_payment),
            'deposit_raw' => $recalculated_deposit,
            'remaining_raw' => $second_payment,
        ));
        wp_die();
    }

	function order_remove_deposit_data($order){
		$order->delete_meta_data('_awcdp_deposits_payment_schedule');
		$order->delete_meta_data('_awcdp_deposits_order_has_deposit');
		$order->delete_meta_data('_awcdp_deposits_deposit_paid');
		$order->delete_meta_data('_awcdp_deposits_second_payment_paid');
		$order->delete_meta_data('_awcdp_deposits_deposit_amount');
		$order->delete_meta_data('_awcdp_deposits_second_payment');
		$order->delete_meta_data('_awcdp_deposits_deposit_breakdown');
		$order->delete_meta_data('_awcdp_deposits_deposit_payment_time');
		$order->delete_meta_data('_awcdp_deposits_second_payment_reminder_email_sent');

		$order->delete_meta_data('awcdp_deposits_balance_amount');
		$order->save();
	}
	
	function order_delete_current_schedule($order){
		$payment_schedule = $order->get_meta('_awcdp_deposits_payment_schedule', true);
		if (!is_array($payment_schedule) || empty($payment_schedule)) { return; }
		foreach ($payment_schedule as $payment) {
			// wp_delete_post(absint($payment['id']), true);
      $orderDetail = wc_get_order( $payment['id'] );
      $orderDetail->delete( true );
		}
		$order->delete_meta_data('_awcdp_deposits_payment_schedule');
		$order->save();
	}
	
	function awcdp_build_payment_schedule($remaining_amounts, $order, $deposit, $cart_items_deposit)    {
        $schedule = array();
        $unlimited = array(
            'id' => '',
            'title' => esc_html__('Future Payments', 'deposits-partial-payments-for-woocommerce'),
            'type' => 'second_payment',
            'total' => 0.0,
        );
        $payment_date = current_time('timestamp');
		$awcdp_as = get_option('awcdp_advanced_settings');
        $second_payment_due_after = ( isset($awcdp_as['deposit_days_after']) && $awcdp_as['deposit_days_after'] != '' ) ? $awcdp_as['deposit_days_after'] : '';

        if($this->awcdp_checkout_mode()){
            $form_data = $_POST['order_items'];
            $amount_type = $form_data['awcdp_deposit_amount_type_checkout_mode'];
            if ($amount_type == 'payment_plan') {
                $selected_plan = $form_data['awcdp_deposits_payment_plan_checkout_mode'];
                $payment_details = get_post_meta( $selected_plan, 'payment_details', true ); 
                if (is_array($payment_details) && isset($payment_details) && !empty($payment_details)) {
                    $deposit_percentage = get_post_meta( $selected_plan, 'deposit_percentage', true );
                    $total_percentage = floatval($deposit_percentage);
                    foreach ($payment_details as $plan_id => $plan_detail) {
                        $total_percentage += floatval($plan_detail['percentage']);
                    }
                    $total = floatval($order->get_subtotal());
                    if ($total_percentage != 100) {
                        $total = $total / $total_percentage * 100;
                    }
                    
                    foreach ($payment_details as $single_payment) {
                        if( isset($single_payment['date_term']) && $single_payment['date_term'] == 'ondate' &&  isset($single_payment['date']) && !empty($single_payment['date'])) {
                            $payment_date = strtotime($single_payment['date']);
                        } else {
                            $after = $single_payment['after'];
                            $after_term = $single_payment['after_term'];
                            $payment_date = strtotime(date('Y-m-d', $payment_date) . "+{$after} {$after_term}s");
                        }
                        $percentage = $single_payment['percentage'];
                        $amount = $total / 100 * $percentage;
                        if (!isset($schedule[$payment_date])) $schedule[$payment_date] = array('type' => 'partial_payment', 'total' => 0.0);
                        $schedule[$payment_date]['total'] = $amount;
                    }  
                }
            } else {
                if(!empty($second_payment_due_after) && is_numeric($second_payment_due_after)){
                    $timestamp = strtotime("+{$second_payment_due_after} days", current_time('timestamp'));
                    if (!isset($schedule[$timestamp])) $schedule[$timestamp] = array('total' => 0.0);
                    $schedule[$timestamp]['total'] = floatval($order->get_subtotal('edit') - $cart_items_deposit);
                    if (!isset($schedule[$timestamp]['type'])) $schedule[$timestamp]['type'] = 'second_payment';
                } else {
                    $unlimited['total'] = floatval($order->get_subtotal('edit') - $cart_items_deposit);
                    $unlimited['type'] = 'second_payment';
                }
            }
        } else {
            foreach ($order->get_items() as $key => $order_item) {
                $deposit_meta = $order_item->get_meta('awcdp_deposit_meta');
                if (!empty($deposit_meta) && $deposit_meta['enable'] == 'yes' && isset($deposit_meta['deposit'])) {
                    if(isset($deposit_meta['payment_schedule'])){
                        foreach ($deposit_meta['payment_schedule'] as $timestamp => $payment) {
                            if (!isset($schedule[$timestamp])) $schedule[$timestamp] = array('type' => 'partial_payment', 'total' => 0.0);
                            $schedule[$timestamp]['total'] += round($payment['amount'], wc_get_price_decimals());
                        }
                    } else {
                        if(!empty($second_payment_due_after) && is_numeric($second_payment_due_after)){
                            $timestamp = strtotime("+{$second_payment_due_after} days", current_time('timestamp'));
                            if (!isset($schedule[$timestamp])) $schedule[$timestamp] = array('total' => 0.0);
                            $schedule[$timestamp]['total'] += floatval($deposit_meta['remaining']);
                            if (!isset($schedule[$timestamp]['type'])) $schedule[$timestamp]['type'] = 'second_payment';
                        } else {
                            $unlimited['total'] += $deposit_meta['remaining'];
                            $unlimited['type'] = 'second_payment';
                        }
                    }
                }
            }
        }

        $timestamps = array();
        foreach(array_keys($schedule) as $key => $node) {
            $timestamps[$key] = $node;
        }
        array_multisort($timestamps, SORT_ASC, array_keys($schedule));
        $sorted_schedule = array();
        foreach($timestamps as $timestamp) {
            $sorted_schedule[$timestamp] = $schedule[$timestamp];
        }
        $schedule = $sorted_schedule;
        if((empty($second_payment_due_after) || !is_numeric($second_payment_due_after)) && $unlimited['total'] > 0) {
            $schedule['unlimited'] = $unlimited;
        }
        $schedule_total = array_sum(array_column($schedule, 'total'));
        $count = 0;
        $remaining_amounts_record = $remaining_amounts; 
        foreach($schedule as $payment_key => $payment){
            $percentage = $payment['total'] / $schedule_total * 100;
            $count++;
            $last = $count === count($schedule);
            foreach($remaining_amounts as $amount_key => $remaining_amount){
                if($amount_key != 'fees' && $remaining_amount <= 0) continue; 
                if($last){
                    if ($amount_key == 'discounts') {
                        $schedule[$payment_key]['total'] -= $remaining_amounts_record[$amount_key];
                    } else {
                       $schedule[$payment_key]['total'] += $remaining_amounts_record[$amount_key];
                    }
                    continue;
                }
                if ($amount_key == 'discounts'){
                    $schedule[$payment_key]['total'] -= round($remaining_amount / 100 * $percentage, wc_get_price_decimals());
                    $remaining_amounts_record[$amount_key] -= round($remaining_amount / 100 * $percentage, wc_get_price_decimals());
                } else {
                    $schedule[$payment_key]['total'] += round($remaining_amount / 100 * $percentage, wc_get_price_decimals());
                    $remaining_amounts_record[$amount_key] -= round($remaining_amount / 100 * $percentage, wc_get_price_decimals());
                }
            }
        }
        return $schedule;
    }
	
	
	
function create_new_payment_schedule($order,$sorted_schedule = array()){

    try {
        $deposit_id = null;
        //fix wpml language
        $wpml_lang = $order->get_meta('wpml_language',true);
        foreach ($sorted_schedule as $partial_key => $payment) {
            $partial_payment = new AWCDP_Order();
            $partial_payment->set_customer_id($order->get_user_id());
            $amount = $payment['total'];
            $name = esc_html__('Partial Payment for order %s', 'deposits-partial-payments-for-woocommerce');
            $partial_payment_name = apply_filters('awcdp_deposits_partial_payment_name', sprintf($name, $order->get_order_number()), $payment, $order->get_id());

            $item = new WC_Order_Item_Fee();
            $item->set_props(
                array(
                    'total' => $amount
                )
            );
            $item->set_name($partial_payment_name);
            $partial_payment->add_item($item);

            $is_vat_exempt = $order->get_meta('is_vat_exempt', true);
            if(is_numeric($partial_key)){
                $partial_payment->add_meta_data('_awcdp_deposits_partial_payment_date', $partial_key);
            }
            $partial_payment->set_parent_id($order->get_id());
            $partial_payment->add_meta_data('is_vat_exempt', $is_vat_exempt);
            $partial_payment->add_meta_data('_awcdp_deposits_payment_type', $payment['type'], true);
            $partial_payment->set_currency($order->get_currency());
            $partial_payment->set_prices_include_tax($order->get_prices_include_tax());
            $partial_payment->set_customer_ip_address($order->get_customer_ip_address());
            $partial_payment->set_customer_user_agent($order->get_customer_user_agent());

            if ($order->get_status() == 'partially-paid' && $payment['type'] == 'deposit') {
               $partial_payment->set_status('completed');
            }
            if(!empty($wpml_lang)){
               $partial_payment->update_meta_data('wpml_language',$wpml_lang);
            }
            $partial_payment->set_total($amount);
            if(floatval($partial_payment->get_total()) == 0.0) $partial_payment->set_status('completed');
            $partial_payment->save();
            $sorted_schedule[$partial_key]['id'] = $partial_payment->get_id();
        }
        return $sorted_schedule;
    } catch (Exception $e) {
        var_dump(new WP_Error('error', $e->getMessage()));
    }
}
	

    /**
     * Cloning is forbidden.
     *
     * @since 1.0.0
     */
    public function __clone()
    {
        _doing_it_wrong(__FUNCTION__, __('Cheatin&#8217; huh?'), $this->_version);
    }

    /**
     * Unserializing instances of this class is forbidden.
     *
     * @since 1.0.0
     */
    public function __wakeup()
    {
        _doing_it_wrong(__FUNCTION__, __('Cheatin&#8217; huh?'), $this->_version);
    }

    /**
     * Installation. Runs on activation.
     * @access  public
     * @return  void
     * @since   1.0.0
     */
    public function install()
    {
        $this->_log_version_number();

        if (!wp_next_scheduled('awcdp_deposits_partial_payment_reminder')) {
          wp_schedule_event(time(), 'daily', 'awcdp_deposits_partial_payment_reminder');
          // $start_timestamp = strtotime( "tomorrow 3am" );
          // wp_schedule_event( $start_timestamp, 'daily', 'awcdp_deposits_partial_payment_reminder');
        }

        flush_rewrite_rules();
    }

    public function awcdp_plugin_deactivated(){
      wp_clear_scheduled_hook('awcdp_deposits_partial_payment_reminder');
    }

    /**
     * Log the plugin version number.
     * @access  public
     * @return  void
     * @since   1.0.0
     */
    private function _log_version_number()
    {
        update_option($this->_token . '_version', $this->_version);
    }


        public function admin_notices()
        {
            if ($this->check_lcesnse() === FALSE) {
                ?>
                <div class="error">
                    <p>You have invalid or expired license keys for<strong> <?php echo AWCDP_PLUGIN_NAME; ?></strong>. Please go to the <a href="<?php echo admin_url('admin.php?page=awcdp_admin_ui#/license'); ?>">License page</a> to correct this issue.
                    </p>
                </div>
                <?php
            }

        }

        public function check_lcesnse()
        {
            $license_status = get_option('awcdp_license_status');
            if ($license_status == 'valid') {
                return true;
            } else {
                return FALSE;
            }
        }




}
