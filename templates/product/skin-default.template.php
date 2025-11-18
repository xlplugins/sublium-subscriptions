<?php

use Sublium_WCS\Includes\Helpers\Plan;
use Sublium_WCS\Includes\Helpers\Template;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * Template for displaying subscription plans with collapsible details
 *
 * @var $one_time_purchase_available bool
 * @var \Sublium_WCS\Includes\Abstracts\Plan[] $plans Array of plan objects
 * @var WC_Product $product The current product
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
$grouped_plans   = array(
	1 => array(), // Subscribe and Save
	2 => array(), // Subscriptions
	3 => array(), // Installments
);
$group_discounts = array();
$_product        = wc_get_product( $product->get_id() );
$original_price  = $_product->get_price();
foreach ( $plans as $plan ) {
	if ( method_exists( $plan, 'get_type' ) && isset( $grouped_plans[ $plan->get_type() ] ) ) {
		$grouped_plans[ $plan->get_type() ][]   = $plan; // Group by 'type'
		$group_discounts[ $plan->get_type() ][] = $plan->get_discounted_price_percentage( $product, $original_price ); // Group by 'type'
	}
}


$group_count = count( array_filter( $grouped_plans ) );
if ( $one_time_purchase_available ) {
	++$group_count;
}
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

require __DIR__ . '/skin-default-template.php';
