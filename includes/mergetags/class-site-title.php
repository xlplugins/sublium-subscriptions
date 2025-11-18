<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class SiteTitle extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'site_title';
		$this->tag_description = __( 'Site Title', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 5;
		$this->group           = __( 'General', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_site_title', array( $this, 'parse_shortcode' ) );
	}

	/**
	 * Parse the merge tag and return its value.
	 *
	 * @param $attr
	 *
	 * @return mixed|string|void
	 */
	public function parse_shortcode( $attr ) {
		$site_title = get_option( 'blogname' );

		if ( ! isset( $site_title ) && empty( $site_title ) ) {
			$site_title = '';
		}

		return $this->parse_shortcode_output( $site_title, $attr );
	}
}
