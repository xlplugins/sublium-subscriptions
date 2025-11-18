<?php

namespace Sublium_WCS\Includes\Main;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Helpers\Language;

use Sublium_WCS\Includes\database\Subscriptions as SubscriptionsDB;
use Sublium_WCS\Includes\Helpers\Template;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Plugin;
use Sublium_WCS\Includes\Helpers\Utility;
use Sublium_WCS\Includes\Main\Payment_Methods;

/**
 * Class for handling the My Account section in WooCommerce.
 *
 * This class manages the custom endpoints and actions related to Sublium
 * Payments in the WooCommerce My Account page, including payment subscriptions,
 * upgrades, and funnel-related content.
 *
 * @since 1.0.0
 */
class MyAccount {
	use Instance;

	/**
	 * Constructor - sets up hooks for WooCommerce My Account menu items.
	 *
	 * This method registers the necessary hooks and actions to add custom
	 * endpoints to the My Account section of WooCommerce and load the appropriate content.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {

		add_filter( 'woocommerce_account_menu_items', array( $this, 'add_sublium_endpoint' ), 999 );
		add_action( 'init', array( $this, 'add_sublium_rewrite_endpoint' ) );
		add_action( 'woocommerce_account_sublium_endpoint', array( $this, 'sublium_content' ) );
		add_action( 'woocommerce_account_sublium-subscription_endpoint', array( $this, 'sublium_subscription_content' ) );
		add_action( 'template_redirect', array( $this, 'load_assets' ) );
		add_action( 'wc_ajax_sublium_subscription_action', array( $this, 'handle_myaccount_actions' ) );
		add_action( 'wc_ajax_sublium_get_update_address_html', array( $this, 'get_update_address_html' ) );

		// Add Related Subscription column to My Account orders table
		add_filter( 'woocommerce_account_orders_columns', array( $this, 'add_related_subscription_column' ) );
		add_action( 'woocommerce_my_account_my_orders_column_sublium-subscription', array( $this, 'display_related_subscription_column_content' ) );

		// Initialize payment methods management
		add_action( 'init', array( $this, 'init_payment_methods' ) );
	}

	/**
	 * Initialize payment methods management
	 */
	public function init_payment_methods() {
		Payment_Methods::get_instance();
	}

	/**
	 * Handles the subscription action through AJAX.
	 *
	 * This method processes AJAX requests related to subscription actions,
	 * such as upgrading or downgrading a subscription.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function load_assets() {
		if ( ! $this->is_woo_my_account_page() || ! $this->is_sublium_endpoint() ) {
			return;
		}
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_style' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		$this->remove_sidebar_on_sublium_pages();
	}

	public function enqueue_style() {
		$instance       = Plugin::get_instance();
		$is_development = Utility::is_development();

		// Use minified version in production, development version otherwise
		$css_file = $is_development && file_exists( $instance->dir() . '/assets/css/my-account.dev.css' ) ? 'assets/css/my-account.dev.css' : 'assets/css/my-account.min.css';
		$version  = $is_development ? time() : SUBLIUM_WCS_VERSION;

		wp_enqueue_style( 'sublium-my-account', $instance->url( $css_file ), array( 'dashicons' ), $version );

		// Add dynamic CSS variable for primary color
		$settings      = \Sublium_WCS\Includes\Helpers\Data::get_settings();
		$primary_color = ! empty( $settings['theme_color_p'] ) ? esc_attr( $settings['theme_color_p'] ) : '#0073aa';
		$primary_rgb   = Utility::hex_to_rgb( $primary_color );
		$custom_css    = ":root { --sublium-theme-color-p: {$primary_color}; --sublium-theme-color-p-rgb: {$primary_rgb} }";
		wp_add_inline_style( 'sublium-my-account', $custom_css );

		$single_product_css_file = $is_development && file_exists( $instance->dir() . '/assets/css/single-product.dev.css' ) ? 'assets/css/single-product.dev.css' : 'assets/css/single-product.min.css';

		wp_enqueue_style( 'sublium-frontend-product', $instance->url( $single_product_css_file ), array(), $version );

		// Enqueue RTL version if needed
		if ( is_rtl() ) {
			$rtl_css_file = $is_development && file_exists( $instance->dir() . '/assets/css/my-account-rtl.dev.css' ) ? 'assets/css/my-account-rtl.dev.css' : 'assets/css/my-account-rtl.min.css';
			wp_enqueue_style( 'sublium-my-account-rtl', $instance->url( $rtl_css_file ), array( 'sublium-my-account' ), $version );

			$rtl_single_product_css_file = $is_development && file_exists( $instance->dir() . '/assets/css/single-product-rtl.dev.css' ) ? 'assets/css/single-product-rtl.dev.css' : 'assets/css/single-product-rtl.min.css';
			wp_enqueue_style( 'sublium-frontend-product-rtl', $instance->url( $rtl_single_product_css_file ), array(), $version );
		}
	}

	public function enqueue_scripts() {
		$instance       = Plugin::get_instance();
		$is_development = Utility::is_development();
		// Use minified version in production, development version otherwise
		$js_file = $is_development && file_exists( $instance->dir() . '/assets/js/my-account.dev.js' ) ? 'assets/js/my-account.dev.js' : 'assets/js/my-account.min.js';
		$version = $is_development ? time() : SUBLIUM_WCS_VERSION;

		wp_enqueue_script( 'sublium-my-account', $instance->url( $js_file ), array( 'jquery', 'wp-api' ), $version, true );
		wp_localize_script(
			'sublium-my-account',
			'sublium_myaccount_params',
			array(
				'nonce'                   => wp_create_nonce( 'sublium_subscription_action' ),
				'localize_data'           => array(
					'my_account_no_upgrade_warning'        => Language::get_translation( 'my_account_no_upgrade_warning' ),
					'my_account_multi_plan_warning'        => Language::get_translation( 'my_account_multi_plan_warning' ),
					'no_product_found'                     => Language::get_translation( 'no_product_found' ),
					'cancel-subscription-success'          => Language::get_translation( 'cancel-subscription-success' ),
					'cancel-subscription-failed'           => Language::get_translation( 'cancel-subscription-failed' ),
					'cancel-subscription-success-description' => Language::get_translation( 'cancel-subscription-success-description' ),
					'cancel-subscription-failed-description' => Language::get_translation( 'cancel-subscription-failed-description' ),
					'close'                                => Language::get_translation( 'close' ),
					'order-now-success'                    => Language::get_translation( 'order-now-success' ),
					'order-now-success-description'        => Language::get_translation( 'order-now-success-description' ),
					'order-now-failed'                     => Language::get_translation( 'order-now-failed' ),
					'order-now-failed-description'         => Language::get_translation( 'order-now-failed-description' ),
					'early-renew-success'                  => Language::get_translation( 'early-renew-success' ),
					'early-renew-success-description'      => Language::get_translation( 'early-renew-success-description' ),
					'early-renew-failed'                   => Language::get_translation( 'early-renew-failed' ),
					'early-renew-failed-description'       => Language::get_translation( 'early-renew-failed-description' ),
					'redirecting-to-checkout'              => Language::get_translation( 'redirecting-to-checkout' ),
					'redirecting-to-checkout-description'  => Language::get_translation( 'redirecting-to-checkout-description' ),
					'skip-order-success'                   => Language::get_translation( 'skip-order-success' ),
					'skip-order-failed'                    => Language::get_translation( 'skip-order-failed' ),
					'skip-order-success-description'       => Language::get_translation( 'skip-order-success-description' ),
					'skip-order-failed-description'        => Language::get_translation( 'skip-order-failed-description' ),
					'pause-subscription-success'           => Language::get_translation( 'pause-subscription-success' ),
					'pause-subscription-failed'            => Language::get_translation( 'pause-subscription-failed' ),
					'pause-subscription-success-description' => Language::get_translation( 'pause-subscription-success-description' ),
					'pause-subscription-failed-description' => Language::get_translation( 'pause-subscription-failed-description' ),
					'resume-subscription-success'          => Language::get_translation( 'resume-subscription-success' ),
					'resume-subscription-failed'           => Language::get_translation( 'resume-subscription-failed' ),
					'resume-subscription-success-description' => Language::get_translation( 'resume-subscription-success-description' ),
					'resume-subscription-failed-description' => Language::get_translation( 'resume-subscription-failed-description' ),
					'pay-off-installments-success'         => Language::get_translation( 'pay-off-installments-success' ),
					'pay-off-installments-success-description' => Language::get_translation( 'pay-off-installments-success-description' ),
					'pay-off-installments-failed'          => Language::get_translation( 'pay-off-installments-failed' ),
					'pay-off-installments-failed-description' => Language::get_translation( 'pay-off-installments-failed-description' ),
					'resubscribe-subscription-success'     => Language::get_translation( 'resubscribe-subscription-success' ),
					'resubscribe-subscription-failed'      => Language::get_translation( 'resubscribe-subscription-failed' ),
					'resubscribe-subscription-success-desc' => Language::get_translation( 'resubscribe-subscription-success-desc' ),
					'resubscribe-subscription-failed-desc' => Language::get_translation( 'resubscribe-subscription-failed-desc' ),
				),
				'ajax_url'                => \WC_AJAX::get_endpoint( 'sublium_subscription_action' ),
				'update_address_ajax_url' => \WC_AJAX::get_endpoint( 'sublium_get_update_address_html' ),
			)
		);
	}

	/**
	 * Checks if the current page is the WooCommerce My Account page.
	 *
	 * This method determines if the current page being viewed is the My Account page
	 * in WooCommerce. It can be useful for conditionally loading content or
	 * performing actions specific to the My Account page.
	 *
	 * @return bool True if it's the My Account page, false otherwise.
	 * @since 1.0.0
	 */
	public function is_woo_my_account_page() {
		// Check if WooCommerce is active
		if ( ! function_exists( 'is_woocommerce' ) || ! function_exists( 'is_account_page' ) ) {
			return false;
		}

		// Use WooCommerce's built-in function
		if ( is_account_page() ) {
			return true;
		}

		// Check if it's the main My Account page or one of its endpoints
		if ( is_page( 'my-account' ) || is_wc_endpoint_url() ) {
			return true;
		}

		// Check for the [woocommerce_my_account] shortcode
		global $post;
		if ( is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'woocommerce_my_account' ) ) {
			return true;
		}

		// Check against the WooCommerce account page ID
		$account_page_id = get_option( 'woocommerce_myaccount_page_id' );

		return $account_page_id && is_page( $account_page_id );
	}

	/**
	 * Adds Sublium endpoint to the WooCommerce My Account menu.
	 *
	 * This method modifies the WooCommerce account menu to include a custom
	 * endpoint for Sublium_WCS.
	 *
	 * @param array $menu_items The existing menu items.
	 *
	 * @return array Modified list of menu items with the Sublium endpoint.
	 * @since 1.0.0
	 */
	public function add_sublium_endpoint( $items ) {
		$our_menus            = array();
		$our_menus['sublium'] = __( 'Subscriptions', 'sublium-subscriptions-for-woocommerce' );

		// Add the Sublium endpoint to the menu
		$our_menus = apply_filters( 'sublium_wcs_my_account_menu_items', $our_menus );
		// check here if woocommerce subscriptions is active and if so, do not add our menu item
		// also add check any subscrition created by woocommerce subscriptions
		if ( \Sublium_WCS\Includes\Helpers\Subscription::get_wc_subscription_count() > 0 ) {
			// Rename the menu item to subscriptions (New)
			$our_menus['sublium'] = __( 'Subscriptions (New)', 'sublium-subscriptions-for-woocommerce' );
		}
		// Insert our Menus  after the 'orders' menu item
		$new_items = array();
		foreach ( $items as $key => $item ) {
			$new_items[ $key ] = $item;
			if ( $key === 'orders' ) {
				foreach ( $our_menus as $_key => $value ) {
					$new_items[ $_key ] = $value;
				}
			}
		}

		return $new_items;
	}

	/**
	 * Adds rewrite rule for Sublium endpoint.
	 *
	 * This method sets up the rewrite rule for the Sublium endpoint,
	 * ensuring that URLs related to Sublium are correctly handled.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function add_sublium_rewrite_endpoint() {
		add_rewrite_endpoint( 'sublium', EP_ROOT | EP_PAGES );
		add_rewrite_endpoint( 'sublium-subscription', EP_ROOT | EP_PAGES, true );
		do_action( 'sublium_wcs_my_account_rewrite_endpoint' ); // Allow other plugins to add their own endpoints
	}

	/**
	 * Displays content for the Sublium endpoint.
	 *
	 * This method displays the content for the Sublium page in
	 * the WooCommerce My Account section.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function sublium_content() {
		$subscriptionsDB = new SubscriptionsDB();
		// Pagination settings
		$per_page = 10; // Number of subscriptions per page
		// Get total number of subscriptions for the current user
		$total_subscriptions = $subscriptionsDB->count( array( 'user_id' => get_current_user_id() ) );

		// Get current page from query vars (WooCommerce endpoint format: /my-account/sublium/2/)
		global $wp;
		$current_page = isset( $wp->query_vars['sublium'] ) && ! empty( $wp->query_vars['sublium'] ) ? absint( $wp->query_vars['sublium'] ) : 1;

		// Calculate offset for the query
		$offset = ( $current_page - 1 ) * $per_page;

		// Get paginated subscriptions
		$subscriptions = $subscriptionsDB->read(
			array(
				'user_id' => get_current_user_id(),
			),
			$per_page,
			$offset,
			'id',
			'DESC'
		);

		// Calculate total pages for pagination
		$max_num_pages = ceil( $total_subscriptions / $per_page );

		Template::get(
			'myaccount/subscriptions',
			array(
				'subscriptions' => $subscriptions,
				'max_num_pages' => $max_num_pages,
				'current_page'  => $current_page,
			)
		);
	}

	/**
	 * Displays content for the Sublium Subscription endpoint.
	 *
	 * This method shows subscription-related content under the Sublium
	 * section of WooCommerce My Account.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function sublium_subscription_content() {
		$subscription_id = get_query_var( 'sublium-subscription' );
		$subscription    = sublium_get_subscription( $subscription_id );

		if ( $subscription->get_user_id() !== get_current_user_id() ) {
			wc_add_notice( __( 'You do not have permission to view this subscription.', 'sublium-subscriptions-for-woocommerce' ), 'error' );
			wp_safe_redirect( wc_get_account_endpoint_url( 'sublium' ) );
			exit;
		}

		Template::get( 'myaccount/subscription-view', array( 'subscription' => $subscription ) );
	}

	/**
	 * Handles the subscription action through AJAX.
	 *
	 * This method processes AJAX requests related to subscription actions,
	 * such as upgrading or downgrading a subscription.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function handle_myaccount_actions() {
		// Verify nonce
		if ( ! check_ajax_referer( 'sublium_subscription_action', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid security token.', 'sublium-subscriptions-for-woocommerce' ) ) );
		}

		// Ensure user is logged in
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'You must be logged in.', 'sublium-subscriptions-for-woocommerce' ) ) );
		}

		// Check user capability - customers need 'read' capability to manage their subscriptions
		if ( ! current_user_can( 'read' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'sublium-subscriptions-for-woocommerce' ) ) );
		}
		// Nonce verification is handled by WooCommerce AJAX handlers
		$subscription_id = filter_input( INPUT_POST, 'subscription_id', FILTER_SANITIZE_NUMBER_INT );
		$subscription_id = ! empty( $subscription_id ) ? absint( $subscription_id ) : 0;
		$action          = filter_input( INPUT_POST, 'subscription_action', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		$action          = ! empty( $action ) ? sanitize_text_field( $action ) : '';

		if ( ! $subscription_id || ! $action ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request data.', 'sublium-subscriptions-for-woocommerce' ) ) );
		}

		$subscription = sublium_get_subscription( $subscription_id );

		// Verify the subscription belongs to the current user
		if ( ! $subscription || $subscription->get_user_id() !== get_current_user_id() ) {
			wp_send_json_error( array( 'message' => __( 'Subscription not found or access denied.', 'sublium-subscriptions-for-woocommerce' ) ) );
		}

		if ( ! $subscription->exists ) {
			wp_send_json_error( array( 'message' => __( 'Subscription not found.', 'sublium-subscriptions-for-woocommerce' ) ) );
		}

		if ( (int) $subscription->get_user_id() !== get_current_user_id() ) {
			wp_send_json_error(
				array(
					'message' => __( 'Operation not permitted.', 'sublium-subscriptions-for-woocommerce' ),
					'reload'  => true,
					'logout'  => true,
				)
			);
		}

		try {
			$response = Subscriptions::get_instance()->handle_subscription_action( $subscription, $action, array() );
		} catch ( \Exception $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ) );
		}

		if ( ! empty( $response['status'] ) && ! $response['status'] ) {
			wp_send_json_error( array( 'message' => ! empty( $response['message'] ) ? $response['message'] : __( 'Error processing action', 'sublium-subscriptions-for-woocommerce' ) ) );
		}

		wp_send_json_success( $response );
	}

	/**
	 * Get update address modal HTML via AJAX
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function get_update_address_html() {
		// Verify nonce
		if ( ! check_ajax_referer( 'sublium_subscription_action', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'sublium-subscriptions-for-woocommerce' ) ) );
		}

		// Check if user is logged in
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'You must be logged in.', 'sublium-subscriptions-for-woocommerce' ) ) );
		}

		// Get subscription ID
		$subscription_id = filter_input( INPUT_POST, 'subscription_id', FILTER_SANITIZE_NUMBER_INT );
		$subscription_id = ! empty( $subscription_id ) ? absint( $subscription_id ) : 0;

		if ( ! $subscription_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid subscription ID.', 'sublium-subscriptions-for-woocommerce' ) ) );
		}

		$subscription = sublium_get_subscription( $subscription_id );

		// Verify the subscription belongs to the current user
		if ( ! $subscription || $subscription->get_user_id() !== get_current_user_id() ) {
			wp_send_json_error( array( 'message' => __( 'Subscription not found or access denied.', 'sublium-subscriptions-for-woocommerce' ) ) );
		}

		if ( ! $subscription->exists ) {
			wp_send_json_error( array( 'message' => __( 'Subscription not found.', 'sublium-subscriptions-for-woocommerce' ) ) );
		}

		// Check if user can update address
		if ( ! $subscription->can_update_address( \Sublium_WCS\Includes\Helpers\Subscription::ACTIVITY_USER_TYPES['CUSTOMER'] ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to update this address.', 'sublium-subscriptions-for-woocommerce' ) ) );
		}

		// Prepare template data
		$_sub_data = array( 'subscription' => $subscription );

		// Get the template HTML
		ob_start();
		\Sublium_WCS_Pro\Templates\Template::get( 'myaccount/modal/update-address', $_sub_data );
		$html = ob_get_clean();

		wp_send_json_success( array( 'html' => $html ) );
	}

	/**
	 * Checks if the current page is a Sublium endpoint.
	 *
	 * This method determines if the current page being viewed is one of the
	 * Sublium endpoints in the WooCommerce My Account section.
	 *
	 * @return bool True if it's a Sublium endpoint, false otherwise.
	 * @since 1.0.0
	 */
	private function is_sublium_endpoint() {
		global $wp;

		// Check if we're on the main sublium endpoint
		if ( isset( $wp->query_vars['sublium'] ) ) {
			return true;
		}

		// Check if we're on the sublium-subscription endpoint
		if ( isset( $wp->query_vars['sublium-subscription'] ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Removes sidebar on Sublium pages.
	 *
	 * This method adds hooks and filters to remove or hide the sidebar
	 * when viewing Sublium-related pages in the My Account section.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function remove_sidebar_on_sublium_pages() {
		// Add body class to identify sublium pages
		add_filter( 'body_class', array( $this, 'add_sublium_body_class' ) );
		add_filter( 'sidebars_widgets', array( $this, 'disable_sidebar_widgets' ) );
	}

	/**
	 * Adds a body class for Sublium pages.
	 *
	 * @param array $classes Existing body classes.
	 *
	 * @return array Modified body classes.
	 * @since 1.0.0
	 */
	public function add_sublium_body_class( $classes ) {
		$classes[] = 'sublium-my-account';
		$classes[] = 'no-sidebar';

		return $classes;
	}

	/**
	 * Disables sidebar widgets on Sublium pages.
	 *
	 * @param array $sidebars_widgets The sidebar widgets.
	 *
	 * @return array Modified sidebar widgets.
	 * @since 1.0.0
	 */
	public function disable_sidebar_widgets( $sidebars_widgets ) {
		// Common sidebar widget areas to disable
		$sidebar_keys = array(
			'sidebar-1',
			'primary',
			'secondary',
			'shop-sidebar',
			'woocommerce-sidebar',
		);

		foreach ( $sidebar_keys as $sidebar_key ) {
			if ( isset( $sidebars_widgets[ $sidebar_key ] ) ) {
				$sidebars_widgets[ $sidebar_key ] = array();
			}
		}

		return $sidebars_widgets;
	}

	/**
	 * Add Related Subscription column to My Account orders table
	 *
	 * @param array $columns Existing columns
	 * @return array Modified columns with Related Subscription column
	 * @since 1.0.0
	 */
	public function add_related_subscription_column( $columns ) {
		// Insert the Related Subscription column after the 'order-number' column
		$new_columns = array();
		foreach ( $columns as $key => $value ) {
			$new_columns[ $key ] = $value;
			if ( $key === 'order-number' ) {
				$new_columns['sublium-subscription'] = __( 'Subscription', 'sublium-subscriptions-for-woocommerce' );
			}
		}

		return $new_columns;
	}

	/**
	 * Display content for Related Subscription column
	 *
	 * @param \WC_Order $order Order object
	 * @since 1.0.0
	 */
	public function display_related_subscription_column_content( $order ) {
		if ( ! $order || ! $order instanceof \WC_Order ) {
			echo '-';
			return;
		}

		$subscription_ids = array();

		// Method 1: Get subscriptions from order meta (for renewal orders)
		$subscriptions_from_meta = sublium_get_subscriptions_for_order( $order, false );
		if ( ! empty( $subscriptions_from_meta ) && is_array( $subscriptions_from_meta ) ) {
			$subscription_ids = array_merge( $subscription_ids, $subscriptions_from_meta );
		}

		// Method 2: Get subscriptions by parent order ID (for initial orders)
		$order_id        = $order->get_id();
		$parent_order_id = $order->get_parent_id();
		$search_order_id = $parent_order_id > 0 ? $parent_order_id : $order_id;

		$subscriptions_from_db = $this->get_subscriptions_by_parent_order_id( $search_order_id );
		if ( ! empty( $subscriptions_from_db ) && is_array( $subscriptions_from_db ) ) {
			$subscription_ids = array_merge( $subscription_ids, $subscriptions_from_db );
		}

		// Remove duplicates and filter out invalid IDs
		$subscription_ids = array_unique( array_filter( array_map( 'absint', $subscription_ids ) ) );

		if ( empty( $subscription_ids ) ) {
			echo '-';
			return;
		}

		// Display subscription IDs with links to subscription details
		$subscription_links = array();
		foreach ( $subscription_ids as $subscription_id ) {
			if ( $subscription_id > 0 ) {
				$subscription_url     = wc_get_account_endpoint_url( 'sublium-subscription/' . $subscription_id );
				$subscription_links[] = '<a href="' . esc_url( $subscription_url ) . '" class="sublium-subscription-link">#' . esc_html( $subscription_id ) . '</a>';
			}
		}

		if ( ! empty( $subscription_links ) ) {
			echo wp_kses_post( implode( ', ', $subscription_links ) );
		} else {
			echo '-';
		}
	}

	/**
	 * Get subscriptions by parent order ID
	 *
	 * @param int $parent_order_id Parent order ID
	 * @return array Array of subscription IDs
	 * @since 1.0.0
	 */
	private function get_subscriptions_by_parent_order_id( $parent_order_id ) {
		$parent_order_id = absint( $parent_order_id );
		if ( $parent_order_id <= 0 ) {
			return array();
		}

		// Use the existing SubscriptionsDB class
		$subscriptions_db = new \Sublium_WCS\Includes\database\Subscriptions();
		$subscriptions    = $subscriptions_db->read(
			array( 'parent_order_id' => $parent_order_id ),
			100, // reasonable limit
			0,
			'id',
			'ASC',
			'id'
		);

		if ( empty( $subscriptions ) || ! is_array( $subscriptions ) ) {
			return array();
		}

		// Extract subscription IDs
		$subscription_ids = array();
		foreach ( $subscriptions as $subscription ) {
			if ( isset( $subscription['id'] ) ) {
				$subscription_ids[] = absint( $subscription['id'] );
			}
		}

		return $subscription_ids;
	}
}
