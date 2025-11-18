<?php

namespace Sublium_WCS\Includes\database;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\database;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;
use Sublium_WCS\Includes\Logger;

class SubscriptionCumulativeSummary extends Database {

	public function create_table() {
		$this->create_db_table(
			"CREATE TABLE {$this->get_table_name()} (
		        id MEDIUMINT UNSIGNED NOT NULL AUTO_INCREMENT,
		        summary_date DATE NOT NULL,
		        active_subscriptions_count INT UNSIGNED NOT NULL DEFAULT 0,
		        active_subscriptions_mrr DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
		        active_subscriptions_arr DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
				active_subscriber_count INT UNSIGNED NOT NULL DEFAULT 0,
		        PRIMARY KEY (id),
		        KEY summary_date (summary_date)
		    ) {$this->charset_collate};"
		);
	}

	protected function get_table_name() {
		global $wpdb;

		return $wpdb->prefix . 'sublium_wcs_subscription_cumulative_summary';
	}

	protected function map_data_types( $data, $is_update = false ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return array(
			'summary_date'               => isset( $data['summary_date'] ) ? sanitize_text_field( $data['summary_date'] ) : current_time( 'Y-m-d' ),
			'active_subscriptions_count' => isset( $data['active_subscriptions_count'] ) ? (int) $data['active_subscriptions_count'] : 0,
			'active_subscriptions_mrr'   => isset( $data['active_subscriptions_mrr'] ) ? (float) $data['active_subscriptions_mrr'] : 0.00,
			'active_subscriptions_arr'   => isset( $data['active_subscriptions_arr'] ) ? (float) $data['active_subscriptions_arr'] : 0.00,
			'active_subscriber_count'    => isset( $data['active_subscriber_count'] ) ? (int) $data['active_subscriber_count'] : 0,
		);
	}

	protected function get_field_types() {
		return array(
			'summary_date'               => '%s',
			'active_subscriptions_count' => '%d',
			'active_subscriptions_mrr'   => '%f',
			'active_subscriptions_arr'   => '%f',
			'active_subscriber_count'    => '%d',
		);
	}

	/**
	 * Get combined daily and cumulative data optimized for large databases
	 *
	 * @param string $date_end Target date for cumulative calculation
	 *
	 * @return array Combined subscription and subscriber data
	 */
	public function get_cumulative_data( $date_end = '' ) {
		if ( empty( $date_end ) ) {
			return array();
		}

		$date_end = gmdate( 'Y-m-d H:i:s', strtotime( $date_end ) );

		// Get subscribers data
		$subscribers_data = $this->get_subscribers_data( $date_end );

		// Get MRR/ARR data
		$mrr_arr_data = $this->get_mrr_arr_data( $date_end );

		// Merge all data into a single array
		return array_merge( $subscribers_data, $mrr_arr_data );
	}

	/**
	 * Get MRR and ARR data up to a specific date
	 *
	 * @param $date_end
	 *
	 * @return array|mixed|\stdClass
	 */
	public function get_mrr_arr_data( $date_end = '' ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT
		COUNT(`id`) AS active_subscriptions_count,
		COALESCE(SUM(`mrr`), 0) AS active_subscriptions_mrr,
		COALESCE(SUM(`arr`), 0) AS active_subscriptions_arr
	FROM `{$wpdb->prefix}sublium_wcs_subscriptions`
	WHERE `status` IN (2, 3, 5)
	AND (`created_at` < %s )",
				$date_end
			),
			ARRAY_A
		); //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $results[0] ?? array();
	}

	/**
	 * Get subscriber data up to a specific date
	 *
	 * @param string $date_end Date to calculate cumulative data
	 *
	 * @return array
	 */
	public function get_subscribers_data( $date_end ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT
		COUNT(CASE WHEN status = 1 THEN 1 END) AS active_subscriber_count
	FROM {$wpdb->prefix}sublium_wcs_subscribers
	WHERE joined_date < %s",
				$date_end
			),
			ARRAY_A
		); //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $results[0] ?? array();
	}
}
