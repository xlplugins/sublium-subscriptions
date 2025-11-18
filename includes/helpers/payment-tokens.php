<?php

namespace Sublium_WCS\Includes\Helpers;

use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * Sublium Payment Tokens
 *
 * An API for storing and managing tokens for subscriptions.
 *
 * @package  Sublium
 * @category Class
 * @author   FunnelKit
 * @since    1.0.0
 */
class Payment_Tokens extends \WC_Payment_Tokens {

	// A cache of a customer's payment tokens to avoid running multiple queries in the same request.
	protected static $customer_tokens = array();

	/**
	 * Update the subscription payment meta to change from an old payment token to a new one.
	 *
	 * @param  Subscription     $subscription The subscription to update.
	 * @param  WC_Payment_Token $new_token   The new payment token.
	 * @param  WC_Payment_Token $old_token   The old payment token.
	 * @return bool Whether the subscription was updated or not.
	 */
	public static function update_subscription_token( $subscription, $new_token, $old_token ) {
		$token_payment_gateway = $old_token->get_gateway_id();
		$payment_meta_table    = self::get_subscription_payment_meta( $subscription, $token_payment_gateway );

		// Attempt to find the token meta key from the subscription payment meta and the old token.
		if ( is_array( $payment_meta_table ) ) {
			foreach ( $payment_meta_table as $meta ) {
				foreach ( $meta as $meta_key => $meta_data ) {
					if ( $old_token->get_token() === $meta_data['value'] ) {
						// Check if this is a gateway change (different gateway IDs)
						if ( $old_token->get_gateway_id() !== $new_token->get_gateway_id() ) {
							$subscription->update_gateway( $new_token->get_gateway_id() );
						}

						// Update subscription meta
						$subscription->update( $meta_key, $new_token->get_token() );

						// Also update customer ID in subscription if it's different
						$customer_key    = apply_filters( 'fkwcs_stripe_customer_key', '_fkwcs_customer_id' );//phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
						$new_customer_id = $new_token->get_meta( 'stripe_customer_id' );
						if ( ! empty( $new_customer_id ) ) {
							$subscription->update( $customer_key, $new_customer_id );
						}

						$subscription->save();

						// Also update parent order meta so renewal process can find the correct payment source
						$parent_order_id = $subscription->get_parent_order_id();
						if ( $parent_order_id ) {
							$parent_order = wc_get_order( $parent_order_id );
							if ( $parent_order ) {
								$parent_order->update_meta_data( $meta_key, $new_token->get_token() );

								// Also update customer ID if it's different
								$customer_key    = apply_filters( 'fkwcs_stripe_customer_key', '_fkwcs_customer_id' );//phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
								$new_customer_id = $new_token->get_meta( 'stripe_customer_id' );
								if ( ! empty( $new_customer_id ) ) {
									$parent_order->update_meta_data( $customer_key, $new_customer_id );
								}

								$parent_order->save();
							}
						}
						break 2;
					}
				}
			}
		}

		// Copy the new token to the last renewal order if it needs payment so the retry system will pick up the new method.
		$renewal_orders = $subscription->get_renewal_orders();

		if ( ! empty( $renewal_orders ) ) {
			$last_renewal_order_id = end( $renewal_orders );
			$last_renewal_order    = wc_get_order( $last_renewal_order_id );

			if ( $last_renewal_order && $last_renewal_order->needs_payment() ) {
				// Copy payment method to order
				$last_renewal_order->set_payment_method( $subscription->get_gateway() );
				$gateway_instance = $subscription->get_gateway_instance();
				$gateway_title    = $gateway_instance ? $gateway_instance->get_title() : $subscription->get_gateway();
				$last_renewal_order->set_payment_method_title( $gateway_title );
				$last_renewal_order->save();
			}
		}

		/**
		 * Enable third-party plugins to run their own updates and filter whether the token was updated or not.
		 *
		 * @param bool Whether the token was updated. Default is true.
		 * @param Subscription  $subscription
		 * @param WC_Payment_Token $new_token
		 * @param WC_Payment_Token $old_token
		 */
		$updated = apply_filters( 'sublium_wcs_update_subscription_token', true, $subscription, $new_token, $old_token );

		if ( $updated ) {
			do_action( 'sublium_wcs_subscription_token_changed', $subscription, $new_token, $old_token );
		}

		return $updated;
	}

	/**
	 * Get all payment meta on a subscription for a gateway.
	 *
	 * @param Subscription $subscription The subscription to update.
	 * @param string       $gateway_id The target gateway ID.
	 * @return bool|array Payment meta data. False if no meta is found.
	 * @since 1.0.0
	 */
	public static function get_subscription_payment_meta( $subscription, $gateway_id ) {

		$payment_method_meta = apply_filters( 'sublium_wcs_subscription_payment_meta', array(), $subscription );
		if ( is_array( $payment_method_meta ) && isset( $payment_method_meta[ $gateway_id ] ) && is_array( $payment_method_meta[ $gateway_id ] ) ) {
			return $payment_method_meta[ $gateway_id ];
		}

		// Fallback to common payment meta keys
		$common_meta_keys = array(
			'_fkwcs_source_id',
			'_stripe_source_id',
			'_square_source_id',
			'_paypal_billing_agreement_id',
		);

		$payment_meta = array();
		foreach ( $common_meta_keys as $meta_key ) {
			$meta_value = $subscription->get_meta( $meta_key );
			if ( ! empty( $meta_value ) ) {
				$payment_meta[] = array(
					$meta_key => array(
						'value' => $meta_value,
					),
				);
			}
		}

		return ! empty( $payment_meta ) ? $payment_meta : false;
	}

	/**
	 * Get subscriptions by a WC_Payment_Token. All automatic subscriptions with the token's payment method,
	 * customer id and token value stored in post meta will be returned.
	 *
	 * @param  WC_Payment_Token $payment_token Payment token object.
	 * @return array subscription objects
	 * @since  1.0.0
	 */
	public static function get_subscriptions_from_token( $payment_token ) {
		$user_subscriptions = array();
		$user_id            = $payment_token->get_user_id();
		$gateway_id         = $payment_token->get_gateway_id();
		$token_value        = $payment_token->get_token();

		// Get user's subscriptions
		$subscriptions_db      = new \Sublium_WCS\Includes\database\Subscriptions();
		$user_subscription_ids = $subscriptions_db->read(
			array(
				'user_id' => $user_id,
				'gateway' => $gateway_id,
			),
			-1,
			0,
			'id'
		);

		if ( ! empty( $user_subscription_ids ) ) {
			foreach ( $user_subscription_ids as $subscription_data ) {
				$subscription = new Subscription( $subscription_data['id'] );

				if ( ! $subscription->exists ) {
					continue;
				}

				// Check if subscription is active and uses automatic payments
				// Note: Using numeric status values as defined in Subscription class
				$status = $subscription->get_status();

				if ( ! in_array( $status, array( 3, 2 ), true ) ) { // 3 = ACTIVE, 2 = TRIALING
					continue;
				}

				// Check if subscription uses this token
				$payment_meta = self::get_subscription_payment_meta( $subscription, $gateway_id );

				if ( is_array( $payment_meta ) ) {
					foreach ( $payment_meta as $meta ) {
						foreach ( $meta as $meta_key => $meta_data ) {//phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
							if ( $token_value === $meta_data['value'] ) {
								$user_subscriptions[ $subscription->get_id() ] = $subscription;
								break 2;
							}
						}
					}
				}
			}
		}

		return apply_filters( 'sublium_wcs_subscriptions_from_payment_token', $user_subscriptions, $payment_token );
	}

	/**
	 * Get a list of customer payment tokens. Caches results to avoid multiple database queries per request
	 *
	 * @param  int (optional) The customer id - defaults to the current user.
	 * @param  string (optional) Gateway ID for getting tokens for a specific gateway.
	 * @return array of WC_Payment_Token objects.
	 * @since  1.0.0
	 */
	public static function get_customer_tokens( $customer_id = '', $gateway_id = '' ) {
		if ( '' === $customer_id ) {
			$customer_id = get_current_user_id();
		}

		if ( ! isset( self::$customer_tokens[ $customer_id ][ $gateway_id ] ) ) {
			self::$customer_tokens[ $customer_id ][ $gateway_id ] = parent::get_customer_tokens( $customer_id, $gateway_id );
		}

		return self::$customer_tokens[ $customer_id ][ $gateway_id ];
	}

	/**
	 * Get the customer's alternative token.
	 *
	 * @param  WC_Payment_Token $token The token to find an alternative for.
	 * @return WC_Payment_Token The customer's alternative token.
	 * @since 1.0.0
	 */
	public static function get_customers_alternative_token( $token ) {
		$payment_tokens    = self::get_customer_tokens( $token->get_user_id(), $token->get_gateway_id() );
		$alternative_token = null;

		// Remove the token we're trying to find an alternative for.
		unset( $payment_tokens[ $token->get_id() ] );

		if ( count( $payment_tokens ) === 1 ) {
			$alternative_token = reset( $payment_tokens );
		} else {
			foreach ( $payment_tokens as $payment_token ) {
				// If there is a default token we can use it as an alternative.
				if ( $payment_token->is_default() ) {
					$alternative_token = $payment_token;
					break;
				}
			}
		}

		return $alternative_token;
	}

	/**
	 * Determine if the customer has an alternative token.
	 *
	 * @param  WC_Payment_Token $token Payment token object.
	 * @return bool
	 * @since 1.0.0
	 */
	public static function customer_has_alternative_token( $token ) {
		return self::get_customers_alternative_token( $token ) !== null;
	}
}
