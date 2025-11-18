<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Abstracts\MergeTags;
use Sublium_WCS\Includes\MergeTags\Abstracts\ProductDisplay;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class SubscriptionInfo extends ProductDisplay {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'subscription_info';
		$this->tag_description = __( 'Subscription Information', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 35;
		$this->group           = __( 'Subscription', 'sublium-subscriptions-for-woocommerce' );
		$this->support_date    = true;

		add_shortcode( 'sublium_wcs_subscription_info', array( $this, 'parse_shortcode' ) );
	}

	public function parse_shortcode( $attr ) {
		$merge_tag_data = MergeTags_Controller::get_instance()->get_merge_tag_data();

		// Check for preview mode
		if ( isset( $merge_tag_data['is_preview'] ) && true === $merge_tag_data['is_preview'] ) {
			return $this->generate_dummy_info_table( $attr );
		}

		$subscription_id = $merge_tag_data['subscription_id'] ?? '';
		if ( empty( $subscription_id ) ) {
			return '';
		}

		$subscription = $this->get_subscription_object( $subscription_id );
		if ( ! $subscription ) {
			return '';
		}

		$output = $this->generate_info_table( $subscription, $attr );

		return $this->parse_shortcode_output( $output, $attr );
	}

	protected function generate_dummy_info_table( $attr ) {
		$date_format = $attr['date_format'] ?? 'j F, Y';

		ob_start();
		?>
		<div style="font-family: system-ui, -apple-system, sans-serif; padding: 20px;">
			<h2 style="font-size: 32px; margin: 0 0 40px 0; color: #111827;">
				<?php esc_html_e( 'Subscription information', 'sublium-subscriptions-for-woocommerce' ); ?>
			</h2>

			<table style="width: 100%; border-collapse: separate; border-spacing: 0; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
				<thead>
				<tr>
					<th style="background: #fff; text-align: left; padding: 20px; border: 1px solid #e5e7eb; border-right: none; font-weight: 500; color: #6B7280; width: 15%;">
						<?php esc_html_e( 'ID', 'sublium-subscriptions-for-woocommerce' ); ?>
					</th>
					<th style="background: #fff; text-align: left; padding: 20px; border: 1px solid #e5e7eb; border-right: none; font-weight: 500; color: #6B7280; width: 25%;">
						<?php esc_html_e( 'Start date', 'sublium-subscriptions-for-woocommerce' ); ?>
					</th>
					<th style="background: #fff; text-align: left; padding: 20px; border: 1px solid #e5e7eb; border-right: none; font-weight: 500; color: #6B7280; width: 25%;">
						<?php esc_html_e( 'End date', 'sublium-subscriptions-for-woocommerce' ); ?>
					</th>
					<th style="background: #fff; text-align: left; padding: 20px; border: 1px solid #e5e7eb; font-weight: 500; color: #6B7280;">
						<?php esc_html_e( 'Recurring total', 'sublium-subscriptions-for-woocommerce' ); ?>
					</th>
				</tr>
				</thead>
				<tbody>
				<tr>
					<td style="background: #fff; padding: 20px; border: 1px solid #e5e7eb; border-top: none; border-right: none;">
						<a href="#" style="color: #3B82F6; text-decoration: none;">
							#12345
						</a>
					</td>
					<td style="background: #fff; padding: 20px; border: 1px solid #e5e7eb; border-top: none; border-right: none;">
						<?php echo esc_html( date_i18n( $date_format, time() - ( 30 * 24 * 60 * 60 ) ) ); ?>
					</td>
					<td style="background: #fff; padding: 20px; border: 1px solid #e5e7eb; border-top: none; border-right: none;">
						<?php echo esc_html( date_i18n( $date_format, time() + ( 365 * 24 * 60 * 60 ) ) ); ?>
					</td>
					<td style="background: #fff; padding: 20px; border: 1px solid #e5e7eb; border-top: none;">
						<?php echo wp_kses_post( wc_price( 29.99 ) . ' / ' . __( 'month', 'sublium-subscriptions-for-woocommerce' ) ); ?>
					</td>
				</tr>
				</tbody>
			</table>
		</div>
		<?php
		return ob_get_clean();
	}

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
				'id'          => 'date_format',
				'type'        => 'select',
				'options'     => $date_formats,
				'label'       => __( 'Date Format', 'sublium-subscriptions-for-woocommerce' ),
				'class'       => 'bwfan-input-wrapper',
				'placeholder' => __( 'Select', 'sublium-subscriptions-for-woocommerce' ),
				'required'    => false,
				'description' => '',
			),
		);
	}
}
