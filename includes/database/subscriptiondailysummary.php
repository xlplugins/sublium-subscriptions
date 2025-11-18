<?php

namespace Sublium_WCS\Includes\database;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\database;

class SubscriptionDailySummary extends Database {

	public function create_table() {
		$this->create_db_table(
			"CREATE TABLE {$this->get_table_name()} (
		        id MEDIUMINT UNSIGNED NOT NULL AUTO_INCREMENT,
		        summary_date DATE NOT NULL,
		        new_orders_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
		        new_orders_revenue DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
				new_subscriptions_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
				new_subscriptions_mrr DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
				new_subscriptions_arr DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
				renewed_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
		        renewed_revenue DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
		        trialing_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
		        trialing_revenue DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
		        resubscribed_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
		        resubscribed_revenue DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
				installments_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
				installments_revenue DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
				disputed_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
		        disputed_revenue DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
				refund_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
		        refund_revenue DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
		        recovered_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
		        recovered_revenue DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
				upgrades_revenue DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
				upgrades_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
				upgrades_mrr DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
				upgrades_arr DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
				downgrades_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
				downgrades_mrr DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
				downgrades_arr DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
		        unpaid_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
		        unpaid_mrr DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
		        unpaid_arr DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
		        paused_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
		        paused_mrr DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
				paused_arr DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
		        cancelled_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
		        cancelled_mrr DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
		        cancelled_arr DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
				zero_day_churn_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
				zero_day_churn_mrr DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
				zero_day_churn_arr DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
		        subscriber_new_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
		        subscriber_reactivated_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
		        subscriber_resumed_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
		        subscriber_paused_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
				subscriber_churned_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
				subscriber_expired_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
		        PRIMARY KEY (id),
		        KEY summary_date (summary_date)
		    ) {$this->charset_collate};"
		);
	}

	protected function get_table_name() {
		global $wpdb;

		return $wpdb->prefix . 'sublium_wcs_subscription_daily_summary';
	}

	protected function map_data_types( $data, $is_update = false ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return array(
			'summary_date'                 => isset( $data['summary_date'] ) ? sanitize_text_field( $data['summary_date'] ) : current_time( 'Y-m-d' ),
			'new_orders_count'             => isset( $data['new_orders_count'] ) ? (int) $data['new_orders_count'] : 0,
			'new_orders_revenue'           => isset( $data['new_orders_revenue'] ) ? (float) $data['new_orders_revenue'] : 0.00,
			'new_subscriptions_count'      => isset( $data['new_subscriptions_count'] ) ? (int) $data['new_subscriptions_count'] : 0,
			'new_subscriptions_mrr'        => isset( $data['new_subscriptions_mrr'] ) ? (float) $data['new_subscriptions_mrr'] : 0.00,
			'new_subscriptions_arr'        => isset( $data['new_subscriptions_arr'] ) ? (float) $data['new_subscriptions_arr'] : 0.00,
			'renewed_count'                => isset( $data['renewed_count'] ) ? (int) $data['renewed_count'] : 0,
			'renewed_revenue'              => isset( $data['renewed_revenue'] ) ? (float) $data['renewed_revenue'] : 0.00,
			'trialing_count'               => isset( $data['trialing_count'] ) ? (int) $data['trialing_count'] : 0,
			'trialing_revenue'             => isset( $data['trialing_revenue'] ) ? (float) $data['trialing_revenue'] : 0.00,
			'resubscribed_count'           => isset( $data['resubscribed_count'] ) ? (int) $data['resubscribed_count'] : 0,
			'resubscribed_revenue'         => isset( $data['resubscribed_revenue'] ) ? (float) $data['resubscribed_revenue'] : 0.00,
			'installments_count'           => isset( $data['installments_count'] ) ? (int) $data['installments_count'] : 0,
			'installments_revenue'         => isset( $data['installments_revenue'] ) ? (float) $data['installments_revenue'] : 0.00,
			'disputed_count'               => isset( $data['disputed_count'] ) ? (int) $data['disputed_count'] : 0,
			'disputed_revenue'             => isset( $data['disputed_revenue'] ) ? (float) $data['disputed_revenue'] : 0.00,
			'refund_count'                 => isset( $data['refund_count'] ) ? (int) $data['refund_count'] : 0,
			'refund_revenue'               => isset( $data['refund_revenue'] ) ? (float) $data['refund_revenue'] : 0.00,
			'recovered_count'              => isset( $data['recovered_count'] ) ? (int) $data['recovered_count'] : 0,
			'recovered_revenue'            => isset( $data['recovered_revenue'] ) ? (float) $data['recovered_revenue'] : 0.00,
			'upgrades_count'               => isset( $data['upgrades_count'] ) ? (int) $data['upgrades_count'] : 0,
			'upgrades_revenue'             => isset( $data['upgrades_revenue'] ) ? (float) $data['upgrades_revenue'] : 0.00,
			'upgrades_mrr'                 => isset( $data['upgrades_mrr'] ) ? (float) $data['upgrades_mrr'] : 0.00,
			'upgrades_arr'                 => isset( $data['upgrades_arr'] ) ? (float) $data['upgrades_arr'] : 0.00,
			'downgrades_count'             => isset( $data['downgrades_count'] ) ? (int) $data['downgrades_count'] : 0,
			'downgrades_mrr'               => isset( $data['downgrades_mrr'] ) ? (float) $data['downgrades_mrr'] : 0.00,
			'downgrades_arr'               => isset( $data['downgrades_arr'] ) ? (float) $data['downgrades_arr'] : 0.00,
			'unpaid_count'                 => isset( $data['unpaid_count'] ) ? (int) $data['unpaid_count'] : 0,
			'unpaid_mrr'                   => isset( $data['unpaid_mrr'] ) ? (float) $data['unpaid_mrr'] : 0.00,
			'unpaid_arr'                   => isset( $data['unpaid_arr'] ) ? (float) $data['unpaid_arr'] : 0.00,
			'paused_count'                 => isset( $data['paused_count'] ) ? (int) $data['paused_count'] : 0,
			'paused_mrr'                   => isset( $data['paused_mrr'] ) ? (float) $data['paused_mrr'] : 0.00,
			'paused_arr'                   => isset( $data['paused_arr'] ) ? (float) $data['paused_arr'] : 0.00,
			'cancelled_count'              => isset( $data['cancelled_count'] ) ? (int) $data['cancelled_count'] : 0,
			'cancelled_mrr'                => isset( $data['cancelled_mrr'] ) ? (float) $data['cancelled_mrr'] : 0.00,
			'cancelled_arr'                => isset( $data['cancelled_arr'] ) ? (float) $data['cancelled_arr'] : 0.00,
			'zero_day_churn_count'         => isset( $data['zero_day_churn_count'] ) ? (int) $data['zero_day_churn_count'] : 0,
			'zero_day_churn_mrr'           => isset( $data['zero_day_churn_mrr'] ) ? (float) $data['zero_day_churn_mrr'] : 0.00,
			'zero_day_churn_arr'           => isset( $data['zero_day_churn_arr'] ) ? (float) $data['zero_day_churn_arr'] : 0.00,
			'subscriber_new_count'         => isset( $data['subscriber_new_count'] ) ? (int) $data['subscriber_new_count'] : 0,
			'subscriber_reactivated_count' => isset( $data['subscriber_reactivated_count'] ) ? (int) $data['subscriber_reactivated_count'] : 0,
			'subscriber_resumed_count'     => isset( $data['subscriber_resumed_count'] ) ? (int) $data['subscriber_resumed_count'] : 0,
			'subscriber_paused_count'      => isset( $data['subscriber_paused_count'] ) ? (int) $data['subscriber_paused_count'] : 0,
			'subscriber_churned_count'     => isset( $data['subscriber_churned_count'] ) ? (int) $data['subscriber_churned_count'] : 0,
			'subscriber_expired_count'     => isset( $data['subscriber_expired_count'] ) ? (int) $data['subscriber_expired_count'] : 0,
		);
	}

	protected function get_field_types() {
		return array(
			'summary_date'                 => '%s',
			'new_orders_count'             => '%d',
			'new_orders_revenue'           => '%f',
			'new_subscriptions_count'      => '%d',
			'new_subscriptions_mrr'        => '%f',
			'new_subscriptions_arr'        => '%f',
			'renewed_count'                => '%d',
			'renewed_revenue'              => '%f',
			'trialing_count'               => '%d',
			'trialing_revenue'             => '%f',
			'resubscribed_count'           => '%d',
			'resubscribed_revenue'         => '%f',
			'installments_count'           => '%d',
			'installments_revenue'         => '%f',
			'disputed_count'               => '%d',
			'disputed_revenue'             => '%f',
			'refund_count'                 => '%d',
			'refund_revenue'               => '%f',
			'recovered_count'              => '%d',
			'recovered_revenue'            => '%f',
			'upgrades_count'               => '%d',
			'upgrades_revenue'             => '%f',
			'upgrades_mrr'                 => '%f',
			'upgrades_arr'                 => '%f',
			'downgrades_count'             => '%d',
			'downgrades_mrr'               => '%f',
			'downgrades_arr'               => '%f',
			'unpaid_count'                 => '%d',
			'unpaid_mrr'                   => '%f',
			'unpaid_arr'                   => '%f',
			'paused_count'                 => '%d',
			'paused_mrr'                   => '%f',
			'paused_arr'                   => '%f',
			'cancelled_count'              => '%d',
			'cancelled_mrr'                => '%f',
			'cancelled_arr'                => '%f',
			'zero_day_churn_count'         => '%d',
			'zero_day_churn_mrr'           => '%f',
			'zero_day_churn_arr'           => '%f',
			'subscriber_new_count'         => '%d',
			'subscriber_reactivated_count' => '%d',
			'subscriber_resumed_count'     => '%d',
			'subscriber_paused_count'      => '%d',
			'subscriber_churned_count'     => '%d',
			'subscriber_expired_count'     => '%d',
		);
	}

	public function get( $date ) {
		global $wpdb;
		$result = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . esc_sql( $this->table ) . ' WHERE summary_date = %s', $date ), ARRAY_A );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $result ? $this->get_results( array( $result ) )[0] : null;
	}

	/**
	 * Get count of expired subscribers
	 *
	 * @param string $date_start Start date to check against (format: Y-m-d)
	 * @param string $date_end End date to check against (format: Y-m-d)
	 *
	 * @return int Count of expired subscribers
	 */
	public function get_daily_data( $data, $date_start = '', $date_end = '' ) {
		if ( empty( $date_start ) || empty( $date_end ) ) {
			return array();
		}
		global $wpdb;

		$date_start = gmdate( 'Y-m-d', strtotime( $date_start ) );
		$date_end   = gmdate( 'Y-m-d', strtotime( $date_end ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$expired_users = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT user_id
			FROM {$wpdb->prefix}sublium_wcs_subscriptions
			WHERE user_id IS NOT NULL
			AND end_date IS NOT NULL
			GROUP BY user_id
			HAVING MAX(end_date) BETWEEN %s AND %s",
				$date_start,
				$date_end
			)
		); //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		// Get count of expired subscribers
		$subscribers_data['subscriber_expired_count'] = count( $expired_users );
		return array(
			'formats' => array( '%d' ),
			'data'    => array_merge( $data, $subscribers_data ),
		);
	}
}
