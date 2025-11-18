<?php

/**
 * Template for displaying subscription items
 *
 * @package Sublium
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
use Sublium_WCS\Includes\Helpers\Template;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
$items = $subscription->get_subscription_items( 1 );
foreach ( $items as $item ) {
	// Safely get item data with defaults
	$item_data  = isset( $item['item_data'] ) ? $item['item_data'] : array();
	$total      = isset( $item_data['subtotal'] ) ? $item_data['subtotal'] : 0;    // Safely get product data
	$product_id = isset( $item_data['product_id'] ) ? $item_data['product_id'] : 0;
	$product    = $product_id ? wc_get_product( $product_id ) : null;
	$item_name  = ( isset( $item_data['name'] ) ? $item_data['name'] : '' );
	$item_image = '';
	if ( $product instanceof \WC_Product ) {
		$item_image = $product->get_image();
		$item_name  = $product->get_title();
	}
	// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

	?>
	<div class="sublium-product-item">
		<div class="sublium-product-details">
			<?php if ( $item_image ) { ?>
				<div class="sublium-product-image">
					<?php echo wp_kses_post( $item_image ); ?>
				</div>
			<?php } ?>
			<div class="sublium-product-text">
				<p class="sublium-product-name">
					<?php echo esc_html( $item_name ); ?>

				<?php
				if ( isset( $item_data['variation'] ) && ! empty( $item_data['variation'] ) ) {
					Template::get(
						'myaccount/item-attributes',
						array(
							'attributes' => $item_data['variation'],
							'product_id' => $product_id,
						)
					);
				}
				?>
				</p>
				<div class="sublium-product-qty"><?php echo esc_html( sprintf( 'Qty: %d', isset( $item_data['quantity'] ) ? $item_data['quantity'] : 1 ) ); ?></div>
			</div>
		</div>

		<div class="sublium-product-price"><?php echo wp_kses_post( $subscription->get_price( $total ) ); ?></div>
	</div>
	<?php
}


