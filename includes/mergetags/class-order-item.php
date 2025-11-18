<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\MergeTags\Abstracts\ProductDisplay;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class OrderItem extends ProductDisplay {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'order_item';
		$this->tag_description = __( 'Order Item Details', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 80;
		$this->group           = __( 'Order', 'sublium-subscriptions-for-woocommerce' );
		$this->support_format  = true;

		add_shortcode( 'sublium_wcs_order_item', array( $this, 'parse_shortcode' ) );
	}

	public function parse_shortcode( $attr ) {
		$merge_tag_data = MergeTags_Controller::get_instance()->get_merge_tag_data();

		$order_id = $merge_tag_data['order_id'] ?? '';
		if ( empty( $order_id ) ) {
			return '';
		}

		$order = $this->get_order_object( $order_id );

		// Set order data in parent class
		$this->set_order_data( $order );

		// Process the display
		$output = $this->process_product_display();

		return $this->parse_shortcode_output( $output, $attr );
	}

	protected function set_order_data( $order ) {
		if ( ! $order ) {
			return;
		}

		$this->title = __( 'Product', 'sublium-subscriptions-for-woocommerce' );
		$this->order = $order;
		$items       = $order->get_items();

		foreach ( $items as $item ) {
			if ( ! apply_filters( 'woocommerce_order_item_visible', true, $item ) ) {//phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
				continue;
			}

			$product = $item->get_product();
			if ( ! $product ) {
				continue;
			}

			$this->products[]        = $product;
			$this->products_quantity = $item->get_quantity();

			$tax_display = get_option( 'woocommerce_tax_display_cart' );
			$line_total  = ( $tax_display === 'excl' ) ? $item->get_subtotal() : $item->get_subtotal() + $item->get_subtotal_tax();

			$this->products_price = $line_total;
		}
	}
}
