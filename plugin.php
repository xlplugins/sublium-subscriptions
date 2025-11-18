<?php

namespace Sublium_WCS;

use Sublium_WCS\Includes\Controller\Email;
use Sublium_WCS\Includes\Logger;
use Sublium_WCS\Includes\Main\Sandbox_Mode;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class Plugin {
	/**
	 * @var Plugin|null Singleton instance
	 */
	private static $instance = null;

	/**
	 * @var bool Flag to check if dependencies exist
	 */
	public $is_dependency_exists = true;

	/**
	 * @var string Plugin directory path
	 */
	private $dir = '';

	/**
	 * @var string Plugin URL
	 */
	private $url = '';

	/** @var string Default namespace for the plugin */
	public $default_namespace = __NAMESPACE__;

	/** @var \Sublium_WCS\Includes\Main\Cart */
	public $cart;

	/** @var \Sublium_WCS\Includes\Main\MyAccount */
	public $my_account;

	/** @var \Sublium_WCS\Includes\Main\Checkout */
	public $checkout;

	/** @var \Sublium_WCS\Includes\Main\Subscriptions */
	public $subscriptions;

	/** @var \Sublium_WCS\Admin\Core */
	public $admin;

	/** @var \Sublium_WCS\Includes\Main\Processing */
	public $processing;

	/** @var \Sublium_WCS\Includes\Logger */
	public $logger;

	/** @var \Sublium_WCS\Includes\Main\Plans */
	public $plans;

	/** @var \Sublium_WCS\Includes\Main\Product */
	public $products;

	/** @var \Sublium_WCS\Includes\Main\Product_Admin */
	public $product_admin;

	public $subscriber;
	public $gateways;

	/** @var bool */
	public $is_loaded = false;

	public $registered_gateways = array();

	/**
	 * Private constructor to prevent direct instantiation
	 */
	private function __construct() {
		$this->dir = plugin_dir_path( SUBLIUM_WCS_WC_FILE );
		$this->url = plugin_dir_url( SUBLIUM_WCS_WC_FILE );

		$this->do_dependency_check();
		if ( true !== $this->is_dependency_exists ) {
			return;
		}

		spl_autoload_register( array( $this, 'integration_autoload' ) );

		$this->load_submodule();
		$this->load_commons();
		$this->init_logger();
	}

	/**
	 * Get Plugin instance
	 *
	 * @return Plugin
	 */
	public static function get_instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Check plugin dependencies
	 */
	private function do_dependency_check() {
		include_once $this->dir( 'woo-includes/woo-functions.php' );

		if ( ! sublium_is_woocommerce_active() ) {
			$this->is_dependency_exists = false;
		}
	}

	/**
	 * Initialize logger with custom configuration
	 */
	public function init_logger() {
		// Initialize the logger
		Logger::init();

		// Set custom log directory
		$upload_dir = wp_upload_dir();
		Logger::set_custom_log_directory( $upload_dir['basedir'] . '/sublium/logs/' );
	}

	/**
	 * Load common functionality
	 */
	public function load_commons() {
		// Initialize Sandbox Mode early (priority 1 on plugins_loaded)
		Sandbox_Mode::get_instance();

		add_action( 'rest_api_init', array( $this, 'rest_api' ), - 10 );
		if ( is_admin() ) {
			add_action( 'init', array( $this, 'admin' ) );
		}
		add_action( 'plugins_loaded', array( $this, 'load_classes' ), 13 );
		add_action( 'woocommerce_order_status_changed', array( $this, 'mark_subscriptions_active' ), 10, 3 );
		add_action( 'woocommerce_order_fully_refunded', array( $this, 'mark_subscriptions_refunded' ), 10, 2 );
		add_action( 'sublium_wcs_send_notification', array( $this, 'process_send_notification' ), 10, 2 );
		add_action( 'wc_payment_gateways_initialized', array( $this, 'maybe_initiate_gateways' ) );
		add_action( 'init', array( $this, 'load_text_domain' ), 99 );
		add_action( 'before_woocommerce_init', array( $this, 'hpos_compatibility_declaration' ) );
	}

	/**
	 * Load text domain for translations
	 */
	public function load_text_domain() {
		$locale = apply_filters( 'plugin_locale', determine_locale(), 'sublium-subscriptions-for-woocommerce' );// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		// Use WordPress standard function to load plugin textdomain from plugin languages directory
		$plugin_dir     = plugin_dir_path( SUBLIUM_WCS_WC_FILE );
		$plugin_mo_file = trailingslashit( $plugin_dir ) . 'languages/sublium-subscriptions-for-woocommerce-' . $locale . '.mo';
		if ( is_readable( $plugin_mo_file ) ) {
			load_textdomain( 'sublium-subscriptions-for-woocommerce', $plugin_mo_file );
		}

		// Also check for custom translation in WordPress languages directory (for user-provided translations)
		// Construct language directory path using WordPress functions instead of hardcoded constants
		$upload_dir              = wp_upload_dir();
		$content_dir             = dirname( $upload_dir['basedir'] );
		$lang_dir                = wp_normalize_path( trailingslashit( $content_dir ) . 'languages' );
		$custom_translation_path = trailingslashit( $lang_dir ) . 'sublium-subscriptions-for-woocommerce/sublium-subscriptions-for-woocommerce-' . $locale . '.mo';
		if ( is_readable( $custom_translation_path ) ) {
			unload_textdomain( 'sublium-subscriptions-for-woocommerce' );
			load_textdomain( 'sublium-subscriptions-for-woocommerce', $custom_translation_path );
		}
	}

	public function process_send_notification( $slugs, $data ) {
		$notification = Email::get_instance();
		$notification->process_send_notification( $slugs, $data );
	}


	/**
	 * @param \WC_Payment_Gateways $wc_gateways
	 *
	 * @return void
	 */
	public function maybe_initiate_gateways( $wc_gateways ) {
		$gateways = \Sublium_WCS\Includes\Main\Gateways::get_instance();
		$gateways->maybe_initiate_gateways( $wc_gateways );
	}

	public function mark_subscriptions_active( $order_id, $old_order_status, $new_order_status ) {

		Includes\Main\Subscriptions::get_instance()->mark_subscriptions_active( $order_id, $old_order_status, $new_order_status );
	}

	public function mark_subscriptions_refunded( $order_id, $refund_id ) {

		Includes\Main\Subscriptions::get_instance()->mark_subscriptions_refunded( $order_id, $refund_id );
	}

	/**
	 * Autoloader for plugin classes
	 *
	 * @param string $class Class name to load
	 */
	public function integration_autoload( $class ) {
		if ( 0 !== strpos( $class, $this->default_namespace . '\\' ) ) {
			return;
		}

		$relative_class_name         = preg_replace( '/^' . preg_quote( $this->default_namespace . '\\' ) . '/', '', $class );
		$relative_class_name         = strtolower( $relative_class_name );
		$filename                    = strtolower(
			preg_replace(
				array( '/([a-z])([A-Z])/', '/_/', '/\\\\/' ),
				array(
					'$1-$2',
					'-',
					DIRECTORY_SEPARATOR,
				),
				$relative_class_name
			)
		);
		$get_class_name_without_base = str_replace( strtolower( str_replace( '\\', '/', $this->default_namespace ) ), '', $filename );
		$get_class_name_without_base = ltrim( $get_class_name_without_base, '/' );
		$this->get_file_path( $get_class_name_without_base );
	}

	/**
	 * Get file path and include if exists
	 *
	 * @param string $file File path
	 */
	public function get_file_path( $file ) {
		$full_path = $this->dir . '' . $file . '.php';
		if ( file_exists( $full_path ) ) {
			include_once $full_path;
		}
	}

	/**
	 * Load core classes
	 */
	public function load_classes() {
		try {
			$this->register_classes();
			compatibilities\Compatibility::load();
		} catch ( \Exception | \Error $error ) {
			Logger::log( $error->getMessage(), 'error' );
		}
	}

	/**
	 * Load submodule if individual plugin is not active
	 */
	public function load_submodule() {
		try {
			// Check if sublium-pro plugin is already active
			if ( function_exists( 'sublium_pro_init' ) || class_exists( 'Sublium_WCS_Pro\Plugin' ) ) {
				return;
			}

			// Check if submodule exists and load it
			$submodule_path = $this->dir( 'module/sublium-pro' );
			if ( ! is_dir( $submodule_path ) ) {
				return;
			}

			$plugin_file = $submodule_path . '/sublium-subscriptions-for-woocommerce-pro.php';
			if ( ! file_exists( $plugin_file ) ) {
				return;
			}

			// Include the submodule plugin file
			include_once $plugin_file;

			// Initialize the submodule if it has an initialization method
			if ( class_exists( 'Sublium_WCS_Pro\Plugin' ) ) {
				\Sublium_WCS_Pro\Plugin::get_instance();
			}
		} catch ( \Exception | \Error $error ) {
			// Log error but don't break the main plugin
			if ( class_exists( 'Sublium_WCS\Includes\Logger' ) ) {
				Logger::log( 'Submodule loading error: ' . $error->getMessage(), 'error' );
			}
		}
	}

	/**
	 * Initialize admin
	 */
	public function admin() {
		$this->admin = Admin\Core::get_instance();
	}

	/**
	 * Initialize REST API routes
	 */
	public function rest_api() {
		try {
			$rest_route = $this->get_rest_route_url();
			if ( $this->is_rest_api_request( $rest_route ) ) {
				do_action( 'sublium_wcs_rest_api_init' );

				$routes = array(
					'/wc/v3/sublium-subscriptions' => Includes\API\Subscriptionroute::class,
					'/v1/subscription-activity'    => Includes\API\SubscriptionActivity::class,
					'/v1/subscriptions'            => Includes\API\Subscriptions::class,
					'/v1/user-preferences'         => Includes\API\UserPreference::class,
					'/v1/plans-group'              => Includes\API\PlansGroup::class,
					'/v1/plans'                    => Includes\API\Plans::class,
					'/v1/settings'                 => Includes\API\Settings::class,
					'/v1/fk-wc'                    => Includes\API\WC::class,
					'/v1/mails'                    => Includes\API\Mails::class,
					'/v1/merge-tags'               => Includes\API\MergeTag::class,
					'/v1/subscribers'              => Includes\API\Subscribers::class,
					'/v1/gateways'                 => Includes\API\Gateways::class,
					'/v1/dashboard'                => Includes\API\Dashboard::class,
					'/v1/logger'                   => Includes\API\Logger::class,
					'/v1/notifications'            => Includes\API\Notifications::class,
				);

				$routes = apply_filters( 'sublium_wcs_rest_api_routes', $routes );
				foreach ( $routes as $route => $class ) {
					$check_slug = $route === '/wc/v3/sublium-subscriptions' ? $route : SUBLIUM_WCS_ADMIN_NAMESPACE . $route;
					if ( strpos( $rest_route, $check_slug ) !== false ) {
						new $class();
					}
				}
				do_action( 'sublium_wcs_rest_api_not_found', $rest_route );
			}
		} catch ( \Exception | \Error $error ) {
			Logger::log( $error->getMessage(), 'error' );
		}
	}

	public function get_rest_route_url() {
		$rest_route = filter_input( INPUT_GET, 'rest_route', FILTER_SANITIZE_URL );
		if ( empty( $rest_route ) ) {
			$rest_route = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) );
		}

		return $rest_route;
	}

	/**
	 * Check if current request is a REST API request
	 *
	 * @param $rest_route string
	 *
	 * @return bool
	 */
	public function is_rest_api_request( $rest_route = '' ) {
		if ( empty( $rest_route ) ) {
			return false;
		}
		if ( strpos( $rest_route, SUBLIUM_WCS_ADMIN_NAMESPACE . '/' ) === false && false === strpos( $rest_route, 'wc/v3/sublium-subscription' ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Register core classes
	 */
	public function register_classes() {
		do_action( 'sublium_wcs_before_loaded' );

		$this->subscriber = Includes\Controller\Subscribers::get_instance();

		// Initialize Product Admin for WooCommerce product edit screens
		if ( is_admin() ) {
			$this->product_admin = Includes\Main\Product_Admin::get_instance();
		}

		if ( ( ! is_admin() || defined( 'DOING_AJAX' ) ) && ! $this->is_rest_api_request() ) {
			if ( ! defined( 'DOING_CRON' ) ) {
				$this->cart     = Includes\Main\Cart::get_instance();
				$this->checkout = Includes\Main\Checkout::get_instance();
				$this->products = Includes\Main\Product::get_instance();
			} else {
				$this->subscriptions = Includes\Main\Subscriptions::get_instance();
			}
		}
		// Always load these classes
		$this->my_account = Includes\Main\MyAccount::get_instance();
		$this->processing = Includes\Main\Processing::get_instance();
		$this->gateways   = Includes\Main\Gateways::get_instance();
		$this->set_loaded( true );
		do_action( 'sublium_wcs_loaded' );
	}

	/**
	 * Get plugin directory path
	 *
	 * @param string $path Optional path to append
	 *
	 * @return string
	 */
	public function dir( $path = '' ) {
		if ( empty( $path ) ) {
			return $this->dir;
		}
		$dir = $this->dir . $path;
		if ( file_exists( $dir ) ) {
			return $dir;
		}

		return $this->dir;
	}

	/**
	 * Get plugin URL
	 *
	 * @param string $path Optional path to append
	 *
	 * @return string
	 */
	public function url( $path = '' ) {
		if ( empty( $path ) ) {
			return $this->url;
		}

		return $this->url . $path;
	}

	/**
	 * Register payment gateway
	 *
	 * @param string $gateway_id Gateway identifier
	 * @param string $gateway_class Gateway class name
	 */
	public function register_gateway( $gateway_id, $gateway_class ) {
		$this->registered_gateways[ $gateway_id ] = $gateway_class;
	}

	/**
	 * Set loaded status
	 *
	 * @param bool $status Loaded status
	 */
	public function set_loaded( $status ) {
		$this->is_loaded = (bool) $status;
	}

	/**
	 * Check if plugin is loaded
	 *
	 * @return bool
	 */
	public function is_loaded() {
		return $this->is_loaded;
	}

	/**
	 * Declares compatibility with WooCommerce HPOS
	 *
	 * @return void
	 */
	public function hpos_compatibility_declaration() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', SUBLIUM_WCS_WC_FILE, true );
		}
	}
}
