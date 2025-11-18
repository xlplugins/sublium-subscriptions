<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class OrderCurrency extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'order_currency';
		$this->tag_description = __( 'Order Currency', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 85;
		$this->group           = __( 'Order', 'sublium-subscriptions-for-woocommerce' );
		$this->support_format  = true;

		add_shortcode( 'sublium_wcs_order_currency', array( $this, 'parse_shortcode' ) );
	}

	public function parse_shortcode( $attr ) {
		$merge_tag_data = MergeTags_Controller::get_instance()->get_merge_tag_data();

		if ( isset( $merge_tag_data['is_preview'] ) && true === $merge_tag_data['is_preview'] ) {
			return $this->get_dummy_preview();
		}

		$order_id = $merge_tag_data['order_id'] ?? '';
		if ( empty( $order_id ) ) {
			return '';
		}

		$order          = $this->get_order_object( $order_id );
		$order_currency = '';

		if ( $order ) {
			$order_currency = $order->get_currency();
		}

		if ( empty( $order_currency ) ) {
			$order_currency = get_woocommerce_currency();
		}

		return $this->parse_shortcode_output( $order_currency, $attr );
	}

	public function get_dummy_preview() {
		return 'GBP';
	}
}
