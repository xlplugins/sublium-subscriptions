<?php

use Sublium_WCS\Includes\Helpers\Language;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;
use Sublium_WCS\Includes\Helpers\Template;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
if ( empty( $subscriptions ) ) {
	echo '<p>' . esc_html( Language::get_translation( 'you-have-no-active-subscriptions' ) ) . '</p>';

	return;
}
// Load subscription orders template
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<div class="sublium-container">
	<?php
	// Display success message for payment method update
	// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
	$payment_method_updated = filter_input( INPUT_GET, 'payment_method_updated', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
	$subscription_id_param  = filter_input( INPUT_GET, 'sublium_subscription', FILTER_SANITIZE_NUMBER_INT );
	if ( '1' === $payment_method_updated ) {
		$subscription_id = ! empty( $subscription_id_param ) ? absint( $subscription_id_param ) : 0;
		$message         = sprintf(
			// translators: %d: subscription ID.
			__( 'Payment method has been successfully updated for subscription #%d.', 'sublium-subscriptions-for-woocommerce' ),
			$subscription_id
		);
		echo '<div class="woocommerce-message" style="margin-bottom: 20px;">';
		echo '<span class="dashicons dashicons-yes"></span> ' . esc_html( $message );
		echo '</div>';
	}
	// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
	?>
	<!-- Tabs -->
	<div class="sublium-tabs">
		<button class="sublium-selected"><?php echo wp_kses_post( Language::get_translation( 'my-subscriptions' ) ); ?></button>
		<button><?php echo wp_kses_post( Language::get_translation( 'transactions-history' ) ); ?></button>
	</div>
	<div class="sublium-my-subscription sublium-active">
		<?php
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
		foreach ( $subscriptions as $subscription_data ) {
			$subscription = sublium_get_subscription( $subscription_data['id'] );
			?>
			<div class="sublium-product-section-wrapper">
				<?php
				if ( $subscription->get_status() === Subscription::STATUSES['OVERDUE'] ) {
					$renewal_order = SubscriptionHelper::get_subscription_pending_renewal_order( $subscription );

					$order_pay_url = '';
					if ( $renewal_order instanceof WC_Order ) {
						$order_pay_url = $renewal_order->get_checkout_payment_url();
					}
					if ( ! empty( $order_pay_url ) ) {
						?>
						<div class="sublium-notification-banner renewal">
							<div class="sublium-notification-content">
								<span class="dashicons dashicons-info-outline"></span>
								<?php printf( esc_html( Language::get_translation( 'renewal_due_message' ) ), esc_html( $subscription->get_id() ) ); ?>
							</div>
							<a href="<?php echo esc_url( $order_pay_url ); ?>" class="sublium-notification-btn"><?php echo esc_html( Language::get_translation( 'renew-subscription' ) ); ?></a>
						</div>
						<?php
					}
				}

				// Show notification for onhold status
				if ( $subscription->get_status() === Subscription::STATUSES['ONHOLD'] ) {
					$messages = apply_filters( 'sublium_wcs_myaccount_notice_for_onhold_subscription', array(), $subscription );
					if ( ! empty( $messages ) ) {
						?>
						<div class="sublium-notification-banner info">
						<span class="dashicons dashicons-info-outline"></span>
							<div class="sublium-notification-content">
								<?php foreach ( $messages as $item ) { ?>
									<p><?php echo wp_kses_post( $item ); ?></p>
								<?php } ?>
							</div>
						</div>
						<?php
					}
				}
				// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
				?>
				<div class="sublium-content">
					<!-- Subscription Info -->
					<?php
					Template::get( 'myaccount/subscription-info', array( 'subscription' => $subscription ) );

					do_action( 'sublium_wcs_myaccount_after_subscription_info_actions', $subscription );

					Template::get( 'myaccount/subscription-address', array( 'subscription' => $subscription ) );
					?>
					<div class="sublium-product-list">
						<?php
						Template::get( 'myaccount/subscription-items', array( 'subscription' => $subscription ) );
						?>
					</div>
				</div>
			<!-- Next Order -->
			<div class="sublium-next-order">
				<div class="sublium-order-details">
					<?php
					// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
					$next_payment_date = $subscription->get_next_order_date();

					$show_next_order_statuses = array(
						Subscription::STATUSES['TRIALING'],
						Subscription::STATUSES['ACTIVE'],
						Subscription::STATUSES['OVERDUE'],
					);
					// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
					if ( ! empty( $next_payment_date ) && in_array( $subscription->get_status(), $show_next_order_statuses, true ) ) {
						?>
						<p class="sublium-light"><?php echo esc_html( $subscription->get_plan_type() === 3 ? Language::get_translation( 'next-installment' ) : Language::get_translation( 'next-order' ) ); ?></p>
						<p>
							<span><?php echo esc_html( $next_payment_date ); ?></span>
							<?php do_action( 'sublium_wcs_myaccount_subscription_order_actions', $subscription ); ?>
						</p>
						<?php
					}
					?>
				</div>
				<?php
				Template::get( 'myaccount/subscription-order-total', array( 'subscription' => $subscription ) );
				?>
			</div>
			</div>
		<?php } ?>
	</div>
	<?php

	Template::get( 'myaccount/transactions', array( 'subscriptions' => $subscriptions ) )
	?>
</div>

<?php if ( 1 < $max_num_pages ) : ?>
	<div class="sublium-pagination">
			<div class="woocommerce-pagination woocommerce-pagination--without-numbers woocommerce-Pagination">
			<?php if ( 1 !== $current_page ) : ?>
				<a class="woocommerce-button woocommerce-button--previous woocommerce-Button woocommerce-Button--previous button" href="<?php echo esc_url( wc_get_endpoint_url( 'sublium', $current_page - 1 ) ); ?>"><?php esc_html_e( 'Previous', 'sublium-subscriptions-for-woocommerce' ); ?></a>
			<?php endif; ?>

			<?php if ( intval( $max_num_pages ) !== $current_page ) : ?>
				<a class="woocommerce-button woocommerce-button--next woocommerce-Button woocommerce-Button--next button" href="<?php echo esc_url( wc_get_endpoint_url( 'sublium', $current_page + 1 ) ); ?>"><?php esc_html_e( 'Next', 'sublium-subscriptions-for-woocommerce' ); ?></a>
			<?php endif; ?>
			</div>
	</div>
<?php endif; ?>
