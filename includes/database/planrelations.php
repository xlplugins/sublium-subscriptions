<?php

namespace Sublium_WCS\Includes\database;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\database;

/**
 * Class PlanRelations Database class for the plan relations table
 *
 * @package Sublium_WCS\Includes\database
 */
class PlanRelations extends database {

	/**
	 * Get the table name
	 *
	 * @return string
	 */
	protected function get_table_name() {
		global $wpdb;

		return $wpdb->prefix . 'sublium_wcs_plan_relations';
	}

	/**
	 * Function to create table if not exists
	 */
	public function create_table() {
		global $wpdb;
		$this->create_db_table(
			"CREATE TABLE {$wpdb->prefix}sublium_wcs_plan_relations (
            id MEDIUMINT UNSIGNED NOT NULL AUTO_INCREMENT,
            plan_id MEDIUMINT UNSIGNED NOT NULL COMMENT 'Plan ID',
            status TINYINT(1) UNSIGNED DEFAULT 1 COMMENT 'Status 1=active, 0=inactive',
            oid BIGINT(20) UNSIGNED DEFAULT 0 COMMENT 'Product id or Category id',
            vid BIGINT(20) UNSIGNED DEFAULT 0 COMMENT 'Variation ID',
            type TINYINT(1) UNSIGNED DEFAULT 1 COMMENT 'Type 1=Specific, 2=Category',
            created_at DATETIME NOT NULL COMMENT 'Created at',
            created_at_utc DATETIME NOT NULL COMMENT 'Created at UTC',
            updated_at DATETIME NOT NULL COMMENT 'Updated at',
            updated_at_utc DATETIME NOT NULL COMMENT 'Updated at UTC',
            data LONGTEXT COMMENT 'JSON encoded data',
            PRIMARY KEY (id),
            KEY idx_plan_id (plan_id),
            KEY idx_status (status),
            KEY idx_oid (oid),
            KEY idx_vid (vid),
            KEY idx_type (type),
            KEY idx_plan_lookup (plan_id, type, oid, vid),
            KEY idx_product_lookup (oid, vid, type, status),
            KEY idx_bulk_lookup (plan_id, status, type)
        ) {$this->charset_collate};"
		);
	}

	/**
	 * Map data types for database operations
	 *
	 * @param array $data The data to map
	 * @param bool  $is_update Whether this is an update operation
	 *
	 * @return array Mapped data
	 */
	protected function map_data_types( $data, $is_update = false ) {
		$plan_relation_data = array(
			'plan_id'        => isset( $data['plan_id'] ) ? (int) $data['plan_id'] : 0,
			'status'         => isset( $data['status'] ) ? (int) $data['status'] : 1,
			'oid'            => isset( $data['oid'] ) ? (int) $data['oid'] : 0,
			'vid'            => isset( $data['vid'] ) ? (int) $data['vid'] : 0,
			'type'           => isset( $data['type'] ) ? (int) $data['type'] : 1,
			'updated_at'     => isset( $data['updated_at'] ) ? sanitize_text_field( $data['updated_at'] ) : current_time( 'mysql' ),
			'updated_at_utc' => isset( $data['updated_at_utc'] ) ? sanitize_text_field( $data['updated_at_utc'] ) : gmdate( 'Y-m-d H:i:s' ),
			'data'           => ! empty( $data['data'] ) ? wp_json_encode( $data['data'] ) : '',
		);

		if ( ! $is_update ) {
			$plan_relation_data['created_at']     = isset( $data['created_at'] ) ? sanitize_text_field( $data['created_at'] ) : current_time( 'mysql' );
			$plan_relation_data['created_at_utc'] = isset( $data['created_at_utc'] ) ? sanitize_text_field( $data['created_at_utc'] ) : gmdate( 'Y-m-d H:i:s' );
		}

		return $plan_relation_data;
	}

	/**
	 * Get field types for prepared statements
	 *
	 * @return array Field type mappings
	 */
	protected function get_field_types() {
		return array(
			'plan_id'        => '%d',
			'status'         => '%d',
			'oid'            => '%d',
			'vid'            => '%d',
			'type'           => '%d',
			'created_at'     => '%s',
			'created_at_utc' => '%s',
			'updated_at'     => '%s',
			'updated_at_utc' => '%s',
			'data'           => '%s',
		);
	}

	/**
	 * Delete all relations by plan ID
	 *
	 * @param int $plan_id The plan ID to delete relations for
	 *
	 * @return int|false Number of rows deleted, or false on error
	 */
	public function delete_by_plan_id( $plan_id ) {
		if ( empty( $plan_id ) ) {
			return false;
		}

		return $this->delete_by_condition( array( 'plan_id' => $plan_id ) );
	}

	/**
	 * Delete all relations by multiple plan IDs
	 *
	 * @param array $plan_ids Array of plan IDs to delete relations for
	 *
	 * @return int|false Number of rows deleted, or false on error
	 */
	public function delete_by_plan_ids( $plan_ids ) {
		if ( empty( $plan_ids ) || ! is_array( $plan_ids ) ) {
			return false;
		}

		return $this->delete_by_condition(
			array(
				'plan_id' => array(
					'operator' => 'IN',
					'value'    => $plan_ids,
				),
			)
		);
	}
}
