<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class CardUpdateURL extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'card_update_url';
		$this->tag_description = __( 'Card Update URL', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 5;
		$this->group           = __( 'General', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_card_update_url', array( $this, 'parse_shortcode' ) );
	}

	/**
	 * Parse the merge tag and return its value.
	 * Using WooCommerce's built-in function which handles endpoint changes automatically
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
		$subscription_id = $merge_tag_data['subscription_id'] ?? '';

		$payment_method_url = wc_get_account_endpoint_url( 'add-payment-method' );
		$payment_method_url = add_query_arg( 'sublium_update_payment_method', 'yes', $payment_method_url );

		if ( ! empty( $subscription_id ) ) {
			$payment_method_url = add_query_arg( 'change_payment_method', $subscription_id, $payment_method_url );
		}

		return $this->parse_shortcode_output( $payment_method_url, $attr );
	}

	/**
	 * Show dummy value of the current merge tag.
	 *
	 * @return string
	 */
	public function get_dummy_preview() {
		return home_url( '/my-account/payment-methods/' );
	}
}
