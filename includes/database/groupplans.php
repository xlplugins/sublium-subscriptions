<?php

namespace Sublium_WCS\Includes\database;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\database;

class Groupplans extends database {
	/**
	 * Function to create table if not exists
	 */
	public function create_table() {
		global $wpdb;
		$this->create_db_table(
			"CREATE TABLE {$wpdb->prefix}sublium_wcs_plan_group (
            id MEDIUMINT UNSIGNED NOT NULL AUTO_INCREMENT,
            type TINYINT(2) UNSIGNED DEFAULT 2,
            title VARCHAR(190) NOT NULL,
            product_type TINYINT(1) UNSIGNED DEFAULT 1 COMMENT '1=specific, 2=category',
            created_at DATETIME NOT NULL,
            created_at_utc DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            updated_at_utc DATETIME NOT NULL,
            created_by BIGINT(20) UNSIGNED NOT NULL,
            data LONGTEXT,
            PRIMARY KEY (id),
            KEY idx_type (type),
            KEY idx_product_type (product_type),
            KEY idx_title (title),
            KEY idx_created_by (created_by)
        ) {$this->charset_collate};"
		);
	}

	public function map_data_types( $data, $is_update = false ) {
		$group_data = array(
			'type'           => isset( $data['type'] ) ? (int) $data['type'] : 2,
			'title'          => isset( $data['title'] ) ? sanitize_text_field( $data['title'] ) : '',
			'product_type'   => isset( $data['product_type'] ) ? (int) $data['product_type'] : 1,
			'updated_at'     => isset( $data['updated_at'] ) ? sanitize_text_field( $data['updated_at'] ) : current_time( 'mysql' ),
			'updated_at_utc' => isset( $data['updated_at_utc'] ) ? sanitize_text_field( $data['updated_at_utc'] ) : gmdate( 'Y-m-d H:i:s' ),
			'data'           => ! empty( $data['data'] ) ? wp_json_encode( $data['data'] ) : '',
		);

		if ( ! $is_update ) {
			$group_data['created_at']     = isset( $data['created_at'] ) ? sanitize_text_field( $data['created_at'] ) : current_time( 'mysql' );
			$group_data['created_at_utc'] = isset( $data['created_at_utc'] ) ? sanitize_text_field( $data['created_at_utc'] ) : gmdate( 'Y-m-d H:i:s' );
			$group_data['created_by']     = isset( $data['created_by'] ) ? (int) $data['created_by'] : get_current_user_id();
		}

		return $group_data;
	}

	protected function get_field_types() {
		return array(
			'type'           => '%d',
			'title'          => '%s',
			'product_type'   => '%d',
			'updated_at'     => '%s',
			'updated_at_utc' => '%s',
			'data'           => '%s',
			'created_at'     => '%s',
			'created_at_utc' => '%s',
			'created_by'     => '%s',
		);
	}

	public function get_active_groups() {
		return $this->read();
	}

	public function get_groups_by_type( $type ) {
		return $this->read( array( 'type' => $type ) );
	}

	/**
	 * Delete plan group
	 *
	 * @param $id
	 *
	 * @return bool|int|\mysqli_result|null
	 */
	public function delete( $id ) {
		return parent::delete( $id );
	}

	/**
	 * Bulk delete plan groups
	 *
	 * @param $ids array
	 *
	 * @return bool|int|\mysqli_result|null
	 */
	public function bulk_delete( $ids = array() ) {
		if ( empty( $ids ) ) {
			return false;
		}

		$ids = array_filter( array_map( 'intval', $ids ) );
		if ( empty( $ids ) ) {
			return false;
		}

		return parent::delete( $ids );
	}

	protected function get_table_name() {
		global $wpdb;

		return $wpdb->prefix . 'sublium_wcs_plan_group';
	}
}
