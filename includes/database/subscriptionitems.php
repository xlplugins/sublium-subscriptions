<?php

namespace Sublium_WCS\Includes\database;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\database;

class Subscriptionitems extends database {

	protected function get_table_name() {
		global $wpdb;

		return $wpdb->prefix . 'sublium_wcs_subscription_items';
	}

	/**
	 * Function to create table if not exists
	 */
	public function create_table() {
		global $wpdb;
		$this->create_db_table(
			"CREATE TABLE {$wpdb->prefix}sublium_wcs_subscription_items (
		    id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
		    subscription_id INT(10) UNSIGNED DEFAULT NULL,
		    item_type TINYINT(2) UNSIGNED DEFAULT 1 COMMENT '1: Product, 2: Shipping, 3: Tax, 4: Fee, 5: Coupon',
		    base_totals DECIMAL(13,4) DEFAULT 0,
		    product_id BIGINT(20) UNSIGNED DEFAULT 0,
		    variation_id BIGINT(20) UNSIGNED DEFAULT 0,
		    quantity SMALLINT(5) UNSIGNED DEFAULT 0,
		    plan_id MEDIUMINT UNSIGNED DEFAULT 0,
		    item_data LONGTEXT,
		    mrr DECIMAL(10,2) DEFAULT 0.00 COMMENT 'Monthly Recurring Revenue',
            arr DECIMAL(10,2) DEFAULT 0.00 COMMENT 'Annual Recurring Revenue',
		    PRIMARY KEY (id),
		    KEY subscription_id (subscription_id),
		    KEY item_type (item_type)
		) {$this->charset_collate};"
		);
	}

	protected function map_data_types( $data, $is_update = false ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$item_type    = isset( $data['item_type'] ) ? (int) $data['item_type'] : 1;
		$plan_id      = 0;
		$product_id   = 0;
		$quantity     = 0;
		$base_totals  = 0;
		$variation_id = 0;
		if ( $item_type === 1 && ! empty( $data['item_data'] ) ) {
			if ( ! empty( $data['item_data']['plan'] ) ) {
				$plan_id = (int) $data['item_data']['plan'];
			}
			if ( ! empty( $data['item_data']['product_id'] ) ) {
				$product_id = (int) $data['item_data']['product_id'];
			}
			if ( ! empty( $data['item_data']['quantity'] ) ) {
				$quantity = (int) $data['item_data']['quantity'];
			}
			if ( ! empty( $data['item_data']['total'] ) ) {

				$base_totals = (float) $data['item_data']['total'] * $quantity;
			}
			if ( ! empty( $data['item_data']['variation_id'] ) ) {
				$variation_id = (int) $data['item_data']['variation_id'];
			}
		}

		return array( // phpcs:ignore Generic.PHP.Syntax.PHPSyntax
			'subscription_id' => isset( $data['subscription_id'] ) ? (int) $data['subscription_id'] : 0,
			'item_type'       => $item_type,
			'base_totals'     => isset( $data['base_totals'] ) ? (float) $data['base_totals'] : $base_totals,
			'product_id'      => $product_id,
			'variation_id'    => $variation_id,
			'quantity'        => $quantity,
			'plan_id'         => $plan_id,
			'mrr'             => isset( $data['mrr'] ) ? (float) $data['mrr'] : 0,
			'arr'             => isset( $data['arr'] ) ? (float) $data['arr'] : 0,
			'item_data'       => isset( $data['item_data'] ) ? wp_json_encode( $data['item_data'] ) : '',
		);
	}

	protected function get_field_types() {
		return array(
			'subscription_id' => '%d',
			'item_type'       => '%d',
			'base_totals'     => '%f',
			'product_id'      => '%d',
			'variation_id'    => '%d',
			'quantity'        => '%d',
			'plan_id'         => '%d',
			'item_data'       => '%s',
			'mrr'             => '%f',
			'arr'             => '%f',
		);
	}

	public function get_subscription_items( $subscription_id ) {
		return $this->read( array( 'subscription_id' => $subscription_id ) );
	}

	/**
	 * Bulk insert subscription items
	 *
	 * @param array $items Array of items to insert
	 * @param int   $subscription_id Subscription ID
	 *
	 * @return array Array of insert results
	 */
	public function bulk_inserts( $items, $subscription_id = null ) {
		global $wpdb;
		if ( empty( $items ) ) {
			return array();
		}

		$values_sql   = array();
		$query_values = array();

		foreach ( $items as $item ) {
			// Ensure subscription_id is set
			$item['subscription_id'] = $subscription_id;
			// Map the data types and get the values
			$mapped_data = $this->map_data_types( $item );

			// Build each row's VALUES clause using wpdb->prepare for proper escaping
			$values_sql[] = $wpdb->prepare(
				'(%d, %d, %f, %d, %d, %d, %d, %s, %f, %f)',
				$mapped_data['subscription_id'],
				$mapped_data['item_type'],
				$mapped_data['base_totals'],
				$mapped_data['product_id'],
				$mapped_data['variation_id'],
				$mapped_data['quantity'],
				$mapped_data['plan_id'],
				$mapped_data['item_data'],
				$mapped_data['mrr'],
				$mapped_data['arr']
			);

			// Store values for return
			$query_values[] = $mapped_data;
		}

		if ( empty( $values_sql ) ) {
			return array();
		}

		// Build the final query with properly prepared values
		$query = sprintf(
			'INSERT INTO %s (subscription_id, item_type, base_totals, product_id, variation_id, quantity, plan_id, item_data, mrr, arr) VALUES %s',
			esc_sql( $this->get_table_name() ),
			implode( ', ', $values_sql )
		);

		// Execute the bulk insert
		$result = $wpdb->query( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Safe: table name is escaped, all values are prepared individually

		return $result !== false ? $query_values : array();
	}
}
