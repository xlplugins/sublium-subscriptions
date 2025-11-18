<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class SubscriptionNextPaymentDate extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'subscription_next_payment_date';
		$this->tag_description = __( 'Subscription Next Payment Date', 'sublium-subscriptions-for-woocommerce' );
		$this->support_date    = true;
		$this->priority        = 45;
		$this->group           = __( 'Subscription', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_subscription_next_payment_date', array( $this, 'parse_shortcode' ) );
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

		$parameters           = array();
		$parameters['format'] = isset( $attr['format'] ) ? $attr['format'] : 'Y-m-d';

		if ( isset( $attr['modify'] ) ) {
			$parameters['modify'] = $attr['modify'];
		}

		// Check for preview mode
		if ( isset( $merge_tag_data['is_preview'] ) && true === $merge_tag_data['is_preview'] ) {
			return $this->get_dummy_preview( $parameters );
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
		// Get next payment date
		$next_payment_date = $subscription->get_next_payment_date( null, true );
		$formated_date     = $this->format_datetime( $subscription->get_next_payment_date( null, true ), $parameters );

		$date = ! empty( $formated_date ) ? $formated_date : $next_payment_date;

		return $this->parse_shortcode_output( $date, $attr );
	}

	/**
	 * Show dummy value of the current merge tag.
	 *
	 * @param array $parameters
	 *
	 * @return string
	 */
	public function get_dummy_preview( $parameters = array() ) {
		return $this->format_datetime( current_time( 'Y-m-d' ), $parameters );
	}

	/**
	 * Return mergetag schema
	 *
	 * @return array[]
	 */
	public function get_setting_schema() {
		$date_formats = array_map(
			function ( $data ) {
				return array(
					'value' => $data['format'],
					'label' => gmdate( $data['format'] ),
				);
			},
			$this->date_formats
		);

		return array(
			array(
				'id'          => 'format',
				'type'        => 'select',
				'options'     => $date_formats,
				'label'       => __( 'Select Date Format', 'sublium-subscriptions-for-woocommerce' ),
				'class'       => 'bwfan-input-wrapper',
				'placeholder' => __( 'Select', 'sublium-subscriptions-for-woocommerce' ),
				'required'    => false,
				'description' => '',
			),
			array(
				'id'          => 'modify',
				'label'       => __( 'Modify (Optional)', 'sublium-subscriptions-for-woocommerce' ),
				'type'        => 'text',
				'class'       => '',
				'placeholder' => __( 'e.g. +2 months, -1 day, +6 hours', 'sublium-subscriptions-for-woocommerce' ),
				'required'    => false,
				'toggler'     => array(),
			),
		);
	}
}
