<?php
declare(strict_types=1);

namespace Sublium_WCS\Includes\Main;

use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Logger;
use Sublium_WCS\Includes\Helpers\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * Class Sandbox_Mode
 *
 * Handles automatic detection of staging/clone environments and provides
 * operational guards to prevent renewals, dunning, and pre-renewal emails
 * from running on non-production domains.
 *
 * @package Sublium_WCS\Includes\Main
 * @since 1.0.0
 */
class Sandbox_Mode {
	use Instance;

	/**
	 * Constant name that can be defined in wp-config.php to force sandbox mode
	 */
	const CONSTANT_NAME = 'SUBLIUM_WCS_SANDBOX_MODE';

	/**
	 * WordPress options (all autoload = yes)
	 */
	const OPT_MAIN_DOMAIN      = 'sublium_wcs_main_domain';
	const OPT_ALLOWED_DOMAINS  = 'sublium_wcs_allowed_domains';
	const OPT_SANDBOX_MODE     = 'sublium_wcs_sandbox_mode';
	const OPT_DOMAIN_LAST_SEEN = 'sublium_wcs_domain_last_seen';
	const OPT_SANDBOX_SINCE    = 'sublium_wcs_sandbox_since';
	const OPT_AUDIT_LOG        = 'sublium_wcs_sandbox_audit_log';

	/**
	 * Subscription meta flag for subscriptions created in sandbox
	 */
	const META_STAGING_CREATED = '_staging_created';

	/**
	 * Maximum number of audit log entries to keep
	 */
	const MAX_AUDIT_ENTRIES = 100;

	/**
	 * Constructor
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'detect_sandbox' ), 15 );
	}

	/**
	 * Check if sandbox mode is currently active
	 *
	 * This checks two scenarios:
	 * Option 1: Enabled by user via settings (manual enable)
	 * Option 2: Auto-enabled due to domain mismatch
	 *
	 * @return bool True if sandbox mode is active
	 */
	public function is_sandbox_mode() {
		// Option 1: Check if manually enabled by user via settings
		if ( Data::is_sandbox_mode() ) {
			return true;
		}

		// Option 2: Check if auto-enabled due to domain mismatch
		return $this->is_sandbox_by_domain_mismatch();
	}

	/**
	 * Check if sandbox mode is active due to domain mismatch
	 *
	 * @return bool True if domain mismatch detected
	 */
	public function is_sandbox_by_domain_mismatch() {
		// If constant forces it, respect that
		if ( defined( self::CONSTANT_NAME ) && constant( self::CONSTANT_NAME ) === true ) {
			return true;
		}

		// Verify actual domain mismatch
		$current_domain  = $this->get_current_domain();
		$main_domain     = get_option( self::OPT_MAIN_DOMAIN, '' );
		$allowed_domains = (array) get_option( self::OPT_ALLOWED_DOMAINS, array() );

		// If no main domain set yet, not in sandbox
		if ( empty( $main_domain ) ) {
			return false;
		}

		// Check if domain is temporarily whitelisted (24h transient)
		$temp_whitelist_key = 'sublium_temp_whitelist_' . md5( $current_domain );
		if ( get_transient( $temp_whitelist_key ) ) {
			return false; // Temporarily whitelisted, not in sandbox
		}

		// If current domain matches main or is whitelisted, not in sandbox
		if ( $current_domain === $main_domain || in_array( $current_domain, $allowed_domains, true ) ) {
			return false;
		}

		// Domain mismatch exists
		return true;
	}

	/**
	 * Check if sandbox was manually enabled by user (not by domain detection)
	 *
	 * @return bool True if enabled via settings
	 */
	public function is_manually_enabled() {
		return Data::is_sandbox_mode() && ! $this->is_sandbox_by_domain_mismatch();
	}

	/**
	 * Get current domain from home_url()
	 *
	 * @return string Normalized domain (lowercase, no www prefix)
	 */
	public function get_current_domain() {
		$url  = home_url();
		$host = wp_parse_url( $url, PHP_URL_HOST );

		if ( empty( $host ) ) {
			return '';
		}

		// Normalize: lowercase and strip www prefix
		$domain = strtolower( $host );
		$domain = preg_replace( '/^www\./', '', $domain );

		return $domain;
	}

	/**
	 * Main detection logic - runs early on plugins_loaded
	 *
	 * @return void
	 */
	public function detect_sandbox() {
		$current_domain = $this->get_current_domain();

		if ( empty( $current_domain ) ) {
			return;
		}

		// Store the last seen domain for audit purposes
		$previous_domain = get_option( self::OPT_DOMAIN_LAST_SEEN, '' );
		update_option( self::OPT_DOMAIN_LAST_SEEN, $current_domain, true );

		// Get stored configuration
		$main_domain     = get_option( self::OPT_MAIN_DOMAIN, '' );
		$allowed_domains = (array) get_option( self::OPT_ALLOWED_DOMAINS, array() );

		// First run: set main domain to current and exit
		if ( empty( $main_domain ) ) {
			update_option( self::OPT_MAIN_DOMAIN, $current_domain, true );
			$this->log_audit_event( '', $current_domain, 'initial_setup', 'system' );
			Logger::log( sprintf( 'Sandbox Mode: Initial setup - main domain set to %s', $current_domain ), 'info' );
			return;
		}

		// Check if current domain matches main or is in whitelist
		if ( $current_domain === $main_domain || in_array( $current_domain, $allowed_domains, true ) ) {
			// Domain is valid - ensure sandbox is off (unless constant forces it)
			if ( ! defined( self::CONSTANT_NAME ) || constant( self::CONSTANT_NAME ) !== true ) {
				$was_sandbox = (bool) get_option( self::OPT_SANDBOX_MODE, false );
				if ( $was_sandbox ) {
					update_option( self::OPT_SANDBOX_MODE, 0, true );
					delete_option( self::OPT_SANDBOX_SINCE );

					// Update settings to disable sandbox
					$this->update_settings_sandbox_flag( false );

					$this->log_audit_event( $previous_domain, $current_domain, 'auto_disable', 'system' );
					do_action( 'sublium_wcs_sandbox_mode_changed', false, 'domain_match' );
					Logger::log( sprintf( 'Sandbox Mode: Auto-disabled - domain %s matches configuration', $current_domain ), 'info' );
				}
			}
			return;
		}

		// Domain mismatch detected
		$this->handle_domain_mismatch( $current_domain, $main_domain, $previous_domain );
	}

	/**
	 * Handle domain mismatch by applying heuristics and enabling sandbox
	 *
	 * @param string $current_domain Current domain
	 * @param string $main_domain Main/live domain
	 * @param string $previous_domain Previous domain
	 *
	 * @return void
	 */
	private function handle_domain_mismatch( $current_domain, $main_domain, $previous_domain ) {
		// If constant forces sandbox, just log and exit
		if ( defined( self::CONSTANT_NAME ) && constant( self::CONSTANT_NAME ) === true ) {
			Logger::log( sprintf( 'Sandbox Mode: Forced ON by constant (domain: %s)', $current_domain ), 'info' );
			return;
		}

		$was_sandbox = (bool) get_option( self::OPT_SANDBOX_MODE, false );

		// Apply staging host heuristics
		$is_staging = $this->matches_staging_patterns( $current_domain );

		// Enable sandbox if not already enabled
		if ( ! $was_sandbox ) {
			update_option( self::OPT_SANDBOX_MODE, 1, true );
			update_option( self::OPT_SANDBOX_SINCE, time(), true );

			// Update settings to enable sandbox
			$this->update_settings_sandbox_flag( true );

			$action = $is_staging ? 'auto_enable_heuristic' : 'auto_enable_mismatch';
			$this->log_audit_event( $previous_domain, $current_domain, $action, 'system' );
			do_action( 'sublium_wcs_sandbox_mode_changed', true, $action );
			Logger::log(
				sprintf(
					'Sandbox Mode: Auto-enabled - domain changed from %s to %s (main: %s)',
					$previous_domain,
					$current_domain,
					$main_domain
				),
				'warning'
			);
		}
	}

	/**
	 * Check if domain matches known staging host patterns
	 *
	 * @param string $domain Domain to check
	 *
	 * @return bool True if domain matches staging patterns
	 */
	private function matches_staging_patterns( $domain ) {
		// Default staging patterns
		$patterns = array(
			'/^staging\./i',
			'/^stage\./i',
			'/^dev\./i',
			'/^test\./i',
			'/^preview\./i',
			'/^demo\./i',
			'/\.staging\./i',
			'/\.dev\./i',
			'/\.test\./i',
			// Common hosting provider patterns
			'/\.wpengine\.com$/i',
			'/\.kinsta\.cloud$/i',
			'/\.cloudwaysapps\.com$/i',
			'/\.pantheonsite\.io$/i',
			'/\.wpenginepowered\.com$/i',
			'/\.flywheelsites\.com$/i',
			'/\.mystagingwebsite\.com$/i',
			'/\.wpmudev\.host$/i',
			'/\.tempurl\.host$/i',
			'/localhost/i',
			'/\.local$/i',
			'/127\.0\.0\.1/i',
		);

		// Allow filtering of patterns
		$patterns = apply_filters( 'sublium_wcs_staging_host_patterns', $patterns );

		foreach ( $patterns as $pattern ) {
			if ( preg_match( $pattern, $domain ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Manually enable sandbox mode
	 *
	 * @param int $user_id User ID performing the action
	 *
	 * @return bool True on success
	 */
	public function enable_sandbox( $user_id = 0 ) {
		// Respect constant
		if ( defined( self::CONSTANT_NAME ) && constant( self::CONSTANT_NAME ) === true ) {
			return false;
		}

		$was_sandbox = (bool) get_option( self::OPT_SANDBOX_MODE, false );

		if ( ! $was_sandbox ) {
			update_option( self::OPT_SANDBOX_MODE, 1, true );
			update_option( self::OPT_SANDBOX_SINCE, time(), true );

			// Update settings to enable sandbox
			$this->update_settings_sandbox_flag( true );

			$this->log_audit_event( $this->get_current_domain(), $this->get_current_domain(), 'manual_enable', $user_id > 0 ? $user_id : 'admin' );
			do_action( 'sublium_wcs_sandbox_mode_changed', true, 'manual_enable' );
			Logger::log( sprintf( 'Sandbox Mode: Manually enabled by user %d', $user_id ), 'info' );
		}

		return true;
	}

	/**
	 * Manually disable sandbox mode
	 *
	 * @param int $user_id User ID performing the action
	 *
	 * @return bool True on success
	 */
	public function disable_sandbox( $user_id = 0 ) {
		// Respect constant
		if ( defined( self::CONSTANT_NAME ) && constant( self::CONSTANT_NAME ) === true ) {
			return false;
		}

		$was_sandbox = (bool) get_option( self::OPT_SANDBOX_MODE, false );

		if ( $was_sandbox ) {
			update_option( self::OPT_SANDBOX_MODE, 0, true );
			delete_option( self::OPT_SANDBOX_SINCE );

			// Update settings to disable sandbox
			$this->update_settings_sandbox_flag( false );

			$this->log_audit_event( $this->get_current_domain(), $this->get_current_domain(), 'manual_disable', $user_id > 0 ? $user_id : 'admin' );
			do_action( 'sublium_wcs_sandbox_mode_changed', false, 'manual_disable' );
			Logger::log( sprintf( 'Sandbox Mode: Manually disabled by user %d', $user_id ), 'info' );
		}

		return true;
	}

	/**
	 * Set current domain as the main/live domain
	 *
	 * @param int $user_id User ID performing the action
	 *
	 * @return bool True on success
	 */
	public function set_current_as_live( $user_id = 0 ) {
		$current_domain = $this->get_current_domain();
		$old_main       = get_option( self::OPT_MAIN_DOMAIN, '' );

		update_option( self::OPT_MAIN_DOMAIN, $current_domain, true );
		$this->disable_sandbox( $user_id );
		$this->log_audit_event( $old_main, $current_domain, 'set_as_live', $user_id > 0 ? $user_id : 'admin' );
		Logger::log( sprintf( 'Sandbox Mode: Main domain updated from %s to %s', $old_main, $current_domain ), 'info' );

		return true;
	}

	/**
	 * Add current domain to whitelist
	 *
	 * @param int $user_id User ID performing the action
	 *
	 * @return bool True on success
	 */
	public function whitelist_current_domain( $user_id = 0 ) {
		$current_domain  = $this->get_current_domain();
		$allowed_domains = (array) get_option( self::OPT_ALLOWED_DOMAINS, array() );

		if ( ! in_array( $current_domain, $allowed_domains, true ) ) {
			$allowed_domains[] = $current_domain;
			update_option( self::OPT_ALLOWED_DOMAINS, $allowed_domains, true );
			$this->log_audit_event( $current_domain, $current_domain, 'whitelist_add', $user_id > 0 ? $user_id : 'admin' );
			Logger::log( sprintf( 'Sandbox Mode: Domain %s added to whitelist', $current_domain ), 'info' );
		}

		$this->disable_sandbox( $user_id );

		return true;
	}

	/**
	 * Add domain to whitelist
	 *
	 * @param string $domain Domain to whitelist
	 * @param int    $user_id User ID performing the action
	 *
	 * @return bool True on success
	 */
	public function add_to_whitelist( $domain, $user_id = 0 ) {
		$domain          = strtolower( trim( $domain ) );
		$domain          = preg_replace( '/^www\./', '', $domain );
		$allowed_domains = (array) get_option( self::OPT_ALLOWED_DOMAINS, array() );

		if ( ! in_array( $domain, $allowed_domains, true ) ) {
			$allowed_domains[] = $domain;
			update_option( self::OPT_ALLOWED_DOMAINS, $allowed_domains, true );
			$this->log_audit_event( $domain, $domain, 'whitelist_add', $user_id > 0 ? $user_id : 'admin' );
			Logger::log( sprintf( 'Sandbox Mode: Domain %s added to whitelist', $domain ), 'info' );
		}

		return true;
	}

	/**
	 * Remove domain from whitelist
	 *
	 * @param string $domain Domain to remove
	 * @param int    $user_id User ID performing the action
	 *
	 * @return bool True on success
	 */
	public function remove_from_whitelist( $domain, $user_id = 0 ) {
		$domain          = strtolower( trim( $domain ) );
		$domain          = preg_replace( '/^www\./', '', $domain );
		$allowed_domains = (array) get_option( self::OPT_ALLOWED_DOMAINS, array() );

		$key = array_search( $domain, $allowed_domains, true );
		if ( $key !== false ) {
			unset( $allowed_domains[ $key ] );
			$allowed_domains = array_values( $allowed_domains ); // Re-index array
			update_option( self::OPT_ALLOWED_DOMAINS, $allowed_domains, true );
			$this->log_audit_event( $domain, $domain, 'whitelist_remove', $user_id > 0 ? $user_id : 'admin' );
			Logger::log( sprintf( 'Sandbox Mode: Domain %s removed from whitelist', $domain ), 'info' );
		}

		return true;
	}

	/**
	 * Get sandbox configuration data
	 *
	 * @return array Configuration data
	 */
	public function get_config() {
		return array(
			'is_sandbox'       => $this->is_sandbox_mode(),
			'is_forced'        => defined( self::CONSTANT_NAME ) && constant( self::CONSTANT_NAME ) === true,
			'current_domain'   => $this->get_current_domain(),
			'main_domain'      => get_option( self::OPT_MAIN_DOMAIN, '' ),
			'allowed_domains'  => (array) get_option( self::OPT_ALLOWED_DOMAINS, array() ),
			'last_seen_domain' => get_option( self::OPT_DOMAIN_LAST_SEEN, '' ),
			'sandbox_since'    => get_option( self::OPT_SANDBOX_SINCE, 0 ),
		);
	}

	/**
	 * Log an audit event
	 *
	 * @param string     $old_domain Old/previous domain
	 * @param string     $new_domain New/current domain
	 * @param string     $action Action performed
	 * @param int|string $user User ID or 'system'/'admin'
	 *
	 * @return void
	 */
	private function log_audit_event( $old_domain, $new_domain, $action, $user ) {
		$log = (array) get_option( self::OPT_AUDIT_LOG, array() );

		$entry = array(
			'timestamp'  => time(),
			'old_domain' => $old_domain,
			'new_domain' => $new_domain,
			'action'     => $action,
			'user'       => $user,
		);

		array_unshift( $log, $entry );

		// Keep only the last MAX_AUDIT_ENTRIES
		if ( count( $log ) > self::MAX_AUDIT_ENTRIES ) {
			$log = array_slice( $log, 0, self::MAX_AUDIT_ENTRIES );
		}

		update_option( self::OPT_AUDIT_LOG, $log, true );
	}

	/**
	 * Get audit log entries
	 *
	 * @param int $limit Maximum number of entries to return
	 *
	 * @return array Audit log entries
	 */
	public function get_audit_log( $limit = 50 ) {
		$log = (array) get_option( self::OPT_AUDIT_LOG, array() );

		if ( $limit > 0 && count( $log ) > $limit ) {
			$log = array_slice( $log, 0, $limit );
		}

		return $log;
	}

	/**
	 * Export audit log as CSV
	 *
	 * @return string CSV content
	 */
	public function export_audit_log_csv() {
		$log = $this->get_audit_log( 0 ); // Get all entries

		$csv = "Timestamp,Date,Old Domain,New Domain,Action,User\n";

		foreach ( $log as $entry ) {
			$date = gmdate( 'Y-m-d H:i:s', $entry['timestamp'] );
			$csv .= sprintf(
				"%d,%s,%s,%s,%s,%s\n",
				$entry['timestamp'],
				$date,
				$entry['old_domain'],
				$entry['new_domain'],
				$entry['action'],
				$entry['user']
			);
		}

		return $csv;
	}

	/**
	 * Check if constant is forcing sandbox mode
	 *
	 * @return bool True if constant is defined and true
	 */
	public function is_forced_by_constant() {
		return defined( self::CONSTANT_NAME ) && constant( self::CONSTANT_NAME ) === true;
	}

	/**
	 * Update the is_sandbox_enabled setting flag
	 *
	 * @param bool $enabled Whether sandbox is enabled
	 *
	 * @return void
	 */
	private function update_settings_sandbox_flag( $enabled ) {
		if ( ! class_exists( '\Sublium_WCS\Includes\Helpers\Data' ) ) {
			return;
		}

		$settings                       = \Sublium_WCS\Includes\Helpers\Data::get_settings();
		$settings['is_sandbox_enabled'] = $enabled;
		\Sublium_WCS\Includes\Helpers\Data::save_db_settings( $settings );
	}
}
