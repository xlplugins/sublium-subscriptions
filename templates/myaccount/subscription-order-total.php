<?php

/**
 * Template for displaying subscription order total
 *
 * @package Sublium
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
use Sublium_WCS\Includes\Helpers\Language;

/**
 * @var $subscription Sublium_WCS\Includes\Controller\Subscriptions\Subscription
 */
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
$items_total           = $subscription->get_items_totals();
$tax                   = $items_total['tax'];
$shipping_total_amount = $items_total['shipping'];
$discount              = $items_total['discount'];
$fee                   = $items_total['fee'];
$total                 = $items_total['total'];
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<div class="sublium-order-total">
	<div><?php esc_html_e( 'Total', 'sublium-subscriptions-for-woocommerce' ); ?>: <?php echo wp_kses_post( $subscription->get_price( $total ) ); ?>
		<div class="dashicons dashicons-info-outline">
			<div class="sublium-tooltip">
				<div class="sublium-product-table">
					<p>
						<span><?php esc_html_e( 'Sub Total', 'sublium-subscriptions-for-woocommerce' ); ?></span>
						<span><?php echo wp_kses_post( $subscription->get_price( $items_total['subtotal'] ) ); ?></span>
					</p>
					<?php if ( $shipping_total_amount > 0 ) { ?>
						<p>
							<span><?php esc_html_e( 'Shipping Charges', 'sublium-subscriptions-for-woocommerce' ); ?></span>
							<span><?php echo wp_kses_post( $subscription->get_price( $shipping_total_amount ) ); ?></span>
						</p>
						<?php
					}
					if ( $tax > 0 ) {
						?>
						<p>
							<span><?php esc_html_e( 'Taxes', 'sublium-subscriptions-for-woocommerce' ); ?></span>
							<span><?php echo wp_kses_post( $subscription->get_price( $tax ) ); ?></span>
						</p>
					<?php } ?>
					<?php if ( intval( $discount ) !== 0 ) { ?>
						<p>
							<span><?php esc_html_e( 'Discount', 'sublium-subscriptions-for-woocommerce' ); ?></span>
							<span><?php echo wp_kses_post( $subscription->get_price( $discount ) ); ?></span>
						</p>
					<?php } ?>
					<?php if ( intval( $fee ) !== 0 ) { ?>
						<p>
							<span><?php esc_html_e( 'Fee', 'sublium-subscriptions-for-woocommerce' ); ?></span>
							<span><?php echo wp_kses_post( $subscription->get_price( $fee ) ); ?></span>
						</p>
					<?php } ?>
					<p>
						<span><?php esc_html_e( 'Total', 'sublium-subscriptions-for-woocommerce' ); ?></span>
						<span><?php echo wp_kses_post( $subscription->get_price( $total ) ); ?></span>
					</p>
				</div>
			</div>
		</div>
	</div>
	<?php
	// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
	$plan      = $subscription->get_plan();
	$plan_type = $plan ? $plan->get_type() : 0;
	// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
	if ( 2 === (int) $plan_type ) {
		?>
		<p class="sublium-light"><?php echo esc_html( Language::get_translation( 'includes-taxes' ) ); ?></p>
	<?php } else { ?>
		<p class="sublium-light"><?php echo esc_html( Language::get_translation( 'includes-shipping-and-taxes' ) ); ?></p>
	<?php } ?>
</div>
