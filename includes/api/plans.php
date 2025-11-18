<?php

namespace Sublium_WCS\Includes\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\API;
use Sublium_WCS\Includes\database\Plan;
use Sublium_WCS\Includes\database\PlanRelations;
use WP_REST_Server;

class Plans extends API {
	/**
	 * Plans constructor.
	 */
	public function __construct() {
		$this->base = 'plans';
		parent::register_routes( array( 'delete' ) );

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<id>[\d]+)/status',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'update_plan_status' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		// Add new route for selling plans
		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/selling-plans',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_selling_plans' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);
	}


	/**
	 * Get all selling plans from wp_sublium_wcs_plan table
	 */
	public function get_selling_plans( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$plan = new Plan();

		// Get all active plans from the table
		$plans = $plan->read( array() );

		if ( empty( $plans ) ) {
			return $this->success_response(
				array(
					'items' => array(),
				),
				__( 'No selling plans found', 'sublium-subscriptions-for-woocommerce' )
			);
		}

		// Format plans for response - only id and title
		$formatted_plans = array_map(
			function ( $plan ) {
				return array(
					'id'    => $plan['id'],
					'title' => $plan['title'],
				);
			},
			$plans
		);

		return $this->success_response(
			array(
				'items' => $formatted_plans,
			),
			__( 'Selling plans fetched successfully', 'sublium-subscriptions-for-woocommerce' )
		);
	}

	/**
	 * Update plans status
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function update_plan_status( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$id     = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;
		$status = isset( $this->args['status'] ) ? $this->sanitize_rest_args( $this->args['status'], 'int' ) : '';

		if ( $status === '' ) {
			return $this->error_response( __( 'Status is required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$plan      = new Plan();
		$plan_data = $plan->get( $id );

		if ( empty( $plan_data ) ) {
			return $this->error_response( __( 'Plan not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Update plan status
		$updated = $plan->update_single( $id, array( 'status' => $status ), '%s' );

		if ( ! $updated ) {
			return $this->error_response( __( 'Failed to update status', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Clear product index cache
		\Sublium_WCS\Includes\Helpers\ProductIndex::clear_all_index_data();

		return $this->success_response( array(), __( 'Successfully updated Plan status', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Delete plans API
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function delete_item( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$id = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;

		if ( empty( $id ) ) {
			return $this->error_response( __( 'Plan ID is required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$plan      = new Plan();
		$plan_data = $plan->get( $id );

		if ( empty( $plan_data ) ) {
			return $this->error_response( __( 'Plan not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Delete the plan (this will also delete plan relations via the Plan::delete() method)
		$deleted = $plan->delete( $id );

		if ( ! $deleted ) {
			return $this->error_response( __( 'Failed to delete plan', 'sublium-subscriptions-for-woocommerce' ) );
		}

		return $this->success_response( array(), __( 'Plan Deleted Successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}
}
