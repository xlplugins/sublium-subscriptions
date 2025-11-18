<?php

namespace Sublium_WCS\Includes\MergeTags\Abstracts;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\MergeTags;

abstract class ProductDisplay extends MergeTags {
	public $supports_order_table = true;
	public $template             = 'order-table';
	public $products             = array();
	public $order                = null;
	public $products_quantity    = array();
	public $products_price       = array();
	public $title                = '';

	protected function process_product_display() {
		if ( empty( $this->products ) ) {
			return '';
		}

		// For order table layout
		if ( $this->template === 'order-table' ) {
			return $this->generate_order_table();
		}

		return '';
	}

	protected function generate_order_table() {
		ob_start();

		?>
		<table cellspacing="0" cellpadding="6" border="1" style="width: 100%; border-collapse: collapse;">
			<thead>
			<tr>
				<th style="text-align: left; padding: 12px;"><?php echo esc_html( $this->title ); ?></th>
				<th style="text-align: left; padding: 12px;"><?php esc_html_e( 'Quantity', 'sublium-subscriptions-for-woocommerce' ); ?></th>
				<th style="text-align: right; padding: 12px;"><?php esc_html_e( 'Price', 'sublium-subscriptions-for-woocommerce' ); ?></th>
			</tr>
			</thead>
			<tbody>
			<?php
			foreach ( $this->products as $product ) :
				$quantity = isset( $this->products_quantity ) ? $this->products_quantity : 1;
				$price    = isset( $this->products_price ) ? $this->products_price : 0;
				?>
				<tr>
					<td style="text-align: left; padding: 12px;">
						<?php echo esc_html( $product->get_name() ); ?>
					</td>
					<td style="text-align: left; padding: 12px;">
						<?php echo esc_html( $quantity ); ?>
					</td>
					<td style="text-align: right; padding: 12px;">
						<?php echo wp_kses_post( wc_price( $price ) ); ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		return ob_get_clean();
	}

	protected function generate_info_table( $subscription, $attr ) {
		$date_format = $attr['date_format'] ?? 'j F, Y';
		$plan        = $subscription->get_plan();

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
							#<?php echo esc_html( $subscription->get_id() ); ?>
						</a>
					</td>
					<td style="background: #fff; padding: 20px; border: 1px solid #e5e7eb; border-top: none; border-right: none;">
						<?php echo esc_html( date_i18n( $date_format, strtotime( $plan->get_start_date( $date_format ) ) ) ); ?>
					</td>
					<td style="background: #fff; padding: 20px; border: 1px solid #e5e7eb; border-top: none; border-right: none;">
						<?php
						$end_date = $plan->get_end_date( $date_format );
						echo esc_html( $end_date ? $end_date : 'When cancelled' );
						?>
					</td>
					<td style="background: #fff; padding: 20px; border: 1px solid #e5e7eb; border-top: none;">
						<?php
						$amount        = $subscription->get_totals();
						$period_string = $plan->get_subscription_period_strings();
						echo wp_kses_post( wc_price( $amount ) . ' / ' . $period_string );
						?>
					</td>
				</tr>
				</tbody>
			</table>
		</div>
		<?php
		return ob_get_clean();
	}
}
