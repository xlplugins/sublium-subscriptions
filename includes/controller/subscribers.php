<?php

namespace Sublium_WCS\Includes\Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\compatibilities\Compatibility;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;
use Sublium_WCS\Includes\database\Subscribers as SubscribersDB;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\database\SubscriptionDailySummary;
use Sublium_WCS\Includes\database\SubscriptionActivity as SubscriptionActivityDb;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;
use WP_User;

class Subscribers {
	private $subscribers_db;
	private $subscription_activity;
	private $subscription_daily_summary;
	use Instance;

	public function __construct() {
		$this->subscribers_db             = new SubscribersDB();
		$this->subscription_activity      = new SubscriptionActivityDb();
		$this->subscription_daily_summary = new SubscriptionDailySummary();

		add_action( 'woocommerce_order_status_processing', array( $this, 'update_on_new_order' ), 10, 2 );
		add_action( 'woocommerce_order_status_completed', array( $this, 'update_on_new_order' ), 10, 2 );
		add_action( 'sublium_wcs_checkout_subscription_created', array( $this, 'update_on_subscription_created' ), 10, 3 );
		add_action( 'sublium_wcs_subscription_status_updated', array( $this, 'update_on_subscription_status_change' ), 10, 3 );
		add_action( 'sublium_wcs_subscription_renewal_payment_complete', array( $this, 'update_on_renewal_completed' ), 10, 2 );
		add_action( 'sublium_wcs_subscription_renewal_payment_failed', array( $this, 'update_on_renewal_payment_failed' ), 10, 2 );
		add_action( 'sublium_wcs_subscription_trial_ended', array( $this, 'update_on_subscription_trial_ended' ), 10, 3 );

		add_action( 'sublium_wcs_subscription_installments_completed', array( $this, 'update_on_subscription_installments_completed' ), 10, 2 );
		add_action( 'sublium_wcs_subscription_completed', array( $this, 'update_on_subscription_completed' ), 10, 2 );
		add_action( 'woocommerce_order_fully_refunded', array( $this, 'update_on_order_refunded' ), 10, 2 );
		add_action( 'sublium_wcs_subscription_deleted', array( $this, 'update_on_subscription_deleted' ), 10, 1 );

		// email update in user profile only
		add_action( 'profile_update', array( $this, 'on_user_email_update' ), 10, 2 );
	}

	/**
	 * Update subscriber email when user email is updated
	 *
	 * @param int    $user_id The user ID.
	 * @param object $old_user_data The old user data.
	 */
	public function on_user_email_update( $user_id, $old_user_data ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return;
		}

		$old_email = $old_user_data->user_email;
		$new_email = $user->user_email;

		$subscriber = $this->subscribers_db->get( array( 'email' => $old_email ) );
		if ( ! $subscriber ) {
			return;
		}

		$this->subscribers_db->update_single( $subscriber['id'], array( 'email' => $new_email ), '%s' );
	}

	/**
	 * Get the next renewal date for a subscription.
	 *
	 * @param Subscription $subscription The subscription object.
	 */
	public function update_on_subscription_deleted( $subscription ) {
		$subscriber = $this->get_subscriber( $subscription )['subscriber'];

		if ( empty( $subscriber ) ) {
			return;
		}

		// Handle subscription ID removal
		$subscription_ids = $subscriber['subscriptions'];
		$subscription_ids = array_map( 'intval', $subscription_ids );
		if ( in_array( (int) ( $subscription->get_id() ), $subscription_ids, true ) ) {
			$key = array_search( $subscription->get_id(), $subscription_ids, true );
			unset( $subscription_ids[ $key ] );
		}

		// Get base updates using common utilities with is_deleted flag
		$update_data = $this->prepare_subscriber_update( $subscriber, $subscription, null, true );

		// Add subscription specific data
		$additional_data = array(
			'subscriptions' => ! empty( $subscription_ids ) ? wp_json_encode( array_map( 'strval', array_values( $subscription_ids ) ) ) : '',
		);

		$update_data = array_merge( $update_data, $additional_data );
		$formats     = $this->get_format_specifiers( array_keys( $update_data ) );

		$this->subscribers_db->update_single( $subscriber['id'], $update_data, $formats );
	}

	/**
	 * Update subscriber data when a new order is created.
	 *
	 * @param int       $order_id The order ID.
	 * @param \WC_Order $order The order object.
	 */
	public function update_on_new_order( $order_id, $order ) {
		$order = wc_get_order( $order_id );

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		// Check if order has already been processed
		$is_processed = $order->get_meta( '_is_sublium_order_processed' );
		if ( $is_processed === 'yes' ) {
			return; // Skip if already processed
		}

		$is_sublium_order = $order->get_meta( '_sublium_wcs_subscription_id' );
		if ( ! $is_sublium_order ) {
			return;
		}

		if ( ! $this->is_new_order( $order ) ) {
			return;
		}

		$order_total = $order->get_total();

		/** Added base total to subscriber revenue base data */
		$base_total = $order_total;
		if ( class_exists( 'Sublium_WCS\compatibilities\Compatibility' ) ) {
			$base_total = Compatibility::get_fixed_currency_price_reverse( $order_total, $order->get_currency() );
		}

		// Update daily summary using reusable function
		$this->update_daily_summary_data(
			array(
				'new_orders_count'   => 1,
				'new_orders_revenue' => $base_total,
			),
			array( '%d', '%f' )
		);

		// Mark order as processed
		$order->update_meta_data( '_is_sublium_order_processed', 'yes' );
		$order->save_meta_data();
	}

	/**
	 * Update subscriber data when a new subscription is created.
	 *
	 * @param Subscription $subscription The subscription object.
	 * @param \WC_Order    $order The order object.
	 * @param array        $cart The cart data.
	 */
	public function update_on_subscription_created( $subscription, $order, $cart ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$subscriber_data = $this->get_subscriber( $subscription );
		$subscriber      = $subscriber_data['subscriber'];

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$this->update_daily_summary_data(
			array(
				'new_subscriptions_count' => 1,
				'new_subscriptions_mrr'   => $this->get_subscriptions_mrr( $subscription ),
				'new_subscriptions_arr'   => $this->get_subscriptions_arr( $subscription ),
			),
			array( '%d', '%f', '%f' )
		);

		$item_totals = $this->calculate_subscription_item_totals( $order, $subscription );
		$order_total = $item_totals['total'] ?? 0;
		$base_total  = $item_totals['base_total'] ?? 0;

		$data = array(
			'user_id'                      => $subscriber_data['user_id'],
			'email'                        => $subscriber_data['email'],
			'joined_date'                  => current_time( 'mysql' ),
			'last_order_date'              => current_time( 'mysql' ),
			'next_renewal_date'            => $this->next_renewal_date( $subscription ),
			'status'                       => 0,
			'active_count'                 => ! empty( $subscriber['active_count'] ) ? $subscriber['active_count'] : 0,
			'inactive_count'               => $subscriber['inactive_count'] ?? 0,
			'revenue'                      => $order_total,
			'revenue_base'                 => $base_total,
			'purchased_products'           => array_unique( $this->get_subscription_product_ids( $subscription ), SORT_REGULAR ),
			'active_subscription_products' => array_unique( $this->get_active_subscription_product_ids( $subscription ), SORT_REGULAR ),
			'subscriptions'                => array( $subscription->get_id() ),
		);

		if ( ! $subscriber ) {
			// Update subscriber new count using reusable function
			$this->update_daily_summary_data( array( 'subscriber_new_count' => 1 ), array( '%d' ) );
			$this->subscribers_db->create( $data );
		} else {
			$this->update_existing_subscriber( $subscription, $order );
		}
	}

	/**
	 * Update subscriber data when the subscription status changes.
	 *
	 * @param int          $old_status The old subscription status.
	 * @param int          $new_status The new subscription status.
	 * @param Subscription $subscription The subscription object.
	 **/
	public function update_on_subscription_status_change( $subscription, $new_status, $old_status ) {
		$subscriber = $this->get_subscriber( $subscription )['subscriber'];

		if ( ! $subscriber ) {
			return;
		}

		$renewal_orders = $subscription->get_renewal_orders();
		if ( ! empty( $renewal_orders ) && is_array( $renewal_orders ) ) {
			$order_id = end( $renewal_orders );
		} else {
			$order_id = $subscription->get_parent_order_id();
		}
		$order = wc_get_order( $order_id );

		$this->update_daily_summary_subscriber_data( $new_status, $old_status, $subscriber, $subscription );

		$update_data           = $this->prepare_subscriber_update( $subscriber, $subscription, $order );
		$is_trial              = ( $old_status === Subscription::STATUSES['TRIALING'] && $new_status === Subscription::STATUSES['ACTIVE'] ) || $new_status === Subscription::STATUSES['TRIALING'];
		$is_initial_activation = ( $old_status === Subscription::STATUSES['PENDING'] && $new_status === Subscription::STATUSES['ACTIVE'] );

		if ( $is_trial || $is_initial_activation ) {
			$revenue_data = $this->update_revenue( $subscriber, $subscription, $order );
			$update_data  = array_merge( $update_data, $revenue_data );
		}

		if ( ! in_array( $subscription->get_status(), Subscription::STATUS_ACTIVE, true ) ) {
			$update_data['active_subscription_products'] = $this->update_active_products( $subscriber, $subscription, false );
		}

		$formats = $this->get_format_specifiers( array_keys( $update_data ) );

		$this->subscribers_db->update_single( $subscriber['id'], $update_data, $formats );

		// Check if the subscriber was active and is now in a churned state
		if ( (int) $subscriber['status'] === 0 && in_array(
			$new_status,
			array(
				Subscription::STATUSES['PAUSED'],
				Subscription::STATUSES['CANCELLED'],
				Subscription::STATUSES['PENDING_CANCEL'],
				Subscription::STATUSES['UNPAID'],
			)
		) ) {
			$this->update_daily_summary_data( array( 'subscriber_churned_count' => 1 ), array( '%d' ) );
		}
	}

	/**
	 * Update subscriber data when a subscription renewal is completed.
	 *
	 * @param Subscription $subscription The subscription object.
	 * @param \WC_Order    $order The order object.
	 */
	public function update_on_renewal_completed( $subscription, $order ) {
		$subscriber = $this->get_subscriber( $subscription )['subscriber'];

		if ( ! $subscriber ) {
			return;
		}

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$is_renewal = $order->get_meta( '_sublium_subscription_renewal' ) === 'yes';
		if ( $is_renewal ) {
			$order_total = $order->get_total();
			$base_total  = $order_total;
			if ( class_exists( 'Sublium_WCS\compatibilities\Compatibility' ) ) {
				$base_total = Compatibility::get_fixed_currency_price_reverse( $order_total, $order->get_currency() );
			}

			$daily_update_data = array(
				'renewed_count'   => 1,
				'renewed_revenue' => $base_total,
			);

			$formats = array( '%d', '%f' );
			if ( 3 === (int) $subscription->get_plan_type() ) {
				$daily_update_data['installments_count']   = 1;
				$daily_update_data['installments_revenue'] = $base_total;
				$formats                                   = array_merge( $formats, array( '%d', '%f' ) );
			}
			$this->update_daily_summary_data( $daily_update_data, $formats );
		}

		$update_data = $this->prepare_subscriber_update( $subscriber, $subscription, $order, false, true );

		$revenue_data = $this->update_revenue( $subscriber, $subscription, $order );
		$update_data  = array_merge( $update_data, $revenue_data );

		$update_data['last_order_date'] = current_time( 'mysql' );
		$update_data['renewals_count']  = $subscriber['renewals_count'] + 1;

		$formats = $this->get_format_specifiers( array_keys( $update_data ) );

		$this->subscribers_db->update_single( $subscriber['id'], $update_data, $formats );
	}

	/**
	 * Update subscriber data when a subscription renewal payment fails.
	 *
	 * @param Subscription $subscription The subscription object.
	 */
	public function update_on_renewal_payment_failed( $subscription, $order ) {
		$subscriber = $this->get_subscriber( $subscription )['subscriber'];

		if ( ! $subscriber ) {
			return;
		}

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$update_data = $this->prepare_subscriber_update( $subscriber, $subscription, $order, false, true );
		$formats     = $this->get_format_specifiers( array_keys( $update_data ) );

		$this->subscribers_db->update_single( $subscriber['id'], $update_data, $formats );
	}

	/**
	 * Update subscriber data when a subscription trial ends.
	 *
	 * @param bool         $success Whether the subscription trial ended successfully or not.
	 * @param Subscription $subscription The subscription object.
	 * @param \WC_Order    $order The order object.
	 */
	public function update_on_subscription_trial_ended( $success, $subscription, $order ) {
		$subscriber = $this->get_subscriber( $subscription )['subscriber'];

		if ( ! $subscriber ) {
			return;
		}

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		// Use prepare_subscriber_update method with the order and success flag
		$update_data = $this->prepare_subscriber_update( $subscriber, $subscription, $order );

		// Get format specifiers dynamically based on the update data keys
		$formats = $this->get_format_specifiers( array_keys( $update_data ) );

		// Update the subscriber in the database
		$this->subscribers_db->update_single( $subscriber['id'], $update_data, $formats );
	}

	/**
	 * Update subscriber data when a subscription installment plan is completed.
	 *
	 * @param Subscription $subscription subscription object.
	 * @param \WC_Order    $order The order object.
	 */
	public function update_on_subscription_installments_completed( $subscription, $order ) {
		$subscriber = $this->get_subscriber( $subscription )['subscriber'];

		if ( ! $subscriber ) {
			return;
		}

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$update_data = $this->prepare_subscriber_update( $subscriber, $subscription, $order, false, true );

		$order_total = $order->get_total();
		if ( class_exists( 'Sublium_WCS\compatibilities\Compatibility' ) ) {
			$order_base_total = Compatibility::get_fixed_currency_price_reverse( $order_total, $order->get_currency() );
		}

		$revenue_data = array(
			'revenue'      => $subscriber['revenue'] + $order_total,
			'revenue_base' => $subscriber['revenue_base'] + $order_base_total,
		);
		$update_data  = array_merge( $update_data, $revenue_data );

		$update_data['last_order_date'] = current_time( 'mysql' );
		$update_data['renewals_count']  = $subscriber['renewals_count'] + 1;

		$formats = $this->get_format_specifiers( array_keys( $update_data ) );

		$this->subscribers_db->update_single( $subscriber['id'], $update_data, $formats );
	}

	/**
	 * Update subscriber data when an order is fully refunded
	 *
	 * @param int $order_id The order ID that was fully refunded
	 * @param int $refund_id The refund ID
	 */
	public function update_on_order_refunded( $order_id, $refund_id ) {
		$order         = wc_get_order( $order_id );
		$subscriptions = sublium_get_subscriptions_for_order( $order, true );

		if ( ! is_array( $subscriptions ) ) {
			return;
		}

		foreach ( $subscriptions as $subscription ) {
			$subscriber = $this->get_subscriber( $subscription )['subscriber'];
			if ( ! $subscriber ) {
				return;
			}

			$refund       = wc_get_order( $refund_id );
			$refund_total = abs( $refund->get_total() );

			$base_refund_total = $refund_total;
			if ( class_exists( 'Sublium_WCS\compatibilities\Compatibility' ) ) {
				$base_refund_total = Compatibility::get_fixed_currency_price_reverse( $refund_total, $order->get_currency() );
			}
			$this->update_daily_summary_data(
				array(
					'refund_count'   => 1,
					'refund_revenue' => $base_refund_total,
				),
				array( '%d', '%f' )
			);

			if ( ! $order instanceof \WC_Order ) {
				return;
			}

			$update_data = $this->prepare_subscriber_update( $subscriber, $subscription, $order, true );
			$base_total  = $base_refund_total;

			$update_data['revenue']      = $subscriber['revenue'] - $refund_total;
			$update_data['revenue_base'] = $subscriber['revenue_base'] - $base_total;

			$update_data['active_subscription_products'] = $this->update_active_products( $subscriber, $subscription, false );

			$formats = $this->get_format_specifiers( array_keys( $update_data ) );

			$this->subscribers_db->update_single( $subscriber['id'], $update_data, $formats );
		}
	}

	/**
	 * Update subscriber data when a subscription is completed.
	 *
	 * @param Subscription $subscription The subscription object.
	 * @param \WC_Order    $order The order object.
	 */
	public function update_on_subscription_completed( $subscription, $order ) {
		$subscriber = $this->get_subscriber( $subscription )['subscriber'];

		if ( ! $subscriber ) {
			return;
		}
		$order_total = $base_total = 0;
		if ( $order instanceof \WC_Order ) {
			$order_total = $order->get_total();
			/** Added  base total to subscriber revenue base data */
			$base_total = $order_total;
			if ( class_exists( 'Sublium_WCS\compatibilities\Compatibility' ) ) {
				$base_total = Compatibility::get_fixed_currency_price_reverse( $order_total, $order->get_currency() );
			}
		}

		$active_count                    = $subscriber['active_count'] - 1;
		$active_subscription_product_ids = $this->update_active_products( $subscriber, $subscription, false );

		$update_data = array(
			'status'                       => $active_count > 0 ? 1 : 0,
			'active_count'                 => $active_count,
			'inactive_count'               => $subscriber['inactive_count'] + 1,
			'last_order_date'              => current_time( 'mysql' ),
			'revenue'                      => $subscriber['revenue'] ? $subscriber['revenue'] + $order_total : $order_total,
			'revenue_base'                 => $subscriber['revenue_base'] ? $subscriber['revenue_base'] + $base_total : $base_total,
			'active_subscription_products' => $active_subscription_product_ids,
			'next_renewal_date'            => $this->next_renewal_date( $subscription ),
		);

		$this->subscribers_db->update_single( $subscriber['id'], $update_data, array( '%d', '%d', '%d', '%s', '%f', '%f', '%s', '%s' ) );
	}

	/**
	 * Update an existing subscriber's data.
	 *
	 * @param int          $user_id The user ID of the subscriber.
	 * @param array        $data The new subscriber data.
	 * @param Subscription $subscription The subscription object.
	 */
	private function update_existing_subscriber( $subscription, $order ) {
		$subscriber = $this->get_subscriber( $subscription )['subscriber'];

		// Handle subscriptions array
		$subscriptions   = $subscriber['subscriptions'] ?? array();
		$subscriptions[] = $subscription->get_id();

		// Get base update data using prepare_subscriber_update
		$update_data = $this->prepare_subscriber_update( $subscriber, $subscription, $order );

		// Add additional data specific to existing subscriber update
		$additional_data = array(
			'last_order_date'    => current_time( 'mysql' ),
			'subscriptions'      => wp_json_encode( array_map( 'strval', $subscriptions ) ),
			'purchased_products' => wp_json_encode( array_map( 'strval', array_unique( array_merge( $subscriber['purchased_products'], $this->get_subscription_product_ids( $subscription ) ), SORT_REGULAR ) ) ),
		);

		// Merge all data
		$update_data = array_merge( $update_data, $additional_data );
		$formats     = $this->get_format_specifiers( array_keys( $update_data ) );

		return $this->subscribers_db->update_single( $subscriber['id'], $update_data, $formats );
	}

	/**
	 * Get subscriber data from subscription.
	 *
	 * @param Subscription $subscription The subscription object.
	 *
	 * @return array Subscriber data array.
	 */
	private function get_subscriber( $subscription ) {
		$user_id = $subscription->get_user_id();
		$user    = get_userdata( $user_id );
		if ( $user ) {
			$email = $user->user_email;
		} else {
			$billing_details = $subscription->get_meta( 'billing_details' );
			$email           = is_array( $billing_details ) && isset( $billing_details['email'] ) ? $billing_details['email'] : '';
		}
		$subscriber = $user_id > 0 ? $this->subscribers_db->get( array( 'user_id' => $user_id ) ) : $this->subscribers_db->get( array( 'email' => $email ) );

		return array(
			'subscriber' => $subscriber,
			'email'      => $email,
			'user_id'    => $user_id,
		);
	}

	/**
	 * Remove products from active_subscription_products only if they are not associated with other active subscriptions
	 *
	 * @param array $subscriber The subscriber data array
	 *
	 * @return array Updated active_subscription_products array
	 */
	private function remove_active_subscription( $subscriber ) {
		if ( ! $subscriber ) {
			return array();
		}

		$subscription_ids    = $subscriber['subscriptions'] ?? array();
		$all_active_products = array();

		foreach ( $subscription_ids as $sub_id ) {
			$sub = sublium_get_subscription( $sub_id );
			if ( ! $sub ) {
				continue;
			}

			if ( in_array( $sub->get_status(), Subscription::STATUS_ACTIVE, true ) ) {
				$sub_products        = $this->get_subscription_product_ids( $sub );
				$all_active_products = array_merge( $all_active_products, $sub_products );
			}
		}

		return array_values( array_unique( $all_active_products, SORT_REGULAR ) );
	}

	/**
	 * Get the subscription product ids.
	 *
	 * @param Subscription $subscription The subscription object.
	 *
	 * @return array The subscription product ids.
	 */
	private function get_subscription_product_ids( $subscription ) {
		$items        = $subscription->get_subscription_items();
		$products_ids = array();

		foreach ( $items as $item ) {
			if ( isset( $item['item_data']['product_id'] ) ) {
				$products_ids[] = (string) $item['item_data']['product_id'];
			}
		}

		return $products_ids;
	}

	/**
	 * Get the active subscription product ids.
	 *
	 * @param Subscription $subscription The subscription object.
	 *
	 * @return array The subscription product ids.
	 */
	private function get_active_subscription_product_ids( $subscription ) {
		if ( ! in_array( $subscription->get_status(), Subscription::STATUS_ACTIVE, true ) ) {
			return array();
		}

		$items        = $subscription->get_subscription_items();
		$products_ids = array();

		foreach ( $items as $item ) {
			if ( isset( $item['item_data']['product_id'] ) ) {
				$products_ids[] = (string) $item['item_data']['product_id'];
			}
		}

		return $products_ids;
	}


	/**
	 * Return nearest next renewal date from all active subscriptions
	 * Fixed to properly handle multiple subscriptions and installment updates
	 */
	private function next_renewal_date( $subscription ) {
		$subscriber = $this->get_subscriber( $subscription )['subscriber'];

		// If no subscriber data, return the current subscription's date
		if ( ! $subscriber ) {
			return $subscription->get_next_payment_date_only();
		}

		$subscription_ids = $subscriber['subscriptions'] ?? array();

		// If only one subscription, return its date
		if ( count( $subscription_ids ) <= 1 ) {
			return $subscription->get_next_payment_date_only();
		}

		$nearest_date = null;

		foreach ( $subscription_ids as $sub_id ) {
			$sub = sublium_get_subscription( $sub_id );

			// Skip if subscription doesn't exist or isn't active
			if ( ! $sub || ! in_array( $sub->get_status(), Subscription::STATUS_ACTIVE, true ) ) {
				continue;
			}

			$sub_next_date = $sub->get_next_payment_date_only();

			// Skip if no next payment date
			if ( empty( $sub_next_date ) ) {
				continue;
			}

			// Set first valid date as nearest, or compare for earlier date
			if ( is_null( $nearest_date ) || strtotime( $sub_next_date ) < strtotime( $nearest_date ) ) {
				$nearest_date = $sub_next_date;
			}
		}

		return $nearest_date ?? $subscription->get_next_payment_date_only();
	}


	/**
	 * Updates subscriber revenue based on subscription and order data
	 *
	 * @param array       $subscriber The subscriber data array containing revenue information
	 * @param object      $subscription The subscription object
	 * @param object|null $order Optional order object
	 *
	 * @return array Updated revenue data or empty array if no updates needed
	 */
	private function update_revenue( $subscriber, $subscription, $order = null ) {
		if ( ! $order instanceof \WC_Order ) {
			return array();
		}

		// Calculate subscription item totals using common method
		$item_totals = $this->calculate_subscription_item_totals( $order, $subscription );
		// Initialize update data with item totals
		$update_data = array(
			'revenue'      => $subscriber['revenue'] + $item_totals['total'],
			'revenue_base' => $subscriber['revenue_base'] + $item_totals['base_total'],
		);

		return $update_data;
	}

	/**
	 * Updates the active subscription products for a subscriber
	 *
	 * @param array        $subscriber Subscriber data array containing active subscription products
	 * @param Subscription $subscription Subscription data to process
	 * @param bool         $is_active Whether to add (true) or remove (false) products. Defaults to true
	 *
	 * @return string JSON encoded array of active product IDs
	 */
	private function update_active_products( $subscriber, $subscription, $is_active = true ) {
		if ( $is_active ) {
			$active_products = array_merge( $subscriber['active_subscription_products'], $this->get_active_subscription_product_ids( $subscription ) );

			return wp_json_encode( array_map( 'strval', array_unique( $active_products, SORT_REGULAR ) ) );
		}

		return wp_json_encode( array_map( 'strval', $this->remove_active_subscription( $subscriber ) ) );
	}

	private function update_subscription_status( $subscriber, $subscription, $is_deleted = false, $is_renewal = false ) {
		$active_count   = $subscriber['active_count'];
		$inactive_count = $subscriber['inactive_count'];
		$user_id        = $subscriber['user_id'];

		if ( empty( $is_renewal ) ) {
			if ( $is_deleted ) {
				// If subscription was active, decrease active count
				if ( in_array( $subscription->get_id(), $subscriber['subscriptions'] ?? array(), false ) ) {
					if ( $active_count > 0 ) {
						--$active_count;
					}
				}
			} else {
				$is_active = in_array( $subscription->get_status(), Subscription::STATUS_ACTIVE, false );

				if ( in_array( $subscription->get_id(), $subscriber['subscriptions'] ?? array(), false ) ) {
					if ( $is_active ) {
						++$active_count;
						if ( $inactive_count > 0 ) {
							--$inactive_count;
						}
					} else {
						if ( $active_count > 0 ) {
							--$active_count;
						}
						++$inactive_count;
					}
				}
			}
		}

		// update user role based on subscription status
		if ( ! empty( $user_id ) ) {
			$user = get_user_by( 'id', $user_id );
			if ( $user instanceof WP_User ) {
				$preserved_roles = array(
					'administrator',
					'editor',
					'shop_manager',
					'author',
					'super_admin',
				);

				$has_preserved_role = ! empty(
					array_filter(
						$user->roles,
						function ( $role ) use ( $preserved_roles ) {
							return in_array( $role, $preserved_roles, true );
						}
					)
				);

				if ( ! $has_preserved_role ) {
					$default_role = $active_count > 0 ? 'subscriber' : 'customer';
					$user_role    = apply_filters( 'sublium_wcs_user_role_determination', $default_role, $active_count );

					// Set the role
					$user->set_role( $user_role );
				}

				do_action( 'sublium_wcs_user_role_updated', $user );
			}
		}

		return array(
			'active_count'   => $active_count,
			'inactive_count' => $inactive_count,
			'status'         => $active_count > 0 ? 1 : 0,
		);
	}

	/**
	 * Updates subscription status counts and overall status for a subscriber
	 *
	 * @param array                                       $subscriber Subscriber data with active/inactive counts
	 * @param $subscription Subscription object to process
	 * @param bool                                        $is_deleted Whether the subscription is being deleted
	 *
	 * @return array Updated counts and status
	 */
	private function update_renewal_date( $subscriber, $subscription ) {
		// Only update if there are active subscriptions
		if ( $subscriber['active_count'] > 0 ) {
			return $this->next_renewal_date( $subscription );
		}

		return null;
	}

	/**
	 * Prepares complete subscriber update data
	 *
	 * @param array                            $subscriber Subscriber data
	 * @param $subscription Subscription object
	 * @param \WC_Order                        $order Optional order object
	 * @param bool                             $is_deleted Whether subscription is being deleted
	 *
	 * @return array Complete update data for subscriber
	 */
	private function prepare_subscriber_update( $subscriber, $subscription, $order = null, $is_deleted = false, $is_renewal = false ) {
		$update_data = array();

		// Handle status updates
		$status_data = $this->update_subscription_status( $subscriber, $subscription, $is_deleted, $is_renewal );
		$update_data = array_merge( $update_data, $status_data );

		if ( $is_deleted ) {
			$sub_renewal_count             = $subscription->get_renewal_count();
			$current_renewals              = isset( $subscriber['renewals_count'] ) ? (int) ( $subscriber['renewals_count'] ) : 0;
			$update_data['renewals_count'] = max( 0, $current_renewals - $sub_renewal_count );
		}

		// Handle active products - force inactive if deleted
		$update_data['active_subscription_products'] = $this->update_active_products( $subscriber, $subscription, false );

		// Handle renewal date
		$renewal_date = $this->update_renewal_date( $subscriber, $subscription );
		if ( $renewal_date ) {
			$update_data['next_renewal_date'] = $renewal_date;
		}

		return $update_data;
	}

	/**
	 * Updates daily summary subscriber data
	 *
	 * @param int          $new_status
	 * @param int          $old_status
	 * @param array        $subscriber
	 * @param Subscription $subscription
	 *
	 * @return void
	 */
	public function update_daily_summary_subscriber_data( $new_status, $old_status, $subscriber, $subscription ) {
		$current_date      = current_time( 'Y-m-d' );
		$current_time      = current_time( 'Y-m-d H:i:s' );
		$date_start        = $current_date . ' 00:00:00';
		$subscription_id   = $subscription->get_id();
		$existing_activity = $this->get_exisiting_activity( $subscription_id, SubscriptionHelper::ACTIVITY_OBJECT_TYPE['STATUS'], SubscriptionHelper::ACTIVITY_ACTION['MODIFIED'], $old_status, $new_status, $date_start, $current_time );

		// If activity already exists for today, skip processing
		if ( ! empty( $existing_activity ) ) {
			return;
		}

		$summary_db = $this->subscription_daily_summary;
		$summary    = $summary_db->get( $current_date );

		// Get subscription creation date and calculate hours since creation
		$created_at           = $subscription->get_created_at();
		$now                  = new \DateTime( $current_time );
		$created              = new \DateTime( $created_at );
		$hours_since_creation = $created->diff( $now )->h + ( $created->diff( $now )->days * 24 );

		// Check if this is a zero-day churn (first transition to any of the specified statuses within 24 hours)
		$is_zero_day_churn = false;
		$churn_statuses    = array(
			Subscription::STATUSES['CANCELLED'],
			Subscription::STATUSES['PENDING_CANCEL'],
			Subscription::STATUSES['PAUSED'],
			Subscription::STATUSES['UNPAID'],
		);

		// Check if this is the first time this subscription is transitioning to any churn status within 24 hours
		if ( in_array( $new_status, $churn_statuses, true ) && $hours_since_creation <= 24 ) {
			// Check if there's any previous activity for this subscription with any of the churn statuses
			$previous_churn_activity = $this->subscription_activity->read(
				array(
					'subscription_id' => $subscription_id,
					'object_type'     => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['STATUS'],
					'new_value'       => array(
						'operator' => 'IN',
						'value'    => $churn_statuses,
					),
					'created_at'      => array(
						'operator' => '<',
						'value'    => $current_time,
					),
				)
			);

			// Only count as zero-day churn if there are no previous churn status changes
			$is_zero_day_churn = empty( $previous_churn_activity );
		}

		$subscriber_status = (int) ( $subscriber['status'] ?? 0 );

		if ( empty( $summary ) ) {
			$summary = array(
				'summary_date' => $current_date,
			);
			$summary_db->create( $summary );
			$summary = $summary_db->get( $current_date );
		}

		// Update subscriber counts based on status transitions
		switch ( true ) {
			case ( $subscriber_status === 0 && in_array(
				$old_status,
				array(
					Subscription::STATUSES['CANCELLED'],
					Subscription::STATUSES['PENDING_CANCEL'],
				),
				true
			) && $new_status === Subscription::STATUSES['ACTIVE'] ):
				$summary['subscriber_reactivated_count'] = ( $summary['subscriber_reactivated_count'] ?? 0 ) + 1;
				break;

			case ( $subscriber_status === 0 && in_array(
				$old_status,
				array(
					Subscription::STATUSES['PAUSED'],
					Subscription::STATUSES['OVERDUE'],
					Subscription::STATUSES['UNPAID'],
				),
				true
			) && $new_status === Subscription::STATUSES['ACTIVE'] ):
				$summary['subscriber_resumed_count'] = ( $summary['subscriber_resumed_count'] ?? 0 ) + 1;
				break;

			case ( $subscriber_status === 1 && $new_status === Subscription::STATUSES['PAUSED'] ):
				$summary['subscriber_paused_count'] = ( $summary['subscriber_paused_count'] ?? 0 ) + 1;
				break;
		}

		$renewal_orders = $subscription->get_renewal_orders();
		if ( ! empty( $renewal_orders ) && is_array( $renewal_orders ) ) {
			$order_id = end( $renewal_orders );
		} else {
			$order_id = $subscription->get_parent_order_id();
		}

		$subscription_mrr = $this->get_subscriptions_mrr( $subscription );
		$subscription_arr = $this->get_subscriptions_arr( $subscription );
		$order            = wc_get_order( $order_id );

		// Calculate subscription item totals using common method
		$item_totals = $this->calculate_subscription_item_totals( $order, $subscription );
		$base_total  = $item_totals['base_total'];

		if ( $is_zero_day_churn ) {
			$summary['zero_day_churn_count'] = ( $summary['zero_day_churn_count'] ?? 0 ) + 1;
			$summary['zero_day_churn_mrr']   = ( $summary['zero_day_churn_mrr'] ?? 0 ) + $subscription_mrr;
			$summary['zero_day_churn_arr']   = ( $summary['zero_day_churn_arr'] ?? 0 ) + $subscription_arr;
		}

		// Update subscription counts and revenue based on status transitions
		switch ( true ) {
			case ( in_array( $old_status, array( Subscription::STATUSES['OVERDUE'], Subscription::STATUSES['UNPAID'] ) ) && $new_status === Subscription::STATUSES['ACTIVE'] ):
				$summary['recovered_count']   = ( $summary['recovered_count'] ?? 0 ) + 1;
				$summary['recovered_revenue'] = ( $summary['recovered_revenue'] ?? 0 ) + $base_total;
				break;

			case ( in_array( $old_status, array( Subscription::STATUSES['CANCELLED'], Subscription::STATUSES['PENDING_CANCEL'] ) ) && $new_status === Subscription::STATUSES['ACTIVE'] ):
				$summary['resubscribed_count']   = ( $summary['resubscribed_count'] ?? 0 ) + 1;
				$summary['resubscribed_revenue'] = ( $summary['resubscribed_revenue'] ?? 0 ) + $base_total;
				break;

			case ( $new_status === Subscription::STATUSES['TRIALING'] ):
				$summary['trialing_count']   = ( $summary['trialing_count'] ?? 0 ) + 1;
				$summary['trialing_revenue'] = ( $summary['trialing_revenue'] ?? 0 ) + $base_total;
				break;

			case ( $new_status === Subscription::STATUSES['UNPAID'] ):
				$summary['unpaid_count'] = ( $summary['unpaid_count'] ?? 0 ) + 1;
				$summary['unpaid_mrr']   = ( $summary['unpaid_mrr'] ?? 0 ) + $subscription_mrr;
				$summary['unpaid_arr']   = ( $summary['unpaid_arr'] ?? 0 ) + $subscription_arr;
				break;

			case ( $new_status === Subscription::STATUSES['PAUSED'] ):
				$summary['paused_count'] = ( $summary['paused_count'] ?? 0 ) + 1;
				$summary['paused_mrr']   = ( $summary['paused_mrr'] ?? 0 ) + $subscription_mrr;
				$summary['paused_arr']   = ( $summary['paused_arr'] ?? 0 ) + $subscription_arr;
				break;

			case ( ( $new_status === Subscription::STATUSES['CANCELLED'] && $old_status !== Subscription::STATUSES['PENDING_CANCEL'] ) ||
				$new_status === Subscription::STATUSES['PENDING_CANCEL'] ):
				$summary['cancelled_count'] = ( $summary['cancelled_count'] ?? 0 ) + 1;
				$summary['cancelled_mrr']   = ( $summary['cancelled_mrr'] ?? 0 ) + $subscription_mrr;
				$summary['cancelled_arr']   = ( $summary['cancelled_arr'] ?? 0 ) + $subscription_arr;
				break;

			case ( $new_status === Subscription::STATUSES['DISPUTED'] ):
				$summary['disputed_count']   = ( $summary['disputed_count'] ?? 0 ) + 1;
				$summary['disputed_revenue'] = ( $summary['disputed_revenue'] ?? 0 ) + $base_total;
				break;
		}

		// Save the updated summary
		if ( ! empty( $summary ) && ! empty( $summary['id'] ) ) {
			$summary_db->update( $summary['id'], $summary );
		}
	}

	/**
	 * Handle renewal tracking in daily summary
	 *
	 * @param int    $subscription_id
	 * @param float  $order_total
	 * @param string $currency
	 */
	public function update_daily_summary_renewal_data( $order_total, $currency ) {

		// Convert to base currency for consistency
		$base_renewal_amount = $order_total;
		if ( class_exists( 'Sublium_WCS\compatibilities\Compatibility' ) ) {
			$base_renewal_amount = Compatibility::get_fixed_currency_price_reverse( $order_total, $currency );
		}

		$this->update_daily_summary_data(
			array(
				'renewal_count'   => 1,
				'renewal_revenue' => $base_renewal_amount,
			),
			array( '%d', '%f' )
		);
	}

	/**
	 * Update daily summary data with flexible data array
	 * Reusable function to handle daily summary updates
	 *
	 * @param array $update_data Array of data to update (e.g., ['new_count' => 1, 'new_revenue' => 100.00])
	 *
	 * @return void
	 */
	private function update_daily_summary_data( $update_data = array(), $formats = array() ) {
		if ( empty( $update_data ) ) {
			return;
		}

		$summary_db   = $this->subscription_daily_summary;
		$current_date = current_time( 'Y-m-d' );
		$summary      = $summary_db->get( $current_date );

		// If no summary exists for today, create a new one
		if ( empty( $summary ) ) {
			$summary = array_merge(
				array(
					'summary_date' => $current_date,
				),
				$update_data
			);
			$summary_db->create( $summary );
		} else {
			// Update existing summary by incrementing values
			$updated_data = array();
			foreach ( $update_data as $key => $value ) {
				$summary[ $key ]      = ( $summary[ $key ] ?? 0 ) + $value;
				$updated_data[ $key ] = $summary[ $key ];
			}

			if ( ! empty( $summary ) && ! empty( $summary['id'] ) ) {
				$summary_db->update_single( $summary['id'], $updated_data, $formats );
			}
		}
	}

	/**
	 * Gets SQL format specifiers for database updates
	 *
	 * @param array $data_keys Keys of data being updated
	 *
	 * @return array
	 */
	private function get_format_specifiers( $data_keys = array() ) {
		$format_map = array(
			'active_count'   => '%d',
			'inactive_count' => '%d',
			'status'         => '%d',
			'renewals_count' => '%d',
			'revenue'        => '%f',
			'revenue_base'   => '%f',
			'default'        => '%s',
		);

		$formats = array();
		foreach ( $data_keys as $key ) {
			$formats[] = $format_map[ $key ] ?? $format_map['default'];
		}

		return $formats;
	}

	/**
	 * Calculate order item totals for subscription-related items
	 * Common method to get item totals with currency conversion
	 *
	 * @param \WC_Order|null $order The order object
	 * @param Subscription   $subscription The subscription object
	 *
	 * @return array Array with 'total' and 'base_total' keys
	 */
	private function calculate_subscription_item_totals( $order, $subscription ) {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$items         = $order->get_items();
		$subscriptions = $order->get_meta( '_sublium_wcs_subscription_id', false );

		// If there's only one subscription, use the order total
		if ( count( $subscriptions ) === 1 && $order->get_meta( '_is_sublium_order_processed' ) === 'yes' ) {
			$total      = $order->get_total();
			$base_total = $total;

			if ( class_exists( 'Sublium_WCS\compatibilities\Compatibility' ) ) {
				$base_total = Compatibility::get_fixed_currency_price_reverse( $total, $order->get_currency() );
			}

			return array(
				'total'      => $total,
				'base_total' => $base_total,
			);
		}

		$subscription_items = $subscription->get_subscription_items( 1 );
		$plans              = ! empty( $subscription_items ) ? array_column( $subscription_items, 'plan_id' ) : array();

		$total_amount      = 0;
		$base_total_amount = 0;

		foreach ( $items as $item ) {
			$plan_id    = $this->get_plan_id_from_meta_data( $item->get_meta_data() );
			$product_id = ! empty( $item['variation_id'] ) ? $item['variation_id'] : $item['product_id'];

			if ( ! in_array( $plan_id, $plans ) || ! in_array( $product_id, array_map( 'intval', $subscription->get_items() ) ) ) {
				continue;
			}

			$item_total      = $item->get_total() + $item->get_total_tax();
			$item_base_total = $item_total;

			if ( class_exists( 'Sublium_WCS\compatibilities\Compatibility' ) ) {
				$item_base_total = Compatibility::get_fixed_currency_price_reverse( $item_total, $order->get_currency() );
			}

			$total_amount      += $item_total;
			$base_total_amount += $item_base_total;
		}

		return array(
			'total'      => $total_amount,
			'base_total' => $base_total_amount,
		);
	}

	/**
	 * Extracts the plan ID from order item metadata.
	 *
	 * @param array $order_item_meta The metadata of the order item.
	 *
	 * @return int The plan ID if found, otherwise 0.
	 * @since 1.0.0
	 */
	public function get_plan_id_from_meta_data( $order_item_meta ) {
		if ( empty( $order_item_meta ) ) {
			return 0;
		}
		$plan_id = 0;
		foreach ( $order_item_meta as $item_meta ) {
			if ( ! $item_meta instanceof \WC_Meta_Data || $item_meta->key !== '_sublium_wcs_plan' ) {
				continue;
			}
			$plan_id = (int) $item_meta->value;
			break;
		}

		return $plan_id;
	}

	/**
	 * Get the MRR for a subscription.
	 *
	 * @param Subscription $subscription The subscription object.
	 *
	 * @return float The MRR value.
	 */
	public function get_subscriptions_mrr( $subscription ) {
		global $wpdb;

		$subscription_id = $subscription->get_id();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->get_row( $wpdb->prepare( "SELECT `mrr` FROM {$wpdb->prefix}sublium_wcs_subscriptions WHERE id = %d", $subscription_id ) );

		if ( $result && isset( $result->mrr ) ) {
			return $result->mrr;
		}

		return 0;
	}

	/**
	 * Get the ARR for a subscription.
	 *
	 * @param Subscription $subscription The subscription object.
	 *
	 * @return float The ARR value.
	 */
	public function get_subscriptions_arr( $subscription ) {
		global $wpdb;

		$subscription_id = $subscription->get_id();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->get_row( $wpdb->prepare( "SELECT `arr` FROM {$wpdb->prefix}sublium_wcs_subscriptions WHERE id = %d", $subscription_id ) );

		if ( $result && isset( $result->arr ) ) {
			return $result->arr;
		}

		return 0;
	}

	public function get_exisiting_activity( $subscription_id, $object_type, $action, $old_value, $new_value, $start_date, $end_date ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM ' . esc_sql( $wpdb->prefix ) . 'sublium_wcs_subscription_activity WHERE `subscription_id` = %d AND `object_type` = %d AND `action` = %d AND `old_value` = %s AND `new_value` = %s AND `created_at` > %s AND `created_at` < %s',
				$subscription_id,
				$object_type,
				$action,
				$old_value,
				$new_value,
				$start_date,
				$end_date
			)
		);
	}

	/**
	 * Check if an order is a new order.
	 *
	 * @param \WC_Order $order The order object.
	 *
	 * @return bool True if the order is a new order, false otherwise.
	 */
	public function is_new_order( $order ) {

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$is_renewal = $order->get_meta( '_sublium_subscription_renewal' ) === 'yes';
		$is_pay_off = $order->get_meta( '_sublium_subscription_payoff' ) === 'yes';
		$is_upgrade = $order->get_meta( '_sublium_upgrade_order' ) === 'yes';

		return ! $is_renewal && ! $is_pay_off && ! $is_upgrade;
	}
}
