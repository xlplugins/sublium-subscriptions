<?php

namespace Sublium_WCS\Includes\Controller\Plans;

use Sublium_WCS\Includes\Abstracts\Plan;
use Sublium_WCS\Includes\Helpers\Data;
use Sublium_WCS\Includes\Main\Product;

use Sublium_WCS\compatibilities\Compatibility;
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class Subscription extends Plan {
	protected $type = 2;

	public function set_product_data( $product ) {
		parent::set_product_data( $product );

		if ( ! empty( $this->product_plan_map_data ) ) {
			$this->product_plan_map_data['regular_price'] = Compatibility::get_fixed_currency_price( $this->product_plan_map_data['regular_price'] );
			if ( empty( $this->product_plan_map_data['sale_price'] ) ) {
				$this->product_plan_map_data['sale_price'] = $this->product_plan_map_data['regular_price'];
			} else {
				$this->product_plan_map_data['sale_price'] = Compatibility::get_fixed_currency_price( $this->product_plan_map_data['sale_price'] );
			}
		}
	}
	public function get_nice_name() {
		$settings = Data::get_settings();

		return ! empty( $settings['recurring_label'] ) ? $settings['recurring_label'] : __( 'Subscription', 'sublium-subscriptions-for-woocommerce' );
	}

	public function button_text( $product ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		return __( 'Subscriptions', 'sublium-subscriptions-for-woocommerce' );
	}


	public function get_trial_length() {
		return $this->free_trial;
	}


	public function get_plan_schema() {
		$default_schema     = parent::get_default_schema();
		$installment_schema = array(
			array(
				'type'      => 'html',
				'key'       => 'deliver_heading',
				'text'      => "<div class='fk-border-bottom-1 fk-heading-3 fk-pb-8'>" . __( 'Billing Every', 'sublium-subscriptions-for-woocommerce' ) . '</div>',
				'errorType' => 'notice',
			),
			array(
				'type'            => 'number',
				'key'             => 'billing_frequency',
				'label'           => __( 'Frequency', 'sublium-subscriptions-for-woocommerce' ),
				'class'           => 'is-half',
				'min'             => 1,
				'required'        => true,
				'allowDecimal'    => false,
				'showMinMaxError' => true,
			),
			array(
				'type'     => 'select',
				'key'      => 'billing_interval',
				'label'    => __( 'Interval', 'sublium-subscriptions-for-woocommerce' ),
				'options'  => array(
					array(
						'key'   => 1,
						'label' => __( 'Day (s)', 'sublium-subscriptions-for-woocommerce' ),
					),
					array(
						'key'   => 2,
						'label' => __( 'Week (s)', 'sublium-subscriptions-for-woocommerce' ),
					),
					array(
						'key'   => 3,
						'label' => __( 'Month (s)', 'sublium-subscriptions-for-woocommerce' ),
					),
					array(
						'key'   => 4,
						'label' => __( 'Year (s)', 'sublium-subscriptions-for-woocommerce' ),
					),
				),
				'class'    => 'is-half',
				'required' => true,
			),
			array(
				'type'     => 'input',
				'key'      => 'title',
				'label'    => __( 'Plan Name', 'sublium-subscriptions-for-woocommerce' ),
				'tooltip'  => __( 'The plan name appears on the product page.', 'sublium-subscriptions-for-woocommerce' ),
				'required' => true,
			),
		);

		$updated_schema = array();

		foreach ( $default_schema['items'] as $item ) {
			if ( $item['key'] === 'prepaid_wrap' ) {
				continue;
			}
			$updated_schema[] = $item;
		}

		$installment_schema[] = array(
			'type'  => 'accordion',
			'key'   => 'accordion',
			'items' => $updated_schema,
		);

		return $installment_schema;
	}

	public function get_plan_default_value() {
		$default_value = parent::get_plan_default_value();

		return array_merge(
			$default_value,
			array(
				'billing_frequency'      => 1,
				'billing_interval'       => 3,
				'additional_description' => __( 'Enjoy automatic renewals on your schedule. No commitment—modify or cancel anytime.', 'sublium-subscriptions-for-woocommerce' ),
			)
		);
	}
	/**
	 * override the recurring price calculation
	 *
	 * @param [type] $product
	 * @return void
	 */
	public function get_recurring_cart_price( $price, $product ) {
		if ( empty( $this->product_plan_map_data ) ) {
			return parent::get_recurring_cart_price( $price, $product );
		}
		$price = $this->product_plan_map_data['sale_price'];
		if ( empty( $price ) ) {
			$price = $this->product_plan_map_data['regular_price'];
		}
		return apply_filters( 'sublium_wcs_subscription_price', $price, $this, $product );
	}


	public function get_discounted_price_percentage( $product ) {
		try {
			$product_plan_map_data = $this->get_product_plan_map_data( $product );
			if ( empty( $product_plan_map_data ) ) {
				return parent::get_discounted_price_percentage( $product );
			}

			$regular_price = $product_plan_map_data['regular_price'];
			$sale_price    = $product_plan_map_data['sale_price'];
			$difference    = $regular_price - $sale_price;
			$percentage    = $difference / $regular_price * 100;
			$percentage    = \Sublium_WCS\Includes\Helpers\Utility::round( $percentage );
			return $percentage;
		} catch ( \Exception | \Error $e ) {
			return 0;
		}
	}
	/**
	 * Generates HTML for displaying discounted prices
	 *
	 * @param \WC_Product $product The product
	 *
	 * @return string HTML for discounted price display
	 * @since 1.0.0
	 */
	public function get_discounted_price_html( $product ) {

		if ( empty( $this->product_plan_map_data ) ) {
			return parent::get_discounted_price_html( $product );
		}
		$rg_price = $this->product_plan_map_data['regular_price'];
		$price    = $this->product_plan_map_data['sale_price'];
		if ( empty( $price ) ) {
			$price = $rg_price;
		}

		$rg_price = Product::get_instance()->get_price_based_on_tax( $rg_price, $product );
		$rg_price = apply_filters( 'sublium_wcs_plan_regular_price', $rg_price, $product, $this );
		$price    = Product::get_instance()->get_price_based_on_tax( $price, $product );

		ob_start();
		if ( ! ( $rg_price > $price && $price > 0 ) ) {
			echo '<span class="sublium-price">' . wp_kses_post( wc_price( $price ) ) . ' </span>';
		} else {
			?>
			<span class="sublium-price"><del><?php echo wp_kses_post( wc_price( $rg_price ) ); ?></del>
				<ins><?php echo wp_kses_post( wc_price( $price ) ); ?></ins>
			</span>
			<?php
		}

		return ob_get_clean();
	}
}
