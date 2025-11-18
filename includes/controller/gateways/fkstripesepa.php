<?php

namespace Sublium_WCS\Includes\Controller\Gateways;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;
use Sublium_WCS\Includes\Helpers\Dates;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;
use Sublium_WCS\Includes\Main\Gateways;
use FKWCS\Gateway\Stripe\Helper;

class FkStripeSepa extends \Sublium_WCS\Includes\Abstracts\Payment_Gateway {

	public $id             = 'fkwcs_stripe_sepa';
	public $retry_interval = 0;
	public $icon           = SUBLIUM_WCS_WC_URL . '/admin/assets/img/gateways/stripe-sepa.svg';
	public $banner_link    = SUBLIUM_WCS_WC_URL . '/admin/assets/img/gateways/banner-1.svg';
	public $supports       = array(
		'sublium-subscriptions-for-woocommerce',
		'sublium_process_plan_renewal',
		'sublium_mixed_cart',
	);

	protected $is_main_gateway = false;

	public function can_support_token() {
		return true;
	}

	public function __construct() {
		parent::__construct();

		// SEPA-specific mandate data filter
		add_filter( 'fkwcs_payment_intent_data', array( $this, 'maybe_add_sepa_mandate_data_to_request' ), 10, 3 );
		add_filter( 'sublium_wcs_myaccount_notice_for_onhold_subscription', array( $this, 'get_onhold_subscription_messages' ), 10, 2 );
	}

	/**
	 * Get the WooCommerce gateway instance
	 *
	 * @return object|null
	 * @since 1.0.0
	 */
	public function get_wc_gateway() {
		$gateways = WC()->payment_gateways()->payment_gateways();
		return isset( $gateways[ $this->id ] ) ? $gateways[ $this->id ] : null;
	}

	/**
	 * Prepare order source for payment
	 *
	 * @param \WC_Order $order The order
	 * @return object|null
	 * @since 1.0.0
	 */
	protected function prepare_order_source( $order ) {
		if ( ! $order ) {
			return null;
		}

		$wc_gateway = $this->get_wc_gateway();
		if ( ! $wc_gateway ) {
			return null;
		}

		// Use the specific gateway's prepare_order_source method
		if ( method_exists( $wc_gateway, 'prepare_order_source' ) ) {
			return $wc_gateway->prepare_order_source( $order );
		}

		// Fallback to basic source preparation
		$source           = new \stdClass();
		$source->source   = $order->get_meta( '_fkwcs_source_id' );
		$source->customer = $order->get_meta( '_fkwcs_customer_id' );

		return $source;
	}

	/**
	 * Check if default source should be used
	 *
	 * @param object $prepared_source The prepared source
	 * @param mixed  $previous_error Previous error if retrying
	 * @return bool
	 * @since 1.0.0
	 */
	protected function should_use_default_source( $prepared_source, $previous_error ) {
		$wc_gateway = $this->get_wc_gateway();
		if ( ! $wc_gateway ) {
			return false;
		}

		return (
			( $wc_gateway->is_no_such_source_error( $prepared_source->source_object ) ||
				$wc_gateway->is_no_linked_source_error( $prepared_source->source_object ) ||
				$wc_gateway->is_no_such_source_error( $previous_error ) ||
				$wc_gateway->is_no_linked_source_error( $previous_error ) ) &&
			apply_filters( 'fkwcs_stripe_use_default_customer_source', true ) //phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		);
	}

	/**
	 * Get the WC Gateway Title
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Stripe SEPA', 'sublium-subscriptions-for-woocommerce' );
	}

	/**
	 * Get the Gateway Description
	 *
	 * @return string
	 */
	public function get_description() {
		return __( 'Stripe SEPA Direct Debit is an integrated solution that lets you accept subscription payments via SEPA.', 'sublium-subscriptions-for-woocommerce' );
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

		// Check if currency is supported
		if ( ! $this->is_currency_supported() ) {
			$tags[] = array(
				'type'    => 'warning',
				'text'    => esc_html__( 'Currency Not Supported', 'sublium-subscriptions-for-woocommerce' ),
				'tooltip' => esc_html__( 'SEPA Direct Debit only supports EUR currency. Please change your store currency to EUR.', 'sublium-subscriptions-for-woocommerce' ),
			);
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
	 * Get the plugin base file
	 *
	 * @return string
	 * @since 1.0.0
	 */
	protected function get_plugin_base_file() {
		return 'funnelkit-stripe-woo-payment-gateway/funnelkit-stripe-woo-payment-gateway.php';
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
	 * Check if current currency is supported by SEPA
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	protected function is_currency_supported() {
		$supported_currencies = array( 'EUR' );
		$current_currency     = get_woocommerce_currency();
		return in_array( $current_currency, $supported_currencies, true );
	}

	/**
	 * Get payment data for subscription display
	 *
	 * @param Subscription $subscription
	 *
	 * @return array
	 */
	public function get_payment_data( $subscription ) {
		if ( ! $subscription instanceof Subscription ) {
			return array( 'payment_method_string' => __( 'Pay Via SEPA Direct Debit', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$order          = wc_get_order( $subscription->get_parent_order_id() );
		$payment_source = '';

		if ( $order instanceof \WC_Order ) {
			$payment_source = $order->get_meta( '_fkwcs_source_id' );
		}

		if ( empty( $payment_source ) ) {
			$payment_source = $subscription->get_meta( '_fkwcs_source_id' );
		}

		$token_data = Gateways::get_instance()->get_payment_tokens( array( 'token' => $payment_source ) );

		if ( empty( $token_data ) || ! is_array( $token_data ) || ! isset( $token_data['meta'] ) || ! is_array( $token_data['meta'] ) ) {
			return array( 'payment_method_string' => __( 'Pay Via SEPA Direct Debit', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Format SEPA payment method display
		$last4 = $token_data['meta']['last4'] ?? '';
		if ( ! empty( $last4 ) ) {
			$token_data['payment_method_string'] = sprintf(
				// translators: %s: last four digits of payment method.
				__( 'SEPA Direct Debit ending in %s', 'sublium-subscriptions-for-woocommerce' ),
				$last4
			);
		} else {
			$token_data['payment_method_string'] = __( 'SEPA Direct Debit', 'sublium-subscriptions-for-woocommerce' );
		}

		return $token_data;
	}

	/**
	 * Add SEPA mandate data to payment request
	 *
	 * @param array     $data The payment request data
	 * @param \WC_Order $order The order object
	 * @param bool      $is_setup_intent Whether this is a setup intent
	 * @return array Modified payment request data
	 * @since 1.0.0
	 */
	public function maybe_add_sepa_mandate_data_to_request( $data, $order, $is_setup_intent = false ) {//phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		/**
		 * Do not proceed further if there we do not have subscriptions
		 */
		if ( false === $order || ! \Sublium_WCS\Includes\Main\Cart::get_instance()->cart_contains_plan() ) {
			return $data;
		}

		/**
		 * Handle automatic subscription renewal request here
		 */
		if ( 0 < did_action( 'sublium_scheduled_subscription_payment_' . $this->id ) ) {
			$mandate = $order->get_meta( '_stripe_mandate_id', true );
			if ( ! empty( $mandate ) ) {
				$data['mandate'] = $mandate;
				return $data;
			}

			// Check if this is a renewal order
			if ( $order->get_meta( '_sublium_subscription_renewal' ) === 'yes' ) {
				$subscription_id = $order->get_meta( '_sublium_wcs_subscription_id' );
				if ( ! empty( $subscription_id ) ) {
					$subscription = sublium_get_subscription( $subscription_id );
					if ( $subscription ) {
						$parent_order_id = $subscription->get_parent_order_id();
						$parent_order    = wc_get_order( $parent_order_id );

						if ( $parent_order ) {
							$mandate = $parent_order->get_meta( '_stripe_mandate_id', true );
							if ( ! empty( $mandate ) ) {
								$data['mandate'] = $mandate;
								return $data;
							}
						}
					}
				}
			}
		}

		$subscriptions = sublium_get_subscriptions_for_order( $order, true );

		/**
		 * return from here because creating mandate is not required at all
		 */
		if ( ! is_array( $subscriptions ) || 0 === count( $subscriptions ) ) {
			return $data;
		}

		$sub_amount = 0;
		foreach ( $subscriptions as $sub ) {
			$sub_amount += Helper::get_stripe_amount( $sub->get_totals() );
		}

		/**
		 * Avoid creating mandate when zero amount,if zero it will throw an API error later on
		 */
		if ( 0 === $sub_amount ) {
			return $data;
		}

		$sub = reset( $subscriptions );
		return $data;
	}

	/**
	 * Process renewal payment with SEPA-specific handling
	 *
	 * @param \Sublium_WCS\Includes\Controller\Subscriptions\Subscription $local_subscription The subscription being processed
	 * @param \WC_Order                                                   $renewal_order The renewal order
	 * @param bool                                                        $retry Whether to retry failed payments
	 * @param mixed                                                       $previous_error Previous error if retrying
	 * @param int                                                         $user_type The user type
	 *
	 * @return array|void
	 */
	public function process_renewal_payment( $local_subscription, $renewal_order, $retry = true, $previous_error = false, $user_type = 0 ) {
		try {
			if ( class_exists( 'WFOCU_Core' ) && ! is_null( WFOCU_Core()->public ) ) {
				remove_action( 'woocommerce_pre_payment_complete', array( WFOCU_Core()->public, 'maybe_setup_upsell' ), 99 );
			}

			$order_id = $renewal_order->get_id();
			$amount   = $renewal_order->get_total();

			// Log the start of renewal processing
			Helper::log( "Info: Begin processing SEPA subscription renewal payment for order {$order_id} for the amount of {$amount}" );

			// Check for existing authentication failures
			if ( $this->get_wc_gateway()->has_authentication_already_failed( $renewal_order ) ) {
				return;
			}

			$parent_order_id = $local_subscription->get_parent_order_id();
			// Prepare the payment source from the subscription order
			$prepared_source = $this->prepare_order_source( wc_get_order( $parent_order_id ) );

			if ( is_null( $prepared_source ) || ! $prepared_source->customer ) {
				throw new \Exception( 'Failed to process SEPA renewal for order ' . $renewal_order->get_id() . '. Stripe customer id is missing in the order', 200 );
			}

			// SEPA doesn't have card expiration, but check for other source issues
			if ( $this->should_use_default_source( $prepared_source, $previous_error ) ) {
				$prepared_source->source = '';
			}

			// Lock the order to prevent duplicate processing
			$this->get_wc_gateway()->lock_order_payment( $renewal_order );

			// Create and confirm the payment intent
			$response = $this->get_wc_gateway()->create_and_confirm_intent_for_off_session( $renewal_order, $prepared_source );

			// Check if authentication is required
			$is_authentication_required = $this->get_wc_gateway()->is_authentication_required_for_payment( $response );

			// Handle the payment response
			if ( ! empty( $response->error ) && ! $is_authentication_required ) {
				return $this->handle_payment_error( $local_subscription, $renewal_order, $response, $retry, $user_type );
			}

			// Process successful or pending payment
			return $this->handle_successful_payment( $response, $renewal_order, $is_authentication_required, $user_type );

		} catch ( \Exception $e ) {
			Helper::log( $e->getMessage(), 'warning' );
			do_action( 'fkwcs_gateway_stripe_process_payment_error', $e, $renewal_order );//phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

			// Update subscription to PASTDUE status
			if ( $local_subscription ) {
				$local_subscription->update_status(
					Subscription::STATUSES['OVERDUE'],
					array(
						'user_type' => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
						'desc'      => __( 'Subscription Status changed to Overdue by System After SEPA renewal payment failed.', 'sublium-subscriptions-for-woocommerce' ),
					)
				);
			}

			// translators: %s: error message.
			$renewal_order->update_status( 'failed', sprintf( __( 'SEPA renewal payment failed: %s', 'sublium-subscriptions-for-woocommerce' ), $e->getMessage() ) );
		}
	}

	/**
	 * Process upgrade payment with SEPA-specific handling
	 *
	 * @param Subscription $subscription The subscription
	 * @param \WC_Order    $order The upgrade order
	 *
	 * @return bool True if payment succeeded, false otherwise
	 */
	public function process_upgrade_payment( $subscription, $order ) {
		try {
			$order_id = $order->get_id();
			$amount   = $order->get_total();

			// Log the start of upgrade processing
			Helper::log( "Info: Begin processing SEPA payment for order {$order_id} for the amount of {$amount}" );

			// Check for existing authentication failures
			if ( $this->get_wc_gateway()->has_authentication_already_failed( $order ) ) {
				throw new \Exception( 'Authentication has already failed for this order' );
			}

			// Get parent order to get payment source
			$parent_order_id = $subscription->get_parent_order_id();
			$prepared_source = $this->prepare_order_source( wc_get_order( $parent_order_id ) );

			if ( is_null( $prepared_source ) || ! $prepared_source->customer ) {
				throw new \Exception( 'Failed to process SEPA upgrade for order ' . $order->get_id() . '. Stripe customer id is missing in the order', 200 );
			}

			// Lock the order to prevent duplicate processing
			$this->get_wc_gateway()->lock_order_payment( $order );

			// Create and confirm the payment intent
			$response = $this->get_wc_gateway()->create_and_confirm_intent_for_off_session( $order, $prepared_source );

			// Check if authentication is required
			$is_authentication_required = $this->get_wc_gateway()->is_authentication_required_for_payment( $response );

			if ( ! empty( $response->error ) && ! $is_authentication_required ) {
				throw new \Exception( $response->error->message );
			}

			// Process the payment
			if ( $is_authentication_required ) {
				$this->handle_authentication_required( $response, $order, SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'] );
				return false;
			}

			// For SEPA (webhook-based gateway), treat as successful but set order to on-hold
			$response_data = $response->data ?? $response;
			// Save payment details to order
			$this->get_wc_gateway()->save_payment_method_to_order( $order, $prepared_source );

			// Set order to on-hold instead of completing it (webhook will complete it)
			$order->set_transaction_id( $response_data->id );
			// translators: %s: transaction ID.
			$order->update_status( 'on-hold', sprintf( __( 'SEPA upgrade payment initiated - awaiting webhook confirmation: %s', 'sublium-subscriptions-for-woocommerce' ), $response_data->id ) );

			// Log pending status
			SubscriptionHelper::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['UPGRADE_PAYMENT'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['PENDING'],
					'object_id'   => $order->get_id(),
					'user_type'   => SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'],
					'data'        => array(
						'oid' => $order->get_id(),
					),
				),
				// translators: %s: order ID.
				sprintf( __( 'SEPA upgrade payment initiated for order #%s - awaiting webhook confirmation', 'sublium-subscriptions-for-woocommerce' ), $order->get_id() )
			);

			return true;

		} catch ( \Exception $e ) {
			// Log error
			Helper::log( $e->getMessage(), 'error' );

			// Log activity
			SubscriptionHelper::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['UPGRADE_PAYMENT'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['FAILED'],
					'object_id'   => $order->get_id(),
					'status'      => 2,
					'user_type'   => SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'],
					'data'        => array(
						'oid'   => $order->get_id(),
						'error' => $e->getMessage(),
					),
				),
				// translators: %s: error message.
				sprintf( __( 'SEPA upgrade payment failed. Error: %s', 'sublium-subscriptions-for-woocommerce' ), $e->getMessage() )
			);

			// translators: %s: error message.
			$order->update_status( 'pending', sprintf( __( 'SEPA upgrade payment failed: %s', 'sublium-subscriptions-for-woocommerce' ), $e->getMessage() ) );

			return false;
		}
	}

	/**
	 * Handle payment errors and retries for SEPA
	 *
	 * @param Subscription $local_subscription The subscription being processed
	 * @param \WC_Order    $renewal_order The renewal order
	 * @param object       $response The payment response
	 * @param bool         $retry Whether to retry failed payments
	 * @param int          $user_type The user type
	 *
	 * @return array
	 */
	protected function handle_payment_error( $local_subscription, $renewal_order, $response, $retry, $user_type = 0 ) {
		$error_message = Helper::get_localized_error_message( $response->error );

		if ( $this->get_wc_gateway()->is_retryable_error( $response->error ) ) {
			if ( $retry ) {
				if ( 5 <= $this->retry_interval ) {
					// Max retries reached, update subscription status
					if ( $local_subscription ) {
						$local_subscription->update_status(
							Subscription::STATUSES['OVERDUE'],
							array(
								'user_type' => $user_type,
								'desc'      => __( 'Subscription Status changed to Overdue by System after maximum SEPA payment retries reached', 'sublium-subscriptions-for-woocommerce' ),
							)
						);
						$local_subscription->increment_renewal_count();
						$local_subscription->save();

						SubscriptionHelper::create_activity(
							$local_subscription->get_id(),
							array(
								'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT'],
								'action'      => SubscriptionHelper::ACTIVITY_ACTION['RETRY'],
								'object_id'   => $renewal_order->get_id(),
								'status'      => 2,
								'user_type'   => $user_type,
								'data'        => array(
									'oid'   => $renewal_order->get_id(),
									'error' => $error_message,
								),
							),
							// translators: %1$s: order ID, %2$s: error message.
							sprintf( __( 'Maximum SEPA payment retries reached for order #%1$s. Error: %2$s', 'sublium-subscriptions-for-woocommerce' ), $renewal_order->get_id(), $error_message )
						);
					}

					return $this->process_renewal_payment( $local_subscription, $renewal_order, false, $response->error, $user_type );
				}

				if ( $local_subscription ) {
					SubscriptionHelper::create_activity(
						$local_subscription->get_id(),
						array(
							'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT'],
							'action'      => SubscriptionHelper::ACTIVITY_ACTION['RETRY'],
							'object_id'   => $renewal_order->get_id(),
							'status'      => 2,
							'user_type'   => $user_type,
							'data'        => array(
								'oid'     => $renewal_order->get_id(),
								'error'   => $error_message,
								'attempt' => $this->retry_interval + 1,
							),
						),
						// translators: %1$s: order ID, %2$d: attempt number, %3$s: error message.
						sprintf( __( 'Retrying SEPA payment for order #%1$s. Attempt %2$d. Error: %3$s', 'sublium-subscriptions-for-woocommerce' ), $renewal_order->get_id(), $this->retry_interval + 1, $error_message )
					);
				}

				sleep( $this->retry_interval );
				++$this->retry_interval;

				return $this->process_renewal_payment( $local_subscription, $renewal_order, true, $response->error, $user_type );
			}

			// No more retries, update subscription status
			if ( $local_subscription ) {
				$local_subscription->update_status(
					Subscription::STATUSES['OVERDUE'],
					array(
						'user_type' => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
						'desc'      => __( 'Subscription Status changed to Overdue by System. SEPA payment failed for order after retries.', 'sublium-subscriptions-for-woocommerce' ),
					)
				);

				SubscriptionHelper::create_activity(
					$local_subscription->get_id(),
					array(
						'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT'],
						'action'      => SubscriptionHelper::ACTIVITY_ACTION['RETRY'],
						'object_id'   => $renewal_order->get_id(),
						'status'      => 2,
						'user_type'   => $user_type,
						'data'        => array(
							'oid'   => $renewal_order->get_id(),
							'error' => $error_message,
						),
					),
					// translators: %1$s: order ID, %2$s: error message.
					sprintf( __( 'SEPA payment failed for order #%1$s after retries. Error: %2$s', 'sublium-subscriptions-for-woocommerce' ), $renewal_order->get_id(), $error_message )
				);
			}
			throw new \RuntimeException( esc_html( __( 'Sorry, we are unable to process your SEPA payment at this time. Please retry later.', 'sublium-subscriptions-for-woocommerce' ) ) );
		}

		// Non-retryable error, update subscription status
		if ( $local_subscription ) {
			$is_payoff = $renewal_order->get_meta( '_sublium_subscription_payoff' );
			if ( 'yes' !== $is_payoff ) {
				$local_subscription->update_status(
					Subscription::STATUSES['OVERDUE'],
					array(
						'user_type' => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
						'desc'      => __( 'Subscription Status changed to Overdue by System as SEPA payment failed for order', 'sublium-subscriptions-for-woocommerce' ),
					)
				);
			}
			SubscriptionHelper::create_activity(
				$local_subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['RETRY'],
					'object_id'   => $renewal_order->get_id(),
					'status'      => 2,
					'user_type'   => $user_type,
					'data'        => array(
						'oid'   => $renewal_order->get_id(),
						'error' => $error_message,
					),
				),
				// translators: %1$s: order ID, %2$s: error message.
				sprintf( __( 'SEPA payment failed for order #%1$s. Error: %2$s', 'sublium-subscriptions-for-woocommerce' ), $renewal_order->get_id(), $error_message )
			);
		}
		throw new \RuntimeException( esc_html( $error_message ) );
	}

	/**
	 * Handle successful payment processing for SEPA
	 *
	 * @param object    $response The payment response
	 * @param \WC_Order $renewal_order The renewal order
	 * @param bool      $is_authentication_required Whether payment requires authentication
	 * @param int       $user_type The user type
	 *
	 * @return array
	 */
	protected function handle_successful_payment( $response, $renewal_order, $is_authentication_required, $user_type = 0 ) {
		$subscription_id = $renewal_order->get_meta( '_sublium_wcs_subscription_id' );
		$subscription    = $subscription_id ? sublium_get_subscription( $subscription_id ) : null;

		if ( isset( $response->data ) ) {
			$renewal_order->update_meta_data( '_fkwcs_source_id', $response->data->payment_method );
		}

		if ( $is_authentication_required ) {
			$this->handle_authentication_required( $response, $renewal_order, $user_type );

			if ( $subscription ) {
				SubscriptionHelper::create_activity(
					$subscription_id,
					array(
						'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT'],
						'action'      => SubscriptionHelper::ACTIVITY_ACTION['AUTHENTICATION_REQ'],
						'object_id'   => $renewal_order->get_id(),
						'user_type'   => $user_type,
						'data'        => array(
							'oid' => $renewal_order->get_id(),
						),
					),
					// translators: %s: order ID.
					sprintf( __( 'SEPA payment for order #%s requires authentication', 'sublium-subscriptions-for-woocommerce' ), $renewal_order->get_id() )
				);
			}

			return array(
				'result'   => 'requires_authentication',
				'order_id' => $renewal_order->get_id(),
			);
		}

		if ( $this->get_wc_gateway()->maybe_check_for_auth( $response->data ) ) {
			$this->handle_auth_notification( $response, $renewal_order );

			if ( $subscription ) {
				SubscriptionHelper::create_activity(
					$subscription_id,
					array(
						'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT'],
						'action'      => SubscriptionHelper::ACTIVITY_ACTION['AUTHENTICATION_REQ'],
						'object_id'   => $renewal_order->get_id(),
						'user_type'   => $user_type,
						'data'        => array(
							'oid' => $renewal_order->get_id(),
						),
					),
					// translators: %s: order ID.
					sprintf( __( 'SEPA payment for order #%s requires customer authorization', 'sublium-subscriptions-for-woocommerce' ), $renewal_order->get_id() )
				);
			}

			return array(
				'result'   => 'requires_customer_authorization',
				'order_id' => $renewal_order->get_id(),
			);
		}

		$response = $response->data;

		// For SEPA (webhook-based gateway), always treat as successful but set order to on-hold

		$this->get_wc_gateway()->save_intent_to_order( $renewal_order, $response );
		do_action( 'fkwcs_gateway_stripe_process_payment', $response, $renewal_order );//phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		// Set order to on-hold instead of completing it (webhook will complete it)

		// translators: %s: transaction ID.
		$renewal_order->update_status( 'on-hold', sprintf( __( 'SEPA payment initiated - awaiting webhook confirmation: %s', 'sublium-subscriptions-for-woocommerce' ), $response->id ) );

		// Update subscription as if payment was successful to prevent checkout redirect
		if ( $subscription ) {
			$subscription->update_last_payment_date( Dates::get_current_utc_date() );
			$subscription->increment_renewal_count();
			$subscription->reset_retry_count();
			$subscription->save();
			SubscriptionHelper::create_activity(
				$subscription_id,
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['PENDING'],
					'object_id'   => $renewal_order->get_id(),
					'user_type'   => $user_type,
					'data'        => array(
						'oid' => $renewal_order->get_id(),
					),
				),
				// translators: %s: order ID.
				sprintf( __( 'SEPA payment initiated for order #%s - awaiting webhook confirmation', 'sublium-subscriptions-for-woocommerce' ), $renewal_order->get_id() )
			);
		}

		return array(
			'result'         => 'success',
			'order_id'       => $renewal_order->get_id(),
			'transaction_id' => $response->id,
		);
	}

	/**
	 * Handle payment requiring authentication for SEPA
	 *
	 * @param object    $response The payment response
	 * @param \WC_Order $renewal_order The renewal order
	 * @param int       $user_type The user type
	 *
	 * @return void
	 */
	protected function handle_authentication_required( $response, $renewal_order, $user_type = 0 ) {
		do_action( 'fkwcs_gateway_stripe_process_payment_authentication_required', $renewal_order, $response );//phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		$renewal_order->add_order_note( __( 'This SEPA transaction requires authentication.', 'sublium-subscriptions-for-woocommerce' ) );

		$charge = end( $response->error->payment_intent->charges->data );
		$id     = $charge->id;
		$this->get_wc_gateway()->save_intent_to_order( $renewal_order, $response->error->payment_intent );

		$renewal_order->set_transaction_id( $id );
		// translators: %s: transaction ID.
		$renewal_order->update_status( 'failed', sprintf( __( 'Stripe SEPA charge awaiting authentication by user: %s.', 'sublium-subscriptions-for-woocommerce' ), $id ) );

		// Update subscription status to PASTDUE
		$subscription_id = $renewal_order->get_meta( '_sublium_wcs_subscription_id' );
		if ( $subscription_id ) {
			$subscription = sublium_get_subscription( $subscription_id );
			$subscription->update_status(
				Subscription::STATUSES['OVERDUE'],
				array(
					'user_type' => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
					'desc'      => __( 'Subscription Status changed to Overdue by System after SEPA payment authentication required', 'sublium-subscriptions-for-woocommerce' ),
				)
			);

			SubscriptionHelper::create_activity(
				$subscription_id,
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['AUTHENTICATION_REQ'],
					'object_id'   => $renewal_order->get_id(),
					'user_type'   => $user_type,
					'data'        => array(
						'oid' => $renewal_order->get_id(),
						'tid' => $id,
					),
				),
				// translators: %1$s: order ID, %2$s: transaction ID.
				sprintf( __( 'SEPA payment authentication required for order #%1$s. Transaction ID: %2$s', 'sublium-subscriptions-for-woocommerce' ), $renewal_order->get_id(), $id )
			);
		}

		$renewal_order->save();
	}

	/**
	 * Handle auth notification requirements for SEPA
	 */
	protected function handle_auth_notification( $response, $renewal_order ) {
		$charge_attempt_at = $response->data->processing->sepa_debit->customer_notification->completes_at;
		$attempt_date      = wp_date( get_option( 'date_format', 'F j, Y' ), $charge_attempt_at, wp_timezone() );
		$attempt_time      = wp_date( get_option( 'time_format', 'g:i a' ), $charge_attempt_at, wp_timezone() );

		// translators: %1$s: date, %2$s: time.
		$message = sprintf( __( 'The customer must authorize this SEPA payment via the pre-debit notification sent to them by their bank, before %1$s at %2$s, when the charge will be attempted.', 'sublium-subscriptions-for-woocommerce' ), $attempt_date, $attempt_time );

		$renewal_order->add_order_note( $message );
		$renewal_order->update_status( 'pending' );
		$renewal_order->update_meta_data( '_fkwcs_maybe_check_for_auth', 'yes' );
		$this->get_wc_gateway()->save_intent_to_order( $renewal_order, $response->data );

		// Update subscription status to PASTDUE
		$subscription_id = $renewal_order->get_meta( '_sublium_wcs_subscription_id' );
		if ( $subscription_id ) {
			$subscription = sublium_get_subscription( $subscription_id );
			$subscription->update_status(
				Subscription::STATUSES['OVERDUE'],
				array(
					'user_type' => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
					'desc'      => __( 'Subscription Status changed to Overdue by System after SEPA payment authentication needed', 'sublium-subscriptions-for-woocommerce' ),
				)
			);
		}

		$renewal_order->save();
	}

	/**
	 * Handle pending payment status for SEPA
	 */
	protected function handle_pending_payment( $response, $renewal_order ) {
		$this->get_wc_gateway()->save_intent_to_order( $renewal_order, $response );

		if ( ! Helper::get_meta( $renewal_order, '_order_stock_reduced' ) ) {
			wc_reduce_stock_levels( $renewal_order->get_id() );
		}

		$renewal_order->set_transaction_id( $response->id );
		$others_info = __( 'SEPA payment will be completed once payment_intent.succeeded webhook received from Stripe.', 'sublium-subscriptions-for-woocommerce' );

		// translators: %1$s: transaction ID, %2$s: additional information.
		$renewal_order->update_status( 'on-hold', sprintf( __( 'Stripe SEPA charge awaiting payment: %1$s. %2$s', 'sublium-subscriptions-for-woocommerce' ), $response->id, $others_info ) );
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
			// translators: %d: subscription ID.
			__( 'Your SEPA subscription #%d is currently on hold awaiting payment confirmation. Your subscription will be activated once the payment is processed via webhook.', 'sublium-subscriptions-for-woocommerce' ),
			$subscription->get_id()
		);

		return $messages;
	}
}
