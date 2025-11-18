<?php

namespace Sublium_WCS\Includes\Abstracts;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Error;
use Sublium_WCS\Includes\Logger;
use WP_REST_Response;
use WP_REST_Server;
use WP_REST_Request;
use WP_Error;

// Abstract class for WordPress REST API
abstract class API {
	/**
	 * Namespace for the REST API
	 *
	 * @var string
	 */
	protected $namespace = SUBLIUM_WCS_ADMIN_NAMESPACE;

	/**
	 * Version for the REST API
	 *
	 * @var string
	 */
	protected $version = SUBLIUM_WCS_API_VERSION;

	/**
	 * Base for the REST API
	 *
	 * @var string
	 */
	protected $base = '';

	/**
	 * Args object
	 *
	 * @var array
	 */
	protected $args = array();

	/**
	 * Response code
	 *
	 * @var int
	 */
	protected $response_code = 200;

	/**
	 * Extra data to be added to the response
	 *
	 * @var array
	 */
	protected $extra_data = array();

	/**
	 * Register the routes for the objects of the controller.
	 */
	public function register_routes( $operations = array() ) {

		// If the base is empty, return
		if ( empty( $this->base ) ) {
			return;
		}

		$routesList = array();
		if ( empty( $operations ) || in_array( 'list', $operations, true ) ) {
			$routesList[] = array(
				'methods' => WP_REST_Server::READABLE,
				'route'   => $this->base,
			);
		}

		if ( empty( $operations ) || in_array( 'create', $operations, true ) ) {
			$routesList[] = array(
				'methods' => WP_REST_Server::CREATABLE,
				'route'   => $this->base,
			);
		}

		if ( empty( $operations ) || in_array( 'get', $operations, true ) ) {
			$routesList[] = array(
				'methods' => WP_REST_Server::READABLE,
				'route'   => $this->base . '/(?P<id>[\d]+)',
			);
		}

		if ( empty( $operations ) || in_array( 'update', $operations, true ) ) {
			$routesList[] = array(
				'methods' => WP_REST_Server::EDITABLE,
				'route'   => $this->base . '/(?P<id>[\d]+)',
			);
		}

		if ( empty( $operations ) || in_array( 'delete', $operations, true ) ) {
			$routesList[] = array(
				'methods' => WP_REST_Server::DELETABLE,
				'route'   => $this->base . '/(?P<id>[\d]+)',
			);
		}

		foreach ( $routesList as $route ) {
			$this->register_route( $route );
		}
	}

	/**
	 * Register a single route
	 *
	 * @param array $route
	 *
	 * @return void
	 */
	protected function register_route( $route = array() ) {
		if ( empty( $route ) ) {
			return;
		}
		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $route['route'],
			array(
				'methods'             => $route['methods'],
				'callback'            => array( $this, 'process_call' ),
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);
	}

	/**
	 * Process the API call
	 *
	 * @param WP_REST_Request $request
	 * @param callable        $callback
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function process_call( $request, $callback = null ) {
		self::nocache_headers();

		$params = $request->get_params();

		if ( false === $params ) {
			$query_params   = $request->get_query_params();
			$query_params   = is_array( $query_params ) ? $query_params : array();
			$request_params = $request->get_params();
			$request_params = is_array( $request_params ) ? $request_params : array();
			$params         = array_replace( $query_params, $request_params );
		}

		$params['files'] = $request->get_file_params();

		$this->args = wp_parse_args( $params, $this->default_args_values() );

		$method = $request->get_method();
		$method = strtolower( $method );

		try {
			if ( $callback && method_exists( $this, $callback ) ) {
				return $this->$callback( $request );
			}
			switch ( $method ) {
				case 'get':
					if ( ! empty( $params['id'] ) ) {
						return $this->get_item( $request );
					}

					return $this->get_items( $request );
				case 'post':
				case 'put':
					if ( empty( $params['id'] ) ) {
						return $this->create_item( $request );
					}

					return $this->update_item( $request );
				case 'delete':
					return $this->delete_item( $request );
				default:
					return $this->error_response( __( 'Invalid method', 'sublium-subscriptions-for-woocommerce' ) );
			}
		} catch ( \Error | \Exception $e ) {
			$this->response_code = 500;
			Logger::log( $e->getMessage(), 'error' );

			return $this->error_response( $e );
		}
	}

	/**
	 * Set headers to prevent caching
	 *
	 * @return void
	 */
	public static function nocache_headers() {
		if ( headers_sent() ) {
			return;
		}

		header( 'Cache-Control: no-cache, no-store, must-revalidate, max-age=0' );
		header( 'Pragma: no-cache' );
		header( 'Expires: Wed, 11 Jan 1984 05:00:00 GMT' );
		header( 'Last-Modified: false' );
	}

	/**
	 * Get default args values
	 *
	 * @return array
	 */
	public function default_args_values() {
		return array();
	}

	/**
	 * Get a single item
	 *
	 * @param WP_REST_Request $request
	 *
	 * @return WP_Error||WP_REST_Response
	 */
	public function get_item( $request ) {
		return $this->error_response( __( 'Method not implemented', 'sublium-subscriptions-for-woocommerce' ), null, 404 );
	}

	/**
	 * Error response
	 *
	 * @param string|\Exception|Error $message
	 * @param WP_Error                $wp_error
	 * @param int                     $code
	 *
	 * @return WP_Error
	 */
	public function error_response( $message = '', $wp_error = null, $code = 0 ) {
		if ( 0 !== absint( $code ) ) {
			$this->response_code = absint( $code );
		} else {
			$this->response_code = 400;
		}

		$data = array();
		if ( $message instanceof \Exception || $message instanceof Error ) {
			$data    = array(
				'error_message' => $message->getMessage(),
				'error_code'    => $message->getCode(),
				'error_file'    => $message->getFile(),
				'error_line'    => $message->getLine(),
				'error_trace'   => $message->getTraceAsString(),
			);
			$message = $message->getMessage();
		}

		if ( $wp_error instanceof WP_Error ) {
			$message = $wp_error->get_error_message();
			$data    = $wp_error->get_error_data();
		}

		return new WP_Error(
			$this->response_code,
			$message,
			array(
				'status'     => $this->response_code,
				'error_data' => $data,
			)
		);
	}

	/**
	 * Get a collection of items
	 *
	 * @param WP_REST_Request $request
	 *
	 * @return WP_Error||WP_REST_Response
	 */
	public function get_items( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return $this->error_response( __( 'Method not implemented', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Create an item
	 *
	 * @param WP_REST_Request $request
	 *
	 * @return WP_Error||WP_REST_Response
	 */
	public function create_item( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return $this->error_response( __( 'Method not implemented', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Update an item
	 *
	 * @param WP_REST_Request $request
	 *
	 * @return WP_Error||WP_REST_Response
	 */
	public function update_item( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return $this->error_response( __( 'Method not implemented', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Delete an item
	 *
	 * @param WP_REST_Request $request
	 *
	 * @return WP_Error||WP_REST_Response
	 */
	public function delete_item( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return $this->error_response( __( 'Method not implemented', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Get sanitized arg
	 *
	 * @param array  $data
	 * @param string $message
	 *
	 * @return mixed
	 */
	public function success_response( $data = array(), $message = '' ) {
		$response = array(
			'code'    => $this->response_code,
			'message' => $message,
			'data'    => array_merge( $data, $this->extra_data ),
		);

		return rest_ensure_response( $response );
	}

	/**
	 * Check if a given request has access to get items
	 * We can override this method in the child class to implement ACL
	 *
	 * @param WP_REST_Request $request
	 *
	 * @return bool
	 */
	public function rest_api_permissions_check( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return current_user_can( 'manage_options' );
	}

	/**
	 * Sanitize data based on the provided type.
	 *
	 * @param mixed  $value The value to sanitize.
	 * @param string $type The type of data (e.g., 'string', 'integer', 'email', 'html', etc.).
	 * @param array  $args Additional arguments for specific sanitization types.
	 *
	 * @return mixed The sanitized value.
	 */
	public function sanitize_rest_args( $value, $type = '', $args = array() ) {
		switch ( $type ) {
			case 'textarea':
				return sanitize_textarea_field( $value );
			case 'html':
				return wp_kses_post( $value );
			case 'int':
			case 'integer':
				return (int) $value;
			case 'float':
				return (float) $value;
			case 'boolean':
				return $this->rest_sanitize_boolean( $value );
			case 'email':
				return sanitize_email( $value );
			case 'url':
				return esc_url_raw( $value );

			case 'array':
				if ( is_string( $value ) ) {
					if ( ! is_array( $value ) && str_contains( $value, ',' ) ) {
						$value = explode( ',', $value );
					} elseif ( $this->is_json( $value ) ) {
						$value = json_decode( $value, true );
					} else {
						$value = array( $value );
					}
				}

				return array_map(
					function ( $item ) use ( $args ) {
						return isset( $args['item_type'] ) ? $this->sanitize_rest_args( $item, $args['item_type'], $args ) : sanitize_text_field( $item );
					},
					(array) $value
				);
			default:
				return sanitize_text_field( $value );
		}
	}

	/**
	 * Check if a string is JSON encoded data.
	 *
	 * @param string $string
	 *
	 * @return bool
	 */
	public function is_json( $string ) {
		json_decode( $string );

		return ( json_last_error() === JSON_ERROR_NONE );
	}

	/**
	 * Sanitize a boolean value.
	 *
	 * @param mixed $value The value to sanitize.
	 *
	 * @return bool The sanitized boolean value.
	 */
	public function rest_sanitize_boolean( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}
		if ( is_string( $value ) && in_array( strtolower( $value ), array( 'true', '1', 'yes', 'on' ), true ) ) {
			return true;
		}
		if ( is_string( $value ) && in_array( strtolower( $value ), array( 'false', '0', 'no', 'off' ), true ) ) {
			return false;
		}

		return (bool) $value;
	}

	/**
	 * Validate download API permissions
	 *
	 * @return bool
	 */
	public function validate_download_api_permissions_check( $request ) {
		$nonce   = $request->get_param( 'sublium-nonce' );
		$user_id = $request->get_param( 'user_id' );
		if ( ! $nonce || ! $user_id ) {
			return false;
		}

		wp_set_current_user( (int) ( $user_id ) );

		if ( wp_verify_nonce( $nonce, 'sublium_current_user_nonce_' . (int) ( $user_id ) ) ) {
			return true;
		}

		return false;
	}
}
