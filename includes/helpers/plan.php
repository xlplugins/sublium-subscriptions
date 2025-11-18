<?php

namespace Sublium_WCS\Includes\Helpers;

use Sublium_WCS\Includes\Database\Plan as PlansDB;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class Plan {
	private static $raw_plans      = array();
	private static $relation_cache = array();

	/**
	 * @param $plan_id
	 *
	 * @return array|null
	 */
	public static function get_single_plan_id( $plan_id ) {
		$planDb      = new PlansDB();
		$single_plan = $planDb->get( $plan_id );
		if ( empty( $single_plan ) ) {
			return null;
		}

		return self::map_plan_data( $single_plan );
	}

	public static function map_plan_data( $plan ) {

		return array(
			'id'                => (int) $plan['id'],
			'plan_group_id'     => (int) $plan['plan_group_id'],
			'title'             => $plan['title'],
			'type'              => (int) $plan['type'],
			'billing_frequency' => (int) $plan['billing_frequency'],
			'billing_interval'  => (int) $plan['billing_interval'],
			'billing_length'    => (int) $plan['billing_length'],
			'signup_fee'        => $plan['signup_fee'],
			'offer'             => $plan['offer'] ?: null,
			'free_trial'        => (int) $plan['free_trial'],
			'data'              => $plan['data'] ?: null,
			'status'            => isset( $plan['status'] ) ? (int) $plan['status'] : 1,
			'pg_data'           => isset( $plan['pg_data'] ) ? $plan['pg_data'] : array(),
			'object_type'       => isset( $plan['object_type'] ) ? $plan['object_type'] : 2,
		);
	}

	/**
	 * @param $product \WC_Product;
	 * @param $key
	 *
	 * @return void|null
	 */
	public static function get_runtime_meta( $product, $key ) {
		if ( empty( $key ) || ! $product instanceof \WC_Product ) {
			return null;
		}

		return $product->get_meta( $key );
	}

	public static function get_plans_by_product( $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return array();
		}
		if ( isset( self::$raw_plans[ $product->get_id() ] ) ) {
			return self::$raw_plans[ $product->get_id() ];
		}
		$planDb = new PlansDB();

		$raw_plans = $planDb->find_plans_by_product( $product );
		if ( empty( $raw_plans ) ) {
			return array();
		}

		self::$raw_plans[ $product->get_id() ] = $raw_plans;

		return array_map( array( __CLASS__, 'map_plan_data' ), self::$raw_plans[ $product->get_id() ] );
	}

	public static function get_plan_types() {
		return array(
			2 => array(
				'type'        => '2',
				'name'        => __( 'Recurring', 'sublium-subscriptions-for-woocommerce' ),
				'sub_title'   => __( 'For Virtual Products', 'sublium-subscriptions-for-woocommerce' ),
				'description' => __( 'Automatically charge recurring payments for digital services and content.', 'sublium-subscriptions-for-woocommerce' ),
				'isPro'       => false,
				'slug'        => 'recurring',
			),
			1 => array(
				'type'        => '1',
				'name'        => __( 'Subscribe & Save', 'sublium-subscriptions-for-woocommerce' ),
				'sub_title'   => __( 'For Physical Products', 'sublium-subscriptions-for-woocommerce' ),
				'description' => __( 'Set up automatic payments and deliveries for physical goods.', 'sublium-subscriptions-for-woocommerce' ),
				'isPro'       => true,
				'slug'        => 'subscribe',
			),
			3 => array(
				'type'        => '3',
				'name'        => __( 'Installments', 'sublium-subscriptions-for-woocommerce' ),
				'sub_title'   => __( 'Any Product Type', 'sublium-subscriptions-for-woocommerce' ),
				'description' => __( 'Offer split payments for products to make them more affordable.', 'sublium-subscriptions-for-woocommerce' ),
				'isPro'       => true,
				'slug'        => 'installments',
			),
		);
	}

	public static function get_default_schema() {
		return array(
			'type'  => 'accordion',
			'key'   => 'accordion',
			'items' => array(
				array(
					'key'    => 'free_trial_tag',
					'label'  => __( 'Free Trial', 'sublium-subscriptions-for-woocommerce' ),
					'fields' => array(
						array(
							'type'         => 'number',
							'key'          => 'free_trial',
							'label'        => __( 'Period', 'sublium-subscriptions-for-woocommerce' ),
							'suffix'       => __( 'Day (s)', 'sublium-subscriptions-for-woocommerce' ),
							'class'        => 'is-half',
							'min'          => 1,
							'allowDecimal' => false,
						),
					),
				),
				array(
					'key'    => 'signup_fee',
					'label'  => __( 'Signup Fee', 'sublium-subscriptions-for-woocommerce' ),
					'fields' => array(
						array(
							'type'    => 'radio',
							'key'     => 'signup_fee_type',
							'options' => array(
								array(
									'key'   => 'fixed',
									'label' => __( 'Fixed Amount', 'sublium-subscriptions-for-woocommerce' ),
								),
								array(
									'key'   => 'percentage',
									'label' => __( 'Percentage', 'sublium-subscriptions-for-woocommerce' ),
								),
							),
							'inline'  => true,
						),
						array(
							'type'    => 'number',
							'key'     => 'signup_amount',
							'label'   => __( 'Amount', 'sublium-subscriptions-for-woocommerce' ),
							'prefix'  => function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '$',
							'toggler' => array(
								'key'   => 'signup_fee_type',
								'value' => array(
									'fixed',
								),
							),
							'class'   => 'is-half',
							'info'    => __( 'Leave blank if you don\'t want to add a signup fee.', 'sublium-subscriptions-for-woocommerce' ),
						),
						array(
							'type'    => 'number',
							'key'     => 'signup_amount',
							'label'   => __( 'Value', 'sublium-subscriptions-for-woocommerce' ),
							'suffix'  => '%',
							'toggler' => array(
								'key'   => 'signup_fee_type',
								'value' => array(
									'percentage',
								),
							),
							'class'   => 'is-half',
							'min'     => 0,
							'max'     => 100,
							'info'    => __( 'Leave blank if you don\'t want to add a signup fee.', 'sublium-subscriptions-for-woocommerce' ),
						),
					),
				),
				array(
					'key'    => 'expiry',
					'label'  => __( 'Expiry', 'sublium-subscriptions-for-woocommerce' ),
					'fields' => array(
						array(
							'type'    => 'select',
							'key'     => 'subscription_ends',
							'label'   => __( 'Subscription Ends', 'sublium-subscriptions-for-woocommerce' ),
							'options' => array(
								array(
									'key'   => 'never',
									'label' => __( 'Until User Cancels', 'sublium-subscriptions-for-woocommerce' ),
								),
								array(
									'key'   => 'successful_payment',
									'label' => __( 'After X Successful Payments', 'sublium-subscriptions-for-woocommerce' ),
								),
							),
							'class'   => 'is-half',
						),
						array(
							'type'         => 'number',
							'key'          => 'subscription_ends_payment_count',
							'label'        => __( 'Number of Payments', 'sublium-subscriptions-for-woocommerce' ),
							'class'        => 'is-half',
							'toggler'      => array(
								'key'   => 'subscription_ends',
								'value' => array(
									'successful_payment',
								),
							),
							'min'          => 1,
							'allowDecimal' => false,
						),
					),
				),
				// [
				// "key"    => "prepaid_wrap",
				// "label"  => __( "Prepaid", "sublium-subscriptions-for-woocommerce" ),
				// "fields" => [
				// [
				// "type"  => "number",
				// "key"   => "prepaid",
				// "label" => __( "Number of Advance Payment", "sublium-subscriptions-for-woocommerce" ),
				// "hint"  => __( "You can charge the advance prepaid amount into no of {{advance_payment}} subscription amount", "sublium-subscriptions-for-woocommerce" )
				// ]
				// ]
				// ],
				// [
				// "key"    => "free_gift",
				// "label"  => __( "Free Gift", "sublium-subscriptions-for-woocommerce" ),
				// "fields" => [
				// [
				// "type"   => "number",
				// "key"    => "free_gift_event",
				// "label"  => __( "Event", "sublium-subscriptions-for-woocommerce" ),
				// "prefix" => __( "On", "sublium-subscriptions-for-woocommerce" ),
				// "suffix" => __( "Order", "sublium-subscriptions-for-woocommerce" ),
				// "hint"   => __( "Free gift will apply {{order count}} order after user subscribes this plan", "sublium-subscriptions-for-woocommerce" ),
				// "min"    => 0
				// ],
				// [
				// "type"         => "select",
				// "key"          => "free_gift_products",
				// "label"        => __( "Product", "sublium-subscriptions-for-woocommerce" ),
				// "multiple"     => true,
				// "isSearchable" => true,
				// "api"          => "/v1/products"
				// ]
				// ]
				// ],
				// [
				// "key"    => "recommended",
				// "label"  => __( "Recommended", "sublium-subscriptions-for-woocommerce" ),
				// "fields" => [
				// [
				// "type"  => "input",
				// "key"   => "recommended_text",
				// "label" => __( "Text", "sublium-subscriptions-for-woocommerce" )
				// ]
				// ]
				// ],
				array(
					'key'    => 'display_content',
					'label'  => __( 'Plan Information', 'sublium-subscriptions-for-woocommerce' ),
					'hint'   => __( 'Show the selling plan breakdown below after the user selects it.', 'sublium-subscriptions-for-woocommerce' ),
					'fields' => array(
						array(
							'type'    => 'textarea',
							'key'     => 'display_summary',
							'label'   => __( 'Pricing Breakdown', 'sublium-subscriptions-for-woocommerce' ),
							'tooltip' => __( 'After selecting a selling plan, customers can view details like frequency, pricing, free trial, signup fee, and expiry on the product page.', 'sublium-subscriptions-for-woocommerce' ),
						),
						array(
							'type'    => 'textarea',
							'key'     => 'additional_description',
							'label'   => __( 'Additional Description', 'sublium-subscriptions-for-woocommerce' ),
							'tooltip' => __( 'Shows a quick plan summary when customers hover over the pricing breakdown on the product page.', 'sublium-subscriptions-for-woocommerce' ),
						),
					),
				),
			),
		);
	}

	/**
	 * @param $plan \Sublium_WCS\Includes\Abstracts\Plan
	 * @param $product
	 *
	 * @return false|void
	 */
	public static function get_plan_price_string( $plan, $product, $quantity = 1, $tooltip = true, $position = 'top' ) {
		if ( is_null( $plan ) ) {
			return false;
		}

		$summary = $plan->display_summary( $product, $quantity );
		$output  = '<div class="sublium-front-description"> <div class="sublium_summary">' . apply_filters( 'sublium_wcs_item_price_string', $summary, $plan ) . '</div>';

		// Handle tooltip display
		if ( $tooltip ) {
			$additional_description = $plan->get_additional_description();
			if ( ! empty( $additional_description ) ) {
				$output .= '<div class="sublium-subscription-info' . ( $position === 'bottom' ? ' is-bottom' : '' ) . '">
								<div class="sublium-tooltip-trigger">
									<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none">
										<path d="M12.0016 2C17.5253 2 22.0031 6.47785 22.0031 12.0016C22.0031 17.5253 17.5253 22.0031 12.0016 22.0031C6.47785 22.0031 2 17.5253 2 12.0016C2 6.47785 6.47785 2 12.0016 2ZM12.0016 3.5C7.30627 3.5 3.5 7.30627 3.5 12.0016C3.5 16.6968 7.30627 20.5031 12.0016 20.5031C16.6968 20.5031 20.5031 16.6968 20.5031 12.0016C20.5031 7.30627 16.6968 3.5 12.0016 3.5ZM11.9979 10.5006C12.3776 10.5003 12.6916 10.7823 12.7415 11.1483L12.7484 11.2501L12.752 16.7517C12.7523 17.1659 12.4167 17.5019 12.0025 17.5022C11.6228 17.5024 11.3088 17.2205 11.2589 16.8544L11.252 16.7527L11.2484 11.2511C11.2481 10.8369 11.5837 10.5009 11.9979 10.5006ZM12.002 7.00282C12.5535 7.00282 13.0007 7.44993 13.0007 8.00148C13.0007 8.55303 12.5535 9.00014 12.002 9.00014C11.4505 9.00014 11.0033 8.55303 11.0033 8.00148C11.0033 7.44993 11.4505 7.00282 12.002 7.00282Z" fill="#82838E"></path>
									</svg>
								</div>
								<div class="sublium-info-box">
									<p class="sublium_additional_description">' . esc_html( $additional_description ) . '</p>
								</div>
							</div>';
			}
		}
		$output .= '</div>';

		return $output;
	}

	/**
	 * Get plan relation for a specific product - with request-level caching
	 * Extracts product/variation IDs and queries plan relations table
	 *
	 * @param int         $plan_id The plan ID
	 * @param \WC_Product $product The product object
	 * @param int         $status Optional status filter (1=active, 0=inactive, null=all)
	 *
	 * @return array|null Plan relation data or null if not found
	 * @since 1.0.0
	 */
	public static function get_plan_relation_for_product( $plan_id, $product, $status = null ) {
		if ( ! $product instanceof \WC_Product || empty( $plan_id ) ) {
			return null;
		}

		// Get product ID and variation ID
		$product_id   = $product->get_id();
		$variation_id = 0;

		// For variable products, get the variation ID
		if ( $product->is_type( 'variation' ) ) {
			$variation_id = $product_id;
			$product_id   = $product->get_parent_id();
		}

		// Generate cache key
		$cache_key = sprintf( 'p_%d_%d_%d_%s', $plan_id, $product_id, $variation_id, $status ?? 'null' );

		// Check cache
		if ( isset( self::$relation_cache[ $cache_key ] ) ) {
			return self::$relation_cache[ $cache_key ];
		}

		// Build query conditions
		$conditions = array(
			'plan_id' => absint( $plan_id ),
			'oid'     => absint( $product_id ),
			'vid'     => absint( $variation_id ),
			'type'    => 1, // Specific product type
		);

		// Add status filter if provided
		if ( null !== $status ) {
			$conditions['status'] = absint( $status );
		}

		// Query plan relations table
		$plan_relations = new \Sublium_WCS\Includes\database\PlanRelations();
		$relations      = $plan_relations->read( $conditions );

		// Get result
		$result = ! empty( $relations ) && isset( $relations[0] ) ? $relations[0] : null;

		// Store in cache
		self::$relation_cache[ $cache_key ] = $result;

		return $result;
	}
	/**
	 * Get plan relation for taxonomy - with request-level caching
	 * Extracts product/variation IDs and queries plan relations table
	 *
	 * @param int   $plan_id The plan ID
	 * @param array $term_ids Array of taxonomy term IDs
	 *
	 * @return array|null Plan relation data or null if not found
	 * @since 1.0.0
	 */
	public static function get_plan_relation_for_taxonomy( $plan_id, $term_ids = array() ) {
		if ( empty( $plan_id ) ) {
			return null;
		}

		// Generate cache key (sort term_ids for consistent key)
		sort( $term_ids );
		$cache_key = sprintf( 't_%d_%s', $plan_id, md5( implode( ',', $term_ids ) ) );

		// Check cache
		if ( isset( self::$relation_cache[ $cache_key ] ) ) {
			return self::$relation_cache[ $cache_key ];
		}

		// Build query conditions
		$conditions = array(
			'plan_id' => absint( $plan_id ),
			'oid'     => array(
				'operator' => 'IN',
				'value'    => $term_ids,
			),
			'type'    => 2, // Taxonomy
		);

		// Query plan relations table
		$plan_relations = new \Sublium_WCS\Includes\database\PlanRelations();
		$relations      = $plan_relations->read( $conditions );

		// Get result
		$result = ! empty( $relations ) && isset( $relations[0] ) ? $relations[0] : null;

		// Store in cache
		self::$relation_cache[ $cache_key ] = $result;

		return $result;
	}

	/**
	 * Clear relation cache - call when relations are updated
	 *
	 * @return void
	 */
	public static function clear_relation_cache() {
		self::$relation_cache = array();
	}
}
