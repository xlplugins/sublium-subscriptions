<?php

namespace Sublium_WCS\Includes\Main;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Helpers\Plan as PlansHelper;
use Sublium_WCS\Includes\Controller\Plans\Subscription;
use Sublium_WCS\Includes\Controller\Plans\SubscribeAndSave;
use Sublium_WCS\Includes\Controller\Plans\Installments;
use Sublium_WCS\Includes\Helpers\Template;
use Sublium_WCS\Includes\Logger;

/**
 * Plans Controller Class
 *
 * Handles plan creation, retrieval, and management for the Sublium system.
 * Controls the business logic for payment plans like subscriptions and installments.
 *
 * @package FKWCS\Gateway\Payments\Includes\Controller
 * @since 1.0.0
 */
class Plans {

	/**
	 * Static cache for plan objects to avoid repeated database queries
	 *
	 * @var array Cache key => Plan object
	 * @since 1.0.0
	 */
	private static $plan_cache = array();

	/**
	 * get plan view accordint to template primarily used at single product page
	 *
	 * @param $product
	 * @param $context
	 *
	 * @return string|void
	 * @since 1.0.0
	 */
	public static function get_plans_view( $product = 0, $context = '' ) {
		try {
			if ( $product === 0 ) {
				return '';
			}

			if ( is_int( $product ) ) {
				$product = wc_get_product( $product );
			}
			if ( ! $product instanceof \WC_Product ) {
				return '';
			}

			self::render_plans_group( self::get_sorted_plans_by_product( $product ), $product, $context, Cart::get_instance()->get_posted_subscription_scheme( $product->get_id() ) );

		} catch ( \Exception | \Error $e ) {
			Logger::log( $e->getMessage(), 'error' );
		}
	}


	public static function get_supported_types() {
		return apply_filters( 'sublium_wcs_supported_product_types', array( 'simple', 'variable' ) );
	}

	public static function get_sorted_plans_by_product( $product ) {
		if ( is_int( $product ) ) {
			$product = wc_get_product( $product );
		}

		if ( ! in_array( $product->get_type(), self::get_supported_types(), true ) && $product->get_type() !== 'variation' ) {
			return array();
		}

		// Get initial plan data and validate early
		$plan_data = PlansHelper::get_plans_by_product( $product );

		if ( empty( $plan_data ) ) {
			return array();
		}

		// Create a single-pass lookup of plans and collect all plan orders
		$plan_lookup     = array();
		$all_plan_orders = array();
		$temp_plan_order = array();
		foreach ( $plan_data as $plan ) {
			$plan_id                 = absint( $plan['id'] );
			$plan_lookup[ $plan_id ] = $plan;

			// Extract plan order data in the same loop
			$pg_data = json_decode( $plan['pg_data'], true );
			if ( ! empty( $pg_data['plan_order'] ) ) {
				$temp_plan_order[] = array_map( 'absint', $pg_data['plan_order'] );
			}
		}
		if ( ! empty( $temp_plan_order ) ) {
			$all_plan_orders = array_merge( $all_plan_orders, ...$temp_plan_order );
		}

		// Use array_unique to get unique plan IDs while preserving order
		$unique_ordered_ids = array_unique( $all_plan_orders );
		// Build sorted plans array using array_filter and array_map in a single pass
		$sorted_plans = array_map(
			function ( $id ) use ( $plan_lookup, $product ) {
				return isset( $plan_lookup[ $id ] ) ? self::get_plan_by_plan_data( $plan_lookup[ $id ], $product ) : null;
			},
			$unique_ordered_ids
		);

		// Filter out invalid plans and validate against product in a single pass
		return array_filter(
			$sorted_plans,
			function ( $plan ) use ( $product ) {
				return $plan && $plan->validate_plan( $product );
			}
		);
	}

	/**
	 * @param $product
	 *
	 * @return string|void
	 */
	public static function get_plans_selectors( $product = 0, $cart_key = '', $context = '', $current_plan = 0 ) {
		try {
			if ( $product === 0 ) {
				return '';
			}

			if ( is_int( $product ) ) {
				$product = wc_get_product( $product );
			}

			if ( ! $product instanceof \WC_Product ) {
				return '';
			}

			$plans = self::get_sorted_plans_by_product( $product );

			if ( empty( $plans ) ) {
				return '';
			}

			// Group plans by type
			$grouped_plans = array(
				1 => array(), // Subscribe and Save
				2 => array(), // Subscriptions
				3 => array(), // Installments
			);

			$group_discounts = array();
			foreach ( $plans as $plan ) {
				if ( method_exists( $plan, 'get_type' ) && isset( $grouped_plans[ $plan->get_type() ] ) && $plan->validate_plan( $product ) ) {
					$grouped_plans[ $plan->get_type() ][]   = $plan; // Group by 'type'
					$group_discounts[ $plan->get_type() ][] = $plan->get_discounted_price_percentage( $product ); // Group by 'type'

				}
			}
			$cart_item = array();
			if ( ! empty( $cart_key ) && (int) ( $current_plan ) === 0 ) {
				$cart_item = WC()->cart->get_cart_item( $cart_key );
				if ( ! empty( $cart_item ) ) {
					$current_plan = $cart_item['sublium_wcs_plan'] ?? 0;
				}
			}
			$one_time_purchase_available = \Sublium_WCS\Includes\Main\Product::get_instance()->if_product_supports_one_time( $plans, $product );

			if ( count( $plans ) === 1 && false === $one_time_purchase_available ) {

				if ( ( $context === 'cart' ) && count( $plans ) === 1 ) {
					Template::get(
						'product/plan-single',
						array(
							'plan'    => reset( $plans ),
							'product' => $product,
							'context' => $context,
						)
					);

					return;
				}

				return;
			}
			if ( 'fkcart-js-data' === $context ) {

				Template::get(
					'product/fkcart-data',
					array(
						'plans'           => $plans,
						'grouped_plans'   => $grouped_plans,
						'group_discounts' => $group_discounts,
						'cart_key'        => $cart_key,
						'current_plan'    => $current_plan,
						'product'         => wc_get_product( $product ),
						'cart_item'       => $cart_item,
						'context'         => $context,
					)
				);
			} else {

				Template::get(
					'product/plan-selections',
					array(
						'plans'           => $plans,
						'grouped_plans'   => $grouped_plans,
						'group_discounts' => $group_discounts,
						'cart_key'        => $cart_key,
						'current_plan'    => $current_plan,
						'product'         => wc_get_product( $product ),
						'cart_item'       => $cart_item,
						'context'         => $context,
					)
				);
			}
		} catch ( \Exception | \Error $e ) {
			Logger::log( $e->getMessage(), 'error' );
		}
	}

	public static function render_plans_group( $plans, $product, $context, $current_plan = 0, $support_one_time = false ) {
		// Capability check for accessing cart data - public frontend display allows all users
		// This is a display function that reads cart_key from URL parameters (GET) or form data
		// GET requests don't require nonce verification, and WooCommerce handles cart POST nonce verification
		$cart_key = '';
		if ( current_user_can( 'read' ) || ! is_user_logged_in() ) {
			// Get cart_key from GET (URL parameters), properly unslashed and sanitized
			$get_cart_key = filter_input( INPUT_GET, 'cart_key', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
			$cart_key     = ! empty( $get_cart_key ) ? sanitize_text_field( wp_unslash( $get_cart_key ) ) : '';
			if ( empty( $cart_key ) ) {
				$get_data = filter_input( INPUT_GET, 'data', FILTER_DEFAULT, FILTER_REQUIRE_ARRAY );
				if ( ! empty( $get_data ) && isset( $get_data['cart_key'] ) ) {
					$cart_key = sanitize_text_field( wp_unslash( $get_data['cart_key'] ) );
				}
			}
			// Also check POST for cart_key (WooCommerce handles nonce verification for cart updates)
			if ( empty( $cart_key ) ) {
				$post_cart_key = filter_input( INPUT_POST, 'cart_key', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
				$cart_key      = ! empty( $post_cart_key ) ? sanitize_text_field( wp_unslash( $post_cart_key ) ) : '';
				if ( empty( $cart_key ) ) {
					$post_data = filter_input( INPUT_POST, 'data', FILTER_DEFAULT, FILTER_REQUIRE_ARRAY );
					if ( ! empty( $post_data ) && isset( $post_data['cart_key'] ) ) {
						$cart_key = sanitize_text_field( wp_unslash( $post_data['cart_key'] ) );
					}
				}
			}
		}

		if ( ! empty( $cart_key ) ) {
			$cart_item = WC()->cart->get_cart_item( $cart_key );
			if ( ! empty( $cart_item ) ) {
				$current_plan = $cart_item['sublium_wcs_plan'] ?? 0;
			}
		}
		$layout = 'skin-default';
		if ( true !== $support_one_time ) {
			$support_one_time = Product::get_instance()->if_product_supports_one_time( $plans, $product );
		}
		if ( false === $support_one_time && empty( $current_plan ) ) {
			$current_plan = reset( $plans )->get_id();
		}

		if ( count( $plans ) === 1 && false === $support_one_time ) {
			Template::get(
				'product/plan-single',
				array(
					'plan'    => reset( $plans ),
					'product' => $product,
					'context' => $context,
				)
			);

			return;
		}

		Template::get(
			"product/{$layout}.template",
			array(
				'plans'                       => $plans,
				'product'                     => $product,
				'current_plan'                => $current_plan,
				'one_time_purchase_available' => $support_one_time,
				'context'                     => $context,
			)
		);
	}

	public static function render_plans_dropdown( $plans, $product, $current_plan = '', $input_add = '', $context = 'cart' ) {
		if ( count( $plans ) === 1 ) {
			Template::get(
				'product/plan-single',
				array(
					'plan'      => reset( $plans ),
					'product'   => $product,
					'context'   => $context,
					'input_add' => $input_add,
				)
			);
		} else {
			$current_plan = reset( $plans )->get_id();
			// Group plans by type
			$grouped_plans = array(
				1 => array(), // Subscribe and Save
				2 => array(), // Subscriptions
				3 => array(), // Installments
			);

			$group_discounts = array();
			foreach ( $plans as $plan ) {
				if ( method_exists( $plan, 'get_type' ) && isset( $grouped_plans[ $plan->get_type() ] ) && $plan->validate_plan( $product ) ) {
					$grouped_plans[ $plan->get_type() ][]   = $plan; // Group by 'type'
					$group_discounts[ $plan->get_type() ][] = $plan->get_discounted_price_percentage( $product ); // Group by 'type'

				}
			}
			Template::get(
				'product/plan-selections',
				array(
					'plans'            => $plans,
					'grouped_plans'    => $grouped_plans,
					'group_discounts'  => $group_discounts,
					'cart_key'         => '',
					'current_plan'     => $current_plan,
					'product'          => wc_get_product( $product ),
					'cart_item'        => array(),
					'support_one_time' => false,
					'context'          => $context,
				)
			);

		}
	}

	/**
	 * Get plan by ID with static caching to improve performance
	 *
	 * @param int              $plan_id The plan ID.
	 * @param \WC_Product|null $product Optional product object.
	 *
	 * @return \Sublium_WCS\Includes\Abstracts\Plan|null Plan object or null if not found.
	 * @since 1.0.0
	 */
	public static function get_plan_by_id( $plan_id = 0, $product = null ) {
		if ( is_null( $plan_id ) || empty( $plan_id ) ) {
			return null;
		}
		// Generate cache key based on plan ID and product ID
		$product_id = $product instanceof \WC_Product ? $product->get_id() : 0;
		$cache_key  = absint( $plan_id ) . '_' . absint( $product_id );
		// Return cached plan if available
		if ( isset( self::$plan_cache[ $cache_key ] ) ) {
			return self::$plan_cache[ $cache_key ];
		}

		if ( $product instanceof \WC_Product ) {
			$plans = self::get_sorted_plans_by_product( $product );

			$plan = array_filter(
				$plans,
				function ( $plan ) use ( $plan_id ) {
					return $plan->get_id() === $plan_id;
				}
			);

			/**
			 * Use cached plan if available
			 */
			if ( ! empty( $plan ) ) {
				$_plan                          = reset( $plan );
				self::$plan_cache[ $cache_key ] = $_plan;
				return $_plan;
			}
		}

		// Fetch plan data from database
		$plan_data = PlansHelper::get_single_plan_id( $plan_id, $product );
		if ( is_null( $plan_data ) ) {
			return null;
		}

		// Get plan class and instantiate
		$plan_class = self::get_plan_class( $plan_data['type'] );
		$plan       = new $plan_class( $plan_id, $plan_data, $product );

		// Cache the plan object

		return $plan;
	}

	public static function get_plan_by_plan_data( $plan_data = null, $product = null ) {
		if ( is_null( $plan_data ) ) {
			return null;
		}

		$plan_class = self::get_plan_class( $plan_data['type'] );

		return new $plan_class( $plan_data['id'], $plan_data, $product );
	}

	public static function get_plan_class( $plan_type ) {
		switch ( $plan_type ) {
			case 1: // Subscription
				return SubscribeAndSave::class;
			case 2: // Subscription with trial
				return Subscription::class;
			case 3: // Subscription with signup fee
				return Installments::class;
		}
	}

	/**
	 * Clear plan cache for a specific plan ID or all plans
	 *
	 * @param int|array|null $plan_id Optional plan ID or array of plan IDs to clear. If null, clears all cache.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function clear_plan_cache( $plan_id = null ) {
		if ( is_null( $plan_id ) ) {
			// Clear all cache
			self::$plan_cache = array();
			return;
		}

		// Clear specific plan(s) from cache
		$plan_ids = is_array( $plan_id ) ? $plan_id : array( $plan_id );
		foreach ( $plan_ids as $id ) {
			$id = absint( $id );
			// Remove all cache entries for this plan ID (with different product IDs)
			foreach ( array_keys( self::$plan_cache ) as $cache_key ) {
				if ( strpos( $cache_key, $id . '_' ) === 0 ) {
					unset( self::$plan_cache[ $cache_key ] );
				}
			}
		}
	}

	/**
	 * Clear plan cache for a specific product
	 *
	 * @param int|\WC_Product $product Product ID or product object.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function clear_product_plan_cache( $product ) {
		$product_id = $product instanceof \WC_Product ? $product->get_id() : absint( $product );
		if ( empty( $product_id ) ) {
			return;
		}

		// Remove all cache entries for this product ID
		foreach ( array_keys( self::$plan_cache ) as $cache_key ) {
			if ( strpos( $cache_key, '_' . $product_id ) !== false ) {
				unset( self::$plan_cache[ $cache_key ] );
			}
		}
	}
}
