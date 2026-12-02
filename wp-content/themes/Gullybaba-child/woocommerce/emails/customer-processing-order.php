<?php
/**
 * Customer processing order email
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/emails/customer-processing-order.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates\Emails
 * @version 9.8.0
 */

use Automattic\WooCommerce\Utilities\FeaturesUtil;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$email_improvements_enabled = FeaturesUtil::feature_is_enabled( 'email_improvements' );

/*
 * @hooked WC_Emails::email_header() Output the email header
 */
do_action( 'woocommerce_email_header', $email_heading, $email ); ?>

<?php echo $email_improvements_enabled ? '<div class="email-introduction">' : ''; ?>

<?php
$matched_items = [];
$has_other_categories = false;

foreach ( $order->get_items() as $item ) {
    $product = $item->get_product();
    $product_id = $product->get_id();

    if ( has_term( [ 'ignou-cbcs-solved-assignments', 'ignou-solved-assignments' ], 'product_cat', $product_id ) ) {
        $demand = $item->get_meta( 'Demand' );
        if ( trim( $demand ) === 'Handwritten Hard Copy Via Courier' ) {
            $matched_items[] = $item;
        }
    } else {
        $has_other_categories = true;
    }
}

if ( ! $has_other_categories && ! empty( $matched_items ) ) {
    $customer_name     = $order->get_billing_first_name();
    $order_id          = $order->get_id();
    $session           = $matched_items[0]->get_meta( 'Session' );
    $shipping_name     = $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name();
    $shipping_company  = $order->get_shipping_company();
    $shipping_address  = $order->get_shipping_address_1();
    $shipping_city     = $order->get_shipping_city();
    $shipping_state    = $order->get_shipping_state();
    $shipping_postcode = $order->get_shipping_postcode();

    $formatted_address = implode('<br/>', array_filter([
        esc_html($shipping_company),
        esc_html($shipping_name),
        esc_html($shipping_address),
        esc_html($shipping_city . ' ' . $shipping_postcode),
        esc_html($shipping_state)
    ]));

    $codes = [];
    foreach ( $matched_items as $item ) {
        $code = $item->get_meta( 'Code' );
        if ( ! empty( $code ) ) {
            $codes[] = esc_html( $code );
        }
    }
    $code_list = implode(', ', $codes);

    echo '<p style="color:#000;">Hi <strong>' . esc_html($customer_name) . '</strong>,</p>
    <p style="color:#000;">Thank you for placing your order! We’ve received your request for an <strong>IGNOU Handwritten Assignment</strong> and it will be delivered to your address via courier soon.</p>
    <p style="color:#000;">
      📝 <strong>Order ID:</strong> ' . esc_html($order_id) . '<br>
      📚 <strong>Course Code(s):</strong> ' . $code_list . '<br>
      📚 <strong>Session:</strong> ' . esc_html($session) . '<br>
      📦 <strong>Delivery Type:</strong> Handwritten (Hardcopy)<br>
      📍 <strong>Shipping Address:</strong><br>' . $formatted_address . '
    </p>
    <p style="color:#000;"><strong>Your assignment will be:</strong></p>
    <ul style="list-style:none;padding: 0;">
      <li style="color:#000;">✅ Neatly clean, legible handwritten</li>
      <li style="color:#000;">✅ Based on the latest IGNOU syllabus</li>
      <li style="color:#000;">✅ High-quality content for best results</li>
      <li style="color:#000;">✅ Submission-ready</li>
      <li style="color:#000;">✅ Timely Delivery</li>
    </ul>
    <p style="margin-top: 20px;color:#000;">
      You deserve top grades – <strong>Thank you for choosing Gullybaba!</strong>
    </p>';

    do_action( 'woocommerce_email_footer', $email );
    return;
}
// If we reached here, no mail is sent
?>

<p>
<?php
if ( ! empty( $order->get_billing_first_name() ) ) {
	/* translators: %s: Customer first name */
	printf( esc_html__( 'Hi %s,', 'woocommerce' ), esc_html( $order->get_billing_first_name() ) );
} else {
	printf( esc_html__( 'Hi,', 'woocommerce' ) );
}
?>
</p>
<?php if ( $email_improvements_enabled ) : ?>
	<p><?php esc_html_e( 'We’ve received your order and will let you know when it’s on its way to you!', 'woocommerce' ); ?></p>
	<p><?php esc_html_e( 'Here’s a reminder of what you’ve ordered:', 'woocommerce' ); ?></p>
<?php else : ?>
	<?php /* translators: %s: Order number */ ?>
	<p><?php printf( esc_html__( 'Just to let you know &mdash; we\'ve received your order #%s, and it is now being processed:', 'woocommerce' ), esc_html( $order->get_order_number() ) ); ?></p>
<?php endif; ?>
<?php echo $email_improvements_enabled ? '</div>' : ''; ?>

<?php
// Check if the order contains a product from the 'ignou-combos' category
$has_ignou_combos = false;
foreach ( $order->get_items() as $item_id => $item ) {
    $product = $item->get_product();
    if ( has_term( 'ignou-combos', 'product_cat', $product->get_id() ) ) {
        $has_ignou_combos = true;
        break;
    }
}

if ( $has_ignou_combos ) : ?>

<p style="margin:0 0 5px;color: #07d507;font-weight: 600;font-size: 20px;">Congratulation</p>
<p style="margin:0px;">You got a FREE book worth Rs. 199 as a gift from Gullybaba.com.</p>
<p style="margin:0px;"><a href="<?=site_url();?>/wp-content/uploads/2024/07/How-to-Pass-IGNOU-Exams-in-Less-Time-and-Efforts.pdf" style="text-decoration:none;margin:5px 0 15px;display:inline-block;padding:5px 15px;background:red;color:#fff;font-weight:600;border-radius:4px;">Click to Download</a></p>
<?php endif; ?>



<?php

/*
 * @hooked WC_Emails::order_details() Shows the order details table.
 * @hooked WC_Structured_Data::generate_order_data() Generates structured data.
 * @hooked WC_Structured_Data::output_structured_data() Outputs structured data.
 * @since 2.5.0
 */
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );

/*
 * @hooked WC_Emails::order_meta() Shows order meta data.
 */
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );

/*
 * @hooked WC_Emails::customer_details() Shows customer details
 * @hooked WC_Emails::email_address() Shows email address
 */
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );

/**
 * Show user-defined additional content - this is set in each email's settings.
 */
if ( $additional_content ) {
	echo $email_improvements_enabled ? '<table border="0" cellpadding="0" cellspacing="0" width="100%"><tr><td class="email-additional-content">' : '';
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
	echo $email_improvements_enabled ? '</td></tr></table>' : '';
}

/*
 * @hooked WC_Emails::email_footer() Output the email footer
 */
do_action( 'woocommerce_email_footer', $email );