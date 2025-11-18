<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class OrderDate extends MergeTags {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'order_date';
		$this->tag_description = __( 'Order Date', 'sublium-subscriptions-for-woocommerce' );
		$this->support_date    = true;
		$this->priority        = 4;
		$this->group           = __( 'Order', 'sublium-subscriptions-for-woocommerce' );

		add_shortcode( 'sublium_wcs_order_date', array( $this, 'parse_shortcode' ) );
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

		$order_id = $merge_tag_data['order_id'] ?? '';
		if ( empty( $order_id ) ) {
			return '';
		}

		$order              = $this->get_order_object( $order_id );
		$order_created_date = '';

		if ( $order ) {
			$order_created_date = $order->get_date_created();
		}

		$date = $this->format_datetime( $order_created_date, $parameters );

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
				'placeholder' => 'e.g. +2 months, -1 day, +6 hours',
				'required'    => false,
				'toggler'     => array(),
			),
		);
	}
}
