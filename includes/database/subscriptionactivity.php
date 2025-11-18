<?php

namespace Sublium_WCS\Includes\database;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\database;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription as SubscriptionController;
use Sublium_WCS\Includes\Helpers\Subscription;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;
use Sublium_WCS\Includes\Logger;

class SubscriptionActivity extends database {

	protected function get_table_name() {
		global $wpdb;
		return $wpdb->prefix . 'sublium_wcs_subscription_activity';
	}

	/**
	 * Function to create table if not exists
	 */
	public function create_table() {
		global $wpdb;
		$this->create_db_table(
			"CREATE TABLE {$wpdb->prefix}sublium_wcs_subscription_activity (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            subscription_id INT(20) UNSIGNED NOT NULL,
            user_id BIGINT(20) UNSIGNED DEFAULT NULL,
            action INT(2) UNSIGNED DEFAULT 0,
            object_id BIGINT(20) UNSIGNED DEFAULT NULL,
            object_type INT(2) UNSIGNED DEFAULT NULL,
            created_at DATETIME NOT NULL,
            created_at_utc DATETIME NOT NULL,
            old_value VARCHAR(255) DEFAULT NULL,
            new_value VARCHAR(255) DEFAULT NULL,
            status TINYINT(1) UNSIGNED DEFAULT 1,
            data LONGTEXT,
            user_type TINYINT(1) UNSIGNED DEFAULT 0,
            PRIMARY KEY (id),
            KEY subscription_id (subscription_id),
            KEY user_id (user_id),
            KEY action (action),
            KEY object_id (object_id),
            KEY object_type (object_type),
            KEY created_at (created_at),
            KEY new_value (new_value(191))
        ) {$this->charset_collate};"
		);
	}

	protected function map_data_types( $data, $is_update = false ) {
		// Serialize old_value if it's an array
		$old_value = isset( $data['old_value'] ) ? $data['old_value'] : null;
		if ( is_array( $old_value ) ) {
			$old_value = wp_json_encode( $old_value );
		} elseif ( null !== $old_value && ! is_scalar( $old_value ) ) {
			$old_value = wp_json_encode( $old_value );
		}

		// Serialize new_value if it's an array
		$new_value = isset( $data['new_value'] ) ? $data['new_value'] : null;
		if ( is_array( $new_value ) ) {
			$new_value = wp_json_encode( $new_value );
		} elseif ( null !== $new_value && ! is_scalar( $new_value ) ) {
			$new_value = wp_json_encode( $new_value );
		}

		$activity_data = array(
			'subscription_id' => isset( $data['subscription_id'] ) ? (int) $data['subscription_id'] : 0,
			'user_id'         => isset( $data['user_id'] ) ? (int) $data['user_id'] : 0,
			'action'          => isset( $data['action'] ) ? (int) $data['action'] : 0,
			'object_id'       => isset( $data['object_id'] ) ? (int) $data['object_id'] : 0,
			'object_type'     => isset( $data['object_type'] ) ? (int) $data['object_type'] : null,
			'old_value'       => $old_value,
			'new_value'       => $new_value,
			'status'          => isset( $data['status'] ) && in_array( (int) ( $data['status'] ), array( 1, 2 ), true ) ? (int) ( $data['status'] ) : 1,
			'data'            => isset( $data['data'] ) && is_array( $data['data'] ) ? wp_json_encode( $data['data'] ) : '',
			'user_type'       => isset( $data['user_type'] ) ? (int) $data['user_type'] : 0,
		);
		if ( ! $is_update ) {
			$activity_data['created_at']     = isset( $data['created_at'] ) ? sanitize_text_field( $data['created_at'] ) : current_time( 'mysql' );
			$activity_data['created_at_utc'] = isset( $data['created_at_utc'] ) ? sanitize_text_field( $data['created_at_utc'] ) : gmdate( 'Y-m-d H:i:s' );
		}

		return $activity_data;
	}

	protected function get_field_types() {
		return array(
			'subscription_id' => '%d',
			'user_id'         => '%d',
			'action'          => '%d',
			'object_id'       => '%d',
			'object_type'     => '%d',
			'old_value'       => '%s',
			'new_value'       => '%s',
			'status'          => '%d',
			'data'            => '%s',
			'created_at'      => '%s',
			'created_at_utc'  => '%s',
			'user_type'       => '%d',
		);
	}

	// Add helper methods
	public function get_subscription_activity( $subscription_id, $limit = 10 ) {
		return $this->read( array( 'subscription_id' => $subscription_id ), $limit, 0, 'created_at', 'DESC' );
	}

	public function add_activity( $columns = array() ) {
		if ( empty( $columns ) ) {
			return false;
		}
		global $wpdb;
		$wpdb->last_error = '';

		$inserted_id = $this->create( $columns );
		if ( ! empty( $wpdb->last_error ) ) {
			Logger::log( 'Add activity failed:' . $wpdb->last_error, 'error', 'sublium-create-activity' );
			Logger::log( $columns, 'error', 'sublium-create-activity' );

			return 0;
		}

		return $inserted_id;
	}

	/**
	 * Get subscription activity
	 *
	 * @param string $search
	 * @param array  $filters
	 * @param int    $limit
	 * @param int    $offset
	 * @param string $orderby
	 * @param string $order
	 * @param int    $subscriber_id id
	 *
	 * @return array
	 */
	public function get_subscription_activity_list( $search = '', $filters = array(), $limit = 10, $offset = 0, $orderby = 'created_at', $order = 'DESC', $subscriber_id = 0 ) {
		global $wpdb;

		// Validate and sanitize orderby parameter
		$allowed_orderby = array(
			'id',
			'subscription_id',
			'user_id',
			'action',
			'object_id',
			'object_type',
			'created_at',
			'created_at_utc',
			'status',
			'user_type',
		);

		if ( ! in_array( $orderby, $allowed_orderby, true ) ) {
			$orderby = 'created_at';
		}

		// Validate order parameter
		$order = strtoupper( $order );
		if ( ! in_array( $order, array( 'ASC', 'DESC' ), true ) ) {
			$order = 'DESC';
		}

		// Build the WHERE clause using a helper method
		$where_clause_data = $this->build_activity_where_clause( $search, $filters, $subscriber_id );

		// Execute main query
		$results = $this->execute_activity_query( $where_clause_data, $orderby, $order, $limit, $offset );

		$items = $this->get_results( $results );

		if ( empty( $items ) ) {
			return array(
				'items' => array(),
				'total' => 0,
			);
		}

		// Get total count
		$total = $this->get_activity_count( $where_clause_data );

		return array(
			'items' => $items,
			'total' => (int) $total,
		);
	}

	/**
	 * Build WHERE clause for activity queries
	 *
	 * @param string $search
	 * @param array  $filters
	 * @param int    $subscriber_id
	 *
	 * @return string
	 */
	private function build_activity_where_clause( $search, $filters, $subscriber_id ) {
		global $wpdb;

		$where_parts = array( '1=1' );

		// Handle search parameter
		if ( ! empty( $search ) ) {
			if ( is_numeric( $search ) ) {
				$where_parts[] = $wpdb->prepare( 'activity.subscription_id = %d', (int) $search );
			} else {
				$where_parts[] = $wpdb->prepare( 'subscription.search_str LIKE %s', '%' . $wpdb->esc_like( $search ) . '%' );
			}
		}

		// Handle subscriber_id filter
		if ( ! empty( $subscriber_id ) ) {
			$where_parts[] = $wpdb->prepare( 'subscription.user_id = %d', (int) $subscriber_id );
		}

		// Handle additional filters
		if ( ! empty( $filters ) && is_array( $filters ) ) {
			$filter_where = $this->prepare_where_clause( $filters, 'activity' );
			if ( ! empty( $filter_where ) && is_array( $filter_where ) ) {
				$where_parts = array_merge( $where_parts, $filter_where );
			}
		}

		return implode( ' AND ', $where_parts );
	}

	/**
	 * Execute activity query with WHERE clause
	 *
	 * @param string $where_clause
	 * @param string $orderby
	 * @param string $order
	 * @param int    $limit
	 * @param int    $offset
	 *
	 * @return array
	 */
	private function execute_activity_query( $where_clause, $orderby, $order, $limit, $offset ) {
		global $wpdb;

		$activity_table     = esc_sql( $this->get_table_name() );
		$subscription_table = esc_sql( $wpdb->prefix . 'sublium_wcs_subscriptions' );
		$safe_where_clause  = esc_sql( $where_clause );
		$baseUnslash        = esc_sql( self::$baseUnslash );
		$safe_where_clause  = $baseUnslash( $safe_where_clause );
		$safe_orderby       = esc_sql( $orderby );
		$safe_order         = esc_sql( $order );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$query = "SELECT activity.*, subscription.user_id as cust_id
			FROM {$activity_table} as activity
			JOIN {$subscription_table} as subscription
			ON subscription.id = activity.subscription_id
			WHERE {$safe_where_clause}
			ORDER BY activity.{$safe_orderby} {$safe_order}";

		if ( ! empty( $limit ) ) {
			$query = $wpdb->prepare( $query . ' LIMIT %d OFFSET %d', (int) $limit, (int) $offset );//phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		return $wpdb->get_results( $query, ARRAY_A );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Get total count of activities matching WHERE clause
	 *
	 * @param string $where_clause
	 *
	 * @return int
	 */
	private function get_activity_count( $where_clause ) {
		global $wpdb;

		$activity_table     = esc_sql( $this->get_table_name() );
		$subscription_table = esc_sql( $wpdb->prefix . 'sublium_wcs_subscriptions' );
		$safe_where_clause  = esc_sql( $where_clause );
		$baseUnslash        = esc_sql( self::$baseUnslash );
		$safe_where_clause  = $baseUnslash( $safe_where_clause );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$count_query = "SELECT COUNT(*)
			FROM {$activity_table} as activity
			JOIN {$subscription_table} as subscription
			ON subscription.id = activity.subscription_id
			WHERE {$safe_where_clause}";

		return (int) $wpdb->get_var( $count_query ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Get formatted filter args
	 *
	 * @param $data
	 *
	 * @return array
	 */
	public function get_formatted_filter_args( $data ) {
		if ( empty( $data ) ) {
			return array();
		}

		$filter_data = array();

		foreach ( $data as $filter ) {
			switch ( $filter['filter'] ) {
				case 'created_at':
					$filter_data[ $filter['filter'] ] = array(
						'operator' => 'BETWEEN',
						'value'    => array(
							$filter['data']['after'],
							$filter['data']['before'],
						),
					);
					break;
				case 'user_id':
					if ( isset( $filter['data'] ) && ! empty( (int) ( $filter['data'] ) ) ) {
						$filter_data[ $filter['filter'] ] = (int) ( $filter['data'] );
					}
					if ( isset( $filter['rule'] ) ) {
						$filter_data['user_type'] = (int) ( $filter['rule'] );
					}
					break;
				case 'action':
					if ( ! empty( $filter['data'] ) ) {

						$filter_action = $this->get_values_by_filter( $filter['data'] );

						if ( ! empty( $filter_action ) ) {
							foreach ( $filter_action as $key => $value ) {
								$filter_data[ $key ] = (int) ( $value );
							}
						}
					}
					break;
			}
		}

		return $filter_data;
	}

	public function get_values_by_filter( $key = '' ) {
		switch ( $key ) {
			case 'subscription_created':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
					'action'      => Subscription::ACTIVITY_ACTION['CREATED'],
				) );
			case 'subscription_status_changed':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['STATUS'],
					'action'      => Subscription::ACTIVITY_ACTION['MODIFIED'],
				) );
			case 'manual_note':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
					'action'      => Subscription::ACTIVITY_ACTION['MANUAL_NOTE'],
				) );
			case 'manual_order':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
					'action'      => Subscription::ACTIVITY_ACTION['MANUALLY_ORDERED'],
				) );
			case 'frequency_changed':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['FREQUENCY'],
					'action'      => Subscription::ACTIVITY_ACTION['MODIFIED'],
				) );
			case 'interval_changed':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['INTERVAL'],
					'action'      => Subscription::ACTIVITY_ACTION['MODIFIED'],
				) );
			case 'installment_changed':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['INSTALLMENT'],
					'action'      => Subscription::ACTIVITY_ACTION['MODIFIED'],
				) );
			case 'next_payment_date_changed':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['NEXT_PAYMENT_DATE'],
					'action'      => Subscription::ACTIVITY_ACTION['MODIFIED'],
				) );
			case 'trial_date_changed':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['TRIAL_DATE'],
					'action'      => Subscription::ACTIVITY_ACTION['MODIFIED'],
				) );
			case 'billing_address_changed':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['BILLING_ADDRESS'],
					'action'      => Subscription::ACTIVITY_ACTION['MODIFIED'],
				) );
			case 'shipping_address_changed':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['SHIPPING_ADDRESS'],
					'action'      => Subscription::ACTIVITY_ACTION['MODIFIED'],
				) );
			case 'product_added':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['PRODUCT'],
					'action'      => Subscription::ACTIVITY_ACTION['ADDED'],
				) );
			case 'product_removed':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['PRODUCT'],
					'action'      => Subscription::ACTIVITY_ACTION['REMOVED'],
				) );
			case 'product_price_changed':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['PRODUCT'],
					'action'      => Subscription::ACTIVITY_ACTION['PRICE_CHANGED'],
				) );
			case 'product_quantity_changed':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['PRODUCT'],
					'action'      => Subscription::ACTIVITY_ACTION['QUANTITY_CHANGED'],
				) );
			case 'product_swapped':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['PRODUCT'],
					'action'      => Subscription::ACTIVITY_ACTION['SWAPPED'],
				) );
			case 'coupon_added':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['COUPON'],
					'action'      => Subscription::ACTIVITY_ACTION['ADDED'],
				) );
			case 'coupon_removed':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['COUPON'],
					'action'      => Subscription::ACTIVITY_ACTION['REMOVED'],
				) );
			case 'shipping_method_updated':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['SHIPPING'],
					'action'      => Subscription::ACTIVITY_ACTION['MODIFIED'],
				) );
			case 'renewal_order_created':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['RENEWAL_ORDER'],
					'action'      => Subscription::ACTIVITY_ACTION['CREATED'],
				) );
			case 'payment_processing_error':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT'],
					'action'      => Subscription::ACTIVITY_ACTION['FAILED'],
				) );
			case 'renewal_successful':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['RENEWAL'],
					'action'      => Subscription::ACTIVITY_ACTION['COMPLETED'],
				) );
			case 'validation_error':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT'],
					'action'      => Subscription::ACTIVITY_ACTION['VALIDATION_ERROR'],
				) );
			case 'retry_payment_failed':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT'],
					'action'      => Subscription::ACTIVITY_ACTION['FAILED'],
				) );
			case 'payment_pending_orders':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['RENEWAL_ORDER'],
					'action'      => Subscription::ACTIVITY_ACTION['PENDING'],
				) );
			case 'payment_authentication_required':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT'],
					'action'      => Subscription::ACTIVITY_ACTION['AUTHENTICATION_REQ'],
				) );
			case 'upgrade_viewed':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['UPGRADE'],
					'action'      => Subscription::ACTIVITY_ACTION['VIEWED'],
				) );
			case 'upgrade_clicked':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['UPGRADE'],
					'action'      => Subscription::ACTIVITY_ACTION['CLICKED'],
				) );
			case 'upgrade_accepted':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['UPGRADE'],
					'action'      => Subscription::ACTIVITY_ACTION['COMPLETED'],
				) );
			case 'upgrade_declined':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['UPGRADE'],
					'action'      => Subscription::ACTIVITY_ACTION['REMOVED'],
				) );
			case 'dunning_started':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['DUNNING'],
					'action'      => Subscription::ACTIVITY_ACTION['STARTED'],
				) );
			case 'dunning_recovered':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['DUNNING'],
					'action'      => Subscription::ACTIVITY_ACTION['COMPLETED'],
				) );
			case 'dunning_failed':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['DUNNING'],
					'action'      => Subscription::ACTIVITY_ACTION['FAILED'],
				) );
			case 'email_sent':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['EMAIL_SENT'],
					'action'      => Subscription::ACTIVITY_ACTION['COMPLETED'],
					'status'      => 1,
				) );
			case 'email_failed':
				return ( array(
					'object_type' => Subscription::ACTIVITY_OBJECT_TYPE['EMAIL_SENT'],
					'action'      => Subscription::ACTIVITY_ACTION['COMPLETED'],
					'status'      => 2,
				) );
			default:
				return false;
		}
	}

	public function get_filter_list( $user_id = 0 ) {
		$rules = array(
			array(
				'slug'           => 'action',
				'title'          => __( 'Action Type', 'sublium-subscriptions-for-woocommerce' ),
				'type'           => 'select',
				'op_label'       => __( 'Type', 'sublium-subscriptions-for-woocommerce' ),
				'val_label'      => __( 'Action', 'sublium-subscriptions-for-woocommerce' ),
				'required'       => array( 'rule', 'data' ),
				'readable_text'  => '{{value /}}',
				'operators'      => array(
					'subscriptions'          => __( 'Subscriptions', 'sublium-subscriptions-for-woocommerce' ),
					'frequency_and_schedule' => __( 'Frequency and Schedule', 'sublium-subscriptions-for-woocommerce' ),
					'address'                => __( 'Address', 'sublium-subscriptions-for-woocommerce' ),
					'product'                => __( 'Product', 'sublium-subscriptions-for-woocommerce' ),
					'coupon'                 => __( 'Coupon', 'sublium-subscriptions-for-woocommerce' ),
					'shipping'               => __( 'Shipping', 'sublium-subscriptions-for-woocommerce' ),
					'renewals'               => __( 'Renewals', 'sublium-subscriptions-for-woocommerce' ),
					'payments'               => __( 'Payments', 'sublium-subscriptions-for-woocommerce' ),
					'upgrades'               => __( 'Upgrades', 'sublium-subscriptions-for-woocommerce' ),
					'dunning'                => __( 'Dunning', 'sublium-subscriptions-for-woocommerce' ),
					'emails'                 => __( 'Emails', 'sublium-subscriptions-for-woocommerce' ),
				),
				'rule_dependent' => true,
				'options'        => array(
					'subscriptions'          => array(
						'subscription_created'        => __( 'Subscription Created', 'sublium-subscriptions-for-woocommerce' ),
						'subscription_status_changed' => __( 'Subscription Status Changed', 'sublium-subscriptions-for-woocommerce' ),
						'manual_note'                 => __( 'Manual Note', 'sublium-subscriptions-for-woocommerce' ),
						'manual_order'                => __( 'Manual Order', 'sublium-subscriptions-for-woocommerce' ),
					),
					'frequency_and_schedule' => array(
						'frequency_changed'         => __( 'Frequency Changed', 'sublium-subscriptions-for-woocommerce' ),
						'interval_changed'          => __( 'Interval Changed', 'sublium-subscriptions-for-woocommerce' ),
						'installment_changed'       => __( 'Installment Updated', 'sublium-subscriptions-for-woocommerce' ),
						'next_payment_date_changed' => __( 'Next Payment Date', 'sublium-subscriptions-for-woocommerce' ),
						'trial_date_changed'        => __( 'Trial', 'sublium-subscriptions-for-woocommerce' ),
					),
					'address'                => array(
						'billing_address_changed'  => __( 'Billing Address Changed', 'sublium-subscriptions-for-woocommerce' ),
						'shipping_address_changed' => __( 'Shipping Address Changed', 'sublium-subscriptions-for-woocommerce' ),
					),
					'product'                => array(
						'product_added'            => __( 'Added', 'sublium-subscriptions-for-woocommerce' ),
						'product_removed'          => __( ' Removed', 'sublium-subscriptions-for-woocommerce' ),
						'product_price_changed'    => __( 'Price Changed', 'sublium-subscriptions-for-woocommerce' ),
						'product_quantity_changed' => __( 'Quantity Changed', 'sublium-subscriptions-for-woocommerce' ),
						'product_swapped'          => __( 'Swapped', 'sublium-subscriptions-for-woocommerce' ),
					),
					'coupon'                 => array(
						'coupon_added'   => __( 'Added', 'sublium-subscriptions-for-woocommerce' ),
						'coupon_removed' => __( 'Removed', 'sublium-subscriptions-for-woocommerce' ),
					),
					'shipping'               => array(
						'shipping_method_updated' => __( 'Method Updated', 'sublium-subscriptions-for-woocommerce' ),
					),
					'renewals'               => array(
						'renewal_order_created'    => __( 'Order Created', 'sublium-subscriptions-for-woocommerce' ),
						'payment_processing_error' => __( 'Payment Processing Error', 'sublium-subscriptions-for-woocommerce' ),
						'renewal_successful'       => __( 'Successful', 'sublium-subscriptions-for-woocommerce' ),
						'validation_error'         => __( 'Validation Error', 'sublium-subscriptions-for-woocommerce' ),
					),
					'payments'               => array(
						'retry_payment_failed'            => __( 'Retry Payment Failed', 'sublium-subscriptions-for-woocommerce' ),
						'payment_pending_orders'          => __( 'Payment Pending for Orders', 'sublium-subscriptions-for-woocommerce' ),
						'payment_authentication_required' => __( 'Payment Authentication Required for Orders, Transaction IDs', 'sublium-subscriptions-for-woocommerce' ),
					),
					'upgrades'               => array(
						'upgrade_viewed'   => __( 'Viewed', 'sublium-subscriptions-for-woocommerce' ),
						'upgrade_clicked'  => __( 'Clicked', 'sublium-subscriptions-for-woocommerce' ),
						'upgrade_accepted' => __( 'Accepted', 'sublium-subscriptions-for-woocommerce' ),
						'upgrade_declined' => __( 'Declined', 'sublium-subscriptions-for-woocommerce' ),
					),
					'dunning'                => array(
						'dunning_started'   => __( 'Started', 'sublium-subscriptions-for-woocommerce' ),
						'dunning_recovered' => __( 'Recovered', 'sublium-subscriptions-for-woocommerce' ),
						'dunning_failed'    => __( 'Failed', 'sublium-subscriptions-for-woocommerce' ),
					),
					'emails'                 => array(
						'email_sent'   => __( 'Email Sent', 'sublium-subscriptions-for-woocommerce' ),
						'email_failed' => __( 'Email Failed', 'sublium-subscriptions-for-woocommerce' ),
					),
				),
			),
			array(
				'slug'          => 'created_at',
				'title'         => __( 'Date Created', 'sublium-subscriptions-for-woocommerce' ),
				'type'          => 'date-range',
				'op_label'      => __( 'Date Created', 'sublium-subscriptions-for-woocommerce' ),
				'required'      => array( 'rule', 'data' ),
				'readable_text' => '{{value /}}',
			),
		);

		// Only include user_id filter if no specific user_id is provided
		if ( empty( $user_id ) ) {
			$rules[] = array(
				'slug'          => 'user_id',
				'title'         => __( 'Activity By', 'sublium-subscriptions-for-woocommerce' ),
				'type'          => 'select',
				'required'      => array(),
				'readable_text' => '{{rule /}} {{value /}}',
				'options'       => $this->get_all_users(),
				'val_label'     => __( 'User', 'sublium-subscriptions-for-woocommerce' ),
				'op_label'      => __( 'Role', 'sublium-subscriptions-for-woocommerce' ),
				'operators'     => $this->get_subscription_activity_user_types(),
				'data_toggler'  => array(
					'operator' => '===',
					'value'    => array(
						SubscriptionHelper::ACTIVITY_USER_TYPES['ADMIN'],
						SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'],
						(string) SubscriptionHelper::ACTIVITY_USER_TYPES['ADMIN'],
						(string) SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'],
					),
				),
			);
		}

		return array(
			array(
				'type'  => 'sticky',
				'rules' => $rules,
			),
		);
	}


	/**
	 * Get all users in format of id => name
	 *
	 * @return mixed
	 */
	public function get_all_users() {
		$users      = get_users( array( 'fields' => 'all_with_meta' ) );
		$users_data = array();
		foreach ( $users as $user ) {
			$formatted_name          = ucfirst( strtolower( $user->first_name ) ) . ' ' . ucfirst( strtolower( $user->last_name ) );
			$users_data[ $user->ID ] = ! empty( $formatted_name ) ? $formatted_name : $user->display_name;
		}

		return $users_data;
	}

	/**
	 * Get subscription activity user types
	 *
	 * @return array
	 */
	public function get_subscription_activity_user_types() {
		$role = SubscriptionController::get_default_user_types();

		return array_merge( array(), $role );
	}
}
