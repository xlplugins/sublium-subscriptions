<?php

namespace Sublium_WCS\Includes\Controller\Analytics;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use DateTime;
use Sublium_WCS\Includes\database as DB;

class DailySummary {

	private const OPTION_KEY = 'sublium_normalize';
	protected $wpdb;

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

		return $normalize_data['daily'];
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

		$normalize_data['daily'] = $date;

		return update_option( self::OPTION_KEY, $normalize_data );
	}


	/**
	 * Check if we have any subscription data for the given date
	 *
	 * @param string $date Date to check in Y-m-d format
	 *
	 * @return bool True if data exists
	 */
	public function process( $date, $force = false ) {
		global $wpdb;
		$subscription_table = $wpdb->prefix . 'sublium_wcs_subscriptions';

		$instance = new DB\SubscriptionDailySummary();

		/** Check if any subscription ever created */
		$has_data = $wpdb->get_var( $wpdb->prepare( 'SELECT MIN(`id`) as `id` FROM ' . esc_sql( $subscription_table ) . ' LIMIT 0,1' ) );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( empty( $has_data ) ) {
			$data = array( 'summary_date' => $date );
			$instance->create( $data );

			return true;
		}

		if ( $force ) {
			$date_start = date( 'Y-m-d 00:00:00', strtotime( $date ) );//phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
			$date_end   = $date;
		} else {
			$date_start = $date . ' 00:00:00';
			$date_end   = $date . ' 23:59:59';
		}

		// Initialize base data array
		$data = array( 'summary_date' => $date );

		$daily_data = $instance->get_daily_data( $data, $date_start, $date_end );

		$additional_data = apply_filters( 'sublium_wcs_before_daily_summary', $data, $date_start, $date_end );

		// Ensure additional_data is an array
		if ( ! is_array( $additional_data ) ) {
			$additional_data = array();
		}

		// Set default values if not present
		$additional_data['formats'] = isset( $additional_data['formats'] ) ? $additional_data['formats'] : array();
		$additional_data['data']    = isset( $additional_data['data'] ) ? $additional_data['data'] : array();

		$formats = array_merge( array( '%s' ), $additional_data['formats'], $daily_data['formats'] );

		if ( is_array( $additional_data['data'] ) ) {
			$data = array_merge( $data, $additional_data['data'], $daily_data['data'] );
		}

		$date = new DateTime( $date );
		$date = $date->format( 'Y-m-d' );

		$existing_record = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}sublium_wcs_subscription_daily_summary WHERE summary_date = %s", $date ), ARRAY_A );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( ! empty( $existing_record['id'] ) ) {
			$instance->update_single( $existing_record['id'], $data, $formats );
		} else {
			$instance->create( $data );
		}

		return true;
	}
}
