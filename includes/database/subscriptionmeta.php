<?php

namespace Sublium_WCS\Includes\database;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\database;

class subscriptionmeta extends database {
	protected function get_table_name() {
		global $wpdb;
		return $wpdb->prefix . 'sublium_wcs_subscription_meta';
	}

	/**
	 * Function to create table if not exists
	 */
	public function create_table() {
		global $wpdb;
		$this->create_db_table(
			"CREATE TABLE {$wpdb->prefix}sublium_wcs_subscription_meta (
            id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            subscription_id INT(10) UNSIGNED NOT NULL,
            meta_key VARCHAR(255) DEFAULT NULL,
            meta_value LONGTEXT,
            PRIMARY KEY (id),
            UNIQUE KEY unique_meta (subscription_id, meta_key),
            KEY subscription_id (subscription_id),
            KEY meta_key (meta_key(191))
        ) {$this->charset_collate};"
		);
	}

	protected function map_data_types( $data, $is_update = false ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return array(
			'subscription_id' => isset( $data['subscription_id'] ) ? (int) $data['subscription_id'] : 0,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_key'        => isset( $data['meta_key'] ) ? sanitize_text_field( $data['meta_key'] ) : '',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'meta_value'      => isset( $data['meta_value'] ) ? $this->serialize_meta_value( $data['meta_value'] ) : '',
		);
	}

	protected function get_field_types() {
		return array(
			'subscription_id' => '%d',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_key'        => '%s',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'meta_value'      => '%s',
		);
	}

	/**
	 * Get all meta for a subscription
	 *
	 * @param int $subscription_id
	 *
	 * @return array
	 */
	public function get_subscription_meta( $subscription_id ) {
		$subscription_id = absint( $subscription_id );
		if ( empty( $subscription_id ) ) {
			return array();
		}

		$results = $this->find_by( 'subscription_id', $subscription_id );

		return $results ?? array();
	}

	/**
	 * Process results and format meta values
	 *
	 * @param array $results
	 *
	 * @return array
	 */
	function get_results( $results ) {
		$results = array_map( array( $this, 'convert_json_to_array' ), $results );

		$output = array();
		foreach ( $results as $r ) {
			$output[ $r['meta_key'] ] = $r['meta_value'];
		}

		return $output;
	}

	/**
	 * Bulk insert or update meta values using a single query
	 *
	 * @param array $metas
	 * @param int   $subscription_id
	 *
	 * @return bool
	 */
	public function bulk_inserts( $metas, $subscription_id ) {
		global $wpdb;
		if ( empty( $metas ) || empty( $subscription_id ) ) {
			return false;
		}

		$subscription_id = absint( $subscription_id );

		// Build values SQL array - prepare each row individually
		$values_sql = array();

		foreach ( $metas as $meta_key => $meta_value ) {
			$meta_key   = sanitize_text_field( $meta_key );
			$meta_value = $this->serialize_meta_value( $meta_value );

			// Build each row's VALUES clause using wpdb->prepare for proper escaping
			$values_sql[] = $wpdb->prepare(
				'(%d, %s, %s)',
				$subscription_id,
				$meta_key,
				$meta_value
			);
		}

		if ( empty( $values_sql ) ) {
			return false;
		}

		// Build the final query with properly prepared values
		$query = sprintf(
			'INSERT INTO %s (subscription_id, meta_key, meta_value) VALUES %s ON DUPLICATE KEY UPDATE meta_value = VALUES(meta_value)',
			esc_sql( $this->get_table_name() ),
			implode( ', ', $values_sql )
		);

		// Execute the bulk insert
		return $wpdb->query( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Safe: table name is escaped, all values are prepared individually
	}

	/**
	 * Insert single subscription meta
	 *
	 * @param int    $subscription_id
	 * @param string $meta_key
	 * @param mixed  $meta_value
	 *
	 * @return int|false
	 */
	public function insert_subscription_meta( $subscription_id, $meta_key, $meta_value = '' ) {
		global $wpdb;
		if ( empty( $subscription_id ) || empty( $meta_key ) ) {
			return false;
		}

		$subscription_id = absint( $subscription_id );
		$meta_key        = sanitize_text_field( $meta_key );
		$meta_value      = $this->serialize_meta_value( $meta_value );

		// Escape table name (identifier)
		$table_name = esc_sql( $this->get_table_name() );

		// Build query string with escaped table name and placeholders
		$query_string = sprintf(
			'INSERT INTO %s (subscription_id, meta_key, meta_value) VALUES (%%d, %%s, %%s) ON DUPLICATE KEY UPDATE meta_value = VALUES(meta_value)',
			$table_name
		);

		// Prepare the query with values
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is escaped with esc_sql(), query string contains placeholders (%d, %s) for wpdb->prepare()
		$query = $wpdb->prepare( $query_string, $subscription_id, $meta_key, $meta_value );

		$result = $wpdb->query( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Safe: table name is escaped, values are prepared via wpdb->prepare()

		return $result ? $wpdb->insert_id : false;
	}

	/**
	 * Update single subscription meta
	 *
	 * @param int    $subscription_id
	 * @param string $meta_key
	 * @param mixed  $meta_value
	 *
	 * @return int|false
	 */
	public function update_subscription_meta( $subscription_id, $meta_key, $meta_value = '' ) {
		return $this->insert_subscription_meta( $subscription_id, $meta_key, $meta_value );
	}

	/**
	 * Serialize meta value if needed
	 *
	 * @param mixed $value
	 *
	 * @return string
	 */
	protected function serialize_meta_value( $value ) {
		if ( is_array( $value ) || is_object( $value ) ) {
			return wp_json_encode( $value );
		}

		return $value;
	}

	/**
	 * Unserialize meta value if needed
	 *
	 * @param string $value
	 *
	 * @return mixed
	 */
	protected function maybe_unserialize( $value ) {
		if ( is_string( $value ) ) {
			$maybe_unserialized = json_decode( $value, true );
			if ( json_last_error() === JSON_ERROR_NONE ) {
				return $maybe_unserialized;
			}
		}

		return $value;
	}
}
