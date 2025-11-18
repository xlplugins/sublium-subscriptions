<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class MyAccountCustomerURL extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'sublium_my_account_url';
		$this->tag_description = __( 'Sublium My Account URL', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 5;
		$this->group           = __( 'Subscriber', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_sublium_my_account_url', array( $this, 'parse_shortcode' ) );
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

		// Get My Account URL and append the sublium endpoint
		$my_account_url = wc_get_page_permalink( 'myaccount' );
		$sublium_url    = wc_get_endpoint_url( 'sublium-subscriptions-for-woocommerce', '', $my_account_url );

		return $this->parse_shortcode_output( $sublium_url, $attr );
	}

	/**
	 * Show dummy value of the current merge tag.
	 *
	 * @return string
	 */
	public function get_dummy_preview() {
		return home_url( '/my-account/sublium/' );
	}
}
