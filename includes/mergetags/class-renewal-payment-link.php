<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class RenewalPaymentLink extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'renewal_payment_link';
		$this->tag_description = __( 'Renewal Payment Link for Order', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 15;
		$this->group           = __( 'Subscription', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_renewal_payment_link', array( $this, 'parse_shortcode' ) );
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

		// Get pending renewal order
		$renewal_order = SubscriptionHelper::get_subscription_pending_renewal_order( $subscription );
		if ( ! $renewal_order ) {
			return '';
		}

		$payment_url = $renewal_order->get_checkout_payment_url();

		return $this->parse_shortcode_output( $payment_url, $attr );
	}

	/**
	 * Show dummy value of the current merge tag.
	 *
	 * @return string
	 */
	public function get_dummy_preview() {
		return get_site_url();
	}
}
