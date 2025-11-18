<?php

namespace Sublium_WCS\Includes\Controller\Plans;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\Plan;
use Sublium_WCS\Includes\Helpers\Data;
use WC_Product;

class SubscribeAndSave extends Plan {
	protected $type                = 1;
	protected $discount_percentage = 0;
	protected $minimum_duration    = 1; // Minimum number of billing cycles
	protected $is_discounted       = null;


	public function set_product_data( $product ) {
		if ( absint( $this->get_plan_data()['object_type'] ) === 2 ) {
			return;
		}
		parent::set_product_data( $product );
		if ( ! empty( $this->product_plan_map_data ) ) {
			$this->offer              = $this->product_plan_map_data;
			$this->plan_data['offer'] = $this->offer;
		}
	}
	/**
	 * Retrieves the user-friendly name of the plan from settings or defaults.
	 *
	 * @return string
	 */
	public function get_nice_name() {
		$settings = Data::get_settings();

		return ! empty( $settings['subscribe_and_save_label'] ) ? $settings['subscribe_and_save_label'] : __( 'Subscribe & Save', 'sublium-subscriptions-for-woocommerce' );
	}

	/**
	 * Populates plan properties from input data.
	 * Overrides parent method to handle SubscribeAndSave-specific fields.
	 *
	 * @param array $plan_data Associative array of plan configuration data.
	 *
	 * @return void
	 */
	protected function populate( $plan_data = array() ) {
		parent::populate( $plan_data );

		if ( ! empty( $plan_data ) ) {
			$this->discount_percentage = $plan_data['discount_percentage'] ?? 0;
			$this->minimum_duration    = $plan_data['minimum_duration'] ?? 1;
		}
	}

	/**
	 * Generates formatted price string including savings and delivery terms.
	 *
	 * @param WC_Product $product WooCommerce product object.
	 * @param string     $price Optional base price (defaults to product's price).
	 * @param int        $qty Quantity of items.
	 *
	 * @return string Formatted price HTML.
	 */
	public function get_price_string( $product, $price = '', $qty = 1 ) {
		$price          = $this->get_recurring_cart_price( $product->get_price(), $product );
		$price          = $price * $qty;
		$original_price = $product->get_price() * $qty;
		$savings        = $original_price - $price;

		// translators: %1$s: price, %2$s: subscription period strings, %3$s: savings.
		$price_string = sprintf( __( '%1$s %2$s (Save %3$s)', 'sublium-subscriptions-for-woocommerce' ), wc_price( $price ), $this->get_subscription_period_strings(), wc_price( $savings ) );

		if ( $this->minimum_duration > 1 ) {
			// translators: %d: minimum duration.
			$price_string .= sprintf( __( ' with %d-delivery minimum', 'sublium-subscriptions-for-woocommerce' ), $this->minimum_duration );
		}

		return $price_string;
	}

	/**
	 * Appends discount information to the price HTML.
	 *
	 * @param WC_Product $product WooCommerce product object.
	 * @param int        $qty Quantity of items.
	 *
	 * @return string Enhanced price HTML.
	 */
	public function price_breakup( $product, $qty = 1 ) {
		$html = parent::price_breakup( $product, $qty );
		if ( $this->discount_percentage > 0 ) {
			// translators: %d: discount percentage.
			$html .= sprintf( '<div class="sublium-subscribe-save-discount">%s</div>', sprintf( __( 'Save %d%% on every delivery', 'sublium-subscriptions-for-woocommerce' ), $this->discount_percentage ) );
		}

		return $html;
	}

	/**
	 * Defines the configuration schema for SubscribeAndSave plans.
	 * Merges parent schema with custom fields.
	 *
	 * @return array Structured schema array for UI rendering.
	 */
	public function get_plan_schema() {
		$default_schema            = parent::get_plan_schema();
		$subscribe_and_save_schema = array(
			array(
				'type'      => 'html',
				'key'       => 'deliver_heading',
				'text'      => "<div class='fk-border-bottom-1 fk-heading-3 fk-pb-8'>" . __( 'Deliver Every', 'sublium-subscriptions-for-woocommerce' ) . '</div>',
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

		$disocunt_schema = array(
			'key'    => 'price',
			'label'  => __( 'Discount', 'sublium-subscriptions-for-woocommerce' ),
			'fields' => array(
				array(
					'type'    => 'select',
					'key'     => 'discount_type',
					'label'   => __( 'Discount Type', 'sublium-subscriptions-for-woocommerce' ),
					'options' => array(
						array(
							'key'   => 'percentage',
							'label' => __( 'Percentage', 'sublium-subscriptions-for-woocommerce' ),
						),
						array(
							'key'   => 'fixed_amount',
							'label' => __( 'Fixed', 'sublium-subscriptions-for-woocommerce' ),
						),
					),
					'tooltip' => __( 'Additional discount on final price.', 'sublium-subscriptions-for-woocommerce' ),
					'class'   => 'is-half',
				),
				array(
					'type'    => 'number',
					'key'     => 'discount_value',
					'label'   => __( 'Amount', 'sublium-subscriptions-for-woocommerce' ),
					'prefix'  => function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '$',
					'toggler' => array(
						array(
							'key'   => 'discount_type',
							'value' => array(
								'fixed_amount',
							),
						),
					),
					'class'   => 'is-half',
					'min'     => 0.01,
				),
				array(
					'type'    => 'number',
					'key'     => 'discount_value',
					'label'   => __( 'Value', 'sublium-subscriptions-for-woocommerce' ),
					'suffix'  => '%',
					'toggler' => array(
						array(
							'key'   => 'discount_type',
							'value' => array(
								'percentage',
							),
						),
					),
					'class'   => 'is-half',
					'min'     => 0.01,
					'max'     => 100,
				),
			),
		);

		$updated_schema = array( $disocunt_schema );
		foreach ( $default_schema[0]['items'] as $key => $item ) {
			$updated_schema[] = $item;
		}

		$subscribe_and_save_schema[] = array(
			'type'  => 'accordion',
			'key'   => 'accordion',
			'items' => $updated_schema,
		);

		return $subscribe_and_save_schema;
	}

	/**
	 * Provides default values for plan configuration.
	 * Extends parent defaults with billing frequency/interval.
	 *
	 * @return array Default configuration values.
	 */
	public function get_plan_default_value() {
		$default_value = parent::get_plan_default_value();

		return array_merge(
			$default_value,
			array(
				'billing_frequency'      => 1,
				'billing_interval'       => 3,
				'additional_description' => __( 'Products are automatically delivered on your schedule. No obligation, modify or cancel your subscription anytime.', 'sublium-subscriptions-for-woocommerce' ),
			)
		);
	}
}
