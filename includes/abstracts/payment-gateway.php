<?php

namespace Sublium_WCS\Includes\Abstracts;

use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * Abstract Payment Gateway class
 *
 * This class serves as the foundation for all payment gateways in the Sublium system.
 * Each payment gateway must extend this class and implement its abstract methods.
 *
 * @since 1.0.0
 */
abstract class Payment_Gateway {

	/**
	 * Gateway ID
	 *
	 * @var string
	 * @since 1.0.0
	 */
	public $id;

	/**
	 * Features supported by this gateway
	 *
	 * @var array
	 * @since 1.0.0
	 */
	public $supports = array();

	protected $is_main_gateway = true;

	protected $icon = '';

	protected $banner_link = '';

	public $priority = 999;

	public $is_external = false;

	/**
	 * Constructor
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		// Base constructor
	}


	/**
	 * Get the WC Gateway Title
	 *
	 * @return string
	 */
	public function get_title() {
		return '';
	}

	/**
	 * Get the Gateway Description
	 *
	 * @return string
	 */
	public function get_description() {
		return '';
	}

	/**
	 * Return gateway mode selected by admin
	 *
	 * @return int 1 for onsite, 2 for offsite
	 * @since 1.0.0
	 */
	public function get_gateway_mode() {
		return 1;
	}

	/**
	 * Check if the gateway supports a tokenization or Reference Transactions
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public function can_support_token() {
		return false;
	}

	/**
	 * Get the gateway ID
	 *
	 * @return string The gateway ID
	 * @since 1.0.0
	 */
	public function get_id() {
		return $this->id;
	}

	/**
	 * Check if the gateway supports a specific feature
	 *
	 * @param string $feature The feature to check
	 *
	 * @return bool Whether the feature is supported
	 * @since 1.0.0
	 */
	public function supports( $feature ) {
		return in_array( $feature, $this->supports, true );
	}


	/**
	 * Get the WooCommerce payment gateway instance
	 *
	 * @return \WC_Payment_Gateway|\FKWCS\Gateway\Stripe\CreditCard|null The WooCommerce gateway instance
	 * @since 1.0.0
	 */
	public function get_wc_gateway() {
		global $woocommerce;
		$gateways = $woocommerce->payment_gateways->payment_gateways();

		return isset( $gateways[ $this->id ] ) ? $gateways[ $this->id ] : null;
	}

	/**
	 * Process renewal payment for a subscription
	 *
	 * This method processes a renewal payment for the given subscription and order.
	 * It should handle payment processing, error handling, and retries if necessary.
	 *
	 * @param Subscription $local_subscription The subscription being processed
	 * @param \WC_Order    $renewal_order The renewal order
	 * @param bool         $retry Whether to retry failed payments
	 * @param mixed        $previous_error Previous error if retrying
	 * @param int          $user_type The user type (e.g., CUSTOMER, SYSTEM)
	 *
	 * @return array|void Response data on success, or throw exception on failure
	 * @throws \Exception If the payment processing fails
	 * @since 1.0.0
	 */
	public function process_renewal_payment( $local_subscription, $renewal_order, $retry = true, $previous_error = false, $user_type = 0 ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		throw new \Exception( __FUNCTION__ . ' must be overridden in a sub-class.', 1 );
	}

	/**
	 * Validate subscription meta
	 *
	 * This method validates whether the necessary payment meta information
	 * exists on the order for processing subscriptions.
	 *
	 * @param \WC_Order $order The order object
	 *
	 * @return bool Whether meta is valid
	 * @since 1.0.0
	 */
	public function maybe_validate_meta( $order ) {
		return ! empty( $order->get_meta( '_fkwcs_source_id' ) ) || ! empty( $order->get_transaction_id() );
	}

	/**
	 * Update subscription meta from order
	 *
	 * This method updates the subscription with payment meta information
	 * from the order, such as payment tokens or source IDs.
	 *
	 * @param Subscription $subscription The subscription object
	 * @param \WC_Order    $order The order object
	 *
	 * @return Subscription The updated subscription
	 * @since 1.0.0
	 */
	public function maybe_update_meta( $subscription, $order ) {
		$token = $order->get_meta( '_fkwcs_source_id' );
		if ( ! empty( $token ) ) {
			$subscription->update( '_fkwcs_source_id', $token );
		}

		return $subscription;
	}

	/**
	 * Get payment data for display
	 *
	 * This method returns payment data for the subscription,
	 * such as the payment method name, card details, etc.
	 *
	 * @param Subscription $subscription The subscription object
	 *
	 * @return array Payment data
	 * @since 1.0.0
	 */
	public function get_payment_data( $subscription ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return array();
	}

	/**
	 * Check if this gateway can pause subscriptions
	 *
	 * Determines whether the gateway supports pausing subscriptions.
	 * This is used to conditionally display pause options in the UI.
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether pausing is supported
	 * @since 1.0.0
	 */
	public function can_pause( $subscription = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return true;
	}

	/**
	 * Check if this gateway can resume paused subscriptions
	 *
	 * Determines whether the gateway supports resuming paused subscriptions.
	 * This is used to conditionally display resume options in the UI.
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether resuming is supported
	 * @since 1.0.0
	 */
	public function can_resume( $subscription = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return true;
	}

	/**
	 * Check if this gateway can cancel subscriptions
	 *
	 * Determines whether the gateway supports cancelling subscriptions.
	 * This is used to conditionally display cancel options in the UI.
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether cancellation is supported
	 * @since 1.0.0
	 */
	public function can_cancel( $subscription = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return true;
	}

	/**
	 * Check if this gateway can reactivate cancelled subscriptions
	 *
	 * Determines whether the gateway supports reactivating cancelled subscriptions.
	 * This is used to conditionally display reactivate options in the UI.
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether reactivation is supported
	 * @since 1.0.0
	 */
	public function can_reactivate( $subscription = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return true;
	}

	/**
	 * Check if this gateway can process refunds for subscriptions
	 *
	 * Determines whether the gateway supports processing refunds.
	 * This is used to conditionally display refund options in the UI.
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether refunds are supported
	 * @since 1.0.0
	 */
	public function can_refund( $subscription = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return true;
	}

	/**
	 * Check if this gateway supports adding new payment methods
	 *
	 * Determines whether the gateway supports adding new payment methods
	 * for existing subscriptions.
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether adding payment methods is supported
	 * @since 1.0.0
	 */
	public function can_add_payment_method( $subscription = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return false;
	}

	/**
	 * Check if this gateway supports early renewals
	 *
	 * Determines whether the gateway supports processing early renewals
	 * for subscriptions before the scheduled renewal date.
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether early renewals are supported
	 * @since 1.0.0
	 */
	public function support_early_renewal( $subscription = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return true;
	}

	/**
	 * Check if this gateway supports upgrading or downgrading subscriptions
	 *
	 * Determines whether the gateway supports changing subscription plans
	 * by upgrading to a higher tier or downgrading to a lower tier.
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether upgrading/downgrading is supported
	 * @since 1.0.0
	 */
	public function support_downgrade_upgrade( $subscription = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return true;
	}

	/**
	 * Check if this gateway supports updating subscription frequency
	 *
	 * Determines whether the gateway supports changing the billing interval
	 * or period for a subscription (e.g., monthly to yearly).
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether frequency updates are supported
	 * @since 1.0.0
	 */
	public function can_update_frequency( $subscription = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return true;
	}

	/**
	 * Check if this gateway supports rescheduling payment dates
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether rescheduling is supported
	 * @since 1.0.0
	 */
	public function can_reschedule_payment( $subscription = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return true;
	}

	/**
	 * Check if this gateway supports adding items to subscriptions
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether adding items is supported
	 * @since 1.0.0
	 */
	public function can_add_item( $subscription = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return true;
	}

	/**
	 * Check if this gateway supports removing items from subscriptions
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether removing items is supported
	 * @since 1.0.0
	 */
	public function can_remove_item( $subscription = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return true;
	}

	/**
	 * Check if this gateway supports modifying item prices
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether modifying item prices is supported
	 * @since 1.0.0
	 */
	public function can_modify_item_price( $subscription = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return true;
	}

	/**
	 * Check if this gateway supports adding fees to subscriptions
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether adding fees is supported
	 * @since 1.0.0
	 */
	public function can_add_fee( $subscription = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return true;
	}

	/**
	 * Check if this gateway supports skipping payments
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether skipping payments is supported
	 * @since 1.0.0
	 */
	public function can_skip_payment( $subscription = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return true;
	}


	/**
	 * Check if this gateway supports changing the payment method
	 *
	 * Determines whether the gateway supports changing the payment method
	 * for an existing subscription (e.g., switching from one card to another).
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether payment method changes are supported
	 * @since 1.0.0
	 */
	public function can_change_payment_method( $subscription = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return true;
	}

	/**
	 * Display a checkbox to allow users to update all subscriptions payment method
	 * with new payment method when adding a payment method.
	 *
	 * This method should be overridden by gateway implementations to provide
	 * gateway-specific checkbox display logic.
	 *
	 * @since 1.0.0
	 */
	public function display_update_subs_payment_checkout() {
		$subs_statuses       = apply_filters( 'sublium_wcs_update_subs_payment_method_card_statuses', array( 'active', 'trialing' ) );
		$user_id             = get_current_user_id();
		$has_subscription    = $this->user_has_subscription( $user_id, $subs_statuses );
		$is_add_payment_page = is_add_payment_method_page();

		$update_payment_method = filter_input( INPUT_GET, 'sublium_update_payment_method', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		$is_checked            = 'yes' === $update_payment_method;
		if ( apply_filters( 'sublium_wcs_display_update_subs_payment_method_card_checkbox', true ) &&
			$has_subscription &&
			$is_add_payment_page ) {

			$label = esc_html(
				apply_filters(
					'sublium_save_to_subs_text',
					__( 'Update the Payment Method used for all of my active subscriptions.', 'sublium-subscriptions-for-woocommerce' )
				)
			);
			$id    = sprintf( 'sublium-%s-update-subs-payment-method-card', $this->id );

			$class = array();
			if ( $is_checked ) {
				$class[] = 'sublium-update-payment-method-force-checked';
			}
			// Add a wrapper div with gateway-specific class for JavaScript targeting
			echo '<div class="sublium-gateway-checkbox" data-gateway="' . esc_attr( $this->id ) . '" style="display: none;">';
			woocommerce_form_field(
				$id,
				array(
					'type'    => 'checkbox',
					'class'   => $class,
					'label'   => $label,
					'default' => apply_filters( 'sublium_wcs_save_to_subs_checked', $is_checked ),
				)
			);
			echo '</div>';
		}
	}


	/**
	 * Handle successful payment method addition for updating subscriptions.
	 *
	 * This method should be overridden by gateway implementations to provide
	 * gateway-specific handling of payment method updates for subscriptions.
	 *
	 * @param int $token_id The ID of the newly created payment token.
	 * @since 1.0.0
	 */
	public function handle_add_payment_method_success( $token_id ) {
		$token = \WC_Payment_Tokens::get( $token_id );
		if ( ! $token || ! current_user_can( 'read' ) ) {
			return;
		}

		// WooCommerce handles nonce verification for add_payment_method action
		$subscription_id_param = filter_input( INPUT_POST, 'sublium_wcs_change_payment_subscription_id', FILTER_SANITIZE_NUMBER_INT );

		// Check if this is for changing payment method of a specific subscription
		if ( ! empty( $subscription_id_param ) ) {
			$subscription_id = absint( $subscription_id_param );

			$this->handle_change_payment_method_for_subscription( $token_id, $subscription_id );
			return;
		}

		// Original functionality for updating all subscriptions
		if ( ! isset( $post_data[ 'sublium-' . $this->id . '-update-subs-payment-method-card' ] ) ) {
			return;
		}

		$customer_id          = get_current_user_id();
		$subs_statuses        = apply_filters( 'sublium_wcs_update_subs_payment_method_card_statuses', array( 'active', 'trialing' ) );
		$active_subscriptions = $this->get_user_active_subscriptions( $customer_id, $subs_statuses );

		if ( empty( $active_subscriptions ) ) {
			return;
		}

		$updated_count = 0;

		// Update all active subscriptions
		foreach ( $active_subscriptions as $subscription ) {
			if ( ! $subscription || ! $subscription->exists ) {
				continue;
			}

			// Get current payment token from subscription
			$current_payment_meta = \Sublium_WCS\Includes\Helpers\Payment_Tokens::get_subscription_payment_meta( $subscription, $subscription->get_gateway() );
			$old_token            = null;

			if ( is_array( $current_payment_meta ) ) {
				foreach ( $current_payment_meta as $meta ) {
					foreach ( $meta as $meta_key => $meta_data ) {
						$token_value = $meta_data['value'];
						$tokens      = \WC_Payment_Tokens::get_customer_tokens( $customer_id, $subscription->get_gateway() );
						foreach ( $tokens as $existing_token ) {
							if ( $existing_token->get_token() === $token_value ) {
								$old_token = $existing_token;
								break 2;
							}
						}
					}
				}
			}

			// Update the subscription payment method
			if ( $old_token ) {
				$updated = \Sublium_WCS\Includes\Helpers\Payment_Tokens::update_subscription_token( $subscription, $token, $old_token );
			} else {
				// If no old token found, just update the subscription meta directly
				$common_meta_keys = array( '_fkwcs_source_id', '_stripe_source_id', '_square_source_id', '_paypal_billing_agreement_id' );

				// Clear existing payment meta first
				foreach ( $common_meta_keys as $meta_key ) {
					$subscription->update( $meta_key, '' );
				}

				// Set the new token for the appropriate gateway
				$gateway_id         = $token->get_gateway_id();
				$meta_key_to_update = '';

				// Determine the correct meta key based on gateway
				switch ( $gateway_id ) {
					case 'fkwcs_stripe':
						$meta_key_to_update = '_fkwcs_source_id';
						break;
					case 'stripe':
						$meta_key_to_update = '_stripe_source_id';
						break;
					case 'square':
						$meta_key_to_update = '_square_source_id';
						break;
					case 'paypal':
						$meta_key_to_update = '_paypal_billing_agreement_id';
						break;
					default:
						// Fallback to fkwcs_source_id for unknown gateways
						$meta_key_to_update = '_fkwcs_source_id';
						break;
				}

				// Update only the appropriate meta key
				if ( ! empty( $meta_key_to_update ) ) {
					$subscription->update( $meta_key_to_update, $token->get_token() );
				}

				// Update customer ID
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Legacy hook for backward compatibility with previous plugin versions.
				$customer_key           = apply_filters( 'fkwcs_stripe_customer_key', '_fkwcs_customer_id' );
				$customer_id_from_token = $token->get_meta( 'stripe_customer_id' );
				if ( ! empty( $customer_id_from_token ) ) {
					$subscription->update( $customer_key, $customer_id_from_token );
				}

				$subscription->save();
				$updated = true;
			}

			if ( $updated ) {
				// Log the activity
				\Sublium_WCS\Includes\Helpers\Subscription::create_activity(
					$subscription->get_id(),
					array(
						'object_type' => \Sublium_WCS\Includes\Helpers\Subscription::ACTIVITY_OBJECT_TYPE['PAYMENT'],
						'action'      => \Sublium_WCS\Includes\Helpers\Subscription::ACTIVITY_ACTION['MODIFIED'],
						'new_value'   => $token->get_token(),
						'old_value'   => $old_token ? $old_token->get_token() : '',
						'user_type'   => 0, // Customer initiated
					),
					__( 'Payment method updated for all subscriptions', 'sublium-subscriptions-for-woocommerce' )
				);

				++$updated_count;
			}
		}
	}

	/**
	 * Handle change payment method for a specific subscription.
	 *
	 * @param int $token_id The ID of the newly created payment token.
	 * @param int $subscription_id The subscription ID to update.
	 * @since 1.0.0
	 */
	protected function handle_change_payment_method_for_subscription( $token_id, $subscription_id ) {

		$token = \WC_Payment_Tokens::get( $token_id );
		if ( ! $token ) {
			return;
		}

		$subscription = sublium_get_subscription( $subscription_id );
		if ( ! $subscription || ! $subscription->exists ) {
			return;
		}

		// Verify the subscription belongs to the current user
		$customer_id = get_current_user_id();
		if ( $subscription->get_user_id() !== $customer_id ) {
			return;
		}

		// Always use subscription's gateway to find the old token, since that's where the payment meta is stored
		// The subscription's gateway reflects where the current payment source is stored
		$gateway_to_use = $subscription->get_gateway();

		// Get current payment meta from subscription
		$current_payment_meta = \Sublium_WCS\Includes\Helpers\Payment_Tokens::get_subscription_payment_meta( $subscription, $gateway_to_use );

		$old_token       = null;
		$old_token_value = '';

		// Find the old token by matching the token value from subscription meta
		if ( is_array( $current_payment_meta ) ) {
			foreach ( $current_payment_meta as $meta ) {
				foreach ( $meta as $meta_key => $meta_data ) {
					$token_value     = $meta_data['value'];
					$old_token_value = $token_value;

					// Get all customer tokens for this gateway
					$tokens = \WC_Payment_Tokens::get_customer_tokens( $customer_id, $gateway_to_use );

					foreach ( $tokens as $existing_token ) {
						if ( $existing_token->get_token() === $token_value ) {
							$old_token = $existing_token;
							break 2;
						}
					}
				}
			}
		}

		$updated = false;

		// Update the subscription payment method
		if ( $old_token ) {
			$updated = \Sublium_WCS\Includes\Helpers\Payment_Tokens::update_subscription_token( $subscription, $token, $old_token );
		} else {

			// If no old token found, update the subscription meta directly
			$common_meta_keys = array( '_fkwcs_source_id', '_stripe_source_id', '_square_source_id', '_paypal_billing_agreement_id' );

			// Clear existing payment meta first
			foreach ( $common_meta_keys as $meta_key ) {
				$subscription->update( $meta_key, '' );
			}

			// Set the new token for the appropriate gateway
			$gateway_id         = $token->get_gateway_id();
			$meta_key_to_update = '';

			// Determine the correct meta key based on gateway
			switch ( $gateway_id ) {
				case 'fkwcs_stripe':
					$meta_key_to_update = '_fkwcs_source_id';
					break;
				case 'stripe':
					$meta_key_to_update = '_stripe_source_id';
					break;
				case 'square':
					$meta_key_to_update = '_square_source_id';
					break;
				case 'paypal':
					$meta_key_to_update = '_paypal_billing_agreement_id';
					break;
				default:
					// Fallback to fkwcs_source_id for unknown gateways
					$meta_key_to_update = '_fkwcs_source_id';
					break;
			}

			// Update only the appropriate meta key
			if ( ! empty( $meta_key_to_update ) ) {
				$subscription->update( $meta_key_to_update, $token->get_token() );
			}

			// Update customer ID
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Legacy hook for backward compatibility with previous plugin versions.
			$customer_key           = apply_filters( 'fkwcs_stripe_customer_key', '_fkwcs_customer_id' );
			$customer_id_from_token = $token->get_meta( 'stripe_customer_id' );
			if ( ! empty( $customer_id_from_token ) ) {
				$subscription->update( $customer_key, $customer_id_from_token );
			}

			// If gateway mismatch, also update the subscription's gateway
			if ( $token->get_gateway_id() !== $subscription->get_gateway() ) {
				$subscription->update( 'gateway', $token->get_gateway_id() );
			}

			$subscription->save();
			$updated = true;

		}

		if ( $updated ) {
			// Log the activity
			\Sublium_WCS\Includes\Helpers\Subscription::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => \Sublium_WCS\Includes\Helpers\Subscription::ACTIVITY_OBJECT_TYPE['PAYMENT'],
					'action'      => \Sublium_WCS\Includes\Helpers\Subscription::ACTIVITY_ACTION['MODIFIED'],
					'new_value'   => $token->get_token(),
					'old_value'   => $old_token ? $old_token->get_token() : $old_token_value,
					'user_type'   => 0, // Customer initiated
				),
				__( 'Payment method updated for subscription', 'sublium-subscriptions-for-woocommerce' )
			);

			// Set success message and redirect to subscription page
			$subscription_url = add_query_arg( 'sublium_subscription', $subscription_id, wc_get_account_endpoint_url( 'sublium-subscriptions-for-woocommerce' ) );
			$redirect_url     = add_query_arg( 'payment_method_updated', '1', $subscription_url );

			wp_safe_redirect( $redirect_url );
			exit;
		}
	}

	/**
	 * Check if user has active subscriptions.
	 *
	 * @param int   $user_id User ID.
	 * @param array $statuses Array of subscription statuses to check.
	 * @return bool True if user has active subscriptions.
	 * @since 1.0.0
	 */
	protected function user_has_subscription( $user_id, $statuses = array( 'active', 'trialing' ) ) {
		$active_subscriptions = $this->get_user_active_subscriptions( $user_id, $statuses );
		return ! empty( $active_subscriptions );
	}

	/**
	 * Get user's active subscriptions.
	 *
	 * @param int   $user_id User ID.
	 * @param array $statuses Array of subscription statuses to check.
	 * @return array Array of active subscriptions.
	 * @since 1.0.0
	 */
	public function get_user_active_subscriptions( $user_id, $statuses = array( 'active', 'trialing' ) ) {
		global $wpdb;

		$subscription_table = esc_sql( $wpdb->prefix . 'sublium_wcs_subscriptions' );

		// Convert status names to numeric values
		$numeric_statuses = array();
		foreach ( $statuses as $status ) {
			switch ( $status ) {
				case 'active':
					$numeric_statuses[] = absint( \Sublium_WCS\Includes\Controller\Subscriptions\Subscription::STATUSES['ACTIVE'] );
					break;
				case 'trialing':
					$numeric_statuses[] = absint( \Sublium_WCS\Includes\Controller\Subscriptions\Subscription::STATUSES['TRIALING'] );
					break;
			}
		}

		if ( empty( $numeric_statuses ) ) {
			return array();
		}

		$subscription_ids = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . esc_sql( $subscription_table ) . ' WHERE user_id = %d AND status IN (' . implode( ',', array_fill( 0, count( $numeric_statuses ), '%d' ) ) . ')', ...array_merge( array( $user_id ), array_map( 'esc_sql', $numeric_statuses ) ) ) );// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$subscriptions = array();
		foreach ( $subscription_ids as $subscription_id ) {
			$subscription = sublium_get_subscription( $subscription_id );
			if ( $subscription && $subscription->exists ) {
				$subscriptions[] = $subscription;
			}
		}

		return $subscriptions;
	}

	/**
	 * Check if this gateway supports skipping orders
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether skipping orders is supported
	 * @since 1.0.0
	 */
	public function can_skip_order( $subscription = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return true;
	}

	public function delete_subscription( $subscription ) {//phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable

		return true;
	}

	/**
	 * Return whether this gateway is the main gateway(Stripe, Square, etc.)
	 *
	 * @return bool|mixed
	 */
	public function is_main_gateway() {
		return $this->is_main_gateway;
	}

	/**
	 * Returns the link for the main gateway banner
	 *
	 * @return string
	 */
	public function is_main_gateway_banner_link() {
		return $this->banner_link;
	}

	/**
	 * Returns the icon for gateway
	 *
	 * @return string
	 */
	public function get_icon() {
		return $this->icon;
	}
	abstract public function process_upgrade_payment( $subscription, $order );
	public function get_tags() {
		return array();
	}

	public function get_notice() {
		return array();
	}

	/**
	 * Check if the gateway is enabled in WooCommerce
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	protected function is_gateway_enabled() {
		$wc_gateway = $this->get_wc_gateway();
		return $wc_gateway && $wc_gateway->enabled === 'yes';
	}

	/**
	 * Get array of unsupported features for this gateway
	 *
	 * This method returns an array of feature names that are not supported
	 * by this gateway. Each gateway can override this method to specify
	 * which features are unsupported based on gateway capabilities or mode.
	 *
	 * Common feature names include:
	 * - 'cancel': Cancel subscription
	 * - 'pause': Pause subscription
	 * - 'resume': Resume paused subscription
	 * - 'activate': Activate/reactivate cancelled subscription
	 * - 'resubscribe': Resubscribe to cancelled subscription
	 * - 'update_frequency': Update billing frequency/interval
	 * - 'reschedule_payment': Reschedule payment date
	 * - 'add_item': Add items to subscription
	 * - 'remove_item': Remove items from subscription
	 * - 'modify_item_price': Modify item prices
	 * - 'add_fee': Add fees to subscription
	 * - 'skip_payment': Skip a payment
	 * - 'skip_order': Skip an order
	 * - 'change_payment_method': Change payment method
	 * - 'early_renewal': Process early renewal
	 * - 'downgrade_upgrade': Upgrade or downgrade subscription
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return array Array of unsupported feature names
	 * @since 1.0.0
	 */
	public function unsupported_feature( $subscription = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return array();
	}
}
