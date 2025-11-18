<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class SiteUrl extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'site_url';
		$this->tag_description = __( 'Website URL', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 5;
		$this->group           = __( 'General', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_site_url', array( $this, 'parse_shortcode' ) );
	}

	/**
	 * Parse the merge tag and return its value.
	 *
	 * @param $attr
	 *
	 * @return mixed|string|void
	 */
	public function parse_shortcode( $attr ) {

		$site_url = get_site_url();
		$site_url = untrailingslashit( $site_url ); // Remove trailing slash if exists

		return $this->parse_shortcode_output( $site_url, $attr );
	}
}
