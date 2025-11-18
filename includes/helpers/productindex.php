<?php

namespace Sublium_WCS\Includes\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Exception;
use Error;
/**
 * Class ProductIndex
 *
 * Helper class for managing product index data.
 */
class ProductIndex {

	public static $plans_data = array();
	const METAKEY             = '_sublium_wcs_plan_data';

	/**
	 * Set product meta data.
	 *
	 * @param int   $product_id The ID of the product.
	 * @param mixed $results The results to set as product meta.
	 */
	public static function set_product_meta( $product_id, $results ) {
		self::$plans_data[ $product_id ] = $results;
	}

	/**
	 * Check if a product is indexed - optimized to avoid loading product object
	 *
	 * @param int $product_id The ID of the product.
	 *
	 * @return bool True if the product is indexed, false otherwise.
	 */
	public static function is_product_indexed( $product_id ) {
		// Check in-memory cache first
		if ( isset( self::$plans_data[ $product_id ] ) ) {
			return true;
		}

		// Check meta existence without loading product
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$exists = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->postmeta}
				 WHERE post_id = %d
				 AND meta_key = %s
				 AND meta_value != ''",
				$product_id,
				self::METAKEY
			)
		);

		return (bool) $exists;
	}

	/**
	 * Get product index data - optimized to avoid loading product object
	 *
	 * @param int $product_id The ID of the product.
	 *
	 * @return mixed The product index data.
	 */
	public static function get_product_index_data( $product_id ) {
		// Check in-memory cache
		if ( isset( self::$plans_data[ $product_id ] ) ) {
			return self::$plans_data[ $product_id ];
		}

		// Get meta directly without loading product
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$meta_value = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT meta_value FROM {$wpdb->postmeta}
				 WHERE post_id = %d
				 AND meta_key = %s",
				$product_id,
				self::METAKEY
			)
		);

		if ( empty( $meta_value ) ) {
			return null;
		}

		return maybe_unserialize( $meta_value );
	}

	/**
	 * Check if there is any plans data.
	 *
	 * @return bool True if there is plans data, false otherwise.
	 */
	public static function is_plans_data() {
		return ! empty( self::$plans_data );
	}

	/**
	 * Update plans data in the database.
	 */
	public static function update_plans_data() {
		global $wpdb;

		// Check if there is any data to update
		if ( empty( self::$plans_data ) ) {
			return;
		}

		// Prepare the initial query parts
		$query              = "INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value) VALUES ";
		$update_clauses     = array();
		$value_placeholders = array();
		$prepare_args       = array();

		// Build values and update clause dynamically for each product
		foreach ( self::$plans_data as $product_id => $plans_meta_value ) {
			// Encode plans as JSON if not already in the right format
			if ( ! is_string( $plans_meta_value ) ) {
				$plans_meta_value = maybe_serialize( $plans_meta_value );
			}

			// Create placeholder for this row
			$value_placeholders[] = '(%d, %s, %s)';

			// Add values to prepare args array
			$prepare_args[] = (int) $product_id;
			$prepare_args[] = esc_sql( self::METAKEY );
			$prepare_args[] = $plans_meta_value;

			// Construct the update clause for meta_value in case of a duplicate
			$update_clauses[] = 'meta_value = VALUES(meta_value)';
		}

		// Combine value placeholders
		$query .= implode( ', ', $value_placeholders );
		$query .= ' ON DUPLICATE KEY UPDATE ' . implode( ', ', $update_clauses );

		// Prepare and execute the final query
		$wpdb->query( $wpdb->prepare( $query, $prepare_args ) ); //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Filter plans data.
	 *
	 * @param array $results The results to filter.
	 *
	 * @return array The filtered plans data.
	 */
	public static function filter_plans( $results ) {
		$final_result = array();
		if ( ! is_array( $results ) ) {
			return array();
		}

		if ( ! empty( $results ) ) {
			foreach ( $results as $result ) {
				$final_result[] = array(
					'id'                => $result['id'],
					'plan_group_id'     => $result['plan_group_id'],
					'title'             => $result['title'],
					'type'              => $result['type'],
					'billing_frequency' => $result['billing_frequency'],
					'billing_interval'  => $result['billing_interval'],
					'billing_length'    => $result['billing_length'],
					'signup_fee'        => $result['signup_fee'],
					'offer'             => $result['offer'],
					'free_trial'        => $result['free_trial'],
					'data'              => $result['data'],
					'pg_data'           => $result['pg_data'],
					'object_type'       => $result['object_type'],
				);
			}
		}

		return $final_result;
	}


	/**
	 * Clear all plans data.
	 *
	 * @param int|array $product_id The ID of the product.
	 *
	 * @return void
	 */
	public static function clear_all_index_data( $product_id = 0 ) {
		global $wpdb;
		if ( empty( $product_id ) ) { // Clear all products data
			self::$plans_data = array();
			/**
			 * Clear all plans data from the database.
			 */
			$wpdb->query( 'DELETE FROM ' . esc_sql( $wpdb->postmeta ) . " WHERE meta_key = '" . esc_sql( self::METAKEY ) . "'" ); //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		} else {
			// Clear plans data for specific products
			if ( is_array( $product_id ) ) {
				if ( ! empty( self::$plans_data ) ) {
					foreach ( $product_id as $id ) {
						unset( self::$plans_data[ $id ] );
					}
				}
				$wpdb->query( 'DELETE FROM ' . esc_sql( $wpdb->postmeta ) . " WHERE meta_key = '" . esc_sql( self::METAKEY ) . "' AND post_id IN (" . implode( ',', esc_sql( $product_id ) ) . ')' ); //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

				return;
			}
			// Clear plans data for specific product
			unset( self::$plans_data[ $product_id ] );
			$wpdb->query( 'DELETE FROM ' . esc_sql( $wpdb->postmeta ) . " WHERE meta_key = '" . esc_sql( self::METAKEY ) . "' AND post_id = " . esc_sql( $product_id ) ); //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}
		self::maybe_clear_cache();
	}

	/**
	 * Clear cache
	 *
	 * @return void
	 */
	public static function maybe_clear_cache() {
		try {

			/**
			 * Clear WordPress cache
			 */
			if ( function_exists( '\wp_cache_flush' ) ) {
				\wp_cache_flush();
			}

			/**
			 * Checking if wp fastest cache installed
			 * Clear cache of wp fastest cache
			 */
			if ( class_exists( '\WpFastestCache' ) ) {
				global $wp_fastest_cache;
				if ( method_exists( $wp_fastest_cache, 'deleteCache' ) ) {
					$wp_fastest_cache->deleteCache();
				}

				// clear all cache
				if ( function_exists( '\wpfc_clear_all_cache' ) ) {
					\wpfc_clear_all_cache( true );
				}
			}

			/**
			 * Checking if wp Autoptimize installed
			 * Clear cache of Autoptimize
			 */

			if ( class_exists( '\autoptimizeCache' ) && method_exists( '\autoptimizeCache', 'clearall' ) ) {
				\autoptimizeCache::clearall();
			}

			/**
			 * Checking if W3Total Cache plugin activated.
			 * Clear cache of W3Total Cache plugin
			 */
			if ( function_exists( '\w3tc_flush_all' ) ) {
				\w3tc_flush_all();
			}

			/**
			 * Checking if wp rocket caching add on installed
			 * Cleaning the url for current opened URL
			 */
			if ( function_exists( '\rocket_clean_home' ) ) {
				$referer = \wp_get_referer();

				if ( 0 !== strpos( $referer, 'http' ) ) {
					$rocket_pass_url = \get_rocket_parse_url( untrailingslashit( home_url() ) );

					if ( is_array( $rocket_pass_url ) && 0 < count( $rocket_pass_url ) ) {
						list( $host, $path, $scheme, $query ) = $rocket_pass_url;
						$referer                              = $scheme . '://' . $host . $referer;
					}
				}

				if ( home_url( '/' ) === $referer ) {
					\rocket_clean_home();
				} else {
					\rocket_clean_files( $referer );
				}
			}

			/**
			 * LiteSpeed cache plugin
			 */
			if ( class_exists( '\LiteSpeed\Purge' ) ) {
				\LiteSpeed\Purge::purge_all();
			}

			/**
			 * Checking if Wp Super Cache plugin activated.
			 * Clear cache of Wp Super Cache plugin
			 */
			if ( function_exists( '\wp_cache_clear_cache' ) ) {
				\wp_cache_clear_cache();
			}
		} catch ( Exception | Error $error ) {

		}
	}
}
