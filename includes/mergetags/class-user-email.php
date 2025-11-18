<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class UserEmail extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'subscriber_email';
		$this->tag_description = __( 'Subscriber email', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 10;
		$this->group           = __( 'Subscriber', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_subscriber_email', array( $this, 'parse_shortcode' ) );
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
		if ( ! empty( $subscription_id ) ) {
			$subscription = $this->get_subscription_object( $subscription_id );
			if ( ! $subscription ) {
				return '';
			}

			$user_id = $subscription->get_user_id();
		} else {
			$user_id = $merge_tag_data['user_id'] ?? '';
		}

		if ( empty( $user_id ) ) {
			return '';
		}

		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return '';
		}

		return $this->parse_shortcode_output( $user->user_email ?? '', $attr );
	}

	/**
	 * Show dummy value of the current merge tag.
	 *
	 * @return string
	 */
	public function get_dummy_preview() {
		return 'customer@example.com';
	}
}
