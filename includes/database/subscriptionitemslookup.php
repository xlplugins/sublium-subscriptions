<?php

namespace Sublium_WCS\Includes\database;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\database;

/**
 * Class for managing subscription items lookup table
 */
class SubscriptionItemsLookup extends database {

	public function get_table_name() {
		global $wpdb;

		return $wpdb->prefix . 'sublium_wcs_subscription_items_lookup';
	}

	/**
	 * Create table if not exists
	 */
	public function create_table() {
		$this->create_db_table(
			"CREATE TABLE {$this->get_table_name()} (
            `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            `sid` INT(10) UNSIGNED NOT NULL COMMENT 'Subscription ID',
            `date` DATE NOT NULL COMMENT 'Date Y-m-d',
            `product_id` INT(10) UNSIGNED NOT NULL COMMENT 'Product ID',
            `variation_id` INT(10) UNSIGNED NOT NULL COMMENT 'Product Variation ID',
            `qty` INT(10) UNSIGNED NOT NULL COMMENT 'Quantity',
            `plan` MEDIUMINT UNSIGNED NOT NULL COMMENT 'Plan ID',
            `base_totals` DECIMAL(13,4) NOT NULL DEFAULT 0 COMMENT 'Base Total Amount',
            `renewal` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0 COMMENT '1: Renewal, 0: Initial',
            PRIMARY KEY (`id`),
            KEY `sid` (`sid`),
			KEY `date` (`date`),
			KEY `product_id` (`product_id`),
			KEY `variation_id` (`variation_id`),
			KEY `plan` (`plan`),
			KEY `renewal` (`renewal`)
        ) {$this->charset_collate};"
		);
	}

	/**
	 * Map data types
	 */
	protected function map_data_types( $data, $is_update = false ) {
		$date = ! isset( $data['date'] ) ? current_time( 'Y-m-d' ) : $data['date'];

		$data['sid']          = isset( $data['sid'] ) ? (int) $data['sid'] : 0;
		$data['date']         = $date;
		$data['product_id']   = isset( $data['product_id'] ) ? (int) $data['product_id'] : 0;
		$data['variation_id'] = isset( $data['variation_id'] ) ? (int) $data['variation_id'] : 0;
		$data['qty']          = isset( $data['qty'] ) ? (int) $data['qty'] : 0;
		$data['plan']         = isset( $data['plan'] ) ? (int) $data['plan'] : 0;
		$data['base_totals']  = isset( $data['base_totals'] ) ? (float) $data['base_totals'] : 0.00;
		$data['renewal']      = isset( $data['renewal'] ) ? (int) $data['renewal'] : 0;

		return $data;
	}

	/**
	 * Get field types
	 */
	protected function get_field_types() {
		return array(
			'sid'          => '%d',
			'date'         => '%s',
			'product_id'   => '%d',
			'variation_id' => '%d',
			'qty'          => '%d',
			'plan'         => '%d',
			'base_totals'  => '%f',
			'renewal'      => '%d',
		);
	}

	/**
	 * Bulk insert items
	 *
	 * @param array $items Array of items to insert
	 *
	 * @return int|false Number of rows inserted or false on failure
	 */
	public function bulk_insert( $items ) {
		if ( empty( $items ) ) {
			return 0;
		}

		global $wpdb;

		$values_sql = array();

		foreach ( $items as $item ) {
			// Map the data types and get the values
			$mapped_data = $this->map_data_types( $item );

			// Build each row's VALUES clause using wpdb->prepare for proper escaping
			$values_sql[] = $wpdb->prepare(
				'(%d, %s, %d, %d, %d, %d, %f, %d)',
				$mapped_data['sid'],
				$mapped_data['date'],
				$mapped_data['product_id'],
				$mapped_data['variation_id'],
				$mapped_data['qty'],
				$mapped_data['plan'],
				$mapped_data['base_totals'],
				$mapped_data['renewal']
			);
		}

		if ( empty( $values_sql ) ) {
			return 0;
		}

		// Build the final query with properly prepared values
		$query = sprintf(
			'INSERT INTO %s (`sid`, `date`, `product_id`, `variation_id`, `qty`, `plan`, `base_totals`, `renewal`) VALUES %s',
			esc_sql( $this->get_table_name() ),
			implode( ', ', $values_sql )
		);

		// Execute the bulk insert
		$result = $wpdb->query( $query );// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Safe: table name is escaped, all values are prepared individually

		return $result;
	}
}
