<?php
if (!defined('ABSPATH')) {
    exit;
}

if ($order && $order->get_type() != AWCDP_POST_TYPE) {

	$all_plans = array();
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
				$all_plans[$plan] = get_the_title( $plan );
			}
        }

    $handling_options = array(
        'full' => esc_html__('With future payment', 'deposits-partial-payments-for-woocommerce'),
        'deposit' => esc_html__('With deposit', 'deposits-partial-payments-for-woocommerce'),
        'split' => esc_html__('Split', 'deposits-partial-payments-for-woocommerce'),
    );

	$awcdp_gs = get_option('awcdp_general_settings');
    $checkout_mode = ( isset($awcdp_gs['checkout_mode']) ) ? $awcdp_gs['checkout_mode'] : false;
	  
    ?>
	<?php
	$awcdp_as = get_option('awcdp_advanced_settings');
	$fees_handling = ( isset($awcdp_as['fee_collection']) ) ? $awcdp_as['fee_collection'] : 'full';
	$taxes_handling = ( isset($awcdp_as['tax_collection']) ) ? $awcdp_as['tax_collection'] : 'full';
	$shipping_handling = ( isset($awcdp_as['shipping_handling']) ) ? $awcdp_as['shipping_handling'] : 'full';
	$shipping_taxes_handling = ( isset($awcdp_as['shipping_tax']) ) ? $awcdp_as['shipping_tax'] : 'full';
	$discount_from_deposit = ( isset($awcdp_as['coupon_handling']) ) ? $awcdp_as['coupon_handling'] : 'full';
    ?>
								
    <div class="wc-backbone-modal awcdp-recalculate-deposit-modal">
        <div class="wc-backbone-modal-content">
            <section class="wc-backbone-modal-main" role="main">
                <header class="wc-backbone-modal-header">
                    <h1><?php echo esc_html__('Deposit Calculation', 'deposits-partial-payments-for-woocommerce'); ?></h1>
                    <button class="modal-close modal-close-link dashicons dashicons-no-alt">
                        <span class="screen-reader-text">Close modal panel</span>
                    </button>
                </header>
                <article>
                    <?php if ($checkout_mode) {
						$amount_type = ( isset($awcdp_gs['deposit_type']) ) ? $awcdp_gs['deposit_type'] : '';
						$deposit_amount = ( isset($awcdp_gs['deposit_amount']) ) ? $awcdp_gs['deposit_amount'] : '';
                        $deposit_enabled = isset($awcdp_gs['enable_deposits']) && $awcdp_gs['enable_deposits'] == 1;
                        ?>
                        <form id="awcdp-modal-recalculate-form" action="" method="post">
                            <table class="widefat">
                                <thead>
									<tr>
										<th><?php echo esc_html__('Enable Deposit', 'deposits-partial-payments-for-woocommerce'); ?></th>
										<th><?php echo esc_html__('Amount Type', 'deposits-partial-payments-for-woocommerce'); ?></th>
										<th><?php echo esc_html__('Deposit', 'deposits-partial-payments-for-woocommerce'); ?></th>
									</tr>
                                </thead>
                                <tbody>
                                <tr class="awcdp_calculator_modal_row">
                                    <td>
										<label>
											<input <?php echo $deposit_enabled ? 'checked="checked"' : ''; ?> value="yes" name="awcdp_deposit_enabled_checkout_mode" class="awcdp_enable_deposit" type="checkbox" />
										</label>
                                    </td>
                                    <td>
                                        <label>
                                            <select class="widefat awcdp_deposits_deposit_amount_type" name="awcdp_deposit_amount_type_checkout_mode" <?php echo $deposit_enabled ? '' : 'disabled'; ?> >
                                                <option <?php selected('fixed', $amount_type); ?> value="fixed" ><?php echo esc_html__('Fixed', 'deposits-partial-payments-for-woocommerce'); ?></option>
                                                <option <?php selected('percentage', $amount_type); ?> value="percentage"><?php echo esc_html__('Percentage', 'deposits-partial-payments-for-woocommerce'); ?></option>
                                                <option <?php selected('payment_plan', $amount_type); ?> value="payment_plan"><?php echo esc_html__('Payment plan', 'deposits-partial-payments-for-woocommerce'); ?></option>
                                            </select>
                                        </label>
                                    </td>
                                    <td style="min-width: 250px;">
                                        <label>
                                            <input name="awcdp_deposit_amount_checkout_mode" <?php echo $deposit_enabled ? '' : 'disabled'; ?> type="number" value="<?php echo $deposit_amount; ?>" class="widefat awcdp_deposits_deposit_amount <?php echo $amount_type == 'payment_plan' ? ' awcdp-hidden' : ''; ?>" />
                                        </label>
                                        <label>
										<select <?php echo $deposit_enabled ? '' : 'disabled'; ?> class="<?php echo $amount_type == 'payment_plan' ? '' : 'awcdp-hidden'; ?> awcdp_deposits_payment_plan" name="awcdp_deposits_payment_plan_checkout_mode"> <?php
                                                foreach ($all_plans as $key => $plan) {
                                                    ?>
                                                    <option value="<?php echo $key; ?>"><?php echo $plan; ?></option><?php
                                                }
                                                ?>
                                            </select>
                                        </label>
                                    </td>
                                </tr>
                                </tbody>
                                <tfoot>
                                
                                <tr>
                                    <td colspan="3" style=" padding:30px 0 0 0; ">
									<h3 style="margin-bottom: 3px;"><?php echo esc_html__('Advanced Settings', 'deposits-partial-payments-for-woocommerce'); ?></h3>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding-left:0;" colspan="2" >
                                        <label for="awcdp_deposits_fees_handling"><?php echo esc_html__('Fees Collection', 'deposits-partial-payments-for-woocommerce') ?></label>
                                    </td>
                                    <td>
									<label>
										<select name="awcdp_deposits_fees_handling">
											<?php
											foreach ($handling_options as $handling_key => $handling_option) {
												?>
												<option <?php selected($fees_handling,$handling_key); ?> value="<?php echo $handling_key ?>"> <?php echo $handling_option ?> </option> <?php
											}
											?>
										</select>
									</label>
									</td>
                                </tr>
                                <tr>
                                    <td style="padding-left:0;" colspan="2">
									<label for="awcdp_deposits_taxes_handling"><?php echo esc_html__('Taxes Collection', 'deposits-partial-payments-for-woocommerce') ?></label>
                                    </td>
                                    <td>
									<label>
										<select name="awcdp_deposits_taxes_handling">
											<?php
											foreach ($handling_options as $handling_key => $handling_option) {
												?>
												<option <?php selected($taxes_handling,$handling_key); ?> value="<?php echo $handling_key ?>"> <?php echo $handling_option ?> </option> <?php
											}
											?>
										</select>
									</label>
									</td>
                                </tr>
                                <tr>
                                    <td style="padding-left:0;" colspan="2">
									<label for="awcdp_deposits_shipping_handling"><?php echo esc_html__('Shipping Handling', 'deposits-partial-payments-for-woocommerce') ?></label>
                                    </td>
                                    <td>
									<label>
										<select name="awcdp_deposits_shipping_handling">
											<?php
											foreach ($handling_options as $handling_key => $handling_option) {
												?>
												<option <?php selected($shipping_handling,$handling_key); ?> value="<?php echo $handling_key ?>"> <?php echo $handling_option ?> </option> <?php
											}
											?>
										</select>
                                        </label>
									</td>
                                </tr>
                                <tr>
                                <td style="padding-left:0;" colspan="2">
									<label for="awcdp_deposits_coupons_handling"><?php echo esc_html__('Coupons Handling', 'deposits-partial-payments-for-woocommerce') ?></label>
                                </td>
								<td>
								<label>
									<select name="awcdp_deposits_coupons_handling">
										<?php
										foreach ($handling_options as $handling_key => $handling_option) {
											?>
											<option <?php selected($discount_from_deposit,$handling_key); ?> value="<?php echo $handling_key ?>"> <?php echo $handling_option ?> </option> <?php
										}
										?>
									</select>
								</label>
								</td>
                                </tr>
                                </tfoot>
                            </table>
                        </form>
                        <?php
                    } else {
                        ?>
                        <form id="awcdp-modal-recalculate-form" action="" method="post">
                            <table class="widefat">
								<thead>
                                <tr>
                                    <th><?php echo esc_html__('Enable Deposit', 'deposits-partial-payments-for-woocommerce'); ?></th>
                                    <th><?php echo esc_html__('Item', 'deposits-partial-payments-for-woocommerce'); ?></th>
                                    <th><?php echo esc_html__('Amount Type', 'deposits-partial-payments-for-woocommerce'); ?></th>
                                    <th><?php esc_html_e('Deposit', 'deposits-partial-payments-for-woocommerce'); ?></th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php
								$wfontend = new AWCDP_Front_End();
								
                                foreach ($order->get_items() as $order_Item) {
                                    $item_data = $order_Item->get_meta('awcdp_deposit_meta', true);
                                    $deposit_enabled = is_array($item_data) && isset($item_data['enable']) && $item_data['enable'] === 'yes';
                                    $product = $order_Item->get_product();
									
									$dep_amt = $wfontend->awcdp_get_deposit_amount($product->get_id());
									$dep_type = $wfontend->awcdp_get_deposit_type($product->get_id());
									
                                    $amount_type = is_array($item_data) && isset($item_data['deposit']) ? 'fixed' : $dep_type; 
                                    $deposit_amount = is_array($item_data) && isset($item_data['deposit']) ? $item_data['deposit'] : $dep_amt;
                                    if(wc_prices_include_tax()  && isset($item_data['tax']) ){
                                        $deposit_amount += $item_data['tax'];
                                    }
                                    $deposit_amount = round($deposit_amount,wc_get_price_decimals());
                                    ?>
                                    <tr class="awcdp_calculator_modal_row">
									<td>
										<label>
											<input <?php echo $deposit_enabled ? 'checked="checked"' : ''; ?> value="yes" name="awcdp_deposits_deposit_enabled_<?php echo $order_Item->get_id() ?>" class="awcdp_enable_deposit" type="checkbox" />
										</label>
									</td>
									<td><?php echo $order_Item->get_name(); ?></td>
									<td>
										<label>
											<select class="widefat awcdp_deposits_deposit_amount_type" name="awcdp_deposits_deposit_amount_type_<?php echo $order_Item->get_id() ?>" <?php echo $deposit_enabled ? '' : 'disabled'; ?> >
												<option <?php selected('fixed', $amount_type); ?> value="fixed"><?php esc_html_e('Fixed', 'deposits-partial-payments-for-woocommerce'); ?></option>
												<option <?php selected('percent', $amount_type); ?> value="percentage"><?php esc_html_e('Percentage', 'deposits-partial-payments-for-woocommerce'); ?></option>
												<option <?php selected('payment_plan', $amount_type); ?> value="payment_plan"><?php esc_html_e('Payment plan', 'deposits-partial-payments-for-woocommerce'); ?></option>
											</select>
										</label>
                                        </td>
                                        <td >
											<label>
											<input name="awcdp_deposits_deposit_amount_<?php echo $order_Item->get_id() ?>" <?php echo $deposit_enabled ? '' : 'disabled'; ?> type="number" value="<?php echo $deposit_amount; ?>" class="widefat awcdp_deposits_deposit_amount <?php echo $amount_type === 'payment_plan' ? ' awcdp-hidden' : ''; ?>"/>
                                            </label>
                                            <label>
                                                <select <?php echo $deposit_enabled ? '' : 'disabled'; ?> class="widefat <?php echo $amount_type === 'payment_plan' ? '' : 'awcdp-hidden'; ?> awcdp_deposits_payment_plan" name="awcdp_deposits_payment_plan_<?php echo $order_Item->get_id() ?>">  
												<?php
                                                    foreach ($all_plans as $key => $plan) {
                                                        ?>
                                                        <option
                                                        value="<?php echo $key; ?>"><?php echo $plan; ?></option><?php
                                                    }
                                                    ?>
                                                </select>
                                            </label>
                                        </td>
                                    </tr>
                                    <?php
                                }
                                ?>
                                </tbody>
                                <tfoot>
     
                                <tr>
                                    <td colspan="4" >
									<h3 style="margin-bottom: 3px;"><?php esc_html_e('Advanced Settings', 'deposits-partial-payments-for-woocommerce'); ?></h3>
                                    </td>
                                </tr>
                                <tr>
									<td style="padding-left:0;" colspan="3" >
									<label for="awcdp_deposits_fees_handling"><?php esc_html_e('Fees Collection', 'deposits-partial-payments-for-woocommerce') ?></label>
                                    </td>
                                    <td>
										<label>
										<select name="awcdp_deposits_fees_handling">
											<?php
											foreach ($handling_options as $handling_key => $handling_option) {
												?>
												<option <?php selected($fees_handling,$handling_key); ?> value="<?php echo $handling_key ?>"> <?php echo $handling_option ?> </option> <?php
											}
											?>
										</select>
                                        </label>
									</td>
                                </tr>
                                <tr>
                                    <td style="padding-left:0;" colspan="3">
									<label for="awcdp_deposits_taxes_handling">
									<?php esc_html_e('Taxes Collection', 'deposits-partial-payments-for-woocommerce') ?>
									</label>
                                    </td>
                                    <td>
									<label>
										<select name="awcdp_deposits_taxes_handling">
											<?php
											foreach ($handling_options as $handling_key => $handling_option) {
												?>
												<option  <?php selected($taxes_handling,$handling_key); ?> value="<?php echo $handling_key ?>"> <?php echo $handling_option ?> </option> <?php
											}
											?>
										</select>
									</label>
									</td>
                                </tr>
                                <tr>
                                    <td style="padding-left:0;" colspan="3">
									<label for="awcdp_deposits_shipping_handling"><?php esc_html_e('Shipping Handling ', 'deposits-partial-payments-for-woocommerce') ?></label>
                                    </td>
                                    <td>
									<label>
										<select name="awcdp_deposits_shipping_handling">
											<?php
											foreach ($handling_options as $handling_key => $handling_option) {
												?>
												<option <?php selected($shipping_handling,$handling_key); ?> value="<?php echo $handling_key ?>"> <?php echo $handling_option ?> </option> <?php
											}
											?>
										</select>
									</label>
									</td>
                                </tr>
                                <tr>
                                    <td style="padding-left:0;" colspan="3">
									<label for="awcdp_deposits_coupons_handling"><?php esc_html_e('Coupons Handling', 'deposits-partial-payments-for-woocommerce') ?></label>
                                    </td>
                                    <td>
									<label>
										<select name="awcdp_deposits_coupons_handling">
											<?php
											foreach ($handling_options as $handling_key => $handling_option) {
												?>
												<option <?php selected($shipping_taxes_handling,$handling_key); ?> value="<?php echo $handling_key ?>"> <?php echo $handling_option ?> </option> <?php
											}
											?>
										</select>
									</label>
									</td>
                                </tr>
                                </tfoot>
                            </table>
                        </form>
                        <?php
                    } ?>
                </article>
                <footer>
                    <div class="inner">
                        <button id="btn-ok" class="button button-primary button-large"><?php esc_html_e('Update', 'woocommerce'); ?></button>
                    </div>
                </footer>
            </section>
        </div>
    </div>
    <div class="wc-backbone-modal-backdrop"></div>
    <?php
}