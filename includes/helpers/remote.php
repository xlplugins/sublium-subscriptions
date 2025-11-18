<?php

declare( strict_types=1 );

namespace Sublium_WCS\Includes\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Logger;
use WP_Error;

/**
 * Remote API Helper Class
 *
 * Provides comprehensive API call functionality using WordPress wp_remote_* functions
 * with proper error handling, response validation, and flexible configuration options.
 *
 * @since 1.0.0
 */
class Remote {

	/**
	 * Default timeout for API requests in seconds
	 */
	private const DEFAULT_TIMEOUT = 30;

	/**
	 * Default user agent for API requests
	 */
	private const DEFAULT_USER_AGENT = 'Sublium_WCS/1.0.0';

	/**
	 * Default headers for API requests
	 */
	private const DEFAULT_HEADERS = array();

	private const SITE_URL = '//license.sublium.com';

	/**
	 * Make a GET request to the specified API endpoint
	 *
	 * @param string $api_url The API endpoint URL
	 * @param array  $headers Optional. Additional headers to send with the request
	 * @param array  $args Optional. Additional wp_remote_get arguments
	 *
	 * @return array Response array with 'success', 'data', 'error', and 'status_code' keys
	 * @since 1.0.0
	 */
	public static function get( $api_url, $headers = array(), $args = array() ) {
		return self::make_request( $api_url, 'GET', array(), $headers, $args );
	}

	/**
	 * Get the base URL for the remote API
	 *
	 * @return string The base URL
	 * @since 1.0.0
	 */
	public static function get_url() {
		return self::SITE_URL;
	}

	/**
	 * Make a POST request to the specified API endpoint
	 *
	 * @param string $api_url The API endpoint URL
	 * @param array  $data Optional. Data to send with the request
	 * @param array  $headers Optional. Additional headers to send with the request
	 * @param array  $args Optional. Additional wp_remote_post arguments
	 *
	 * @return array Response array with 'success', 'data', 'error', and 'status_code' keys
	 * @since 1.0.0
	 */
	public static function post( $api_url = '', $data = array(), $headers = array(), $args = array() ) {
		return self::make_request( $api_url, 'POST', $data, $headers, $args );
	}

	/**
	 * Make a PUT request to the specified API endpoint
	 *
	 * @param string $api_url The API endpoint URL
	 * @param array  $data Optional. Data to send with the request
	 * @param array  $headers Optional. Additional headers to send with the request
	 * @param array  $args Optional. Additional wp_remote_request arguments
	 *
	 * @return array Response array with 'success', 'data', 'error', and 'status_code' keys
	 * @since 1.0.0
	 */
	public static function put( $api_url = '', $data = array(), $headers = array(), $args = array() ) {
		return self::make_request( $api_url, 'PUT', $data, $headers, $args );
	}

	/**
	 * Make a DELETE request to the specified API endpoint
	 *
	 * @param string $api_url The API endpoint URL
	 * @param array  $data Optional. Data to send with the request
	 * @param array  $headers Optional. Additional headers to send with the request
	 * @param array  $args Optional. Additional wp_remote_request arguments
	 *
	 * @return array Response array with 'success', 'data', 'error', and 'status_code' keys
	 * @since 1.0.0
	 */
	public static function delete( $api_url, $data = array(), $headers = array(), $args = array() ) {
		return self::make_request( $api_url, 'DELETE', $data, $headers, $args );
	}

	/**
	 * Make a custom HTTP request with specified method
	 *
	 * @param string $api_url The API endpoint URL
	 * @param string $method The HTTP method (GET, POST, PUT, DELETE, etc.)
	 * @param array  $data Optional. Data to send with the request
	 * @param array  $headers Optional. Additional headers to send with the request
	 * @param array  $args Optional. Additional wp_remote_request arguments
	 *
	 * @return array Response array with 'success', 'data', 'error', and 'status_code' keys
	 * @since 1.0.0
	 */
	public static function request( $api_url, $method, $data = array(), $headers = array(), $args = array() ) {
		return self::make_request( $api_url, strtoupper( $method ), $data, $headers, $args );
	}

	/**
	 * Core method to make HTTP requests
	 *
	 * @param string $api_url The API endpoint URL
	 * @param string $method The HTTP method
	 * @param array  $data Optional. Data to send with the request
	 * @param array  $headers Optional. Additional headers to send with the request
	 * @param array  $args Optional. Additional wp_remote_* arguments
	 *
	 * @return array Response array with 'success', 'data', 'error', and 'status_code' keys
	 * @since 1.0.0
	 */
	private static function make_request( $api_url, $method, $data = array(), $headers = array(), $args = array() ) {
		// Validate API URL
		if ( empty( $api_url ) || ! filter_var( $api_url, FILTER_VALIDATE_URL ) ) {
			return self::create_error_response( 'Invalid API URL provided', 0 );
		}

		// Prepare request arguments
		$request_args = self::prepare_request_args( $method, $data, $headers, $args );

		// Make the request based on method
		$response = self::execute_request( $api_url, $method, $request_args );

		// Process and validate response
		return self::process_response( $response, $method, $api_url );
	}

	/**
	 * Prepare request arguments for wp_remote_* functions
	 *
	 * @param string $method The HTTP method
	 * @param array  $data Optional. Data to send with the request
	 * @param array  $headers Optional. Additional headers to send with the request
	 * @param array  $args Optional. Additional arguments
	 *
	 * @return array Prepared request arguments
	 * @since 1.0.0
	 */
	private static function prepare_request_args( $method, $data = array(), $headers = array(), $args = array() ) {
		// Merge default headers with custom headers
		$final_headers = array_merge( self::DEFAULT_HEADERS, $headers );

		// Prepare request arguments
		$request_args = array_merge(
			array(
				'method'      => $method,
				'timeout'     => self::DEFAULT_TIMEOUT,
				'redirection' => 5,
				'httpversion' => '1.1',
				'user-agent'  => self::DEFAULT_USER_AGENT,
				'blocking'    => true,
				'headers'     => $final_headers,
				'cookies'     => array(),
				'body'        => null,
				'compress'    => false,
				'decompress'  => true,
				'sslverify'   => true,
				'stream'      => false,
				'filename'    => null,
			),
			$args
		);

		// Handle data based on method
		if ( ! empty( $data ) ) {
			if ( in_array( $method, array( 'GET', 'DELETE' ) ) ) {
				// For GET and DELETE, append data to URL as query parameters
				$api_url              = \add_query_arg( $data, $request_args['body'] ?? '' );
				$request_args['body'] = null;
			} else {
				// For POST, PUT, etc., set data in body
				if ( isset( $final_headers['Content-Type'] ) && strpos( $final_headers['Content-Type'], 'application/json' ) !== false ) {
					$request_args['body'] = \wp_json_encode( $data );
				} else {
					$request_args['body'] = $data;
				}
			}
		}

		return $request_args;
	}

	/**
	 * Execute the HTTP request using appropriate WordPress function
	 *
	 * @param string $api_url The API endpoint URL
	 * @param string $method The HTTP method
	 * @param array  $request_args Prepared request arguments
	 *
	 * @return array|WP_Error WordPress response or error
	 * @since 1.0.0
	 */
	private static function execute_request( $api_url = '', $method = '', $request_args = array() ) {
		switch ( $method ) {
			case 'GET':
				return \wp_remote_get( $api_url, $request_args );
			case 'POST':
				return \wp_remote_post( $api_url, $request_args );
			default:
				return \wp_remote_request( $api_url, $request_args );
		}
	}

	/**
	 * Process and validate the WordPress response
	 *
	 * @param array|WP_Error $response WordPress response or error
	 * @param string         $method The HTTP method used
	 * @param string         $api_url The API endpoint URL
	 *
	 * @return array Processed response array
	 * @since 1.0.0
	 */
	private static function process_response( $response = array(), $method = '', $api_url = '' ) {
		// Check for WordPress errors
		if ( \is_wp_error( $response ) ) {
			$error_message = $response->get_error_message();
			$error_code    = $response->get_error_code();

			// Log the error for debugging
			Logger::log(
				sprintf(
					'Sublium Remote API Error: %s - Method: %s, URL: %s, Error: %s (Code: %s)',
					\gmdate( 'Y-m-d H:i:s' ),
					$method,
					$api_url,
					$error_message,
					$error_code
				),
				'error',
				'remote-api'
			);

			return self::create_error_response( $error_message, 0, $error_code );
		}

		// Extract response information
		$status_code      = \wp_remote_retrieve_response_code( $response );
		$response_headers = \wp_remote_retrieve_headers( $response );
		$response_body    = \wp_remote_retrieve_body( $response );
		$response_message = \wp_remote_retrieve_response_message( $response );

		// Check for HTTP errors
		if ( $status_code >= 400 ) {
			$error_message = sprintf(
				'HTTP Error %d: %s',
				$status_code,
				$response_message ?: 'Request failed'
			);

			// Log the error for debugging
			Logger::log(
				sprintf(
					'Sublium Remote API HTTP Error: %s - Method: %s, URL: %s, Status: %d, Response: %s',
					\gmdate( 'Y-m-d H:i:s' ),
					$method,
					$api_url,
					$status_code,
					$response_body
				),
				'error',
				'remote-api'
			);

			return self::create_error_response( $error_message, $status_code );
		}

		// Parse response body
		$parsed_data = self::parse_response_body( $response_body, $response_headers );

		// Return successful response
		return array(
			'success'     => true,
			'data'        => $parsed_data,
			'error'       => null,
			'status_code' => $status_code,
			'headers'     => $response_headers,
			'message'     => $response_message,
		);
	}

	/**
	 * Parse response body based on content type
	 *
	 * @param string $response_body The response body
	 * @param array  $response_headers The response headers
	 *
	 * @return mixed Parsed response data
	 * @since 1.0.0
	 */
	private static function parse_response_body( $response_body = '', $response_headers = array() ) {
		if ( empty( $response_body ) ) {
			return null;
		}

		// Check if response is JSON
		if ( is_object( $response_headers ) && method_exists( $response_headers, 'get' ) ) {
			$content_type = $response_headers->get( 'content-type' );
		} else {
			$content_type = is_array( $response_headers ) ? $response_headers['content-type'] ?? '' : '';
		}

		if ( strpos( $content_type, 'application/json' ) !== false ) {
			$parsed = json_decode( $response_body, true );
			if ( json_last_error() === JSON_ERROR_NONE ) {
				return $parsed;
			}
		}

		// Return as string if not JSON or JSON parsing failed
		return $response_body;
	}

	/**
	 * Create a standardized error response
	 *
	 * @param string $error_message The error message
	 * @param int    $status_code The HTTP status code
	 * @param string $error_code Optional. WordPress error code
	 *
	 * @return array Error response array
	 * @since 1.0.0
	 */
	private static function create_error_response( $error_message = '', $status_code = '', $error_code = '' ) {
		return array(
			'success'     => false,
			'data'        => null,
			'error'       => array(
				'message' => $error_message,
				'code'    => $error_code ?: 'remote_api_error',
			),
			'status_code' => $status_code,
			'headers'     => null,
			'message'     => null,
		);
	}

	/**
	 * Check if the response was successful
	 *
	 * @param array $response Response array from any of the request methods
	 *
	 * @return bool True if successful, false otherwise
	 * @since 1.0.0
	 */
	public static function is_success( $response = array() ) {
		return isset( $response['success'] ) && $response['success'] === true;
	}

	/**
	 * Get error message from response
	 *
	 * @param array $response Response array from any of the request methods
	 *
	 * @return string|null Error message if available, null otherwise
	 * @since 1.0.0
	 */
	public static function get_error_message( $response = array() ) {
		return $response['error']['message'] ?? null;
	}

	/**
	 * Get response data
	 *
	 * @param array $response Response array from any of the request methods
	 *
	 * @return mixed Response data if available, null otherwise
	 * @since 1.0.0
	 */
	public static function get_data( $response = array() ) {
		$data = $response['data'] ?? null;
		if ( is_string( $data ) && ! empty( $data ) ) {
			$decoded_data = json_decode( $data, true );
			if ( json_last_error() === JSON_ERROR_NONE ) {
				return $decoded_data;
			}

			// If decoding fails, return the original data
			return $data;
		}

		return $data;
	}

	public static function opt_set( $op_email = '' ) {
		if ( false === $op_email || ! is_email( $op_email ) ) {
			return array(
				'status' => false,
				'msg'    => __( 'Email is not valid', 'sublium-subscriptions-for-woocommerce' ),
			);
		}

		$api_params = array(
			'action'  => 'optin',
			'email'   => $op_email,
			'domain'  => home_url(),
			'product' => 'sublium-subscriptions-for-woocommerce',
			'locale'  => get_locale(),
		);

		$res = self::post( self::SITE_URL, $api_params, array( 'Content-Type' => 'application/json' ), array( 'timeout' => 15 ) );

		if ( self::is_success( $res ) ) {
			update_option( 'sublium_wcs_is_opted_data', array( 'email' => $op_email ), true );

			return array(
				'status' => true,
				'msg'    => __( 'You have successfully opted in', 'sublium-subscriptions-for-woocommerce' ),
			);
		}

		return array( 'status' => false );
	}

	/**
	 * Get response status code
	 *
	 * @param array $response Response array from any of the request methods
	 *
	 * @return int Response status code
	 * @since 1.0.0
	 */
	public static function get_status_code( $response = array() ) {
		return $response['status_code'] ?? 0;
	}

	/**
	 * Test API connectivity
	 *
	 * @param string $test_url Optional. URL to test connectivity with
	 *
	 * @return array Test result with success status and details
	 * @since 1.0.0
	 */
	public static function test_connectivity( string $test_url = '' ) {
		if ( empty( $test_url ) ) {
			return array();
		}
		$response = self::get( $test_url, array(), array( 'timeout' => 10 ) );

		if ( self::is_success( $response ) ) {
			return array(
				'success' => true,
				'message' => 'API connectivity test successful',
				'details' => $response,
			);
		}

		return array(
			'success' => false,
			'message' => 'API connectivity test failed',
			'details' => $response,
		);
	}
}
