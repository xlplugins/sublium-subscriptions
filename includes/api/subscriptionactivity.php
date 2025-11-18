<?php

namespace Sublium_WCS\Includes\API;

use Sublium_WCS\Includes\Abstracts\Api;
use Sublium_WCS\Includes\database\SubscriptionActivity as SubscriptionActivityDb;
use Sublium_WCS\Includes\database\Subscriptions as SubscriptionsDB;
use Sublium_WCS\Includes\Helpers\Subscription;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;
use Sublium_WCS\Includes\Helpers\Utility;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class SubscriptionActivity extends API {

	/**
	 * Settings constructor.
	 */
	public function __construct() {
		$this->base = 'subscription-activity';

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<subscription_id>[\d]+)/',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_subscription_activity' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<subscription_id>[\d]+)/',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'create_subscription_activity' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<subscription_id>[\d]+)/delete/(?P<activity_id>[\d]+)',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'delete_subscription_activity' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);
	}

	/**
	 * Get subscription activity
	 *
	 * @param $req
	 *
	 * @return mixed
	 */
	public function get_items( $request ) {  //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$search      = isset( $this->args['search'] ) ? $this->sanitize_rest_args( $this->args['search'], 'string' ) : '';
		$limit       = isset( $this->args['limit'] ) ? $this->sanitize_rest_args( $this->args['limit'], 'int' ) : 10;
		$offset      = isset( $this->args['offset'] ) ? $this->sanitize_rest_args( $this->args['offset'], 'int' ) : 0;
		$order       = isset( $this->args['order'] ) ? $this->sanitize_rest_args( $this->args['order'], 'string' ) : 'DESC';
		$orderby     = isset( $this->args['orderby'] ) ? $this->sanitize_rest_args( $this->args['orderby'], 'string' ) : 'created_at';
		$filter_list = isset( $this->args['filter_list'] ) ? $this->sanitize_rest_args( $this->args['filter_list'], 'bool' ) : false;
		$filter_data = isset( $this->args['filters'] ) ? $this->args['filters'] : array();

		$formatted_filters        = array();
		$subscription_activity_db = new SubscriptionActivityDb();

		// Get formatted filter data
		if ( ! empty( $filter_data ) ) {
			$formatted_filters = $subscription_activity_db->get_formatted_filter_args( json_decode( $filter_data, true ) );
		}

		$results = $subscription_activity_db->get_subscription_activity_list( $search, $formatted_filters, $limit, $offset, $orderby, $order );

		$activities = $results['items'];
		$total      = $results['total'];

		// Format subscription activity
		$activities = $this->get_formatted_subscription_activity( $activities );

		$this->extra_data = array_merge(
			$this->extra_data,
			array(
				'total'  => $total,
				'limit'  => $limit,
				'offset' => $offset,
			)
		);

		// Returns filter list if requested
		if ( $filter_list ) {
			$this->extra_data['filterList'] = $subscription_activity_db->get_filter_list();
		}

		return $this->success_response( array( 'items' => $activities ), empty( $activities ) ? __( 'No Subscription Activity Found', 'sublium-subscriptions-for-woocommerce' ) : __( 'Successfully Fetched Subscription Activity', 'sublium-subscriptions-for-woocommerce' ) );
	}

	public function get_formatted_subscription_activity( $activities = array() ) {
		if ( empty( $activities ) ) {
			return array();
		}
		$users = array();
		foreach ( $activities as $item ) {
			if ( ! empty( $item['user_id'] ) ) {
				$users[] = $item['user_id'];
			}
			if ( ! empty( $item['cust_id'] ) ) {
				$users[] = $item['cust_id'];
			}
		}

		$users_data = ! empty( $users ) ? Utility::get_users_data( $users ) : array();

		$result = array();
		foreach ( $activities as $activity ) {
			$data               = Subscription::get_subscription_activity_readable_text( $activity );
			$user_id            = isset( $activity['user_id'] ) ? (int) ( $activity['user_id'] ) : 0;
			$cust_id            = isset( $activity['cust_id'] ) ? (int) ( $activity['cust_id'] ) : 0;
			$data['contact']    = $user_id > 0 && isset( $users_data[ $user_id ] ) ? $users_data[ $user_id ] : array();
			$data['subscriber'] = $cust_id > 0 && isset( $users_data[ $cust_id ] ) ? $users_data[ $cust_id ] : array();
			$result[]           = $data;
		}

		return $result;
	}

	/**
	 * Get subscription activity
	 *
	 * @param $req
	 *
	 * @return mixed
	 */
	public function get_subscription_activity( $req ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$id = isset( $this->args['subscription_id'] ) ? $this->sanitize_rest_args( $this->args['subscription_id'], 'int' ) : 0;
		if ( empty( $id ) ) {
			return $this->error_response( __( 'Invalid subscription id', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$subscription_activity_db = new SubscriptionActivityDb();

		$activities = $subscription_activity_db->get_subscription_activity( $id, 0 );

		/** Get formatted subscription activity */
		$result = $this->get_formatted_subscription_activity( $activities );

		return $this->success_response( array( 'items' => $result ), empty( $result ) ? __( 'No Subscription Activity Found', 'sublium-subscriptions-for-woocommerce' ) : __( 'Successfully Fetched Subscription Activity', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Create subscription activity
	 *
	 * @param $req
	 *
	 * @return mixed
	 */
	public function create_subscription_activity( $req ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$subscription_id = isset( $this->args['subscription_id'] ) ? $this->sanitize_rest_args( $this->args['subscription_id'], 'int' ) : 0;
		if ( empty( $subscription_id ) ) {
			return $this->error_response( __( 'Invalid subscription id', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$activity_description = isset( $this->args['message'] ) ? $this->sanitize_rest_args( $this->args['message'], 'html' ) : '';
		if ( empty( $activity_description ) ) {
			return $this->error_response( __( 'Invalid activity description', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$subscription      = new SubscriptionsDB();
		$subscription_data = $subscription->get( $subscription_id );

		if ( empty( $subscription_data ) ) {
			return $this->error_response( __( 'Subscription entry not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$activity_id = SubscriptionHelper::create_activity(
			$subscription_id,
			array(
				'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
				'action'      => SubscriptionHelper::ACTIVITY_ACTION['MANUAL_NOTE'],
				'user_type'   => SubscriptionHelper::ACTIVITY_USER_TYPES['ADMIN'],
				'data'        => array(
					'msg' => $activity_description,
				),
			),
			$activity_description
		);

		if ( ! $activity_id ) {
			return $this->error_response( __( 'Failed to log subscription activity', 'sublium-subscriptions-for-woocommerce' ) );
		}
		$subscription_activity_db = new SubscriptionActivityDb();
		$activity_data            = $subscription_activity_db->get( $activity_id );

		$activity_data = $this->get_formatted_subscription_activity( array( $activity_data ) );

		do_action( 'sublium_wcs_admin_manual_note_added', $activity_id, $activity_data );

		return $this->success_response( array( 'item' => $activity_data[0] ), __( 'Successfully Logged Subscription Activity', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Delete subscription activity
	 *
	 * @param $req
	 *
	 * @return mixed
	 */
	public function delete_subscription_activity( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$activity_id = isset( $this->args['activity_id'] ) ? $this->sanitize_rest_args( $this->args['activity_id'], 'int' ) : 0;
		if ( empty( $activity_id ) ) {
			return $this->error_response( __( 'Invalid activity id', 'sublium-subscriptions-for-woocommerce' ) );
		}
		$subscription_activity_db = new SubscriptionActivityDb();
		$activity_data            = $subscription_activity_db->get( $activity_id );
		if ( empty( $activity_data ) ) {
			return $this->error_response( __( 'Activity entry not found', 'sublium-subscriptions-for-woocommerce' ) );
		}
		$deleted = $subscription_activity_db->delete( $activity_id );
		if ( ! $deleted ) {
			return $this->error_response( __( 'Failed to delete subscription activity', 'sublium-subscriptions-for-woocommerce' ) );
		}

		return $this->success_response( array(), __( 'Successfully Deleted Subscription Activity', 'sublium-subscriptions-for-woocommerce' ) );
	}
}
