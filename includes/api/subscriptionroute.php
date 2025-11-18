<?php

namespace Sublium_WCS\Includes\Api;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\API;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription as SubscriptionController;
use Sublium_WCS\Includes\database\Subscribers as SubscribersDB;
use Sublium_WCS\Includes\Database\Subscriptionitems as SubscriptionItem;
use Sublium_WCS\Includes\Helpers\Dates;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;
use Sublium_WCS\Includes\Helpers\Utility;
use Sublium_WCS\Includes\Logger;
use Sublium_WCS\Includes\Main\Cart;
use Sublium_WCS\Includes\Main\Checkout;
use Sublium_WCS\Includes\Main\Product;
use WC_Product_Variation;
use WP_REST_Server;

/**
 * API endpoint handler for subscription-related operations.
 *
 * Manages RESTful API endpoints for subscription management including:
 * - Getting subscription cart data
 * - Upgrading subscriptions
 * - Adding and removing products
 * - Modifying subscription details
 *
 * @package Sublium_WCS\Includes\Api
 * @since 1.0.0
 */
class Subscriptionroute extends Api {

	/**
	 * Endpoint namespace for WooCommerce API.
	 *
	 * @var string
	 * @since 1.0.0
	 */
	protected $namespace = 'wc/v3';  // Updated to latest WC API version

	/**
	 * Route base for subscriptions endpoints.
	 *
	 * @var string
	 * @since 1.0.0
	 */
	protected $rest_base = 'sublium-subscriptions';  // Updated route base with plugin prefix

	/**
	 * Stores subscription items temporarily during processing.
	 *
	 * @var array
	 * @since 1.0.0
	 */
	protected $subscription_items = array();

	/**
	 * Constructor. Registers all REST API routes.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->register_routes_l();
	}

	/**
	 * Registers all subscription-related REST API routes.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function register_routes_l() {
		// Register route for getting cart data from subscription
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<id>[\d]+)/getcart',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_cart' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		// Register route for updating subscription details
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<id>[\d]+)',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'update_subscriptions' ),
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
				'args'                => array(
					'id' => array(
						'description' => __( 'Unique identifier for the subscription.', 'sublium-subscriptions-for-woocommerce' ),
						'type'        => 'integer',
						'required'    => true,
					),
				),
			)
		);
	}

	/**
	 * Retrieves the cart data for a subscription.
	 *
	 * Converts a subscription into cart data format for frontend representation,
	 * including line items, totals, and other details.
	 *
	 * @param \WP_REST_Request $request The request object containing subscription ID
	 *
	 * @return \WP_Error Response with cart data or error
	 * @since 1.0.0
	 */
	public function get_cart( $request ) {
		$subscription_id = (int) $request['id'];

		$subscription = new SubscriptionController( $subscription_id );

		if ( ! $subscription->exists ) {
			return new \WP_Error( 'rest_invalid_subscription', __( 'Invalid subscription ID.', 'sublium-subscriptions-for-woocommerce' ), array( 'status' => 404 ) );
		}

		$this->convert_subscription_to_cart( $subscription, $request );

		$cart_data = $this->get_cart_data( $subscription );

		// Empty cart after processing
		WC()->cart->empty_cart();

		return rest_ensure_response(
			array(
				'code'    => 200,
				'message' => 'Successfully fetched Subscription',
				'data'    => array(
					'item' => $cart_data,
				),
			)
		);
	}

	/**
	 * Adds a product to the WooCommerce cart.
	 *
	 * Handles both simple and variable products with their attributes
	 * and any plan-related data needed for subscription cart items.
	 *
	 * @param array $product Product data to add to cart
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function add_to_cart( $product ) {
		$attributes = array();
		if ( ! empty( $product['variation_id'] ) && absint( $product['variation_id'] ) > 0 ) {
			$_var_product = wc_get_product( $product['variation_id'] );
			if ( ! $_var_product instanceof WC_Product_Variation ) {
				return;
			}
			$_product   = wc_get_product( $product['id'] );
			$attributes = Product::map_variation_attributes( $_var_product->get_variation_attributes(), $_product->get_attributes() );
		}

		$cart_item_data = array(
			'sublium_wcs_plan'   => $product['plan'] ?? '',
			'sublium_is_backend' => array( 'product_status' => ! empty( $product['amount'] ) && (float) ( $product['amount'] ) ? 'updated' : 'added' ),

		);
		if ( isset( $product['sublium_upgrade_data'] ) ) {
			$cart_item_data['sublium_upgrade_data'] = $product['sublium_upgrade_data'];
			$cart_item_data['sublium_upgrade']      = 'yes';
		}

		$added_key = WC()->cart->add_to_cart( $product['id'], $product['qty'], $product['variation_id'] ?? 0, $attributes, $cart_item_data );
		// Handle custom price for newly added product
		Cart::apply_custom_price( $added_key, (float) ( $product['amount'] ), $product['qty'] );
	}

	/**
	 * Converts a subscription to a WooCommerce cart representation.
	 *
	 * Takes a subscription controller object and request data to build a cart
	 * with all the necessary items, fees, coupons and shipping methods from the subscription.
	 * The cart can then be manipulated for upgrades, modifications, etc.
	 *
	 * @param SubscriptionController $subscription Subscription controller object
	 * @param \WP_REST_Request       $request Request data with modification parameters
	 *
	 * @return bool True on success, false on failure
	 * @since 1.0.0
	 */
	public function convert_subscription_to_cart( $subscription, $request ) {
		add_filter( 'fkcart_reward_enabled', '__return_false' );
		try {
			// Load WooCommerce cart
			wc_load_cart();

			$fk_cart = Cart::get_instance();

			// Clear existing cart and remove filters
			WC()->cart->empty_cart();
			add_filter( 'woocommerce_add_cart_item_data', array( $this, 'split_product_individual_cart_items' ), 10, 1 );

			do_action( 'sublium_wcs_before_convert_subscription_to_cart', $subscription, $request );
			SubscriptionHelper::override_product_hooks();
			if ( isset( WC()->session ) ) {
				WC()->session->set( 'chosen_shipping_methods', array() );
			}
			// Get subscription items
			$subscription_items = $subscription->get_subscription_items();

			if ( empty( $subscription_items ) ) {
				throw new \Exception( 'No subscription items found.' );
			}

			// Prepare input data
			$input_data = $this->prepare_item_for_request( $request );

			// Sort items by type
			$shipping_items = array();
			$fee_items      = array();
			$product_items  = array();

			// Process and filter subscription items
			foreach ( $subscription_items as $s_index => $item ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
				// Skip items marked for removal
				if ( in_array( $item['id'], $input_data['remove_items'], true ) ) {
					unset( $subscription_items[ $s_index ] );
					continue;
				}

				$item_type = isset( $item['item_type'] ) ? absint( $item['item_type'] ) : 0;
				switch ( $item_type ) {
					case 1: // Product items
						$product_items[] = $item;
						break;
					case 2: // Shipping items
						$shipping_items[] = $item;
						break;
					case 4: // Fee items
						$fee_items[] = $item;
						break;
				}
			}

			// Set customer addresses before adding items
			$this->set_customer_addresses( $subscription, $input_data );
			remove_all_actions( 'woocommerce_add_to_cart' );
			// Add custom products from input
			foreach ( $input_data['products'] as $product ) {
				$this->add_to_cart( $product );
			}
			// Process subscription products
			foreach ( $product_items as $item ) {
				$item_data = $item['item_data'] ?? array();

				if ( empty( $item_data['product_id'] ) ) {
					continue;
				}

				$product_id   = absint( $item_data['product_id'] );
				$variation_id = absint( $item_data['variation_id'] ?? 0 );
				$quantity     = absint( $item_data['quantity'] ?? 1 );
				$variation    = $item_data['variation'] ?? array();
				$line_total   = (float) ( $item_data['total'] ?? 0 );
				$plan_id      = $item_data['plan'] ?? '';
				// Add handling for remove items
				if ( ! empty( $input_data['remove_items'] ) && array_key_exists( $product_id, $input_data['remove_items'] ) && ( $variation_id === 0 || ( isset( $input_data['remove_items'][ $product_id ]['variation_id'] ) && absint( $input_data['remove_items'][ $product_id ]['variation_id'] ) === $variation_id ) ) && ( $plan_id === 0 || ( isset( $input_data['remove_items'][ $product_id ]['plan'] ) && (int) ( $input_data['remove_items'][ $product_id ]['plan'] ) === (int) ( $plan_id ) ) ) ) {
					continue;
				}

				// Add handling for update item
				if ( ! empty( $input_data['update_items'] ) && array_key_exists( $product_id, $input_data['update_items'] ) && ( $variation_id === 0 || ( isset( $input_data['update_items'][ $product_id ]['variation_id'] ) && absint( $input_data['update_items'][ $product_id ]['variation_id'] ) === $variation_id ) ) ) {
					// Update quantity
					if ( isset( $input_data['update_items'][ $product_id ]['qty'] ) ) {
						$quantity = absint( $input_data['update_items'][ $product_id ]['qty'] );
					}
					// Update line total
					if ( isset( $input_data['update_items'][ $product_id ]['amount'] ) ) {
						$line_total = (float) ( $input_data['update_items'][ $product_id ]['amount'] );
					}
				}

				$product = wc_get_product( $product_id );
				if ( ! $product instanceof \WC_Product ) {
					continue;
				}

				$cart_item_data = array(
					'subscription_plan'       => $subscription->get_plan_id(),
					'sublium_wcs_plan'        => $plan_id ?? '',
					'subscription_id'         => $subscription->get_id(),
					'line_total'              => $line_total,
					'original_price'          => (float) ( $item_data['subtotal'] ?? 0 ) / max( 1, $quantity ),
					'original_tax'            => ! empty( $item_data['tax'] ) ? $item_data['tax'] : array(
						'subtotal' => array(),
						'total'    => array(),
					),
					'tax_class'               => $item_data['tax_class'] ?? '',
					'subscription_item_price' => array(
						'subtotal' => $line_total,
						'total'    => $line_total,
					),
					'sublium_is_backend'      => array( 'product_status' => 'updated' ),
				);

				// Add to cart with variation support
				$cart_item_key = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variation, $cart_item_data );

				if ( ! $cart_item_key ) {
					throw new \Exception( sprintf( 'Failed to add product %d to cart', $product_id ) );
				}

				// Apply custom price if specified
				if ( $line_total > 0 ) {
					Cart::apply_custom_price( $cart_item_key, $line_total, $quantity );
				}
			}

			// Update cart item data by plan data
			$fk_cart->update_cart_item_data( true );

			// Process fees
			$this->process_fees( $fee_items, $input_data );

			// Process coupons
			$this->process_coupons( $subscription_items, $input_data );

			// Process shipping
			$this->process_shipping( $input_data['shipping'] );

			// Final cart calculations
			WC()->cart->calculate_totals();
		} catch ( \Exception $e ) {

			\Sublium_WCS\Includes\Logger::log( 'subscription_to_cart' . $e->getMessage() . $e->getTraceAsString() );

			return false;
		}

		return true;
	}

	/**
	 * Prepares request data for processing.
	 *
	 * Extracts and sanitizes data from the REST request into a normalized format
	 * for use in subscription operations.
	 *
	 * @param \WP_REST_Request $request The request object
	 *
	 * @return array Prepared and sanitized request data
	 * @since 1.0.0
	 */
	public function prepare_item_for_request( $request ) {
		$data = array();

		$data['products'] = $request['products'] ?? array();
		$data['shipping'] = $request['shipping'] ?? '';
		// $data['tax']                = $request['tax'] ?? [];
		$data['fee']                = $request['fee'] ?? array();
		$data['remove_fee']         = $request['remove_fee'] ?? array();
		$data['coupon']             = $request['coupon'] ?? array();
		$data['remove_coupon']      = $request['remove_coupon'] ?? array();
		$data['remove_items']       = $request['remove_items'] ?? array();
		$data['update_items']       = $request['update_items'] ?? array();
		$data['subscription_items'] = $request['subscription_items'] ?? array();
		$data['billing_address']    = $request['billing_address'] ?? array();
		$data['shipping_address']   = $request['shipping_address'] ?? array();
		$data['frequency']          = $request['billing_frequency'] ?? '';
		$data['interval']           = $request['billing_interval'] ?? '';
		$data['period']             = $request['billing_length'] ?? '';
		$data['end_on']             = $request['end_on'] ?? '';
		$data['next_payment_date']  = $request['next_payment_date'] ?? '';

		if ( ! empty( $request['totals'] ) && ! empty( $request['totals']['total'] ) ) {
			$data['totals'] = $request['totals']['total'];
		}

		return $data;
	}

	/**
	 * Sets customer billing and shipping addresses in WooCommerce session.
	 *
	 * Uses either provided address data from the request or falls back to
	 * the subscription's stored address data.
	 *
	 * @param SubscriptionController $subscription Subscription object
	 * @param array                  $data Data containing address information
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private function set_customer_addresses( $subscription, $data = array() ) {
		// Set billing address
		$billing_address = ! empty( $data['billing_address'] ) ? $data['billing_address'] : $subscription->get_meta( 'billing_details' );
		if ( ! empty( $billing_address ) ) {
			WC()->customer->set_billing_first_name( $billing_address['first_name'] ?? '' );
			WC()->customer->set_billing_last_name( $billing_address['last_name'] ?? '' );
			WC()->customer->set_billing_company( $billing_address['company'] ?? '' );
			WC()->customer->set_billing_address( $billing_address['address_1'] ?? '' );
			WC()->customer->set_billing_address_2( $billing_address['address_2'] ?? '' );
			WC()->customer->set_billing_city( $billing_address['city'] ?? '' );
			WC()->customer->set_billing_state( $billing_address['state'] ?? '' );
			WC()->customer->set_billing_postcode( $billing_address['postcode'] ?? '' );
			WC()->customer->set_billing_country( $billing_address['country'] ?? '' );
			WC()->customer->set_billing_email( $billing_address['email'] ?? '' );
			WC()->customer->set_billing_phone( $billing_address['phone'] ?? '' );
		}

		// Set shipping address
		$shipping_address = ! empty( $data['shipping_address'] ) ? $data['shipping_address'] : $subscription->get_meta( 'shipping_details' );
		if ( ! empty( $shipping_address ) ) {
			WC()->customer->set_shipping_first_name( $shipping_address['first_name'] ?? '' );
			WC()->customer->set_shipping_last_name( $shipping_address['last_name'] ?? '' );
			WC()->customer->set_shipping_company( $shipping_address['company'] ?? '' );
			WC()->customer->set_shipping_address( $shipping_address['address_1'] ?? '' );
			WC()->customer->set_shipping_address_2( $shipping_address['address_2'] ?? '' );
			WC()->customer->set_shipping_city( $shipping_address['city'] ?? '' );
			WC()->customer->set_shipping_state( $shipping_address['state'] ?? '' );
			WC()->customer->set_shipping_postcode( $shipping_address['postcode'] ?? '' );
			WC()->customer->set_shipping_country( $shipping_address['country'] ?? '' );
		}

		WC()->customer->save();
	}

	/**
	 * Sets the shipping method for the cart.
	 *
	 * @param string $custom_shipping Shipping method identifier
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private function process_shipping( $custom_shipping = '' ) {

		if ( empty( $custom_shipping ) ) {
			return;
		}
		WC()->session->set( 'chosen_shipping_methods', array( $custom_shipping ) );

		// Calculate shipping
		WC()->cart->calculate_shipping();
	}

	/**
	 * Processes and adds fees to the cart.
	 *
	 * Handles both existing subscription fees and custom fees provided in the request.
	 *
	 * @param array $subscription_fees Existing subscription fee items
	 * @param array $custom_fees Custom fee data from request
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private function process_fees( $subscription_fees, $custom_fees ) {
		if ( empty( $subscription_fees ) && empty( $custom_fees ) ) {
			return;
		}
		add_action(
			'woocommerce_cart_calculate_fees',
			function () use ( $subscription_fees, $custom_fees ) {
				$new_fees = $custom_fees['fee'] ?? array();
				// Process custom fees
				foreach ( $new_fees as $_fee ) {
					WC()->cart->add_fee( $_fee['name'], (float) ( $_fee['cost'] ), false );
				}
				$remove_fees = $custom_fees['remove_fee'] ?? array();
				// Process subscription fees
				foreach ( $subscription_fees as $fee_item ) {
					$fee_data = $fee_item['item_data'] ?? array();
					if ( empty( $fee_data ) || in_array( $fee_data['name'], $remove_fees, true ) ) {
						continue;
					}

					$taxable   = false;
					$tax_class = '';

					if ( isset( $fee_data['tax'] ) && ! empty( $fee_data['tax'] ) ) {
						$taxable   = true;
						$tax_class = $fee_data['tax_class'] ?? '';
					}

					WC()->cart->add_fee( $fee_data['name'], (float) ( $fee_data['total'] ), $taxable, $tax_class );
				}
			},
			100
		);
	}

	/**
	 * Processes tax calculations for the cart.
	 *
	 * Applies tax rates from subscription items and custom tax data.
	 *
	 * @param array $subscription_taxes Subscription tax data
	 * @param array $custom_taxes Custom tax data from request
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private function process_taxes( $subscription_taxes, $custom_taxes ) {
		if ( ! wc_tax_enabled() ) {
			return;
		}
		// Remove existing tax calculations
		remove_all_filters( 'woocommerce_calc_tax', 100 );

		// Add tax calculation filter
		add_filter(
			'woocommerce_cart_tax_totals',
			function () use ( $custom_taxes ) {
				$modified_taxes = array();

				foreach ( $custom_taxes as $tax ) {
					$rate_id = $tax['tax_rate_id'] ?? '';
					$country = $tax['tax_rate_country'] ?? '';
					$rate    = (float) ( $tax['tax_rate'] ?? 0 );

					if ( empty( $rate_id ) || $rate <= 0 ) {
						continue;
					}

					// Create tax item
					$tax_item                   = new \WC_Tax();
					$tax_item->tax_rate_id      = $rate_id;
					$tax_item->tax_rate_country = $country;
					$tax_item->tax_rate         = $rate;

					$modified_taxes[ $rate_id ] = $tax_item;
				}

				return $modified_taxes;
			},
			100
		);

		// Add tax calculation to line items
		add_filter(
			'woocommerce_calculate_item_taxable',
			function () {
				return true; // Make all items taxable
			},
			100,
			2
		);

		// Calculate tax for each item
		add_filter(
			'woocommerce_get_tax_location',
			function () {
				return array(
					WC()->customer->get_shipping_country(),
					WC()->customer->get_shipping_state(),
					WC()->customer->get_shipping_postcode(),
					WC()->customer->get_shipping_city(),
				);
			},
			100
		);

		// Apply taxes to cart
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			if ( ! isset( $cart_item['data'] ) || ! ( $cart_item['data'] instanceof \WC_Product ) ) {
				continue;
			}

			// Enable tax calculations for the product
			$cart_item['data']->set_tax_status( 'taxable' );

			// Set tax class if provided
			if ( isset( $custom_taxes[0]['tax_class'] ) ) {
				$cart_item['data']->set_tax_class( $custom_taxes[0]['tax_class'] );
			}
		}

		// Force WC to recalculate taxes
		WC()->cart->calculate_totals();
	}

	/**
	 * Processes and applies coupons to the cart.
	 *
	 * Manages both existing subscription coupons and new coupons from the request.
	 *
	 * @param array $subscription_coupons Existing subscription coupon items
	 * @param array $custom_coupons Custom coupon data from request
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private function process_coupons( $subscription_coupons, $custom_coupons ) {
		// Remove any existing coupons
		WC()->cart->remove_coupons();

		$new_coupon    = $custom_coupons['coupon'] ?? array();
		$remove_coupon = $custom_coupons['remove_coupon'] ?? array();

		// Helper function to apply individual coupon
		$apply_coupon = function ( $coupon_data, $remove_coupon = array() ) {
			$coupon_code = isset( $coupon_data['code'] ) ? sanitize_text_field( $coupon_data['code'] ) : '';
			$coupon_id   = isset( $coupon_data['code'] ) ? sanitize_text_field( $coupon_data['id'] ) : '';

			if ( empty( $coupon_code ) || in_array( $coupon_code, $remove_coupon, true ) ) {
				return false;
			}

			try {
				// Check if coupon exists
				$the_coupon = new \WC_Coupon();
				if ( ! empty( $id ) ) {
					$the_coupon->set_id( $coupon_id );
				} else {
					$the_coupon->set_code( $coupon_code );
				}
				$discounts = new \WC_Discounts( WC()->cart );
				$valid     = $discounts->is_coupon_valid( $the_coupon );
				if ( ! $valid ) {
					return false;
				}

				// If amount is specified, override coupon amount
				if ( isset( $coupon_data['amount'] ) && $coupon_data['amount'] > 0 ) {

					if ( $the_coupon->get_discount_type() === 'percent' ) {
						$the_coupon->set_amount( min( 100, (float) ( $coupon_data['amount'] ) ) );
					} else {
						$the_coupon->set_amount( (float) ( $coupon_data['amount'] ) );
					}
				}

				// Apply the coupon
				$applied = WC()->cart->apply_coupon( $coupon_code );

				if ( ! $applied ) {

					\Sublium_WCS\Includes\Logger::log( sprintf( 'Failed to apply coupon: %s', $coupon_code ) );

					return false;
				}

				return true;

			} catch ( \Exception $e ) {
				\Sublium_WCS\Includes\Logger::log( ( 'Error applying coupon %s: %s' . $coupon_code . $e->getMessage() ) );

				return false;
			}
		};

		// Process subscription coupons first
		foreach ( $subscription_coupons as $coupon ) {
			$coupon_data = $coupon['item_data'] ?? array();
			if ( ! empty( $coupon_data ) ) {
				$apply_coupon( $coupon_data, $remove_coupon );
			}
		}

		// Process custom coupons
		foreach ( $new_coupon as $coupon ) {
			$apply_coupon( $coupon );
		}
		// Recalculate totals after applying coupons
		WC()->cart->calculate_totals();
	}

	/**
	 * Retrieves cart data with all relevant information.
	 *
	 * Prepares a comprehensive data structure with cart totals, items,
	 * shipping information, and addresses for API response.
	 *
	 * @param SubscriptionController $subscription Subscription controller object
	 *
	 * @return array Complete cart data for API response
	 * @since 1.0.0
	 */
	private function get_cart_data( $subscription ) {
		$prepared_items = Checkout::get_instance()->prepare_subscription_items( WC()->cart );

		$cart_data = array(
			'subscription_items' => $prepared_items['line_items'],
			'formatted_amount'   => WC()->cart->get_total( 'view' ),
			'amount'             => WC()->cart->get_total( 'edit' ),
			'items_count'        => WC()->cart->get_cart_contents_count(),
			'needs_payment'      => WC()->cart->needs_payment(),
			'shipping_address'   => WC()->customer->get_shipping(),
			'billing_address'    => WC()->customer->get_billing(),
			'totals'             => array(
				'subtotal'       => WC()->cart->get_subtotal(),
				'subtotal_tax'   => WC()->cart->get_subtotal_tax(),
				'shipping_total' => WC()->cart->get_shipping_total(),
				'shipping_tax'   => WC()->cart->get_shipping_tax(),
				'fees'           => WC()->cart->get_fee_total(),
				'fees_tax'       => WC()->cart->get_fee_tax(),
				'total'          => WC()->cart->get_total( 'edit' ),
				'sub_total'      => WC()->cart->get_subtotal( 'edit' ),
				'total_tax'      => WC()->cart->get_total_tax(),
				'discount_total' => WC()->cart->get_discount_total(),
				'discount_tax'   => WC()->cart->get_discount_tax(),
			),
			'products'           => Utility::get_product_data( $prepared_items['item_ids'] ),
			'need_shipping'      => false,
		);

		if ( WC()->cart->needs_shipping() ) {
			$cart_data['need_shipping'] = true;
			$cart_data['shipping']      = array(
				'methods'        => $this->format_shipping_data( WC()->shipping()->get_packages() ),
				'chosen_methods' => WC()->session->get( 'chosen_shipping_methods', array() ),
			);
		}

		return wp_parse_args( $cart_data, $this->get_subscription_base( $subscription ) );
	}

	/**
	 * Format shipping data for cart response
	 *
	 * @param array $packages
	 *
	 * @return array
	 */
	private function format_shipping_data( $packages ) {
		$shipping_data = array();
		foreach ( $packages as $package ) {
			if ( ! isset( $package['rates'] ) ) {
				continue;
			}

			$rates = $package['rates'] ?? array();

			foreach ( $rates as $rate_key => $rate ) {
				if ( $rate ) {
					$shipping_data[ $rate_key ] = array(
						'method_title' => $rate->get_label(),
						'method_id'    => $rate->get_method_id(),
						'instance_id'  => $rate->get_instance_id(),
						'total'        => $rate->get_cost(),
						'tax'          => $rate->get_taxes(),
					);
				}
			}
		}

		return $shipping_data;
	}

	/**
	 * Gets basic subscription data for cart response.
	 *
	 * Retrieves subscription metadata, user information, plan details,
	 * and payment schedule for inclusion in cart data responses.
	 *
	 * @param SubscriptionController $subscription Subscription controller object
	 *
	 * @return array Basic subscription data
	 * @since 1.0.0
	 */
	public function get_subscription_base( $subscription ) {
		// Get user data
		$user_id = absint( $subscription->get_user_id() );
		$user    = get_user_by( 'id', $user_id );
		$user_id = absint( $user_id );
		try {
			$checkout_fields = SubscriptionHelper::get_merged_checkout_fields( $subscription->get_id() ) ?? array();
		} catch ( \Error $e ) {
			Logger::log( $e->getMessage(), 'error' );
			$checkout_fields = array();
		}
		$plan = $subscription->get_plan();

		// Get subscriber ID
		$subscriber_id = null;
		if ( $user_id > 0 ) {
			$subscribers_db = new SubscribersDB();
			$subscriber     = $subscribers_db->get( array( 'user_id' => $user_id ) );
			if ( $subscriber ) {
				$subscriber_id = absint( $subscriber['id'] );
			}
		}

		return array(
			'id'                         => $subscription->get_id(),
			'contact'                    => $user_id,
			'subscriber_id'              => $subscriber_id,
			'contact_data'               => array(
				'id'    => $user_id,
				'name'  => $user ? ucfirst( strtolower( $user->first_name ) ) . ' ' . ucfirst( strtolower( $user->last_name ) ) : '',
				'email' => $user ? $user->user_email : '',
			),
			'plan_label'                 => $plan->get_title(),
			'plan_type'                  => $plan->get_type(),
			'frequency'                  => $plan->get_billing_frequency(),
			'created_on'                 => $subscription->get_created_at(),
			'next_payment'               => $subscription->get_next_payment_date_utc(),
			'last_order'                 => $subscription->get_last_payment_date(),
			'end_on'                     => $subscription->get_end_date(),
			'status'                     => $subscription->get_status(),
			'formatted_billing_address'  => $subscription->get_billing_address(),
			'formatted_shipping_address' => $subscription->get_shipping_address(),
			'trial'                      => $subscription->get_trial(),
			'payment_data'               => SubscriptionHelper::get_payment_method( $subscription ),
			'shipping_field_schema'      => $this->get_checkout_fields_schema( 'shipping', $checkout_fields ),
			'billing_field_schema'       => $this->get_checkout_fields_schema( 'billing', $checkout_fields ),
			'frequency_text'             => \Sublium_WCS\Includes\Helpers\Data::get_subscription_period_strings( $subscription->get_meta( 'billing_frequency' ), Dates::get_billing_interval_string( $subscription->get_meta( 'billing_interval' ) ) ),
			'signup_fee'                 => '',
			'billing_frequency'          => $subscription->get_meta( 'billing_frequency' ),
			'billing_interval'           => $subscription->get_meta( 'billing_interval' ),
			'billing_length'             => $subscription->get_meta( 'billing_length' ),
			'subscription_ends'          => $subscription->get_meta( 'subscription_ends' ),
			'free_trial'                 => $subscription->get_meta( 'free_trial' ),
			'renewal_count'              => $subscription->get_renewal_count(),
		);
	}

	/**
	 * Gets checkout field schema for a specific address type.
	 *
	 * @param string $type Address type ('billing' or 'shipping')
	 * @param array  $fields Checkout fields data
	 *
	 * @return array Field schema for the specified address type
	 * @since 1.0.0
	 */
	public function get_checkout_fields_schema( $type = '', $fields = array() ) {
		if ( empty( $type ) ) {
			return array();
		}

		$fields_data = isset( $fields[ $type ] ) ? $fields[ $type ] : array();

		return ! empty( $fields_data ) ? $this->get_fields_schema( $fields_data, $type ) : array();
	}

	/**
	 * Generates schema for checkout fields based on field data.
	 *
	 * Converts WooCommerce checkout field data into a structured schema
	 * for frontend rendering and validation.
	 *
	 * @param array  $fields Checkout field data
	 * @param string $type Address type prefix to remove from field keys
	 *
	 * @return array Structured field schema
	 * @since 1.0.0
	 */
	public function get_fields_schema( $fields = array(), $type = '' ) {
		$field_schema = array();

		foreach ( $fields as $key => $value ) {
			if ( isset( $value['type'] ) && in_array( $value['type'], array( 'wfacp_html', 'wfacp_wysiwyg' ), true ) ) {
				continue;
			}
			$field = array();

			if ( ! empty( $type ) && substr( $key, 0, strlen( $type . '_' ) ) === $type . '_' ) {
				$key = substr( $key, strlen( $type . '_' ) );
			}

			$field['key']      = $key;
			$field['type']     = isset( $value['type'] ) ? $value['type'] : 'text';
			$field['label']    = isset( $value['label'] ) ? $value['label'] : '';
			$field['required'] = isset( $value['required'] ) ? $value['required'] : false;
			$field['priority'] = isset( $value['priority'] ) ? $value['priority'] : 0;
			switch ( $field['type'] ) {
				case 'radio':
				case 'wfacp_radio':
					$field['type']    = 'radio';
					$field['options'] = isset( $value['options'] ) ? $value['options'] : array();
					break;
				case 'select':
				case 'select2':
					$field['type']    = 'select';
					$field['options'] = isset( $value['options'] ) ? $value['options'] : array();
					break;
				case 'multiselect':
					$field['type']     = 'select';
					$field['multiple'] = true;
					$field['options']  = isset( $value['options'] ) ? $value['options'] : array();
					break;
				case 'tel':
					$field['type'] = 'number';
					break;
				case 'checkbox':
				case 'checkbox_bwf':
					$field['type'] = 'checkbox';
					break;

			}
			$field_schema[] = $field;
		}

		return $field_schema;
	}

	/**
	 * Updates an existing subscription with new data.
	 *
	 * Handles changes to subscription items, billing details, shipping info,
	 * and schedule parameters (frequency, interval, length, etc.).
	 * Uses database transactions to ensure atomicity.
	 *
	 * @param WP_REST_Request $request Request object with update data
	 *
	 * @return \WP_Error Response with updated subscription data or error
	 * @since 1.0.0
	 */
	public function update_subscriptions( $request ) {
		$subscription_id = (int) $request['id'];
		$subscription    = new SubscriptionController( $subscription_id );

		if ( ! $subscription->exists ) {
			return new \WP_Error( 'rest_invalid_subscription', __( 'Invalid subscription ID.', 'sublium-subscriptions-for-woocommerce' ), array( 'status' => 404 ) );
		}

		try {
			// Get prepared data using existing method
			$input_data         = $this->prepare_item_for_request( $request );
			$subscription_items = $input_data['subscription_items'] ?? array();

			if ( empty( $subscription_items ) ) {
				return new \WP_Error( 'invalid_items', __( 'No subscription items provided.', 'sublium-subscriptions-for-woocommerce' ), array( 'status' => 400 ) );
			}

			// Get all existing subscription items
			$existing_items  = $subscription->get_subscription_items();
			$old_items_count = count( $existing_items );

			// Check if gateway supports modifying items for this subscription (webhook protection).
			// PayPal Subscription Mode limitation: no add/remove items after creation.
			$gateway = $subscription->get_gateway_instance();
			if ( $gateway instanceof \Sublium_WCS\Includes\Abstracts\Payment_Gateway && ! $gateway->can_add_item( $subscription ) ) {
				// Gateway doesn't support adding items - this blocks bulk item updates.
				return new \WP_Error(
					'rest_subscription_modification_not_supported',
					__( 'Modifying subscription items is not supported for this subscription type.', 'sublium-subscriptions-for-woocommerce' ),
					array( 'status' => 403 )
				);
			}

			// Begin transaction
			global $wpdb;
			$wpdb->query( 'START TRANSACTION' );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

			try {
				// Delete all existing items
				$subscription_items_db = new SubscriptionItem();
				$subscription_items_db->delete_by_condition( array( 'subscription_id' => $subscription_id ) );
				$item_ids = array();

				// Add new items
				foreach ( $subscription_items as $item ) {
					// Validate item data structure
					if ( ! isset( $item['item_type'] ) || ! isset( $item['item_data'] ) ) {
						throw new \Exception( __( 'Invalid item data structure.', 'sublium-subscriptions-for-woocommerce' ) );
					}

					if ( (int) ( $item['item_type'] ) === 1 && isset( $item['item_data']['product_id'] ) ) {
						$values = array( (string) $item['item_data']['product_id'] );
						if ( ! empty( $item['item_data']['variation_id'] ) ) {
							$values[] = (string) $item['item_data']['variation_id'];
						}
						$item_ids = array_merge( $item_ids, array_filter( $values ) );
					}

					// Properly map all columns - this was the missing part
					$item_data = array(
						'item_type' => absint( $item['item_type'] ),
						'item_data' => $item['item_data'],
					);

					// Add the new item
					$added = $subscription->add_item( $item_data );
					if ( ! $added ) {
						throw new \Exception( __( 'Failed to add item to subscription.', 'sublium-subscriptions-for-woocommerce' ) );
					}
				}

				// Update subscription items data
				$subscription->update_items( $item_ids );

				// Update billing address if provided
				if ( ! empty( $input_data['billing_address'] ) ) {
					$subscription->update( 'billing_details', $input_data['billing_address'] );
				}

				// Update shipping address if provided
				if ( ! empty( $input_data['shipping_address'] ) ) {
					$subscription->update( 'shipping_details', $input_data['shipping_address'] );
				}

				// Update schedule data if provided
				// PayPal Subscription Mode limitation: frequency change must use PayPal /revise or create new subscription.
				if ( isset( $input_data['frequency'] ) || isset( $input_data['interval'] ) || isset( $input_data['free_trial'] ) ) {
					// Check if gateway supports frequency updates (webhook protection).
					if ( ( ! empty( $input_data['frequency'] ) || ! empty( $input_data['interval'] ) ) && $gateway instanceof \Sublium_WCS\Includes\Abstracts\Payment_Gateway ) {
						if ( ! $gateway->can_update_frequency( $subscription ) ) {
							throw new \Exception( __( 'Updating subscription frequency is not supported for this subscription type.', 'sublium-subscriptions-for-woocommerce' ) );
						}
					}
					$meta_data = $subscription->get_meta_data();

					// Update billing frequency
					if ( ! empty( $input_data['frequency'] ) ) {
						$meta_data['billing_frequency'] = absint( $input_data['frequency'] );
						$subscription->set( 'billing_frequency', absint( $input_data['frequency'] ) );
					}

					// Update billing interval
					if ( ! empty( $input_data['interval'] ) ) {
						$meta_data['billing_interval'] = sanitize_text_field( $input_data['interval'] );
						$subscription->set( 'billing_interval', sanitize_text_field( $input_data['interval'] ) );
					}

					// Update billing length
					if ( ! empty( $input_data['period'] ) ) {
						$meta_data['billing_length'] = sanitize_text_field( $input_data['period'] );
						$subscription->set( 'billing_length', sanitize_text_field( $input_data['period'] ) );
					}

					// Update next payment date based on new frequency/interval if needed
					if ( ! empty( $input_data['frequency'] ) || ! empty( $input_data['interval'] ) ) {
						$subscription->calculate_next_payment_date();
					}

					// Update all meta data
					foreach ( $meta_data as $key => $value ) {
						$subscription->set( $key, $value );
					}
				}

				// Update next payment date
				// PayPal Subscription Mode limitation: no manual change of billing date/anchor.
				if ( ! empty( $input_data['next_payment_date'] ) ) {
					if ( $gateway instanceof \Sublium_WCS\Includes\Abstracts\Payment_Gateway && ! $gateway->can_reschedule_payment( $subscription ) ) {
						throw new \Exception( __( 'Rescheduling billing dates is not supported for this subscription type.', 'sublium-subscriptions-for-woocommerce' ) );
					}
					$date = sanitize_text_field( $input_data['next_payment_date'] );
					$date = Dates::get_utc_date_from_store( $date );
					$subscription->set_next_payment_date( $date );

					// Update free trial based on end date
					if ( intval( $subscription->get_status() ) === SubscriptionController::STATUSES['TRIALING'] ) {

						// Get current date in system timezone
						$created_utc  = new \DateTime( $subscription->get_created_at_utc() );
						$new_pay_date = new \DateTime( $date );

						// Calculate days difference
						$interval   = $new_pay_date->diff( $created_utc );
						$trial_days = max( 0, $interval->days );

						$meta_data['free_trial'] = $trial_days;
						$subscription->set( 'free_trial', $trial_days );
					}
				}

				// Set end date if provided
				if ( ! empty( $input_data['end_on'] ) ) {
					$date     = sanitize_text_field( $input_data['end_on'] );
					$date_utc = Dates::get_utc_date_from_store( $date );

					$subscription->update( 'end_date_utc', $date_utc );
					$subscription->update( 'end_date', $date );
				}

				// Save subscription changes
				$subscription->save();

				// Process shipping methods if provided
				if ( ! empty( $input_data['shipping'] ) ) {
					$this->set_cart_shipping( $subscription_items );
				}

				// Log activity for successful update
				SubscriptionHelper::create_activity(
					$subscription->get_id(),
					array(
						'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
						'action'      => SubscriptionHelper::ACTIVITY_ACTION['MODIFIED'],
						'new_value'   => count( $subscription_items ),
						'old_value'   => $old_items_count,
						'user_type'   => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
					),
					__( 'Subscription items and schedule updated', 'sublium-subscriptions-for-woocommerce' )
				);

				// Commit transaction
				$wpdb->query( 'COMMIT' );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

				return rest_ensure_response(
					array(
						'code'    => 200,
						'message' => __( 'Subscription updated successfully.', 'sublium-subscriptions-for-woocommerce' ),
						'data'    => array(
							'operation_data' => array(
								'status'  => true,
								'message' => __( 'Subscription updated successfully.', 'sublium-subscriptions-for-woocommerce' ),
							),
							'item'           => $this->prepare_item_for_response( $subscription_id, $request ),
						),
					)
				);

			} catch ( \Exception $e ) {
				// Rollback transaction on error
				$wpdb->query( 'ROLLBACK' );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				throw $e;
			}
		} catch ( \Exception $e ) {
			return new \WP_Error( 'update_failed', $e->getMessage(), array( 'status' => 500 ) );
		}
	}

	/**
	 * Prepares subscription data for API response.
	 *
	 * Formats subscription information, including product data, totals,
	 * and formatted amounts for API response.
	 *
	 * @param int              $subscription_id Subscription ID
	 * @param \WP_REST_Request $request Original request object
	 *
	 * @return array Formatted subscription data for response
	 * @since 1.0.0
	 */
	public function prepare_item_for_response( $subscription_id, $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$subscription = new SubscriptionController( $subscription_id );
		$prepare_data = array(
			'products'           => Utility::get_product_data( $subscription->get_items() ),
			'formatted_amount'   => $subscription->get_formatted_order_total( 'only_price' ),
			'amount'             => $subscription->get_totals(),
			'order_id'           => $subscription->get_parent_order_id(),
			'subscription_items' => $subscription->get_subscription_items(),
		);

		return wp_parse_args( $prepare_data, $this->get_subscription_base( $subscription ) );
	}

	/**
	 * Sets shipping method for the cart based on subscription item data.
	 *
	 * @param array $subscription_items Array of subscription item data
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private function set_cart_shipping( $subscription_items ) {
		// Filter shipping items
		$shipping_items = array_filter(
			$subscription_items,
			function ( $item ) {
				return isset( $item['item_type'] ) && $item['item_type'] === '2';
			}
		);

		if ( empty( $shipping_items ) ) {
			return;
		}

		foreach ( $shipping_items as $shipping_item ) {
			$shipping_data = $shipping_item['item_data'] ?? array();
			if ( empty( $shipping_data ) ) {
				continue;
			}

			try {
				// Set chosen shipping method in session
				$method_id   = $shipping_data['method_id'] ?? '';
				$instance_id = $shipping_data['instance_id'] ?? 0;

				$chosen_method = $method_id;
				if ( $instance_id > 0 ) {
					$chosen_method .= ':' . $instance_id;
				}

				WC()->session->set( 'chosen_shipping_methods', array( $chosen_method ) );

				// Add custom shipping rate
				add_filter(
					'woocommerce_package_rates',
					function () use ( $shipping_data ) {
						// Create a custom rate object
						$rate = new \WC_Shipping_Rate( $shipping_data['method_id'], $shipping_data['method_title'], $shipping_data['total'], $shipping_data['tax'] ?? array(), $shipping_data['method_id'] );

						return array( $shipping_data['method_id'] => $rate );
					},
					100,
					2
				);

				// Force WC to recalculate shipping
				WC()->shipping()->calculate_shipping( WC()->cart->get_shipping_packages() );

			} catch ( \Exception $e ) {
				Logger::log( 'Error setting shipping method: ' . $e->getMessage() );
			}
		}
	}

	/**
	 * split.
	 *
	 * @param $cart_item_data
	 *
	 * @return mixed
	 */
	public function split_product_individual_cart_items( $cart_item_data ) {
		$cart_item_data['unique_key'] = uniqid( 'sublium-subscriptions-for-woocommerce', true );

		return $cart_item_data;
	}
}
