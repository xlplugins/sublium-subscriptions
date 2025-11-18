<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;
use Sublium_WCS\Includes\Main\Plans;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class SubscriptionPlan extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'subscription_plan';
		$this->tag_description = __( 'Subscription Plan', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 5;
		$this->group           = __( 'Subscription', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_subscription_plan', array( $this, 'parse_shortcode' ) );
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

		// Get plan ID from subscription
		$plan_id = $subscription->get_plan_id();

		if ( empty( $plan_id ) ) {
			return '';
		}

		// Get plan object using Plans controller
		$plan = Plans::get_plan_by_id( $plan_id );

		if ( ! $plan ) {
			return '';
		}

		// Get plan title
		$plan_title = $plan->get_title();

		return $this->parse_shortcode_output( $plan_title, $attr );
	}

	/**
	 * Show dummy value of the current merge tag.
	 *
	 * @return string
	 */
	public function get_dummy_preview() {
		return 'Premium Monthly Plan';
	}
}
