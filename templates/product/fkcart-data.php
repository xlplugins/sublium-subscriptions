<?php
/**
 * @var $plans array Array of Plan objects
 * @var $group_discounts array Array of Group Plan discounts
 * @var $grouped_plans array Array of Group Plan objects
 * @var $cart_key string
 * @var $current_plan int
 * @var $product WC_Product
 * @var $context string
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Sublium_WCS\Includes\Helpers\Language;

if ( empty( $plans ) ) {
	return;
}


// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
$new_grouped_plans = array(
	1 => array(), // Subscribe and Save
	2 => array(), // Subscriptions
	3 => array(), // Installments
);
foreach ( $grouped_plans as $type => $group ) {
	$new_grouped_plans[ $type ] = array_map(
		function ( $plan ) use ( $product ) {
			return $plan->get_plan_product_data( $product );
		},
		$group
	);
}


// Prepare data for JavaScript template
$plans_json = array_map(
	function ( $plan ) use ( $product ) {
		return $plan->get_plan_product_data( $product );
	},
	$plans
);

// Get default plan - either current plan if it exists in plans array, or first plan
$default_plan = $first_plan = reset( $plans );
foreach ( $plans as $plan ) {
	if ( ! empty( $current_plan ) && $plan->get_id() === absint( $current_plan ) ) {
		$default_plan = $plan;
		break;
	}
}
$support_one_time     = Sublium_WCS\Includes\Main\Product::get_instance()->if_product_supports_one_time( $plans, $product );
$one_time_translation = Language::get_translation( 'one-time-purchase' );
$one_time_price       = $product->get_price_html();

// Prepare template data
$template_data = array(
	'plans'                => $plans_json,
	'current_plan'         => (int) $current_plan,
	'support_one_time'     => $support_one_time, // This can be set based on your logic,
	'one_time_translation' => $one_time_translation, // This can be set based on your logic,
	'one_time_price'       => $one_time_price, // This can be set based on your logic,
	'group_plans'          => $new_grouped_plans, // This can be set based on your logic,
	'group_discounts'      => $group_discounts, // This can be set based on your logic,
	'save_text'            => Language::get_translation( 'save-upto' ), // This can be set based on your logic,
	'default_optgroup'     => false, // This can be set based on your logic,
	'first_plan'           => array(
		'id'              => $first_plan->get_id(),
		'title'           => $first_plan->get_title(),
		'display_summary' => $first_plan->display_summary( $product ),
		'price_html'      => $first_plan->get_discounted_price_html( $product ),
		'price_breakup'   => $first_plan->price_breakup( wc_get_product( $product->get_id() ) ),
		'single_data'     => $first_plan->get_single_plan_li_data( $product ),
	),
	'default_plan'         => array(
		'id'              => $default_plan->get_id(),
		'title'           => $default_plan->get_title(),
		'display_summary' => $default_plan->display_summary( $product ),
		'price_html'      => $default_plan->get_discounted_price_html( $product ),
		'price_breakup'   => $default_plan->price_breakup( wc_get_product( $product->get_id() ) ),
		'single_data'     => $default_plan->get_single_plan_li_data( $product ),
	),
);

// Use wp_add_inline_script to add inline script to the already enqueued frontend script
$script_handle = 'sublium-frontend-product';
if ( wp_script_is( $script_handle, 'enqueued' ) || wp_script_is( $script_handle, 'registered' ) ) {
	$inline_script = "(function ($) {
		'use strict';
		// Make template data available globally
		window.subliumPlanSelectionsData = " . wp_json_encode( $template_data ) . ";
		// Trigger event when template data is ready
		setTimeout(function() {
			$('body').trigger('sublium_fkcart_data_ready', window.subliumPlanSelectionsData);
		}, 500);
	})(jQuery);";
	wp_add_inline_script( $script_handle, $inline_script );
} else {
	// Fallback: register and enqueue a minimal script for inline content
	wp_register_script( 'sublium-fkcart-data', '', array( 'jquery' ), defined( 'SUBLIUM_WCS_VERSION' ) ? SUBLIUM_WCS_VERSION : '1.0.0', true );
	wp_enqueue_script( 'sublium-fkcart-data' );
	$inline_script = "(function ($) {
		'use strict';
		// Make template data available globally
		window.subliumPlanSelectionsData = " . wp_json_encode( $template_data ) . ";
		// Trigger event when template data is ready
		setTimeout(function() {
			$('body').trigger('sublium_fkcart_data_ready', window.subliumPlanSelectionsData);
		}, 500);
	})(jQuery);";
	wp_add_inline_script( 'sublium-fkcart-data', $inline_script );
}
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
