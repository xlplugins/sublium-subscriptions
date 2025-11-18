<?php

namespace Sublium_WCS\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;
use Sublium_WCS\Includes\Helpers\Data;
use Sublium_WCS\Includes\Helpers\Plan as PlanHelper;
use Sublium_WCS\Includes\Main\Gateways as MainGateways;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\database\Groupplans;
use Sublium_WCS\Includes\database\Subscriptions;
use Sublium_WCS\Includes\Helpers\Dates;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;
use Sublium_WCS\Includes\Main\Sandbox_Mode;

class App {
	use Instance;

	/**
	 * The directory for the app files.
	 *
	 * @var string
	 */
	protected $app_dir = ( 1 === SUBLIUM_WCS_WC_REACT_ENV ) ? SUBLIUM_WCS_WC_URL . '/admin/app/dist' : SUBLIUM_WCS_WC_DEV_URL;

	/**
	 * The directory for the build files.
	 *
	 * @var string
	 */
	protected $build_dir = SUBLIUM_WCS_WC_DIR . '/admin/app/dist';

	protected $app_name      = 'main';
	protected $page          = 'sublium';
	protected $page_title    = '';
	protected $wc_page_title = '';

	/**
	 * Initializes the admin functionality.
	 */
	private function __construct() {
		$this->page_title    = __( 'Sublium', 'sublium-subscriptions-for-woocommerce' );
		$this->wc_page_title = __( 'Subscriptions', 'sublium-subscriptions-for-woocommerce' );
		add_action( 'admin_menu', array( $this, 'add_custom_submenu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_menu_styles' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SUBLIUM_WCS_WC_FILE ), array( $this, 'add_plugin_settings_link' ) );
		add_action( 'add_meta_boxes', array( $this, 'register_admin_subscription_info_meta_boxes' ) );
		add_filter( 'woocommerce_order_item_get_formatted_meta_data', array( $this, 'filter_out_meta_data' ), 10, 2 );
		add_action( 'woocommerce_update_product', array( $this, 'clear_product_index_on_update' ), 10, 1 );
	}

	/**
	 * Renders the admin page.
	 */
	public static function render_admin_page() {
		?>
		<div id="sublium"></div>
		<?php
	}

	public function add_custom_submenu() {

		$title = $this->wc_page_title;
		// check for woo subscription plugin if yes update title to sublium subscriptions
		if ( class_exists( 'WC_Subscriptions' ) ) {
			$title = __( 'Sublium Subscriptions', 'sublium-subscriptions-for-woocommerce' );
		}

		add_submenu_page( 'woocommerce', $title, $title, 'manage_woocommerce', 'admin.php?page=sublium&path=/subscriptions', false );
		$capability = 'manage_woocommerce';

		/** Check if sandbox mode */
		$title = __( 'Sublium Subscriptions', 'sublium-subscriptions-for-woocommerce' );
		if ( Sandbox_Mode::get_instance()->is_sandbox_mode() ) {
			$title .= ' <span style="background-color:#ca4a1f;border-radius:10px;margin-left:0;font-size:10px;padding:3px 6px;">' . __( 'Sandbox', 'sublium-subscriptions-for-woocommerce' ) . '</span>';
		}
		$menu_icon = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHBhdGggZD0iTTE2Ljg3NjggMTYuNzkxNEwxNi4zNTQ1IDIxLjEzMDdDMTYuMzI4NSAyMS4zNDYzIDE2LjA2ODMgMjEuNDY3MSAxNS44NjE3IDIxLjM1ODNMMTUuNzU4OSAyMS4zMDQzQzExLjI0NSAxOC45Mjc0IDQuODIzOTYgMTYuMTUxNSA2LjUzMTYzIDExLjY3NDVDNi44OTc5NCAxMC43MTQxIDcuNTA0MiAxMC4wNTQxIDguMTgzNTQgOS42MTEyQzEwLjA2MzMgOC4zODU1NyAxMi41NDU1IDkuMzExMTkgMTQuNiAxMC4yNzg1QzE3LjI1MDIgMTEuNTI2MyAxOS43OTg4IDEyLjc1OSAxOC43OTI0IDEyLjQwNzJDMTcuMzcxNyAxMS45MTA2IDE3LjA1NjkgMTUuMDE1NCAxNi44NzgzIDE2Ljc3NjlMMTYuODc2OCAxNi43OTE0WiIgZmlsbD0id2hpdGUiLz4KPHBhdGggZD0iTTIwLjQ0NDMgNC4xNzE5MUwzMy4wNTczIDEwLjQxNjRDMzMuNjM4NCAxMC43MDQxIDM0IDExLjI1NyAzNCAxMS44NThDMzQgMTYuMDQyOSAyOS4wMTIzIDE4LjY2MTMgMjUuMDE0MSAxNi41Nzk2QzE4LjI0ODIgMTMuMDU2OSAxMS4yOTIyIDkuNDU2ODEgMTAuODEyNiA5LjI4NDkzQzEwLjA5OTEgOS4wMjkyNiA4LjkxMDAxIDkuMzMwMTUgOC40OTM4NCA5LjQzNjY4QzExLjEwOTkgNy45OTg2NSAxNi44MDU2IDQuODQzMDMgMTcuOTQ3MiA0LjMzMTdDMTkuMDg4NyAzLjgyMDM4IDIwLjA4NzUgNC4wMTIxMyAyMC40NDQzIDQuMTcxOTFaIiBmaWxsPSJ3aGl0ZSIvPgo8cGF0aCBkPSJNMjMuMTIzMyAyMy4yMDg1TDIzLjY0NTYgMTguODY5MUMyMy42NzE2IDE4LjY1MzYgMjMuOTMxOCAxOC41MzI3IDI0LjEzODQgMTguNjQxNUwyNC4yNDEyIDE4LjY5NTZDMjguNzU1MiAyMS4wNzI0IDM1LjE3NjEgMjMuODQ4MyAzMy40Njg1IDI4LjMyNTNDMzMuMTAyMSAyOS4yODU4IDMyLjQ5NTkgMjkuOTQ1NyAzMS44MTY2IDMwLjM4ODZDMjkuOTM2NyAzMS42MTQzIDI3LjQ1NDYgMzAuNjg4NyAyNS40MDAyIDI5LjcyMTRDMjIuNzQ5OSAyOC40NzM2IDIwLjIwMTMgMjcuMjQwOSAyMS4yMDc3IDI3LjU5MjdDMjIuNjI4MyAyOC4wODkyIDIyLjk0MzIgMjQuOTg0NSAyMy4xMjE5IDIzLjIyM0wyMy4xMjMzIDIzLjIwODVaIiBmaWxsPSJ3aGl0ZSIvPgo8cGF0aCBkPSJNMTkuNTU1OCAzNS44MjhMNi45NDI2OCAyOS41ODM1QzYuMzYxNTggMjkuMjk1OSA2IDI4Ljc0MjkgNiAyOC4xNDJDNiAyMy45NTcgMTAuOTg3NyAyMS4zMzg3IDE0Ljk4NiAyMy40MjA0QzIxLjc1MTggMjYuOTQzIDI4LjcwNzggMzAuNTQzMSAyOS4xODc0IDMwLjcxNUMyOS45MDEgMzAuOTcwNiAzMS4wOTAxIDMwLjY2OTggMzEuNTA2MiAzMC41NjMzQzI4Ljg5MDIgMzIuMDAxMyAyMy4xOTQ0IDM1LjE1NjkgMjIuMDUyOCAzNS42NjgyQzIwLjkxMTMgMzYuMTc5NiAxOS45MTI1IDM1Ljk4NzggMTkuNTU1OCAzNS44MjhaIiBmaWxsPSJ3aGl0ZSIvPgo8L3N2Zz4K';

		add_menu_page( false, $title, $capability, 'sublium', array( $this, 'render_admin_page' ), $menu_icon, 59 );

		// Custom submenu structure with modern styling
		add_submenu_page( 'sublium', __( 'Dashboard', 'sublium-subscriptions-for-woocommerce' ), __( 'Dashboard', 'sublium-subscriptions-for-woocommerce' ), $capability, 'sublium', false, 5 );
		add_submenu_page( 'sublium', __( 'Plans', 'sublium-subscriptions-for-woocommerce' ), __( 'Plans', 'sublium-subscriptions-for-woocommerce' ), $capability, 'admin.php?page=sublium&path=/plans', false, 10 );
		add_submenu_page( 'sublium', __( 'Subscriptions', 'sublium-subscriptions-for-woocommerce' ), __( 'Subscriptions', 'sublium-subscriptions-for-woocommerce' ), $capability, 'admin.php?page=sublium&path=/subscriptions', false, 15 );
		add_submenu_page( 'sublium', __( 'Payment Gateways', 'sublium-subscriptions-for-woocommerce' ), __( 'Payment Gateways', 'sublium-subscriptions-for-woocommerce' ), $capability, 'admin.php?page=sublium&path=/payment-gateways', false, 20 );
		$this->add_custom_menu_styles( $capability );

		add_submenu_page( 'sublium', __( 'Analytics', 'sublium-subscriptions-for-woocommerce' ), __( 'Analytics', 'sublium-subscriptions-for-woocommerce' ), $capability, 'admin.php?page=sublium&path=/analytics', false, 50 );
		add_submenu_page( 'sublium', __( 'Settings', 'sublium-subscriptions-for-woocommerce' ), __( 'Settings', 'sublium-subscriptions-for-woocommerce' ), $capability, 'admin.php?page=sublium&path=/settings', false, 55 );
	}

	/**
	 * Enqueue admin menu styles for modern sidebar menu styling
	 */
	public function enqueue_admin_menu_styles() {
		$page = filter_input( INPUT_GET, 'page', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		if ( 'sublium' !== $page ) {
			return;
		}

		// Register and enqueue a dummy style handle for inline styles
		wp_register_style( 'sublium-admin-menu-styles', false, array(), SUBLIUM_WCS_VERSION );
		wp_enqueue_style( 'sublium-admin-menu-styles' );

		$inline_css = '
			#adminmenu .wp-has-current-submenu ul > li a[href="admin.php?page=sublium&path=/upgrades"],
			#adminmenu .wp-has-current-submenu ul > li a[href="admin.php?page=sublium&path=/payment-recovery"] {
				padding-left: 24px;
				font-size: 12px !important;
			}

			#adminmenu .wp-has-current-submenu ul > li a[href="admin.php?page=sublium"],
			#adminmenu .wp-has-current-submenu ul > li a[href="admin.php?page=sublium&path=/payment-gateways"],
			#adminmenu .wp-has-current-submenu ul > li a[href="admin.php?page=sublium&path=/upgrades"],
			#adminmenu .wp-has-current-submenu ul > li a[href="admin.php?page=sublium&path=/payment-recovery"] {
				border-bottom: 1px solid #545A5E !important;
			}

			#adminmenu .wp-has-current-submenu ul > li > a[href=""]:hover {
				cursor: default !important;
				box-shadow: none !important;
				transition: unset !important;
				color: #c3c4c7 !important;
			}
		';

		wp_add_inline_style( 'sublium-admin-menu-styles', $inline_css );
	}

	/**
	 * Add custom CSS styles for modern sidebar menu
	 */
	public function add_custom_menu_styles( $capability ) {
		$page = filter_input( INPUT_GET, 'page', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		if ( 'sublium' !== $page ) {
			add_submenu_page( 'sublium', __( 'Upgrade Groups', 'sublium-subscriptions-for-woocommerce' ), __( 'Upgrade Groups', 'sublium-subscriptions-for-woocommerce' ), $capability, 'admin.php?page=sublium&path=/upgrades', false, 35 );
			add_submenu_page( 'sublium', __( 'Payment Recovery', 'sublium-subscriptions-for-woocommerce' ), __( 'Payment Recovery', 'sublium-subscriptions-for-woocommerce' ), $capability, 'admin.php?page=sublium&path=/payment-recovery', false, 45 );
			return;
		}
		add_submenu_page( 'sublium', __( 'Grow', 'sublium-subscriptions-for-woocommerce' ), __( 'Grow', 'sublium-subscriptions-for-woocommerce' ), $capability, '', false, 30 );
		add_submenu_page( 'sublium', __( 'Upgrade Groups', 'sublium-subscriptions-for-woocommerce' ), __( 'Upgrade Groups', 'sublium-subscriptions-for-woocommerce' ), $capability, 'admin.php?page=sublium&path=/upgrades', false, 35 );
		add_submenu_page( 'sublium', __( 'Retain', 'sublium-subscriptions-for-woocommerce' ), __( 'Retain', 'sublium-subscriptions-for-woocommerce' ), $capability, '', false, 40 );
		add_submenu_page( 'sublium', __( 'Payment Recovery', 'sublium-subscriptions-for-woocommerce' ), __( 'Payment Recovery', 'sublium-subscriptions-for-woocommerce' ), $capability, 'admin.php?page=sublium&path=/payment-recovery', false, 45 );
	}

	/**
	 * Add plugin action links on plugins listing page
	 *
	 * @param $links
	 *
	 * @return array|string[]
	 */
	public function add_plugin_settings_link( $links ) {
		$plugin_links = array(
			'sublium_settings_link' => '<a href="admin.php?page=sublium&path=/settings">' . __( 'Settings', 'sublium-subscriptions-for-woocommerce' ) . '</a>',
		);

		return array_merge( $plugin_links, $links );
	}

	private function is_sandbox() {
		return false;
	}

	private function get_supported_taxonomies() {
		return array(
			'product_cat'   => __( 'Categories', 'sublium-subscriptions-for-woocommerce' ),
			'product_tag'   => __( 'Tags', 'sublium-subscriptions-for-woocommerce' ),
			'product_brand' => __( 'Brands', 'sublium-subscriptions-for-woocommerce' ),
		);
	}

	/**
	 * Enqueues the scripts and styles for the admin page.
	 */
	public function enqueue_scripts() {
		$page = filter_input( INPUT_GET, 'page', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		if ( 'sublium' !== $page ) {
			return;
		}

		/** Tinymce Hook */
		add_filter( 'user_can_richedit', '__return_true' );
		/** Load font and size selector */
		add_filter( 'mce_buttons', array( $this, 'add_tinymce_options' ), 999 );

		$app_name = 'main-1763456231';   //phpcs:ignore WordPressVIPMinimum.Security.Mustache.OutputNotation
		$app_name = str_replace( '-{{{APP_VERSION}}}', '', $app_name ); //phpcs:ignore WordPressVIPMinimum.Security.Mustache.OutputNotation
		if ( ! is_dir( $this->build_dir ) || ! file_exists( $this->build_dir . "/$app_name.js" ) ) {
			// Register and enqueue a dummy script handle for inline scripts
			wp_register_script( 'sublium-build-error-notice', false, array(), SUBLIUM_WCS_VERSION, true );
			wp_enqueue_script( 'sublium-build-error-notice' );

			$inline_js = "
				document.addEventListener('DOMContentLoaded', function () {
					let appLoader = document.getElementById('sublium');
					if (appLoader) {
						appLoader.innerHTML = '<div class=\"notice notice-error\">' +
							'<p><strong>Warning! Build files are missing.</strong></p>' +
							'</div>';
					}
				});
			";

			wp_add_inline_script( 'sublium-build-error-notice', $inline_js );
			return;
		}
		do_action( 'sublium_wcs_before_app_script_loaded' );
		/** Enqueue wp media */
		wp_enqueue_media();

		/** Enqueue wp editor */
		wp_enqueue_editor();
		wp_tinymce_inline_scripts();

		/** Remove woocommerce style */
		if ( class_exists( 'WooCommerce' ) ) {
			wp_dequeue_style( 'woocommerce_admin_styles' );
			wp_dequeue_style( 'wc-components' );
		}

		/** Loading css of wp-components */
		wp_enqueue_style( 'wp-components' );

		/** Getting wp dependencies */
		$deps    = $this->get_deps( $app_name );
		$version = ( isset( $deps['version'] ) ? $deps['version'] : time() );

		// Enqueue main app script
		wp_register_script( "sublium_$app_name", $this->app_dir . "/$app_name.js", $deps['dependencies'], $version, true );
		wp_enqueue_style( "sublium_{$app_name}_css", $this->app_dir . "/$app_name.css", array(), $version );
		if ( is_rtl() ) {
			wp_enqueue_style( "sublium_{$app_name}_rtl_css", $this->app_dir . "/$app_name-rtl.css", array(), $version );
		}
		/** Localize script */
		$notification_data = get_user_meta( get_current_user_id(), '_sublium_wcs_header_notification', true ) ?? array();
		$gmt_offset        = get_option( 'gmt_offset' );
		$localized_data    = array(
			'api_namespace'         => SUBLIUM_WCS_ADMIN_NAMESPACE,
			'admin_img_path'        => esc_url( plugin_dir_url( SUBLIUM_WCS_WC_FILE ) . 'admin/assets/img/' ),
			'date_format'           => get_option( 'date_format', 'F j, Y' ),
			'time_format'           => get_option( 'time_format', 'g:i a' ),
			'timezone'              => get_option( 'timezone_string' ),
			'gmt_offset'            => $gmt_offset,
			'timezone_offset'       => sprintf( '%+03d:%02d', $gmt_offset, abs( $gmt_offset * 60 ) % 60 ),
			'current_logged_user'   => get_current_user_id(),
			'user_display_name'     => get_user_by( 'id', get_current_user_id() )->display_name,
			'wp_version'            => get_bloginfo( 'version' ),
			'is_rtl'                => is_rtl(),
			'siteURL'               => site_url(),
			'forceAllActions'       => defined( 'SUBLIUM_WCS_FORCE_ALL_ACTIONS' ) ? true : false,
			'subscription_statuses' => Subscription::STATUSES,
			'order_statuses'        => wc_get_order_statuses(),
			'closed_notifications'  => $notification_data,
			'activity_types'        => SubscriptionHelper::ACTIVITY_OBJECT_TYPE,
			'activity_actions'      => SubscriptionHelper::ACTIVITY_ACTION,
		);

		if ( class_exists( 'WooCommerce' ) ) {
			$localized_data['currency']         = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD';
			$localized_data['currency_symbol']  = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol( $localized_data['currency'] ) : '$';
			$localized_data['is_wc_active']     = true;
			$localized_data['currency']         = array(
				'code'              => $localized_data['currency'],
				'precision'         => wc_get_price_decimals(),
				'symbol'            => html_entity_decode( get_woocommerce_currency_symbol( $localized_data['currency'] ) ),
				'symbolPosition'    => get_option( 'woocommerce_currency_pos' ),
				'decimalSeparator'  => wc_get_price_decimal_separator(),
				'thousandSeparator' => wc_get_price_thousand_separator(),
				'priceFormat'       => html_entity_decode( get_woocommerce_price_format() ),
			);
			$localized_data['tax_enabled']      = function_exists( 'wc_tax_enabled' ) ? wc_tax_enabled() : false;
			$localized_data['coupon_enabled']   = function_exists( 'wc_coupons_enabled' ) ? wc_coupons_enabled() : false;
			$localized_data['shipping_enabled'] = function_exists( 'wc_shipping_enabled' ) ? wc_shipping_enabled() : false;
		}
		$plan_types                                 = PlanHelper::get_plan_types();
		$localized_data['plan_type_data']           = ! empty( $plan_types ) ? array_values( $plan_types ) : array();
		$localized_data['subscription_status_data'] = Subscription::get_default_status();
		$localized_data['table_data']               = get_user_meta( get_current_user_id(), '_sublium_wcs_table_data', true ) ?? array();
		$localized_data['sublium_global_settings']  = Data::get_settings();

		$localized_data['sublium_wcs_menu_status'] = Data::get_menu_status();
		$localized_data['stripe_setting_url']      = admin_url( 'admin.php?page=wc-settings&tab=fkwcs_api_settings' );
		$localized_data['sublium_nonce']           = wp_create_nonce( 'sublium_current_user_nonce_' . (int) ( get_current_user_id() ) );
		$localized_data['ajax_url']                = admin_url( 'admin-ajax.php' );
		$localized_data['ajax_nonce']              = wp_create_nonce( 'sublium_wcs_ajax_nonce' );
		$localized_data['updates_nonce']           = wp_create_nonce( 'updates' );
		$localized_data['logo']                    = esc_url( plugin_dir_url( SUBLIUM_WCS_WC_FILE ) . 'admin/assets/img/logo.svg' );
		$localized_data['admin_email']             = get_option( 'admin_email', '' );
		$localized_data['is_pro']                  = class_exists( 'Sublium_WCS_Pro\Plugin' );
		$localized_data['setup_data']              = $this->get_setup_data( $notification_data );
		$localized_data['gateways']                = $this->get_gateways_data();
		$localized_data['has_notifications']       = false;
		$localized_data['is_sandbox_mode']         = Sandbox_Mode::get_instance()->is_sandbox_mode();
		$localized_data['supported_taxonomies']    = $this->get_supported_taxonomies();

		wp_localize_script( "sublium_$app_name", 'sublium_app_data', apply_filters( 'sublium_wcs_app_localize_data', $localized_data ) );
		wp_enqueue_script( "sublium_$app_name" );

		wp_set_script_translations( "sublium_$app_name", 'sublium-subscriptions-for-woocommerce' );
		do_action( 'sublium_wcs_after_app_script_loaded' );
	}

	/**
	 * Returns the dependencies for the app.
	 *
	 * @param string $app_name
	 *
	 * @return array
	 */
	public function get_deps( $app_name ) {
		$assets_path = "$this->build_dir/$app_name.asset.php";
		$assets      = require_once $assets_path;
		$deps        = ( isset( $assets['dependencies'] ) ? array_merge( $assets['dependencies'], array( 'jquery' ) ) : array( 'jquery' ) );
		$version     = ( isset( $assets['version'] ) ? $assets['version'] : SUBLIUM_WCS_VERSION );

		$script_deps = array_filter(
			$deps,
			function ( $dep ) {
				return false === strpos( $dep, 'css' );
			}
		);

		return array(
			'dependencies' => $script_deps,
			'version'      => $version,
		);
	}

	/**
	 * Load font selector and size selector
	 */
	public function add_tinymce_options( $toolbar2 ) {
		$temp = array();

		if ( ! in_array( 'fontselect', $toolbar2, true ) ) {
			$temp[] = 'fontselect';
		}

		if ( ! in_array( 'fontsizeselect', $toolbar2, true ) ) {
			$temp[] = 'fontselect';
		}

		return array_merge( $temp, $toolbar2 );
	}

	/**
	 * Get banner data
	 *
	 * @param array $notification_data
	 *
	 * @return array
	 */
	public function get_setup_data( $data = array() ) {
		if ( ! empty( $data ) && in_array( 'onboarding_banner', $data, true ) ) {
			return array();
		}
		$data = array();

		$groups                        = new Groupplans();
		$data['plan_created']          = intval(
			$groups->count()
		) > 0;
		$data['upgrade_group_created'] = false;

		$subscriptions                = new Subscriptions();
		$data['subscription_created'] = intval( $subscriptions->count() ) > 0;

		$data['subscription_test_url'] = site_url();

		return apply_filters( 'sublium_wcs_setup_data', $data );
	}

	/**
	 * Get gateways data
	 *
	 * @return array
	 */
	public function get_gateways_data() {
		return MainGateways::get_instance()->get_available_gateways_data( false );
	}

	public function register_admin_subscription_info_meta_boxes() {
		global $post;
		if ( ! is_user_logged_in() && 'shop_order' !== get_current_screen()->id && 'woocommerce_page_wc-orders' !== get_current_screen()->id ) {
			return;
		}

		$order_id = filter_input( INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT );
		$order_id = ! empty( $order_id ) ? absint( $order_id ) : 0;

		if ( empty( $order_id ) && ! is_null( $post ) ) {
			$order_id = $post->ID;
		}

		if ( empty( $order_id ) ) {
			return;
		}

		$wc_order = wc_get_order( $order_id );

		$subscription = sublium_get_subscriptions_for_order( $wc_order, false );

		if ( empty( $subscription ) ) {
			return;
		}

		// Enqueue styles for subscription metabox
		wp_register_style( 'sublium-subscription-metabox-styles', false, array(), SUBLIUM_WCS_VERSION );
		wp_enqueue_style( 'sublium-subscription-metabox-styles' );

		$inline_css = '
			.sublium-subscription-table {
				width: 100%;
				border-collapse: collapse;
				margin: 0;
				background: #fff;
			}
			.sublium-subscription-table th,
			.sublium-subscription-table td {
				padding: 12px;
				text-align: left;
				border-bottom: 1px solid #ddd;
				vertical-align: middle;
			}
			.sublium-subscription-table th {
				background-color: #f9f9f9;
				font-weight: 600;
				color: #555;
				border-bottom: 2px solid #ddd;
			}
			.sublium-subscription-table tr:hover {
				background-color: #f5f5f5;
			}
			.sublium-subscription-table .button {
				padding: 6px 12px;
				font-size: 12px;
				line-height: 1.4;
				border-radius: 3px;
				background: #0073aa;
				color: #fff;
				text-decoration: none;
				border: 1px solid #0073aa;
				cursor: pointer;
				display: inline-block;
			}
			.sublium-subscription-table .button:hover {
				background: #005a87;
				border-color: #005a87;
				color: #fff;
			}
			.sublium-subscription-table .subscription-status {
				padding: 4px 8px;
				border-radius: 3px;
				font-size: 11px;
				font-weight: 600;
				text-transform: uppercase;
				display: inline-block;
			}
			.sublium-subscription-table .subscription-status.active {
				background: #7ad03a;
				color: #fff;
			}
			.sublium-subscription-table .subscription-status.pending {
				background: #ffba00;
				color: #fff;
			}
			.sublium-subscription-table .subscription-status.cancelled {
				background: #a00;
				color: #fff;
			}
			.sublium-subscription-table .subscription-status.expired {
				background: #999;
				color: #fff;
			}
			.sublium-subscription-metabox {
				margin: -6px -12px -12px;
			}
		';

		wp_add_inline_style( 'sublium-subscription-metabox-styles', $inline_css );

		add_meta_box(
			'sublium-admin-order-metabox',
			__( 'Sublium Subscription ', 'sublium-subscriptions-for-woocommerce' ),
			array(
				$this,
				'sublium_admin_order_metabox',
			),
			function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order',
			'normal'
		);
	}

	public function sublium_admin_order_metabox( $post ) {
		$order_id = filter_input( INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT );
		$order_id = ! empty( $order_id ) ? absint( $order_id ) : 0;

		if ( empty( $order_id ) && ! is_null( $post ) ) {
			$order_id = $post->ID;
		}

		if ( empty( $order_id ) ) {
			return;
		}

		$wc_order = wc_get_order( $order_id );

		$subscription = sublium_get_subscriptions_for_order( $wc_order, true );

		if ( ! is_array( $subscription ) ) {
			echo '<p>' . esc_html__( 'No subscriptions found for this order.', 'sublium-subscriptions-for-woocommerce' ) . '</p>';
			return;
		}

		echo '<div class="sublium-subscription-metabox">';
		echo '<table class="sublium-subscription-table wp-list-table" style="margin: 0;">';
		echo '<thead>';
		echo '<tr>';
		echo '<th style="width: 10%;">' . esc_html__( 'ID', 'sublium-subscriptions-for-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'Start Date', 'sublium-subscriptions-for-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'End Date', 'sublium-subscriptions-for-woocommerce' ) . '</th>';
		echo '<th style="width: 10%;">' . esc_html__( 'Total', 'sublium-subscriptions-for-woocommerce' ) . '</th>';
		echo '<th style="width: 10%;">' . esc_html__( 'Type', 'sublium-subscriptions-for-woocommerce' ) . '</th>';
		echo '<th style="width: 10%;">' . esc_html__( 'Status', 'sublium-subscriptions-for-woocommerce' ) . '</th>';
		echo '<th style="width: 10%;">' . esc_html__( 'Actions', 'sublium-subscriptions-for-woocommerce' ) . '</th>';
		echo '</tr>';
		echo '</thead>';
		echo '<tbody>';

		foreach ( $subscription as $sub ) {
			// $sub instance of \Sublium_WCS\Includes\Controller\Subscriptions\Subscription
			// add woocommece table with data of subscription like column subscription id, start date, end date, recurring total

			$type = intval( $order_id ) === intval( $sub->get_parent_order_id() ) ? esc_html__( 'Parent', 'sublium-subscriptions-for-woocommerce' ) : ( sublium_order_is_upgrade( $wc_order ) ? esc_html__( 'Upgrade', 'sublium-subscriptions-for-woocommerce' ) : esc_html__( 'Renewal', 'sublium-subscriptions-for-woocommerce' ) );

			echo '<tr>';
			echo '<td><strong>#' . intval( $sub->get_id() ) . '</strong></td>';
			echo '<td>' . esc_html( Dates::get_date_to_display( $sub->get_created_at() ) ) . '</td>';
			echo '<td>' . esc_html( $sub->get_end_date() ? Dates::get_date_to_display( $sub->get_end_date() ) : '-' ) . '</td>';
			echo '<td><strong>' . $sub->get_formatted_order_total( 'only_price' ) . '</strong></td>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<td>' . esc_html( $type ) . '</td>';
			echo '<td><span>' . esc_html( ucfirst( $sub->get_subscription_status_display() ) ) . '</span></td>';
			echo '<td><a href="' . esc_url( admin_url( 'admin.php?page=sublium&path=/subscriptions/' . $sub->get_id() ) ) . '" class="button">' . esc_html__( 'View', 'sublium-subscriptions-for-woocommerce' ) . '</a></td>';
			echo '</tr>';
		}
		echo '</tbody>';
		echo '</table>';
		echo '</div>';
	}

	public function filter_out_meta_data( $meta ) {
		try {
			foreach ( $meta as $key => $value ) {
				if ( in_array( $value->key, array( '_sublium_data' ), true ) ) {
					unset( $meta[ $key ] );
				}
			}
		} catch ( \Error | \Exception $e ) {

		}

		return $meta;
	}

	/**
	 * Clear product index data when a product is updated
	 *
	 * @param int $product_id The product ID that was updated
	 */
	public function clear_product_index_on_update( $product_id ) {
		// Sanitize the product ID
		$product_id = absint( $product_id );

		if ( $product_id <= 0 ) {
			return;
		}

		// Clear the index data for the specific product
		\Sublium_WCS\Includes\Helpers\ProductIndex::clear_all_index_data( $product_id );
	}
}
