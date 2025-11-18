<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UserFirstName extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'subscriber_first_name';
		$this->tag_description = __( 'Subscriber First Name', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 20;
		$this->group           = __( 'Subscriber', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_subscriber_first_name', array( $this, 'parse_shortcode' ) );
	}

	public function parse_shortcode( $attr ) {
		$merge_tag_data = MergeTags_Controller::get_instance()->get_merge_tag_data();

		if ( isset( $merge_tag_data['is_preview'] ) && true === $merge_tag_data['is_preview'] ) {
			return $this->get_dummy_preview();
		}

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
			return $this->parse_shortcode_output( '', $attr );
		}

		$user_data = get_userdata( $user_id );
		if ( ! $user_data ) {
			return $this->parse_shortcode_output( '', $attr );
		}

		$first_name = $user_data->first_name;
		if ( empty( $first_name ) ) {
			$first_name = '';
		}

		return $this->parse_shortcode_output( $first_name, $attr );
	}

	public function get_dummy_preview() {
		return 'John';
	}
}
