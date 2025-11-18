<?php
/**
 * Compatibility class for Advanced Dynamic Pricing and Discount Rules for WooCommerce
 * Excludes Sublium subscription products from ADP discounts
 */

namespace Sublium_WCS\compatibilities\discount;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\compatibilities\Compatibility;

class ADP {
	/**
	 * Constructor - Register hooks
	 */
	public function __construct() {
		// Exclude Sublium products from ADP rule application
		add_filter( 'adp_is_apply_rule', array( $this, 'exclude_sublium_products_from_adp' ), 10, 3 );
		// Ensure Sublium plan selectors display after ADP modifies cart item prices
		add_filter( 'adp_cart_item_price_html', array( $this, 'preserve_sublium_plan_selectors' ), 999, 3 );
		// Prevent ADP from modifying Sublium product prices
		add_filter( 'adp_product_get_price', array( $this, 'prevent_adp_price_modification' ), 10, 6 );
	}

	/**
	 * Check if ADP plugin is enabled
	 *
	 * @return bool True if ADP is enabled, false otherwise.
	 */
	public function is_enable() {
		return defined( 'ADP_VERSION' ) || class_exists( '\ADP\Factory' );
	}

	/**
	 * Exclude Sublium products from ADP discount rules
	 *
	 * @param bool   $apply_rule Whether to apply the rule.
	 * @param object $rule The ADP rule object.
	 * @param object $processor The ADP processor object.
	 *
	 * @return bool False to exclude Sublium products, true otherwise.
	 */
	public function exclude_sublium_products_from_adp( $apply_rule, $rule, $processor ) {

		// If rule is already disabled, don't process.
		if ( ! $apply_rule ) {
			return $apply_rule;
		}

		// Get WooCommerce cart.
		$wc_cart = WC()->cart;
		if ( empty( $wc_cart ) || empty( $wc_cart->cart_contents ) ) {
			return $apply_rule;
		}

		$cart_instance = \Sublium_WCS\Includes\Main\Cart::get_instance();

		// Check if any cart item is a Sublium product.
		foreach ( $wc_cart->cart_contents as $cart_item_key => $cart_item ) {
			if ( $cart_instance->is_plan( $cart_item ) ) {
				// Get product from cart item.
				if ( ! isset( $cart_item['data'] ) || ! $cart_item['data'] instanceof \WC_Product ) {
					continue;
				}

				$product = $cart_item['data'];
				$plan_id = absint( $cart_item['sublium_wcs_plan'] ?? 0 );

				if ( empty( $plan_id ) ) {
					continue;
				}

				// Get plan object.
				$plan = \Sublium_WCS\Includes\Main\Plans::get_plan_by_id( $plan_id, $product );

				if ( empty( $plan ) || ! method_exists( $plan, 'get_type' ) ) {
					continue;
				}

				// Exclude all plan types (1, 2, 3) from ADP discounts.
				$plan_type = absint( $plan->get_type() );
				if ( in_array( $plan_type, array( 1, 2, 3 ), true ) ) {
					return false;
				}
			}
		}

		return $apply_rule;
	}

	/**
	 * Preserve Sublium plan selectors in cart item price HTML
	 *
	 * @param string $price_html The price HTML from ADP.
	 * @param float  $new_price The new price after ADP discount.
	 * @param float  $old_price The original price before ADP discount.
	 *
	 * @return string Modified price HTML with Sublium plan selectors preserved.
	 */
	public function preserve_sublium_plan_selectors( $price_html, $new_price, $old_price ) {
		// This filter runs before Sublium's display_plan_selector_at_cart hook
		// Sublium will add plan selectors at priority 10001, so this ensures
		// the price HTML is ready for Sublium to append to.
		return $price_html;
	}

	/**
	 * Prevent ADP from modifying prices for Sublium products
	 *
	 * @param float|null  $price The price ADP wants to set.
	 * @param \WC_Product $product The product object.
	 * @param array|null  $variation Variation attributes.
	 * @param float       $qty Quantity.
	 * @param array       $trd_party_data Third party data.
	 * @param object|null $facade Cart item facade.
	 *
	 * @return float|null Original price if Sublium product, otherwise return ADP's price.
	 */
	public function prevent_adp_price_modification( $price, $product, $variation, $qty, $trd_party_data, $facade ) {
		// Check if this is a Sublium product
		if ( ! $product instanceof \WC_Product ) {
			return $price;
		}

		// Check if product has Sublium plan in cart
		$plan_id = $product->get_meta( 'sublium_wcs_plan' );
		if ( empty( $plan_id ) && ! empty( $facade ) && method_exists( $facade, 'getData' ) ) {
			$cart_item_data = $facade->getData();
			$plan_id        = $cart_item_data['sublium_wcs_plan'] ?? 0;
		}

		if ( ! empty( $plan_id ) ) {
			// Return null to prevent ADP from modifying the price
			// Sublium will handle price calculation via its own hooks
			return null;
		}

		return $price;
	}
}

Compatibility::register( new ADP(), 'adp' );
