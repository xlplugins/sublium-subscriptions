<?php
/**
 * name: Discount Rules for WooCommerce lite
 * URI: https://www.flycart.org
 */

namespace Sublium_WCS\compatibilities\discount;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\compatibilities\Compatibility;

class WDR {
	public function __construct() {
		// Exclude products with recurring type plans (type 2) from WDR discount calculation
		add_filter( 'advanced_woo_discount_rules_calculate_discount_for_cart_item', array( $this, 'exclude_subscription_products_from_wdr' ), 10, 2 );
	}

	public function is_enable() {
		return defined( 'WDR_SLUG' );
	}

	/**
	 * Exclude products with recurring type plans from WDR discount calculation
	 *
	 * @param bool  $calculate_discount Whether to calculate discount for cart item.
	 * @param array $cart_item Cart item data.
	 *
	 * @return bool False to exclude recurring type plans, true otherwise.
	 */
	public function exclude_subscription_products_from_wdr( $calculate_discount, $cart_item ) {
		// Check if cart item has a plan.
		if ( empty( $cart_item ) || ! isset( $cart_item['sublium_wcs_plan'] ) || empty( $cart_item['sublium_wcs_plan'] ) ) {
			return $calculate_discount;
		}

		// Get product from cart item.
		if ( ! isset( $cart_item['data'] ) || ! $cart_item['data'] instanceof \WC_Product ) {
			return $calculate_discount;
		}

		$product = $cart_item['data'];
		$plan_id = absint( $cart_item['sublium_wcs_plan'] );

		if ( empty( $plan_id ) ) {
			return $calculate_discount;
		}

		// Get plan object.
		$plan = \Sublium_WCS\Includes\Main\Plans::get_plan_by_id( $plan_id, $product );

		if ( empty( $plan ) || ! method_exists( $plan, 'get_type' ) ) {
			return $calculate_discount;
		}

		// Exclude only recurring type plans (type 2) from WDR discounts.
		$plan_type = absint( $plan->get_type() );
		if ( 2 === $plan_type || 3 === $plan_type || 1 === $plan_type ) {
			return false;
		}

		return $calculate_discount;
	}
}

Compatibility::register( new WDR(), 'wdr' );
