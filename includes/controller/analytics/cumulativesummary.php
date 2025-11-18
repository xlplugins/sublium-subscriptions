<?php

namespace Sublium_WCS\Includes\Controller\Analytics;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use DateTime;
use Sublium_WCS\Includes\database as DB;

class CumulativeSummary {

	private const OPTION_KEY = 'sublium_normalize';

	public function __construct() {
	}

	/**
	 * Get the last processed date from options
	 *
	 * @return mixed
	 */
	public function get_last_processed_date() {
		$normalize_data = get_option(
			self::OPTION_KEY,
			array(
				'daily'      => null,
				'cumulative' => null,
			)
		);

		return $normalize_data['cumulative'];
	}

	/**
	 * Update the normalize option
	 *
	 * @param string $date Date in Y-m-d format
	 *
	 * @return bool True if option updated successfully
	 */
	public function update_normalize_option( $date ) {
		$normalize_data = get_option(
			self::OPTION_KEY,
			array(
				'daily'      => null,
				'cumulative' => null,
			)
		);

		$normalize_data['cumulative'] = $date;

		return update_option( self::OPTION_KEY, $normalize_data );
	}


	/**
	 * Process cumulative summary data for the given date
	 *
	 * @param string $date Date to process in Y-m-d format
	 * @param bool   $force Force processing even if daily data doesn't exist
	 *
	 * @return bool True if processed successfully
	 */
	public function process( $date, $force = false ) {
		global $wpdb;
		$subscription_table = $wpdb->prefix . 'sublium_wcs_subscriptions';

		$instance = new DB\SubscriptionCumulativeSummary();

		/** Check if any subscription ever created */
		$has_data = $wpdb->get_var( $wpdb->prepare( 'SELECT MIN(`id`) as `id` FROM ' . esc_sql( $subscription_table ) . ' LIMIT 0,1' ) ); //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( empty( $has_data ) ) {
			$data = array( 'summary_date' => $date );
			$instance->create( $data );

			return true;
		}

		/** Prepare data */
		if ( $force ) {
			$date_end = $date;
		} else {
			$date_end = $date . ' 23:59:59';
		}

		$data                 = $instance->get_cumulative_data( $date_end );
		$data['summary_date'] = $date;

		$date = new DateTime( $date );
		$date = $date->format( 'Y-m-d' );

		$existing_record = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}sublium_wcs_subscription_cumulative_summary WHERE summary_date = %s", $date ), ARRAY_A );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( ! empty( $existing_record['id'] ) ) {
			$instance->update( $existing_record['id'], $data );
		} else {
			$instance->create( $data );
		}

		return true;
	}
}
