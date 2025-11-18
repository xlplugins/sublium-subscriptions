<?php

namespace Sublium_WCS\Includes\database;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\database;

/**
 * Class Database Plan class for the plan table
 *
 * @package Sublium_WCS\Includes\database
 */
class Plan extends Database {

	/**
	 * Get the table name
	 *
	 * @return string
	 */
	protected function get_table_name() {
		global $wpdb;

		return $wpdb->prefix . 'sublium_wcs_plan';
	}

	/**
	 * Function to create table if not exists
	 */
	public function create_table() {
		global $wpdb;
		$this->create_db_table(
			"CREATE TABLE {$wpdb->prefix}sublium_wcs_plan (
            id MEDIUMINT UNSIGNED NOT NULL AUTO_INCREMENT,
            plan_group_id MEDIUMINT UNSIGNED NOT NULL,
            title VARCHAR(190) NOT NULL,
            type TINYINT(2) UNSIGNED DEFAULT 1,
            billing_frequency TINYINT(2) UNSIGNED NOT NULL,
            billing_interval TINYINT(1) UNSIGNED NOT NULL,
            billing_length INT(4) UNSIGNED DEFAULT 0,
            signup_fee LONGTEXT,
            offer LONGTEXT,
            prepaid TINYINT(3) UNSIGNED DEFAULT 0,
            free_gift LONGTEXT,
            free_trial TINYINT(3) UNSIGNED DEFAULT 0,
            created_at DATETIME NOT NULL,
            created_at_utc DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            updated_at_utc DATETIME NOT NULL,
            created_by BIGINT(20) UNSIGNED NOT NULL,
            data LONGTEXT,
            status TINYINT(1) UNSIGNED DEFAULT 1 COMMENT '0 draft,1 publish, 2 archived ',
            PRIMARY KEY (id),
            KEY idx_plan_group_id (plan_group_id),
            KEY idx_billing (billing_frequency, billing_interval),
            CONSTRAINT sublium_wcs_plan_group
                FOREIGN KEY (plan_group_id)
                REFERENCES {$wpdb->prefix}sublium_wcs_plan_group(id)
                ON DELETE CASCADE
        ) {$this->charset_collate};"
		);
	}


	/**
	 * Find active plans associated with a specific product ID.
	 *
	 * @param \WC_Product $product The ID of the product to find plans for.
	 *
	 * @return array|null Array of matching active plans, or null if no matches found.
	 */
	public function find_plans_by_product( $product ) {

		/**
		 * Attempt to get plans from the product index.
		 */
		if ( \Sublium_WCS\Includes\Helpers\ProductIndex::is_product_indexed( $product->get_id() ) ) {
			$plans = \Sublium_WCS\Includes\Helpers\ProductIndex::get_product_index_data( $product->get_id() );
			if ( ! empty( $plans ) ) {
				return $plans;
			}
		}

		return $this->find_plans_by_product_in_db( $product );
	}

	/**
	 * @param \WC_Product $product The ID of the product to find plans for.
	 * @param int         $limit Maximum number of plans to return. Default is 0 (no limit).
	 *         * @param int $offset Number of plans to skip. Default is 0.
	 * @param $output
	 *
	 * @return array|object|\stdClass[]|null
	 */
	public function find_plans_by_product_in_db( $product, $limit = 0, $offset = 0, $output = ARRAY_A ) {
		global $wpdb;
		$plan_group_table = $wpdb->prefix . 'sublium_wcs_plan_group';

		$product_id = $product->get_id();
		if ( $product->get_parent_id() > 0 ) {
			$product_id = $product->get_parent_id();
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $plan_group_table is hardcoded.
		$query = 'SELECT p.*,pg.data as pg_data,pg.product_type as object_type
            FROM ' . esc_sql( $this->table ) . ' p
            JOIN ' . esc_sql( $plan_group_table ) . ' pg ON p.plan_group_id = pg.id
            WHERE p.status = 1';

		$is_virtual        = $this->check_product_virtual_status( $product );
		$excluded_plan_ids = $product->get_meta( 'sublium_excluded_plans', true );

		if ( ! empty( $excluded_plan_ids ) ) {
			// Ensure all IDs are integers
			$excluded_plan_ids = array_map( 'absint', (array) $excluded_plan_ids );
			$excluded_plan_ids = array_filter( $excluded_plan_ids ); // Remove any zeros or empty values

			if ( ! empty( $excluded_plan_ids ) ) {
				// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Placeholders are dynamically generated
				$query .= $wpdb->prepare( ' AND p.id NOT IN (' . implode( ',', array_fill( 0, count( $excluded_plan_ids ), '%d' ) ) . ')', $excluded_plan_ids );//phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
		}
		if ( $is_virtual ) {
			$query .= $wpdb->prepare( ' AND (pg.type = %d OR pg.type = %d) ', 2, 3 );
		} else {
			$query .= $wpdb->prepare( ' AND (pg.type != %d) ', 2 );
		}

		if ( $limit > 0 ) {
			$query .= $wpdb->prepare( ' LIMIT %d OFFSET %d', $limit, $offset );
		}

		// Extract taxonomy term IDs from product

		$results = $wpdb->get_results( $query, $output ); //phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( ! is_null( $results ) && ! empty( $results ) ) {
			$term_ids = $this->extract_product_taxonomy_term_ids( $product );

			// Extract all plan IDs for bulk loading
			$plan_ids = array_map(
				function ( $result ) {
					return isset( $result['id'] ) ? absint( $result['id'] ) : 0;
				},
				$results
			);
			$plan_ids = array_filter( $plan_ids );

			if ( empty( $plan_ids ) ) {
				return null;
			}

			// OPTIMIZATION: Load all relations in ONE query
			$relations_map = $this->bulk_load_plan_relations( $plan_ids, $product, $term_ids );

			$filtered_results = array();
			foreach ( $results as $result ) {
				// Get object_type from result
				$object_type = isset( $result['object_type'] ) ? absint( $result['object_type'] ) : 1;
				$plan_id     = isset( $result['id'] ) ? absint( $result['id'] ) : 0;

				// Check if relation exists in our map
				$relation_key = $this->get_relation_key( $plan_id, $object_type );

				if ( ! isset( $relations_map[ $relation_key ] ) ) {
					continue; // No relation found
				}

				$relation = $relations_map[ $relation_key ];

				// If object_type is 2 (taxonomy), skip if no terms
				if ( 2 === $object_type && empty( $term_ids ) ) {
					continue;
				}

				// Add product_plan_map_data for product-specific relations
				if ( 1 === $object_type ) {
					$result['product_plan_map_data'] = ! empty( $relation['data'] ) ? $relation['data'] : array();
				}
				$filtered_results[] = $result;
			}

			if ( ! empty( $filtered_results ) ) {
				$results = $filtered_results;
				\Sublium_WCS\Includes\Helpers\ProductIndex::set_product_meta( $product->get_id(), \Sublium_WCS\Includes\Helpers\ProductIndex::filter_plans( $results ) );
				return $results;
			}
		}

		return null;
	}

	/**
	 * Bulk load plan relations for multiple plans - eliminates N+1 query problem
	 *
	 * @param array       $plan_ids Array of plan IDs.
	 * @param \WC_Product $product The product object.
	 * @param array       $term_ids Array of taxonomy term IDs.
	 *
	 * @return array Map of plan relations indexed by relation key.
	 */
	private function bulk_load_plan_relations( $plan_ids, $product, $term_ids ) {
		global $wpdb;
		$relations_table = $wpdb->prefix . 'sublium_wcs_plan_relations';

		$product_id   = absint( $product->get_id() );
		$variation_id = 0;

		if ( $product->is_type( 'variation' ) ) {
			$variation_id = $product_id;
			$product_id   = absint( $product->get_parent_id() );
		}

		// Sanitize all plan IDs
		$plan_ids = array_map( 'absint', $plan_ids );
		$plan_ids = array_filter( $plan_ids );

		if ( empty( $plan_ids ) ) {
			return array();
		}

		// Sanitize taxonomy term IDs
		if ( ! empty( $term_ids ) ) {
			$term_ids = array_map( 'absint', $term_ids );
			$term_ids = array_filter( $term_ids );
		}

		// Build the query with proper escaping using placeholders
		$escaped_table     = esc_sql( $relations_table );
		$plan_placeholders = implode( ',', array_fill( 0, count( $plan_ids ), '%d' ) );

		// Prepare query parameters array
		$query_params = $plan_ids;

		// Build WHERE conditions
		$where_conditions = array();

		// Product-specific relations (type = 1)
		$where_conditions[] = '(type = 1 AND oid = %d AND vid = %d)';
		$query_params[]     = $product_id;
		$query_params[]     = $variation_id;

		// Taxonomy relations (type = 2)
		if ( ! empty( $term_ids ) ) {
			$term_placeholders  = implode( ',', array_fill( 0, count( $term_ids ), '%d' ) );
			$where_conditions[] = "(type = 2 AND oid IN ({$term_placeholders}))";
			$query_params       = array_merge( $query_params, $term_ids );
		}

		if ( empty( $where_conditions ) ) {
			return array();
		}

		// Build final query with all placeholders
		// $where_conditions contains placeholder strings (%d), $query_params contains sanitized values via absint()
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$query = $wpdb->prepare(
			"SELECT * FROM {$escaped_table}
			 WHERE plan_id IN ({$plan_placeholders})
			 AND (" . implode( ' OR ', $where_conditions ) . ')',
			$query_params
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$relations = $wpdb->get_results( $query, ARRAY_A );

		// Index by plan_id and type for quick lookup
		$relations_map = array();
		foreach ( $relations as $relation ) {
			$key                   = $relation['plan_id'] . '_' . $relation['type'];
			$relations_map[ $key ] = $this->convert_json_fields( $relation );
		}

		return $relations_map;
	}

	/**
	 * Generate relation key for lookup
	 *
	 * @param int $plan_id Plan ID.
	 * @param int $object_type Object type (1=product, 2=taxonomy).
	 *
	 * @return string Relation key.
	 */
	private function get_relation_key( $plan_id, $object_type ) {
		return $plan_id . '_' . $object_type;
	}

	/**
	 * Convert JSON fields in relation data
	 *
	 * @param array $relation Relation data.
	 *
	 * @return array Relation with decoded JSON fields.
	 */
	private function convert_json_fields( $relation ) {
		if ( isset( $relation['data'] ) && ! empty( $relation['data'] ) ) {
			$trimmed   = trim( $relation['data'] );
			$firstChar = substr( $trimmed, 0, 1 );
			$lastChar  = substr( $trimmed, -1 );

			if ( ( $firstChar === '{' && $lastChar === '}' ) || ( $firstChar === '[' && $lastChar === ']' ) ) {
				$decoded = json_decode( $trimmed, true );
				if ( json_last_error() === JSON_ERROR_NONE ) {
					$relation['data'] = $decoded;
				}
			}
		}

		return $relation;
	}

	/**
	 * Check if product is virtual - optimized for variable products
	 *
	 * @param \WC_Product $product The product object to check.
	 *
	 * @return bool True if virtual, false otherwise.
	 */
	private function check_product_virtual_status( $product ) {
		if ( ! $product->is_type( 'variable' ) ) {
			return $product->is_virtual();
		}

		global $wpdb;
		$variation_ids = $product->get_children();

		if ( empty( $variation_ids ) ) {
			return true;
		}

		// Query meta table directly for _virtual flag
		$ids_str = implode( ',', array_map( 'absint', $variation_ids ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$query = "SELECT COUNT(*) FROM {$wpdb->postmeta}
				  WHERE post_id IN ({$ids_str})
				  AND meta_key = '_virtual'
				  AND meta_value = 'no'";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$non_virtual_count = (int) $wpdb->get_var( $query );

		// If any variation is not virtual, product is not virtual
		return $non_virtual_count === 0;
	}

	/**
	 * Extract Categories, Tags, and Brands IDs from product object - optimized single query
	 *
	 * @param \WC_Product $product The product object to extract taxonomy IDs from.
	 *
	 * @return array Array of sanitized and unique term IDs (categories, tags, and brands).
	 */
	private function extract_product_taxonomy_term_ids( $product ) {
		global $wpdb;

		$product_id = $product->get_id();
		if ( $product->get_parent_id() > 0 ) {
			$product_id = $product->get_parent_id();
		}

		// Get all supported taxonomies
		$taxonomies       = array( 'product_cat', 'product_tag' );
		$brand_taxonomies = apply_filters(
			'sublium_wcs_brand_taxonomies',
			array( 'product_brand' )
		);
		$taxonomies       = array_merge( $taxonomies, $brand_taxonomies );

		// Filter to only existing taxonomies
		$taxonomies = array_filter( $taxonomies, 'taxonomy_exists' );

		if ( empty( $taxonomies ) ) {
			return array();
		}

		// Single query to get all term IDs
		$taxonomy_placeholders = implode( ',', array_fill( 0, count( $taxonomies ), '%s' ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$query = $wpdb->prepare(
			"SELECT DISTINCT tr.term_taxonomy_id
			 FROM {$wpdb->term_relationships} tr
			 INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
			 WHERE tr.object_id = %d
			 AND tt.taxonomy IN ({$taxonomy_placeholders})",
			array_merge( array( $product_id ), $taxonomies )
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$term_ids = $wpdb->get_col( $query );
		$term_ids = array_map( 'absint', $term_ids );

		return $term_ids;
	}

	protected function map_data_types( $data, $is_update = false ) {
		$plan_data = array(
			'plan_group_id'     => isset( $data['plan_group_id'] ) ? (int) $data['plan_group_id'] : 0,
			'title'             => isset( $data['title'] ) ? sanitize_text_field( $data['title'] ) : '',
			'type'              => isset( $data['type'] ) ? (int) $data['type'] : 1,
			'billing_frequency' => isset( $data['billing_frequency'] ) ? (int) $data['billing_frequency'] : 0,
			'billing_interval'  => isset( $data['billing_interval'] ) ? (int) $data['billing_interval'] : 0,
			'billing_length'    => isset( $data['billing_length'] ) ? (int) $data['billing_length'] : 0,
			'signup_fee'        => ! empty( $data['signup_fee'] ) ? wp_json_encode( $data['signup_fee'] ) : '',
			'offer'             => ! empty( $data['offer'] ) ? wp_json_encode( $data['offer'] ) : '',
			'prepaid'           => isset( $data['prepaid'] ) ? (int) ( $data['prepaid'] ) : '',
			'free_trial'        => isset( $data['free_trial'] ) ? (int) $data['free_trial'] : 0,
			'updated_at'        => isset( $data['updated_at'] ) ? sanitize_text_field( $data['updated_at'] ) : current_time( 'mysql' ),
			'updated_at_utc'    => isset( $data['updated_at_utc'] ) ? sanitize_text_field( $data['updated_at_utc'] ) : gmdate( 'Y-m-d H:i:s' ),
			'data'              => ! empty( $data['data'] ) ? wp_json_encode( $data['data'] ) : '',
			'status'            => isset( $data['status'] ) ? (int) $data['status'] : 1,
			'free_gift'         => ! empty( $data['free_gift'] ) ? wp_json_encode( $data['free_gift'] ) : '',
		);

		if ( ! $is_update ) {
			$plan_data['created_at']     = isset( $data['created_at'] ) ? sanitize_text_field( $data['created_at'] ) : current_time( 'mysql' );
			$plan_data['created_at_utc'] = isset( $data['created_at_utc'] ) ? sanitize_text_field( $data['created_at_utc'] ) : gmdate( 'Y-m-d H:i:s' );
			$plan_data['created_by']     = isset( $data['created_by'] ) ? (int) $data['created_by'] : get_current_user_id();
		}

		return $plan_data;
	}

	protected function get_field_types() {
		return array(
			'plan_group_id'     => '%d',
			'title'             => '%s',
			'type'              => '%d',
			'billing_frequency' => '%d',
			'billing_interval'  => '%d',
			'billing_length'    => '%d',
			'signup_fee'        => '%s',
			'offer'             => '%s',
			'prepaid'           => '%d',
			'free_trial'        => '%d',
			'updated_at'        => '%s',
			'updated_at_utc'    => '%s',
			'data'              => '%s',
			'status'            => '%d',
			'free_gift'         => '%s',
			'created_at'        => '%s',
			'created_at_utc'    => '%s',
			'created_by'        => '%d',
		);
	}

	// Add additional helper methods
	public function get_active_plans() {
		return $this->read( array( 'status' => 1 ) );
	}

	public function get_plans_by_frequency( $frequency ) {
		return $this->read(
			array(
				'billing_frequency' => $frequency,
				'status'            => 1,
			)
		);
	}

	/**
	 * Do not allow delete group move to archive status
	 * Also deletes all plan relations associated with this plan
	 *
	 * @param $id
	 *
	 * @return bool|int|\mysqli_result|null
	 */
	public function delete( $id ) {
		// Archive the plan (set status to 2)
		$result = $this->update_single( $id, array( 'status' => 2 ), '%d' );

		// If archiving was successful, delete all plan relations
		if ( $result ) {
			$plan_relations = new PlanRelations();
			$plan_relations->delete_by_plan_ids( array( $id ) );

			// Clear product index cache
			\Sublium_WCS\Includes\Helpers\ProductIndex::clear_all_index_data();
		}

		return $result;
	}
}
