<?php
use Sublium_WCS\Includes\Helpers\Language;
use Sublium_WCS\Includes\database\Subscriptions as SubscriptionsDB;
use Sublium_WCS\Includes\Helpers\Dates;

if ( ! defined( 'ABSPATH' ) ) {
	return;
}
/**
 * @var $order WC_Order;
 */
if ( ! $order instanceof WC_Order ) {
	return;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
$subscriptionsDB = new SubscriptionsDB();
$subscriptions   = $subscriptionsDB->read(
	array(
		'parent_order_id' => $order->get_id(),
	),
	''
);
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

if ( empty( $subscriptions ) ) {
	return;
}
?>
<div style="margin-bottom: 40px;">
	<h2><?php echo esc_html( Language::get_translation( 'subscription-information' ) ); ?></h2>
	<table class="td" cellspacing="0" cellpadding="6" style="width: 100%; font-family: 'Helvetica Neue', Helvetica, Roboto, Arial, sans-serif;" border="1">
		<thead>
		<tr>
			<th class="td" scope="col"><?php echo esc_html( Language::get_translation( 'id' ) ); ?></th>
			<th class="td" scope="col"><?php echo esc_html( Language::get_translation( 'start-date' ) ); ?></th>
			<th class="td" scope="col"><?php echo esc_html( Language::get_translation( 'end-date' ) ); ?></th>
			<th class="td" scope="col"><?php echo esc_html( Language::get_translation( 'recurring-total' ) ); ?></th>
		</tr>
		</thead>
		<tbody>
		<?php
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template foreach variables are scoped locally.
		foreach ( $subscriptions as $subscription ) {
			$subscription_instance    = new \Sublium_WCS\Includes\Controller\Subscriptions\Subscription( $subscription['id'] );
			$billing_frequency_string = \Sublium_WCS\Includes\Helpers\Data::get_subscription_period_strings( $subscription_instance->get_meta( 'billing_frequency' ), Dates::get_billing_interval_string( $subscription_instance->get_meta( 'billing_interval' ) ) );
		// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound


			?>
			<tr>
				<td>#<?php echo intval( $subscription_instance->get_id() ); ?></td>
				<td><?php echo esc_html( Dates::get_date_to_display( $subscription_instance->get_created_at() ) ); ?></td>
				<td><?php echo esc_html( Dates::get_date_to_display( $subscription_instance->get_end_date() ) ); ?></td>
				<td>
					<p><?php echo wp_kses_post( wc_price( $subscription_instance->get_totals(), array( 'currency' => $subscription_instance->get_currency() ) ) . ' / ' . esc_html( $billing_frequency_string ) ); ?></p>
					<span><?php printf( esc_html( Language::get_translation( 'next-payment-s' ) ), esc_html( Dates::get_date_to_display( $subscription_instance->get_next_payment_date() ) ) ); ?></span>
				</td>
			</tr>
			<?php

		}
		?>
		</tbody>
	</table>
</div>

