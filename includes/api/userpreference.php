<?php

namespace Sublium_WCS\Includes\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\API;
use WP_REST_Server;


class UserPreference extends API {
	/**
	 * Settings constructor.
	 */
	public function __construct() {
		$this->base = 'user-preferences';
		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<user_id>[\d]+)/',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'update_user_preference' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/update-option',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'update_option_data' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);
	}

	/**
	 * Update user preference
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function update_user_preference( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$user_id   = isset( $this->args['user_id'] ) ? $this->sanitize_rest_args( $this->args['user_id'], 'int' ) : get_current_user_id();
		$data_type = isset( $this->args['data_type'] ) ? $this->sanitize_rest_args( $this->args['data_type'], 'string' ) : '';
		$data      = isset( $this->args['data'] ) ? $this->args['data'] : array();

		if ( empty( $data ) ) {
			return $this->error_response( __( 'Data is required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		switch ( $data_type ) {
			case 'table_data':
				// table data
				// should be passed like this:
				// {
				// "table_name": {
				// 'sort_data': {
				// "orderby": "id",
				// "order": "asc"
				// }
				// "column_data": [] // array of column data
				// }
				// }
				$prev_data = get_user_meta( $user_id, '_sublium_wcs_table_data', true );

				// Validate table data
				if ( ! is_array( $data ) ) {
					return $this->error_response( __( 'Invalid data format', 'sublium-subscriptions-for-woocommerce' ) );
				}

				foreach ( $data as $table_data ) {
					if ( ! is_array( $table_data ) || ! isset( $table_data['sort_data'] ) || ! isset( $table_data['column_data'] ) ) {
						return $this->error_response( __( 'Invalid table data format', 'sublium-subscriptions-for-woocommerce' ) );
					}

					if ( ! is_array( $table_data['sort_data'] ) || ! isset( $table_data['sort_data']['orderby'] ) || ! isset( $table_data['sort_data']['order'] ) ) {
						return $this->error_response( __( 'Invalid sort data format', 'sublium-subscriptions-for-woocommerce' ) );
					}

					if ( ! is_array( $table_data['column_data'] ) ) {
						return $this->error_response( __( 'Invalid column data format', 'sublium-subscriptions-for-woocommerce' ) );
					}
				}

				if ( ! empty( $prev_data ) ) {
					$data = array_merge( $prev_data, $data );
				}

				update_user_meta( $user_id, '_sublium_wcs_table_data', $data );
				break;
			case 'notification':
				$userdata = get_user_meta( $user_id, '_sublium_wcs_header_notification', true );
				$userdata = empty( $userdata ) && ! is_array( $userdata ) ? array() : $userdata;
				if ( ! is_array( $data ) ) {
					$data = array( $data );
				}
				$userdata = array_merge( $userdata, $data );
				update_user_meta( $user_id, '_sublium_wcs_header_notification', array_unique( $userdata ) );
				break;
			default:
				return $this->error_response( __( 'Invalid data type', 'sublium-subscriptions-for-woocommerce' ) );
		}

		return $this->success_response( array(), __( 'Successfully updated user preference', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Update option data
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function update_option_data( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$option_key   = isset( $this->args['option_key'] ) ? $this->sanitize_rest_args( $this->args['option_key'], 'string' ) : '';
		$option_value = isset( $this->args['option_value'] ) ? $this->args['option_value'] : '';

		if ( empty( $option_key ) ) {
			return $this->error_response( __( 'Option key is required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		if ( empty( $option_value ) ) {
			return $this->error_response( __( 'Option value is required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$updated = update_option( $option_key, $option_value );

		if ( ! $updated ) {
			return $this->error_response( __( 'Failed to update option data', 'sublium-subscriptions-for-woocommerce' ) );
		}

		return $this->success_response( array(), __( 'Successfully updated option data', 'sublium-subscriptions-for-woocommerce' ) );
	}
}
