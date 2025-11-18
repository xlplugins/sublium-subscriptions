<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;
use Sublium_WCS\Includes\Helpers\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class SiteLogo extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'site_logo';
		$this->tag_description = __( 'Site Logo', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 7;
		$this->group           = __( 'General', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_site_logo', array( $this, 'parse_shortcode' ) );
	}

	/**
	 * Parse the merge tag and return its value.
	 *
	 * @param $attr
	 *
	 * @return mixed|string|void
	 */
	public function parse_shortcode( $attr ) {
		$block_editor_setting = Data::get_block_editor_settings();
		$site_logo            = '';

		if ( isset( $block_editor_setting['site'] ) || isset( $block_editor_setting['site']['logo'] ) ) {
			$site_logo = $block_editor_setting['site']['logo'];
		}

		return $this->parse_shortcode_output( $site_logo, $attr );
	}
}
