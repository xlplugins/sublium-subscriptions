<?php

namespace Sublium_WCS\Includes\Controller\Gateways;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;
use Sublium_WCS\Includes\Helpers\Dates;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;
use Sublium_WCS\Includes\Main\Gateways;

class Mollie extends \Sublium_WCS\Includes\Abstracts\Payment_Gateway {
	public $id             = 'mollie_wc_gateway_ideal';
	public $retry_interval = 0;

	public $supports = array(
		'sublium-subscriptions-for-woocommerce',
		'sublium_process_plan_renewal',
		'sublium_mixed_cart',
	);
	public $icon     = SUBLIUM_WCS_WC_URL . '/admin/assets/img/gateways/mollie.svg';
	public $is_pro   = false;
	public $priority = 4;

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
		return __( 'Mollie', 'sublium-subscriptions-for-woocommerce' );
	}

	/**
	 * Get the Gateway Description
	 *
	 * @return string
	 */
	public function get_description() {
		return __( 'Mollie by WooCommerce lets you accept one time and recurring payments on your store.', 'sublium-subscriptions-for-woocommerce' );
	}

	public function get_plugin_base_file() {
		return 'mollie-payments-for-woocommerce/mollie-payments-for-woocommerce.php';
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
		return admin_url( 'admin.php?page=wc-settings&tab=checkout&section=mollie_wc_gateway_ideal' );
	}

	public function is_connected() {
		// Check if Mollie is configured
		$settings = get_option( 'mollie-payments-for-woocommerce_settings', array() );
		return ! empty( $settings['api_key'] ) || ! empty( $settings['test_api_key'] );
	}

	public function get_connect_url() {
		// Return settings URL as connect URL for Mollie
		return $this->get_settings_url();
	}


	public function is_configured() {
		return $this->is_connected();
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
		// This is a placeholder implementation
		// The actual renewal payment processing will be implemented when Mollie integration is complete
		$renewal_order->update_status( 'pending', __( 'Mollie gateway integration is under development.', 'sublium-subscriptions-for-woocommerce' ) );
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
		// This is a placeholder implementation
		$order->update_status( 'pending', __( 'Mollie gateway integration is under development.', 'sublium-subscriptions-for-woocommerce' ) );
		return false;
	}

	/**
	 * @param Subscription $subscription
	 *
	 * @return array
	 */
	public function get_payment_data( $subscription ) {
		if ( ! $subscription instanceof Subscription ) {
			return array( 'payment_method_string' => __( 'Pay Via Mollie', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$payment_method_title = $this->get_wc_gateway()->get_title();
		return array( 'payment_method_string' => $payment_method_title );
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
			__( 'Your Mollie subscription #%1$d is currently on hold awaiting payment confirmation. Your subscription will be activated once the payment is processed.', 'sublium-subscriptions-for-woocommerce' ),
			$subscription->get_id()
		);

		return $messages;
	}
}
