<?php

namespace Sublium_WCS\Includes\MergeTags;

use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\MergeTags\Abstracts\ProductDisplay;
use Sublium_WCS\Includes\Controller\MergeTags as MergeTags_Controller;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class SubscriptionItem extends ProductDisplay {
	use Instance;

	public function __construct() {
		$this->tag_name        = 'subscription_item';
		$this->tag_description = __( 'Subscription Item Details', 'sublium-subscriptions-for-woocommerce' );
		$this->priority        = 80;
		$this->group           = __( 'Subscription', 'sublium-subscriptions-for-woocommerce' );
		$this->support_format  = true;

		add_shortcode( 'sublium_wcs_subscription_item', array( $this, 'parse_shortcode' ) );
	}

	public function parse_shortcode( $attr ) {
		$merge_tag_data = MergeTags_Controller::get_instance()->get_merge_tag_data();

		// Check for preview mode
		if ( isset( $merge_tag_data['is_preview'] ) && true === $merge_tag_data['is_preview'] ) {
			return $this->generate_dummy_table();
		}

		$subscription_id = $merge_tag_data['subscription_id'] ?? '';
		if ( empty( $subscription_id ) ) {
			return '';
		}

		$subscription = $this->get_subscription_object( $subscription_id );

		// Set order data in parent class
		$this->set_subscription_data( $subscription );
		// Process the display
		$output = $this->process_product_display();

		return $this->parse_shortcode_output( $output, $attr );
	}

	protected function set_subscription_data( $subscription ) {
		if ( ! $subscription ) {
			return;
		}

		$this->title = __( 'Subscription', 'sublium-subscriptions-for-woocommerce' );
		$this->order = $subscription;
		$items       = $subscription->get_subscription_items();

		if ( empty( $items ) ) {
			return;
		}

		foreach ( $items as $item ) {

			$item_data = $item['item_data'];
			// Get product from product_id
			$product = wc_get_product( $item_data['product_id'] );
			if ( ! $product ) {
				continue;
			}

			$this->products[]        = $product;
			$this->products_quantity = $item_data['quantity'];

			// Get price from item data
			$tax_display = get_option( 'woocommerce_tax_display_cart' );
			$line_total  = ( $tax_display === 'excl' ) ? $item_data['subtotal'] : $item_data['total'];

			$this->products_price = $line_total;

		}
	}

	/**
	 * Generate dummy data table for preview mode
	 *
	 * @return string
	 */
	protected function generate_dummy_table() {
		ob_start();
		?>
		<table cellspacing="0" cellpadding="6" border="1" style="width: 100%; border-collapse: collapse;">
			<thead>
			<tr>
				<th style="text-align: left; padding: 12px;"><?php esc_html_e( 'Subscription', 'sublium-subscriptions-for-woocommerce' ); ?></th>
				<th style="text-align: left; padding: 12px;"><?php esc_html_e( 'Quantity', 'sublium-subscriptions-for-woocommerce' ); ?></th>
				<th style="text-align: right; padding: 12px;"><?php esc_html_e( 'Price', 'sublium-subscriptions-for-woocommerce' ); ?></th>
			</tr>
			</thead>
			<tbody>
			<tr>
				<td style="text-align: left; padding: 12px;">
					<?php esc_html_e( 'Premium Subscription Plan', 'sublium-subscriptions-for-woocommerce' ); ?>
				</td>
				<td style="text-align: left; padding: 12px;">
					2
				</td>
				<td style="text-align: right; padding: 12px;">
					<?php echo wp_kses_post( wc_price( 29.99 ) ); ?>
				</td>
			</tr>
			<tr>
				<td style="text-align: left; padding: 12px;">
					<?php esc_html_e( 'Add-on Service', 'sublium-subscriptions-for-woocommerce' ); ?>
				</td>
				<td style="text-align: left; padding: 12px;">
					1
				</td>
				<td style="text-align: right; padding: 12px;">
					<?php echo wp_kses_post( wc_price( 9.99 ) ); ?>
				</td>
			</tr>
			</tbody>
		</table>
		<?php
		return ob_get_clean();
	}
}
