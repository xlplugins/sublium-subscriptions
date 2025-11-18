<?php

namespace Sublium_WCS\Includes\Funnelkit;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Helpers\Language;

use Sublium_WCS\Includes\Helpers\Data;
use Sublium_WCS\Includes\Helpers\Plan;
use Sublium_WCS\Includes\Helpers\Template;
use Sublium_WCS\Includes\Main\Plans;
use Sublium_WCS\Includes\Main\Plans as PlansController;

abstract class Fkcart {

	/**
	 * Check if FKCart meets minimum version requirement
	 *
	 * @return bool True if FKCART_VERSION is defined and >= 1.9.0
	 */
	private static function minimum_fkcart_version() {
		return defined( 'FKCART_VERSION' ) && version_compare( FKCART_VERSION, '1.9.0', '>=' );
	}

	public static function init() {
		if ( ! self::minimum_fkcart_version() ) {
			return;
		}
		add_action( 'fkcart_before_cart_item', array( __CLASS__, 'attach_actions' ) );
		add_action( 'fkcart_quick_view_after_variation_attributes', array( __CLASS__, 'render_plans_on_product_fkcart' ), 105, 2 );
		add_action( 'fkcart_quick_view_before_price', array( __CLASS__, 'show_single_pricing_issue' ), 10, 4 );
		add_action( 'wp_head', array( __CLASS__, 'dequeue_fk_cart_at_my_account' ) );
		add_action( 'wp_footer', array( __CLASS__, 'print_script_template' ) );
	}


	public static function attach_actions() {
		add_action( 'fkcart_before_item_meta', array( __CLASS__, 'show_selected_plan' ), 10, 2 );
		add_action( 'fkcart_after_item_quantity', array( __CLASS__, 'show_plan_selectors' ), 11, 2 );
	}

	public static function render_plans_on_product_fkcart( $product, $cart_key ) {
		$plans                       = Plans::get_sorted_plans_by_product( $product );
		$one_time_purchase_available = \Sublium_WCS\Includes\Main\Product::get_instance()->if_product_supports_one_time( $plans, $product );
		if ( count( $plans ) === 1 && false === $one_time_purchase_available ) {
			$plan = end( $plans );
			?>
			<input type="hidden" name="sublium-purchase-option" class="sublium-front-radio-input" value="sublium-plan-type-<?php echo esc_attr( $plan->get_type() ); ?>">
			<input type="hidden" name="sublium-option-plan" value="<?php echo esc_attr( $plan->get_id() ); ?>">
			<?php
			return;
		}
		?>
		<tr class="fkcart-variable-plan-selector">
			<th class="label">
				<label for="logo" class="fkcart-input-label"><?php echo esc_html( Language::get_translation( 'plan' ) ); ?></label>
			</th>
			<td class="value">
				<div class="fkcart-form-input-wrap fkcart-plans-selectors">
					<input type="hidden" name="sublium-purchase-option" class="sublium-front-radio-input" value="">

					<div class="fkcart-plans-template-container"></div>
					<?php

					PlansController::get_plans_selectors( $product, $cart_key, 'fkcart-js-data' );
					?>

				</div>
			</td>
		</tr>
		<?php
	}

	public static function show_selected_plan( $cart_item ) {

		if ( Data::allow_upgrade_to_subscription() ) {
			return false;
		}
		$wc_cart_item = $cart_item['cart_item'];
		if ( ! isset( $wc_cart_item['sublium_wcs_plan'] ) ) {
			return false;
		}

		echo ( wp_kses_post( Plan::get_plan_price_string( Plans::get_plan_by_id( $wc_cart_item['sublium_wcs_plan'], $cart_item['product'] ), $cart_item['product'] ) ) );
	}



	public static function show_plan_selectors( $cart_item, $cart_item_key ) {

		if ( empty( $cart_item ) || empty( $cart_item_key ) ) {
			return false;
		}

		if ( isset( $cart_item['cart_item']['_fkcart_free_gift'] ) ) {
			return '';
		}
		$wc_cart_item = $cart_item['cart_item'];
		if ( ! Data::allow_upgrade_to_subscription() ) {
			return false;
		}

		$is_user_selected_before = isset( $cart_item['cart_item']['sublium_wcs_plan_selected'] ) && 'yes' === $cart_item['cart_item']['sublium_wcs_plan_selected'];
		if ( $is_user_selected_before || ( isset( $wc_cart_item['sublium_wcs_plan'] ) && $wc_cart_item['sublium_wcs_plan'] > 0 ) ) {
			?>
			<div class="sublium_plan">
				<?php \Sublium_WCS\Includes\Main\Plans::get_plans_selectors( $cart_item['product'], $cart_item_key, 'fkcart' ); ?>
			</div>
			<?php
		} else {
			self::show_upgrade_plans_btn( $cart_item, $cart_item_key );
		}
	}

	public static function show_upgrade_plans_btn( $cart_item, $cart_key ) {

		$plans = Plans::get_sorted_plans_by_product( $cart_item['product'] );
		if ( empty( $plans ) ) {
			return '';
		}
		$first_plan = reset( $plans );
		?>
		<div class="sublium_plan">
			<div class='sublium_upgrade_plan'>
				<button class='sublium_upgrade_plan_btn' data-cart-key="<?php echo esc_attr( $cart_key ); ?>" data-plan-id="<?php echo esc_attr( $first_plan->get_id() ); ?>">
					<?php echo esc_html( Data::allow_upgrade_to_subscription_text( $plans ) ); ?>
				</button>
			</div>
		</div>
		<?php
	}


	public static function show_single_pricing_issue( $product, $cart_key ) {
		$plans = Plans::get_sorted_plans_by_product( $product );

		if ( count( $plans ) > 1 ) {
			return '';
		}
		$plan = end( $plans );
		if ( ! empty( $cart_key ) ) {
			$cart_item = WC()->cart->get_cart_item( $cart_key );
			if ( empty( $cart_item ) || ! isset( $cart_item['sublium_wcs_plan'] ) ) {
				return '';
			}
			$plan = Plans::get_plan_by_id( $cart_item['sublium_wcs_plan'], $product );
		}

		// Register style handle if not already registered
		$style_handle = 'sublium-fkcart-hide-stock';
		if ( ! wp_style_is( $style_handle, 'registered' ) ) {
			wp_register_style( $style_handle, '', array(), defined( 'SUBLIUM_WCS_VERSION' ) ? SUBLIUM_WCS_VERSION : '1.0.0' );
			wp_enqueue_style( $style_handle );
		}

		// Add inline style using WordPress function
		wp_add_inline_style( $style_handle, '#fkcart-modal .fkcart-quick-view-drawer .fkcart-item-product-stock{display: none}' );

		echo ( wp_kses_post( Plan::get_plan_price_string( $plan, $product ) ) );
	}

	/**
	 * Remove Funnelkit Cart icon at my account page
	 *
	 * @return void
	 */
	public static function dequeue_fk_cart_at_my_account() {
		if ( ! class_exists( 'FKCart\Includes\Front', false ) || ! is_account_page() ) {
			return;
		}

		$cart_instance = \FKCart\Includes\Front::get_instance();
		remove_action( 'wp_footer', array( $cart_instance, 'cart_icon' ), 20 );
		remove_action( 'wp_footer', array( $cart_instance, 'cart_content' ), 21 );
	}

	public static function print_script_template() {
		Template::get( 'product/fkcart-wp-template' );
	}
}
