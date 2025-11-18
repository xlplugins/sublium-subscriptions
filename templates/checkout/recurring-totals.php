<?php

use Sublium_WCS\Includes\Helpers\Language;
use Sublium_WCS\Includes\Main\Plans as PlansController;
use Sublium_WCS\Includes\Helpers\Dates;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;

/**
 * @var $sublium_subscription
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
if ( empty( $recurring_carts ) ) {
	return;
}
?>
	<tr class="recurring-totals heading-item">
		<th colspan="<?php echo esc_attr( $wrapper_heading_colspan ); ?>"><span><?php echo esc_html( Language::get_translation( 'recurring-totals' ) ); ?></span></th>
	</tr>
<?php

$sublium_shipping_details = SubscriptionHelper::get_recurring_shipping_details();


if ( empty( $recurring_carts ) ) {
	return;
}


$sublium_shipping_html   = array();
$sublium_r_subtotal_html = array();
$sublium_r_total_html    = array();
foreach ( $recurring_carts as $sublium_recurring_cart ) {
	$sublium_plan = PlansController::get_plan_by_id( $sublium_recurring_cart->sublium_wcs_plan );

	$sublium_billing_frequency_string = $sublium_plan->get_subscription_period_strings();

	$sublium_item_name  = array_map(
		function ( $item ) {
			return $item['data']->get_name() . ' x ' . $item['quantity'];
		},
		$sublium_recurring_cart->cart_contents
	);
	$sublium_item_names = implode( ',', $sublium_item_name );
	if ( $sublium_recurring_cart->needs_shipping() && $sublium_recurring_cart->show_shipping() && ! empty( $sublium_shipping_details ) ) {

		$sublium_shipping_cost   = $sublium_shipping_details['cost'] === 0 ? __( 'Free', 'sublium-subscriptions-for-woocommerce' ) : wc_price( $sublium_shipping_details['cost'] );
		$sublium_shipping_html[] = sprintf( '<div class="sublium_recurring_item"><span>%s</span><div class="woocommerce-shipping-contents"><small>%s</small></div></div>', $sublium_shipping_details['label'] . ':&nbsp;' . $sublium_shipping_cost . '&nbsp;' . $sublium_billing_frequency_string, $sublium_item_names );
	}
	$sublium_r_subtotal_html[] = sprintf( '<div class="sublium_recurring_item">%s<div class="woocommerce-shipping-contents"><small>%s</small></div></div>', wc_price( $sublium_recurring_cart->get_displayed_subtotal() ) . '&nbsp;' . $sublium_billing_frequency_string, $sublium_item_names );

	// Use different label for installment plans
	$sublium_first_payment_label = $sublium_plan->get_type() === 3 ? 'first-installment-s' : 'first-renewal-s';
	$sublium_r_total_html[]      = '<div class="sublium_recurring_item">' . wp_kses_post( $sublium_recurring_cart->get_total() . '&nbsp;' . $sublium_billing_frequency_string ) . '<div class="first-payment-date"><small>' . sprintf( Language::get_translation( $sublium_first_payment_label ), Dates::get_date_to_display( $sublium_recurring_cart->next_payment_date ) ) . '</small></div></div>';


}

if ( ! empty( $sublium_r_subtotal_html ) ) {
	?>
	<tr class="cart-subtotal recurring-total">
		<th colspan="<?php echo esc_attr( $wrapper_child_heading_colspan ); ?>"><span><?php echo esc_html( Language::get_translation( 'subtotal' ) ); ?></span></th>
		<td><?php echo wp_kses_post( implode( '', $sublium_r_subtotal_html ) ); ?></td>
	</tr>
	<?php
}

foreach ( $recurring_carts as $sublium_recurring_cart ) {
	foreach ( $sublium_recurring_cart->get_coupons() as $sublium_recurring_code => $sublium_recurring_coupon ) {
		?>
		<tr class="cart-discount coupon-<?php echo esc_attr( $sublium_recurring_code ); ?> recurring-total">
			<th colspan="<?php echo esc_attr( $wrapper_child_heading_colspan ); ?>" rowspan="1"><?php wc_cart_totals_coupon_label( $sublium_recurring_coupon ); ?></th>
			<td><?php \Sublium_WCS\Includes\Main\Cart::get_instance()->wc_cart_totals_coupon_html( $sublium_recurring_cart, $sublium_recurring_coupon ); ?></td>
		</tr>
		<?php
	}
}

if ( ! empty( $sublium_shipping_html ) ) {
	?>
	<tr class="shipping recurring-total recurring-item">
		<th colspan="<?php echo esc_attr( $wrapper_child_heading_colspan ); ?>">
			<span><?php esc_html_e( 'Shipping', 'sublium-subscriptions-for-woocommerce' ); ?></span>
		</th>
		<td data-title="<?php esc_attr_e( 'Shipping via Free shipping', 'sublium-subscriptions-for-woocommerce' ); ?>">
			<?php echo wp_kses_post( implode( '', $sublium_shipping_html ) ); ?>
		</td>

	</tr>
	<?php
}

if ( ! empty( $sublium_r_total_html ) ) {
	?>
	<tr class="cart-subtotal recurring-total">
		<th colspan="<?php echo esc_attr( $wrapper_child_heading_colspan ); ?>">
			<span><?php esc_html_e( 'Recurring total', 'sublium-subscriptions-for-woocommerce' ); ?></span>
		</th>
		<td>
			<?php echo wp_kses_post( implode( '', $sublium_r_total_html ) ); ?>
		</td>
	</tr>
	<?php
}
