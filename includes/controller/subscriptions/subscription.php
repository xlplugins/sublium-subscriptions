<?php

namespace Sublium_WCS\Includes\Controller\Subscriptions;

use Sublium_WCS\Includes\database\SubscriptionActivity as SubscriptionActivityDB;
use Sublium_WCS\Includes\database\Subscriptionitems as SubscriptionItemsDB;
use Sublium_WCS\Includes\database\subscriptionmeta as SubscriptionMetaDB;
use Sublium_WCS\Includes\database\Subscriptions as SubscriptionsDB;
use Sublium_WCS\Includes\Helpers\Data;
use Sublium_WCS\Includes\Helpers\Dates;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;
use Sublium_WCS\Includes\Logger;
use Sublium_WCS\Includes\Main\Gateways;
use Sublium_WCS\Includes\Main\Plans as PlansController;
use Sublium_WCS\Includes\Helpers\Utility;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class Subscription {

	/** Subscription STATUS */
	public const STATUSES = array(
		'PENDING'        => 1,
		'TRIALING'       => 2,
		'ACTIVE'         => 3,
		'ONHOLD'         => 4,
		'OVERDUE'        => 5,
		'UNPAID'         => 6,
		'PAUSED'         => 7,
		'COMPLETED'      => 8,
		'CANCELLED'      => 9,
		'PENDING_CANCEL' => 10,
		'DISPUTED'       => 11,
	);

	/** These status subscription active */
	public const STATUS_ACTIVE = array(
		self::STATUSES['ACTIVE'],
		self::STATUSES['TRIALING'],
		self::STATUSES['COMPLETED'],
	);

	private $id                    = 0;
	private $parent_order_id       = 0;
	private $gateway               = '';
	private $user_id               = 0;
	private $status                = 1;
	private $plan_id               = 0;
	private $plan_type             = null;
	private $currency              = '';
	private $totals                = 0.00;
	private $downpayment           = null;
	private $fee                   = null;
	private $trial                 = null;
	private $discount              = null;
	private $created_at            = '';
	private $created_at_utc        = '';
	private $updated_at            = '';
	private $status_updated_at     = null;
	private $next_payment_date_utc = null;
	private $next_payment_date     = null;
	private $last_payment_date     = null;
	private $retry_date            = null;
	private $retry_date_utc        = null;
	private $search_str            = '';
	private $items                 = array();
	private $meta_data             = array();
	private $changes               = array();
	private $subscription_items    = array();
	private $subscriptions_db;
	private $subscription_meta_db;
	private $subscription_items_db;
	protected $plan;
	protected $subscription_items_totals = array();

	public $exists = true;

	public $end_date;
	public $end_date_utc;

	public $base_totals;

	public $mrr;

	public $arr;

	public static function get_default_status() {
		return array(
			1  => __( 'Pending', 'sublium-subscriptions-for-woocommerce' ), // default status when subscription created
			2  => __( 'Trial', 'sublium-subscriptions-for-woocommerce' ), // when subscription trial is on
			3  => __( 'Active', 'sublium-subscriptions-for-woocommerce' ), // payment succeeds
			4  => __( 'Onhold', 'sublium-subscriptions-for-woocommerce' ), // in case of echeque or sepa related
			5  => __( 'Overdue', 'sublium-subscriptions-for-woocommerce' ), // when payment failed and within retries
			6  => __( 'Unpaid', 'sublium-subscriptions-for-woocommerce' ), // Retries done then marked unpaid
			7  => __( 'Paused', 'sublium-subscriptions-for-woocommerce' ), // If setting is there, then Paused
			8  => __( 'Completed', 'sublium-subscriptions-for-woocommerce' ), // In case of installment and also when expiry hits then completed. Same as Ended.
			9  => __( 'Cancelled', 'sublium-subscriptions-for-woocommerce' ), // When cancelled, revoke all access. Auto move to cancel state when pending order more than 24 hrs. Auto move when over 7 days unpaid.
			10 => __( 'Pending Cancellation', 'sublium-subscriptions-for-woocommerce' ), // When user cancelled, it will remain until next payment date reached. After that it will change to cancel.
			11 => __( 'Disputed', 'sublium-subscriptions-for-woocommerce' ), // When payment disputed. After that it can go Active and Cancelled only.
		);
	}

	public static function get_default_user_types() {
		return array(
			0 => __( 'Other', 'sublium-subscriptions-for-woocommerce' ),
			1 => __( 'Customer', 'sublium-subscriptions-for-woocommerce' ),
			2 => __( 'Admin', 'sublium-subscriptions-for-woocommerce' ),
			3 => __( 'System', 'sublium-subscriptions-for-woocommerce' ),
			4 => __( 'FKA', 'sublium-subscriptions-for-woocommerce' ),
		);
	}

	public function __construct( $id = 0 ) {
		$this->subscriptions_db      = new SubscriptionsDB();
		$this->subscription_meta_db  = new SubscriptionMetaDB();
		$this->subscription_items_db = new SubscriptionItemsDB();
		if ( $id > 0 ) {
			$this->id = $id;
			$this->populate();
		} else {
			$this->exists = false;
		}
	}

	protected function populate() {
		$subscription_data = $this->subscriptions_db->get( $this->id );
		if ( ! $subscription_data ) {
			$this->exists = false;

			return;
		}
		foreach ( $subscription_data as $key => $value ) {
			if ( property_exists( $this, $key ) ) {
				$this->$key = $value;
			}
		}
		$this->meta_data          = $this->subscription_meta_db->read( array( 'subscription_id' => $this->id ), '' );
		$this->subscription_items = $this->subscription_items_db->read( array( 'subscription_id' => $this->id ), '' );
		$this->calculate_items_totals();
	}

	public function get( $key ) {
		if ( property_exists( $this, $key ) ) {
			return $this->$key;
		}

		if ( isset( $this->meta_data[ $key ] ) ) {
			return $this->meta_data[ $key ];
		}

		return null;
	}

	public function update( $key, $value ) {
		if ( property_exists( $this, $key ) ) {
			$this->$key            = $value;
			$this->changes[ $key ] = $value;
		} else {
			$this->meta_data[ $key ] = $value;
		}
	}


	public function get_changes() {
		return $this->changes;
	}

	// Helper methods for tax calculation

	public function save() {
		$data_to_save = array();
		$fields       = array(
			'parent_order_id',
			'gateway',
			'user_id',
			'status',
			'status_updated_at',
			'plan_id',
			'plan_type',
			'currency',
			'totals',
			'base_totals',
			'next_payment_date',
			'next_payment_date_utc',
			'last_payment_date',
			'renewal_count',
			'search_str',
			'end_date_utc',
			'end_date',
			'items',
			'mrr',
			'arr',
			'retry_date',
			'retry_date_utc',
		);

		foreach ( $fields as $field ) {
			if ( isset( $this->changes[ $field ] ) ) {
				$data_to_save[ $field ] = $this->changes[ $field ];
			} elseif ( property_exists( $this, $field ) && $this->$field !== null ) {
				$data_to_save[ $field ] = $this->$field;
			}
		}

		if ( isset( $this->changes['base_totals'] ) ) {
			/** Get MRR or ARR values */
			$mrr_arr_data = SubscriptionHelper::get_mrr_arr_values( $this->get_meta( 'billing_frequency' ), Dates::get_billing_interval_string( $this->get_meta( 'billing_interval' ) ), $this->changes['base_totals'] );
			$data_to_save = array_merge( $data_to_save, $mrr_arr_data );
		}

		if ( empty( $data_to_save['status_updated_at'] ) ) {
			unset( $data_to_save['status_updated_at'] );
		}

		if ( $this->id === 0 ) {
			$data_to_save['created_at']        = Dates::get_current_system_date();
			$data_to_save['created_at_utc']    = Dates::get_current_utc_date();
			$data_to_save['status_updated_at'] = Dates::get_current_system_date();
			$this->id                          = $this->subscriptions_db->create( $data_to_save );
		} elseif ( ! empty( $this->changes ) ) {
			$data_to_save['updated_at'] = Dates::get_current_system_date();

			if ( isset( $this->changes['status'] ) ) {
				$data_to_save['status_updated_at'] = Dates::get_current_system_date();
			}

			$this->subscriptions_db->update_subscription( $this->id, $data_to_save );
		}

		if ( $this->id > 0 ) {
			$this->subscription_meta_db->bulk_inserts( $this->meta_data, $this->id );
		}
		$this->changes = array();

		return $this->id;
	}

	public static function create( $args ) {
		$subscription = new self();
		foreach ( $args as $key => $value ) {
			$subscription->update( $key, $value );
		}
		$subscription->save();

		return $subscription;
	}


	/**
	 * Add subscription item
	 *
	 * @param $item_data
	 *
	 * @return bool
	 */
	public function add_item( $item_data ) {
		$item_data['subscription_id'] = $this->get_id();
		if ( $item_data['item_type'] == 1 ) {
			$item_data = Utility::prepare_subscription_item( $item_data, $this );
		}
		$insert_id = $this->subscription_items_db->create( $item_data );
		if ( $insert_id > 0 ) {
			$this->subscription_items[] = $item_data;

			return true;

		}
	}

	public function delete_item( $item_id ) {
		$status = $this->subscription_items_db->delete( $item_id );
		if ( is_null( $status ) ) {
			return false;
		}

		/**
		 * Update Items array after delete item.
		 */
		$this->subscription_items = array_filter(
			$this->subscription_items,
			function ( $item ) use ( $item_id ) {
				return $item['id'] !== $item_id;
			}
		);

		return true;
	}

	public function get_id() {
		return absint( $this->id );
	}

	// Getters

	public function get_parent_order_id() {
		return $this->parent_order_id;
	}

	public function set_parent_order_id( $value ) {
		$this->parent_order_id = $value;
	}

	public function get_user_id() {
		return absint( $this->user_id );
	}

	public function set_user_id( $value ) {
		$this->user_id = $value;
	}

	public function get_plan_id() {
		return $this->plan_id;
	}

	public function set_plan_id( $value ) {
		$this->plan_id = $value;
	}

	public function get_plan_type() {
		return absint( $this->get_plan()->get_type() );
	}

	public function set_plan_type( $value ) {
		$this->plan_type = $value;
	}

	public function get_currency() {
		return $this->currency;
	}

	public function set_currency( $value ) {
		$this->currency = $value;
	}

	public function get_totals() {
		return $this->totals;
	}

	public function set_totals( $value ) {
		$this->totals = $value;
	}

	public function get_mrr() {
		return (float) ( $this->mrr ?? 0 );
	}

	public function get_arr() {
		return (float) ( $this->arr ?? 0 );
	}

	public function get_fee() {
		return $this->meta_data['fee'] ?? 0;
	}

	public function set_fee( $value ) {
		$this->meta_data['fee'] = $value;
	}

	public function get_trial() {
		return $this->meta_data['free_trial'] ?? 0;
	}

	public function set_trial( $value ) {
		$this->meta_data['free_trial'] = $value;
	}

	public function get_discount() {
		return $this->meta_data['discount'] ?? 0;
	}

	public function set_discount( $value ) {
		return $this->meta_data['discount'] = $value;
	}

	public function get_gift() {
		return $this->meta_data['gift'] ?? 0;
	}

	public function set_gift( $value ) {
		return $this->meta_data['gift'] = $value;
	}

	public function set_successful_payment_count( $value ) {
		return $this->meta_data['successful_payments'] = $value;
	}

	public function get_successful_payment_count() {
		return isset( $this->meta_data['successful_payments'] ) ? absint( $this->meta_data['successful_payments'] ) : 0;
	}

	// Setters

	public function get_created_at() {
		return $this->created_at;
	}

	public function set_created_at( $value ) {
		$this->created_at = $value;
	}

	public function get_created_at_utc() {
		return $this->created_at_utc;
	}

	public function set_created_at_utc( $value ) {
		$this->created_at_utc = $value;
	}

	public function get_updated_at() {
		return $this->updated_at;
	}

	public function set_updated_at( $value ) {
		$this->updated_at = $value;
	}

	public function get_status_updated_at() {
		return $this->status_updated_at;
	}

	public function set_status_updated_at( $value ) {
		$this->status_updated_at = $value;
	}

	public function get_next_payment_date_utc() {
		return $this->next_payment_date_utc;
	}

	public function set_next_payment_date_utc( $value ) {
		$this->next_payment_date_utc = $value;
	}

	public function get_next_payment_date( $format = 'Y-m-d H:i:s', $use_utc = true ) {
		if ( $this->get_status() === self::STATUSES['COMPLETED'] ) {
			return '';
		}

		if ( ! empty( $this->next_payment_date_utc ) ) {
			if ( $use_utc ) {
				$date = $this->next_payment_date_utc;
			} else {
				$date = $this->next_payment_date;
			}

			return Dates::get_date_to_display( $date, $use_utc );
		}
		$from_date = Dates::get_current_system_date( $format );

		return Dates::get_next_payment_date( $this->get_meta( 'billing_frequency' ), Dates::get_billing_interval_string( $this->get_meta( 'billing_frequency' ) ), $this->get_meta( 'free_trial' ), $from_date, $format, $use_utc );
	}

	public function get_next_order_date() {

		/**
		 * End date not exeed to subscription end date
		 */
		$end_date = $this->get_end_date();

		$current_date = Dates::get_current_system_obj();
		if ( ! empty( $end_date ) ) {
			$end_date_obj          = Dates::convert_to_date_obj( $end_date );
			$next_payment_date_obj = Dates::convert_to_date_obj( $this->next_payment_date );
			if ( $end_date_obj->getTimestamp() < $current_date->getTimestamp() || $end_date_obj->getTimestamp() < $next_payment_date_obj->getTimestamp() ) {
				return '';
			}
		}
		return $this->get_next_payment_date();
	}
	public function get_next_payment_date_only() {
		return $this->next_payment_date;
	}

	public function get_last_payment_date() {
		return $this->last_payment_date;
	}

	public function get_retry_date() {
		return $this->retry_date;
	}

	public function get_search_str() {
		return $this->search_str;
	}

	public function set_search_str( $data ) {
		$this->search_str = $data;
	}

	public function get_retry_date_utc() {
		return $this->retry_date_utc;
	}

	public function set_retry_date( $date ) {
		$this->retry_date = $date;
	}

	public function set_retry_date_utc( $date ) {
		$this->retry_date_utc = $date;
	}

	public function set_last_payment_date( $value ) {
		$this->last_payment_date = $value;
	}

	public function get_retry_count() {
		return $this->meta_data['retry_count'] ?? 0;
	}

	public function is_upgarded_subscription() {
		return isset( $this->meta_data['upgraded'] ) && (int) $this->meta_data['upgraded'] === 1;
	}

	public function get_renewal_count() {
		return $this->meta_data['renewal_count'] ?? 0;
	}

	public function set_renewal_count( $value ) {
		return $this->meta_data['renewal_count'] = absint( $value );
	}

	public function set_retry_count( $value ) {
		return $this->meta_data['retry_count'] = absint( $value );
	}

	public function set_upgarded( $value ) {
		return $this->meta_data['upgraded'] = absint( $value );
	}

	/**
	 * Subscription items
	 *
	 * @return array
	 */
	public function get_items() {
		return $this->items;
	}

	public function set_items( $value ) {
		$this->items = $value;
	}

	public function get_end_date() {

		if ( ! is_null( $this->end_date ) && $this->end_date_utc !== '0000-00-00 00:00:00' ) {
			return $this->end_date;
		}

		return '';
	}

	public function get_start_date( $value ) {
	}

	public function get_end_date_utc() {
		return $this->end_date_utc;
	}

	public function get_end_date_utc_object() {
		$end_date = $this->get_end_date_utc();  // Get the end date in GMT

		return new \DateTime( $end_date, new \DateTimeZone( 'UTC' ) );
	}

	public function subscription_items( $subscription_items ) {
		$this->subscription_items = $subscription_items;
	}


	public function get_subscription_items( $type = '' ) {

		if ( empty( $this->subscription_items ) ) {
			return array();
		}
		if ( ! empty( $type ) ) {

			return array_filter(
				$this->subscription_items,
				function ( $item ) use ( $type ) {
					return ( isset( $item['item_type'] ) && (int) $item['item_type'] === $type );
				}
			);
		}

		return $this->subscription_items;
	}


	public function set( $property, $value ) {
		$this->meta_data[ $property ] = $value;
	}

	public function update_parent_order_id( $value ) {
		$this->parent_order_id            = $value;
		$this->changes['parent_order_id'] = $value;
	}

	public function update_gateway( $value ) {
		$this->gateway            = $value;
		$this->changes['gateway'] = $value;
	}


	public function update_user_id( $value ) {
		$this->user_id            = $value;
		$this->changes['user_id'] = $value;
	}


	public function update_plan_id( $value ) {
		$this->plan_id            = $value;
		$this->changes['plan_id'] = $value;
	}

	public function update_plan_type( $value ) {
		$this->plan_type            = $value;
		$this->changes['plan_type'] = $value;
	}

	public function update_currency( $value ) {
		$this->currency            = $value;
		$this->changes['currency'] = $value;
	}

	public function update_totals( $value ) {
		$this->totals                 = $value;
		$this->changes['totals']      = $value;
		$this->changes['base_totals'] = $value;

		/** Save base value */
		if ( class_exists( 'Sublium_WCS\compatibilities\Compatibility' ) ) {
			$this->changes['base_totals'] = \Sublium_WCS\compatibilities\Compatibility::get_fixed_currency_price_reverse( $value, $this->currency );
		}
	}


	public function get_downpayment() {
		return $this->meta_data['downpayment'] ?? 0;
	}

	public function update_downpayment( $value ) {
		$this->downpayment            = $value;
		$this->changes['downpayment'] = $value;
	}

	public function update_fee( $value ) {
		$this->fee            = $value;
		$this->changes['fee'] = $value;
	}

	public function update_trial( $value ) {
		$this->trial            = $value;
		$this->changes['trial'] = $value;
	}

	public function update_discount( $value ) {
		$this->discount            = $value;
		$this->changes['discount'] = $value;
	}

	public function update_last_payment_date( $date ) {
		$this->last_payment_date            = $date;
		$this->changes['last_payment_date'] = $date;
	}

	public function update_items( $value ) {
		$this->items            = $value;
		$this->changes['items'] = $value;
	}

	public function reset_retry_count() {
		$this->meta_data['retry_count'] = 0;
		$this->changes['retry_count']   = 0;
	}


	public function set_plan_data( $value ) {
		if ( empty( $value ) ) {
			$this->get_plan( true );
			return;
		}
		$this->plan                   = null;
		$this->meta_data['plan_data'] = $value;
		$this->get_plan( true );
	}
	public function get_plan( $force = false ) {
		if ( $this->plan && false === $force ) {
			return $this->plan;
		}

		$plan_data = $this->meta_data['plan_data'] ?? array();

		// plan data not available in Subscription Meta.
		if ( empty( $plan_data ) ) {
			$this->plan = PlansController::get_plan_by_id( $this->plan_id );

			return $this->plan;
		}
		$plan_type = $plan_data['type'] ?? $this->plan_type;

		$plan_class = PlansController::get_plan_class( $plan_type );
		if ( $plan_class ) {
			$plan_data['subscription_id'] = $this->get_id();
			$this->plan                   = new $plan_class( 0, $plan_data );
		}

		return $this->plan;
	}


	public function increment_renewal_count() {
		$this->update_renewal_count( (int) $this->get_renewal_count() + 1 );
	}

	/**
	 * Returns the renewal orders array for the subscription
	 *
	 * @return mixed
	 */
	public function get_renewal_orders() {
		return $this->meta_data['renewal_orders'] ?? array();
	}

	/**
	 * Set the renewal orders array for the subscription in meta data
	 *
	 * @param $order_id
	 */
	public function set_renewal_orders( $order_id ) {
		if ( (int) ( $order_id ) === 0 ) {
			return;
		}
		$renewal_orders = $this->get_renewal_orders();
		if ( empty( $renewal_orders ) ) {
			$renewal_orders = array( $order_id );
		} elseif ( $renewal_orders && ! in_array( (int) ( $order_id ), $renewal_orders, true ) ) {
			$renewal_orders[] = $order_id;
		}
		$this->meta_data['renewal_orders'] = $renewal_orders;
		$this->changes['renewal_orders']   = $renewal_orders;
	}

	public function update_renewal_count( $value ) {
		$this->meta_data['renewal_count'] = absint( $value );
		$this->changes['renewal_count']   = $value;
	}

	public function get_meta( $prop, $context = 'view' ) {
		$value = '';
		if ( 'view' === $context ) {
			$value = isset( $this->meta_data[ $prop ] ) ? $this->meta_data[ $prop ] : null;
			$value = apply_filters( 'sublium_wcs_subscriptions_' . $prop, $value, $this );
		}

		return $value;
	}

	public function delete_meta( $prop ) {
		unset( $this->meta_data[ $prop ] );
		$this->changes[ $prop ] = null;
	}

	public function get_meta_data() {
		return $this->meta_data;
	}

	/**
	 * Get address data (billing or shipping)
	 *
	 * @param string $type 'billing' or 'shipping'
	 *
	 * @return array
	 */
	public function get_address_data( $type = 'billing' ) {
		$meta_key = $type === 'shipping' ? 'shipping_details' : 'billing_details';
		$address  = $this->get_meta( $meta_key );
		if ( empty( $address ) ) {
			return array();
		}
		$new_fields = array();
		foreach ( $address as $key => $value ) {
			$new_fields[ $type . '_' . $key ] = $value;
		}

		return $new_fields;
	}

	public function get_billing_address() {
		$billing_address = $this->get_meta( 'billing_details' );
		if ( empty( $billing_address ) ) {
			return '';
		}

		unset( $billing_address['first_name'], $billing_address['last_name'], $billing_address['company'] );

		return WC()->countries->get_formatted_address( $billing_address );
	}

	public function get_shipping_address() {
		$billing_address = $this->get_meta( 'shipping_details' );
		if ( empty( $billing_address ) ) {
			return '';
		}

		return WC()->countries->get_formatted_address( $billing_address );
	}

	public function is_active() {
		return in_array(
			$this->get_status(),
			array(
				self::STATUSES['ACTIVE'],
				self::STATUSES['TRIALING'],
			),
			true
		);
	}

	public function is_completed() {
		return $this->get_status() === self::STATUSES['COMPLETED'];
	}

	public function get_status() {
		return absint( $this->status );
	}

	public function set_status( $value ) {
		$this->status            = $value;
		$this->changes['status'] = $value;
	}

	public function get_formatted_order_total( $context_view = '' ) {
		if ( $context_view === 'only_price' ) {
			return wc_price( $this->totals, array( 'currency' => $this->currency ) );
		}

		return wc_price( $this->totals ) . ' ' . $this->currency;
	}

	/**
	 * Update subscription status
	 *
	 * @param $new_status
	 * @param $data
	 *
	 * @return bool
	 */
	public function update_status( $new_status, $data = array() ) {
		$current_status = $this->get_status();
		if ( $current_status === $new_status || ! $this->is_valid_status( $new_status ) ) {
			return false;
		}

		try {
			$current_time = Dates::get_current_system_date();

			// Check if we should set trial status instead of active
			if ( $new_status === self::STATUSES['ACTIVE'] ) {
				$trial_days = absint( $this->get_meta( 'free_trial' ) );
				// If trial period exists, check if current date is within trial period
				if ( $trial_days > 0 ) {
					$created_date      = $this->get_created_at_utc();
					$next_payment_date = $this->get_next_payment_date_utc();
					$current_date      = Dates::get_current_system_date();

					// Convert dates to timestamps for comparison
					$created_timestamp   = strtotime( $created_date );
					$current_timestamp   = strtotime( $current_date );
					$trial_end_timestamp = strtotime( $created_date . ' + ' . $trial_days . ' days' );
					if ( $current_timestamp >= $created_timestamp && $current_timestamp < $trial_end_timestamp ) {
						$new_status = self::STATUSES['TRIALING'];
					}
				}
			}

			// Add to changes array directly
			$this->changes['status']            = $new_status;
			$this->changes['status_updated_at'] = $current_time;

			// Update properties
			$this->status            = $new_status;
			$this->status_updated_at = $current_time;
			$this->save();

			/**
			 * Fire action for the status change
			 */
			$new_status_nice_name     = $this->get_status_nice_name( $new_status );
			$current_status_nice_name = $this->get_status_nice_name( $current_status );

			// Log activity after status update
			$desc = __( 'Subscription Status Updated', 'sublium-subscriptions-for-woocommerce' );

			if ( ! empty( $data['desc'] ) ) {
				$desc = $data['desc'];
			}

			SubscriptionHelper::create_activity(
				$this->id,
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['STATUS'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['MODIFIED'],
					'new_value'   => $new_status,
					'old_value'   => $current_status,
					'user_type'   => isset( $data['user_type'] ) && array_key_exists( (int) ( $data['user_type'] ), self::get_default_user_types() ) ? $data['user_type'] : 0,
				),
				$desc
			);

			do_action( "sublium_wcs_subscription_status_updated_{$new_status_nice_name}", $this );
			do_action( 'sublium_wcs_subscription_status_updated', $this, $new_status, $current_status );
			do_action( 'sublium_wcs_subscription_status_updated_from_' . $current_status_nice_name . '_to_' . $new_status_nice_name, $current_status, $new_status, $this );

			return true;
		} catch ( \Exception | \Error $e ) {
			SubscriptionHelper::create_activity(
				$this->id,
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['STATUS'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['MODIFIED'],
					'new_value'   => $e->getMessage(),
					'old_value'   => null,
					'status'      => 2,
					'user_type'   => $this->get_user_id() ? 2 : 1,
				),
				__( 'Subscription Update Status Failed', 'sublium-subscriptions-for-woocommerce' )
			);
			Logger::log( $e->getMessage(), 'error' );

			return false;
		}
	}

	public function get_status_nice_name( $status ) {
		$statuses = self::STATUSES;
		$key      = array_search( $status, $statuses, true );
		if ( $key === false ) {
			throw new \Exception( 'Invalid status' );
		}

		return strtolower( $key );
	}

	public function is_valid_status( $status ) {
		return in_array( $status, array_values( self::STATUSES ), true );
	}

	/**
	 * Get the number of days left in the trial period.
	 *
	 * @return int Number of days left in trial, 0 if trial has ended or there's no trial.
	 */
	public function get_trial_days_left() {
		$trial_days = (int) $this->get_trial(); // Retrieve the trial duration
		if ( $trial_days <= 0 ) {
			return 0; // No trial period or invalid input
		}

		$format = 'Y-m-d H:i:s';

		// Use the date paid as the trial start date
		$date_paid = $this->get_meta( 'date_paid' ); // Ensure this returns the correct payment date in the expected format

		if ( empty( $date_paid ) ) {
			$date_paid = $this->get_created_at();
		}

		$trial_end_timestamp = strtotime( $date_paid . " +{$trial_days} days" );

		$current_date      = Dates::get_current_system_date( $format ); // Retrieve the current system date
		$current_timestamp = strtotime( $current_date );

		$days_left = max( 0, ceil( ( $trial_end_timestamp - $current_timestamp ) / ( 60 * 60 * 24 ) ) );

		return (int) $days_left;
	}

	/**
	 * @return float
	 */
	public function get_signup_fee() {
		return isset( $this->meta_data['signup_fee'] ) ? $this->meta_data['signup_fee'] : 0;
	}

	public function get_subscription_status_display( $status = '' ) {

		if ( empty( $status ) ) {
			$status = $this->status;
		}

		$statuses = self::get_default_status();

		// For customers in my-account area, show 'Cancelled' instead of 'Pending Cancellation'
		if ( $status == self::STATUSES['PENDING_CANCEL'] && SubscriptionHelper::is_customer_context() ) {
			return $statuses[ self::STATUSES['CANCELLED'] ];
		}

		return $statuses[ $status ] ?? \__( 'Unknown', 'sublium-subscriptions-for-woocommerce' );
	}

	public function get_active_status() {
		return array(
			self::STATUSES['ACTIVE'],
			self::STATUSES['TRIALING'],
		);
	}

	public function pause( $user = false ) {

		if ( ! $this->is_active() || ! $this->can_pause( $user ) ) {  // phpcs:ignore Generic.PHP.Syntax.PHPSyntax

			throw new \Exception( 'Subscription cannot be paused because its not allowed to be paused by allow_pause_subscription ' );
		}
		$this->update_status(
			self::STATUSES['PAUSED'],
			array(
				'user_type' => $user,
				'desc'      => __( 'Subscription paused', 'sublium-subscriptions-for-woocommerce' ),
			)
		);
		$this->save();

		return true;
	}

	public function resume( $user = false ) {
		if ( ! $this->can_resume( $user ) || ( $this->get_status() !== self::STATUSES['PAUSED'] ) ) {
			throw new \Exception( 'Subscription cannot be resume because its not paused.' );

		}
		$this->update_status(
			self::STATUSES['ACTIVE'],
			array(
				'user_type' => $user,
				'desc'      => __( 'Subscription resumed', 'sublium-subscriptions-for-woocommerce' ),
			)
		);
		$this->calculate_next_payment_date();
		$this->save();

		return true;
	}

	public function cancel( $user = false ) {

		if ( ! $this->can_cancel( $user ) ) {
			throw new \Exception( 'Unable cancel your subscription.' );

		}

		$next_payment_date = $this->get_next_payment_date_utc();
		$user_type         = self::get_default_user_types();

		$data = array(
			'user_type' => $user,
			'desc'      => __( 'Subscription Cancel By ', 'sublium-subscriptions-for-woocommerce' ) . ( isset( $user_type[ $user ] ) ? $user_type[ $user ] : __( 'Other', 'sublium-subscriptions-for-woocommerce' ) ),
		);

		if ( $this->get_status() !== self::STATUSES['PENDING_CANCEL'] && $next_payment_date && $next_payment_date > Dates::get_current_system_date() ) {
			$updated = $this->update_status( self::STATUSES['PENDING_CANCEL'], $data );
		} else {
			$updated = $this->update_status( self::STATUSES['CANCELLED'], $data );
		}

		if ( ! $updated ) {
			return false;
		}

		do_action(
			'sublium_wcs_send_notification',
			array( 'subscriptioncancelled', 'subscriptioncancelledadmin' ),
			array(
				'subscription' => $this,
			)
		);

		$this->save();

		return true;
	}

	/**
	 * Restart subscription
	 *
	 * @return bool
	 */
	public function restart( $user = false ) {
		if ( ! $this->can_reactivate( $user ) || in_array(
			$this->get_status(),
			array(
				self::STATUSES['ACTIVE'],
				self::STATUSES['PENDING'],
				self::STATUSES['TRIALING'],
			),
			true
		) ) {
			throw new \Exception( 'Subscription cannot be Restart your subscription.' );
		}

		// @todo Implement payment validation here

		$this->update_status(
			self::STATUSES['ACTIVE'],
			array(
				'user_type' => $user,
				'desc'      => __( 'Subscription restarted', 'sublium-subscriptions-for-woocommerce' ),
			)
		);
		// If next payment date is in the past, calculate the next payment date otherwise leave it as is
		$next_payment_date = $this->get_next_payment_date_utc();
		if ( $next_payment_date && $next_payment_date < Dates::get_current_system_date() ) {
			$this->calculate_next_payment_date();
		}

		$this->save();

		return true;
	}

	/**
	 * Skip payment
	 *
	 * @param int $user_type
	 *
	 * @return bool
	 */
	public function skip_payment( $user_type = 0 ) {
		if ( $this->get_status() !== self::STATUSES['ACTIVE'] || ! ( $this->can_skip_order( $user_type ) ) ) {
			throw new \Exception( 'Cannot Skip Payment for your subscription.' );

		}

		$old_date = $this->get_next_payment_date_utc();
		$this->calculate_next_payment_date( true ); // Skip to next cycle
		$new_date = $this->get_next_payment_date_utc();
		SubscriptionHelper::create_activity(
			$this->id,
			array(
				'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['NEXT_PAYMENT_DATE'],
				'action'      => SubscriptionHelper::ACTIVITY_ACTION['SKIPPED'],
				'new_value'   => $new_date,
				'old_value'   => $old_date,
				'user_type'   => $user_type,
			),
			// translators: %1$s: old date, %2$s: new date.
			sprintf( __( 'Payment skipped. Next payment date changed from %1$s to %2$s', 'sublium-subscriptions-for-woocommerce' ), $old_date, $new_date )
		);

		$this->increment_renewal_count();
		$this->save();

		return true;
	}

	public function skip_delivery() {
		// Implement skip delivery logic here
		// This might involve updating a delivery date or skipping a specific shipment
		// Don't forget to log the activity
		return false;
	}


	public function calculate_next_payment_date( $skip = false, $calculate_only = false ) {
		$billing_frequency         = $this->get_meta( 'billing_frequency' );
		$billing_interval          = Dates::get_billing_interval_string( $this->get_meta( 'billing_interval' ) );
		$current_next_payment_date = $this->get_next_payment_date_utc();
		if ( $skip ) {
			// If skipping, use the current next payment date as the starting point
			$from_date = $current_next_payment_date;
		} else {
			// If resuming, use the current UTC date as the starting point
			$from_date = Dates::get_current_system_date();
		}

		$new_next_payment_date = Dates::get_next_payment_date_utc( $billing_frequency, $billing_interval, 0, $from_date );

		if ( $calculate_only ) {
			return $new_next_payment_date;
		}

		$this->set_next_payment_date( $new_next_payment_date );
	}


	public function set_next_payment_date( $date_utc ) {
		$this->next_payment_date_utc = $date_utc;
		$this->next_payment_date     = Dates::utc_to_system( $date_utc );
		$this->update( 'next_payment_date_utc', $this->next_payment_date_utc );
		$this->update( 'next_payment_date', $this->next_payment_date );
	}

	public function delete() {
		if ( $this->id > 0 ) {
			// Delete subscription on Gateway
			$gateway_instance = $this->get_gateway_instance();
			if ( $gateway_instance !== null ) {
				$gateway_instance->delete_subscription( $this );
			} else {
				Logger::log( sprintf( 'Gateway instance not found for subscription ID %d with gateway %s', $this->id, $this->gateway ), 'warning' );
			}
			// Delete main subscription data
			$this->subscriptions_db->delete( $this->id );

			do_action( 'sublium_wcs_subscription_deleted', $this );

			// Delete associated meta data
			$this->subscription_meta_db->delete_by_condition( array( 'subscription_id' => $this->id ) );
			// Delete associated items
			$this->subscription_items_db->delete_by_condition( array( 'subscription_id' => $this->id ) );

			// Delete Activity
			$db = new SubscriptionActivityDB();
			$db->delete_by_condition( array( 'subscription_id' => $this->id ) );

			$this->id = 0;

			return true;
		}

		return false;
	}

	public function delete_items() {
		$items = $this->get_subscription_items();
		foreach ( $items as $item ) {
			$this->delete_item( $item['id'] );
		}
	}

	public function calculate_items_totals() {
		$items    = $this->get_subscription_items();
		$tax      = 0;
		$subtotal = 0;
		$shipping = 0;
		$discount = 0;
		$fee      = 0;
		foreach ( $items as $item ) {
			// Safely get item data with defaults
			$item_type = absint( isset( $item['item_type'] ) ? $item['item_type'] : 0 );
			$item_data = isset( $item['item_data'] ) ? $item['item_data'] : array();
			if ( $item_type === 1 ) {// Line Item
				$subtotal += isset( $item_data['subtotal'] ) ? $item_data['subtotal'] : 0;
			} elseif ( $item_type === 3 ) {// Tax
				$tax += $item_data['amount'];
			} elseif ( $item_type === 2 ) {// Shipping
				$shipping += $item_data['total'];
			} elseif ( $item_type === 4 ) {// fee
				$fee += $item_data['amount'];
			} elseif ( $item_type === 5 ) {// discount
				$discount += $item_data['discount'];
			}
		}

		$total = $subtotal + $tax + $shipping + $fee - $discount;

		$this->subscription_items_totals = array(
			'subtotal' => $subtotal,
			'tax'      => $tax,
			'shipping' => $shipping,
			'discount' => -$discount,
			'fee'      => $fee,
			'total'    => $total,
		);

		return $this->subscription_items_totals;
	}


	public function get_items_totals() {
		return $this->subscription_items_totals;
	}


	/*** Date methods *****************************************************/

	/**
	 * Get the MySQL formatted date for a specific piece of the subscriptions schedule
	 *
	 * @param string $date_type 'date_created', 'trial_end', 'next_payment', 'last_order_date_created' or 'end'
	 * @param string $timezone The timezone of the $datetime param, either 'gmt' or 'site'. Default 'gmt'.
	 */
	public function get_date( $date_type, $timezone = 'gmt' ) {

		if ( empty( $date_type ) ) {
			$date = 0;
		} else {
			switch ( $date_type ) {
				case 'date_created':
					$date = $this->get_created_at();
					break;
				case 'date_modified':
					$date = $this->get_updated_at();
					break;
				case 'date_paid':
					$date = $this->get_meta( 'date_paid' );
					break;
				case 'date_completed':
					$date = $this->get_meta( 'date_completed' );
					break;

				case 'trial_end':
					$date = $this->get_trial_end_date();
					break;

			}

			if ( is_null( $date ) ) {
				$date = 0;
			}
		}

		if ( is_a( $date, 'DateTime' ) ) {
			// Don't change the original date object's timezone as this may affect the prop stored on the subscription
			$date = clone $date;

			// WC's return values use site timezone by default
			if ( 'gmt' === strtolower( $timezone ) ) {
				$date->setTimezone( new \DateTimeZone( 'UTC' ) );
			}

			$date = $date->date( 'Y-m-d H:i:s' );
		}

		return apply_filters( 'sublium_wcs_subscriptions_get' . $date_type . '_date', $date, $this, $timezone );
	}


	public function get_trial_end_date( $format = 'Y-m-d H:i:s' ) {

		$trial_days = $this->get_trial();
		if ( $trial_days <= 0 ) {
			return 0; // No trial period
		}

		return gmdate( $format, strtotime( "+{$trial_days} days" ) );
	}


	public function get_gateway() {
		return $this->gateway;
	}

	public function get_plan_data() {
		return array(
			'type'      => $this->get_plan()->get_type(),
			'frequency' => $this->get_plan()->get_billing_frequency(),
			'interval'  => $this->get_plan()->get_billing_interval(),
		);
	}

	public function get_price( $price, $currency = null ) {
		if ( is_null( $currency ) ) {
			$currency = $this->get_currency();
		}

		return wc_price( $price, array( 'currency' => $currency ) );
	}

	/**
	 * @return \Sublium_WCS\Includes\Abstracts\Payment_Gateway|\Sublium_WCS\Includes\Abstracts\Payment_Gateway
	 */
	public function get_gateway_instance() {
		return Gateways::get_instance()->get_gateway( $this->gateway );
	}

	public function can_early_renew( $user_type = 0 ) {
		try {

			$end_date     = $this->get_end_date();
			$next_payment = $this->get_next_payment_date_only();

			if ( ! empty( $end_date ) && $next_payment >= $end_date ) {
				return false;
			}

			return $this->is_active() && $this->get_status() !== self::STATUSES['TRIALING'] && SubscriptionHelper::customer_can_order_now( $this->get_plan_type(), $user_type ) && $this->get_gateway_instance()->support_early_renewal( $this );
		} catch ( \Error | \Exception $error ) {
			Logger::log( $error->getMessage(), 'error' );

			return false;
		}
	}

	/**
	 * Check if this gateway can pause subscriptions
	 *
	 * Determines whether the gateway supports pausing subscriptions.
	 * This is used to conditionally display pause options in the UI.
	 *
	 * @return bool Whether pausing is supported
	 * @since 1.0.0
	 */
	public function can_pause( $user_type = false ) {
		try {
			return ! SubscriptionHelper::subscription_is_in_cancelled_state( $this->get_status() ) && SubscriptionHelper::customer_can_pause_subscriptions( $this->get_plan_type(), $user_type ) && $this->get_gateway_instance()->can_pause();
		} catch ( \Error | \Exception $error ) {
			Logger::log( $error->getMessage(), 'error' );

			return false;
		}
	}

	/**
	 * Check if this gateway can pause subscriptions
	 *
	 * Determines whether the gateway supports pausing subscriptions.
	 * This is used to conditionally display pause options in the UI.
	 *
	 * @return bool Whether pausing is supported
	 * @since 1.0.0
	 */
	public function can_update_address( $user_type = false ) {
		try {
			return ! SubscriptionHelper::subscription_is_in_cancelled_state( $this->get_status() ) && SubscriptionHelper::customer_can_update_address( $user_type );
		} catch ( \Error | \Exception $error ) {
			Logger::log( $error->getMessage(), 'error' );

			return false;
		}
	}

	/**
	 * Check if this gateway can resume paused subscriptions
	 *
	 * Determines whether the gateway supports resuming paused subscriptions.
	 * This is used to conditionally display resume options in the UI.
	 *
	 * @return bool Whether resuming is supported
	 * @since 1.0.0
	 */
	public function can_resume( $user_type = false ) {
		try {
			return SubscriptionHelper::customer_can_restart_subscriptions( $this->get_plan_type(), $user_type ) && in_array( $this->get_status(), array( self::STATUSES['PAUSED'] ), true ) && $this->get_gateway_instance()->can_resume();
		} catch ( \Error | \Exception $error ) {
			Logger::log( $error->getMessage(), 'error' );

			return false;
		}
	}

	/**
	 * Check if this gateway can cancel subscriptions
	 *
	 * Determines whether the gateway supports cancelling subscriptions.
	 * This is used to conditionally display cancel options in the UI.
	 *
	 * @return bool Whether cancellation is supported
	 * @since 1.0.0
	 */
	public function can_cancel( $user_type = false ) {
		try {
			// Check Cancel Limit
			$cancel_limit = Data::get_cancel_limit();
			if ( false !== $cancel_limit && $cancel_limit > 0 && intval( $this->get_plan_type() ) === 1 ) { // cancel limit only for subscribe & save
				$current_date     = Dates::get_current_system_obj(); // Current system date
				$renewal_date_obj = Dates::convert_to_date_obj( $this->get_next_payment_date() ); // Renewal date

				$date_remaining = $renewal_date_obj->diff( $current_date )->days;

				if ( $date_remaining < $cancel_limit ) {
					return false;
				}
			}
			return ! SubscriptionHelper::subscription_is_in_cancelled_state( $this->get_status() ) && ( ! in_array(
				intval( $this->get_status() ),
				array(
					self::STATUSES['COMPLETED'],
					self::STATUSES['PENDING'],
				)
			) ) && SubscriptionHelper::customer_can_cancel_subscriptions( $this->get_plan_type(), $user_type ) && $this->get_gateway_instance()->can_cancel();
		} catch ( \Error | \Exception $error ) {
			Logger::log( $error->getMessage(), 'error' );

			return false;
		}
	}

	/**
	 * Check if this gateway can reactivate cancelled subscriptions
	 *
	 * Determines whether the gateway supports reactivating cancelled subscriptions.
	 * This is used to conditionally display reactivate options in the UI.
	 *
	 * @return bool Whether reactivation is supported
	 * @since 1.0.0
	 */
	public function can_reactivate( $user_type ) {
		try {
			return SubscriptionHelper::customer_can_restart_subscriptions( $this->get_plan_type(), $user_type ) && $this->get_gateway_instance()->can_reactivate();
		} catch ( \Error | \Exception $error ) {
			Logger::log( $error->getMessage(), 'error' );

			return false;
		}
	}


	/**
	 * Check if this gateway supports upgrading or downgrading subscriptions
	 *
	 * Determines whether the gateway supports changing subscription plans
	 * by upgrading to a higher tier or downgrading to a lower tier.
	 *
	 * @return bool Whether upgrading/downgrading is supported
	 * @since 1.0.0
	 */
	public function support_downgrade_upgrade() {
		try {
			return $this->is_active() && SubscriptionHelper::customer_can_upgrade_subscriptions( $this->get_plan_type() ) && $this->get_gateway_instance()->support_downgrade_upgrade();
		} catch ( \Error | \Exception $error ) {
			Logger::log( $error->getMessage(), 'error' );

			return false;
		}
	}

	/**
	 * Check if this gateway supports updating subscription frequency
	 *
	 * Determines whether the gateway supports changing the billing interval
	 * or period for a subscription (e.g., monthly to yearly).
	 *
	 * @return bool Whether frequency updates are supported
	 * @since 1.0.0
	 */
	public function can_update_frequency() {
		try {
			return SubscriptionHelper::customer_can_change_frequency( $this->get_plan_type() ) && $this->get_gateway_instance()->can_update_frequency();
		} catch ( \Error | \Exception $error ) {
			Logger::log( $error->getMessage(), 'error' );

			return false;
		}
	}

	/**
	 * Check if this gateway supports updating subscription rescheduling
	 *
	 * Determines whether the gateway supports changing the billing interval
	 * or period for a subscription (e.g., monthly to yearly).
	 *
	 * @return bool Whether frequency updates are supported
	 * @since 1.0.0
	 */
	public function can_reschedule_subscription() {
		try {
			return SubscriptionHelper::customer_can_reschedule_subscriptions( $this->get_plan_type() ) && $this->get_gateway_instance()->can_reschedule_payment();
		} catch ( \Error | \Exception $error ) {
			Logger::log( $error->getMessage(), 'error' );

			return false;
		}
	}

	/**
	 * Check if this gateway supports changing the payment method
	 *
	 * Determines whether the gateway supports changing the payment method
	 * for an existing subscription (e.g., switching from one card to another).
	 *
	 * @return bool Whether payment method changes are supported
	 * @since 1.0.0
	 */
	public function can_change_payment_method() {
		$status_check = ! in_array(
			intval( $this->get_status() ),
			array(
				self::STATUSES['PENDING'],
				self::STATUSES['COMPLETED'],
				self::STATUSES['DISPUTED'],
				self::STATUSES['ONHOLD'],
				self::STATUSES['CANCELLED'],
				self::STATUSES['PENDING_CANCEL'],
			)
		);

		if ( ! $status_check ) {
			return false;
		}

		try {
			return $this->get_gateway_instance()->can_change_payment_method( $this );
		} catch ( \Error | \Exception $error ) {
			Logger::log( $error->getMessage(), 'error' );
			return false;
		}
	}

	public function can_skip_order( $user_type = 0 ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		try {

			// Check Skip Limit
			$skip_limit = Data::get_skip_limit();
			if ( false !== $skip_limit && $skip_limit > 0 && intval( $this->get_plan_type() ) === 1 ) {// skip limit only for subscribe and save
				$current_date     = Dates::get_current_system_obj(); // Current system date
				$renewal_date_obj = Dates::convert_to_date_obj( $this->get_next_payment_date() ); // Renewal date

				$date_remaining = $renewal_date_obj->diff( $current_date )->days;

				if ( $date_remaining < $skip_limit ) {
					return false;
				}
			}

			return SubscriptionHelper::customer_can_skip_next( $this->get_plan_type(), $user_type ) && in_array( intval( $this->get_status() ), array( self::STATUSES['ACTIVE'] ) ) && ! $this->is_completed() && $this->get_gateway_instance()->can_skip_order();
		} catch ( \Error | \Exception $error ) {
			Logger::log( $error->getMessage(), 'error' );

			return false;
		}
	}

	public function can_reschedule_payment( $user_type = 0 ) {
		try {
			return SubscriptionHelper::customer_can_reschedule_subscriptions( $this->get_status(), $user_type ) && ! $this->is_completed() && $this->get_gateway_instance()->can_reschedule_payment();
		} catch ( \Error | \Exception $error ) {
			Logger::log( $error->getMessage(), 'error' );

			return false;
		}
	}

	public function can_can_add_item() {
		try {
			return SubscriptionHelper::customer_can_add_products( $this->get_status() ) && ! $this->is_completed() && $this->get_gateway_instance()->can_add_item();
		} catch ( \Error | \Exception $error ) {
			Logger::log( $error->getMessage(), 'error' );

			return false;
		}
	}
}
