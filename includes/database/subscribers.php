<?php

namespace Sublium_WCS\Includes\database;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\database;

class Subscribers extends database {
	public function get_table_name() {
		global $wpdb;

		return $wpdb->prefix . 'sublium_wcs_subscribers';
	}

	public function create_table() {
		global $wpdb;
		$this->create_db_table(
			"CREATE TABLE {$wpdb->prefix}sublium_wcs_subscribers (
            id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT(10) UNSIGNED DEFAULT NULL,
            email VARCHAR(190) NOT NULL,
            joined_date DATETIME NOT NULL,
            status TINYINT(1) UNSIGNED DEFAULT 1,
            last_order_date DATETIME DEFAULT NULL,
            next_renewal_date DATETIME DEFAULT NULL,
            subscriptions LONGTEXT,
            renewals_count SMALLINT UNSIGNED DEFAULT 0,
            active_count SMALLINT UNSIGNED DEFAULT 0,
            inactive_count SMALLINT UNSIGNED DEFAULT 0,
            revenue FLOAT DEFAULT 0.00,
            revenue_base FLOAT DEFAULT 0.00,
            purchased_products LONGTEXT,
            active_subscription_products LONGTEXT,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY email (email),
            KEY joined_date (joined_date),
            KEY status (status),
            KEY last_order_date (last_order_date),
            KEY next_renewal_date (next_renewal_date),
            KEY renewals_count (renewals_count),
            KEY active_count (active_count),
            KEY inactive_count (inactive_count),
            KEY revenue_base (revenue_base)
        ) {$this->charset_collate};"
		);
	}

	protected function map_data_types( $data, $is_update = false ) {
		$subscriptions = null;
		if ( isset( $data['subscriptions'] ) && is_array( $data['subscriptions'] ) ) {
			$subscriptions = wp_json_encode( $data['subscriptions'] );
		}

		$purchased_products = null;
		if ( isset( $data['purchased_products'] ) && is_array( $data['purchased_products'] ) ) {
			$purchased_products = wp_json_encode( $data['purchased_products'] );
		}

		$active_subscription_products = null;
		if ( isset( $data['active_subscription_products'] ) && is_array( $data['active_subscription_products'] ) ) {
			$active_subscription_products = wp_json_encode( $data['active_subscription_products'] );
		}

		$subscriber_data = array(
			'user_id'                      => isset( $data['user_id'] ) ? (int) $data['user_id'] : null,
			'email'                        => isset( $data['email'] ) ? sanitize_email( $data['email'] ) : '',
			'status'                       => isset( $data['status'] ) ? (int) $data['status'] : 1,
			'last_order_date'              => isset( $data['last_order_date'] ) ? sanitize_text_field( $data['last_order_date'] ) : null,
			'next_renewal_date'            => isset( $data['next_renewal_date'] ) ? sanitize_text_field( $data['next_renewal_date'] ) : null,
			'subscriptions'                => $subscriptions,
			'renewals_count'               => isset( $data['renewals_count'] ) ? (int) $data['renewals_count'] : 0,
			'active_count'                 => isset( $data['active_count'] ) ? (int) $data['active_count'] : 0,
			'inactive_count'               => isset( $data['inactive_count'] ) ? (int) $data['inactive_count'] : 0,
			'revenue'                      => isset( $data['revenue'] ) ? (float) $data['revenue'] : 0.00,
			'revenue_base'                 => isset( $data['revenue_base'] ) ? (float) $data['revenue_base'] : 0.00,
			'purchased_products'           => $purchased_products,
			'active_subscription_products' => $active_subscription_products,
		);
		if ( ! $is_update ) {
			$subscriber_data['joined_date'] = isset( $data['joined_date'] ) ? sanitize_text_field( $data['joined_date'] ) : current_time( 'mysql' );
		}

		return $subscriber_data;
	}

	public function get( $args ) {
		if ( empty( $args ) ) {
			return null;
		}
		global $wpdb;
		if ( isset( $args['user_id'] ) && $args['user_id'] > 0 ) {
			$query = $wpdb->prepare( "SELECT * FROM {$this->table} WHERE user_id = %d", (int) $args['user_id'] );//phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} elseif ( ! empty( $args['email'] ) ) {
			$query = $wpdb->prepare( "SELECT * FROM {$this->table} WHERE email = %s", $args['email'] );//phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} else {
			$query = $wpdb->prepare( "SELECT * FROM {$this->table} WHERE id = %d", $args['id'] );//phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}

		$result = $wpdb->get_row( $query, ARRAY_A );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared

		return $result ? $this->get_results( array( $result ) )[0] : null;
	}

	public function update( $id, $data ) {
		global $wpdb;
		$data    = $this->map_data_types( $data, true );
		$formats = $this->get_formats( $data );

		$subscriber = $this->get( array( 'id' => $id ) );

		if ( ! $subscriber && ! empty( $data['email'] ) ) {
			$subscriber = $this->get( array( 'email' => $data['email'] ) );
		}

		if ( $subscriber ) {
			return $wpdb->update( $this->table, $data, array( 'id' => $subscriber['id'] ), $formats, array( '%d' ) );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		return false;
	}

	protected function get_field_types() {
		return array(
			'user_id'                      => '%d',
			'email'                        => '%s',
			'status'                       => '%d',
			'last_order_date'              => '%s',
			'next_renewal_date'            => '%s',
			'subscriptions'                => '%s',
			'renewals_count'               => '%d',
			'active_count'                 => '%d',
			'inactive_count'               => '%d',
			'revenue'                      => '%f',
			'revenue_base'                 => '%f',
			'purchased_products'           => '%s',
			'active_subscription_products' => '%s',
			'joined_date'                  => '%s',
		);
	}

	/**
	 * Get formatted filter args
	 *
	 * @param $data
	 *
	 * @return array
	 */
	public function get_formatted_filter_args( $data ) {
		if ( empty( $data ) ) {
			return array();
		}

		$filter_data = array();
		foreach ( $data as $filter ) {
			switch ( $filter['filter'] ) {
				case 'status':
					if ( isset( $filter['data'] ) && $filter['data'] !== '' ) {
						$filter_data['status'] = array(
							'operator' => '=',
							'value'    => $filter['data'],
						);
					}
					break;
				case 'joined_date':
				case 'next_renewal_date':
				case 'last_order_date':
					if ( ! empty( $filter['data'] ) ) {
						$filter_data[ $filter['filter'] ] = array(
							'operator' => 'BETWEEN',
							'value'    => array(
								$filter['data']['after'],
								$filter['data']['before'],
							),
						);
					}
					break;
				case 'renewal_order':
					if ( isset( $filter['data'] ) && ! empty( $filter['rule'] ) ) {
						$filter_data['renewals_count'] = array(
							'operator' => $filter['rule'],
							'value'    => intval( $filter['data'] ),
						);
					}
					break;

				case 'revenue':
					if ( isset( $filter['data'] ) && ! empty( $filter['rule'] ) ) {
						$filter_data['revenue'] = array(
							'operator' => $filter['rule'],
							'value'    => (float) ( $filter['data'] ),
						);
					}
					break;
				case 'product':
					if ( ! empty( $filter['data'] ) ) {
						$product_query = array();
						$operator      = ! empty( $filter['rule'] ) && in_array( $filter['rule'], array( 'AND', 'OR' ) ) ? $filter['rule'] : 'AND';
						foreach ( $filter['data'] as $product ) {
							if ( ! empty( $product['id'] ) ) {
								$product_query[] = "active_subscription_products LIKE '%" . '"' . $this->escape_query_str( $product['id'], 'int' ) . '"' . "%' ";
							}
						}
						if ( ! empty( $product_query ) ) {
							$filter_data['active_subscription_products'] = array(
								'operator' => 'DIRECTQUERY',
								'value'    => implode( " $operator ", $product_query ),
							);
						}
					}
					break;
			}
		}

		return $filter_data;
	}

	public function get_filter_list() {
		return array(
			array(
				'type'  => 'sticky',
				'rules' => array(
					array(
						'slug'          => 'status',
						'title'         => __( 'Subscribers Status', 'sublium-subscriptions-for-woocommerce' ),
						'type'          => 'select',
						'op_label'      => __( 'Customer Status', 'sublium-subscriptions-for-woocommerce' ),
						'required'      => array( 'data' ),
						'readable_text' => '{{value /}}',
						'is_pro'        => true,
						'options'       => array(
							'1' => __( 'Active', 'sublium-subscriptions-for-woocommerce' ),
							'0' => __( 'Inacative', 'sublium-subscriptions-for-woocommerce' ),
						),
					),
					array(
						'slug'          => 'joined_date',
						'title'         => __( 'Joined Date', 'sublium-subscriptions-for-woocommerce' ),
						'type'          => 'date-range',
						'op_label'      => __( 'Time Period', 'sublium-subscriptions-for-woocommerce' ),
						'required'      => array( 'rule', 'data' ),
						'is_pro'        => true,
						'readable_text' => '{{value /}}',
					),
					array(
						'slug'          => 'next_renewal_date',
						'title'         => __( 'Next Payment', 'sublium-subscriptions-for-woocommerce' ),
						'type'          => 'date-range',
						'op_label'      => __( 'Time Period', 'sublium-subscriptions-for-woocommerce' ),
						'required'      => array( 'rule', 'data' ),
						'is_pro'        => true,
						'readable_text' => '{{value /}}',
						'isFuture'      => true,
					),
					array(
						'slug'          => 'last_order_date',
						'title'         => __( 'Last Order', 'sublium-subscriptions-for-woocommerce' ),
						'type'          => 'date-range',
						'op_label'      => __( 'Time Period', 'sublium-subscriptions-for-woocommerce' ),
						'required'      => array( 'rule', 'data' ),
						'is_pro'        => true,
						'readable_text' => '{{value /}}',
					),
					array(
						'slug'          => 'renewal_order',
						'title'         => __( 'Renewal Orders', 'sublium-subscriptions-for-woocommerce' ),
						'type'          => 'number',
						'required'      => array( 'rule', 'data' ),
						'is_pro'        => true,
						'readable_text' => '{{value /}}',
						'op_label'      => __( 'Count', 'sublium-subscriptions-for-woocommerce' ),
						'operators'     => array(
							'='  => __( 'is equal to', 'sublium-subscriptions-for-woocommerce' ),
							'>'  => __( 'is greater than', 'sublium-subscriptions-for-woocommerce' ),
							'<'  => __( 'is less than', 'sublium-subscriptions-for-woocommerce' ),
							'>=' => __( 'is greater or equal to', 'sublium-subscriptions-for-woocommerce' ),
							'<=' => __( 'is less or equal to', 'sublium-subscriptions-for-woocommerce' ),

						),
					),
					array(
						'slug'          => 'revenue',
						'title'         => __( 'Total Revenue', 'sublium-subscriptions-for-woocommerce' ),
						'type'          => 'number',
						'required'      => array( 'rule', 'data' ),
						'is_pro'        => true,
						'readable_text' => '{{rule /}} - {{value /}}',
						'op_label'      => __( 'Order Value', 'sublium-subscriptions-for-woocommerce' ),
						'operators'     => array(
							'='  => __( 'is equal to', 'sublium-subscriptions-for-woocommerce' ),
							'>'  => __( 'is greater than', 'sublium-subscriptions-for-woocommerce' ),
							'<'  => __( 'is less than', 'sublium-subscriptions-for-woocommerce' ),
							'>=' => __( 'is greater or equal to', 'sublium-subscriptions-for-woocommerce' ),
							'<=' => __( 'is less or equal to', 'sublium-subscriptions-for-woocommerce' ),

						),
					),
					array(
						'slug'          => 'product',
						'title'         => __( 'Active Products', 'sublium-subscriptions-for-woocommerce' ),
						'type'          => 'product',
						'op_label'      => __( 'Active Products', 'sublium-subscriptions-for-woocommerce' ),
						'required'      => array( 'data' ),
						'is_pro'        => true,
						'readable_text' => '{{value /}}',
					),
				),
			),
		);
	}
}
