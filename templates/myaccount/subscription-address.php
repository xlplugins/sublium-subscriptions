<?php

/**
 * Template for displaying subscription address
 *
 * @package Sublium
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
use Sublium_WCS\Includes\Helpers\Language;
use Sublium_WCS\Includes\Helpers\Dates;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;

/**
 * @var \Sublium_WCS\Includes\Controller\Subscriptions\Subscription $subscription
 */
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
$shipping_address = $subscription->get_shipping_address();
$billing_address  = $subscription->get_billing_address();
$payment_method   = SubscriptionHelper::get_payment_method( $subscription );
$trial_day        = $subscription->get_trial();
$sign_up_fee      = $subscription->get_signup_fee();
$plan_type        = $subscription->get_plan_type();
$downpayment      = $subscription->get_downpayment();
$end_date         = $subscription->get_end_date();
if ( $subscription->get_status() === Subscription::STATUSES['PENDING_CANCEL'] ) {
	$end_date = $subscription->get_next_payment_date_only();
}
$need_shipping_address = \Sublium_WCS\Includes\Helpers\Subscription::subsciption_need_shipping( $subscription );
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>

<div class="sublium-info-grid">
	<div class="sublium-row-wrap">
		<?php if ( ! empty( $shipping_address ) && $need_shipping_address ) : ?>
			<div>
				<p class="sublium-address-title"><?php esc_html_e( 'Shipping Address', 'sublium-subscriptions-for-woocommerce' ); ?></p>
				<p class="sublium-address-line"><?php echo wp_kses_post( $shipping_address ); ?></p>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $billing_address ) ) : ?>
			<div>
				<p class="sublium-address-title"><?php esc_html_e( 'Billing Address', 'sublium-subscriptions-for-woocommerce' ); ?></p>
				<p class="sublium-address-line"><?php echo wp_kses_post( $billing_address ); ?></p>
			</div>
		<?php endif; ?>
	</div>

	<div class="sublium-row-wrap">
		<div>
			<p class="sublium-address-title"><?php echo esc_html( Language::get_translation( 'created-on' ) ); ?></p>
			<p class="sublium-address-line"><?php echo esc_html( Dates::get_date_to_display( $subscription->get_created_at() ) ); ?></p>
		</div>

		<div>
			<p class="sublium-address-title"><?php echo esc_html( Language::get_translation( 'payment-method' ) ); ?></p>
			<p class="sublium-address-line"><?php echo esc_html( $payment_method['payment_method_string'] ); ?></p>
		</div>

		<?php if ( $plan_type === 3 ) : ?>
			<div>
				<p class="sublium-address-title"><?php echo esc_html( Language::get_translation( 'no-of-installments-paid' ) ); ?></p>
				<p class="sublium-address-line">
					<?php
					// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
					$total_installments = $subscription->get_meta( 'billing_length' );

					// if status is complete then show no of installments paid as billing length
					if ( $subscription->get_status() === Subscription::STATUSES['COMPLETED'] ) {
						$no_of_paid_installments = $total_installments;
					} else {
						$remaining_days          = $subscription->get_plan()->get_remaining_pending_amount_pay_day( $subscription->get_created_at() );
						$no_of_paid_installments = $subscription->get_successful_payment_count() + ( $remaining_days < 1 ? 1 : 0 );
					}
					// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
					echo esc_html( sprintf( '%d / %d', $no_of_paid_installments, $total_installments ) );
					?>
				</p>
			</div>

			<div>
				<p class="sublium-address-title"><?php echo esc_html( Language::get_translation( 'installments-amount' ) ); ?></p>
				<p class="sublium-address-line">
					<?php
					// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
					$installment_amount = $subscription->get_totals();
					// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
					echo wp_kses_post( $subscription->get_price( $installment_amount ) );
					?>
				</p>
			</div>
		<?php endif; ?>

		<?php
		if ( $trial_day > 0 ) :
			// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
			if ( $subscription->get_status() === Subscription::STATUSES['TRIALING'] ) {
				$trial_end_date = $subscription->get_next_payment_date_only();
				// calculate the trial days left from the trial end date
				$current_time       = time();
				$trial_end_time     = strtotime( $trial_end_date );
				$days_left          = max( 0, ceil( ( $trial_end_time - $current_time ) / DAY_IN_SECONDS ) );
				$formatted_end_date = date_i18n( 'j M Y', $trial_end_time );
				// translators: %1$d: days left, %2$s: formatted end date.
				$trial_text = sprintf( __( '%1$d days left (ends %2$s)', 'sublium-subscriptions-for-woocommerce' ), $days_left, $formatted_end_date );
			} else {
				$trial_text = $trial_day . ' ' . _n( 'Day', 'Days', $trial_day, 'sublium-subscriptions-for-woocommerce' ) . ' (' . __( 'Completed', 'sublium-subscriptions-for-woocommerce' ) . ')';
			}
			// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
			?>
			<div>
				<p class="sublium-address-title"><?php echo esc_html( Language::get_translation( 'trial' ) ); ?></p>
				<p class="sublium-address-line">
					<?php echo esc_html( $trial_text ); ?>
				</p>
			</div>
		<?php endif; ?>

		<?php if ( $sign_up_fee > 0 ) : ?>
			<div>
				<p class="sublium-address-title"><?php echo esc_html( Language::get_translation( 'sign-up' ) ); ?></p>
				<p class="sublium-address-line"><?php echo wp_kses_post( $subscription->get_price( $sign_up_fee ) ); ?></p>
			</div>
		<?php endif; ?>

		<?php if ( $plan_type === 3 && $downpayment > 0 ) : ?>
			<div>
				<p class="sublium-address-title"><?php echo esc_html( Language::get_translation( 'down-payment' ) ); ?></p>
				<p class="sublium-address-line"><?php echo wp_kses_post( $subscription->get_price( $downpayment ) ); ?></p>
			</div>
		<?php endif; ?>
	<?php if ( ! empty( $end_date ) && $subscription->get_status() !== Subscription::STATUSES['COMPLETED'] ) : ?>
		<div>
			<p class="sublium-address-title"><?php echo esc_html( Language::get_translation( 'ends-on' ) ); ?></p>
			<p class="sublium-address-line"><?php echo esc_html( Dates::get_date_to_display_only( $end_date ) ); ?></p>
		</div>
	<?php endif; ?>
	</div>
</div>
