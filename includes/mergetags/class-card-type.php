<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class CardType extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'card_type';
		$this->tag_description = __( 'Credit card type', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 55;
		$this->group           = __( 'Subscription', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_card_type', array( $this, 'parse_shortcode' ) );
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

		// Get subscription ID and card data
		$subscription_id = $merge_tag_data['subscription_id'] ?? '';
		$card_data       = $this->get_card_data( $subscription_id );

		if ( ! $card_data || ! isset( $card_data['card_type'] ) ) {
			return '';
		}

		return $this->parse_shortcode_output( $card_data['card_type'], $attr );
	}

	/**
	 * Show dummy value of the current merge tag.
	 *
	 * @return string
	 */
	public function get_dummy_preview() {
		return 'visa';
	}
}
