<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class SubscriptionStatus extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'subscription_status';
		$this->tag_description = __( 'Subscription Status', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 25;
		$this->group           = __( 'Subscription', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_subscription_status', array( $this, 'parse_shortcode' ) );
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

		// Get subscription ID
		$subscription_id = $merge_tag_data['subscription_id'] ?? '';

		if ( empty( $subscription_id ) ) {
			return '';
		}

		// Get subscription
		$subscription = $this->get_subscription_object( $subscription_id );

		if ( ! $subscription ) {
			return '';
		}

		$subscription_status = $subscription->get_subscription_status_display();

		return $this->parse_shortcode_output( $subscription_status, $attr );
	}

	/**
	 * Show dummy value of the current merge tag.
	 *
	 * @return string
	 */
	public function get_dummy_preview() {
		return __( 'Active', 'sublium-subscriptions-for-woocommerce' );
	}
}
