<?php

namespace Sublium_WCS\Includes\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\API;
use Sublium_WCS\Includes\database\Subscribers as SubscribersDB;
use Sublium_WCS\Includes\Helpers\Utility;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription as SubscriptionController;
use Sublium_WCS\Includes\database\Subscriptions as SubscriptionsDB;
use Sublium_WCS\Includes\database\SubscriptionActivity as SubscriptionActivityDB;
use WP_Query;
use WP_REST_Server;

class Subscribers extends API {
	/**
	 * Events constructor.
	 */
	public function __construct() {
		$this->base = 'subscribers';

		parent::register_routes( array( 'list', 'delete' ) );

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/bulk-delete',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'bulk_delete' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<id>[\d]+)/subscriptions',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_subscriber_subscriptions' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<id>[\d]+)/orders',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_subscriber_orders' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);
	}

	public function get_items( $request ) {
		// Parse request parameters
		$search      = isset( $this->args['search'] ) ? $this->sanitize_rest_args( $this->args['search'], 'string' ) : '';
		$limit       = isset( $this->args['limit'] ) ? $this->sanitize_rest_args( $this->args['limit'], 'int' ) : 25;
		$offset      = isset( $this->args['offset'] ) ? $this->sanitize_rest_args( $this->args['offset'], 'int' ) : 0;
		$order       = isset( $this->args['order'] ) ? $this->sanitize_rest_args( $this->args['order'], 'string' ) : 'DESC';
		$orderby     = isset( $this->args['orderby'] ) ? $this->sanitize_rest_args( $this->args['orderby'], 'string' ) : 'joined_date';
		$filter_list = isset( $this->args['filter_list'] ) ? $this->sanitize_rest_args( $this->args['filter_list'], 'bool' ) : false;
		$filter_data = isset( $this->args['filters'] ) ? $this->args['filters'] : array();

		if ( ! empty( $filter_data ) && $this->is_json( $filter_data ) ) {
			$filter_data = json_decode( $filter_data, true );
		}

		$args = array();

		// Handle search
		if ( ! empty( $search ) ) {
			$args['email'] = array(
				'operator' => 'LIKE',
				'value'    => '%' . $search . '%',
			);
		}

		$subscribers = new SubscribersDB();
		if ( ! empty( $filter_data ) ) {
			$formatted_filters = $subscribers->get_formatted_filter_args( $filter_data );

			if ( ! empty( $formatted_filters ) ) {
				$args = array_merge( $args, $formatted_filters );
			}
		}

		$results = $subscribers->read( $args, $limit, $offset, $orderby, $order );

		if ( $filter_list ) {
			$this->extra_data['filterList'] = $subscribers->get_filter_list();
		}

		if ( empty( $results ) ) {
			return $this->success_response( array( 'items' => array() ), __( 'No Subscribers Found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$items = $this->format_subscriber_data( $results );

		$this->extra_data = array_merge(
			$this->extra_data,
			array(
				'total'  => $subscribers->count( $args ),
				'limit'  => $limit,
				'offset' => $offset,
			)
		);

		return $this->success_response( array( 'items' => $items ), __( 'Successfully fetched Subscribers', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Get subscriber subscriptions with detailed data
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_subscriber_subscriptions( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$id           = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;
		$contact_info = isset( $this->args['contact_info'] ) ? $this->sanitize_rest_args( $this->args['contact_info'], 'bool' ) : true;
		$limit        = isset( $this->args['limit'] ) ? $this->sanitize_rest_args( $this->args['limit'], 'int' ) : 25;
		$offset       = isset( $this->args['offset'] ) ? $this->sanitize_rest_args( $this->args['offset'], 'int' ) : 0;

		if ( empty( $id ) ) {
			return $this->error_response( __( 'No subscriber id provided', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$subscriptions_data = $this->get_subscriptions( $id, true, $limit, $offset );
		$subscriptions      = $subscriptions_data['subscriptions'] ?? array();

		if ( empty( $subscriptions ) ) {
			return $this->success_response( array( 'items' => array() ), __( 'No Subscriptions Found for this subscriber', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Format detailed subscription data
		$subscriber_data = array();
		// $planType        = Plan::get_plan_types();

		$products_arr = array();

		foreach ( $subscriptions as $sub_data ) {
			$subscription = sublium_get_subscription( $sub_data['id'] );

			if ( ! $subscription->exists ) {
				continue;
			}

			// Get subscription items
			$product_ids  = $subscription->get_items();
			$products_arr = array_merge( $products_arr, $product_ids );

			$subscriber_data[] = array(
				'id'                 => $subscription->get_id(),
				'status'             => $subscription->get_status(),
				'status_label'       => $subscription->get_subscription_status_display(),
				'subscription_items' => $subscription->get_subscription_items(),
			);
		}
		$products_data = ! empty( $products_arr ) ? Utility::get_product_data( $products_arr ) : array();

		$data = array(
			'items'           => $subscriber_data,
			'products'        => $products_data,
			'total'           => $subscriptions_data['total'] ?? 0,
			'limit'           => $limit,
			'offset'          => $offset,
			'subscriber_data' => ! empty( $contact_info ) ? $this->get_subscriber_data( $id ) : array(),
		);

		return $this->success_response( $data, __( 'Successfully fetched detailed subscriber subscriptions', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Get subscriber orders with detailed data
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_subscriber_orders( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$id     = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;
		$limit  = isset( $this->args['limit'] ) ? $this->sanitize_rest_args( $this->args['limit'], 'int' ) : 25;
		$offset = isset( $this->args['offset'] ) ? $this->sanitize_rest_args( $this->args['offset'], 'int' ) : 0;

		if ( empty( $id ) ) {
			return $this->error_response( __( 'No subscriber id provided', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$page             = ( $offset / $limit ) + 1;
		$subscribers      = new SubscribersDB();
		$result           = $subscribers->get( array( 'id' => $id ) );
		$subscription_ids = ! empty( $result['subscriptions'] ) && is_array( $result['subscriptions'] ) ? $result['subscriptions'] : array();

		if ( empty( $subscription_ids ) ) {
			return $this->success_response( array( 'items' => array() ), __( 'No Subscriptions Found for this subscriber', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$orders              = $this->get_subscription_orders(
			$subscription_ids,
			array(
				'status' => array(),
				'limit'  => $limit,
				'page'   => $page,
			)
		);
		$subscription_orders = $orders['orders'] ?? array();

		if ( empty( $subscription_ids ) ) {
			return $this->success_response( array( 'items' => array() ), __( 'No Subscriptions Found for this subscriber', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Collect all orders from all subscriptions
		$all_orders = array();
		if ( ! empty( $subscription_orders ) ) {
			foreach ( $subscription_orders as $order ) {
				if ( ! $order instanceof \WC_Order ) {
					continue;
				}

				$subscription_id = $order->get_meta( '_sublium_wcs_subscription_id' );
				$order_type      = $order->get_meta( '_sublium_subscription_renewal' ) === 'yes' ? __( 'Renewal', 'sublium-subscriptions-for-woocommerce' ) : ( sublium_order_is_upgrade( $order ) ? __( 'Upgrade', 'sublium-subscriptions-for-woocommerce' ) : __( 'Parent', 'sublium-subscriptions-for-woocommerce' ) );

				$all_orders[] = array(
					'order_id'        => $order->get_id(),
					'subscription_id' => $subscription_id,
					'status'          => $order->get_status(),
					'order_link'      => $order->get_edit_order_url(),
					'created_on'      => $order->get_date_created()->date( 'Y-m-d H:i:s' ),
					'transaction_id'  => $order->get_transaction_id(),
					'amount'          => $order->get_formatted_order_total(),
					'is_paid'         => $order->is_paid(),
					'order_type'      => $order_type,
				);
			}
		}

		// Sort all orders by creation date (newest first)
		usort(
			$all_orders,
			function ( $a, $b ) {
				return strtotime( $b['created_on'] ) - strtotime( $a['created_on'] );
			}
		);

		$data = array(
			'items'  => $all_orders,
			'total'  => $orders['count'] ?? 0,
			'limit'  => $limit,
			'offset' => $offset,
		);

		return $this->success_response( $data, __( 'Successfully fetched subscriber orders', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Get subscriber data
	 *
	 * @param $id
	 *
	 * @return array|mixed|\WP_Error
	 */
	public function get_subscriber_data( $id ) {
		if ( empty( $id ) ) {
			return $this->error_response( __( 'No subscriber id provided', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$data    = new SubscribersDB();
		$results = $data->get( array( 'id' => $id ) );
		if ( empty( $results ) ) {
			return $this->error_response( __( 'No subscriber found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		return $this->format_subscriber_info( $results );
	}

	/**
	 * Format subscriber info for response
	 *
	 * @param $result
	 *
	 * @return array
	 */
	protected function format_subscriber_info( $result ) {
		if ( empty( $result ) ) {
			return array();
		}

		// Get contact details from subscription
		$subscription_ids = is_array( $result['subscriptions'] ) ? $result['subscriptions'] : explode( ',', $result['subscriptions'] );
		$contact_details  = array();
		// $payment_details  = [];
		$total_orders = 0;

		// Get user data for personal details
		$user_data = array();
		if ( ! empty( $result['user_id'] ) ) {
			$user = get_user_by( 'ID', $result['user_id'] );
			if ( $user ) {
				$user_data = array(
					'first_name'       => $user->first_name ?: '',
					'last_name'        => $user->last_name ?: '',
					'phone'            => get_user_meta( $user->ID, 'billing_phone', true ) ?: '',
					'billing_address'  => array(
						'address_1' => get_user_meta( $user->ID, 'billing_address_1', true ) ?: '',
						'address_2' => get_user_meta( $user->ID, 'billing_address_2', true ) ?: '',
						'city'      => get_user_meta( $user->ID, 'billing_city', true ) ?: '',
						'state'     => get_user_meta( $user->ID, 'billing_state', true ) ?: '',
						'postcode'  => get_user_meta( $user->ID, 'billing_postcode', true ) ?: '',
						'country'   => get_user_meta( $user->ID, 'billing_country', true ) ?: '',
					),
					'shipping_address' => array(
						'address_1' => get_user_meta( $user->ID, 'shipping_address_1', true ) ?: '',
						'address_2' => get_user_meta( $user->ID, 'shipping_address_2', true ) ?: '',
						'city'      => get_user_meta( $user->ID, 'shipping_city', true ) ?: '',
						'state'     => get_user_meta( $user->ID, 'shipping_state', true ) ?: '',
						'postcode'  => get_user_meta( $user->ID, 'shipping_postcode', true ) ?: '',
						'country'   => get_user_meta( $user->ID, 'shipping_country', true ) ?: '',
					),
				);
			}
		}

		if ( ! empty( $subscription_ids ) ) {
			$total_orders        = $this->get_subscription_orders( $subscription_ids, array( 'status' => array() ), true );
			$latest_subscription = sublium_get_subscription( max( $subscription_ids ) );
			if ( $latest_subscription && $latest_subscription->exists ) {
				// $payment_method = SubscriptionHelper::get_payment_method( $latest_subscription );

				$contact_details = array(
					'first_name'       => $user_data['first_name'] ?? '',
					'last_name'        => $user_data['last_name'] ?? '',
					'email'            => $result['email'],
					'phone'            => $user_data['phone'] ?? '',
					'billing_address'  => $this->get_formatted_address( $user_data['billing_address'] ),
					'shipping_address' => $this->get_formatted_address( $user_data['shipping_address'] ),
				);
			}
		}

		$total_activity = 0;
		if ( ! empty( $result['user_id'] ) ) {
			$activity_db    = new SubscriptionActivityDB();
			$activity       = $activity_db->get_subscription_activity_list( '', array(), 10, 0, 'created_at', 'DESC', $result['user_id'] );
			$total_activity = $activity['total'] ?? 0;
		}

		/** Get total ARR and MRR for the subscriber */
		$subscriptions_db = new SubscriptionsDB();
		$subscriptions    = $subscriptions_db->read(
			array(
				'user_id' => array(
					'operator' => '=',
					'value'    => $result['user_id'],
				),
				'status'  => array(
					'operator' => 'IN',
					'value'    => array( 2, 3 ), // Active and Trialing status
				),
			)
		);

		/** Calculate total ARR and MRR for the subscriber */
		$total_arr = 0;
		$total_mrr = 0;
		foreach ( $subscriptions as $subscription_data ) {
			$total_arr += $subscription_data['arr'] ?? 0;
			$total_mrr += $subscription_data['mrr'] ?? 0;
		}

		return array(
			'last_order_date'   => $result['last_order_date'] ?? '',
			'next_renewal_date' => $result['next_renewal_date'] ?? '',
			'active'            => (int) $result['active_count'],
			'total_orders'      => (int) $total_orders['count'] ?? 0,
			'joined_date'       => $result['joined_date'] ?? '',
			'total_revenue'     => $result['revenue'] ?? 0,
			'contact_details'   => $contact_details,
			'user_id'           => $result['user_id'] ?? 0,
			'status'            => (int) ( $result['status'] ),
			'total_activity'    => (int) $total_activity,
			'total_arr'         => $total_arr,
			'total_mrr'         => $total_mrr,
		);
	}

	/**
	 * Get formatted address
	 *
	 * @param $address
	 *
	 * @return string
	 */
	public function get_formatted_address( $address ) {
		if ( empty( $address ) ) {
			return '';
		}

		return WC()->countries->get_formatted_address( $address );
	}

	/**
	 * Format subscriber data for response
	 *
	 * @param $results
	 *
	 * @return array
	 */
	protected function format_subscriber_data( $results ) {
		if ( empty( $results ) ) {
			return array();
		}
		$product  = array();
		$user_ids = array();

		foreach ( $results as $result ) {
			if ( is_array( $result['active_subscription_products'] ) && ! empty( $result['active_subscription_products'] ) ) {
				$product = array_merge( $product, $result['active_subscription_products'] );
			}
			$user_ids[] = $result['user_id'];
		}
		$product_data = ! empty( $product ) ? Utility::get_product_data( $product ) : array();
		$users_data   = array();

		if ( ! empty( $user_ids ) ) {
			foreach ( $user_ids as $id ) {
				$users_data[ $id ] = get_user_by( 'ID', $id );
			}
		}

		return array_map(
			function ( $row ) use ( $users_data, $product_data ) {
				$user_data = $users_data[ $row['user_id'] ] ?? '';
				$name      = ! empty( $user_data ) ? $user_data->first_name . ' ' . $user_data->last_name : '-';

				$p_data = is_array( $row['active_subscription_products'] ) && ! empty( $row['active_subscription_products'] ) ? array_filter(
					array_map(
						function ( $product ) use ( $product_data ) {
							return isset( $product_data[ $product ] ) ? $product_data[ $product ] : array();
						},
						$row['active_subscription_products']
					)
				) : array();

				return array(
					'id'                => (int) ( $row['id'] ),
					'name'              => $name,
					'subscription_id'   => $row['subscriptions'],
					'email'             => $row['email'],
					'joined_date'       => $row['joined_date'],
					'status'            => (int) ( $row['status'] ),
					'renewals_count'    => (int) ( $row['renewals_count'] ),
					'revenue'           => $row['revenue'],
					'products'          => array_values( $p_data ),
					'last_order_date'   => $row['last_order_date'],
					'next_renewal_date' => $row['next_renewal_date'],
				);
			},
			$results
		);
	}

	/**
	 * Get all subscriptions for a subscriber
	 *
	 * @param $id
	 *
	 * @return array
	 */
	protected function get_subscriptions( $id, $count = false, $limit = 10, $offset = 0 ) {
		$subscribersDB = new SubscribersDB();
		$subscriber    = $subscribersDB->read( array( 'id' => $id ), 1 );

		if ( empty( $subscriber ) ) {
			return array();
		}

		$subscriber_data = $subscriber[0];
		$user_id         = $subscriber_data['user_id'];

		if ( empty( $user_id ) ) {
			return array();
		}

		// Get all subscription IDs for this user
		$subscription_db = new SubscriptionsDB();

		// Always get the subscriptions
		$subscriptions = $subscription_db->read( array( 'user_id' => $user_id ), $limit, $offset, 'created_at', 'DESC', 'id' );

		if ( empty( $subscriptions ) ) {
			return array();
		}

		$result = array(
			'subscriptions' => $subscriptions,
			'user_id'       => $user_id,
		);

		if ( $count ) {
			$subscriptions_count = $subscription_db->count( array( 'user_id' => $user_id ) );
			$result['total']     = $subscriptions_count;
		}

		return $result;
	}

	/**
	 * Get count of orders for a subscription
	 *
	 * @param SubscriptionController $subscription
	 * @param array                  $args
	 *
	 * @return array/int
	 */
	protected function get_subscription_orders( $subscription_ids, $args = array(), $count = false ) {
		// Default arguments
		$default_args = array(
			'status'     => array(),
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'meta_query' => array(
				array(
					'key'     => '_sublium_wcs_subscription_id',
					'value'   => $subscription_ids,
					'compare' => 'IN',
				),
			),
			'limit'      => 10,
			'page'       => 1,
		);

		// Merge with user provided args
		$args = wp_parse_args( $args, $default_args );

		// Check if HPOS is enabled
		$is_hpos_enabled = get_option( 'woocommerce_custom_orders_table_enabled' ) === 'yes';

		if ( $is_hpos_enabled ) {
			// Use existing HPOS method with limit -1 for count
			$result     = array();
			$count_args = array_merge(
				$args,
				array(
					'limit'  => - 1,
					'return' => 'ids',
					'fields' => 'ids',
				)
			);

			$result['count'] = count( wc_get_orders( $count_args ) );

			if ( $count ) {
				return $result;
			}

			$result['orders'] = wc_get_orders( $args );

			return $result;
		} else {
			// Handle traditional post meta storage
			$meta_query = array();

			// Handle subscription IDs array
			$subscription_query = array(
				'key'     => '_sublium_wcs_subscription_id',
				'value'   => $subscription_ids,
				'compare' => 'IN',
			);
			$meta_query[]       = $subscription_query;

			if ( ! empty( $args['_sublium_subscription_renewal'] ) ) {
				$renewal_query = array(
					'key'   => '_sublium_subscription_renewal',
					'value' => $args['_sublium_subscription_renewal'],
				);
				if ( ! empty( $args['_sublium_subscription_renewal_compare'] ) ) {
					$renewal_query['compare'] = $args['_sublium_subscription_renewal_compare'];
				}
				$meta_query[] = $renewal_query;
			}

			$post_statuses = array();
			if ( ! empty( $args['status'] ) ) {
				foreach ( (array) $args['status'] as $status ) {
					$post_statuses[] = 'wc-' . str_replace( 'wc-', '', $status );
				}
			} else {
				$post_statuses = array_keys( wc_get_order_statuses() );
			}

			$result = array();

			// Get count if requested
			$count_query_args = array(
				'post_type'        => 'shop_order',
				'post_status'      => $post_statuses,
				'posts_per_page'   => - 1,
				'fields'           => 'ids',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'meta_query'       => $meta_query,
				'suppress_filters' => false,
			);

			if ( isset( $args['customer_id'] ) && ! empty( $args['customer_id'] ) ) {
				$count_query_args['meta_query'][] = array(
					'key'   => '_customer_user',
					'value' => $args['customer_id'],
				);
			}

			$count_query     = new WP_Query( $count_query_args );
			$result['count'] = $count_query->found_posts;
			if ( $count ) {
				return $result;
			}

			// Get paginated orders
			$orders_query_args = array(
				'post_type'        => 'shop_order',
				'post_status'      => $post_statuses,
				'posts_per_page'   => $args['limit'],
				'paged'            => $args['page'],
				'orderby'          => $args['orderby'] ?? 'date',
				'order'            => $args['order'] ?? 'DESC',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'meta_query'       => $meta_query,
				'suppress_filters' => false,
			);

			if ( isset( $args['customer_id'] ) && ! empty( $args['customer_id'] ) ) {
				$orders_query_args['meta_query'][] = array(
					'key'   => '_customer_user',
					'value' => $args['customer_id'],
				);
			}

			$orders_query     = new WP_Query( $orders_query_args );
			$result['orders'] = array_filter( array_map( 'wc_get_order', $orders_query->posts ) );

			return $result;
		}
	}

	public function delete_item( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$id = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;

		$data    = new SubscribersDB();
		$deleted = $data->delete( $id );

		if ( ! $deleted ) {
			return $this->error_response( __( 'Failed to delete', 'sublium-subscriptions-for-woocommerce' ) );
		}

		return $this->success_response( array(), __( 'Subscriber Deleted Successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Delete subscribers in bulk
	 *
	 * @param $request
	 *
	 * @return mixed|\WP_Error
	 */
	public function bulk_delete( $request ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$ids = isset( $this->args['ids'] ) ? $this->sanitize_rest_args( $this->args['ids'], 'array' ) : 0;
		if ( empty( $ids ) ) {
			return $this->error_response( __( 'No subscribers id provided', 'sublium-subscriptions-for-woocommerce' ) );
		}
		$subscribersdb = new SubscribersDB();

		$deleted = $subscribersdb->delete( $ids );

		if ( ! $deleted ) {
			return $this->error_response( __( 'Failed to delete', 'sublium-subscriptions-for-woocommerce' ) );
		}

		return $this->success_response( array(), __( 'Successfully deleted subscribers', 'sublium-subscriptions-for-woocommerce' ) );
	}
}
