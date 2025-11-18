<?php

namespace Sublium_WCS\Includes\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\API;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;
use Sublium_WCS\Includes\database as DB;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;
use Sublium_WCS\Includes\Helpers\Utility;
use WP_REST_Server;

class Dashboard extends API {

	private $daily_summary_table;
	private $cumulative_summary_table;
	private $subscriptions_db;

	/**
	 * Dashboard constructor.
	 */
	public function __construct() {
		$this->base = 'dashboard';

		$this->daily_summary_table      = new DB\SubscriptionDailySummary();
		$this->cumulative_summary_table = new DB\SubscriptionCumulativeSummary();
		$this->subscriptions_db         = new DB\Subscriptions();

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/overview',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_dashboard_overview' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/today',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_dashboard_today' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/performance',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_dashboard_performance' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/recent-subscriptions',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_recent_subscriptions' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/conversion-activity',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_conversion_activity' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);
	}

	/**
	 * Retrieves the dashboard overview data with key metrics.
	 *
	 * @return array The dashboard overview data in the expected response format.
	 */
	public function get_dashboard_overview() {
		$filters = isset( $this->args['filters'] ) ? json_decode( $this->args['filters'], true ) : array();

		/** Default period - current month */
		$start_date = gmdate( 'Y-m-01' );
		$end_date   = gmdate( 'Y-m-d' );

		/** Process filters if provided */
		if ( ! empty( $filters ) ) {
			foreach ( $filters as $filter ) {
				if ( $filter['filter'] === 'period' && ! empty( $filter['data'] ) ) {
					$start_date = gmdate( 'Y-m-d', strtotime( $filter['data']['after'] ) );
					$end_date   = gmdate( 'Y-m-d', strtotime( $filter['data']['before'] ) );
				}
			}
		}

		/** Get current period data */
		$dates = array( $end_date, gmdate( 'Y-m-d', strtotime( $end_date . ' -1 day' ) ) );
		global $wpdb;
		$args = array(
			'summary_date' => array(
				'operator' => 'DIRECTQUERY',
				'value'    => $wpdb->prepare( '`summary_date` IN (%s,%s)', $dates[0], $dates[1] ),
			),
		);

		$columns                  = 'active_subscriptions_count, active_subscriber_count, active_subscriptions_mrr';
		$current_data             = $this->cumulative_summary_table->read( $args, 1, 0, 'id', 'DESC', $columns );
		$current_data             = $current_data[0] ?? array();
		$active_subscriptions     = $current_data['active_subscriptions_count'] ?? 0;
		$active_subscribers       = $current_data['active_subscriber_count'] ?? 0;
		$active_subscriptions_mrr = $current_data['active_subscriptions_mrr'] ?? 0;

		$args                                 = array(
			'created_at' => array(
				'operator' => 'BETWEEN',
				'value'    => array(
					gmdate( 'Y-m-d' ) . ' 00:00:00',
					gmdate( 'Y-m-d' ) . ' 23:59:59',
				),
			),
			'status'     => array(
				'operator' => 'IN',
				'value'    => array( Subscription::STATUSES['ACTIVE'], Subscription::STATUSES['TRIALING'] ),
			),
		);
		$current_day_data                     = $this->subscriptions_db->read( $args, 1, 0, 'id', 'DESC', 'COUNT(id) as active_subscriptions_count, COALESCE(SUM(mrr), 0) as active_subscriptions_mrr' );
		$current_day_data                     = $current_day_data[0] ?? array();
		$current_day_active_subscriptions     = $current_day_data['active_subscriptions_count'] ?? 0;
		$current_day_active_subscriptions_mrr = $current_day_data['active_subscriptions_mrr'] ?? 0;

		$args                           = array(
			'summary_date' => array(
				'operator' => '=',
				'value'    => array(
					gmdate( 'Y-m-d' ),
				),
			),
		);
		$current_day_data               = $this->daily_summary_table->read( $args, 1, 0, 'id', 'DESC', '(subscriber_new_count + subscriber_reactivated_count + subscriber_resumed_count + subscriber_paused_count) AS active_subscriber_count' );
		$current_day_data               = $current_day_data[0] ?? array();
		$current_day_active_subscribers = $current_day_data['active_subscriber_count'] ?? 0;

		/** Get upcoming revenue for the next 30 days */
		$next_30_date     = gmdate( 'Y-m-d', strtotime( gmdate( 'Y-m-d' ) . ' +30 days' ) );
		$args             = array(
			'next_payment_date' => array(
				'operator' => '<',
				'value'    => $next_30_date,
			),
			'status'            => array(
				'operator' => 'IN',
				'value'    => array( Subscription::STATUSES['ACTIVE'], Subscription::STATUSES['TRIALING'] ),
			),
		);
		$upcoming_revenue = $this->subscriptions_db->read( $args, null, null, null, 'DESC', ' SUM(base_totals) AS upcoming_revenue' );
		$upcoming_revenue = $upcoming_revenue[0] ?? array();

		$active_subscriptions_count = $active_subscriptions + $current_day_active_subscriptions;
		$active_subscriber_count    = $active_subscribers + $current_day_active_subscribers;
		$active_subscriptions_mrr   = $active_subscriptions_mrr + $current_day_active_subscriptions_mrr;
		$current_data               = array(
			'active_subscriptions'     => $active_subscriptions_count,
			'active_subscribers'       => $active_subscriber_count,
			'active_mrr'               => $active_subscriptions_mrr,
			'upcoming_revenue_30_days' => $upcoming_revenue['upcoming_revenue'] ?? 0,
		);

		/** Calculate previous period for comparison - 30 days before */
		$comparison_end = gmdate( 'Y-m-d', strtotime( $end_date . ' -30 days' ) );

		/** Get comparison period data */
		$args            = array(
			'summary_date' => array(
				'operator' => '=',
				'value'    => $comparison_end,
			),
		);
		$comparison_data = $this->cumulative_summary_table->read( $args, null, null, null, 'DESC', $columns );
		$comparison_data = $comparison_data[0] ?? array();

		$previous_data = array(
			'active_subscriptions' => $comparison_data['active_subscriptions_count'] ?? 0,
			'active_subscribers'   => $comparison_data['active_subscriber_count'] ?? 0,
			'active_mrr'           => $comparison_data['active_subscriptions_mrr'] ?? 0,
		);

		/** Calculate deltas */
		$subscriptions_delta = $this->calculate_delta( $current_data['active_subscriptions'], $previous_data['active_subscriptions'] );
		$subscribers_delta   = $this->calculate_delta( $current_data['active_subscribers'], $previous_data['active_subscribers'] );
		$mrr_delta           = $this->calculate_delta( $current_data['active_mrr'], $previous_data['active_mrr'] );

		/** Format comparison date */
		$comparison_date_formatted = gmdate( 'M d, Y', strtotime( $comparison_end ) );

		$data = array(
			array(
				'key'     => 'active_subscriptions',
				'title'   => __( 'Active Subscriptions', 'sublium-subscriptions-for-woocommerce' ),
				'icon'    => 'recurring-revenue',
				'value'   => $current_data['active_subscriptions'],
				'delta'   => $subscriptions_delta,
				'label'   => sprintf( '%d - Till %s', $previous_data['active_subscriptions'], $comparison_date_formatted ),
				'tooltip' => __( 'Total active subscriptions in your store.', 'sublium-subscriptions-for-woocommerce' ),
			),
			array(
				'key'     => 'active_subscribers',
				'title'   => __( 'Active Subscribers', 'sublium-subscriptions-for-woocommerce' ),
				'icon'    => 'user',
				'value'   => $current_data['active_subscribers'],
				'delta'   => $subscribers_delta,
				'label'   => sprintf( '%d - Till %s', $previous_data['active_subscribers'], $comparison_date_formatted ),
				'tooltip' => __( 'Total customers with at least one active subscription.', 'sublium-subscriptions-for-woocommerce' ),
			),
			array(
				'key'        => 'active_mrr',
				'title'      => __( 'Active MRR', 'sublium-subscriptions-for-woocommerce' ),
				'icon'       => 'revenue',
				'isCurrency' => true,
				'isPro'      => true,
				'value'      => $this->format_price( $current_data['active_mrr'], true ),
				'delta'      => $mrr_delta,
				'label'      => sprintf( '$%d - Till %s', $this->format_price( $previous_data['active_mrr'], true ), $comparison_date_formatted ),
				'tooltip'    => __( 'Expected monthly recurring revenue from active subscriptions.', 'sublium-subscriptions-for-woocommerce' ),
			),
			array(
				'key'        => 'upcoming_revenue_30_days',
				'title'      => __( 'Upcoming Revenue (30 days)', 'sublium-subscriptions-for-woocommerce' ),
				'icon'       => 'revenue-recovered',
				'isCurrency' => true,
				'isPro'      => true,
				'value'      => $this->format_price( $current_data['upcoming_revenue_30_days'], true ),
				'tooltip'    => __( 'Expected revenue from subscriptions in the next 30 days.', 'sublium-subscriptions-for-woocommerce' ),
			),
		);

		return $this->success_response( array( 'items' => $data ), __( 'Dashboard Overview Fetched Successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Retrieves today's dashboard data with daily metrics.
	 *
	 * @return array Today's dashboard data in the expected response format.
	 */
	public function get_dashboard_today() {

		/** Get today's data */
		$args       = array(
			'summary_date' => array(
				'operator' => '=',
				'value'    => gmdate( 'Y-m-d' ),
			),
		);
		$columns    = ' new_subscriptions_count, subscriber_new_count, new_orders_revenue, renewed_revenue';
		$today_data = $this->daily_summary_table->read( $args, null, null, null, 'DESC', $columns );
		$today_data = $today_data[0] ?? array();

		$new_revenue     = $today_data['new_orders_revenue'] ?? 0;
		$renewed_revenue = $today_data['renewed_revenue'] ?? 0;

		/** Today's data */
		$data = array(
			array(
				'key'     => 'new_subscriptions',
				'title'   => __( 'New Subscriptions', 'sublium-subscriptions-for-woocommerce' ),
				'icon'    => 'recurring-revenue',
				'value'   => $today_data['new_subscriptions_count'] ?? 0,
				'tooltip' => __( 'Total new subscriptions purchased.', 'sublium-subscriptions-for-woocommerce' ),
			),
			array(
				'key'     => 'new_subscribers',
				'title'   => __( 'New Subscribers', 'sublium-subscriptions-for-woocommerce' ),
				'icon'    => 'add-user',
				'value'   => $today_data['subscriber_new_count'] ?? 0,
				'tooltip' => __( 'Customers who purchased their first subscription.', 'sublium-subscriptions-for-woocommerce' ),
			),
			array(
				'key'        => 'new_order_revenue',
				'title'      => __( 'New Order Revenue', 'sublium-subscriptions-for-woocommerce' ),
				'icon'       => 'order-revenue',
				'isCurrency' => true,
				'value'      => $this->format_price( $new_revenue, true ),
				'tooltip'    => __( 'Revenue from new subscription checkouts.', 'sublium-subscriptions-for-woocommerce' ),
			),
			array(
				'key'        => 'renewal_revenue',
				'title'      => __( 'Renewal Revenue', 'sublium-subscriptions-for-woocommerce' ),
				'icon'       => 'revenue-recovered',
				'isCurrency' => true,
				'value'      => $this->format_price( $renewed_revenue, true ),
				'tooltip'    => __( 'Revenue from subscription renewals.', 'sublium-subscriptions-for-woocommerce' ),
			),
		);

		return $this->success_response( array( 'items' => $data ), 'Dashboard Today Data Fetched Successfully' );
	}

	/**
	 * Retrieves dashboard performance/chart data.
	 *
	 * @return array Dashboard performance data in the expected response format.
	 */
	public function get_dashboard_performance() {
		/** Get start and end date for the last 30 days */
		$start_date = gmdate( 'Y-m-d', strtotime( '-30 days' ) );
		$end_date   = gmdate( 'Y-m-d' );

		/** Get data for the last 30 days from the daily summary table */
		$args = array(
			'summary_date' => array(
				'operator' => 'BETWEEN',
				'value'    => array(
					$start_date,
					$end_date,
				),
			),
		);

		$columns = ' summary_date, new_subscriptions_count, new_orders_revenue, renewed_count, renewed_revenue, cancelled_count, cancelled_mrr';
		$data    = $this->daily_summary_table->read( $args, null, null, null, 'DESC', $columns );

		$dates        = array_column( $data, 'summary_date' );
		$data_indexes = array_flip( $dates );

		$final_data = array();
		for ( $i = 30; $i >= 0; $i-- ) {
			$date = gmdate( 'Y-m-d', strtotime( "-{$i} days" ) );

			$start_date   = $date . ' 00:00:00';
			$end_date     = $date . ' 23:59:59';
			$data_index   = $data_indexes[ $date ] ?? null;
			$item         = $data[ $data_index ] ?? array();
			$final_data[] = array(
				'interval'       => $date,
				'start_date'     => $start_date,
				'end_date'       => $end_date,
				'date_start_gmt' => gmdate( 'Y-m-d H:i:s', strtotime( $start_date ) ),
				'end_date_gmt'   => gmdate( 'Y-m-d H:i:s', strtotime( $end_date ) ),
				'subtotals'      => array(
					'subscriptions'        => $item['new_subscriptions_count'] ?? 0,
					'subs_revenue'         => $item['new_orders_revenue'] ?? 0,
					'renewals'             => $item['renewed_count'] ?? 0,
					'renewal_revenue'      => $item['renewed_revenue'] ?? 0,
					'cancellations'        => $item['cancelled_count'] ?? 0,
					'cancellation_revenue' => $item['cancelled_revenue'] ?? 0,
				),
			);
		}

		return $this->success_response( array( 'items' => $final_data ), 'Dashboard Performance Data Fetched Successfully' );
	}

	/**
	 * Retrieves recent subscriptions data for the dashboard.
	 *
	 * @return array Recent subscriptions data in the expected response format.
	 */
	public function get_recent_subscriptions() {
		$subscriptions = $this->subscriptions_db->read( array(), 5, 0, 'id', 'DESC' );
		$data          = array();

		foreach ( $subscriptions as $subscription_data ) {
			$user_id    = $subscription_data['user_id'];
			$user       = get_user_by( 'id', $user_id );
			$first_name = $user instanceof \WP_User ? $user->first_name : '';
			$last_name  = $user instanceof \WP_User ? $user->last_name : '';

			// Format amount with billing period
			$subscription       = new Subscription( $subscription_data['id'] );
			$formatted_amount   = wc_price( $subscription_data['totals'], array( 'currency' => $subscription_data['currency'] ) );
			$billing_frequency  = $subscription->get_meta( 'billing_frequency' ) ?: 1;
			$billing_interval   = $subscription->get_meta( 'billing_interval' ) ?: 3;
			$interval_string    = \Sublium_WCS\Includes\Helpers\Dates::get_billing_interval_string( $billing_interval );
			$period_text        = \Sublium_WCS\Includes\Helpers\Data::get_billing_period_text( $billing_frequency, $interval_string );
			$amount_with_period = $formatted_amount . ' / ' . $period_text;

			$data[] = array(
				'id'           => $subscription_data['id'],
				'contact_name' => $first_name . ' ' . $last_name,
				'date'         => $subscription_data['created_at'],
				'amount'       => $amount_with_period,
				'status'       => $subscription_data['status'],
			);
		}

		return $this->success_response(
			array(
				'items'  => $data,
				'limit'  => 5,
				'offset' => 0,
			),
			__( 'Recent Subscriptions Fetched Successfully', 'sublium-subscriptions-for-woocommerce' )
		);
	}

	/**
	 * Retrieves conversion activity data for the dashboard.
	 *
	 * @return array Conversion activity data in the expected response format.
	 */
	public function get_conversion_activity() {
		$data = $this->get_activity_data();
		$data = $this->get_formatted_subscription_activity( $data );

		return $this->success_response(
			array(
				'items'  => $data,
				'limit'  => 10,
				'offset' => 0,
			),
			__( 'Conversion Activity Fetched Successfully', 'sublium-subscriptions-for-woocommerce' )
		);
	}

	public function get_activity_data( $last_activity_id = '' ) {
		global $wpdb;
		$condition = ! empty( $last_activity_id ) ? $wpdb->prepare( ' AND activity.id < %d', absint( $last_activity_id ) ) : '';

		return $wpdb->get_results( $wpdb->prepare( "SELECT activity.*, subscription.user_id as sid FROM {$wpdb->prefix}sublium_wcs_subscription_activity AS activity JOIN {$wpdb->prefix}sublium_wcs_subscriptions AS subscription ON activity.subscription_id = subscription.id WHERE 1=1 " . esc_sql( $condition ) . ' ORDER BY activity.id DESC LIMIT %d OFFSET %d', 10, 0 ), ARRAY_A ); //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public function get_allowed_activity_data() {
		return array(
			SubscriptionHelper::ACTIVITY_ACTION['CREATED'] => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
			SubscriptionHelper::ACTIVITY_ACTION['FAILED']  => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL'],
			SubscriptionHelper::ACTIVITY_ACTION['MODIFIED'] => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['STATUS'],
			SubscriptionHelper::ACTIVITY_ACTION['COMPLETED'] => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['UPGRADE'],
		);
	}

	public function get_formatted_subscription_activity( $activities = array(), $result = array() ) {
		if ( empty( $activities ) ) {
			return $result;
		}
		$subscribers  = array_column( $activities, 'sid' );
		$users        = array_column( $activities, 'user_id' );
		$users        = array_unique( array_merge( $subscribers, $users ) );
		$users_data   = Utility::get_users_data( $users );
		$allowed_data = $this->get_allowed_activity_data();

		foreach ( $activities as $activity ) {
			// Stop if we have enough results
			if ( count( $result ) >= 10 ) {
				break;
			}

			$object_type = intval( $activity['object_type'] );
			$action      = intval( $activity['action'] );

			/** If action is not allowed, then skip */
			if ( ! isset( $allowed_data[ $action ] ) || $allowed_data[ $action ] !== $object_type ) {
				continue;
			}

			$data      = SubscriptionHelper::get_subscription_activity_readable_text( $activity );
			$new_value = isset( $data['new_value'] ) ? intval( $data['new_value'] ) : 0;

			/** If status is changed and not to cancelled or restarted, then skip */
			if ( SubscriptionHelper::ACTIVITY_OBJECT_TYPE['STATUS'] === $object_type && ! in_array( $new_value, array( 3, 10 ), true ) ) {
				continue;
			}

			$user_id      = $data['user_id'] ?? 0;
			$object_types = array(
				SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL'],
				SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
				SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_ORDER'],
				SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT'],
				SubscriptionHelper::ACTIVITY_OBJECT_TYPE['UPGRADE_PAYMENT'],
			);

			$amount = '';
			if ( ! empty( $activity['object_id'] ) && in_array( intval( $activity['object_type'] ), $object_types, true ) ) {
				$order_id = $activity['object_id'] ?? null;
				$order    = wc_get_order( $order_id );
				$amount   = $order instanceof \WC_Order ? $order->get_total() : 0;
			}
			$upgrade_data = ! empty( $data['data'] ) ? $data['data'] : array();
			if ( empty( $amount ) && ! empty( $upgrade_data['amount'] ) ) {
				$amount = $upgrade_data['amount'] ?? 0;
			}

			$result[] = array(
				'id'              => $activity['id'],
				'user'            => $users_data[ $user_id ] ?? array(),
				'subscriber'      => $users_data[ $activity['sid'] ] ?? array(),
				'object_type'     => $activity['object_type'],
				'action'          => $data['action'],
				'action_text'     => $data['action_text'],
				'subscription_id' => $activity['subscription_id'],
				'date'            => $activity['created_at'],
				'amount'          => $amount,
				'user_id'         => $user_id,
				'user_type'       => $data['user_type'] ?? '',
				'user_type_label' => $data['user_type_label'] ?? '',
				'new_value_label' => $data['new_value_label'] ?? '',
				'old_value_label' => $data['old_value_label'] ?? '',
			);
		}

		// If we still need more results, fetch more data recursively
		if ( count( $result ) < 10 && ! empty( $activities ) ) {
			$last_activity   = end( $activities );
			$more_activities = $this->get_activity_data( $last_activity['id'] );

			// Only recurse if we have more data to process
			if ( ! empty( $more_activities ) ) {
				$result = $this->get_formatted_subscription_activity( $more_activities, $result );
			}
		}

		return $result;
	}


	/**
	 * Calculates the percentage delta between a current and previous value.
	 *
	 * @param float $current The current value.
	 * @param float $previous The previous value.
	 *
	 * @return float The percentage delta between the current and previous values.
	 */
	public function calculate_delta( $current, $previous ) {
		// Handle case where previous value is 0
		if ( $previous == 0 ) {
			// For negative current value, return negative percentage
			if ( $current < 0 ) {
				return Utility::round( -100 );
			}
			// For positive current value, return positive percentage
			if ( $current > 0 ) {
				return Utility::round( 100 );
			}
			// If current is also 0, return 0
			return 0;
		}

		// Calculate percentage change
		$delta = ( ( $current - $previous ) / abs( $previous ) ) * 100;

		return Utility::round( $delta );
	}

	/**
	 * Formats a monetary amount with the appropriate currency symbol and number formatting.
	 *
	 * @param float $amount The monetary amount to be formatted.
	 * @param bool  $with_decimal_span Whether to wrap decimal part in span for styling.
	 *
	 * @return string The formatted monetary amount with currency symbol.
	 */
	public function format_price( $amount, $with_decimal_span = false ) {
		if ( empty( $amount ) ) {
			$amount = 0;
		}

		// Apply currency conversion before formatting
		$converted_amount = \Sublium_WCS\compatibilities\Compatibility::get_fixed_currency_price( $amount );

		// Get the fully formatted price using WooCommerce's formatting
		$formatted_price = wc_price( $converted_amount );

		// If decimal span formatting is not requested, return the standard formatted price
		if ( ! $with_decimal_span ) {
			return $formatted_price;
		}

		// Remove HTML tags to get clean text for parsing
		$clean_price = wp_strip_all_tags( $formatted_price );

		// Get WooCommerce currency settings
		$decimal_separator = wc_get_price_decimal_separator();
		$decimals          = wc_get_price_decimals();

		// If no decimals are configured, return the original formatted price
		if ( $decimals === 0 ) {
			return $formatted_price;
		}

		// Find the last occurrence of decimal separator
		$decimal_separator_index = strrpos( $clean_price, $decimal_separator );

		// If no decimal separator found, return original formatted price
		if ( $decimal_separator_index === false ) {
			return $formatted_price;
		}

		// Split the clean price into integer and decimal parts
		$integer_part = substr( $clean_price, 0, $decimal_separator_index );
		$decimal_part = substr( $clean_price, $decimal_separator_index + 1 );

		// Build the final formatted price with decimal span
		$result = $integer_part . $decimal_separator . '<span class="fk-analytics__amount-decimal">' . $decimal_part . '</span>';

		return $result;
	}
}
