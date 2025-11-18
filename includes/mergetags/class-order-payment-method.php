<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class OrderPaymentMethod extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'order_payment_method';
		$this->tag_description = __( 'Order Payment Method', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 6;
		$this->group           = __( 'Order', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_order_payment_method', array( $this, 'parse_shortcode' ) );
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

		$order             = $this->get_order_object( $order_id );
		$payment_method_id = '';

		if ( ! empty( $order ) ) {
			$payment_method_id = $order->get_payment_method();
			$payment_gateways  = WC()->payment_gateways()->payment_gateways();
		}

		$payment_method_title = '';

		if ( isset( $payment_gateways[ $payment_method_id ] ) ) {
			$payment_method_title = $payment_gateways[ $payment_method_id ]->get_title();
		}

		return $this->parse_shortcode_output( $payment_method_title, $attr );
	}

	public function get_dummy_preview() {
		return __( 'Credit Card', 'sublium-subscriptions-for-woocommerce' );
	}
}
