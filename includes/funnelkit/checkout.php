<?php

namespace Sublium_WCS\Includes\Funnelkit;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Helpers\Plan;
use Sublium_WCS\Includes\Helpers\Template;
use Sublium_WCS\Includes\Main\Cart;
use Sublium_WCS\Includes\Helpers\Data;
use Sublium_WCS\Includes\Main\Plans;

abstract class Checkout {

	/**
	 * Check if cart item is a free gift
	 *
	 * @param array $cart_item The cart item to check
	 * @return bool True if the item is a free gift, false otherwise
	 */
	private static function is_free_gift_item( $cart_item ) {
		return ! empty( $cart_item ) && isset( $cart_item['_fkcart_free_gift'] );
	}
	/**
	 * Check if Order Bump meets minimum version requirement
	 *
	 * @return bool True if WFOB_VERSION is defined and >= 1.26.0
	 */
	private static function minimum_order_bump_version() {
		return defined( 'WFOB_VERSION' ) && version_compare( WFOB_VERSION, '1.26.0', '>=' );
	}

	/**
	 * Check if FunnelBuilder meets minimum version requirement
	 *
	 * @return bool True if WFFN_VERSION is defined and >= 3.10.2
	 */
	private static function minimum_funnelbuilder_version() {
		return defined( 'WFFN_VERSION' ) && version_compare( WFFN_VERSION, '3.10.2', '>=' );
	}

	/**
	 * Check if Checkout meets minimum version requirement
	 *
	 * @return bool True if WFACP_VERSION is defined and >= 3.10.2
	 */
	private static function minimum_checkout_version() {
		return defined( 'WFACP_VERSION' ) && version_compare( WFACP_VERSION, '3.10.2', '>=' );
	}

	/**
	 * Initialize the FunnelKit Checkout hooks
	 *
	 * @return void
	 */
	public static function funnelkit_checkout_init() {
		if ( ! self::minimum_checkout_version() ) {
			return;
		}
		self::init_order_summary_hooks();
		self::init_display_hooks();
	}

	/**
	 * Initialize order summary hooks
	 */
	private static function init_order_summary_hooks() {
		$hooks = array(
			'wfacp_allow_woocommerce_after_cart_item_name_mini_cart',
			'wfacp_allow_woocommerce_after_cart_item_name_mini_cart_widget',
			'wfacp_allow_woocommerce_after_cart_item_name_order_summary',
			'wfacp_allow_woocommerce_after_cart_item_name_product_switcher_global',
		);

		foreach ( $hooks as $hook ) {
			add_filter( $hook, array( __CLASS__, 'display_plan_aero_order_summary' ), 10, 2 );
		}
	}


	/**
	 * Register common events for checkout functionality
	 *
	 * @return void
	 */
	public static function common_events() {
		add_action( 'woocommerce_checkout_before_customer_details', array( __CLASS__, 'timezone_hidden_field' ) );
		add_action( 'woocommerce_order_details_after_order_table', array( __CLASS__, 'display_related_subscriptions' ) );
		add_action( 'woocommerce_order_item_meta_end', array( __CLASS__, 'display_plan_summary_under_item_name_at_thankyou' ), 10, 2 );

		if ( self::minimum_order_bump_version() ) {
			add_action( 'wfob_after_product_description', array( __CLASS__, 'show_plan_selector_inside_bump' ), 10, 2 );
		}
		if ( self::minimum_funnelbuilder_version() ) {
			add_action( 'wfty_woocommerce_order_details_after_order_table', array( __CLASS__, 'display_related_subscriptions' ) );
		}
	}
	/**
	 * Initialize native WooCommerce hooks for checkout
	 *
	 * @return void
	 */
	public static function native_hooks() {
		add_filter( 'woocommerce_checkout_cart_item_quantity', array( __CLASS__, 'native_order_summary' ), 10, 3 );
	}

	/**
	 * Check if the current checkout page is using FunnelKit Aero
	 *
	 * @return bool True if FunnelKit Aero template is loaded, false otherwise
	 */
	public static function is_aero_page_checkout() {
		return did_action( 'wfacp_template_load' );
	}
	/**
	 * Initialize display hooks
	 */
	private static function init_display_hooks() {
		// FunnelKit Checkout specific hooks

		add_filter( 'wfacp_body_class', array( __CLASS__, 'body_class' ), 10, 2 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ), 10, 2 );
		self::aero_order_summary_events();
		self::mini_cart_events();
		self::product_switcher_events();
	}

	/**
	 * Initialize Aero order summary events
	 *
	 * @return void
	 */
	public static function aero_order_summary_events() {
		add_action( 'wfacp_order_summary_field_after_product_name', array( __CLASS__, 'aero_order_summary_field_after_product_name' ), 11, 3 );
	}

	/**
	 * Initialize mini cart events
	 *
	 * @return void
	 */
	public static function mini_cart_events() {
		add_action( 'wfacp_after_mini_cart_attributes', array( __CLASS__, 'mini_cart_show_selected_plan' ), 10, 3 );
		add_action( 'wfacp_after_mini_cart_item_row', array( __CLASS__, 'mini_cart_show_upgrade_dropdown' ), 10, 3 );
	}

	/**
	 * Show selected plan in mini cart
	 *
	 * @param array  $cart_item     The cart item data
	 * @param string $cart_item_key  The cart item key
	 * @return void
	 */
	public static function mini_cart_show_selected_plan( $cart_item, $cart_item_key ) {
		if ( ! Data::allow_upgrade_to_subscription( 'mini_cart' ) ) {
			Cart::get_instance()->display_plan_price( $cart_item );
		}
	}

	/**
	 * Show upgrade dropdown in mini cart
	 *
	 * @param array       $cart_item     The cart item data
	 * @param string      $cart_item_key The cart item key
	 * @param \WC_Product $product       The product object
	 * @return void
	 */
	public static function mini_cart_show_upgrade_dropdown( $cart_item, $cart_item_key, $product ) {
		if ( Data::allow_upgrade_to_subscription( 'mini_cart' ) ) {
			if ( self::is_free_gift_item( $cart_item ) ) {
				return '';
			}
			self::wfacp_after_mini_cart_item_row( $cart_item, $cart_item_key, $product );
		}
	}

	/**
	 * Initialize product switcher events
	 *
	 * @return void
	 */
	public static function product_switcher_events() {
		add_action( 'wfacp_after_product_switcher_attributes', array( __CLASS__, 'product_switcher_show_selected_plan' ), 10, 3 );

		add_action( 'wfacp_after_product_quantity_bump_item_title_section', array( __CLASS__, 'product_switcher_show_selected_plan' ), 10, 2 );
	}

	/**
	 * Show selected plan in product switcher
	 *
	 * @param array              $cart_item     The cart item data
	 * @param string             $cart_item_key The cart item key
	 * @param \WC_Product|string $product       The product object (optional)
	 * @return void
	 */
	public static function product_switcher_show_selected_plan( $cart_item, $cart_item_key, $product = null ) {
		if ( self::is_free_gift_item( $cart_item ) ) {
			return '';
		}
		if ( Data::allow_upgrade_to_subscription( 'product_switcher' ) ) {
			self::render_upgrade_button( $cart_item, $cart_item_key, $product );
		} else {
			Cart::get_instance()->display_plan_price( $cart_item );
		}
	}


	/**
	 * Display the upgrade button in the Aero order summary
	 *
	 * @param array  $cart_item     The cart item data
	 * @param string $cart_item_key The cart item key
	 * @return void
	 */
	public static function aero_order_summary_field_after_product_name( $cart_item, $cart_item_key ) {
		if ( self::is_free_gift_item( $cart_item ) ) {
			return '';
		}
		if ( Data::allow_upgrade_to_subscription( 'order_summary' ) ) {
			self::render_upgrade_button( $cart_item, $cart_item_key, $cart_item['data'] );
		} else {
			Cart::get_instance()->display_plan_price( $cart_item );
		}
	}
	/**
	 * Render the upgrade button for cart items
	 *
	 * @param array       $cart_item     The cart item data
	 * @param string      $cart_item_key The cart item key
	 * @param \WC_Product $product       The product object
	 * @return void
	 */
	public static function render_upgrade_button( $cart_item, $cart_item_key, $product ) {
		if ( empty( $cart_item ) ) {
			self::upgrade_button( $product, $cart_item_key );
			return;
		}
		$is_user_selected_before = isset( $cart_item['sublium_wcs_plan_selected'] ) && 'yes' === $cart_item['sublium_wcs_plan_selected'];
		if ( $is_user_selected_before || ( isset( $cart_item['sublium_wcs_plan'] ) && $cart_item['sublium_wcs_plan'] > 0 ) ) {
			?>
			<div class="wfacp_sublium_plan_selector">
				<?php \Sublium_WCS\Includes\Main\Plans::get_plans_selectors( $cart_item['data'], $cart_item_key ); ?>
			</div>
			<?php
		} else {
			self::upgrade_button( $cart_item['data'], $cart_item_key );
		}
	}

	/**
	 * Display upgrade button for product
	 *
	 * @param \WC_Product $product       The product object
	 * @param string      $cart_item_key The cart item key
	 * @return false|void Returns false if product is invalid, void otherwise
	 */
	public static function upgrade_button( $product, $cart_item_key = '' ) {
		if ( ! $product instanceof \WC_Product ) {
			return false;
		}
		$plans      = Plans::get_sorted_plans_by_product( $product );
		$first_plan = reset( $plans );

		if ( empty( $plans ) || ! $first_plan ) {
			return false;
		}

		$parent_product_id = $product->get_id();
		if ( \Sublium_WCS\Includes\Main\Product::is_variation_product_types( $product ) ) {
			$parent_product_id = $product->get_parent_id();
		}
		$is_native_checkout = ! did_action( 'wfacp_template_load' ) ? 'wc_sublium_native' : 'wfacp_qv-button var_product';
		?>
			<div class="sublium_plan">
				<div class='sublium_upgrade_plan'>
					<button class='sublium_upgrade_plan_btn <?php echo esc_attr( $is_native_checkout ); ?>' data-cart-key="<?php echo esc_attr( $cart_item_key ); ?>" data-plan-id="<?php echo esc_attr( $first_plan->get_id() ); ?>"  qv-id="<?php echo esc_attr( $parent_product_id ); ?>" qv-var-id="<?php echo esc_attr( $parent_product_id ); ?>">
						<?php echo esc_html( Data::allow_upgrade_to_subscription_text( $plans ) ); ?>
					</button>
				</div>
			</div>
		<?php
	}


	/**
	 * Display native order summary with plan selection
	 *
	 * @param string $product_name  The product name
	 * @param array  $cart_item     The cart item data
	 * @param string $cart_item_key The cart item key
	 * @return string Modified product name with plan summary
	 */
	public static function native_order_summary( $product_name, $cart_item, $cart_item_key ) {

		if ( self::is_aero_page_checkout() ) {
			return $product_name;
		}
		if ( self::is_free_gift_item( $cart_item ) ) {
			return $product_name;
		}
		ob_start();
		if ( Data::allow_upgrade_to_subscription( 'order_summary' ) ) {
			self::render_upgrade_button( $cart_item, $cart_item_key, $cart_item['data'] );
		} else {
			Cart::get_instance()->display_plan_price( $cart_item );
		}
		return $product_name . ob_get_clean();
	}

	/**
	 * Add body classes
	 *
	 * @param array $body_class Existing body classes
	 *
	 * @return array Modified body classes
	 */
	public static function body_class( $body_class ) {
		if ( ! is_array( $body_class ) ) {
			$body_class = array();
		}
		$body_class[] = 'wfacp_sublium';

		return $body_class;
	}

	/**
	 * Display after mini cart item row
	 *
	 * @param array  $cart_item         The cart item data
	 * @param string $cart_item_key    The cart item key
	 * @param bool   $show_product_image Whether to show product image
	 * @return void
	 */
	public static function wfacp_after_mini_cart_item_row( $cart_item, $cart_item_key, $show_product_image ) {
		?>
		<tr class="wfacp-sublium-plan-selector <?php echo $show_product_image ? 'sublium_item_image_exists' : ''; ?>">
			<td colspan="2">
				<?php
				self::render_upgrade_button( $cart_item, $cart_item_key, $cart_item['data'] );
				?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Show plan selector inside bump offer
	 *
	 * @param \WC_Product $pro          The product object
	 * @param string      $cart_item_key The cart item key
	 * @return void
	 */
	public static function show_plan_selector_inside_bump( $pro, $cart_item_key ) {
		try {
			// Return early if running from WordPress backend
			if ( WC()->is_rest_api_request() ) {
				return;
			}

			\Sublium_WCS\Includes\Main\Plans::get_plans_selectors( $pro, $cart_item_key );
		} catch ( \Exception | \Error $ex ) {

		}
	}

	/**
	 * Filter to determine if plan should be displayed in Aero order summary
	 *
	 * @param bool  $status    Current display status
	 * @param array $cart_item The cart item data
	 * @return bool True if plan should be displayed, false otherwise
	 */
	public static function display_plan_aero_order_summary( $status, $cart_item ) {
		return isset( $cart_item['sublium_wcs_plan'] ) && (int) $cart_item['sublium_wcs_plan'] > 0 ? true : $status;
	}


	/**
	 * Output hidden timezone field for checkout
	 *
	 * @return void
	 */
	public static function timezone_hidden_field() {
		echo "<input type='hidden' name='sublium_subscription_timezone' id='sublium_subscription_timezone'>";
	}

	/**
	 * Display plan summary under item name on thank you page
	 *
	 * @param int                    $item_id The order item ID
	 * @param \WC_Order_Item_Product $item    The order item object
	 * @return void
	 */
	public static function display_plan_summary_under_item_name_at_thankyou( $item_id, $item ) {// phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedParameter
		if ( ! $item instanceof \WC_Order_Item_Product ) {
			return;
		}
		$plan_id = $item->get_meta( '_sublium_wcs_plan', true );
		if ( empty( $plan_id ) ) {
			return;
		}
		$plan = Plans::get_plan_by_id( $plan_id, $item->get_product() );
		if ( ! $plan ) {
			return;
		}

		echo( '<div class="sublium_thankyou_item_summary">' . wp_kses_post( Plan::get_plan_price_string( $plan, $item->get_product(), $item['quantity'], false ) ) . '</div>' );
	}

	/**
	 * Displays related subscriptions during checkout.
	 *
	 * This method displays any related subscriptions to the user,
	 * helping them manage their subscription preferences.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function display_related_subscriptions( $order ) {
		Template::get( 'checkout/related-subscriptions', array( 'order' => $order ) );
	}
}
