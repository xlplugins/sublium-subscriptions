<?php
/**
 * Logger Class
 *
 * Provides logging functionality for Sublium and Sublium Pro plugins.
 * Uses direct file logging to write logs exclusively to a custom directory,
 * ensuring complete isolation from other plugins' logging.
 *
 * @package Sublium
 * @since 1.0.0
 */

declare(strict_types=1);

namespace Sublium_WCS\Includes;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class Logger {
	/**
	 * Custom log directory path
	 *
	 * @var string|null
	 */
	private static $custom_log_dir = null;

	public static $log_types = array(
		'DUNNING'      => 'dunning',
		'UPGRADE'      => 'upgrade',
		'SUBSCRIPTION' => 'subscription',
		'RENEWAL'      => 'renewal',
	);

	/**
	 * Initialize the logger with custom settings
	 *
	 * @return void
	 */
	public static function init(): void {
		// Set custom log directory if not already set
		if ( null === self::$custom_log_dir ) {
			self::set_custom_log_directory();
		}

		// Ensure log directory exists
		$log_dir = self::get_log_directory();
		if ( ! file_exists( $log_dir ) ) {
			wp_mkdir_p( $log_dir );

			// Add security files
			if ( file_exists( $log_dir ) ) {
				file_put_contents( $log_dir . '.htaccess', 'deny from all' );
				file_put_contents( $log_dir . 'index.html', '' );
			}
		}
	}

	/**
	 * Set custom log directory path
	 *
	 * @param string|null $path Custom log directory path. If null, uses default.
	 *
	 * @return void
	 */
	public static function set_custom_log_directory( ?string $path = null ): void {
		if ( null === $path ) {
			// Default custom path: wp-content/uploads/sublium-logs/
			$upload_dir = wp_upload_dir();
			$path       = $upload_dir['basedir'] . '/sublium/logs/';
		}

		self::$custom_log_dir = trailingslashit( $path );
	}

	/**
	 * Get the current log directory path
	 *
	 * @return string Log directory path.
	 */
	public static function get_log_directory(): string {
		if ( null !== self::$custom_log_dir ) {
			return self::$custom_log_dir;
		}

		// If not set, use default
		$upload_dir = wp_upload_dir();
		return $upload_dir['basedir'] . '/sublium-logs/';
	}

	/**
	 * Log a message
	 *
	 * This method directly writes to custom directory to avoid WooCommerce's default handlers.
	 *
	 * @param mixed  $message Message to log (string, array, or object).
	 * @param string $level   Log level (debug, info, notice, warning, error, critical, alert, emergency).
	 * @param string $source  Log source identifier (should start with 'sublium-subscriptions-for-woocommerce' or 'sublium-pro').
	 *
	 * @return void
	 */
	public static function log( $message, string $level = 'info', string $source = 'sublium' ): void {
		// Always use direct logging to avoid WooCommerce's default handlers
		self::direct_log( $message, $level, $source );
	}

	/**
	 * Get client IP address
	 *
	 * @return string Client IP address.
	 */
	private static function get_client_ip(): string {
		if ( function_exists( 'WC_Geolocation' ) && class_exists( 'WC_Geolocation' ) ) {
			return \WC_Geolocation::get_ip_address();
		}

		if ( isset( $_SERVER['REMOTE_ADDR'] ) ) {
			return sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}

		return 'unknown';
	}

	/**
	 * Direct file logging
	 *
	 * Writes logs directly to custom directory with WooCommerce-compatible format.
	 *
	 * @param mixed  $message Message to log.
	 * @param string $level   Log level.
	 * @param string $source  Log source.
	 *
	 * @return void
	 */
	private static function direct_log( $message, string $level, string $source ): void {
		$log_dir = self::get_log_directory();

		if ( ! file_exists( $log_dir ) ) {
			wp_mkdir_p( $log_dir );

			// Add security files
			if ( file_exists( $log_dir ) ) {
				file_put_contents( $log_dir . '.htaccess', 'deny from all' );
				file_put_contents( $log_dir . 'index.html', '' );
			}
		}

		// Generate hash for filename (WooCommerce style)
		$hash     = self::generate_log_hash( $source );
		$log_file = $log_dir . $source . '-' . gmdate( 'Y-m-d' ) . '-' . $hash . '.log';

		// Format message if needed
		if ( is_array( $message ) || is_object( $message ) ) {
			$message = wp_json_encode( $message, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		}

		// Use ISO 8601 format with timezone (WooCommerce format)
		$timestamp  = gmdate( 'Y-m-d\TH:i:s' ) . '+00:00';
		$ip_address = self::get_client_ip();

		// Format: 2025-10-27T11:50:45+00:00 INFO 127.0.0.1::Message
		$log_entry = sprintf( "%s %s %s::%s\n", $timestamp, strtoupper( $level ), $ip_address, $message );

		file_put_contents( $log_file, $log_entry, FILE_APPEND | LOCK_EX );
	}

	/**
	 * Generate log file hash (similar to WooCommerce)
	 *
	 * @param string $source Log source.
	 *
	 * @return string Hash for log filename.
	 */
	private static function generate_log_hash( string $source ): string {
		// Generate a consistent hash based on source and date
		// This ensures the same file is used for the same source on the same day
		$date = gmdate( 'Y-m-d' );
		return substr( md5( $source . $date ), 0, 32 );
	}

	/**
	 * Convenience methods for different log levels
	 */

	/**
	 * Log debug message
	 *
	 * @param mixed  $message Message to log.
	 * @param string $source  Log source.
	 *
	 * @return void
	 */
	public static function debug( $message, string $source = 'sublium-subscriptions-for-woocommerce' ): void {
		self::log( $message, 'debug', $source );
	}

	/**
	 * Log info message
	 *
	 * @param mixed  $message Message to log.
	 * @param string $source  Log source.
	 *
	 * @return void
	 */
	public static function info( $message, string $source = 'sublium-subscriptions-for-woocommerce' ): void {
		self::log( $message, 'info', $source );
	}

	/**
	 * Log warning message
	 *
	 * @param mixed  $message Message to log.
	 * @param string $source  Log source.
	 *
	 * @return void
	 */
	public static function warning( $message, string $source = 'sublium-subscriptions-for-woocommerce' ): void {
		self::log( $message, 'warning', $source );
	}

	/**
	 * Log error message
	 *
	 * @param mixed  $message Message to log.
	 * @param string $source  Log source.
	 *
	 * @return void
	 */
	public static function error( $message, string $source = 'sublium-subscriptions-for-woocommerce' ): void {
		self::log( $message, 'error', $source );
	}

	/**
	 * Log critical message
	 *
	 * @param mixed  $message Message to log.
	 * @param string $source  Log source.
	 *
	 * @return void
	 */
	public static function critical( $message, string $source = 'sublium-subscriptions-for-woocommerce' ): void {
		self::log( $message, 'critical', $source );
	}

	/**
	 * Get log file path for a specific source and date
	 *
	 * @param string      $source Log source identifier.
	 * @param string|null $date   Date in Y-m-d format (default: today).
	 *
	 * @return string Log file path.
	 */
	public static function get_log_file_path( string $source = 'sublium-subscriptions-for-woocommerce', ?string $date = null ): string {
		if ( null === $date ) {
			$date = gmdate( 'Y-m-d' );
		}

		$hash    = self::generate_log_hash( $source );
		$log_dir = self::get_log_directory();
		return $log_dir . $source . '-' . $date . '-' . $hash . '.log';
	}

	/**
	 * Check if log file exists
	 *
	 * @param string      $source Log source identifier.
	 * @param string|null $date   Date in Y-m-d format (default: today).
	 *
	 * @return bool True if log file exists.
	 */
	public static function log_file_exists( string $source = 'sublium-subscriptions-for-woocommerce', ?string $date = null ): bool {
		return file_exists( self::get_log_file_path( $source, $date ) );
	}

	/**
	 * Get log file contents
	 *
	 * @param string      $source Log source identifier.
	 * @param string|null $date   Date in Y-m-d format (default: today).
	 *
	 * @return string|false Log contents or false if file doesn't exist.
	 */
	public static function get_log_contents( string $source = 'sublium-subscriptions-for-woocommerce', ?string $date = null ) {
		$log_file = self::get_log_file_path( $source, $date );

		if ( ! file_exists( $log_file ) ) {
			return false;
		}

		return file_get_contents( $log_file );
	}
}
