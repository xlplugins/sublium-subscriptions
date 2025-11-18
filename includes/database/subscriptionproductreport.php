<?php

namespace Sublium_WCS\Includes\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\database as DatabaseAbstract;

/**
 * Class for managing subscription product report table
 */
class SubscriptionProductReport extends DatabaseAbstract {

	/**
	 * Get table name
	 *
	 * @return string
	 */
	protected function get_table_name() {
		global $wpdb;

		return $wpdb->prefix . 'sublium_wcs_subscription_product_report';
	}
	/**
	 * Create table if not exists
	 */
	public function create_table() {
		$this->create_db_table(
			"CREATE TABLE {$this->get_table_name()} (
            `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
			`date` DATE NOT NULL COMMENT 'Date in Ymd format',
			`pid` BIGINT(20) UNSIGNED NOT NULL COMMENT 'Product ID',
			`new_count` INT(10) UNSIGNED DEFAULT 0,
			`new_renewal` INT(10) UNSIGNED DEFAULT 0,
			`subscription_count` INT(10) UNSIGNED DEFAULT 0 COMMENT 'Total active subscriptions for the product',
			`subscriptions_product_qty` INT(10) UNSIGNED DEFAULT 0 COMMENT 'Total quantity of subscriptions for the product',
			`mrr` DECIMAL(10,2) DEFAULT 0.00 COMMENT 'Monthly Recurring Revenue',
            `arr` DECIMAL(10,2) DEFAULT 0.00 COMMENT 'Annual Recurring Revenue',
			PRIMARY KEY (`id`),
			KEY `date` (`date`),
			KEY `pid` (`pid`)
        ) {$this->charset_collate};"
		);
	}

	/**
	 * Map data types
	 */
	public function map_data_types( $data, $is_update = false ) {
		$data['date']                      = isset( $data['date'] ) ? $data['date'] : 0;
		$data['pid']                       = isset( $data['pid'] ) ? (int) $data['pid'] : 0;
		$data['new_count']                 = isset( $data['new_count'] ) ? (int) $data['new_count'] : 0;
		$data['new_renewal']               = isset( $data['new_renewal'] ) ? (int) $data['new_renewal'] : 0;
		$data['subscription_count']        = isset( $data['subscription_count'] ) ? (int) $data['subscription_count'] : 0;
		$data['subscriptions_product_qty'] = isset( $data['subscriptions_product_qty'] ) ? (int) $data['subscriptions_product_qty'] : 0;
		$data['mrr']                       = isset( $data['mrr'] ) ? (float) $data['mrr'] : 0.00;
		$data['arr']                       = isset( $data['arr'] ) ? (float) $data['arr'] : 0.00;

		return $data;
	}

	/**
	 * Get field types for prepared statements
	 *
	 * @return array
	 */
	protected function get_field_types() {
		return array(
			'id'                        => '%d',
			'date'                      => '%d',
			'pid'                       => '%d',
			'new_count'                 => '%d',
			'new_renewal'               => '%d',
			'subscription_count'        => '%d',
			'subscriptions_product_qty' => '%d',
			'mrr'                       => '%f',
			'arr'                       => '%f',
		);
	}

	public function bulk_insert( $items ) {
		if ( empty( $items ) ) {
			return array();
		}

		global $wpdb;

		$values_sql = array();

		foreach ( $items as $item ) {
			// Map the data types and get the values
			$mapped_data = $this->map_data_types( $item );

			// Build each row's VALUES clause using wpdb->prepare for proper escaping
			$values_sql[] = $wpdb->prepare(
				'(%s, %d, %d, %d, %d, %d, %f, %f)',
				$mapped_data['date'],
				$mapped_data['pid'],
				$mapped_data['new_count'],
				$mapped_data['new_renewal'],
				$mapped_data['subscription_count'],
				$mapped_data['subscriptions_product_qty'],
				$mapped_data['mrr'],
				$mapped_data['arr']
			);
		}

		if ( empty( $values_sql ) ) {
			return array();
		}

		// Build the final query with properly prepared values
		$query = sprintf(
			'INSERT INTO %s (`date`, `pid`, `new_count`, `new_renewal`, `subscription_count`, `subscriptions_product_qty`, `mrr`, `arr`) VALUES %s',
			esc_sql( $this->get_table_name() ),
			implode( ', ', $values_sql )
		);

		// Execute the bulk insert
		$result = $wpdb->query( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Safe: table name is escaped, all values are prepared individually

		return $result;
	}
}
