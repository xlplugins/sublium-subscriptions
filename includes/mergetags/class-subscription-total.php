<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class SubscriptionTotal extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'subscription_total';
		$this->tag_description = __( 'Subscription Total', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 30;
		$this->group           = __( 'Subscription', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_subscription_total', array( $this, 'parse_shortcode' ) );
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
			return $this->get_dummy_preview( $attr );
		}

		// Get subscription ID
		$subscription_id = $merge_tag_data['subscription_id'] ?? '';

		if ( empty( $subscription_id ) ) {
			return '';
		}

		// Get subscription
		$subscription = $this->get_subscription_object( $subscription_id );

		if ( ! $subscription ) {
			return '';
		}

		$formatting = $this->get_formatting_for_wc_price( $attr, $subscription );
		$total      = $this->get_formatted_price_wc( $subscription->get_totals(), $formatting['raw'], $formatting['currency'] );

		return $this->parse_shortcode_output( $total, $attr );
	}

	/**
	 * Show dummy value of the current merge tag.
	 *
	 * @param array $attr
	 *
	 * @return string
	 */
	public function get_dummy_preview( $attr = array() ) {
		$formatting = $this->get_formatting_for_wc_price( $attr, '' );

		return $this->get_formatted_price_wc( 255, $formatting['raw'], $formatting['currency'] );
	}

	/**
	 * Return mergetag schema
	 *
	 * @return array[]
	 */
	public function get_setting_schema() {
		return array(
			array(
				'id'          => 'format',
				'type'        => 'select',
				'options'     => array(
					array(
						'value' => 'raw',
						'label' => __( 'Raw', 'sublium-subscriptions-for-woocommerce' ),
					),
					array(
						'value' => 'formatted',
						'label' => __( 'Formatted', 'sublium-subscriptions-for-woocommerce' ),
					),
					array(
						'value' => 'formatted-currency',
						'label' => __( 'Formatted with currency', 'sublium-subscriptions-for-woocommerce' ),
					),
				),
				'label'       => __( 'Display', 'sublium-subscriptions-for-woocommerce' ),
				'class'       => 'fkwcs-input-wrapper',
				'placeholder' => __( 'Raw', 'sublium-subscriptions-for-woocommerce' ),
				'required'    => false,
				'description' => '',
			),
		);
	}
}
