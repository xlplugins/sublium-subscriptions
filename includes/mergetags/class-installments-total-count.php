<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class InstallmentsTotalCount extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'installments_total_count';
		$this->tag_description = __( 'Total Installments', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 5;
		$this->group           = __( 'Installments', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_installments_total_count', array( $this, 'parse_shortcode' ) );
	}

	public function parse_shortcode( $attr ) {
		$merge_tag_data = MergeTags_Controller::get_instance()->get_merge_tag_data();

		if ( isset( $merge_tag_data['is_preview'] ) && true === $merge_tag_data['is_preview'] ) {
			return $this->get_dummy_preview();
		}

		$subscription_id = $merge_tag_data['subscription_id'] ?? '';
		if ( empty( $subscription_id ) ) {
			return '';
		}

		$subscription       = sublium_get_subscription( $subscription_id );
		$total_installments = '';

		if ( $subscription && $subscription->exists ) {
			$billing_length     = $subscription->get_meta( 'billing_length' );
			$total_installments = ! empty( $billing_length ) ? absint( $billing_length ) : 0;
		}

		return $this->parse_shortcode_output( $total_installments, $attr );
	}

	public function get_dummy_preview() {
		return '12';
	}
}
