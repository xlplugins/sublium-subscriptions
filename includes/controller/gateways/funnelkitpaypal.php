<?php

namespace Sublium_WCS\Includes\Controller\Gateways;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;
use Sublium_WCS\Includes\Helpers\Utility;
use Sublium_WCS\Includes\Main\Cart;

/**
 * Custom PayPal Payment functions to replace WooCommerce PayPal dependency
 */
class FunnelkitPaypal extends \Sublium_WCS\Includes\Abstracts\Payment_Gateway {

	/**
	 * Custom API configuration
	 */
	protected $retry_interval;
	public $icon     = SUBLIUM_WCS_WC_URL . '/admin/assets/img/gateways/paypal.svg';
	public $is_pro   = true;
	public $priority = 3;

	/**
	 * Initialize with your own configuration
	 */
	public function __construct() {
		parent::__construct();

		$this->id             = 'fkwcppcp_paypal';
		$this->retry_interval = 0;
		$this->supports       = array(
			'sublium-subscriptions-for-woocommerce',
			'sublium_process_plan_renewal',
			'sublium_mixed_cart',
		);

		// Get settings from options
		$this->init_settings();

		add_filter( 'sublium_wcs_myaccount_notice_for_onhold_subscription', array( $this, 'get_onhold_subscription_messages' ), 10, 2 );

		// Hook into subscription status changes
		add_action( 'sublium_wcs_subscription_status_updated_pending_cancel', array( $this, 'handle_subscription_pending_cancel' ), 10, 1 );
		add_action( 'sublium_wcs_subscription_status_updated_paused', array( $this, 'handle_subscription_paused' ), 10, 1 );
		add_action( 'sublium_wcs_subscription_status_updated_from_pending_cancel_to_active', array( $this, 'handle_subscription_reactivate' ), 10, 3 );
		add_action( 'sublium_wcs_subscription_status_updated_from_cancelled_to_active', array( $this, 'handle_subscription_reactivate' ), 10, 3 );
		add_action( 'sublium_wcs_subscription_status_updated_from_paused_to_active', array( $this, 'handle_subscription_reactivate' ), 10, 3 );
	}

	/**
	 * Get the WC Gateway Title
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Paypal', 'sublium-subscriptions-for-woocommerce' );
	}

	/**
	 * Get the Gateway Description
	 *
	 * @return string
	 */
	public function get_description() {
		return __( 'FunnelKit Payment Gateway for Paypal WooCommerce lets you accept one time and recurring payments on your store.', 'sublium-subscriptions-for-woocommerce' );
	}

	/**
	 * Get the plugin base file for this gateway
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public function get_plugin_base_file() {
		return 'funnelkit-payment-gateway-paypal-for-woocommerce/funnelkit-paypal.php';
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


	public function get_notice() {

		$wc_gateway = $this->get_wc_gateway();
		if ( ! $wc_gateway ) {
			return null;
		}

		if ( $wc_gateway->enabled !== 'yes' ) {
			return null;
		}
		/**
		 * If subscription mode is paypal_subscriptions, return null
		 */
		$subscription_mode = $wc_gateway->get_subscription_mode();
		if ( $subscription_mode !== 'paypal_vaulting' ) {
			return array(
				'text' => '<strong>Vaulting Disabled:</strong> Some of the advanced subscription features are not available. You can enable vaulting to access these features. <a href="https://sublium.com/docs/paypal-vaulting/" target="_blank" rel="noopener noreferrer">Learn More</a>',
				'type' => 'warning',
			);
		}

		return null;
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
	 * Check if the required plugin is installed and activated
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	protected function is_plugin_installed() {
		$plugin_file = $this->get_plugin_base_file();
		return is_plugin_active( $plugin_file );
	}

	/**
	 * Check if the gateway is properly connected/configured
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public function is_connected() {
		$wc_gateway = $this->get_wc_gateway();
		if ( ! $wc_gateway ) {
			return false;
		}

		try {
			$live_client_id    = get_option( 'fkwcppcp_paypal_live_client_id', '' );
			$live_secret       = get_option( 'fkwcppcp_paypal_live_secret_key', '' );
			$sandbox_client_id = get_option( 'fkwcppcp_paypal_sandbox_client_id', '' );
			$sandbox_secret    = get_option( 'fkwcppcp_paypal_sandbox_secret_key', '' );

			// Check if either live or sandbox credentials are configured
			if ( ! empty( $live_client_id ) && ! empty( $live_secret ) ) {
				return true;
			}

			if ( ! empty( $sandbox_client_id ) && ! empty( $sandbox_secret ) ) {
				return true;
			}

			return false;
		} catch ( \Exception | \Error $e ) {
			return false;
		}
	}

	/**
	 * Get the settings URL for the gateway
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public function get_settings_url() {
		return admin_url( 'admin.php?page=wc-settings&tab=fkwcppcp_paypal_api' );
	}

	/**
	 * Get the connect URL for the gateway
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public function get_connect_url() {
		return admin_url( 'admin.php?page=wc-settings&tab=fkwcppcp_paypal_api' );
	}

	/**
	 * Initialize PayPal settings
	 */
	protected function init_settings() {
		add_filter( 'funnelkit_paypal_gateway_localize', array( $this, 'localize_gateway' ), 10, 1 );
		add_filter( 'fkpy_should_save_payment_method', array( $this, 'should_save_payment_method' ), 10, 2 );
	}

	public function should_save_payment_method( $should_save, $order ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		// Only save payment method for PayPal gateway
		if ( Cart::get_instance()->cart_contains_plan() ) {
			return true;
		}

		return $should_save;
	}

	public function localize_gateway( $gateways ) {
		$gateways['vault'] = 'yes';

		return $gateways;
	}

	/**
	 * Process renewal payment with custom PayPal implementation
	 */
	public function process_renewal_payment( $local_subscription, $renewal_order, $retry = true, $previous_error = false, $user_type = 0 ) {

		try {
			// Check if subscription was created using PayPal subscription mode
			// If so, skip processing - PayPal webhooks will handle renewals
			$parent_order_id = $local_subscription->get_parent_order_id();
			if ( $parent_order_id > 0 ) {
				$parent_order = wc_get_order( $parent_order_id );
				if ( $parent_order ) {
					$subscription_mode = $parent_order->get_meta( '_fkwcppcp_subscription_mode' );
					if ( $subscription_mode === 'paypal_subscriptions' ) {
						$this->log_info( "Subscription #{$local_subscription->get_id()} uses PayPal subscription mode - skipping renewal payment processing. PayPal webhooks will handle renewals." );
						// Return success without processing - PayPal webhooks handle the renewal
						return array(
							'result'   => 'success',
							'order_id' => $renewal_order->get_id(),
							'message'  => __( 'Renewal handled by PayPal webhooks', 'sublium-subscriptions-for-woocommerce' ),
						);
					}
				}
			}

			$order_id = $renewal_order->get_id();
			$amount   = $renewal_order->get_total();

			// Log renewal start
			$this->log_info( "Begin processing subscription renewal payment for order {$order_id} for amount {$amount}" );

			// Create PayPal payment request
			$payment_request = $this->create_payment_request( $renewal_order, $local_subscription );

			// Process the payment
			$response = $this->process_payment_request( $payment_request );

			if ( ! empty( $response['error'] ) ) {
				return $this->handle_payment_error( $local_subscription, $renewal_order, (object) array( 'error' => $response['error'] ), $retry, $user_type );
			}

			$this->maybe_update_meta( $local_subscription, $renewal_order );

			return $this->handle_successful_payment( (object) array( 'data' => (object) $response ), $renewal_order, false, $user_type );

		} catch ( \Exception $e ) {
			$this->handle_renewal_exception( $e, $local_subscription, $renewal_order );
		}
	}

	/**
	 * Create payment request
	 */
	protected function create_payment_request( $order, $subscription ) {

		$token = $this->get_payment_token( $subscription );

		$request = array(
			'intent'         => 'CAPTURE',
			'purchase_units' => array(
				array(
					'reference_id' => $order->get_order_number(),
					// translators: %1$s: order number, %2$s: blog name.
					'description'  => sprintf( __( 'Order %1$s from %2$s', 'sublium-subscriptions-for-woocommerce' ), $order->get_order_number(), get_bloginfo( 'name' ) ),
					'amount'       => array(
						'currency_code' => $order->get_currency(),
						'value'         => $order->get_total(),
						'breakdown'     => array(
							'item_total' => array(
								'currency_code' => $order->get_currency(),
								'value'         => Utility::round( $order->get_subtotal() ),
							),
							'shipping'   => array(
								'currency_code' => $order->get_currency(),
								'value'         => Utility::round( $order->get_shipping_total() ),
							),
							'tax_total'  => array(
								'currency_code' => $order->get_currency(),
								'value'         => Utility::round( $order->get_total_tax() ),
							),
							'discount'   => array(
								'currency_code' => $order->get_currency(),
								'value'         => Utility::round( $order->get_discount_total() ),
							),
						),
					),
				),
			),
		);

		// Add payment source if token exists
		if ( ! empty( $token ) ) {
			$request['payment_source'] = array(
				'paypal' => array(
					'vault_id'          => $token,
					'stored_credential' => array(
						'payment_initiator' => 'MERCHANT',
						'payment_type'      => 'RECURRING',
						'usage'             => 'SUBSEQUENT',
					),
				),
			);
		}

		return $request;
	}

	/**
	 * Process payment request to PayPal API
	 */
	/**
	 * Process payment request to PayPal API
	 */
	protected function process_payment_request( $request ) {
		$api = \FunnelKit\PayPal\Includes\Api::get_instance();
		// Generate a unique request ID for PayPal
		$request_id = $this->generate_request_id();
		$response   = $api->create_order( $request, $request_id );

		if ( is_wp_error( $response ) ) {
			return array( 'error' => $response->get_error_message() );
		}

		$body = (array) $response;
		// If order created, capture it
		if ( isset( $body['id'] ) && $body['status'] === 'CREATED' ) {
			return $this->capture_payment( $body['id'], $request_id );
		}

		return $body;
	}


	/**
	 * Capture payment after order creation
	 */
	/**
	 * Capture payment after order creation
	 */
	protected function capture_payment( $order_id, $request_id = null ) {
		// Generate a new request ID for capture if one wasn't provided
		if ( empty( $request_id ) ) {
			$request_id = $this->generate_request_id( 'capture' );
		} else {
			$request_id = $request_id . '-capture';
		}

		$api      = \FunnelKit\PayPal\Includes\Api::get_instance();
		$response = $api->capture_payment( $order_id, $request_id );

		if ( is_wp_error( $response ) ) {
			return array( 'error' => $response->get_error_message() );
		}

		$body = (array) $response;
		if ( isset( $body['status'] ) && $body['status'] === 'COMPLETED' ) {
			return array(
				'id'     => $body['id'],
				'status' => $body['status'],
				'intent' => $body['intent'] ?? 'CAPTURE',
			);
		}

		return array( 'error' => 'Payment not completed' );
	}

	/**
	 * Generate a unique request ID for PayPal
	 */
	protected function generate_request_id( $suffix = '' ) {
		$prefix = 'SUBLIUM-';
		$unique = uniqid( $prefix, true ) . '-' . microtime( true );

		if ( ! empty( $suffix ) ) {
			$unique .= '-' . $suffix;
		}

		return $unique;
	}


	/**
	 * Process upgrade payment
	 */
	public function process_upgrade_payment( $subscription, $upgrade_order ) {
		try {
			$this->log_info( sprintf( 'Processing upgrade payment for subscription #%s, order #%s', $subscription->get_id(), $upgrade_order->get_id() ) );

			// Create payment request for upgrade
			$request = $this->create_upgrade_payment_request( $upgrade_order, $subscription );

			// Process the upgrade payment
			$response = $this->process_payment_request( $request );
			if ( ! empty( $response['error'] ) ) {
				throw new \Exception( $response['error'] );
			}

			if ( isset( $response['status'] ) && $response['status'] === 'COMPLETED' ) {
				$this->update_order_meta( $upgrade_order, (object) $response );
				$upgrade_order->payment_complete( $response['id'] );

				// Update subscription payment details
				$this->maybe_update_meta( $subscription, $upgrade_order );

				return array(
					'result'   => 'success',
					'order_id' => $upgrade_order->get_id(),
					'redirect' => $upgrade_order->get_view_order_url(),
				);
			}

			throw new \Exception( 'PayPal upgrade payment processing failed' );

		} catch ( \Exception $e ) {
			$this->log_error( sprintf( 'Upgrade payment processing error: %s', $e->getMessage() ) );
			throw $e;
		}
	}

	/**
	 * Create upgrade payment request
	 */
	protected function create_upgrade_payment_request( $upgrade_order, $subscription ) {
		$request = $this->create_payment_request( $upgrade_order, $subscription );

		// Modify request for upgrade payment
		if ( ! empty( $request['payment_source']['paypal']['stored_credential'] ) ) {
			$request['payment_source']['paypal']['stored_credential']['payment_type'] = 'UNSCHEDULED';
		}

		return $request;
	}

	/**
	 * Update order meta with payment data
	 */
	protected function update_order_meta( $order, $response ) {
		$order->update_meta_data( '_sublium_paypal_order_id', $response->id );
		$order->update_meta_data( '_sublium_paypal_intent', $response->intent );
		$order->update_meta_data( '_sublium_paypal_status', $response->status );
		$order->save();
	}

	/**
	 * @param \Sublium_WCS\Includes\Controller\Subscriptions\Subscription $subscription
	 * Get payment token from subscription meta
	 */
	protected function get_payment_token( $subscription ) {
		$vault_id = $subscription->get_meta( '_fkwcppcp_vault_id' );
		if ( ! empty( $vault_id ) ) {
			return $vault_id;
		}
		$parent_id = $subscription->get_parent_order_id();
		$order     = wc_get_order( (int) $parent_id );

		if ( ! $order instanceof \WC_Order ) {
			return '';
		}

		return $order->get_meta( '_fkwcppcp_vault_id' );
	}

	/**
	 * Update subscription with latest payment token if needed
	 */
	public function maybe_update_meta( $subscription, $order ) {
		$token = $order->get_meta( '_fkwcppcp_vault_id' );

		if ( ! empty( $token ) ) {
			$subscription->update( '_fkwcppcp_vault_id', $token );
		}

		return $subscription;
	}

	/**
	 * Handle successful payment response
	 */
	protected function handle_successful_payment( $response, $renewal_order, $requires_auth, $user_type ) {
		$subscription_id = $renewal_order->get_meta( '_sublium_wcs_subscription_id' );
		$subscription    = $subscription_id ? sublium_get_subscription( $subscription_id ) : null;

		if ( $requires_auth ) {
			return $this->handle_auth_required( $response, $renewal_order, $subscription, $user_type );
		}

		// Update subscription details
		if ( $subscription ) {
			$this->update_subscription_payment_data( $subscription, $renewal_order, $response->data->id );
		}

		$renewal_order->payment_complete( $response->data->id );

		return array(
			'result'   => 'success',
			'order_id' => $renewal_order->get_id(),
			'redirect' => $renewal_order->get_view_order_url(),
		);
	}

	/**
	 * Log info message
	 */
	protected function log_info( $message ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( '[Sublium PayPal Info] ' . $message );
		}
	}

	/**
	 * Log error message
	 */
	protected function log_error( $message ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( '[Sublium PayPal Error] ' . $message );
		}
	}

	/**
	 * Get payment data for display
	 */
	public function get_payment_data( $subscription ) {
		$order_id = $subscription->get_parent_order_id();
		$order    = wc_get_order( $order_id );

		return array(
			// translators: %s: transaction ID.
			'payment_method_string' => sprintf( __( 'PayPal (%s)', 'sublium-subscriptions-for-woocommerce' ), $order->get_transaction_id() ),
		);
	}

	/**
	 * Validate payment meta
	 */
	public function maybe_validate_meta( $order ) {//phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return true;
	}

	/**
	 * Update subscription payment data after successful payment
	 */
	protected function update_subscription_payment_data( $subscription, $renewal_order, $transaction_id ) {
		$subscription->update_last_payment_date( \Sublium_WCS\Includes\Helpers\Dates::get_current_utc_date() );
		$subscription->calculate_next_payment_date();
		$subscription->increment_renewal_count();
		$subscription->reset_retry_count();
		$subscription->save();

		// Create activity record
		SubscriptionHelper::create_activity(
			$subscription->get_id(),
			array(
				'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT'],
				'action'      => SubscriptionHelper::ACTIVITY_ACTION['COMPLETED'],
				'object_id'   => $renewal_order->get_id(),
				'user_type'   => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
				'data'        => array(
					'oid'    => $renewal_order->get_id(),
					'tid'    => $transaction_id,
					'amount' => $renewal_order->get_formatted_order_total(),
				),
			),
			// translators: %1$s: order ID, %2$s: order total amount, %3$s: transaction ID.
			sprintf( __( 'Payment successful for order #%1$s. Amount: %2$s. Transaction ID: %3$s', 'sublium-subscriptions-for-woocommerce' ), $renewal_order->get_id(), $renewal_order->get_formatted_order_total(), $transaction_id )
		);
	}

	/**
	 * Handle payment errors
	 */
	protected function handle_payment_error( $subscription, $renewal_order, $response, $retry, $user_type ) {
		$error_message = $this->get_error_message( $response->error );

		if ( $this->is_retryable_error( $response->error ) ) {
			if ( $retry && $this->retry_interval < 5 ) {
				return $this->retry_payment( $subscription, $renewal_order, $response, $user_type );
			}

			$this->handle_max_retries_reached( $subscription, $renewal_order, $error_message, $user_type );
		}

		$this->handle_non_retryable_error( $subscription, $renewal_order, $error_message, $user_type );
	}

	/**
	 * Handle exceptions during renewal
	 */
	protected function handle_renewal_exception( \Exception $e, $subscription, $renewal_order ) {
		$error_message = $e->getMessage();

		if ( $subscription ) {
			$is_payoff = $renewal_order->get_meta( '_sublium_subscription_payoff' );
			if ( 'yes' !== $is_payoff ) {
				$subscription->update_status(
					'OVERDUE',
					array(
						'user_type' => 'SYSTEM',
						'desc'      => __( 'Subscription Status changed to Overdue by System After Renewal payment failed.', 'sublium-subscriptions-for-woocommerce' ),
					)
				);
			}
		}

		// translators: %s: error message.
		$renewal_order->update_status( 'failed', sprintf( __( 'Renewal payment failed: %s', 'sublium-subscriptions-for-woocommerce' ), $error_message ) );

		$this->log_error( $error_message );
	}

	/**
	 * Check if error is retryable
	 */
	protected function is_retryable_error( $error ) {
		$retryable_codes = array(
			'INTERNAL_SERVER_ERROR',
			'SERVICE_UNAVAILABLE',
			'GATEWAY_TIMEOUT',
			'RESOURCE_NOT_FOUND',
			'PAYMENT_SOURCE_NOT_READY',
		);

		if ( is_string( $error ) ) {
			return false;
		}

		if ( is_object( $error ) && isset( $error->code ) ) {
			return in_array( $error->code, $retryable_codes, true );
		}

		return false;
	}

	/**
	 * Get error message from response
	 */
	protected function get_error_message( $error ) {
		if ( is_string( $error ) ) {
			return $error;
		}

		if ( is_object( $error ) && isset( $error->message ) ) {
			return $error->message;
		}

		return __( 'An unknown error occurred', 'sublium-subscriptions-for-woocommerce' );
	}

	/**
	 * Retry payment after error
	 */
	protected function retry_payment( $subscription, $renewal_order, $response, $user_type ) {
		if ( $subscription ) {
			// Create retry activity record
			SubscriptionHelper::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['RETRY'],
					'object_id'   => $renewal_order->get_id(),
					'user_type'   => $user_type,
					'data'        => array(
						'oid'     => $renewal_order->get_id(),
						'error'   => $this->get_error_message( $response->error ),
						'attempt' => $this->retry_interval + 1,
					),
				),
				// translators: %1$s: order ID, %2$d: attempt number.
				sprintf( __( 'Retrying payment for order #%1$s. Attempt %2$d', 'sublium-subscriptions-for-woocommerce' ), $renewal_order->get_id(), $this->retry_interval + 1 )
			);
		}

		sleep( $this->retry_interval );
		++$this->retry_interval;

		return $this->process_renewal_payment( $subscription, $renewal_order, true, $response->error, $user_type );
	}

	/**
	 * Handle authentication required response
	 */
	protected function handle_auth_required( $response, $renewal_order, $subscription, $user_type ) {
		$renewal_order->add_order_note( __( 'This PayPal transaction requires authentication.', 'sublium-subscriptions-for-woocommerce' ) );
		$renewal_order->update_status( 'pending', __( 'Awaiting PayPal authentication', 'sublium-subscriptions-for-woocommerce' ) );

		if ( $subscription ) {
			$subscription->update_status(
				'OVERDUE',
				array(
					'user_type' => 'SYSTEM',
					'desc'      => __( 'Subscription Status changed to Overdue by System after Payment authentication required', 'sublium-subscriptions-for-woocommerce' ),
				)
			);

			// Create activity record
			SubscriptionHelper::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => 'RENEWAL_PAYMENT',
					'action'      => 'AUTHENTICATION_REQ',
					'object_id'   => $renewal_order->get_id(),
					'user_type'   => $user_type,
					'data'        => array(
						'oid' => $renewal_order->get_id(),
					),
				),
				// translators: %s: order ID.
				sprintf( __( 'Payment authentication required for order #%s', 'sublium-subscriptions-for-woocommerce' ), $renewal_order->get_id() )
			);
		}

		return array(
			'result'   => 'requires_authentication',
			'order_id' => $renewal_order->get_id(),
		);
	}

	/**
	 * Handle non-retryable errors
	 */
	protected function handle_non_retryable_error( $subscription, $renewal_order, $error_message, $user_type ) {
		if ( $subscription ) {
			$subscription->update_status(
				'OVERDUE',
				array(
					'user_type' => 'SYSTEM',
					'desc'      => __( 'Subscription Status changed to Overdue by System as Payment failed for order', 'sublium-subscriptions-for-woocommerce' ),
				)
			);

			// Create activity record
			SubscriptionHelper::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => 'RENEWAL_PAYMENT',
					'action'      => 'RETRY',
					'object_id'   => $renewal_order->get_id(),
					'status'      => 2,
					'user_type'   => $user_type,
					'data'        => array(
						'oid'   => $renewal_order->get_id(),
						'error' => $error_message,
					),
				),
				// translators: %1$s: order ID, %2$s: error message.
				sprintf( __( 'Payment failed for order #%1$s. Error: %2$s', 'sublium-subscriptions-for-woocommerce' ), $renewal_order->get_id(), $error_message )
			);
		}

		throw new \Exception( $error_message );// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
	}

	/**
	 * Handle max retries reached
	 */
	protected function handle_max_retries_reached( $subscription, $renewal_order, $error_message, $user_type ) {
		if ( $subscription ) {
			$subscription->update_status(
				'OVERDUE',
				array(
					'user_type' => $user_type,
					'desc'      => __( 'Subscription Status changed to Overdue by System after maximum payment retries reached', 'sublium-subscriptions-for-woocommerce' ),
				)
			);

			$subscription->increment_renewal_count();
			$subscription->save();

			// Create activity record
			SubscriptionHelper::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => 'RENEWAL_PAYMENT',
					'action'      => 'RETRY',
					'object_id'   => $renewal_order->get_id(),
					'status'      => 2,
					'user_type'   => $user_type,
					'data'        => array(
						'oid'   => $renewal_order->get_id(),
						'error' => $error_message,
					),
				),
				// translators: %1$s: order ID, %2$s: error message.
				sprintf( __( 'Maximum payment retries reached for order #%1$s. Error: %2$s', 'sublium-subscriptions-for-woocommerce' ), $renewal_order->get_id(), $error_message )
			);
		}

		throw new \Exception( __( 'Maximum retry attempts reached', 'sublium-subscriptions-for-woocommerce' ) );// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
	}

	/**
	 * Get messages for onhold subscriptions
	 *
	 * @param array        $messages Existing messages array
	 * @param Subscription $subscription The subscription object
	 * @return array Modified messages array
	 */
	public function get_onhold_subscription_messages( $messages, $subscription ) {
		if ( ! $subscription instanceof \Sublium_WCS\Includes\Controller\Subscriptions\Subscription ) {
			return $messages;
		}

		// Check if this subscription uses this gateway
		if ( $subscription->get_gateway() !== $this->id ) {
			return $messages;
		}

		// Add gateway-specific message for onhold subscriptions
		$messages[] = sprintf(
			// translators: %d: subscription ID.
			__( 'Your PayPal subscription #%d is currently on hold awaiting payment confirmation. Your subscription will be activated once the payment is processed via webhook.', 'sublium-subscriptions-for-woocommerce' ),
			$subscription->get_id()
		);

		return $messages;
	}

	/**
	 * Check if subscription is PayPal Subscription Mode (PayPal-managed).
	 *
	 * PayPal Subscription Mode subscriptions are created directly in PayPal
	 * and have limitations that don't exist in Local Token Mode.
	 *
	 * If subscription is available, checks subscription and order meta.
	 * Otherwise, checks gateway settings for subscription mode.
	 *
	 * @param Subscription|null $subscription Subscription object.
	 * @return bool True if subscription is PayPal-managed, false otherwise.
	 * @since 1.0.0
	 */
	protected function is_paypal_subscription_mode( $subscription ) {
		// If subscription is available, check subscription and order meta
		if ( $subscription && $subscription instanceof \Sublium_WCS\Includes\Controller\Subscriptions\Subscription ) {
			// Check if subscription has PayPal subscription ID meta (PayPal Subscription Mode indicator).
			$paypal_subscription_id = $subscription->get_meta( '_fkwcppcp_subscription_id' );
			if ( ! empty( $paypal_subscription_id ) ) {
				return true;
			}

			// Check parent order for subscription mode indicator.
			$parent_order_id = $subscription->get_parent_order_id();
			if ( $parent_order_id > 0 ) {
				$order = wc_get_order( $parent_order_id );
				if ( $order instanceof \WC_Order ) {
					$subscription_mode = $order->get_meta( '_fkwcppcp_subscription_mode' );
					// PayPal Subscription Mode uses 'paypal_subscriptions', Local Token Mode uses 'paypal_vaulting' or empty.
					if ( 'paypal_subscriptions' === $subscription_mode ) {
						return true;
					}
				}
			}
		}

		// If subscription is not available, check gateway settings for subscription mode
		$wc_gateway = $this->get_wc_gateway();
		if ( $wc_gateway && method_exists( $wc_gateway, 'get_option' ) ) {
			$subscription_mode = $wc_gateway->get_option( 'subscription_mode', 'disabled' );
			// PayPal Subscription Mode uses 'paypal_subscriptions', Local Token Mode uses 'paypal_vaulting' or 'disabled'.
			if ( 'paypal_subscriptions' === $subscription_mode ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check if this gateway supports early renewals.
	 *
	 * PayPal Subscription Mode limitation: no manual payment triggers before next cycle.
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether early renewals are supported
	 * @since 1.0.0
	 */
	public function support_early_renewal( $subscription = null ) {
		if ( $subscription && $this->is_paypal_subscription_mode( $subscription ) ) {
			return false;
		}
		return parent::support_early_renewal( $subscription );
	}

	/**
	 * Check if this gateway supports upgrading or downgrading subscriptions.
	 *
	 * PayPal Subscription Mode limitation: no proration (upgrade/downgrade).
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether upgrading/downgrading is supported
	 * @since 1.0.0
	 */
	public function support_downgrade_upgrade( $subscription = null ) {
		if ( $subscription && $this->is_paypal_subscription_mode( $subscription ) ) {
			return false;
		}
		return parent::support_downgrade_upgrade( $subscription );
	}

	/**
	 * Check if this gateway supports updating subscription frequency.
	 *
	 * PayPal Subscription Mode limitation: frequency change must use PayPal /revise or create new subscription.
	 * We allow it but it may require PayPal revision.
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether frequency updates are supported
	 * @since 1.0.0
	 */
	public function can_update_frequency( $subscription = null ) {
		// Frequency change is allowed but may require PayPal revision.
		return parent::can_update_frequency( $subscription );
	}

	/**
	 * Check if this gateway supports rescheduling payment dates.
	 *
	 * PayPal Subscription Mode limitation: no manual change of billing date/anchor.
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether rescheduling is supported
	 * @since 1.0.0
	 */
	public function can_reschedule_payment( $subscription = null ) {
		if ( $subscription && $this->is_paypal_subscription_mode( $subscription ) ) {
			return false;
		}
		return parent::can_reschedule_payment( $subscription );
	}

	/**
	 * Check if this gateway supports adding items to subscriptions.
	 *
	 * PayPal Subscription Mode limitation: no add/remove items after creation.
	 * Quantity is allowed only at subscription creation.
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether adding items is supported
	 * @since 1.0.0
	 */
	public function can_add_item( $subscription = null ) {
		if ( $subscription && $this->is_paypal_subscription_mode( $subscription ) ) {
			return false;
		}
		return parent::can_add_item( $subscription );
	}

	/**
	 * Check if this gateway supports removing items from subscriptions.
	 *
	 * PayPal Subscription Mode limitation: no add/remove items after creation.
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether removing items is supported
	 * @since 1.0.0
	 */
	public function can_remove_item( $subscription = null ) {
		if ( $subscription && $this->is_paypal_subscription_mode( $subscription ) ) {
			return false;
		}
		return parent::can_remove_item( $subscription );
	}

	/**
	 * Check if this gateway supports modifying item prices.
	 *
	 * PayPal Subscription Mode limitation: no modify item price or total directly.
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether modifying item prices is supported
	 * @since 1.0.0
	 */
	public function can_modify_item_price( $subscription = null ) {
		if ( $subscription && $this->is_paypal_subscription_mode( $subscription ) ) {
			return false;
		}
		return parent::can_modify_item_price( $subscription );
	}

	/**
	 * Check if this gateway supports adding fees to subscriptions.
	 *
	 * PayPal Subscription Mode limitation: no mid-cycle billing adjustments.
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether adding fees is supported
	 * @since 1.0.0
	 */
	public function can_add_fee( $subscription = null ) {
		if ( $subscription && $this->is_paypal_subscription_mode( $subscription ) ) {
			return false;
		}
		return parent::can_add_fee( $subscription );
	}

	/**
	 * Check if this gateway supports skipping payments.
	 *
	 * PayPal Subscription Mode limitation: no mid-cycle billing adjustments.
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether skipping payments is supported
	 * @since 1.0.0
	 */
	public function can_skip_payment( $subscription = null ) {
		if ( $subscription && $this->is_paypal_subscription_mode( $subscription ) ) {
			return false;
		}
		return parent::can_skip_payment( $subscription );
	}

	/**
	 * Check if this gateway can resume paused subscriptions.
	 *
	 * PayPal Subscription Mode limitation: resume allowed only if suspended, not cancelled.
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether resuming is supported
	 * @since 1.0.0
	 */
	public function can_resume( $subscription = null ) {
		if ( $subscription && $this->is_paypal_subscription_mode( $subscription ) ) {
			// For PayPal Subscription Mode, check if subscription is cancelled.
			$status = $subscription->get_status();
			if ( \Sublium_WCS\Includes\Controller\Subscriptions\Subscription::STATUSES['CANCELLED'] === $status ) {
				return false; // Cannot resume cancelled PayPal-managed subscriptions.
			}
		}
		return parent::can_resume( $subscription );
	}

	/**
	 * Check if this gateway supports skipping orders.
	 *
	 * PayPal Subscription Mode limitation: no mid-cycle billing adjustments.
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether skipping orders is supported
	 * @since 1.0.0
	 */
	public function can_skip_order( $subscription = null ) {
		if ( $subscription && $this->is_paypal_subscription_mode( $subscription ) ) {
			return false;
		}
		return parent::can_skip_order( $subscription );
	}

	/**
	 * Check if this gateway supports changing the payment method.
	 *
	 * PayPal Subscription Mode limitation: no payment method changes after creation.
	 * Payment method is managed entirely by PayPal for PayPal-managed subscriptions.
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return bool Whether payment method changes are supported
	 * @since 1.0.0
	 */
	public function can_change_payment_method( $subscription = null ) {
		if ( $subscription && $this->is_paypal_subscription_mode( $subscription ) ) {
			return false;
		}
		return parent::can_change_payment_method( $subscription );
	}

	/**
	 * Handle subscription paused.
	 *
	 * When a Sublium subscription status changes to PAUSED,
	 * suspend the PayPal subscription if it's in PayPal Subscription Mode.
	 *
	 * @param \Sublium_WCS\Includes\Controller\Subscriptions\Subscription $subscription The subscription object.
	 * @return void
	 * @since 1.0.0
	 */
	public function handle_subscription_paused( $subscription ) {
		// Only process if this is a PayPal subscription mode subscription
		if ( ! $this->is_paypal_subscription_mode( $subscription ) ) {
			return;
		}

		// Prevent loop: Check if this update was triggered by a PayPal webhook
		$webhook_update_flag = get_transient( 'fkwcppcp_webhook_updating_sublium_' . $subscription->get_id() );
		if ( $webhook_update_flag ) {
			$this->log_info( sprintf( 'Skipping PayPal sync for subscription #%d - update triggered by webhook', $subscription->get_id() ) );
			return;
		}

		// Get PayPal subscription ID
		$paypal_subscription_id = $subscription->get_meta( '_fkwcppcp_subscription_id' );
		if ( empty( $paypal_subscription_id ) ) {
			$this->log_error( 'PayPal subscription ID not found for subscription #' . $subscription->get_id() );
			return;
		}

		// Check current PayPal subscription status to prevent unnecessary API calls
		try {
			$api               = \FunnelKit\PayPal\Includes\Api::get_instance();
			$subscription_data = $api->request( '/v1/billing/subscriptions/' . $paypal_subscription_id );
			if ( ! is_wp_error( $subscription_data ) && isset( $subscription_data->status ) ) {
				if ( 'SUSPENDED' === $subscription_data->status ) {
					$this->log_info( sprintf( 'PayPal subscription #%s already suspended, skipping sync', $paypal_subscription_id ) );
					return;
				}
			}
		} catch ( \Exception $e ) {
			// Continue with suspend attempt if status check fails
			$this->log_error( 'Error checking PayPal subscription status: ' . $e->getMessage() );
		}

		try {
			$api = \FunnelKit\PayPal\Includes\Api::get_instance();

			// Suspend subscription with reason
			$suspend_reason   = __( 'Subscription paused', 'sublium-subscriptions-for-woocommerce' );
			$suspend_response = $api->request( '/v1/billing/subscriptions/' . $paypal_subscription_id . '/suspend', array( 'reason' => $suspend_reason ), 'POST' );

			if ( is_wp_error( $suspend_response ) ) {
				throw new \Exception( $suspend_response->get_error_message() );
			}

			// Log success
			$this->log_info( sprintf( 'PayPal subscription suspended (paused). Subscription ID: %s, Sublium Subscription ID: %s', $paypal_subscription_id, $subscription->get_id() ) );

		} catch ( \Exception $e ) {
			$this->log_error( 'Failed to suspend PayPal subscription (paused): ' . $e->getMessage() );
		}
	}

	/**
	 * Handle subscription pending cancellation.
	 *
	 * When a Sublium subscription status changes to PENDING_CANCEL,
	 * suspend the PayPal subscription if it's in PayPal Subscription Mode.
	 *
	 * @param \Sublium_WCS\Includes\Controller\Subscriptions\Subscription $subscription The subscription object.
	 * @return void
	 * @since 1.0.0
	 */
	public function handle_subscription_pending_cancel( $subscription ) {
		// Only process if this is a PayPal subscription mode subscription
		if ( ! $this->is_paypal_subscription_mode( $subscription ) ) {
			return;
		}

		// Prevent loop: Check if this update was triggered by a PayPal webhook
		$webhook_update_flag = get_transient( 'fkwcppcp_webhook_updating_sublium_' . $subscription->get_id() );
		if ( $webhook_update_flag ) {
			$this->log_info( sprintf( 'Skipping PayPal sync for subscription #%d - update triggered by webhook', $subscription->get_id() ) );
			return;
		}

		// Get PayPal subscription ID
		$paypal_subscription_id = $subscription->get_meta( '_fkwcppcp_subscription_id' );
		if ( empty( $paypal_subscription_id ) ) {
			$this->log_error( 'PayPal subscription ID not found for subscription #' . $subscription->get_id() );
			return;
		}

		// Check current PayPal subscription status to prevent unnecessary API calls
		try {
			$api               = \FunnelKit\PayPal\Includes\Api::get_instance();
			$subscription_data = $api->request( '/v1/billing/subscriptions/' . $paypal_subscription_id );
			if ( ! is_wp_error( $subscription_data ) && isset( $subscription_data->status ) ) {
				if ( 'SUSPENDED' === $subscription_data->status ) {
					$this->log_info( sprintf( 'PayPal subscription #%s already suspended, skipping sync', $paypal_subscription_id ) );
					return;
				}
			}
		} catch ( \Exception $e ) {
			// Continue with suspend attempt if status check fails
			$this->log_error( 'Error checking PayPal subscription status: ' . $e->getMessage() );
		}

		try {
			$api = \FunnelKit\PayPal\Includes\Api::get_instance();

			// Suspend subscription with reason
			$suspend_reason   = __( 'Subscription pending cancellation', 'sublium-subscriptions-for-woocommerce' );
			$suspend_response = $api->request( '/v1/billing/subscriptions/' . $paypal_subscription_id . '/suspend', array( 'reason' => $suspend_reason ), 'POST' );

			if ( is_wp_error( $suspend_response ) ) {
				throw new \Exception( $suspend_response->get_error_message() );
			}

			// Log success
			$this->log_info( sprintf( 'PayPal subscription suspended. Subscription ID: %s, Sublium Subscription ID: %s', $paypal_subscription_id, $subscription->get_id() ) );

		} catch ( \Exception $e ) {
			$this->log_error( 'Failed to suspend PayPal subscription: ' . $e->getMessage() );
		}
	}

	/**
	 * Handle subscription reactivation.
	 *
	 * When a Sublium subscription status changes from PENDING_CANCEL or CANCELLED to ACTIVE,
	 * reactivate the PayPal subscription if it's in PayPal Subscription Mode.
	 *
	 * @param int                                                         $old_status The old status value.
	 * @param int                                                         $new_status The new status value.
	 * @param \Sublium_WCS\Includes\Controller\Subscriptions\Subscription $subscription The subscription object.
	 * @return void
	 * @since 1.0.0
	 */
	public function handle_subscription_reactivate( $old_status, $new_status, $subscription ) {
		// Only process if status is now ACTIVE
		if ( $new_status !== \Sublium_WCS\Includes\Controller\Subscriptions\Subscription::STATUSES['ACTIVE'] ) {
			return;
		}

		// Only process if this is a PayPal subscription mode subscription
		if ( ! $this->is_paypal_subscription_mode( $subscription ) ) {
			return;
		}

		// Prevent loop: Check if this update was triggered by a PayPal webhook
		$webhook_update_flag = get_transient( 'fkwcppcp_webhook_updating_sublium_' . $subscription->get_id() );
		if ( $webhook_update_flag ) {
			$this->log_info( sprintf( 'Skipping PayPal sync for subscription #%d - update triggered by webhook', $subscription->get_id() ) );
			return;
		}

		// Get PayPal subscription ID
		$paypal_subscription_id = $subscription->get_meta( '_fkwcppcp_subscription_id' );
		if ( empty( $paypal_subscription_id ) ) {
			$this->log_error( 'PayPal subscription ID not found for subscription #' . $subscription->get_id() );
			return;
		}

		try {
			$api = \FunnelKit\PayPal\Includes\Api::get_instance();

			// Check current PayPal subscription status
			$subscription_data = $api->request( '/v1/billing/subscriptions/' . $paypal_subscription_id );
			if ( is_wp_error( $subscription_data ) ) {
				throw new \Exception( $subscription_data->get_error_message() );
			}

			// Only reactivate if subscription was previously suspended (not cancelled - cancelled subscriptions cannot be reactivated)
			$current_paypal_status = isset( $subscription_data->status ) ? $subscription_data->status : '';
			if ( 'ACTIVE' === $current_paypal_status ) {
				$this->log_info( sprintf( 'PayPal subscription #%s already active, skipping sync', $paypal_subscription_id ) );
				return;
			}
			if ( 'SUSPENDED' !== $current_paypal_status ) {
				// Log if subscription is cancelled (cannot be reactivated)
				if ( 'CANCELLED' === $current_paypal_status ) {
					$this->log_error( sprintf( 'Cannot reactivate PayPal subscription: subscription #%s is CANCELLED and cannot be revived. PayPal subscription ID: %s', $subscription->get_id(), $paypal_subscription_id ) );
				}
				return;
			}

			// Reactivate subscription with reason
			$reactivate_reason   = __( 'Subscription reactivated by customer', 'sublium-subscriptions-for-woocommerce' );
			$reactivate_response = $api->request( '/v1/billing/subscriptions/' . $paypal_subscription_id . '/activate', array( 'reason' => $reactivate_reason ), 'POST' );

			if ( is_wp_error( $reactivate_response ) ) {
				throw new \Exception( $reactivate_response->get_error_message() );
			}

			// Log success
			$this->log_info( sprintf( 'PayPal subscription reactivated. Subscription ID: %s, Sublium Subscription ID: %s', $paypal_subscription_id, $subscription->get_id() ) );

		} catch ( \Exception $e ) {
			$this->log_error( 'Failed to reactivate PayPal subscription: ' . $e->getMessage() );
		}
	}

	/**
	 * Get array of unsupported features for PayPal gateway
	 *
	 * When PayPal subscription mode is enabled, only these features are supported:
	 * - Cancel: Cancel subscription
	 * - Pause: Pause subscription
	 * - Activate: Activate/reactivate subscription
	 * - Resubscribe: Resubscribe to cancelled subscription (uses reactivate)
	 *
	 * All other features are unsupported in PayPal subscription mode.
	 *
	 * @param Subscription|null $subscription Optional subscription object to check.
	 * @return array Array of unsupported feature names
	 * @since 1.0.0
	 */
	public function unsupported_feature( $subscription = null ) {
		// If not PayPal subscription mode, return empty array (all features supported)
		if ( ! $subscription || ! $this->is_paypal_subscription_mode( $subscription ) ) {
			return array();
		}

		// In PayPal subscription mode, only these features are supported:
		// - cancel, pause, activate/reactivate, resubscribe
		// All other features are unsupported
		return array(
			'update_frequency',
			'reschedule_payment',
			'add_item',
			'remove_item',
			'modify_item_price',
			'add_fee',
			'skip_payment',
			'skip_order',
			'change_payment_method',
			'early_renewal',
			'downgrade_upgrade',
			'resume', // Resume is handled separately via activate for PayPal
		);
	}
}
