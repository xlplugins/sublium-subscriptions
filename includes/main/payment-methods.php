<?php

namespace Sublium_WCS\Includes\Main;

use Sublium_WCS\Includes\Helpers\Payment_Tokens;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Plugin;
use Sublium_WCS\Includes\Helpers\Utility;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * Manage the process of deleting, adding, assigning default payment tokens associated with Sublium subscriptions
 *
 * @package  Sublium
 * @category Class
 * @author   FunnelKit
 * @since    1.0.0
 */
class Payment_Methods {
	use Instance;

	/**
	 * Initialize filters and hooks for class.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {

		// Only hook class functions if the payment token object exists
		if ( ! class_exists( 'WC_Payment_Token' ) ) {
			return;
		}

		add_filter( 'woocommerce_payment_methods_list_item', array( __CLASS__, 'flag_subscription_payment_token_deletions' ), 5, 2 );

		// This needs to run after the payment plugins had a chance to execute their delete actions.
		add_action( 'woocommerce_payment_token_deleted', array( __CLASS__, 'maybe_update_subscriptions_payment_meta' ), 11, 2 );
		add_action( 'woocommerce_payment_token_set_default', array( __CLASS__, 'display_default_payment_token_change_notice' ), 10, 2 );
		add_action( 'wp', array( __CLASS__, 'update_subscription_tokens' ) );

		add_action( 'woocommerce_before_account_payment_methods', array( __CLASS__, 'print_deleting_notices' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_frontend_scripts' ) );

		// Add checkbox for updating all subscriptions when adding payment method - handled by individual gateways
		add_action( 'woocommerce_new_payment_token', array( __CLASS__, 'handle_add_payment_method_success' ), 10, 1 );
	}

	/**
	 * Add additional query args to delete token URLs which are being used for subscription automatic payments.
	 *
	 * @param  array data about the token including a list of actions which can be triggered by the customer from their my account page
	 * @param  WC_Payment_Token payment token object
	 * @return array payment token data
	 * @since  1.0.0
	 */
	public static function flag_subscription_payment_token_deletions( $payment_token_data, $payment_token ) {
		if ( $payment_token instanceof \WC_Payment_Token && isset( $payment_token_data['actions']['delete']['url'] ) ) {
			$subscriptions = Payment_Tokens::get_subscriptions_from_token( $payment_token );

			if ( 0 < count( $subscriptions ) ) {
				$has_alternative = Payment_Tokens::customer_has_alternative_token( $payment_token );

				if ( $has_alternative ) {
					$delete_subscription_token_args = array(
						'delete_subscription_token' => $payment_token->get_id(),
						'sublium_nonce'             => wp_create_nonce( 'delete_subscription_token_' . $payment_token->get_id() ),
					);

					$payment_token_data['actions']['delete']['url'] = add_query_arg( $delete_subscription_token_args, $payment_token_data['actions']['delete']['url'] );
				} else {
					/**
					 * Allow third-party gateways to override whether the token delete button should be removed.
					 *
					 * Some gateways, like Bambora, don't allow customers to add a new card with the same card number but different expiry or cvv.
					 * This means customers updating their expiring card need to delete the existing card first before adding the new one. This
					 * isn't possible however because we prevent deleting tokens linked to active subscriptions.
					 *
					 * Gateways can use this filter to make their own checks to allow deletion.
					 *
					 * @since 1.0.0
					 *
					 * @param bool Whether the delete button should be shown for tokens linked to a subscription. true - show, false - not shown (default).
					 * @param WC_Payment_Token The payment token in question.
					 */
					if ( isset( $payment_token_data['actions']['delete'] ) && ! apply_filters( 'sublium_wcs_allow_subscription_token_deletion', false, $payment_token ) ) {
						// Cannot delete a token used for active subscriptions where there is no alternative.
						// Override the delete URL. We'll display a notice explaining why you cant delete that method instead.
						$payment_token_data['actions']['sublium_wcs_deletion_error'] = $payment_token_data['actions']['delete'];
						unset( $payment_token_data['actions']['delete'] );

						// Determine which notice we need to display. The 'choose a default' or 'add a payment method'.
						// If they have more than 1 alternative method, they need to select a default, otherwise they need to add one.
						if ( count( Payment_Tokens::get_customer_tokens( $payment_token->get_user_id(), $payment_token->get_gateway_id() ) ) > 2 ) {
							$notice_to_display = 'choose_default';
						} else {
							$notice_to_display = 'add_method';
						}

						$payment_token_data['actions']['sublium_deletion_error']['url'] = "#{$notice_to_display}";
					}
				}
			}
		}

		return $payment_token_data;
	}

	/**
	 * Update subscriptions using a deleted token to use a new token. Subscriptions with the
	 * old token value stored in post meta will be updated using the same meta key to use the
	 * new token value.
	 *
	 * @param int              $deleted_token_id The deleted token id.
	 * @param WC_Payment_Token $deleted_token The deleted token object.
	 * @since 1.0.0
	 */
	public static function maybe_update_subscriptions_payment_meta( $deleted_token_id, $deleted_token ) {
		$delete_token = filter_input( INPUT_GET, 'delete_subscription_token', FILTER_SANITIZE_NUMBER_INT );
		$nonce_value  = filter_input( INPUT_GET, 'sublium_nonce', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		if ( empty( $delete_token ) || empty( $nonce_value ) || ! wp_verify_nonce( $nonce_value, 'delete_subscription_token_' . $delete_token ) ) {
			return;
		}

		// init payment gateways
		WC()->payment_gateways();

		$new_token = Payment_Tokens::get_customers_alternative_token( $deleted_token );

		if ( empty( $new_token ) ) {
			$notice = esc_html__( 'The deleted payment method was used for automatic subscription payments, we couldn\'t find an alternative token payment method token to change your subscriptions to.', 'sublium-subscriptions-for-woocommerce' );
			wc_add_notice( $notice, 'error', array( 'icon' => false ) );
			return;
		}

		$subscriptions = Payment_Tokens::get_subscriptions_from_token( $deleted_token );

		if ( empty( $subscriptions ) ) {
			return;
		}

		foreach ( $subscriptions as $subscription ) {
			if ( empty( $subscription ) ) {
				continue;
			}

			if ( Payment_Tokens::update_subscription_token( $subscription, $new_token, $deleted_token ) ) {
				// Log the payment method change in Sublium's activity system
				$note = sprintf( _x( 'Payment method updated after customer deleted a token from their My Account page. ', 'used in subscription note', 'sublium-subscriptions-for-woocommerce' ) );

				// Use Sublium's activity logging system
				\Sublium_WCS\Includes\Helpers\Subscription::create_activity(
					$subscription->get_id(),
					array(
						'object_type' => \Sublium_WCS\Includes\Helpers\Subscription::ACTIVITY_OBJECT_TYPE['PAYMENT'],
						'action'      => \Sublium_WCS\Includes\Helpers\Subscription::ACTIVITY_ACTION['MODIFIED'],
						'new_value'   => $new_token->get_token(),
						'old_value'   => $deleted_token->get_token(),
						'user_type'   => 0, // Customer initiated
					),
					$note
				);
			}
		}

		$notice = sprintf(
			// translators: %1$s: payment method display name, %2$s: opening link tag, %3$s: closing link tag.
			esc_html__( 'The deleted payment method was used for automatic subscription payments. To avoid failed renewal payments in future the subscriptions using this payment method have been updated to use your %1$s. To change the payment method of individual subscriptions go to your %2$sMy Account > Subscriptions%3$s page.', 'sublium-subscriptions-for-woocommerce' ),
			$new_token->get_display_name(),
			'<a href="' . esc_url( wc_get_account_endpoint_url( 'sublium-subscriptions-for-woocommerce' ) ) . '"><strong>',
			'</strong></a>'
		);

		// Add custom notice without symbols
		wc_add_notice( $notice, 'notice', array( 'icon' => false ) );
	}

	/**
	 * Display a notice when a customer sets a new default token notifying them of what this means for their subscriptions.
	 *
	 * @param int              $default_token_id The default token id.
	 * @param WC_Payment_Token $default_token The default token object.
	 * @since 1.0.0
	 */
	public static function display_default_payment_token_change_notice( $default_token_id, $default_token ) {
		global $wp;

		// Only display the change token notice on the My Account > Add Payment Method page.
		if ( ! isset( $wp->query_vars['set-default-payment-method'] ) ) {
			return;
		}

		$display_notice  = false;
		$customer_tokens = Payment_Tokens::get_customer_tokens( $default_token->get_user_id(), $default_token->get_gateway_id() );
		unset( $customer_tokens[ $default_token_id ] );

		// Check if there are subscriptions for one of the customer's other tokens.
		foreach ( $customer_tokens as $token ) {
			if ( count( Payment_Tokens::get_subscriptions_from_token( $token ) ) > 0 ) {
				$display_notice = true;
				break;
			}
		}

		if ( ! $display_notice ) {
			return;
		}

		$notice = sprintf(
			// translators: %1$s: payment method display name, %2$s: opening link tag for yes, %3$s: opening link tag for no, %4$s: closing link tag.
			esc_html__( 'Would you like to update your subscriptions to use this new payment method - %1$s?%2$sYes%4$s | %3$sNo%4$s', 'sublium-subscriptions-for-woocommerce' ),
			$default_token->get_display_name(),
			'</br><a href="' . esc_url(
				add_query_arg(
					array(
						'update-subscription-tokens' => 'true',
						'token-id'                   => $default_token_id,
						'_sublium_wcs_nonce'         => wp_create_nonce( 'sublium-wcs-update-subscription-tokens' ),
					),
					wc_get_account_endpoint_url( 'payment-methods' )
				)
			) . '"><strong>',
			'<a href=""><strong>',
			'</strong></a>'
		);

		wc_add_notice( $notice, 'notice', array( 'icon' => false ) );
	}

	/**
	 * Update the customer's subscription tokens if they opted to from their My Account page.
	 *
	 * @since 1.0.0
	 */
	public static function update_subscription_tokens() {
		$update_tokens = filter_input( INPUT_GET, 'update-subscription-tokens', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		$token_id      = filter_input( INPUT_GET, 'token-id', FILTER_SANITIZE_NUMBER_INT );
		$nonce_value   = filter_input( INPUT_GET, '_sublium_wcs_nonce', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		if ( empty( $update_tokens ) || empty( $token_id ) || empty( $nonce_value ) || ! wp_verify_nonce( $nonce_value, 'sublium-wcs-update-subscription-tokens' ) ) {
			return;
		}

		// init payment gateways
		WC()->payment_gateways();

		$default_token_id = absint( $token_id );
		$default_token    = \WC_Payment_Tokens::get( $default_token_id );

		if ( ! $default_token ) {
			return;
		}

		$tokens = Payment_Tokens::get_customer_tokens( $default_token->get_user_id(), $default_token->get_gateway_id() );
		unset( $tokens[ $default_token_id ] );

		foreach ( $tokens as $old_token ) {
			foreach ( Payment_Tokens::get_subscriptions_from_token( $old_token ) as $subscription ) {
				if ( ! empty( $subscription ) && Payment_Tokens::update_subscription_token( $subscription, $default_token, $old_token ) ) {
					// translators: 1: previous token, 2: new token.
					$note = sprintf( _x( 'Payment method meta updated after customer changed their default token and opted to update their subscriptions. Payment meta changed from %1$s to %2$s', 'used in subscription note', 'sublium-subscriptions-for-woocommerce' ), $old_token->get_token(), $default_token->get_token() );

					// Use Sublium's activity logging system
					\Sublium_WCS\Includes\Helpers\Subscription::create_activity(
						$subscription->get_id(),
						array(
							'object_type' => \Sublium_WCS\Includes\Helpers\Subscription::ACTIVITY_OBJECT_TYPE['PAYMENT'],
							'action'      => \Sublium_WCS\Includes\Helpers\Subscription::ACTIVITY_ACTION['MODIFIED'],
							'new_value'   => $default_token->get_token(),
							'old_value'   => $old_token->get_token(),
							'user_type'   => 0, // Customer initiated
						),
						$note
					);
				}
			}
		}

		wp_safe_redirect( remove_query_arg( array( 'update-subscription-tokens', 'token-id', '_sublium_wcs_nonce' ) ) );
		exit();
	}

	/**
	 * Enqueues the frontend scripts for the My account > Payment methods page.
	 *
	 * @since 1.0.0
	 */
	public static function enqueue_frontend_scripts() {

		if ( ! is_account_page() ) {
			return;
		}

		$script_params = array(
			'add_method_error'             => sprintf(
				// translators: %1$s opening strong HTML tag, %2$s closing strong HTML tag.
				__( 'That payment method cannot be deleted because it is linked to an automatic subscription. Please %1$sadd a payment method%2$s, before trying again.', 'sublium-subscriptions-for-woocommerce' ),
				'<strong>',
				'</strong>'
			),
			'choose_default_error'         => sprintf(
				// translators: %1$s opening strong and em HTML tags, %2$s closing em HTML tag, %3$s closing strong HTML tag.
				__( 'That payment method cannot be deleted because it is linked to an automatic subscription. Please choose a %1$sdefault%2$s payment method%3$s, before trying again.', 'sublium-subscriptions-for-woocommerce' ),
				'<strong><em>',
				'</em>',
				'</strong>'
			),
			'change_payment_method_notice' => sprintf(
				// translators: %s subscription ID.
				__( 'This payment method will be used for subscription #%s.', 'sublium-subscriptions-for-woocommerce' ),
				'%s'
			),
		);

		$instance       = Plugin::get_instance();
		$is_development = Utility::is_development();
		$version        = $is_development ? time() : SUBLIUM_WCS_VERSION;

		$payment_methods_js_file = $is_development && file_exists( $instance->dir() . '/assets/js/payment-methods.dev.js' ) ? 'assets/js/payment-methods.dev.js' : 'assets/js/payment-methods.min.js';
		wp_enqueue_script( 'sublium-payment-methods', $instance->url( $payment_methods_js_file ), array( 'jquery' ), $version, true );
		wp_localize_script( 'sublium-payment-methods', 'sublium_payment_methods', $script_params );
	}


	/**
	 * Prints an error notice stub, to be used when a customer attempts to delete a payment token used by a subscription.
	 *
	 * @see self::enqueue_frontend_scripts()                  For the error message content.
	 * @see self::flag_subscription_payment_token_deletions() For the determination of when a token cannot be deleted.
	 *
	 * @since 1.0.0
	 */
	public static function print_deleting_notices() {
		// The notice is hidden on load, and only shown when a token delete request is made.
		echo '<div id="sublium_delete_token_warning" style="display: none;">';
		wc_print_notice( '', 'error' );
		echo '</div>';
	}


	/**
	 * Handle successful payment method addition for updating subscriptions.
	 * This method triggers the gateway-specific success action.
	 *
	 * @param int $token_id The ID of the newly created payment token.
	 * @since 1.0.0
	 */
	public static function handle_add_payment_method_success( $token_id ) {

		$token = \WC_Payment_Tokens::get( $token_id );
		if ( ! $token ) {
			return;
		}

		$gateway_id = $token->get_gateway_id();

		$change_payment_method = filter_input( INPUT_GET, 'change_payment_method', FILTER_SANITIZE_NUMBER_INT );
		$subscription_id_post  = filter_input( INPUT_POST, 'sublium_change_payment_subscription_id', FILTER_SANITIZE_NUMBER_INT );
		$post_data             = array();
		if ( current_user_can( 'read' ) ) {
			$post_data['sublium_wcs_change_payment_subscription_id'] = ! empty( $subscription_id_post ) ? absint( $subscription_id_post ) : null;
		}
		// Fallback: Check if change_payment_method is in URL but not in POST
		if ( ! empty( $change_payment_method ) && empty( $post_data['sublium_wcs_change_payment_subscription_id'] ) ) {
			$post_data['sublium_wcs_change_payment_subscription_id'] = absint( $change_payment_method );
		}

		// Trigger the gateway-specific success action
		do_action( 'sublium_wcs_add_payment_method_' . $gateway_id . '_success', $token_id );
	}
}
