<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;
use Sublium_WCS\Includes\Helpers\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class MailFooter extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'mail_footer';
		$this->tag_description = __( 'Mail Footer', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 7;
		$this->group           = __( 'General', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_mail_footer', array( $this, 'parse_shortcode' ) );
	}

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Parse the merge tag and return its value.
	 *
	 * @param $attr
	 *
	 * @return mixed|string|void
	 */
	public function parse_shortcode( $attr ) {

		$block_editor_settings = Data::get_block_editor_settings();
		$footer_text           = '';

		if ( isset( $block_editor_settings['site'] ) && ! empty( $block_editor_settings['site']['footer'] ) ) {
			$footer_text = MergeTags_Controller::decode_merge_tags( $block_editor_settings['site']['footer'] );
		}

		return $this->parse_shortcode_output( $footer_text, $attr );
	}
}
