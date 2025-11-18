<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class InstallmentAmount extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'installment_amount';
		$this->tag_description = __( 'Installment Amount', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 5;
		$this->group           = __( 'Installments', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_installment_amount', array( $this, 'parse_shortcode' ) );
	}

	/**
	 * Parse the merge tag and return its value.
	 *
	 * @param $attr
	 *
	 * @return mixed|string|void
	 */
	public function parse_shortcode( $attr ) {
		$merge_tag_data = MergeTags_Controller::get_instance()->get_merge_tag_data();

		// Check for preview mode
		if ( isset( $merge_tag_data['is_preview'] ) && true === $merge_tag_data['is_preview'] ) {
			return $this->get_dummy_preview();
		}

		// Get order ID and object
		$order_id = $merge_tag_data['order_id'] ?? '';
		if ( empty( $order_id ) ) {
			return '';
		}

		$order  = $this->get_order_object( $order_id );
		$amount = '';

		if ( ! empty( $order ) ) {
			$amount = $order->get_formatted_order_total();
		}

		return $this->parse_shortcode_output( $amount, $attr );
	}

	/**
	 * Show dummy value of the current merge tag.
	 *
	 * @return string
	 */
	public function get_dummy_preview() {
		return '$99';
	}
}
