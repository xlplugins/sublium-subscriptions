<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;
use Sublium_WCS\Includes\Main\Plans;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class SubscriptionTrialEndDate extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'subscription_trial_end_date';
		$this->tag_description = __( 'Subscription Trial End Date', 'sublium-subscriptions-for-woocommerce' );
		$this->support_date    = true;
		$this->priority        = 100;
		$this->group           = __( 'Subscription', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_subscription_trial_end_date', array( $this, 'parse_shortcode' ) );
	}

	public function parse_shortcode( $attr ) {
		$parameters           = array();
		$parameters['format'] = isset( $attr['format'] ) ? $attr['format'] : 'Y-m-d';

		if ( isset( $attr['modify'] ) ) {
			$parameters['modify'] = $attr['modify'];
		}

		$merge_tag_data = MergeTags_Controller::get_instance()->get_merge_tag_data();

		if ( isset( $merge_tag_data['is_preview'] ) && true === $merge_tag_data['is_preview'] ) {
			return $this->get_dummy_preview( $parameters );
		}

		$subscription_id = $merge_tag_data['subscription_id'] ?? '';
		if ( empty( $subscription_id ) ) {
			return '';
		}

		$subscription = $this->get_subscription_object( $subscription_id );
		if ( ! $subscription ) {
			return $this->parse_shortcode_output( '', $attr );
		}

		// Get plan ID from subscription and fetch plan
		$plan_id = $subscription->get_plan_id();
		if ( ! $plan_id ) {
			return $this->parse_shortcode_output( '', $attr );
		}

		$plan = Plans::get_plan_by_id( $plan_id );  // Initialize the plan object

		if ( ! $plan ) {
			return $this->parse_shortcode_output( '', $attr );
		}

		$trial_end = $plan->get_trial_end();
		$date      = $this->format_datetime( $trial_end, $parameters );

		return $this->parse_shortcode_output( $date, $attr );
	}

	public function get_dummy_preview( $parameters = array() ) {
		return $this->format_datetime( current_time( 'Y-m-d' ), $parameters );
	}

	public function get_setting_schema() {
		$formats      = $this->date_formats;
		$date_formats = array();
		foreach ( $formats as $data ) {
			if ( isset( $data['format'] ) ) {
				$date_time      = gmdate( $data['format'] );
				$date_formats[] = array(
					'value' => $data['format'],
					'label' => $date_time,
				);
			}
		}

		return array(
			array(
				'id'          => 'format',
				'type'        => 'select',
				'options'     => $date_formats,
				'label'       => __( 'Select Date Format', 'sublium-subscriptions-for-woocommerce' ),
				'class'       => 'fkwcs-input-wrapper',
				'placeholder' => 'Select',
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
