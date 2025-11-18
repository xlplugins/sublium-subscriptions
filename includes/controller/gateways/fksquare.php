<?php

namespace Sublium_WCS\Includes\Controller\Gateways;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;
use Sublium_WCS\Includes\Helpers\Dates;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;
use Sublium_WCS\Includes\Main\Gateways;

class FkSquare extends \Sublium_WCS\Includes\Abstracts\Payment_Gateway {
	public $id             = 'fkwcsq_square';
	public $retry_interval = 0;
	public $is_pro         = false;
	public $supports       = array(
		'sublium-subscriptions-for-woocommerce',
		'sublium_process_plan_renewal',
		'sublium_mixed_cart',
	);
	public $icon           = SUBLIUM_WCS_WC_URL . '/admin/assets/img/gateways/square.svg';
	public $priority       = 2;

	public function can_support_token() {
		return true;
	}

	public function __construct() {
		parent::__construct();

		add_filter( 'sublium_wcs_myaccount_notice_for_onhold_subscription', array( $this, 'get_onhold_subscription_messages' ), 10, 2 );
	}

	/**
	 * Get the WC Gateway Title
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Square Credit Card', 'sublium-subscriptions-for-woocommerce' );
	}

	/**
	 * Get the Gateway Description
	 *
	 * @return string
	 */
	public function get_description() {
		return __( 'FunnelKit Payment Gateway for Square WooCommerce lets you accept one time and recurring payments on your store.', 'sublium-subscriptions-for-woocommerce' );
	}

	public function get_plugin_base_file() {
		return 'funnelkit-payment-gateway-square-for-woocommerce/funnelkit-square.php';
	}

	/**
	 * Get gateway status tags for display
	 *
	 * @return array Array of tag objects with type, text, and tooltip
	 * @since 1.0.0
	 */
	public function get_tags() {
		$tags = array();

		// Check if gateway is enabled
		if ( ! $this->is_gateway_enabled() ) {
			$tags[] = array(
				'type'    => 'danger',
				'text'    => esc_html__( 'Gateway Disabled', 'sublium-subscriptions-for-woocommerce' ),
				'tooltip' => esc_html__( 'Your gateway is disabled. Please go to WooCommerce > Payments', 'sublium-subscriptions-for-woocommerce' ) . '<br/><br/><a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout' ) ) . '">' . esc_html__( 'Go to Settings', 'sublium-subscriptions-for-woocommerce' ) . '</a>',
			);
			return $tags;
		}

		return $tags;
	}

	/**
	 * Check if the gateway is enabled in WooCommerce
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	protected function is_gateway_enabled() {
		$wc_gateway = $this->get_wc_gateway();
		return $wc_gateway && $wc_gateway->is_available();
	}

	/**
	 * Check if the required plugin is installed and activated
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	protected function is_plugin_installed() {
		$plugin_file = $this->get_plugin_base_file();
		return is_plugin_active( $plugin_file );
	}


	public function get_settings_url() {
		return admin_url( 'admin.php?page=wc-settings&tab=fkwcsq_square_api' );
	}

	public function is_connected() {
		return class_exists( '\FKWCSQ\Square' ) && \FKWCSQ\Square::is_configured();
	}

	public function get_connect_url() {
		if ( ! class_exists( '\FKWCSQ\Includes\Modules\Connection\MiddleWare' ) ) {
			return '';
		}
		$middleware     = \FKWCSQ\Includes\Modules\Connection\MiddleWare::get_instance();
		$connection_url = $middleware->get_connection_url();

		return $connection_url;
	}


	public function is_configured() {
		return \FKWCSQ\Square::is_configured();
	}

	public function get_api() {
		return \FKWCSQ\Includes\API::get_instance();
	}


	protected function process_payment( $renewal_order, $local_subscription ) {
		$amount          = $renewal_order->get_total();
		$parent_order_id = $local_subscription->get_parent_order_id();
		$parent_order    = wc_get_order( $parent_order_id );
		// Log the start of renewal processing

		$token_data = array(
			'token'       => $this->get_token_id_for_subscription( $renewal_order, $parent_order ),
			'customer_id' => $this->get_customer_id_for_subscription( $renewal_order, $parent_order ),
			'location_id' => $this->get_api()->get_location_id(),
		);

		// Get the stored payment token
		$token_id = $token_data['token'];

		if ( empty( $token_id ) ) {
			throw new \Exception( 'No stored payment token found for subscription renewal' );
		}

		// Get customer ID
		$customer_id = $token_data['customer_id'];

		if ( empty( $customer_id ) ) {
			throw new \Exception( 'No Square customer ID found for subscription renewal' );
		}

		// Format amount and currency
		$amount   = (int) round( $amount * 100 ); // Convert to cents
		$currency = $renewal_order->get_currency();

		// Get location ID
		$location_id = $token_data['location_id'];

		// Prepare payment data
		$payment_data = array(
			'source_id'           => $token_id,
			'customer_id'         => $customer_id, // Required when using stored card token
			'idempotency_key'     => uniqid( 'fksi_renewal_' . $renewal_order->get_id() . '_', true ),
			'amount_money'        => array(
				'amount'   => $amount,
				'currency' => $currency,
			),
			'location_id'         => $location_id,
			'reference_id'        => $this->get_api()->get_reference_id( $renewal_order->get_order_number() ),
			'buyer_email_address' => $renewal_order->get_billing_email(),
			'billing_address'     => $this->get_wc_gateway()->format_address( $renewal_order, 'billing' ),
			'note'                => sprintf( 'Subscription  Payment for Order #%s', $renewal_order->get_id() ),
			'autocomplete'        => true,
			'is_renewal'          => true, // Indicate this is a renewal payment
		);

		// Add shipping address if needed
		if ( $renewal_order->needs_shipping_address() ) {
			$payment_data['shipping_address'] = $this->get_wc_gateway()->format_address( $renewal_order, 'shipping' );
		}
		// Process the payment
		$response = $this->get_api()->create_payment( $payment_data );

		if ( is_wp_error( $response ) ) {
			throw new \Exception( $response->get_error_message() );// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		// Handle the response
		if ( isset( $response['payment'] ) && in_array(
			$response['payment']['status'],
			array(
				'COMPLETED',
				'APPROVED',
			),
			true
		) ) {
			return $this->handle_successful_payment( $response, $renewal_order, 0 );
		}
		throw new \Exception( 'Payment was not completed' );
	}


	/**
	 * Process subscription renewal payment
	 *
	 * @param \Sublium_WCS\Includes\Controller\Subscriptions\Subscription $local_subscription The subscription being processed
	 * @param \WC_Order                                                   $renewal_order The renewal order
	 * @param bool                                                        $retry Whether to retry failed payments
	 * @param mixed                                                       $previous_error Previous error if retrying
	 * @param int                                                         $user_type The user type
	 *
	 * @return array|void
	 */
	public function process_renewal_payment( $local_subscription, $renewal_order, $retry = true, $previous_error = false, $user_type = 0 ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		try {
			if ( class_exists( 'WFOCU_Core' ) && ! is_null( WFOCU_Core()->public ) ) {
				remove_action( 'woocommerce_pre_payment_complete', array( WFOCU_Core()->public, 'maybe_setup_upsell' ), 99 );
			}

			return $this->process_payment( $renewal_order, $local_subscription );

		} catch ( \Exception | \Error $e ) {
			// Update subscription to PASTDUE status
			if ( $local_subscription ) {
				$local_subscription->update_status(
					Subscription::STATUSES['OVERDUE'],
					array(
						'user_type' => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
						'desc'      => __( 'Subscription Status changed to Overdue by System After Renewal payment failed.', 'sublium-subscriptions-for-woocommerce' ),
					)
				);
			}

			// translators: %s: error message.
			$renewal_order->update_status( 'failed', sprintf( __( 'Renewal payment failed: %s', 'sublium-subscriptions-for-woocommerce' ), $e->getMessage() ) );
		}
	}

	/**
	 * Handle successful payment processing
	 *
	 * @param object    $response The payment response
	 * @param \WC_Order $renewal_order The renewal order
	 * @param bool      $is_authentication_required Whether payment requires authentication
	 * @param int       $user_type The user type
	 *
	 * @return array
	 */
	protected function handle_successful_payment( $response, $renewal_order, $user_type ) {

		$payment = $response['payment'];

		// Payment successful
		$renewal_order->payment_complete( $payment['id'] );

		// Store payment details
		$renewal_order->update_meta_data( '_square_payment_id', $payment['id'] );
		$renewal_order->update_meta_data( '_square_version_token', $payment['version_token'] );
		$renewal_order->update_meta_data( '_square_receipt_url', $payment['receipt_url'] );

		// Store card details
		if ( ! empty( $payment['card_details']['card'] ) ) {
			$card = $payment['card_details']['card'];
			$renewal_order->update_meta_data( '_square_card_brand', $card['card_brand'] );
			$renewal_order->update_meta_data( '_square_card_last4', $card['last_4'] );
			$renewal_order->update_meta_data( '_square_card_exp', sprintf( '%02d/%d', $card['exp_month'], $card['exp_year'] ) );
			$renewal_order->update_meta_data( '_square_card_type', $card['card_type'] );
		}

		// Store transaction details
		if ( ! empty( $payment['card_details']['card_payment_timeline'] ) ) {
			$renewal_order->update_meta_data( '_square_authorized_at', $payment['card_details']['card_payment_timeline']['authorized_at'] );
			$renewal_order->update_meta_data( '_square_captured_at', $payment['card_details']['card_payment_timeline']['captured_at'] );
		}

		// Store risk evaluation
		if ( ! empty( $payment['risk_evaluation'] ) ) {
			$renewal_order->update_meta_data( '_square_risk_level', $payment['risk_evaluation']['risk_level'] );
		}

		// Save all changes
		$renewal_order->save();

		// Add detailed success note
		$card_info = ! empty( $payment['card_details']['card'] ) ? sprintf( ' using %s card ending in %s', $payment['card_details']['card']['card_brand'], $payment['card_details']['card']['last_4'] ) : '';

		$renewal_order->add_order_note( sprintf( 'Square subscription renewal payment completed%s (Payment ID: %s, Status: %s, Receipt: %s)', $card_info, $payment['id'], $payment['status'], $payment['receipt_url'] ) );

		$subscription_id = $renewal_order->get_meta( '_sublium_wcs_subscription_id' );
		$subscription    = $subscription_id ? sublium_get_subscription( $subscription_id ) : null;

		// Process the successful payment

		// Process the order using the latest charge

		// Update subscription last payment date and log activity
		if ( $subscription ) {
			$subscription->update_last_payment_date( Dates::get_current_utc_date() );
			$subscription->calculate_next_payment_date();
			$subscription->increment_renewal_count();
			$subscription->reset_retry_count();
			$subscription->save();
			SubscriptionHelper::create_activity(
				$subscription_id,
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['COMPLETED'],
					'object_id'   => $renewal_order->get_id(),
					'user_type'   => $user_type,
				),
				// translators: %1$s: order ID, %2$s: order total amount, %3$s: transaction ID.
				sprintf( __( 'Payment successful for order #%1$s. Amount: %2$s. Transaction ID: %3$s', 'sublium-subscriptions-for-woocommerce' ), $renewal_order->get_id(), $renewal_order->get_formatted_order_total(), $payment['id'] )
			);
		}

		return array(
			'result'     => 'success',
			'payment_id' => $payment['id'],
			'order_id'   => $renewal_order->get_id(),
			'redirect'   => $this->get_wc_gateway()->get_return_url( $renewal_order ),
		);
	}


	/**
	 * Process upgrade payment
	 *
	 * @param Subscription $subscription The subscription
	 * @param \WC_Order    $order The upgrade order
	 *
	 * @return bool True if payment succeeded, false otherwise
	 */
	public function process_upgrade_payment( $subscription, $order ) {
		try {
			$response = $this->process_payment( $order, $subscription );
			SubscriptionHelper::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['UPGRADE_PAYMENT'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['COMPLETED'],
					'object_id'   => $order->get_id(),
					'user_type'   => SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'],
				),
				// translators: %1$s: order total amount, %2$s: transaction ID.
				sprintf( __( 'Upgrade payment completed successfully. Amount: %1$s. Transaction ID: %2$s', 'sublium-subscriptions-for-woocommerce' ), $order->get_formatted_order_total(), $response['payment_id'] )
			);

			return true;
		} catch ( \Exception | \Error $e ) {

			// Log activity
			SubscriptionHelper::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['UPGRADE_PAYMENT'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['FAILED'],
					'object_id'   => $order->get_id(),
					'status'      => 2,
					'user_type'   => SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'],
				),
				// translators: %s: error message.
				sprintf( __( 'Upgrade payment failed. Error: %s', 'sublium-subscriptions-for-woocommerce' ), $e->getMessage() )
			);

			// translators: %s: error message.
			$order->update_status( 'pending', sprintf( __( 'Upgrade payment failed: %s', 'sublium-subscriptions-for-woocommerce' ), $e->getMessage() ) );

			return false;

		}
	}

	/**
	 * Get meta value from subscription-related orders
	 *
	 * @param \WC_Order             $renewal_order The renewal order
	 * @param \WC_Subscription|null $subscription The subscription
	 * @param string                $meta_key The meta key to retrieve
	 *
	 * @return string|null Meta value or null if not found
	 */
	protected function get_subscription_meta_value( $renewal_order, $subscription, $meta_key ) {
		// Try renewal order first
		$value = $renewal_order->get_meta( $meta_key );
		if ( ! empty( $value ) ) {
			return $value;
		}

		// Then try subscription if available
		if ( $subscription ) {
			$value = $subscription->get_meta( $meta_key );
			if ( ! empty( $value ) ) {
				return $value;
			}

			// Try parent order if subscription exists
			$parent_order = wc_get_order( $subscription->get_parent_id() );
			if ( $parent_order ) {
				$value = $parent_order->get_meta( $meta_key );
				if ( ! empty( $value ) ) {
					return $value;
				}
			}
		}

		return null;
	}

	/**
	 * Get token ID for subscription renewal
	 *
	 * @param \WC_Order        $renewal_order The renewal order
	 * @param \WC_Subscription $subscription The subscription
	 *
	 * @return string|null Token ID or null if not found
	 */
	protected function get_token_id_for_subscription( $renewal_order, $subscription ) {
		return $this->get_subscription_meta_value( $renewal_order, $subscription, '_square_payment_token' );
	}

	/**
	 * Get customer ID for subscription renewal
	 *
	 * @param \WC_Order        $renewal_order The renewal order
	 * @param \WC_Subscription $subscription The subscription
	 *
	 * @return string|null Customer ID or null if not found
	 */
	protected function get_customer_id_for_subscription( $renewal_order, $subscription ) {
		return $this->get_subscription_meta_value( $renewal_order, $subscription, '_square_customer_id' );
	}

	/**
	 * @param Subscription $subscription
	 *
	 * @return array
	 */
	public function get_payment_data( $subscription ) {
		if ( ! $subscription instanceof Subscription ) {
			return array( 'payment_method_string' => __( 'Pay Via Square Credit Card', 'sublium-subscriptions-for-woocommerce' ) );
		}
		$order          = wc_get_order( $subscription->get_parent_order_id() );
		$payment_source = '';
		if ( $order instanceof \WC_Order ) {
			$payment_source = $order->get_meta( '_square_payment_id' );
		}
		if ( empty( $payment_source ) ) {
			$payment_source = $subscription->get_meta( '_square_payment_id' );
		}
		$token_data           = Gateways::get_instance()->get_payment_tokens( array( 'token' => $payment_source ) );
		$payment_method_title = $this->get_wc_gateway()->get_title();

		if ( empty( $token_data ) || ! is_array( $token_data ) || ! isset( $token_data['meta'] ) || ! is_array( $token_data['meta'] ) ) {

			return array( 'payment_method_string' => $this->get_card_last_4_detail( $this->get_wc_gateway()->get_title(), $order ) );
		}
		// translators: %1$s: card type, %2$d: last 4 digits of card.
		$token_data['payment_method_string'] = $payment_method_title . ' ' . sprintf( __( '%1$s card ending with %2$d', 'sublium-subscriptions-for-woocommerce' ), $token_data['meta']['card_type'] ?? 'Visa', $token_data['meta']['last4'] );

		return $token_data;
	}

	public function get_card_last_4_detail( $payment_method_string, $order ) {

		$last4 = $order->get_meta( '_square_card_last4' );
		if ( ! empty( $last4 ) ) {
			$card_type        = $order->get_meta( '_square_card_type' );
			$card_type_prefix = ! empty( $card_type ) ? $card_type . ' ' : '';
			// translators: %1$s: card type prefix (with space if exists), %2$d: last 4 digits of card.
			$payment_method_string .= ' (' . sprintf( __( '%1$scard ending with %2$d', 'sublium-subscriptions-for-woocommerce' ), $card_type_prefix, $last4 ) . ')';
		}

		return $payment_method_string;
	}

	/**
	 * Get messages for onhold subscriptions
	 *
	 * @param array        $messages Existing messages array
	 * @param Subscription $subscription The subscription object
	 * @return array Modified messages array
	 */
	public function get_onhold_subscription_messages( $messages, $subscription ) {
		if ( ! $subscription instanceof Subscription ) {
			return $messages;
		}

		// Check if this subscription uses this gateway
		if ( $subscription->get_gateway() !== $this->id ) {
			return $messages;
		}

		// Add gateway-specific message for onhold subscriptions
		$messages[] = sprintf(
			// translators: %1$d: subscription ID.
			__( 'Your Square subscription #%1$d is currently on hold awaiting payment confirmation. Your subscription will be activated once the payment is processed via webhook.', 'sublium-subscriptions-for-woocommerce' ),
			$subscription->get_id()
		);

		return $messages;
	}
}
