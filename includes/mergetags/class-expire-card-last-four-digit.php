<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;
use FKWCS\Gateway\Stripe\Helper as StripeHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class ExpireCardLastFourDigit extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'expire_card_last4_digit';
		$this->tag_description = __( 'Expire credit card last 4 digit', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 50;
		$this->group           = __( 'Subscription', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_expire_card_last4_digit', array( $this, 'parse_shortcode' ) );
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

		if ( isset( $merge_tag_data['is_preview'] ) && true === $merge_tag_data['is_preview'] ) {
			return $this->get_dummy_preview();
		}

		$subscription_id = $merge_tag_data['subscription_id'] ?? '';
		$card_data       = $this->get_card_data( $subscription_id );

		if ( ! $card_data || ! isset( $card_data['last4'] ) ) {
			return '';
		}

		return $this->parse_shortcode_output( $card_data['last4'], $attr );
	}

	/**
	 * Show dummy value of the current merge tag.
	 *
	 * @return integer
	 */
	public function get_dummy_preview() {
		return 1234;
	}
}
