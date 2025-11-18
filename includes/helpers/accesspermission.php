<?php

namespace Sublium_WCS\Includes\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use WC_Order;
use Sublium_WCS\compatibilities\Compatibility;

/**
 * Class AccessPermission
 */
class AccessPermission {
	const APP_FEE = '2.9';

	/**
	 * Check if application fee is applicable
	 *
	 * @return bool
	 */
	public static function is_application_fee_applicable() {
		return true;
	}

	/**
	 * Get the application fee percentage
	 *
	 * @return string
	 */
	public static function get_application_fee() {
		return self::APP_FEE;
	}

	/**
	 * Get the application fee percentage
	 *
	 * @param WC_Order|int|array $order_or_package order object, order ID, or WFOCU package array
	 *
	 * @return float val
	 */
	public static function get_application_fee_by_order( $order_or_package ) {
		try {
			// Check if this is a WFOCU package (array with 'products' and 'total' keys)
			if ( is_array( $order_or_package ) && isset( $order_or_package['products'], $order_or_package['total'] ) ) {
				return self::get_application_fee_by_package( $order_or_package );
			}

			// Handle WC_Order object or order ID
			$order = $order_or_package;
			if ( is_int( $order ) ) {
				$order = \wc_get_order( $order );
			}
			if ( ! $order instanceof WC_Order ) {
				return 0.0;
			}

			// check for subscription order (initial subscription creation)
			$subscriptions = sublium_get_subscriptions_for_order( $order, false );

			if ( empty( $subscriptions ) ) {
				// for subscription order, no application fee
				return 0.0;
			}

			// apply fee on full order amount
			$fee_amount = $order->get_total() * ( floatval( self::get_application_fee() ) / 100 );

			return $fee_amount;

		} catch ( \Throwable $e ) {
			return 0.0;
		}
	}

	/**
	 * Get the application fee for WFOCU upsell package
	 *
	 * @param array $package WFOCU package array
	 *
	 * @return float fee amount
	 */
	private static function get_application_fee_by_package( $package ) {
		try {
			if ( empty( $package['products'] ) ) {
				return 0.0;
			}

			// Check if any product in the package has Sublium subscription plan selected
			$has_sublium_subscription = false;

			foreach ( $package['products'] as $product_data ) {
				if ( empty( $product_data['data'] ) || ! $product_data['data'] instanceof \WC_Product ) {
					continue;
				}

				// Check for plan_id in variation data (same logic as WFOCU Sublium compatibility)
				$plan_id = self::get_plan_id_from_offer_data( $product_data );

				if ( false !== $plan_id && $plan_id > 0 ) {
					$has_sublium_subscription = true;
					break;
				}
			}

			// If no Sublium subscription products found, no application fee
			if ( ! $has_sublium_subscription ) {
				return 0.0;
			}

			// Apply fee on the full package total
			$fee_amount = $package['total'] * ( floatval( self::get_application_fee() ) / 100 );

			return $fee_amount;

		} catch ( \Throwable $e ) {
			return 0.0;
		}
	}

	/**
	 * Get plan ID from WFOCU offer data
	 * This matches the logic in WFOCU Sublium compatibility class
	 *
	 * @param array $offer_data WFOCU offer data array
	 *
	 * @return int|false plan ID or false if not found
	 */
	private static function get_plan_id_from_offer_data( $offer_data ) {
		try {
			if ( is_array( $offer_data ) && isset( $offer_data['args']['variation']['_sublium_data'] ) ) {
				$sublium_data = stripslashes( $offer_data['args']['variation']['_sublium_data'] );
				$sublium_data = json_decode( $sublium_data, true );

				if ( isset( $sublium_data['plan_id'] ) ) {
					return absint( $sublium_data['plan_id'] );
				}
			}

			return false;

		} catch ( \Throwable $e ) {
			return false;
		}
	}
}
