<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * Functions used by plugins
 */
if ( ! class_exists( 'Sublium_WC_Payment_Dependencies' ) ) {
	require_once __DIR__ . '/class-sublium-payment-wc-dependencies.php';
}

/**
 * WC Detection
 */
if ( ! function_exists( 'sublium_is_woocommerce_active' ) ) {
	function sublium_is_woocommerce_active() {
		return Sublium_WC_Payment_Dependencies::woocommerce_active_check();
	}

}

if ( ! function_exists( 'sublium_clean' ) ) {
	/**
	 * Sanitize the given string or array
	 *
	 * @param $var
	 *
	 * @return array|mixed|string
	 */
	function sublium_clean( $var ) {
		if ( is_array( $var ) ) {
			return array_map( 'sublium_clean', $var );
		}

		return is_scalar( $var ) ? sanitize_text_field( $var ) : $var;
	}
}

if ( ! function_exists( 'sublium_get_subscription' ) ) {
	/**
	 * @param $subscription_id
	 *
	 * @return \Sublium_WCS\Includes\Controller\Subscriptions\Subscription
	 */
	function sublium_get_subscription( $subscription_id ) {
		$sublium_get_subscription = Sublium_WCS\includes\Data::sublium_get_subscription( $subscription_id );

		return $sublium_get_subscription;
	}
}

if ( ! function_exists( 'sublium_get_subscriptions_for_order' ) ) {
	/**
	 * Get subscriptions for order
	 *
	 * @param $order WC_Order || int
	 * @param bool                  $_object return object or array
	 *
	 * @return \Sublium_WCS\Includes\Controller\Subscriptions\Subscription|false|array
	 */
	function sublium_get_subscriptions_for_order( $order, $_object = false ) {

		if ( ! $order instanceof WC_Order && ! is_int( $order ) ) {
			return false;
		}

		if ( is_int( $order ) ) {
			$order = wc_get_order( $order );
		}

		if ( ! $order instanceof WC_Order ) {
			return false;
		}

		// Get subscription data from order meta
		$subscription_data = $order->get_meta( '_sublium_wcs_subscription_id', false );

		if ( empty( $subscription_data ) ) {
			return false;
		}

		// ids from subscription_data WC_Order_Meta
		$subscription_ids = array();
		foreach ( $subscription_data as $subscription_id ) {
			$subscription_ids[] = (int) $subscription_id->value;
		}

		// return ids
		if ( ! $_object ) {
			return $subscription_ids;
		}

		$subscriptions = array();
		foreach ( $subscription_ids as $subscription_id ) {
			$subscription = sublium_get_subscription( $subscription_id );
			if ( $subscription ) {
				$subscriptions[ $subscription_id ] = $subscription;
			}
		}

		return $subscriptions;
	}
}

if ( ! function_exists( 'sublium_get_subscription_renewal_orders' ) ) {
	/**
	 * Get subscription renewal orders
	 *
	 * @param $subscription_id int
	 *
	 * @return array
	 */
	function sublium_get_subscription_renewal_orders( $subscription_id ) {
		return wc_get_orders(
			array(
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'meta_query' => array(
					'relation' => 'AND',
					array(
						'key'   => '_sublium_wcs_subscription_id',
						'value' => $subscription_id,
					),
					array(
						'relation' => 'OR',
						array(
							'key'   => '_sublium_wcs_subscription_renewal',
							'value' => 'yes',
						),
						array(
							'key'   => '_sublium_wcs_subscription_payoff',
							'value' => 'yes',
						),
					),
				),
				'return'     => 'ids',
			)
		);
	}
}

if ( ! function_exists( 'sublium_order_contains_renewal' ) ) {
	/**
	 * Check if order contains renewal
	 *
	 * @param $order WC_Order || int
	 *
	 * @return bool
	 */
	function sublium_order_contains_renewal( $order ) {

		if ( ! $order instanceof WC_Order && ! is_int( $order ) ) {
			return false;
		}

		if ( is_int( $order ) ) {
			$order = wc_get_order( $order );
		}

		if ( ! $order instanceof WC_Order ) {
			return false;
		}

		return $order->get_meta( '_sublium_wcs_subscription_renewal' ) === 'yes';
	}
}

if ( ! function_exists( 'sublium_order_contains_resubscribe' ) ) {
	/**
	 * Check if order contains resubscribe
	 *
	 * @param $order WC_Order || int
	 *
	 * @return bool
	 */
	function sublium_order_contains_resubscribe( $order ) {

		if ( ! $order instanceof WC_Order && ! is_int( $order ) ) {
			return false;
		}

		if ( is_int( $order ) ) {
			$order = wc_get_order( $order );
		}

		if ( ! $order instanceof WC_Order ) {
			return false;
		}

		return $order->get_meta( '_sublium_wcs_resubscribe' ) === 'yes';
	}
}

if ( ! function_exists( 'sublium_order_is_upgrade' ) ) {
	/**
	 * Check if order is upgrade order
	 *
	 * @param $order WC_Order || int
	 *
	 * @return bool
	 */
	function sublium_order_is_upgrade( $order ) {

		if ( ! $order instanceof WC_Order && ! is_int( $order ) ) {
			return false;
		}

		if ( is_int( $order ) ) {
			$order = wc_get_order( $order );
		}

		if ( ! $order instanceof WC_Order ) {
			return false;
		}

		return $order->get_meta( '_sublium_wcs_upgrade_order' ) === 'yes';
	}
}

/**
 * Check if a subscription is PayPal-managed (PayPal Subscription Mode).
 *
 * PayPal Subscription Mode subscriptions are created directly in PayPal
 * and have limitations that don't exist in Local Token Mode.
 *
 * @param int|object $subscription_id Subscription ID or Subscription object.
 * @return bool True if subscription is PayPal-managed, false otherwise.
 * @since 1.0.0
 */
if ( ! function_exists( 'sublium_is_paypal_subscription' ) ) {
	function sublium_is_paypal_subscription( $subscription_id ) {
		return \Sublium_WCS\Includes\Helpers\Subscription::is_paypal_subscription( $subscription_id );
	}
}

/**
 * Block unsupported action for PayPal-managed subscriptions and show notice.
 *
 * @param string $feature_name The feature/action name being blocked.
 * @param bool   $is_admin_context Whether this is in admin context (default: false).
 * @return bool True if action was blocked, false otherwise.
 * @since 1.0.0
 */
if ( ! function_exists( 'sublium_block_paypal_unsupported' ) ) {
	function sublium_block_paypal_unsupported( $feature_name, $is_admin_context = false ) {
		return \Sublium_WCS\Includes\Helpers\Subscription::block_paypal_unsupported( $feature_name, $is_admin_context );
	}
}
