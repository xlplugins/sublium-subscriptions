<?php

namespace Sublium_WCS\Includes\Main;

use Sublium_WCS\compatibilities\Compatibility;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;
use Sublium_WCS\Includes\database as DB;
use Sublium_WCS\Includes\Funnelkit\Checkout as Sublium_Checkout;
use Sublium_WCS\Includes\Helpers\Dates;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;
use Sublium_WCS\Includes\Logger;
use Sublium_WCS\Includes\Traits\Instance;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Checkout {
	use Instance;

	/**
	 * @var array Cache for subscription data
	 */
	private $subscription_cache = array();

	/**
	 * Constructor - sets up hooks and filters for checkout-related functionality.
	 *
	 * This method is responsible for initializing the necessary hooks,
	 * filters, and actions related to the checkout process, such as
	 * initializing the FunnelKit Checkout and processing subscription orders.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private function __construct() {
		add_action( 'wfacp_template_load', array( Sublium_Checkout::class, 'funnelkit_checkout_init' ), 10, 2 );

		Sublium_Checkout::native_hooks();
		Sublium_Checkout::common_events();
		// Core checkout hooks
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'process_subscription_order' ), 9, 2 );
		add_filter( 'woocommerce_cart_needs_payment', array( $this, 'check_payment_needed' ) );
	}

	/**
	 * Processes the subscription order during checkout.
	 *
	 * This function is hooked to the 'woocommerce_checkout_order_processed' action
	 * to handle processing of subscription orders.
	 *
	 * @param int   $order_id The ID of the processed order.
	 * @param array $data The order data.
	 *
	 * @return array
	 * @since 1.0.0
	 */
	public function process_subscription_order( $order_id ) {
		// Early return if no subscription plans in cart
		if ( ! $this->has_subscription_plans() ) {
			return array();
		}

		$order = wc_get_order( $order_id );

		// Clean up any existing subscriptions from failed orders
		$this->cleanup_existing_subscriptions( $order );

		// Create new subscriptions for each recurring cart
		return $this->create_subscriptions_from_cart( $order );
	}

	/**
	 * Checks if there are any subscription plans associated with the cart.
	 *
	 * This method checks if the cart contains subscription plans,
	 * and can be used to determine if the checkout should process subscription-specific logic.
	 *
	 * @return bool True if subscription plans exist, otherwise false.
	 * @since 1.0.0
	 */
	private function has_subscription_plans(): bool {
		return Cart::get_instance()->cart_contains_plan();
	}

	/**
	 * Cleans up any existing subscriptions before processing new ones.
	 *
	 * This method is responsible for cleaning up old subscription data
	 * that may conflict with the creation of new subscriptions during checkout.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private function cleanup_existing_subscriptions( \WC_Order $order ): void {
		$subscriptions = $order->get_meta( '_sublium_wcs_subscription_id', false );

		if ( empty( $subscriptions ) ) {
			return;
		}

		foreach ( $subscriptions as $meta_order ) {
			$this->delete_existing_subscription( $meta_order->value );
		}

		$order->delete_meta_data( '_sublium_wcs_subscription_id' );
		$order->save();
	}

	/**
	 * Deletes an existing subscription from the database.
	 *
	 * This method handles the deletion of a subscription when needed, such as
	 * when the user opts out or there is an issue with their subscription.
	 *
	 * @param int $subscription_id The ID of the subscription to delete.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private function delete_existing_subscription( $subscription_id ): void {
		$subscription = new Subscription( $subscription_id );
		$subscription->delete();

		// Delete the activity records for this subscription
		$subscription_activity_db = new DB\SubscriptionActivity();
		$subscription_activity_db->delete_by_condition(
			array(
				'subscription_id' => $subscription_id,
			)
		);
	}

	/**
	 * Creates subscriptions based on the current cart contents.
	 *
	 * This method processes the cart and creates the necessary subscriptions
	 * for items that are eligible for subscription.
	 *
	 * @return array
	 * @since 1.0.0
	 */
	private function create_subscriptions_from_cart( \WC_Order $order ): array {
		$new_subscriptions = array();

		foreach ( WC()->cart->sublium_wcs_recurring_carts as &$recurring_cart ) {
			// Skip if this cart already has a subscription ID
			if ( property_exists( $recurring_cart, 'sublium_subs_id' ) ) {
				continue;
			}

			$subscription_result = $this->process_recurring_cart( $order, $recurring_cart );

			if ( $subscription_result ) {
				$new_subscriptions[ $subscription_result ] = $subscription_result;
			}
		}

		return $new_subscriptions;
	}

	/**
	 * Process a single recurring cart to create a subscription
	 *
	 * @param \WC_Order $order The WooCommerce order
	 * @param object    $recurring_cart The recurring cart object
	 *
	 * @return int|null The subscription ID if successful, null otherwise
	 * @since 1.0.0
	 */
	private function process_recurring_cart( \WC_Order $order, $recurring_cart ) {
		try {
			$subscription = $this->create_subscription( $order, $recurring_cart );

			if ( is_wp_error( $subscription ) ) {
				$this->handle_error( $subscription->get_error_message(), $order );

				return null;
			}

			$subscription_id = $subscription->get_id();

			// Update order and cart
			$this->link_order_to_subscription( $order, $subscription_id );
			$recurring_cart->sublium_subs_id = $subscription_id;
			// Fire action hooks
			$this->trigger_subscription_created_actions( $subscription, $order, $recurring_cart );

			return $subscription_id;

		} catch ( \Exception | \Error $e ) {
			$this->handle_error( $e->getMessage(), $order );

			return null;
		}
	}

	/**
	 * Trigger action hooks for subscription creation
	 *
	 * @param Subscription $subscription The created subscription
	 * @param \WC_Order    $order The WooCommerce order
	 * @param object       $recurring_cart The recurring cart
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private function trigger_subscription_created_actions( $subscription, $order, $recurring_cart ): void {
		do_action( 'sublium_wcs_checkout_subscription_created', $subscription, $order, $recurring_cart );
	}

	/**
	 * Links an order to a subscription.
	 *
	 * This method associates the order with a subscription, allowing for
	 * future management and tracking of the subscription.
	 *
	 * @param int $order_id The ID of the order to link.
	 * @param int $subscription_id The ID of the subscription to link to the order.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private function link_order_to_subscription( $order, $subscription_id ) {
		// Add subscription ID to order meta
		$order->add_meta_data( '_sublium_wcs_subscription_id', $subscription_id );
		$order->save();
	}

	/**
	 * Handles errors that occur during the checkout process.
	 *
	 * This method processes any errors that may occur during checkout,
	 * logging them and displaying appropriate messages to the user.
	 *
	 * @param string $error_message The error message to log.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private function handle_error( $error_message, $order ) {
		Logger::log( $error_message, 'error' );
		// translators: %s: error message.
		$order->add_order_note( sprintf( __( 'Subscription creation failed: %s', 'sublium-subscriptions-for-woocommerce' ), $error_message ) );
	}

	/**
	 * Creates a subscription for the user based on the checkout.
	 *
	 * This method processes the user's checkout and creates a subscription
	 * based on the items purchased and the user's account details.
	 *
	 * @param int $user_id The ID of the user creating the subscription.
	 *
	 * @return Subscription|\WP_Error
	 * @since 1.0.0
	 */
	private function create_subscription( $order, $recurring_cart ) {
		try {
			$subscription_items = $this->prepare_subscription_items( $recurring_cart, $order );
			$subscription_data  = $this->prepare_subscription_data( $order, $recurring_cart, $subscription_items );
			$subscription       = Subscription::create( $subscription_data );
			if ( $subscription instanceof Subscription && $subscription->get_id() > 0 ) {
				foreach ( $subscription_items['line_items'] as $subscription_item ) {
					$subscription->add_item( $subscription_item );
				}
				SubscriptionHelper::create_activity(
					$subscription->get_id(),
					array(
						'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
						'action'      => SubscriptionHelper::ACTIVITY_ACTION['CREATED'],
						'new_value'   => 0,
						'old_value'   => 0,
						'user_type'   => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
					),
					// translators: %s: error message.
					sprintf( __( 'Sublium Subscription created for Order - %d', 'sublium-subscriptions-for-woocommerce' ), $order->get_id() )
				);

				return $subscription;
			}

			return new \WP_Error( 'creation-failed', __( 'Failed to create subscription', 'sublium-subscriptions-for-woocommerce' ) );
		} catch ( \Exception | \Error $e ) {
			return new \WP_Error( 'checkout-error', $e->getMessage() );
		}
	}

	/**
	 * Prepares the subscription items from the cart.
	 *
	 * This method processes the items in the cart and prepares them
	 * for subscription, ensuring all necessary information is collected.
	 *
	 * @return array The subscription items prepared for creation.
	 * @since 1.0.0
	 */
	public function prepare_subscription_items( $recurring_cart, $order = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$items         = array();
		$item_ids      = array();
		$downpayment   = 0;
		$plan_ids      = array();
		$signup_fee    = 0;
		$temp_item_ids = array();
		foreach ( $recurring_cart->get_cart() as $cart_item_key => $values ) {
			$product = $values['data'];
			if ( ! $product instanceof \WC_Product ) {
				continue;
			}
			/**
			 * We are creating simple item object here just so that we could run the action to get all metadata
			 */
			$item = new \WC_Order_Item_Product();
			$item->set_props(
				array(
					'quantity'     => $values['quantity'],
					'variation'    => $values['variation'],
					'subtotal'     => $values['line_subtotal'],
					'total'        => $values['line_total'],
					'subtotal_tax' => $values['line_subtotal_tax'],
					'total_tax'    => $values['line_tax'],
					'taxes'        => $values['line_tax_data'],

				)
			);

			if ( $product ) {
				$item->set_props(
					array(
						'name'         => $product->get_name(),
						'tax_class'    => $product->get_tax_class(),
						'product_id'   => $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id(),
						'variation_id' => $product->is_type( 'variation' ) ? $product->get_id() : 0,
					)
				);
			}

			$item->set_backorder_meta();

			if ( isset( $values['sublium_wcs_plan'] ) ) {
				$plan_ids[] = $values['sublium_wcs_plan'];
			}
			$p_item                  = $this->create_item_data( $product, $values, $item );
			$p_item['cart_item_key'] = $cart_item_key;

			// Frontend Upgrade Process
			if ( isset( $values['sublium_upgrade_data'] ) ) {
				$p_item['sublium_upgrade_data'] = $values['sublium_upgrade_data'];
				$p_item['sublium_upgrade']      = $values['sublium_upgrade'];
				$one_time_discount_amount       = floatval( $values['data']->get_meta( 'sublium_one_time_discount_amount' ) ) * $values['quantity'];
				if ( $one_time_discount_amount > 0 ) {
					$p_item['sublium_one_time_discount_amount'] = $one_time_discount_amount;
				}
			}

			$temp_item_ids[] = array( (string) $product->get_id() );
			$downpayment    += (float) ( $p_item['downpayment'] ?? 0 );
			$signup_fee     += (float) ( $p_item['signup_fee'] ?? 0 );
			$items[]         = $p_item;
		}
		if ( ! empty( $temp_item_ids ) ) {
			$item_ids = array_merge( $item_ids, ...$temp_item_ids );
		}
		unset( $temp_item_ids );
		// TAX
		if ( wc_tax_enabled() ) {
			foreach ( $recurring_cart->get_tax_totals() as $taxdata ) {
				$tax_item = array(
					'item_type' => 3,
					'item_data' => (array) $taxdata,
				);
				$items[]  = $tax_item;
			}
		}
		if ( ! isset( $values['sublium_upgrade_data'] ) ) {

			// COUPONS code commented out it, will be used when we introduce fk coupons types
			if ( wc_coupons_enabled() ) {
				foreach ( $recurring_cart->get_coupons() as $coupon ) {

					$data = $coupon->get_data();
					unset( $data['id'], $data['order_id'], $data['meta_data'] );
					$data['discount'] = $recurring_cart->get_coupon_discount_amount( $coupon->get_code() );

					$coupon_item = array(
						'item_type' => 5,
						'item_data' => $data,
					);
					$items[]     = $coupon_item;
				}
			}

			// FEES
			foreach ( $recurring_cart->get_fees() as $fee ) {
				$data = (array) $fee;
				unset( $data['id'] );

				$fee_item = array(
					'item_type' => 4,
					'item_data' => $data,
				);
				$items[]  = $fee_item;
			}
		}
		$plan_ids = array_unique( $plan_ids );

		return array(
			'line_items'  => array_merge( $items, SubscriptionHelper::get_shipping_methods( $recurring_cart ) ),
			'item_ids'    => $item_ids,
			'plan_ids'    => $plan_ids,
			'downpayment' => $downpayment,
		);
	}

	/**
	 * Creates data for a subscription item.
	 *
	 * This method prepares the data for a single subscription item from
	 * the cart, ensuring that all details are correct for the subscription process.
	 *
	 * @param int $item_id The ID of the item being processed.
	 *
	 * @return array The data for the subscription item.
	 * @since 1.0.0
	 */
	private function create_item_data( $product, $values, $item ) {

		$downpayment = floatval( $values['sublium_downpayment'] ?? 0 );
		$signup_fee  = floatval( $values['sublium_signup_fee'] ?? 0 );

		$item_data = array(
			'quantity'                => $values['quantity'],
			'variation'               => $values['variation'] ?? array(),
			'subtotal'                => $values['line_subtotal'],
			'total'                   => $values['line_total'],
			'downpayment'             => $downpayment * absint( $values['quantity'] ),
			'signup_fee'              => $signup_fee * absint( $values['quantity'] ),
			'name'                    => $product->get_name(),
			'tax_class'               => $product->get_tax_class(),
			'product_id'              => $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id(),
			'variation_id'            => $product->is_type( 'variation' ) ? $product->get_id() : 0,
			'plan'                    => $values['sublium_wcs_plan'] ?? '',
			'cart_item_key'           => $item['cart_item_key'],
			'sublium_available_plans' => $item['sublium_available_plans'],
			'sublium_upgrade'         => $item['sublium_upgrade'],
			'tax'                     => $values['line_tax_data'],
			'meta'                    => $item->get_meta_data(),
		);

		return array(
			'item_type' => 1,
			'item_data' => $item_data,
		);
	}

	/**
	 * Prepares subscription data for creation.
	 *
	 * This method processes the required data to create a subscription,
	 * including user information, product details, and payment setup.
	 *
	 * @param int $user_id The ID of the user for the subscription.
	 *
	 * @return array The prepared subscription data.
	 * @since 1.0.0
	 */
	public function prepare_subscription_data( $order, $recurring_cart, $subscription_items ) {
		$search_str = $this->build_search_str( $order );

		/** Added  base total to subscription data */
		$base_total = $recurring_cart->get_total( 'edit' );
		$base_total = Compatibility::get_fixed_currency_price_reverse( $base_total, $order->get_currency() );

		// get customer id from order
		$user_id = $order->get_customer_id();

		// Check if user not exists than create new
		if ( empty( $user_id ) ) {
			$user_id = $this->create_user_subscription( $order );
		}

		// throw error if user not created
		if ( ( $user_id instanceof \WP_Error ) ) {
			throw new \Exception( $user_id->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		return array(
			'parent_order_id'       => $order->get_id(),
			'gateway'               => $order->get_payment_method(),
			'user_id'               => intval( $user_id ) ?? 0,
			'currency'              => $order->get_currency(),
			'totals'                => $recurring_cart->get_total( 'edit' ),
			'base_totals'           => $base_total,
			'next_payment_date_utc' => Dates::system_to_utc( $recurring_cart->next_payment_date ),
			'gateway_mode'          => 1,
			'status'                => Subscription::STATUSES['PENDING'],
			'plan_id'               => $subscription_items['plan_ids'],
			'plan_type'             => $recurring_cart->sublium_wcs_plan_type,
			'next_payment_date'     => $recurring_cart->next_payment_date,
			'last_payment_date'     => Dates::get_current_system_date(),
			'items'                 => $subscription_items['item_ids'],
			'search_str'            => $search_str,
			'end_date'              => $recurring_cart->end_date,
			'end_date_utc'          => $recurring_cart->end_date_utc,
			'meta_data'             => $this->get_meta_data( $order, $recurring_cart, $subscription_items ),
		);
	}

	/**
	 * Creates a user subscription.
	 *
	 * This method creates a new subscription for the user, linking it to
	 * their account and processing the payment and product details.
	 *
	 * @param int $user_id The ID of the user creating the subscription.
	 *
	 * @return INT |Bool
	 * @since 1.0.0
	 */
	public function create_user_subscription( $order ) {
		$email = $order->get_billing_email();

		// Check if user exists
		$existing_user_id = email_exists( $email );
		if ( $existing_user_id ) {
			// Email exists - associate order with existing user WITHOUT auto-login
			$order->set_customer_id( $existing_user_id );
			$order->save();
			return $existing_user_id;
		}

		// Create new user
		$user_id = wc_create_new_customer(
			$order->get_billing_email(),
			'',
			'',
			array(
				'first_name' => $order->get_billing_first_name(),
				'last_name'  => $order->get_billing_last_name(),
				'source'     => 'sublium-subscription-checkout',
			)
		);

		// throw error if user not created
		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}

		// Auto-login ONLY for newly created users
		wc_set_customer_auth_cookie( $user_id );
		// set user to order
		$order->set_customer_id( $user_id );
		$order->save();

		return $user_id;
	}

	/**
	 * Retrieves the meta data for a subscription.
	 *
	 * This method retrieves the custom meta data associated with a subscription,
	 * which can be used for various purposes like tracking or custom logic.
	 *
	 * @param int $subscription_id The ID of the subscription.
	 *
	 * @return array The meta data for the subscription.
	 * @since 1.0.0
	 */
	private function get_meta_data( $order, $recurring_cart, $subscription_items ) {
		$meta_data  = array(
			'billing_details'                 => $order->get_address(),
			'shipping_details'                => $order->get_address( 'shipping' ),
			'gateway_multiple_fields'         => '',
			'plan_data'                       => $recurring_cart->sublium_wcs_plan_data,
			'downpayment'                     => $subscription_items['downpayment'],
			'billing_frequency'               => $recurring_cart->billing_frequency,
			'billing_interval'                => $recurring_cart->billing_interval,
			'billing_length'                  => $recurring_cart->length,
			'free_trial'                      => $recurring_cart->trial_days,
			'subscription_ends'               => $recurring_cart->subscription_ends,
			'subscription_ends_payment_count' => $recurring_cart->subscription_ends_payment_count,
			'signup_fee'                      => $recurring_cart->sign_up_fee,
		);
		$order_meta = SubscriptionHelper::get_filtered_order_meta_data( $order );

		$meta_data = array_merge( $meta_data, $order_meta );

		// filter meta data for blank values
		$meta_data = array_filter(
			$meta_data,
			function ( $value ) {
				return ! empty( $value );
			}
		);

		return apply_filters( 'sublium_wcs_cart_subscription_meta', $meta_data, $order, $recurring_cart );
	}

	/**
	 * Checks if payment is needed for a subscription.
	 *
	 * This method determines whether a subscription requires payment,
	 * based on the subscription's status and the user's payment history.
	 *
	 * @return bool True if payment is needed, false otherwise.
	 * @since 1.0.0
	 */
	public function check_payment_needed( $needs_payment ) {
		return ! empty( WC()->cart->sublium_wcs_recurring_carts ) ? true : $needs_payment;
	}

	/**
	 * Builds a search string for finding subscriptions.
	 *
	 * This method creates a search string used to find subscriptions
	 * based on certain criteria, like user ID or subscription status.
	 *
	 * @param string $criteria The criteria for building the search string.
	 *
	 * @return string The search string.
	 * @since 1.0.0
	 */
	private function build_search_str( $order ) {
		return $order->get_billing_email() . ' ' . $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() . ' ' . $order->get_billing_phone();
	}
}
