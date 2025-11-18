<?php

namespace Sublium_WCS\Includes\database;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\database;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription as SubscriptionController;
use Sublium_WCS\Includes\database\Subscriptions as SubscriptionsDB;
use Sublium_WCS\Includes\Helpers\Dates;
use Sublium_WCS\Includes\Helpers\Plan as PlanHelper;

class Subscriptions extends database {
	protected function get_table_name() {
		global $wpdb;

		return $wpdb->prefix . 'sublium_wcs_subscriptions';
	}

	/**
	 * Get the data type mapping for all fields
	 *
	 * @return array
	 */
	protected function get_field_types() {
		return array(
			'parent_order_id'       => '%d',
			'gateway'               => '%s',
			'gateway_mode'          => '%d',
			'user_id'               => '%d',
			'status'                => '%d',
			'status_updated_at'     => '%s',
			'plan_id'               => '%s',
			'plan_type'             => '%d',
			'currency'              => '%s',
			'totals'                => '%f',
			'base_totals'           => '%f',
			'created_at'            => '%s',
			'created_at_utc'        => '%s',
			'updated_at'            => '%s',
			'next_payment_date_utc' => '%s',
			'next_payment_date'     => '%s',
			'last_payment_date'     => '%s',
			'items'                 => '%s',
			'search_str'            => '%s',
			'end_date_utc'          => '%s',
			'end_date'              => '%s',
			'mrr'                   => '%f',
			'arr'                   => '%f',
			'retry_date'            => '%s',
			'retry_date_utc'        => '%s',
		);
	}

	/**
	 * Function to create table if not exists
	 */
	public function create_table() {
		global $wpdb;

		$this->create_db_table(
			"CREATE TABLE {$wpdb->prefix}sublium_wcs_subscriptions (
            id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            parent_order_id BIGINT(20) UNSIGNED DEFAULT NULL,
            gateway VARCHAR(35) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
            gateway_mode TINYINT(1) DEFAULT 1,
            user_id BIGINT(20) UNSIGNED DEFAULT NULL,
            status TINYINT(2) NOT NULL,
            status_updated_at DATETIME DEFAULT NULL,
            plan_id LONGTEXT,
            plan_type TINYINT(1) UNSIGNED DEFAULT NULL,
            currency VARCHAR(3) DEFAULT NULL,
            totals DECIMAL(10,2) DEFAULT NULL,
            base_totals DECIMAL(10,2) DEFAULT NULL,
            created_at DATETIME NOT NULL,
            created_at_utc DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            next_payment_date_utc DATETIME DEFAULT NULL,
            next_payment_date DATETIME DEFAULT NULL,
            last_payment_date DATETIME DEFAULT NULL,
            items LONGTEXT,
            search_str VARCHAR(255) DEFAULT NULL,
            end_date_utc DATETIME DEFAULT NULL,
            end_date DATETIME DEFAULT NULL,
            mrr DECIMAL(10,2) DEFAULT 0.00,
            arr DECIMAL(10,2) DEFAULT 0.00,
            retry_date DATETIME DEFAULT NULL,
            retry_date_utc DATETIME DEFAULT NULL,
            PRIMARY KEY (id),
            KEY gateway_mode (gateway_mode),
            KEY status (status),
            KEY status_updated_at (status_updated_at),
            KEY created_at (created_at),
            KEY next_payment_date_utc (next_payment_date_utc),
            KEY next_payment_date (next_payment_date),
            KEY last_payment_date (last_payment_date),
            KEY end_date (end_date),
            KEY parent_order_id (parent_order_id),
            KEY user_id (user_id),
            KEY search_str (search_str(191)),
            KEY retry_date_utc (retry_date_utc)
        ) {$this->charset_collate};"
		);
	}

	protected function map_data_types( $data, $is_update = false ) {
		$plan_id = null;
		if ( isset( $data['plan_id'] ) && is_array( $data['plan_id'] ) ) {
			$plan_id = array_map( 'strval', $data['plan_id'] );
			$plan_id = wp_json_encode( $plan_id );
		}
		$items = null;
		if ( isset( $data['items'] ) && is_array( $data['items'] ) ) {
			$items = array_map( 'strval', $data['items'] );
			$items = wp_json_encode( $items );
		}

		$subscription_data = array(
			'parent_order_id'       => isset( $data['parent_order_id'] ) ? (int) $data['parent_order_id'] : 0,
			'gateway'               => isset( $data['gateway'] ) ? sanitize_text_field( $data['gateway'] ) : '',
			'gateway_mode'          => isset( $data['gateway_mode'] ) ? (int) $data['gateway_mode'] : 1,
			'user_id'               => isset( $data['user_id'] ) ? (int) $data['user_id'] : 0,
			'status'                => isset( $data['status'] ) ? (int) $data['status'] : 0,
			'status_updated_at'     => isset( $data['status_updated_at'] ) ? sanitize_text_field( $data['status_updated_at'] ) : '',
			'plan_id'               => $plan_id,
			'plan_type'             => isset( $data['plan_type'] ) ? (int) $data['plan_type'] : 1,
			'currency'              => isset( $data['currency'] ) ? sanitize_text_field( $data['currency'] ) : '',
			'totals'                => isset( $data['totals'] ) ? (float) $data['totals'] : 0.00,
			'base_totals'           => isset( $data['base_totals'] ) ? (float) $data['base_totals'] : 0.00,
			'updated_at'            => isset( $data['updated_at'] ) ? sanitize_text_field( $data['updated_at'] ) : current_time( 'mysql' ),
			'next_payment_date_utc' => isset( $data['next_payment_date_utc'] ) ? sanitize_text_field( $data['next_payment_date_utc'] ) : null,
			'next_payment_date'     => isset( $data['next_payment_date'] ) ? sanitize_text_field( $data['next_payment_date'] ) : null,
			'last_payment_date'     => isset( $data['last_payment_date'] ) ? sanitize_text_field( $data['last_payment_date'] ) : null,
			'items'                 => $items,
			'search_str'            => isset( $data['search_str'] ) ? $this->prepare_search_str( $data['search_str'] ) : null,
			'end_date_utc'          => isset( $data['end_date_utc'] ) ? sanitize_text_field( $data['end_date_utc'] ) : null,
			'end_date'              => isset( $data['end_date'] ) ? sanitize_text_field( $data['end_date'] ) : null,
			'mrr'                   => isset( $data['mrr'] ) ? (float) $data['mrr'] : 0.00,
			'arr'                   => isset( $data['arr'] ) ? (float) $data['arr'] : 0.00,
			'retry_date'            => isset( $data['retry_date'] ) ? sanitize_text_field( $data['retry_date'] ) : null,
			'retry_date_utc'        => isset( $data['retry_date_utc'] ) ? sanitize_text_field( $data['retry_date_utc'] ) : null,
		);

		if ( ! $is_update ) {
			$subscription_data['created_at']     = isset( $data['created_at'] ) ? sanitize_text_field( $data['created_at'] ) : current_time( 'mysql' );
			$subscription_data['created_at_utc'] = isset( $data['created_at_utc'] ) ? sanitize_text_field( $data['created_at_utc'] ) : current_time( 'mysql' );
		}

		return $subscription_data;
	}

	/**
	 * Prepare search string by cleaning and formatting
	 *
	 * @param string $search_str
	 *
	 * @return string
	 */
	protected function prepare_search_str( $search_str ) {
		// Clean the string
		$search_str = preg_replace( '/[^\p{L}\p{N}@. ]/u', ' ', $search_str );
		$search_str = sanitize_text_field( $search_str );
		// Convert multiple spaces to single space
		$search_str = preg_replace( '/\s+/', ' ', $search_str );

		return trim( $search_str );
	}

	/**
	 * Update subscription with proper type handling and validation
	 *
	 * @param int   $subscription_id Subscription ID to update
	 * @param array $data Update data
	 *
	 * @return bool|int False on failure, number of rows affected on success
	 */
	public function update_subscription( $subscription_id, $data ) {
		global $wpdb;
		// Get current subscription data
		$current_data = $this->get( $subscription_id );
		if ( ! $current_data ) {
			return false;
		}

		// Fields that should not be updated
		$preserve_fields = array(
			'created_at',
			'created_at_utc',
		);

		// Remove preserved fields
		foreach ( $preserve_fields as $field ) {
			if ( isset( $data[ $field ] ) ) {
				unset( $data[ $field ] );
			}
		}

		// Set update timestamp
		$data['updated_at'] = current_time( 'mysql' );

		// Map and validate data types
		$mapped_data = $this->map_data_types( $data, true );

		// Prepare formats array for the update
		$formats = $this->get_formats( $mapped_data );

		// Perform the update
		return $wpdb->update( $this->get_table_name(), $mapped_data, array( 'id' => $subscription_id ), $formats, array( '%d' ) );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}


	/**
	 * Get upcoming scheduled subscriptions
	 *
	 * @param string $next_payment_date_utc Date in UTC
	 * @param array  $statuses Array of subscription statuses to include
	 *
	 * @return array
	 */
	public function get_upcoming_schedule_subscriptions( $next_payment_date_utc = '', $statuses = array() ) {
		global $wpdb;
		if ( empty( $next_payment_date_utc ) ) {
			$next_payment_date_utc = Dates::get_current_utc_date();
		}

		// Default statuses if none provided
		if ( empty( $statuses ) ) {
			$statuses = array(
				Subscription::STATUSES['ACTIVE'],
				Subscription::STATUSES['TRIALING'],
			);
		}

		// Escape table name (identifier)
		$table_name = esc_sql( $this->get_table_name() );

		// Convert statuses array to SQL-friendly format
		$status_placeholders = array_fill( 0, count( $statuses ), '%d' );
		$status_query        = implode( ',', $status_placeholders );

		// Build query string with escaped table name
		$query_string = "SELECT `id` FROM {$table_name} WHERE `status` IN ({$status_query}) AND `next_payment_date_utc` <= %s ORDER BY `next_payment_date_utc` ASC LIMIT %d";

		// Prepare the query with values
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is escaped with esc_sql(), status_query contains placeholders (%d), query string contains placeholders for wpdb->prepare()
		$query = $wpdb->prepare( $query_string, array_merge( $statuses, array( $next_payment_date_utc, \Sublium_WCS\Includes\Main\Subscriptions::BATCH_SIZE ) ) );

		$subscriptions = $wpdb->get_col( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Query is prepared above

		return ! empty( $subscriptions ) ? $subscriptions : array();
	}

	/**
	 * Get upcoming scheduled overdue subscriptions
	 *
	 * @return array
	 */
	public function get_upcoming_overdue_subscriptions() {
		global $wpdb;
		$retry_date_utc = Dates::get_current_utc_date();

		// Escape table name (identifier)
		$table_name = esc_sql( $this->get_table_name() );

		$statuses = array( Subscription::STATUSES['OVERDUE'] );

		/** Convert statuses array to SQL-friendly format */
		$status_placeholders = array_fill( 0, count( $statuses ), '%d' );
		$status_query        = implode( ',', $status_placeholders );

		// Build query string with escaped table name
		$query_string = "SELECT `id` FROM {$table_name} WHERE status IN ({$status_query}) AND retry_date_utc <= %s ORDER BY retry_date_utc ASC LIMIT %d";

		// Prepare the query with values
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is escaped with esc_sql(), status_query contains placeholders (%d), query string contains placeholders for wpdb->prepare()
		$query = $wpdb->prepare( $query_string, array_merge( $statuses, array( $retry_date_utc, \Sublium_WCS\Includes\Main\Subscriptions::BATCH_SIZE ) ) );

		$subscriptions = $wpdb->get_col( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Query is prepared above

		return ! empty( $subscriptions ) ? $subscriptions : array();
	}

	/**
	 * Get upcoming pending cancelled subscriptions
	 *
	 * @return array
	 */
	public function get_upcoming_pending_cancelled_subscriptions() {
		global $wpdb;
		$next_payment_date_utc = Dates::get_current_utc_date();

		$table_name = $this->get_table_name();

		$statuses = array( Subscription::STATUSES['PENDING_CANCEL'] );

		/** Convert statuses array to SQL-friendly format */
		$status_placeholders = array_fill( 0, count( $statuses ), '%d' );
		$status_query        = implode( ',', $status_placeholders );

		/** Convert end statuses array to SQL-friendly format */
		$end_statuses            = array( Subscription::STATUSES['ACTIVE'], Subscription::STATUSES['TRIALING'] );
		$end_status_placeholders = array_fill( 0, count( $end_statuses ), '%d' );
		$end_status_query        = implode( ',', $end_status_placeholders );

		// Build the query with proper placeholders
		$query = 'SELECT `id` FROM ' . esc_sql( $table_name ) . ' WHERE (
		    `status` IN (' . $status_query . ') AND `next_payment_date_utc` <= %s
		) OR (
		    `status` IN (' . $end_status_query . ') AND `end_date_utc` != %s AND `end_date_utc` <= %s
		)
        ORDER BY `next_payment_date_utc` ASC
        LIMIT %d';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$subscriptions = $wpdb->get_col(
			$wpdb->prepare(
				$query, // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				array_merge(
					$statuses,
					array(
						$next_payment_date_utc,
					),
					$end_statuses,
					array(
						'0000-00-00 00:00:00',
						$next_payment_date_utc,
						\Sublium_WCS\Includes\Main\Subscriptions::BATCH_SIZE,
					)
				)
			)
		);

		return ! empty( $subscriptions ) ? $subscriptions : array();
	}

	/**
	 * Get overdue subscriptions
	 *
	 * @param string $next_payment_date_utc Date in UTC
	 *
	 * @return array
	 */
	public function get_overdue_subscriptions( $next_payment_date_utc = '' ) {
		global $wpdb;
		if ( empty( $next_payment_date_utc ) ) {
			$next_payment_date_utc = Dates::get_current_utc_date();
		}

		$table_name     = esc_sql( $this->get_table_name() );
		$overdue_status = (int) Subscription::STATUSES['OVERDUE'];

		//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$subscriptions = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM ' . esc_sql( $table_name ) . ' WHERE status = %d AND next_payment_date_utc <= %s ORDER BY next_payment_date_utc ASC LIMIT %d',
				$overdue_status,
				esc_sql( $next_payment_date_utc ),
				(int) \Sublium_WCS\Includes\Main\Subscriptions::BATCH_SIZE
			),
			ARRAY_A
		);

		return ! empty( $subscriptions ) ? $this->get_results( $subscriptions ) : array();
	}

	public function get_subscriptions_by_status( $status, $limit = 50 ) {
		return $this->read( array( 'status' => $status ), $limit );
	}

	public function get_subscriptions_by_user( $user_id ) {
		return $this->read( array( 'user_id' => $user_id ) );
	}

	/**
	 * Get subscription ID , Parent ID which subscription about to end in X/Y days.
	 *
	 * @param $target_date
	 * @param $statuses
	 *
	 * @return array|object|\stdClass[]
	 */
	public function get_pre_renewal_subscriptions( $target_date, $limit = 20, $offset = 0, $statuses = array() ) {
		if ( empty( $statuses ) ) {
			$statuses = array(
				Subscription::STATUSES['ACTIVE'],
				Subscription::STATUSES['TRIALING'],
			);
		}

		$start_datetime = $target_date . ' 00:00:00';
		$end_datetime   = $target_date . ' 23:59:59';

		$conditions = array(
			'status'                => array(
				'operator' => 'IN',
				'value'    => $statuses,
			),
			'next_payment_date_utc' => array(
				'operator' => 'BETWEEN',
				'value'    => array( $start_datetime, $end_datetime ),
			),
		);

		return $this->read( $conditions, $limit, $offset, 'id', 'ASC', 'id, parent_order_id' );
	}

	/**
	 * Get subscriptions with expiring card details for the specified user IDs.
	 *
	 * @param array $user_ids The user IDs to fetch subscriptions for.
	 *
	 * @return array An array of subscriptions with the `user_id` and `parent_order_id` fields.
	 */
	public function get_subscriptions_with_expiring_cards( $user_ids, $limit, $offset ) {
		if ( empty( $user_ids ) ) {
			return array();
		}

		$conditions = array(
			'user_id' => array(
				'operator' => 'IN',
				'value'    => $user_ids,
			),
		);

		return $this->read( $conditions, $limit, $offset, 'id', 'ASC', 'id, parent_order_id, user_id' );
	}

	/**
	 * Get formatted filter args
	 *
	 * @param array $data
	 *
	 * @return array
	 */
	public function get_formatted_filter_args( $data = array() ) {
		if ( empty( $data ) ) {
			return array();
		}

		$filter_data = array();

		foreach ( $data as $filter ) {
			switch ( $filter['filter'] ) {
				case 'plan_type':
					if ( ! empty( $filter['data'] ) && is_array( $filter['data'] ) ) {
						$filter_data[ $filter['filter'] ] = array(
							'operator' => 'IN',
							'value'    => array_map( 'intval', $filter['data'] ),
						);
					}
					break;
				case 'created_at':
				case 'next_payment_date':
				case 'last_payment_date':
				case 'end_date':
					$filter_data[ $filter['filter'] ] = array(
						'operator' => 'BETWEEN',
						'value'    => array(
							$filter['data']['after'],
							$filter['data']['before'],
						),
					);
					break;
				case 'product':
					if ( ! empty( $filter['data'] ) ) {
						$product_query   = '';
						$subscription_db = new SubscriptionsDB();
						foreach ( $filter['data'] as $product ) {
							if ( ! empty( $product_query ) ) {
								$product_query .= ' AND ';
							}
							if ( ! empty( $product['id'] ) ) {
								$product_query .= "items LIKE '%" . $subscription_db->escape_query_str( $product['id'], 'int' ) . "%' ";
							}
						}
						if ( ! empty( $product_query ) ) {
							$filter_data['items'] = array(
								'operator' => 'DIRECTQUERY',
								'value'    => $product_query,
							);
						}
					}
					break;
				case 'status':
					if ( ! empty( $filter['data'] ) && is_array( $filter['data'] ) ) {
						$filter_data[ $filter['filter'] ] = array(
							'operator' => 'IN',
							'value'    => array_map( 'intval', $filter['data'] ),
						);
					}
					break;
			}
		}

		return $filter_data;
	}

	/**
	 * Filter list
	 *
	 * @return array[]
	 */
	public function get_filter_list() {
		return array(
			array(
				'type'  => 'sticky',
				'rules' => array(
					array(
						'slug'          => 'plan_type',
						'title'         => __( 'Plan Type', 'sublium-subscriptions-for-woocommerce' ),
						'type'          => 'checklist',
						'multiple'      => true,
						'op_label'      => __( 'Plan Type', 'sublium-subscriptions-for-woocommerce' ),
						'required'      => array( 'data' ),
						'readable_text' => '{{value /}}',
						'options'       => $this->get_subscription_type(),
						'is_pro'        => true,
					),
					array(
						'slug'          => 'created_at',
						'title'         => __( 'Created On', 'sublium-subscriptions-for-woocommerce' ),
						'type'          => 'date-range',
						'op_label'      => __( 'Created On', 'sublium-subscriptions-for-woocommerce' ),
						'required'      => array( 'rule', 'data' ),
						'readable_text' => '{{value /}}',
						'is_pro'        => true,
					),
					array(
						'slug'          => 'next_payment_date',
						'title'         => __( 'Next Payment', 'sublium-subscriptions-for-woocommerce' ),
						'type'          => 'date-range',
						'op_label'      => __( 'Next Payment', 'sublium-subscriptions-for-woocommerce' ),
						'required'      => array( 'rule', 'data' ),
						'readable_text' => '{{value /}}',
						'isFuture'      => true,
						'is_pro'        => true,
					),
					array(
						'slug'          => 'last_payment_date',
						'title'         => __( 'Last Order', 'sublium-subscriptions-for-woocommerce' ),
						'type'          => 'date-range',
						'op_label'      => __( 'Last Order', 'sublium-subscriptions-for-woocommerce' ),
						'required'      => array( 'rule', 'data' ),
						'readable_text' => '{{value /}}',
						'is_pro'        => true,
					),
					array(
						'slug'          => 'end_date',
						'title'         => __( 'Ends On', 'sublium-subscriptions-for-woocommerce' ),
						'type'          => 'date-range',
						'op_label'      => __( 'Ends On', 'sublium-subscriptions-for-woocommerce' ),
						'required'      => array( 'rule', 'data' ),
						'readable_text' => '{{value /}}',
						'is_pro'        => true,
					),
					array(
						'slug'          => 'product',
						'title'         => __( 'Product', 'sublium-subscriptions-for-woocommerce' ),
						'type'          => 'product',
						'op_label'      => __( 'Product', 'sublium-subscriptions-for-woocommerce' ),
						'required'      => array( 'data' ),
						'readable_text' => '{{value /}}',
						'is_pro'        => true,
					),
					array(
						'slug'          => 'status',
						'title'         => __( 'Status', 'sublium-subscriptions-for-woocommerce' ),
						'type'          => 'checklist',
						'multiple'      => true,
						'options'       => SubscriptionController::get_default_status(),
						'op_label'      => __( 'Status', 'sublium-subscriptions-for-woocommerce' ),
						'required'      => array( 'data' ),
						'readable_text' => '{{rule /}} - {{value /}}',
						'is_pro'        => true,
					),
				),
			),
		);
	}

	/**
	 * Get subscription type
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_subscription_type() {
		$planType = PlanHelper::get_plan_types();
		$data     = array();
		foreach ( $planType as $key => $value ) {
			$data[ $key ] = $value['name'];
		}

		return $data;
	}
}
