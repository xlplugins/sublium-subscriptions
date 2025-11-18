<?php
/**
 * Plugin Name: Sublium Subscriptions for WooCommerce
 * Plugin URI: https://sublium.com
 * Description: A comprehensive WordPress plugin that transforms WooCommerce stores into powerful subscription-based businesses. Built with modern architecture and user friendly UI & provides enterprise-grade subscription management and customer lifecycle management.
 * Version: 0.0.1
 * Author: FunnelKit
 * Author URI: https://funnelkit.com
 * License: GPLv3 or later
 * License URI: http://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: sublium-subscriptions-for-woocommerce
 *
 * Requires at least: 4.9
 * Tested up to: 6.9
 * Requires Plugins: woocommerce
 * WC requires at least: 5.0
 * WC tested up to: 10.3
 * WooFunnels: true
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

add_action(
	'plugins_loaded',
	function () {
		define( 'SUBLIUM_WCS_VERSION', time() );
		define( 'SUBLIUM_WCS_FULL_NAME', 'Sublium Subscriptions for WooCommerce' );
		define( 'SUBLIUM_WCS_TEXT_DOMAIN', 'sublium-subscriptions-for-woocommerce' );
		define( 'SUBLIUM_WCS_ADMIN_NAMESPACE', 'sublium-wcs-admin' );
		define( 'SUBLIUM_WCS_API_VERSION', 'v1' );
		define( 'SUBLIUM_WCS_WC_FILE', __FILE__ );
		define( 'SUBLIUM_WCS_WC_DIR', __DIR__ );
		define( 'SUBLIUM_WCS_WC_URL', untrailingslashit( plugin_dir_url( __FILE__ ) ) );
		! defined( 'SUBLIUM_WCS_WC_REACT_ENV' ) ? define( 'SUBLIUM_WCS_WC_REACT_ENV', 1 ) : '';
		require plugin_dir_path( __FILE__ ) . '/plugin.php';

		sublium_init();
	},
	11
);

if ( ! function_exists( 'sublium_init' ) ) {

	/**
	 * @return \Sublium_WCS\Plugin
	 */
	function sublium_init() {
		return \Sublium_WCS\Plugin::get_instance();
	}
}
