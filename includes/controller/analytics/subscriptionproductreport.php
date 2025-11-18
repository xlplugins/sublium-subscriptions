<?php
declare( strict_types=1 );

namespace Sublium_WCS\Includes\Controller\Analytics;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\database as DB;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;
use Sublium_WCS\Includes\Main\Processing;
use Sublium_WCS\Includes\Logger;

class SubscriptionProductReport {

	const OPTION_KEY = 'sublium_wcs_product_report_last_processed';
	const BATCH_SIZE = 20;

	/**
	 * Get the last processed date from options
	 *
	 * @return mixed|null
	 */
	public function get_last_processed_date() {
		return \get_option( self::OPTION_KEY, null );
	}

	/**
	 * Update the last processed date option
	 *
	 * @param string $date Date in Y-m-d format
	 *
	 * @return bool True if option updated successfully
	 */
	public function update_last_processed_date( $date ) {
		return \update_option( self::OPTION_KEY, $date );
	}

	/**
	 * Set option for cumulative data processing
	 *
	 * @param string $date Date in Y-m-d format
	 * @param int    $last_processed_id Last processed product ID
	 *
	 * @return void
	 */
	public function set_for_cumulative_data( $date = '', $last_processed_id = 0 ) {
		update_option(
			Processing::OPTION_PRODUCT_REPORT,
			array(
				'date'         => $date,
				'processed_id' => $last_processed_id,
			),
			true
		);
	}

	/**
	 * Clear the cumulative data processing option
	 *
	 * @return void
	 */
	public function clear_cumulative_data_option() {
		delete_option( Processing::OPTION_PRODUCT_REPORT );
	}

	/**
	 * Main processing method for subscription product reports
	 *
	 * @param string $date Date in Y-m-d format
	 * @param bool   $force Force processing even if already processed
	 *
	 * @return bool
	 */
	public function process( $date ) {
		if ( empty( $date ) ) {
			return false;
		}

		$report_table   = new DB\SubscriptionProductReport();
		$item_lookup_db = new DB\SubscriptionItemsLookup();
		try {
			// Step 1: Process lookup table data for new subscriptions and renewals
			$lookup_data = $this->get_lookup_data_by_date( $item_lookup_db, $date );
			$this->process_lookup_data( $report_table, $lookup_data, $date );

			$this->set_for_cumulative_data( $date );

			// Update last processed date
			$this->update_last_processed_date( $date );

			return true;
		} catch ( \Exception $e ) {
			Logger::log( 'SubscriptionProductReport::process error: ' . $e->getMessage(), 'error' );

			return false;
		}
	}

	/**
	 * Process cumulative product report data in batches
	 *
	 * @param array $option_data Option data containing 'date' and 'processed_id'
	 *
	 * @return void
	 */
	public function process_cumulative_product_report( $option_data ) {
		$date       = isset( $option_data['date'] ) ? $option_data['date'] : null;
		$product_id = isset( $option_data['processed_id'] ) ? (int) $option_data['processed_id'] : 0;

		if ( empty( $date ) ) {
			$this->clear_cumulative_data_option();

			return;
		}
		$start_time                = time();
		$last_processed_product_id = $product_id;

		// Step 2: Process active subscriptions data in batches
		do {
			$last_processed_product_id = $this->process_active_subscriptions( $date, $last_processed_product_id );
			if ( 0 === $last_processed_product_id ) {
				break;
			}

			$this->set_for_cumulative_data( $date, $last_processed_product_id );

		} while ( ( time() - $start_time ) < 30 && ! Processing::memory_exceeded() );
	}

	/**
	 * Get lookup data for specific date grouped by product
	 *
	 * @param DB\SubscriptionItemsLookup $item_lookup_db
	 * @param string                     $date
	 *
	 * @return array
	 */
	private function get_lookup_data_by_date( $item_lookup_db, $date ) {
		global $wpdb;

		// Get table name - reconstruct based on known pattern
		$lookup_table = $item_lookup_db->get_table_name();
		$query        = '
			SELECT
				product_id,
				SUM(CASE WHEN renewal = 0 THEN 1 ELSE 0 END) as new_count,
				SUM(CASE WHEN renewal = 1 THEN 1 ELSE 0 END) as new_renewal
			FROM ' . esc_sql( $lookup_table ) . '
			WHERE date = %s
			GROUP BY product_id
		';

		$query = $wpdb->prepare( $query, $date ); //phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		return $wpdb->get_results( $query, \ARRAY_A ); //phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Process and insert/update lookup data into report table
	 *
	 * @param DB\SubscriptionProductReport $report_table
	 * @param array                        $lookup_data
	 * @param int                          $date_ymd
	 *
	 * @return void
	 */
	private function process_lookup_data( $report_table, $lookup_data, $date_ymd ) {
		$data_to_insert = array();
		foreach ( $lookup_data as $data ) {
			$data_to_insert[] = array(
				'pid'         => (int) $data['product_id'],
				'new_count'   => (int) $data['new_count'],
				'new_renewal' => (int) $data['new_renewal'],
				'date'        => $date_ymd,
			);
		}
		if ( ! empty( $data_to_insert ) ) {
			$report_table->bulk_insert( $data_to_insert );
		}
	}

	/**
	 * Process active subscriptions data in batches
	 *
	 * @param string $date
	 * @param int    $last_processed_product_id
	 *
	 * @return int
	 */
	private function process_active_subscriptions( $date, $last_processed_product_id = 0 ) {
		// Get distinct product data from active subscriptions with counts and quantities
		$active_products_data = $this->get_active_subscription_product_ids( $last_processed_product_id );

		if ( empty( $active_products_data ) ) {
			$this->clear_cumulative_data_option();

			return 0;
		}

		$formatted_products_data = array();

		foreach ( $active_products_data as $product_data ) {
			$formatted_products_data[ $product_data['product_id'] ] = array(
				'subscription_count'        => $product_data['total_subscription'],
				'subscriptions_product_qty' => $product_data['total_quantity'],
				'mrr'                       => $product_data['arr'],
				'arr'                       => $product_data['arr'],
			);
		}

		$products = array_keys( $formatted_products_data );

		// check if products row already exists in the report table
		$report_table = new DB\SubscriptionProductReport();

		$result = $report_table->read(
			array(
				'pid'  => array(
					'operator' => 'IN',
					'value'    => $products,
				),
				'date' => array(
					'operator' => '=',
					'value'    => $date,
				),
			),
			null,
			null,
			null,
			'DESC',
			'pid, id'
		);

		// if products id found in the result, update the data in bulk and unset it data from the formatted_products_data and then insert them report table in bulk
		foreach ( $result as $product ) {
			if ( isset( $formatted_products_data[ $product['pid'] ] ) ) {
				$report_table->update_single(
					$product['id'],
					$formatted_products_data[ $product['pid'] ],
					array(
						'%d',
						'%d',
						'%f',
						'%f',
					)
				);
				unset( $formatted_products_data[ $product['pid'] ] );
			}
		}

		if ( ! empty( $formatted_products_data ) ) {
			$report_table->bulk_insert( $this->prepare_bulk_data( $formatted_products_data, $date ) );
		}

		// return biggest no in products
		return max( array_values( $products ) );
	}

	/**
	 * Return report table bulk data
	 *
	 * @param array  $formatted_products_data
	 * @param string $date
	 *
	 * @return array
	 */
	private function prepare_bulk_data( $formatted_products_data, $date ) {
		$data = array();
		foreach ( $formatted_products_data as $product_id => $product_data ) {
			$data[] = array_merge(
				array(
					'pid'  => $product_id,
					'date' => $date,
				),
				$product_data
			);
		}

		return $data;
	}

	/**
	 * Get distinct product IDs from active subscriptions with total count and quantity sum
	 *
	 * @param int $last_processed_product_id
	 *
	 * @return array Array of product data with product_id, total_count, and total_quantity
	 */
	private function get_active_subscription_product_ids( $last_processed_product_id = 0 ) {
		global $wpdb;

		$subscription_table = $wpdb->prefix . 'sublium_wcs_subscriptions';
		$items_table        = $wpdb->prefix . 'sublium_wcs_subscription_items';

		// Active status: TRIALING=2, ACTIVE=3, OVERDUE=5 (based on requirements)
		$active_statuses = array(
			Subscription::STATUSES['TRIALING'],
			Subscription::STATUSES['ACTIVE'],
			Subscription::STATUSES['OVERDUE'],
		);

		$status_placeholders = implode( ',', array_map( 'intval', $active_statuses ) );
		$prepare_args        = array( $last_processed_product_id, self::BATCH_SIZE );

		$query   = '
			SELECT
				si.product_id,
				COUNT(DISTINCT si.subscription_id) as total_subscription,
				SUM(si.quantity) as total_quantity,
				SUM(si.mrr) as mrr,
				SUM(si.arr) as arr
			FROM ' . esc_sql( $items_table ) . ' si
			INNER JOIN ' . esc_sql( $subscription_table ) . " s ON si.subscription_id = s.id
			WHERE s.status IN ({$status_placeholders})
			AND si.product_id > %d
			AND si.item_type = 1
			GROUP BY si.product_id
			ORDER BY si.product_id ASC
			LIMIT %d
		";
		$query   = $wpdb->prepare( $query, $prepare_args ); //phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$results = $wpdb->get_results( $query, \ARRAY_A ); //phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( empty( $results ) ) {
			return array();
		}

		// Convert to the expected format with proper data types
		return array_map(
			function ( $row ) {
				return array(
					'product_id'         => (int) $row['product_id'],
					'total_subscription' => (int) $row['total_subscription'],
					'total_quantity'     => (int) $row['total_quantity'],
					'mrr'                => (float) $row['mrr'],
					'arr'                => (float) $row['arr'],
				);
			},
			$results
		);
	}
}
