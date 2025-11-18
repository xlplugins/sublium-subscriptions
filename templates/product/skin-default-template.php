<?php
/**
 * Template for displaying subscription plans with enhanced variation handling
 *
 * @package Sublium
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
use Sublium_WCS\Includes\Helpers\Language;

/**
 * Template for displaying subscription plans with enhanced variation handling
 */

use Sublium_WCS\Includes\Helpers\Data;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
$settings                = Data::get_settings();
$plans_data              = array();
$one_time_purchase_label = ! empty( $settings['one_time_purchase_label'] ) ? $settings['one_time_purchase_label'] : Language::get_translation( 'one-time-purchase' );
try {
	foreach ( $plans as $plan ) {
		// Construct the plan entry
		$plans_data[] = $plan->get_plan_product_data( $product );
	}
} catch ( \Exception | \Error $e ) {

}
$btn_txt = ! empty( $settings['add_to_cart_label'] ) ? $settings['add_to_cart_label'] : '';
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
if ( $context == 'upsell' ) {
	echo '<div class="sublium-front-widget-container"></div>';
}
?>

<input type="hidden" name="sublium-option-plan" class="sublium-option-plan" value="<?php echo esc_attr( $current_plan ); ?>">
<?php
// Use wp_add_inline_script to add inline script to the already enqueued frontend script
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
$script_handle = 'sublium-frontend-product';
if ( ! wp_script_is( $script_handle, 'enqueued' ) && ! wp_script_is( $script_handle, 'registered' ) ) {
	// Fallback: register and enqueue a minimal script for inline content
	wp_register_script( 'sublium-skin-data', '', array( 'jquery' ), defined( 'SUBLIUM_WCS_VERSION' ) ? SUBLIUM_WCS_VERSION : '1.0.0', true );
	wp_enqueue_script( 'sublium-skin-data' );
	$script_handle = 'sublium-skin-data';
}

// Add inline script using WordPress function
$inline_script = 'window.sublium_plans = ' . wp_json_encode( $plans_data ) . ';
window.sublium_current_plan = ' . absint( $current_plan ) . ';
window.sublium_onetime = ' . wp_json_encode( $one_time_purchase_available ? 'yes' : 'no' ) . ';';
if ( 'upsell' === $context ) {
	$inline_script .= '
window.sublium_onetime_label = ' . wp_json_encode( $one_time_purchase_label ) . ';
window.sublium_onetime_price_html = ' . wp_json_encode( wp_kses_post( $product->get_price_html() ) ) . ';
window.sublium_add_to_cart_btn_text = ' . wp_json_encode( wp_kses_post( $btn_txt ) ) . ';';
}

// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
wp_add_inline_script( $script_handle, $inline_script );
?>
