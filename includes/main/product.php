<?php

namespace Sublium_WCS\Includes\Main;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Helpers\Plan as PlansHelper;
use Sublium_WCS\Includes\Helpers\ProductIndex;
use Sublium_WCS\Includes\Helpers\Template;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Main\Plans as PlansController;
use Sublium_WCS\Plugin;
use Sublium_WCS\Includes\Helpers\Utility;

class Product {
	use Instance;

	private $plans_data = array();

	private function __construct() {

		add_action( 'woocommerce_before_single_product_summary', array( $this, 'before_main_content' ) );
		/**
		 * Add a wrapper for the price string and display plans view before the add to cart button.
		 */
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'render_plans_on_product' ), 105 );

		/**
		 * Enqueue scripts and styles for the single product page.
		 */
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

		/**
		 * Update product meta data if there are plans data to index on shutdown.
		 */
		add_action( 'shutdown', array( $this, 'maybe_set_indexing_product_meta' ) );

		add_shortcode( 'sublium_plans', array( $this, 'render_shortcode_plans' ) );

		add_filter( 'woocommerce_get_price_html', array( $this, 'change_price_for_single_plan' ), 101, 2 );
		add_filter( 'woocommerce_product_price_class', array( $this, 'add_sublium_price_class' ) );
		add_action( 'wp_head', array( $this, 'print_plan_script_template' ) );
		add_filter( 'woocommerce_available_variation', array( $this, 'push_plans' ), 10, 3 );

		add_action( 'woocommerce_after_shop_loop_item_title', array( $this, 'override_product_grid_price' ), 9 );
	}
	public function override_product_grid_price() {
		add_filter( 'woocommerce_get_price_html', array( $this, 'update_product_grid_price' ), 101, 2 );
	}
	/**
	 * Override Plan price for product grid
	 *
	 * @param [type] $price
	 * @param [type] $product
	 * @return void
	 */
	public function update_product_grid_price( $price, $product ) {

		if ( ! $product->is_purchasable() ) {
			return $price;
		}

		$plans = Plans::get_sorted_plans_by_product( $product );
		if ( empty( $plans ) ) {
			return $price;
		}

		usort(
			$plans,
			function ( $a, $b ) use ( $product ) {
				$a_price = $a->get_recurring_cart_price( $product->get_price(), $product );
				$b_price = $b->get_recurring_cart_price( $product->get_price(), $product );

				return $b_price <=> $a_price; // spaceship operator
			}
		);

		$plan = end( $plans );
		return $plan->get_price_string( $product );
	}

	public function before_main_content() {
		global $product;
		$plans = Plans::get_sorted_plans_by_product( $product );
		if ( empty( $plans ) ) {
			return;
		}

		if ( true === $this->if_product_supports_one_time( $plans, $product ) ) {
			return;
		}
		if ( count( $plans ) === 1 ) {
			remove_action( 'woocommerce_before_add_to_cart_button', array( $this, 'render_plans_on_product' ), 105 );
			add_action( 'woocommerce_single_product_summary', array( $this, 'render_plans_on_product' ), 19 );

		}
	}

	/**
	 * Add sublium-product-price class to price element on single product pages.
	 *
	 * @param string $class CSS class string.
	 *
	 * @return string Modified CSS class string.
	 */
	public function add_sublium_price_class( $class ) {
		if ( ! is_product() ) {
			return $class;
		}
		global $product;
		if ( ! $product instanceof \WC_Product ) {
			return $class;
		}
		$class .= ' sublium-product-price sublium-product-id-' . $product->get_id();

		return $class;
	}

	/**
	 * Update Single Product price according to PLan
	 *
	 * @param $price
	 * @param $product
	 *
	 * @return mixed
	 */
	public function change_price_for_single_plan( $price, $product ) {
		if ( ! empty( PlansHelper::get_runtime_meta( $product, 'sublium_wcs_plan' ) ) ) {
			return $price;
		}

		$plans = Plans::get_sorted_plans_by_product( $product );

		if ( empty( $plans ) ) {
			return $price;
		}

		if ( true === $this->if_product_supports_one_time( $plans, $product ) ) {
			return $price;
		}
		return reset( $plans )->get_discounted_price_html( $product );
	}

	/**
	 * Enqueue scripts and styles for the single product page.
	 */
	public function enqueue_scripts() {

		$instance = Plugin::get_instance();

		$is_development = Utility::is_development();

		$version = $is_development ? time() : SUBLIUM_WCS_VERSION;

		$single_product_css_file = $is_development && file_exists( $instance->dir() . '/assets/css/single-product.dev.css' ) ? 'assets/css/single-product.dev.css' : 'assets/css/single-product.min.css';
		wp_enqueue_style( 'sublium-frontend-product', $instance->url( $single_product_css_file ), array(), $version );

		// Add dynamic CSS variable for primary color
		$settings      = \Sublium_WCS\Includes\Helpers\Data::get_settings();
		$primary_color = ! empty( $settings['theme_color_p'] ) ? esc_attr( $settings['theme_color_p'] ) : '#0073aa';
		$primary_rgb   = Utility::hex_to_rgb( $primary_color );
		$custom_css    = ":root { --sublium-theme-color-p: {$primary_color}; --sublium-theme-color-p-rgb: {$primary_rgb} }";
		wp_add_inline_style( 'sublium-frontend-product', $custom_css );

		// Enqueue RTL version if needed
		if ( is_rtl() ) {
			$rtl_single_product_css_file = $is_development && file_exists( $instance->dir() . '/assets/css/single-product-rtl.css' ) ? 'assets/css/single-product-rtl.css' : 'assets/css/single-product-rtl.min.css';
			wp_enqueue_style( 'sublium-frontend-product-rtl', $instance->url( $rtl_single_product_css_file ), array(), $version );
		}

		if ( ! wp_script_is( 'sublium-frontend-product' ) ) {
			$frontend_js_file = $is_development && file_exists( $instance->dir() . '/assets/js/frontend.dev.js' ) ? 'assets/js/frontend.dev.js' : 'assets/js/frontend.min.js';
			wp_enqueue_script( 'sublium-frontend-product', $instance->url( $frontend_js_file ), array( 'jquery', 'underscore', 'wp-util' ), $version, true );
		}
	}

	/**
	 * Add a wrapper for the price string and display plans view.
	 */
	public function render_plans_on_product() {

		if ( did_action( 'fkcart_quick_view_after_variation_attributes' ) ) {
			return;
		}

		global $product;

		$settings                = \Sublium_WCS\Includes\Helpers\Data::get_settings();
		$one_time_purchase_label = ! empty( $settings['one_time_purchase_label'] ) ? $settings['one_time_purchase_label'] : \Sublium_WCS\Includes\Helpers\Language::get_translation( 'one-time-purchase' );
		$btn_txt                 = ! empty( $settings['add_to_cart_label'] ) ? $settings['add_to_cart_label'] : '';

		$script_handle = 'sublium-frontend-product';
		if ( ! wp_script_is( $script_handle, 'enqueued' ) && ! wp_script_is( $script_handle, 'registered' ) ) {
			// Fallback: register and enqueue a minimal script for inline content
			wp_register_script( 'sublium-skin-data', '', array( 'jquery' ), defined( 'SUBLIUM_WCS_VERSION' ) ? SUBLIUM_WCS_VERSION : '1.0.0', true );
			wp_enqueue_script( 'sublium-skin-data' );
			$script_handle = 'sublium-skin-data';
		}

		$one_time_purchase_available = self::get_instance()->if_product_supports_one_time( array(), $product );
		$inline_script               = '
		window.sublium_onetime = ' . wp_json_encode( $one_time_purchase_available ? 'yes' : 'no' ) . ';
		window.sublium_onetime_label = ' . wp_json_encode( $one_time_purchase_label ) . ';
		window.sublium_onetime_price_html = ' . wp_json_encode( wp_kses_post( $product->get_price_html() ) ) . ';
		window.sublium_add_to_cart_btn_text = ' . wp_json_encode( wp_kses_post( $btn_txt ) ) . ';';
		// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

		wp_add_inline_script( $script_handle, $inline_script );

		echo '<div class="sublium-front-widget-container"></div>';

		PlansController::get_plans_view( $product, 'product' );
	}

	public function push_plans( $variation_data, $product, $variation ) {
		$plans = PlansController::get_sorted_plans_by_product( $variation );

		$variation_data['sublium_plans'] = array();
		foreach ( $plans as $plan ) {
			if ( is_null( $plan ) || ! $plan->validate_plan( $product ) ) {
				continue;
			}
			$variation_data['one_time_purchase_available']  = self::get_instance()->if_product_supports_one_time( $plans, $product );
			$variation_data['one_time_purchase_price_html'] = $product->get_price_html();
			$variation_data['sublium_plans'][]              = $plan->get_plan_product_data( $variation );
		}

		return $variation_data;
	}

	/**
	 * Add a wrapper for the price string and display plans view.
	 */
	public function render_shortcode_plans( $shortcode_atts ) {
		global $product;
		if ( isset( $shortcode_atts['product_id'] ) ) {
			$product = wc_get_product( $shortcode_atts['product_id'] );//phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

		}
		if ( ! $product instanceof \WC_Product ) {
			return;
		}
		PlansController::get_plans_view( $product );
	}

	/**
	 * Update product meta data if there are plans data to index.
	 */
	public function maybe_set_indexing_product_meta() {
		if ( ! ProductIndex::is_plans_data() ) {
			return;
		}
		ProductIndex::update_plans_data();
	}

	/**
	 * @param \Sublium_WCS\Includes\Abstracts\Plan[] $plans
	 * @param \WC_Product                            $product
	 *
	 * @return bool
	 */
	public function if_product_supports_one_time( $plans, $product ) {
		if ( empty( $plans ) ) {
			return false;
		}
		return apply_filters( 'sublium_wcs_product_support_one_time', $this->supports_one_time( $product ), $plans, $product );
	}

	public function supports_one_time( $product ) {
		return ! wc_string_to_bool( $product->get_meta( 'sublium_wcs_disable_one_time' ) );
	}
	/**
	 * @param $product \WC_Product
	 *
	 * @return bool
	 */
	public static function is_variable_product_types( $product ) {
		return $product->get_type() === 'variable';
	}

	/**
	 * @param $product \WC_Product
	 *
	 * @return bool
	 */
	public static function is_variation_product_types( $product ) {
		return $product->get_type() === 'variation';
	}

	public function print_plan_script_template() {
		Template::get( 'product/plans-wp-template' );
	}

	public static function map_variation_attributes( $variation_attr, $product_attr ) {
		$new_product_attr = array();
		foreach ( $product_attr as $k => $item ) {
			$k                      = strtolower( $k );// Lowering the Attribute keys
			$k                      = str_replace( ' ', '-', $k );
			$new_product_attr[ $k ] = $item;
		}
		$output = array();
		foreach ( $variation_attr as $key => $attr ) {
			if ( empty( $attr ) ) {
				$key  = strtolower( $key );
				$key  = str_replace( ' ', '-', $key );
				$attr = $new_product_attr[ $key ][0];
			}
			$output[ 'attribute_' . $key ] = $attr;
		}

		return $output;
	}
	public function get_price_based_on_tax( $price, \WC_Product $product ) {

		if ( ! wc_tax_enabled() ) {
			return $price;
		}
		Cart::get_instance()->add_calculation_price_filter();
		$tax_display_mode = get_option( 'woocommerce_tax_display_cart' );

		if ( 'incl' === $tax_display_mode ) {
			// If displaying prices including tax, use price including tax
			$price = wc_get_price_including_tax( $product, array( 'price' => $price ) );
		} else {
			// If displaying prices excluding tax, use price excluding tax
			$price = wc_get_price_excluding_tax( $product, array( 'price' => $price ) );
		}
		Cart::get_instance()->remove_calculation_price_filter();

		return $price;
	}
}
