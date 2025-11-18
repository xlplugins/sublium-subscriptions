<?php

namespace Sublium_WCS\Includes\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\API;
use Sublium_WCS\Includes\Main\Gateways as MainGateways;
use WP_REST_Server;

class Gateways extends API {
	/**
	 * MergeTags constructor.
	 */
	public function __construct() {
		$this->base = 'gateways';
		parent::register_routes( array( 'list' ) );

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<slug>[\w-]+)/connect-link',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_gateway_connect_link' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);
	}

	/**
	 * Get gateways
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_items( $request ) {
		$gateways     = MainGateways::get_instance();
		$gateway_list = $gateways->get_available_gateways_data();
		if ( empty( $gateway_list ) ) {
			return $this->success_response( array(), __( 'No Gateways Found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		return $this->success_response( array( 'items' => $gateway_list ), __( 'Gateways Fetched Successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Get connect link for a specific gateway
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_gateway_connect_link( $request ) {
		$slug = $request->get_param( 'slug' );
		if ( empty( $slug ) ) {
			return $this->error_response( __( 'Gateway slug is required', 'sublium-subscriptions-for-woocommerce' ), 400 );
		}

		$gateways     = MainGateways::get_instance();
		$connect_link = $gateways->get_gateway_connect_link( $slug );

		if ( empty( $connect_link ) ) {
			return $this->error_response( __( 'Connect link not found for this gateway', 'sublium-subscriptions-for-woocommerce' ), 404 );
		}

		return $this->success_response( array( 'connect_link' => $connect_link ), __( 'Connect link fetched successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}
}
