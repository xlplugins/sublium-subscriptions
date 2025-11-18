<?php

use Sublium_WCS\Includes\Helpers\Language;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;
use Sublium_WCS\Includes\Helpers\Dates;
use Sublium_WCS\Includes\Helpers\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
$subscriptionDB = new Sublium_WCS\Includes\database\Subscriptions();
$is_renewal     = $order->get_meta( '_sublium_wcs_subscription_renewal' ) === 'yes' ? true : false;
if ( $is_renewal ) {
	$subscriptions = $subscriptionDB->read( array( 'id' => $order->get_meta( '_sublium_wcs_subscription_id' ) ) );
} else {
	$subscriptions = $subscriptionDB->read( array( 'parent_order_id' => $order->get_id() ) );
}

if ( empty( $subscriptions ) ) {
	return false;
}
$end_point_url = wc_get_endpoint_url( 'sublium', '', wc_get_page_permalink( 'myaccount' ) );
if ( ! empty( Data::get( 'theme_color_p' ) ) ) {
	// Register style handle if not already registered
	$style_handle = 'sublium-related-subscriptions';
	if ( ! wp_style_is( $style_handle, 'registered' ) ) {
		wp_register_style( $style_handle, '', array(), defined( 'SUBLIUM_WCS_VERSION' ) ? SUBLIUM_WCS_VERSION : '1.0.0' );
		wp_enqueue_style( $style_handle );
	}

	// Add inline style using WordPress function
	$inline_css = '.sublium-view-subscription-buttons a.sublium-view-subscription-button {
		color: ' . esc_attr( Data::get( 'theme_color_p' ) ) . ' !important;
	}';

	wp_add_inline_style( $style_handle, $inline_css );
}
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>

<h2 class="sublium-subscriptions-heading woocommerce-order-details__title wfty_title">
	<?php echo esc_html( Language::get_translation( 'subscriptions' ) ); ?>
</h2>

<table class="woocommerce-table woocommerce-table--order-details shop_table order_details sublium-subscriptions-table" style="width:100%">
	<thead>
	<tr>
		<th><?php echo esc_html( Language::get_translation( 'id' ) ); ?></th>
		<th><?php echo esc_html( Language::get_translation( 'next-payment' ) ); ?></th>
		<th><?php echo esc_html( Language::get_translation( 'total' ) ); ?></th>
		<th></th>
	</tr>
	</thead>
	<tbody>
	<?php
	// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template foreach variables are scoped locally.
	foreach ( $subscriptions as $subscription_data ) :
		$subscription = sublium_get_subscription( $subscription_data['id'] );
		// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
		?>
		<tr>
			<td>#<?php echo esc_html( $subscription->get_id() ); ?></td>
		<td>
			<?php
			// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variable scoped locally.
			$next_payment_date = $subscription->get_next_payment_date();
			echo esc_html( ! empty( $next_payment_date ) ? Dates::get_date_to_display( $next_payment_date ) : '-' );
			// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
			?>
		</td>
			<td><?php echo wp_kses_post( $subscription->get_price( $subscription->get_totals() ) ); ?></td>
			<td>
				<div class="sublium-view-subscription-buttons">
					<a class="sublium-view-subscription-button" href="
					<?php
					echo esc_url( $end_point_url );
					?>
					"><?php echo esc_html( Language::get_translation( 'view' ) ); ?></a>
				</div>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
