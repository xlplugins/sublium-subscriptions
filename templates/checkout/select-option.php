<?php

/**
 * Template for displaying select option
 *
 * @package Sublium
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
use Sublium_WCS\Includes\Helpers\Data;

if ( Data::allow_upgrade_to_subscription() ) {
	return false;
}
$sublium_select_option_text = __( 'Select an Option', 'sublium-subscriptions-for-woocommerce' );
if ( ! empty( $cart_item ) && ! empty( $cart_item['variation'] ) ) {
	$sublium_var_count = count( $cart_item['variation'] );
	if ( $var_count > 2 ) {
		$sublium_select_option_text = __( 'Select Options', 'sublium-subscriptions-for-woocommerce' );
	}
}
?>
<div class="wfacp_product_select_options sublium_choose_options">
	<a href="#" class="wfacp_qv-button var_product " qv-id="<?php echo esc_attr( $parent_product_id ); ?>" qv-var-id="<?php echo esc_attr( $parent_product_id ); ?>" data-cart-key="<?php echo esc_attr( $cart_key ); ?>"><?php echo esc_html( $sublium_select_option_text ); ?></a>
</div>
