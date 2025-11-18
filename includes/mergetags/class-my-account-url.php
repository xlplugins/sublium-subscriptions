<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class MyAccountURL extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'my_account_url';
		$this->tag_description = __( 'My Account URL', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 5;
		$this->group           = __( 'General', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_my_account_url', array( $this, 'parse_shortcode' ) );
	}

	/**
	 * Parse the merge tag and return its value.
	 *
	 * @param $attr
	 *
	 * @return mixed|string|void
	 */
	public function parse_shortcode( $attr ) {
		// Get My Account URL
		$my_account_url = wc_get_page_permalink( 'myaccount' );

		return $this->parse_shortcode_output( $my_account_url, $attr );
	}
}
