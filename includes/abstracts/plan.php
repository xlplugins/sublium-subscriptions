<?php

namespace Sublium_WCS\Includes\Abstracts;

use Sublium_WCS\compatibilities\Compatibility;
use Sublium_WCS\Includes\Helpers\Dates;
use Sublium_WCS\Includes\Helpers\Plan as PlansHelper;
use Sublium_WCS\Includes\Helpers\Discount;
use Sublium_WCS\Includes\Helpers\Utility;
use Sublium_WCS\Includes\Logger;
use Sublium_WCS\Includes\Main\Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

abstract class Plan {
	/**
	 * Plan ID
	 *
	 * @var int
	 * @since 1.0.0
	 */
	protected $id = 0;

	/**
	 * Plan group ID for organizing related plans
	 *
	 * @var int
	 * @since 1.0.0
	 */
	protected $plan_group_id = 0;

	/**
	 * Plan title
	 *
	 * @var string
	 * @since 1.0.0
	 */
	protected $title = '';

	/**
	 * Plan type (1-4: subscription variants, 5: installments)
	 *
	 * @var int
	 * @since 1.0.0
	 */
	protected $type = 1;

	/**
	 * Billing frequency - how often billing occurs
	 *
	 * @var int
	 * @since 1.0.0
	 */
	protected $billing_frequency = 1;

	/**
	 * Billing interval (1: day, 2: week, 3: month, 4: year)
	 *
	 * @var int
	 * @since 1.0.0
	 */
	protected $billing_interval = 1;

	/**
	 * Number of billing cycles before plan ends (0 for unlimited)
	 *
	 * @var int
	 * @since 1.0.0
	 */
	protected $billing_length = 1;

	/**
	 * Initial signup fee amount
	 *
	 * @var float
	 * @since 1.0.0
	 */
	protected $signup_fee = 0;

	/**
	 * Special offer/discount details
	 *
	 * @var array
	 * @since 1.0.0
	 */
	protected $offer = array();

	/**
	 * Prepaid details if applicable
	 *
	 * @var mixed
	 * @since 1.0.0
	 */
	protected $prepaid = null;

	/**
	 * Downpayment details if applicable
	 *
	 * @var array
	 * @since 1.0.0
	 */
	protected $downpayment = array();

	/**
	 * Free trial period in days
	 *
	 * @var int
	 * @since 1.0.0
	 */
	protected $free_trial = 0;

	/**
	 * Plan creation timestamp
	 *
	 * @var string
	 * @since 1.0.0
	 */
	protected $created_at = '';

	/**
	 * Additional plan data/settings
	 *
	 * @var array
	 * @since 1.0.0
	 */
	protected $data = array();

	/**
	 * Complete plan data as retrieved from database
	 *
	 * @var array
	 * @since 1.0.0
	 */
	protected $plan_data = array();

	/**
	 * Plan metadata for custom values
	 *
	 * @var array
	 * @since 1.0.0
	 */
	private $meta_data = array();

	/**
	 * Whether this plan type supports downpayments
	 *
	 * @var bool
	 * @since 1.0.0
	 */
	protected $downpayment_support = false;

	/**
	 * Plan status (1: active, 0: inactive)
	 *
	 * @var int
	 * @since 1.0.0
	 */
	protected $status = 1;

	/**
	 * Associated subscription ID if applicable
	 *
	 * @var int
	 * @since 1.0.0
	 */
	protected $subscription_id    = 0;
	public $product_plan_map_data = null;

	/**
	 * Default values for plan properties
	 *
	 * @var array
	 * @since 1.0.0
	 */
	public static $default_value = array(
		'price_type'                      => 'default',
		'discount_type'                   => 'percentage',
		'discount_value'                  => '0',
		'free_trial'                      => 0,
		'signup_fee_type'                 => 'fixed',
		'signup_amount'                   => 0,
		'subscription_ends'               => 'never',
		'subscription_ends_payment_count' => 0,
		'recommended_text'                => '',
		'status'                          => 1,
		'additional_description'          => '',
	);

	/**
	 * Returns the default schema for plans
	 *
	 * @return array The default plan schema
	 * @since 1.0.0
	 */
	public static function get_default_schema() {
		return PlansHelper::get_default_schema();
	}

	/**
	 * Constructor
	 *
	 * @param int   $id The plan ID
	 * @param array $data Optional plan data to initialize with
	 * @param mixed $product Optional product object (not stored, kept for backward compatibility)
	 *
	 * @since 1.0.0
	 */
	public function __construct( $id = 0, $data = array(), $product = null ) {
		if ( $id > 0 ) {
			$this->set_id( $id );
		}

		$this->populate( $data );
		if ( $product instanceof \WC_Product ) {
			$this->set_product_data( $product );
		}
	}

	public function set_product_data( $product ) {

		$this->product_plan_map_data = $this->get_product_plan_map_data( $product );
	}
	/**
	 * Constructor
	 *
	 * @param int   $id The plan ID
	 * @param array $data Optional plan data to initialize with
	 *
	 * @since 1.0.0
	 */
	protected function populate( $plan_data = array() ) {
		if ( empty( $plan_data ) ) {
			$plan_data = PlansHelper::get_single_plan_id( $this->id );

		}

		if ( is_array( $plan_data ) && ! empty( $plan_data ) ) {
			$this->plan_data = $plan_data;
			foreach ( $plan_data as $key => $value ) {
				if ( property_exists( $this, $key ) ) {
					if ( is_string( $value ) && $this->is_json( $value ) ) {
						$this->$key = json_decode( $value, true );
					} else {
						$this->$key = $value;
					}
				}
			}
		}
	}

	/**
	 * Gets a user-friendly name for the plan type
	 *
	 * @return string The plan type name
	 * @since 1.0.0
	 */
	abstract public function get_nice_name();

	/**
	 * Gets the plan ID
	 *
	 * @return int The plan ID
	 * @since 1.0.0
	 */
	public function get_id() {
		return $this->id;
	}

	/**
	 * Sets the plan ID
	 *
	 * @param int $id The plan ID
	 *
	 * @since 1.0.0
	 */
	public function set_id( $id ) {
		$this->id = $id;
	}

	/**
	 * Gets the plan group ID
	 *
	 * @return int The plan group ID
	 * @since 1.0.0
	 */
	public function get_plan_group_id() {
		return $this->plan_group_id;
	}

	/**
	 * Gets the plan title
	 *
	 * @return string The plan title
	 * @since 1.0.0
	 */
	public function get_title() {
		return $this->title;
	}

	/**
	 * Gets the plan type
	 *
	 * @return int The plan type
	 * @since 1.0.0
	 */
	public function get_type() {
		return absint( $this->type );
	}

	/**
	 * Gets the signup fee information as a formatted string
	 *
	 * @return string Formatted signup fee information
	 * @since 1.0.0
	 */
	public function get_signup_fee_info() {
		if ( ! isset( $this->signup_fee['signup_fee_type'] ) ) {
			return 0;
		}

		$type   = $this->signup_fee['signup_fee_type'];
		$amount = $this->signup_fee['signup_amount'];

		if ( 'fixed' === $type ) {
			// Apply currency conversion for fixed amounts
			$converted_amount = Compatibility::get_fixed_currency_price( (float) $amount );
			return __( 'Fixed', 'sublium-subscriptions-for-woocommerce' ) . ': ' . wc_price( $converted_amount );
		}

		return __( 'Percentage', 'sublium-subscriptions-for-woocommerce' ) . ': ' . __( 'Product Price', 'sublium-subscriptions-for-woocommerce' ) . ' * ' . (float) ( $amount ) . '%';
	}

	/**
	 * Calculates the signup fee amount for a specific product
	 *
	 * @param \WC_Product $product The product to calculate fee for
	 *
	 * @return float The signup fee amount
	 * @since 1.0.0
	 */
	public function get_signup_fee( $product ) {
		if ( ! apply_filters( 'sublium_wcs_calculate_signup_fees', true, $product ) ) {
			return 0;
		}

		\Sublium_WCS\Includes\Main\Cart::get_instance()->remove_calculation_price_filter();
		try {
			if ( ! isset( $this->signup_fee['signup_fee_type'] ) ) {
				return 0;
			}
			$type   = $this->signup_fee['signup_fee_type'];
			$amount = $this->signup_fee['signup_amount'];
			if ( 'fixed' === $type ) {
				// Apply currency conversion for fixed amounts
				return Compatibility::get_fixed_currency_price( (float) $amount );
			}

			if ( ! $product instanceof \WC_Product ) {
				return 0;
			}

			$price = $product->get_price();
			if ( $price > 0 && $amount > 0 ) {
				// For percentage-based signup fees, convert the calculated amount
				$calculated_amount = (float) ( ( $price * $amount ) / 100 );
				return Compatibility::get_fixed_currency_price( $calculated_amount );
			}
		} finally {
			\Sublium_WCS\Includes\Main\Cart::get_instance()->add_calculation_price_filter();
		}

		return 0;
	}

	/**
	 * Gets the special offer/discount details
	 *
	 * @return array The offer details
	 * @since 1.0.0
	 */
	public function get_offer() {
		return $this->offer;
	}

	/**
	 * Gets the prepaid details if applicable
	 *
	 * @return mixed The prepaid details
	 * @since 1.0.0
	 */
	public function get_prepaid() {
		return $this->prepaid;
	}

	/**
	 * Gets the additional plan data/settings
	 *
	 * @return array The plan data
	 * @since 1.0.0
	 */
	public function get_data() {
		return $this->data;
	}

	/**
	 * Gets the plan status
	 *
	 * @return int The plan status
	 * @since 1.0.0
	 */
	public function get_status() {
		return $this->status;
	}

	/**
	 * Gets the plan start date
	 *
	 * @param string $format Date format
	 *
	 * @return string Formatted start date
	 * @since 1.0.0
	 */
	public function get_start_date( $format = 'Y-m-d H:i:s' ) {
		return Dates::get_current_system_date( $format );
	}

	/**
	 * Calculates the next payment date based on billing settings
	 *
	 * @param string $format Date format
	 * @param string $from_date Starting date for calculation
	 * @param bool   $use_utc Whether to use UTC time
	 *
	 * @return string Formatted next payment date
	 * @since 1.0.0
	 */
	public function get_next_payment_date( $format = 'Y-m-d H:i:s', $from_date = '', $use_utc = false ) {
		if ( empty( $from_date ) ) {
			$from_date = ( $use_utc ) ? Dates::get_current_utc_date( $format ) : Dates::get_current_system_date( $format );
		}
		$trial_days = $this->get_free_trial();
		$frequency  = $this->get_billing_frequency();
		$period     = $this->get_billing_interval_string();

		return Dates::get_next_payment_date( $frequency, $period, $trial_days, $from_date, $format, $use_utc );
	}

	/**
	 * Gets the free trial period in days
	 *
	 * @return int Free trial period in days
	 * @since 1.0.0
	 */
	public function get_free_trial() {
		return apply_filters( 'sublium_wcs_get_free_trial', $this->free_trial );
	}

	/**
	 * Gets the billing frequency
	 *
	 * @return int The billing frequency
	 * @since 1.0.0
	 */
	public function get_billing_frequency() {
		return $this->billing_frequency;
	}

	/**
	 * Gets the billing interval
	 *
	 * @return int The billing interval
	 * @since 1.0.0
	 */
	public function get_billing_interval() {
		return $this->billing_interval;
	}

	/**
	 * Gets the formatted expiration information
	 *
	 * @return string Formatted expiration information
	 * @since 1.0.0
	 */
	public function get_expiry_info() {
		if ( ! isset( $this->data['subscription_ends'] ) || $this->data['subscription_ends'] === 'never' ) {
			return __( 'Until Cancelled', 'sublium-subscriptions-for-woocommerce' );
		}

		if ( $this->data['subscription_ends'] === 'successful_payment' && (int) ( $this->data['subscription_ends_payment_count'] ) > 0 ) {
			// translators: %d is the number of payments
			return sprintf( _nx( 'For %d payment', 'For %d payments', (int) ( $this->data['subscription_ends_payment_count'] ), 'sublium-expiry', 'sublium-subscriptions-for-woocommerce' ), $this->data['subscription_ends_payment_count'] );
		}
	}

	/**
	 * Gets the expiration value (number of payments or 0 for never)
	 *
	 * @return int|string The expiration value
	 * @since 1.0.0
	 */
	public function get_expiry() {

		if ( ! isset( $this->data['subscription_ends'] ) ) {
			return '';
		}

		return $this->data['subscription_ends'] === 'successful_payment' ? $this->data['subscription_ends_payment_count'] : 0;
	}

	/**
	 * Gets the expiration date if applicable
	 *
	 * @return int|null Number of payments or null for no expiry
	 * @since 1.0.0
	 */
	public function get_expiry_date() {

		if ( ! isset( $this->data['subscription_ends'] ) ) {
			return null;
		}

		return $this->data['subscription_ends'] === 'successful_payment' ? $this->data['subscription_ends_payment_count'] : null;
	}

	/**
	 * Gets the billing interval as a string (day, week, month, year)
	 *
	 * @return string The billing interval string
	 * @since 1.0.0
	 */
	public function get_billing_interval_string() {
		return Dates::get_billing_interval_string( $this->billing_interval );
	}

	/**
	 * Calculates the plan end date based on billing settings
	 *
	 * @param string $format Date format
	 * @param string $from_date Starting date for calculation
	 * @param bool   $is_utc Whether to use UTC time
	 *
	 * @return string Formatted end date or empty for unlimited
	 * @since 1.0.0
	 */
	public function get_end_date( $format = 'Y-m-d H:i:s', $from_date = '', $is_utc = false ) {
		if ( empty( $from_date ) ) {
			$from_date = ( $is_utc ) ? Dates::get_current_utc_date( $format ) : Dates::get_current_system_date( $format );
		}

		$billing_length = $this->get_expiry();
		if ( empty( $billing_length ) ) {
			return ''; // Ongoing subscription
		}

		$frequency  = $this->get_billing_frequency();
		$period     = $this->get_billing_interval_string();
		$trial_days = $this->get_free_trial();

		return Dates::get_end_date( $billing_length, $frequency, $period, $trial_days, $from_date, $format, $is_utc );
	}


	/**
	 * Gets the billing length (number of billing cycles)
	 *
	 * @return int The billing length
	 * @since 1.0.0
	 */
	public function get_billing_length() {
		return $this->billing_length > 0 ? $this->billing_length : 0;
	}

	/**
	 * Calculates the trial end date if applicable
	 *
	 * @param string $format Date format
	 *
	 * @return string|null Formatted trial end date or null if no trial
	 * @since 1.0.0
	 */
	public function get_trial_end( $format = 'Y-m-d H:i:s' ) {
		$trial_days = $this->get_free_trial();

		if ( $trial_days <= 0 ) {
			return null;
		}

		return gmdate( $format, strtotime( "+{$trial_days} days" ) );
	}

	/**
	 * Calculates the number of trial days remaining
	 *
	 * @param string $format Date format
	 *
	 * @return int Number of trial days remaining
	 * @since 1.0.0
	 */
	public function get_trial_days_left( $format = 'Y-m-d H:i:s' ) {
		$trial_days = $this->get_free_trial();
		if ( $trial_days <= 0 ) {
			return 0; // No trial period
		}

		$trial_end    = $this->get_trial_end( $format );
		$current_date = Dates::get_current_system_date( $format );

		$trial_end_timestamp = strtotime( $trial_end );
		$current_timestamp   = strtotime( $current_date );

		$days_left = max( 0, ceil( ( $trial_end_timestamp - $current_timestamp ) / ( 60 * 60 * 24 ) ) );

		return (int) $days_left;
	}

	/**
	 * Generates custom price HTML for additional fees
	 *
	 * @param \WC_Product $product The product
	 * @param int         $qty Quantity
	 *
	 * @return string HTML for displaying additional fees
	 * @since 1.0.0
	 */
	public function price_breakup( $product, $qty = 1 ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$html = array();
		if ( $this->free_trial > 0 ) {
			// translators: %d is the number of days
			$html[] = sprintf( _nx( 'Free Trial: %d day', 'Free Trial: %d days', $this->free_trial, 'sublium-free-trial', 'sublium-subscriptions-for-woocommerce' ), $this->free_trial );
		}
		$signup = $this->get_signup_fee( $product );
		if ( $signup > 0 ) {
			// translators: %s is the signup fee
			$html[] = sprintf( __( 'Signup Fees: %s', 'sublium-subscriptions-for-woocommerce' ), wc_price( $signup ) );
		}

		return ! empty( $html ) ? implode( ' + ', $html ) : '';
	}

	/**
	 * Generates a formatted price string for the plan
	 *
	 * @param \WC_Product $product The product
	 * @param float       $price Optional price override
	 * @param int         $qty Quantity
	 *
	 * @return string Formatted price string
	 * @since 1.0.0
	 */
	public function get_price_string( $product, $price = '', $qty = 1 ) {

		if ( empty( $price ) ) {
			$price = $this->get_recurring_cart_price( $product->get_price(), $product );
		}
		// translators: %1$s is the price, %2$s is the subscription period
		$price_string = sprintf( __( '%1$s %2$s', 'sublium-subscriptions-for-woocommerce' ), wc_price( $price * $qty ), $this->get_subscription_period_strings() );
		if ( $this->billing_length > 0 ) {
			// translators: %1$d is the number of billing cycles, %2$s is the billing interval
			$price_string .= sprintf( __( ' for %1$d %2$s', 'sublium-subscriptions-for-woocommerce' ), $this->billing_length, $this->get_billing_interval_string() . ( $this->billing_length > 1 ? 's' : '' ) );
		}

		return $price_string;
	}

	/**
	 * Generates subtotal HTML for a cart item with this plan
	 *
	 * @param array $cart_item The cart item data
	 *
	 * @return string HTML for cart subtotal
	 * @since 1.0.0
	 */
	public function get_cart_item_subtotal( $cart_item ) {

		$recurring_cart = $this->get_recurring_cart_price( $cart_item['data']->get_price(), $cart_item['data'] );
		$recurring_cart = $this->get_price_string( $cart_item['data'], $recurring_cart, $cart_item['quantity'] );

		return '<div class="sublium-cart-subtotal-recurring-amount">' . ( $recurring_cart ) . '</div>';
	}

	/**
	 * Calculates the recurring price for a product with this plan
	 *
	 * @param float       $price The base product price
	 * @param \WC_Product $product The product
	 *
	 * @return float The calculated recurring price
	 * @since 1.0.0
	 */
	public function get_recurring_cart_price( $price, $product ) {
		try {

			$price = Discount::calculate( $price, $this->get_plan_data(), $product );
			$price = apply_filters( 'sublium_wcs_plan_price', $price, $product, $this );
			if ( $this->billing_length > 0 ) {
				$price = $price / $this->billing_length;
			}

			return Utility::round( $price );
		} catch ( \Exception | \Error $error ) {
			Logger::log( $error->getMessage(), 'error' );
		}

		return $price;
	}

	/**
	 * Gets the complete plan data
	 *
	 * @return array The plan data
	 * @since 1.0.0
	 */
	public function get_plan_data() {
		return $this->plan_data;
	}

	final public function plan_frequency_data() {
		return array(
			'type'      => $this->get_type(),
			'frequency' => $this->get_billing_frequency(),
			'interval'  => $this->get_billing_interval(),
		);
	}

	/**
	 * Gets formatted subscription period strings
	 *
	 * @return string Formatted subscription period
	 * @since 1.0.0
	 */
	public function get_subscription_period_strings() {
		return \Sublium_WCS\Includes\Helpers\Data::get_subscription_period_strings( $this->get_billing_frequency(), $this->get_billing_interval_string(), $this->get_expiry() );
	}

	/**
	 * Gets the downpayment details if applicable
	 *
	 * @return array The downpayment details
	 * @since 1.0.0
	 */
	public function get_downpayment() {
		return $this->downpayment;
	}

	/**
	 * Gets the recommended text for this plan if set
	 *
	 * @return string|false Recommended text or false if none
	 * @since 1.0.0
	 */
	public function recommended() {

		if ( empty( $this->data['recommended_text'] ) ) {
			return false;
		}

		return $this->data['recommended_text'];
	}

	/**
	 * Checks if savings display is enabled and returns formatted text
	 *
	 * @return string|false Formatted savings text or false if disabled
	 * @since 1.0.0
	 */
	public function is_you_save_enabled() {
		if ( ! empty( $this->offer ) ) {
			$price_type = $this->offer['price_type'] ?? 'default';

			if ( $price_type === 'discounted' ) {
				$discount_type  = $this->offer['discount_type'] ?? 'fixed_amount';
				$discount_value = $this->offer['discount_value'] ?? 0;
				switch ( $discount_type ) {
					case 'fixed_amount':
						// Apply currency conversion to fixed discount value
						$converted_discount_value = Compatibility::get_fixed_currency_price( $discount_value );
						// translators: %s is the discount value
						return sprintf( __( 'You save %s', 'sublium-subscriptions-for-woocommerce' ), wc_price( $converted_discount_value ) );
					case 'percentage':
						// translators: %s is the discount value
						return sprintf( __( 'You save %s%%', 'sublium-subscriptions-for-woocommerce' ), $discount_value );
					default:
						return false;
				}
			}
		}

		return false;
	}



	/**
	 * Calculates the initial price for a product (first payment)
	 *
	 * @param float       $price The product price
	 * @param \WC_Product $product The product
	 *
	 * @return float The calculated initial price
	 * @since 1.0.0
	 */
	public function calculate_initial_price( $price, $product ) {
		$free_trial = $this->get_free_trial();

		// If no down payment was applied, proceed with the original logic
		if ( $free_trial > 0 ) {
			$initial_price = $this->get_signup_fee( $product );
		} else {
			$initial_price  = $this->get_recurring_cart_price( $price, $product );
			$initial_price += $this->get_signup_fee( $product );

		}

		return Utility::round( $initial_price );
	}

	/**
	 * Calculates the downpayment amount for a product
	 *
	 * @param float       $price The product price
	 * @param \WC_Product $product The product
	 *
	 * @return float The calculated downpayment amount
	 * @since 1.0.0
	 */
	public function calculate_downpayment_amount( $price, $product ) {
		// Default implementation returns 0 for plans that don't support downpayments
		// Installments class overrides this method
		return 0;
	}

	/**
	 * Gets the plan schema
	 *
	 * @return array The plan schema
	 * @since 1.0.0
	 */
	public function get_plan_schema() {
		return array( self::get_default_schema() );
	}


	/**
	 * Gets default values for plan properties
	 *
	 * @return array Default property values
	 * @since 1.0.0
	 */
	public function get_plan_default_value() {
		return self::$default_value;
	}

	/**
	 * Checks if a string is valid JSON
	 *
	 * @param string $string The string to check
	 *
	 * @return bool Whether the string is valid JSON
	 * @since 1.0.0
	 */
	public function is_json( $string ) {
		json_decode( $string );

		return ( json_last_error() === JSON_ERROR_NONE ); //phpcs:ignore WordPress.PHP.StrictComparisons
	}

	/**
	 * Generates a display summary for the plan
	 *
	 * @param \WC_Product $product The product
	 *
	 * @return string Formatted summary
	 * @since 1.0.0
	 */
	public function display_summary( $product, $quantity = 1 ) {// phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable -- $quantity parameter kept for future use

		// Get the summary or default to the product title
		$summary = $this->data['display_summary'] ?? $this->get_title();

		// Format the signup fee
		$sign_up_fee = $this->get_signup_fee( $product );
		$sign_up_fee = $sign_up_fee > 0 ? wc_price( $sign_up_fee ) : '';

		// Format the recurring price
		$recurring_price = $this->get_recurring_cart_price( $product->get_price(), $product );
		$recurring_price = $recurring_price > 0 ? wc_price( $recurring_price ) : '';

		// Replace placeholders in the summary
		$placeholders = array(
			'{{signup_fee}}'         => $sign_up_fee,
			'{{subscription_price}}' => $recurring_price,
		);
		$summary      = str_replace( array_keys( $placeholders ), array_values( $placeholders ), $summary );

		// Handle currency conversion for "a one-time $X signup fee, shipped monthly" pattern
		$summary = $this->convert_signup_fee_in_summary( $summary, $product );

		// Apply filter and return
		return apply_filters( 'sublium_wcs_display_summary', $summary, $this, $product );
	}

	/**
	 * Converts signup fee and downpayment amounts in summary text to the current currency
	 *
	 * @param string      $summary The summary text
	 * @param \WC_Product $product The product
	 *
	 * @return string The summary with converted currency amounts
	 * @since 1.0.0
	 */
	private function convert_signup_fee_in_summary( $summary, $product ) {
		// Check if summary contains "a one-time" signup fee pattern
		if ( strpos( $summary, 'a one-time' ) !== false && strpos( $summary, 'signup fee' ) !== false ) {
			// Get the converted signup fee amount
			$converted_signup_fee = $this->get_signup_fee( $product );

			if ( $converted_signup_fee > 0 ) {
				// Format the converted amount with currency symbol
				$converted_amount = wc_price( $converted_signup_fee );

				// Use regex to find and replace currency amounts in the pattern
				// This will match patterns like "a one-time $10 signup fee" or "a one-time €8.50 signup fee"
				$pattern     = '/a one-time\s+[^\s]+\s+signup fee/';
				$replacement = 'a one-time ' . $converted_amount . ' signup fee';

				$summary = preg_replace( $pattern, $replacement, $summary );
			}
		}

		return $summary;
	}

	/**
	 * Gets additional description text for the plan
	 *
	 * @return string|false Additional description or false if none
	 * @since 1.0.0
	 */
	public function get_additional_description() {
		return $this->data['additional_description'] ?? false;
	}

	/**
	 * Generates HTML for displaying discounted prices
	 *
	 * @param \WC_Product $product The product
	 *
	 * @return string HTML for discounted price display
	 * @since 1.0.0
	 */
	public function get_discounted_price_html( $product ) {

		$rg_price = $product->get_regular_price();

		if ( Product::is_variable_product_types( $product ) ) {
			$rg_price = $product->get_variation_regular_price( 'max' );
		}
		$rg_price = Product::get_instance()->get_price_based_on_tax( $rg_price, $product );

		$rg_price = apply_filters( 'sublium_wcs_plan_regular_price', $rg_price, $product, $this );
		$price    = $this->calculate_initial_price( $product->get_price(), $product );
		$price    = Product::get_instance()->get_price_based_on_tax( $price, $product );
		ob_start();

		if ( ! ( $rg_price > $price && $price > 0 ) ) {
			echo '<span class="sublium-price">' . wp_kses_post( wc_price( $price ) ) . ' </span>';
		} else {
			?>
			<span class="sublium-price"><del><?php echo wp_kses_post( wc_price( $rg_price ) ); ?></del>
				<ins><?php echo wp_kses_post( wc_price( $price ) ); ?></ins>
			</span>
			<?php
		}

		return ob_get_clean();
	}

	/**
	 * @param $product \WC_Product
	 *
	 * @return mixed
	 */
	public function get_plan_price( $product ) {
		$price = Compatibility::get_discounted_product_price( $product->get_price(), $product );

		$discount_price = Discount::calculate( $price, $this->get_plan_data(), $product );

		return apply_filters( 'sublium_wcs_plan_price', $discount_price, $product, $this );
	}

	/**
	 * Calculates the discounted price for a product
	 *
	 * @param \WC_Product $product The product
	 *
	 * @return float The discounted price or 0 if no discount
	 * @since 1.0.0
	 */
	public function get_discounted_price( $product ) {
		if ( ! $this->is_contains_discount() ) {
			return 0;
		}

		return $this->get_recurring_cart_price( $product->get_price(), $product );
	}

	/**
	 * Calculate the discounted price percentage for a product.
	 *
	 * This method calculates the percentage discount for a given product
	 * based on its regular price and the discounted price.
	 *
	 * @param \WC_Product $product The WooCommerce product object.
	 *
	 * @return float The percentage discount, rounded to 2 decimal places.
	 */
	public function get_discounted_price_percentage( $product ) {
		try {
			$discounted_price = $this->get_discounted_price( $product );

			if ( empty( $discounted_price ) ) {
				return 0;
			}

			$regular_price = $product->get_regular_price();
			if ( Product::is_variable_product_types( $product ) ) {
				$regular_price = $product->get_variation_regular_price( 'max' );
			}
			// $regular_price = Product::get_instance()->get_price_based_on_tax( $regular_price, $product );
			if ( absint( $regular_price ) === 0 ) {
				return 0;
			}

			return $this->calculate_discount_price_percentage( $regular_price, $discounted_price );
		} catch ( \Exception | \Error $e ) {
			return 0;
		}
	}

	public function calculate_discount_price_percentage( $regular_price, $discounted_price ) {
		if ( absint( $regular_price ) === 0 ) {
			return 0;
		}

		$percentage = ( ( $regular_price - $discounted_price ) / $regular_price ) * 100;

		// Check if the percentage is very close to an integer and force rounding to 10.00 if needed
		if ( abs( $percentage - Utility::round( $percentage ) ) < 0.01 ) {
			return Utility::round( $percentage );
		}

		return Utility::round( $percentage );
	}

	/**
	 * Checks if this plan includes a discount
	 *
	 * @return bool Whether a discount is included
	 * @since 1.0.0
	 */
	public function is_contains_discount( $product = null ) {

		if ( empty( $this->offer ) ) {

			return false;
		}
		$options = $this->offer;

		if ( is_string( $options ) ) {
			$options = json_decode( $options, true );
		}
		if ( $options['discount_value'] > 0 ) {
			return true;
		}
		return false;
	}

	/**
	 * Gets data for displaying the plan in a list item
	 *
	 * @param \WC_Product $product The product
	 *
	 * @return array Data for rendering the plan
	 * @since 1.0.0
	 */
	public function get_single_plan_li_data( $product ) {

		return apply_filters(
			'sublium_wcs_plan_data',
			array(
				'discounted_price_html'      => $this->get_discounted_price_html( $product ),
				'display_summary'            => $this->display_summary( $product ),
				'get_additional_description' => $this->get_additional_description(),
				'type'                       => $this->type,
				'interval'                   => $this->get_billing_interval(),
				'frequency'                  => $this->get_billing_frequency(),
				'recurring_price'            => $this->get_recurring_cart_price( $product->get_price(), $product ),
			),
			$this,
			$product
		);
	}

	/**
	 * Gets complete plan data for a product
	 *
	 * @param \WC_Product $product The product
	 *
	 * @return array Complete plan data for frontend display
	 * @since 1.0.0
	 */
	public function get_plan_product_data( $product ) {

		$_product       = wc_get_product( $product->get_id() );
		$original_price = $_product->get_price();
		// Calculate discount percentage
		$discount_percentage   = $this->get_discounted_price_percentage( $product, $original_price );
		$discount_percentage   = Utility::round( $discount_percentage );
		$discounted_price_html = $this->get_discounted_price_html( $product );

		$plan_data                   = $this->get_single_plan_li_data( $product );
		$plan_data['discount']       = $discount_percentage;
		$plan_data['discount_badge'] = sprintf( 'Save %s%%', $discount_percentage );
		return array(
			'id'                => $this->get_id(),
			'type'              => $this->get_type(),
			'title'             => $this->get_title(),
			'nice_name'         => $this->get_nice_name(),
			'price_html'        => $discounted_price_html,
			'price_breakup'     => $this->price_breakup( $product ),
			'discount'          => $discount_percentage,
			'summary'           => $this->display_summary( $product ),
			'description'       => $this->get_additional_description(),
			'single_data'       => $plan_data,
			// Additional useful data
			'billing_frequency' => $this->get_billing_frequency(),
			'free_trial'        => $this->get_free_trial(),
			'signup_fee'        => $this->get_signup_fee( $product ),
			'price_string'      => $this->get_price_string( $product ),
			'recommended'       => $this->recommended(),
		);
	}

	/**
	 * Validates if the plan can be applied to a product
	 * Checks if plan is disabled in product-specific relation
	 *
	 * @param \WC_Product $product The product
	 *
	 * @return bool Whether the plan is valid for this product
	 * @since 1.0.0
	 */
	public function validate_plan( $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return apply_filters( 'sublium_wcs_validate_plan', false, $this, $product );
		}

		// Check if plan has product-specific relation (override)
		$relation = PlansHelper::get_plan_relation_for_product( $this->get_id(), $product );

		// If plan has product-specific relation, check its status
		if ( null !== $relation && isset( $relation['status'] ) ) {
			$relation_status = absint( $relation['status'] );
			// If relation exists but is disabled (status = 0), plan should not be shown
			if ( $relation_status === 0 ) {
				return apply_filters( 'sublium_wcs_validate_plan', false, $this, $product );
			}
		}

		// Default validation (allow filter to override)
		return apply_filters( 'sublium_wcs_validate_plan', true, $this, $product );
	}

	/**
	 * Gets the billing interval
	 *
	 * @return int The billing interval
	 * @since 1.0.0
	 */
	public function get_interval() {
		return $this->billing_interval;
	}

	/**
	 * Update metadata value
	 *
	 * @param int    $object_id The object ID
	 * @param string $meta_key The meta key
	 * @param mixed  $meta_value The meta value
	 * @param mixed  $prev_value Optional. Previous value to check before updating
	 *
	 * @return bool True on success, false on failure
	 */
	public function update_meta_data( $meta_key, $meta_value, $prev_value = '' ) {
		if ( empty( $meta_key ) ) {
			return false;
		}

		// Initialize array for this object if not exists
		if ( ! isset( $this->meta_data ) ) {
			$this->meta_data = array();
		}

		// If previous value check is required
		if ( $prev_value !== '' && isset( $this->meta_data[ $meta_key ] ) ) {
			if ( $this->meta_data[ $meta_key ] !== $prev_value ) {
				return false;
			}
		}

		$this->meta_data[ $meta_key ] = $meta_value;

		return true;
	}

	/**
	 * Get metadata value
	 *
	 * @param int    $object_id The object ID
	 * @param string $meta_key The meta key
	 * @param bool   $single Whether to return a single value or an array of values
	 *
	 * @return mixed Meta value, or array of values if $single is false
	 */
	public function get_meta( $meta_key = '', $single = true ) {

		// If the key doesn't exist
		if ( ! isset( $this->meta_data[ $meta_key ] ) ) {
			return ( $single ) ? '' : array();
		}

		if ( $single ) {
			return $this->meta_data[ $meta_key ];
		}

		return array( $this->meta_data[ $meta_key ] );
	}

	/**
	 * this function return overide plan data for product Like discount, price, etc.
	 * Reads from sublium_wcs_plan_relations table data field
	 *
	 * @param \WC_Product $product The product
	 *
	 * @return array Overide plan data for product
	 * @since 1.0.0
	 */
	public function get_product_plan_map_data( $product ) {

		if ( ! empty( $this->product_plan_map_data ) ) {
			return $this->product_plan_map_data;
		}
		if ( ! $product instanceof \WC_Product ) {
			return array();
		}

		// Get plan relation for product (only active relations)
		$relation = PlansHelper::get_plan_relation_for_product( $this->get_id(), $product, 1 );

		return isset( $relation['data'] ) && ! empty( $relation['data'] ) ? $relation['data'] : array();
	}
}
