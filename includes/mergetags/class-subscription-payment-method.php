<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class SubscriptionPaymentMethod extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'subscription_payment_method';
		$this->tag_description = __( 'Subscription Payment Method', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 15;
		$this->group           = __( 'Subscription', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_subscription_payment_method', array( $this, 'parse_shortcode' ) );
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

		// Get subscription ID and object
		$subscription_id = $merge_tag_data['subscription_id'] ?? '';
		$subscription    = $this->get_subscription_object( $subscription_id );

		if ( ! $subscription ) {
			return '';
		}

		// Get parent order ID
		$parent_order_id = $subscription->get_parent_order_id();
		if ( empty( $parent_order_id ) ) {
			return '';
		}

		// Get payment method data using helper
		$payment_method_data = SubscriptionHelper::get_payment_method( $subscription );

		// Get payment method string
		$payment_method = $payment_method_data['payment_method_string'] ?? '';

		return $this->parse_shortcode_output( $payment_method, $attr );
	}

	/**
	 * Show dummy value of the current merge tag.
	 *
	 * @return string
	 */
	public function get_dummy_preview() {
		return __( 'Visa card ending with 4242', 'sublium-subscriptions-for-woocommerce' );
	}
}
