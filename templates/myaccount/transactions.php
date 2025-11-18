<?php

/**
 * Template for displaying transaction history
 *
 * @package Sublium
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
use Sublium_WCS\Includes\Helpers\Language;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;
use Sublium_WCS\Includes\Helpers\Template;

/**
 * @var array $subscriptions
 */
?>
<div class="sublium-transaction-history">
	<?php
	// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
	$items_per_page = 3;
	$current_page   = 1;
	foreach ( $subscriptions as $subscription_data ) {
		$subscription = sublium_get_subscription( $subscription_data['id'] );

		// Get all orders for counting
		$all_orders = SubscriptionHelper::get_subscription_orders(
			$subscription,
			array(
				'status' => array(),
				'limit'  => - 1,
				'single' => false,
			)
		);

		if ( empty( $all_orders ) ) {
			continue;
		}

		$total_orders = count( $all_orders );
		$total_pages  = ceil( $total_orders / $items_per_page );

		// Get paginated orders
		$orders = SubscriptionHelper::get_subscription_orders(
			$subscription,
			array(
				'status' => array(),
				'limit'  => $items_per_page,
				'page'   => 1,
				'single' => false,
			)
		);
		// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
		?>
		<div class="sublium-accordion">
			<div class="sublium-accordion-header">
				<?php if ( 3 === $subscription->get_plan_type() ) : ?>
					<span><?php echo esc_html( Language::get_translation( 'installment-id' ) ); ?> : #<?php echo esc_html( $subscription->get_id() ); ?></span>
				<?php else : ?>
					<span><?php echo esc_html( Language::get_translation( 'subscription-id' ) ); ?> : #<?php echo esc_html( $subscription->get_id() ); ?></span>
				<?php endif; ?>
				<span class="dashicons dashicons-arrow-down-alt2"></span>
			</div>
			<div class="sublium-accordion-content">
				<div class="sublium-subscription-container">
					<table class="sublium-subscription-table">
						<thead>
						<tr>
							<th><?php echo esc_html( Language::get_translation( 'id' ) ); ?></th>
							<th><?php echo esc_html( Language::get_translation( 'transaction-id' ) ); ?></th>
							<th><?php echo esc_html( Language::get_translation( 'amount' ) ); ?></th>
							<?php
							// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
							$column_name = Language::get_translation( 'order-date' );
							// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
							?>
							<th><?php echo esc_html( $column_name ); ?></th>
							<th><?php echo esc_html( Language::get_translation( 'status' ) ); ?></th>
						</tr>
						</thead>
						<tbody class="sublium-transaction-order-body" data-subscription-id="<?php echo esc_attr( $subscription->get_id() ); ?>">
						<?php
						// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
						Template::get( 'myaccount/modal/transaction-items', array( 'orders' => $orders ) )
						?>
						</tbody>
					</table>

					<?php
						// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
					// Show pagination only if there are more items than initial limit (3)
					// After per-page changes, pagination will always be visible via AJAX
					if ( $total_orders > $items_per_page ) {
						Template::get(
							'myaccount/modal/transaction-paginations',
							array(
								'total_pages'  => $total_pages,
								'subscription' => $subscription,
								'current_page' => $current_page,
								'per_page'     => $items_per_page,
								'all_orders'   => $all_orders,
								'total_orders' => $total_orders,
							)
						);
					}
					?>


				</div>
			</div>
		</div>
	<?php } ?>
</div>
