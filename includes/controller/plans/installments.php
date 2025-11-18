<?php

namespace Sublium_WCS\Includes\Controller\Plans;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\Plan;
use Sublium_WCS\Includes\Helpers\Data;
use Sublium_WCS\Includes\Helpers\Dates;
use Sublium_WCS\Includes\Helpers\Discount;
use Sublium_WCS\Includes\Helpers\Utility;
use Sublium_WCS\Includes\Main\Product;
use WC_Product;

/**
 * Handles installment payment plans with downpayment support
 */
class Installments extends Plan {
	/** @var int Plan type identifier */
	protected $type = 3;

	/** @var array Downpayment configuration */
	protected $downpayment = array();

	/** @var bool Whether downpayment is supported */
	protected $downpayment_support = true;

	/** @var int Billing frequency (always 1 for installments) */
	protected $billing_frequency = 1;

	public function set_product_data( $product ) {
		parent::set_product_data( $product );
		if ( empty( $this->product_plan_map_data ) ) {
			return;
		}

		if ( ! empty( $this->product_plan_map_data['downpayment'] ) ) {
			$this->data['downpayment']      = $this->product_plan_map_data['downpayment'];
			$this->data['downpayment_type'] = 'fixed';
		}

		if ( ! empty( $this->product_plan_map_data['no_of_days'] ) ) {
			$this->data['no_of_days'] = $this->product_plan_map_data['no_of_days'];
		}
		if ( ! empty( $this->product_plan_map_data['per_installment'] ) ) {
			$this->data['per_installment'] = $this->product_plan_map_data['per_installment'];
		}
	}

	/**
	 * Calculate total price from price_per_installment if set, otherwise return base price
	 *
	 * @param float $base_price Base price to use if price_per_installment is not set
	 *
	 * @return float Total price calculated from installment or base price
	 */
	private function get_total_price_from_installment( $base_price ) {
		if ( isset( $this->data['per_installment'] ) ) {
			return floatval( $this->data['per_installment'] ) * $this->get_billing_length();
		}
		return $base_price;
	}

	/**
	 * Gets the fixed billing frequency for installments
	 *
	 * @return int Always returns 1 for installment plans
	 */
	public function get_billing_frequency() {
		return 1;
	}

	/**
	 * Retrieves the user-friendly plan name from settings or defaults
	 *
	 * @return string Localized plan label
	 */
	public function get_nice_name() {
		$settings = Data::get_settings();

		return ! empty( $settings['installments_label'] ) ? $settings['installments_label'] : __( 'Installments', 'sublium-subscriptions-for-woocommerce' );
	}

	/**
	 * Gets structured downpayment configuration
	 *
	 * @return array {
	 * @type string $type Payment type (fixed/percentage)
	 * @type float $amount Downpayment value
	 * @type string $period Billing period
	 * @type int $no_of_days Days until next payment
	 * } or empty array if no downpayment
	 */
	public function get_downpayment() {
		$data = array();

		$downpayment_value = $this->data['downpayment'] ?? 0;
		if ( ! empty( $downpayment_value ) ) {
			$data = array(
				'type'       => 'fixed',
				'amount'     => $downpayment_value,
				'period'     => 'day',
				'no_of_days' => isset( $this->data['no_of_days'] ) ? $this->data['no_of_days'] : 0,
			);
		}

		return $data;
	}
	/**
	 * Calculates next payment date considering downpayment periods
	 *
	 * @param string $format Date format (default: 'Y-m-d H:i:s')
	 * @param string $from_date Base date for calculation
	 * @param bool   $is_utc Whether $from_date is UTC
	 *
	 * @return string Formatted date string
	 */
	public function get_next_payment_date( $format = 'Y-m-d H:i:s', $from_date = '', $is_utc = false ) {
		if ( $this->subscription_id > 0 ) {
			return Dates::utc_to_system( $from_date, $format, $is_utc );
		}

		$from_date = empty( $from_date ) ? ( $is_utc ? Dates::get_current_utc_date( $format ) : Dates::get_current_system_date( $format ) ) : $from_date;

		$trial_days = $this->get_free_trial();
		$data       = $this->get_downpayment();
		if ( ! empty( $data ) && ( $data['no_of_days'] ?? 0 ) > 0 ) {
			$trial_days = $data['no_of_days'];
		}

		return Dates::get_next_payment_date( $this->get_billing_frequency(), $this->get_billing_interval_string(), $trial_days, $from_date, $format, $is_utc );
	}

	public function calculate_initial_price( $price, $product ) {
		$price = $this->get_total_price_from_installment( $price );

		$down_payment_price = $this->calculate_downpayment_amount( $price, $product );
		return $down_payment_price > 0 ? $down_payment_price : parent::calculate_initial_price( $price, $product );
	}

	/**
	 * Calculates recurring price after applying discounts and downpayment
	 *
	 * @param float      $price Original product price
	 * @param WC_Product $product Product object
	 *
	 * @return float Rounded installment amount
	 */
	public function get_recurring_cart_price( $price, $product ) {
		if ( $price <= 0 ) {
			$this->billing_length = 1;
			return 0;
		}
		$price            = $this->get_total_price_from_installment( $price );
		$remaining_amount = $price / $this->get_billing_length();
		return Utility::round( $remaining_amount );
	}

	/**
	 * Generates HTML price breakdown for installments
	 *
	 * @param WC_Product $product Product object
	 * @param int        $qty Quantity
	 *
	 * @return string HTML price display
	 */
	public function price_breakup( $product, $qty = 1 ) {
		$price                     = $this->get_total_price_from_installment( $product->get_price() );
		$product                   = wc_get_product( $product->get_id() );
		$installment_count         = $this->get_billing_length();
		$downpayment_amount        = Discount::calculate_downpayment( $this, $price );
		$remaining_per_installment = ( $price ) / $installment_count;
		$html                      = '<div class="sublium-installment-price">';
		if ( Utility::round( $downpayment_amount ) ) {
			// translators: %s: downpayment amount.
			$html .= '<span class="sublium-downpayment">' . sprintf( __( 'Down payment: %s', 'sublium-subscriptions-for-woocommerce' ), wc_price( $downpayment_amount ) ) . '</span>';
			// translators: %1$s: remaining per installment, %2$d: installment count, %3$s: billing interval string.
			$html .= '<br><span class="sublium-installment-details">' . sprintf( __( 'Then %1$s x %2$d %3$s payments', 'sublium-subscriptions-for-woocommerce' ), wc_price( $remaining_per_installment ), $installment_count, $this->get_billing_interval_string() ) . '</span>';
		} else {
			// translators: %1$s: remaining per installment, %2$d: installment count, %3$s: billing interval string.
			$html .= '<span class="sublium-installment-details">' . sprintf( __( '%1$s x %2$d %3$s payments', 'sublium-subscriptions-for-woocommerce' ), wc_price( $remaining_per_installment ), $installment_count, $this->get_billing_interval_string() ) . '</span>';
		}
		$html .= '</div>';
		return $html;
	}

	/**
	 * Defines configuration schema for installment plans
	 *
	 * @return array Structured schema array for UI rendering
	 */
	public function get_plan_schema() {
		$default_schema     = parent::get_default_schema();
		$installment_schema = array(
			array(
				'type'      => 'html',
				'key'       => 'deliver_heading',
				'text'      => "<div class='fk-border-bottom-1 fk-heading-3 fk-pb-8'>" . __( 'Billing', 'sublium-subscriptions-for-woocommerce' ) . '</div>',
				'errorType' => 'notice',
			),
			array(
				'type'            => 'number',
				'key'             => 'billing_length',
				'label'           => __( 'Installment Count', 'sublium-subscriptions-for-woocommerce' ),
				'class'           => 'is-half',
				'min'             => 2,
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

		// Down payment after display content
		// remove prepaid from schema
		// remove expiry from schema

		$updated_schema = array();

		$updated_schema[] = array(
			'key'    => 'downpayment',
			'label'  => __( 'Down Payments', 'sublium-subscriptions-for-woocommerce' ),
			'fields' => array(
				array(
					'type'    => 'toggle',
					'key'     => 'enable_downpayment',
					'label'   => __( 'Allow Down Payment for This Selling Plan', 'sublium-subscriptions-for-woocommerce' ),
					'tooltip' => __( 'Enable down payment for this plan, allowing customers to pay an initial amount upfront, with the remaining balance paid in installments.', 'sublium-subscriptions-for-woocommerce' ),
					'class'   => 'is-inline',
				),
				array(
					'type'    => 'radio',
					'key'     => 'first_installment_timing',
					'label'   => __( 'Charge the First Installment After the Down Payment', 'sublium-subscriptions-for-woocommerce' ),
					'options' => array(
						array(
							'key'   => 'on_next_billing_cycle',
							'label' => __( 'On Next Billing Cycle', 'sublium-subscriptions-for-woocommerce' ),
						),
						array(
							'key'     => 'after_x_days',
							'label'   => __( 'After X days', 'sublium-subscriptions-for-woocommerce' ),
							'tooltip' => __( 'Choose how many days after the down payment to charge the first installment. The next installments will be charged automatically based on the interval you set in the plan.', 'sublium-subscriptions-for-woocommerce' ),
						),
					),
					'inline'  => true,
					'toggler' => array(
						'key'   => 'enable_downpayment',
						'value' => true,
					),
				),
				array(
					'type'    => 'number',
					'key'     => 'days_until_first_installment',
					'min'     => 1,
					'toggler' => array(
						array(
							'key'   => 'enable_downpayment',
							'value' => true,
						),
						array(
							'key'   => 'first_installment_timing',
							'value' => array(
								'after_x_days',
							),
						),
					),
					'class'   => 'is-half',
				),
			),
		);

		foreach ( $default_schema['items'] as $item ) {
			if ( $item['key'] === 'prepaid_wrap' ) {
				continue;
			}
			if ( $item['key'] === 'expiry' ) {
				continue;
			}
			if ( $item['key'] === 'signup_fee' ) {
				continue;
			}
			if ( $item['key'] === 'free_trial_tag' ) {
				continue;
			}

			// Update tooltip for display_content to reflect installment count instead of frequency
			if ( $item['key'] === 'display_content' && isset( $item['fields'] ) ) {
				foreach ( $item['fields'] as &$field ) {
					if ( $field['key'] === 'display_summary' ) {
						$field['tooltip'] = __( 'Show details like installment count, pricing, and down payment on the product page after selecting the selling plan.', 'sublium-subscriptions-for-woocommerce' );
					}
				}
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

	/**
	 * Provides default values for installment plan configuration
	 *
	 * @return array Configuration defaults with removed expiration keys
	 */
	public function get_plan_default_value() {
		$default_value = parent::get_plan_default_value();
		unset( $default_value['subscription_ends'] );
		unset( $default_value['subscription_ends_payment_count'] );

		return array_merge(
			$default_value,
			array(
				'billing_length'               => 2,
				'billing_interval'             => 3,
				'downpayment_type'             => 'fixed',
				'downpayment_value'            => 0,
				'enable_downpayment'           => false,
				'first_installment_timing'     => 'on_next_billing_cycle',
				'days_until_first_installment' => 3,
				'no_of_days'                   => 3,
				'additional_description'       => __( 'Pay for your product over time with flexible installment options.', 'sublium-subscriptions-for-woocommerce' ),
			)
		);
	}

	/**
	 * Calculates plan end date based on billing parameters
	 *
	 * @param string $format Date format
	 * @param string $from_date Calculation base date
	 * @param bool   $is_utc Whether date is UTC
	 *
	 * @return string Formatted end date or empty string for ongoing
	 */
	public function get_end_date( $format = 'Y-m-d H:i:s', $from_date = '', $is_utc = false ) {

		// Subscribe and Save plans typically don't have an end date unless specified
		if ( $this->get_billing_length() > 0 ) {

			if ( empty( $from_date ) ) {
				$from_date = ( $is_utc ) ? Dates::get_current_utc_date( $format ) : Dates::get_current_system_date( $format );
			}
			$trial_days = $this->get_free_trial();
			$data       = $this->get_downpayment();
			if ( ! empty( $data ) && isset( $data['no_of_days'] ) > 0 ) {
				$trial_days = $data['no_of_days'];
			}

			return Dates::get_end_date( $this->get_billing_length(), $this->get_billing_frequency(), $this->get_billing_interval_string(), $trial_days, $from_date, $format, $is_utc );
		}

		return ''; // Ongoing subscription
	}

	/**
	 * Calculates days remaining until next payment after downpayment
	 *
	 * @param string $start_date Subscription start date
	 * @param int    $trial_days Default trial period
	 * @param string $format Date format
	 *
	 * @return int Days remaining (0 if no trial)
	 */
	public function get_remaining_pending_amount_pay_day( $start_date, $trial_days = 0, $format = 'Y-m-d H:i:s' ) {
		$data = $this->get_downpayment();

		if ( ! empty( $data ) && isset( $data['no_of_days'] ) && $data['no_of_days'] > 0 ) {
			$trial_days = $data['no_of_days'];
		}

		if ( $trial_days <= 0 ) {
			return 0; // No trial period
		}

		// Get the current system date
		$current_date = Dates::get_current_system_date( $format );

		// Calculate trial end date
		$trial_end = Dates::modify_date( "{$trial_days} days", $start_date );

		// Convert dates to timestamps
		$trial_end_timestamp = strtotime( $trial_end );
		$current_timestamp   = strtotime( $current_date );

		// Calculate remaining days
		$days_left = max( 0, ceil( ( $trial_end_timestamp - $current_timestamp ) / ( 60 * 60 * 24 ) ) );

		return (int) $days_left;
	}

	/**
	 * Generates HTML price display with discount/downpayment
	 *
	 * @param WC_Product $product Product object
	 *
	 * @return string HTML price output
	 */
	public function get_discounted_price_html( $product ) {
		$rg_price = $product->get_regular_price();
		if ( Product::is_variable_product_types( $product ) ) {
			/**
			 * @var \WC_Product_Variable $product
			 */
			$rg_price = $product->get_variation_regular_price( 'max' );

		}
		$downpayment = $this->calculate_downpayment_amount( $product->get_price(), $product );

		ob_start();
		if ( $downpayment > 0 ) {
			echo '<span class="sublium-price">' . wp_kses_post( wc_price( $downpayment ) ) . ' </span>';
		} elseif ( ! $this->is_contains_discount() ) {
			echo '<span class="sublium-price">' . wp_kses_post( wc_price( $this->get_recurring_cart_price( $product->get_price(), $product ) ) ) . ' </span>';
		} else {
			?>
			<span class="sublium-price"><s><?php echo wp_kses_post( wc_price( $rg_price / $this->get_billing_length() ) ); ?></s>                <?php echo wp_kses_post( wc_price( $this->get_recurring_cart_price( $product->get_price(), $product ) ) ); ?>        </span>
			<?php
		}

		return ob_get_clean();
	}

	/**
	 * Generates a display summary for the plan
	 *
	 * @param \WC_Product $product The product
	 *
	 * @return string Formatted summary
	 * @since 1.0.0
	 */
	public function display_summary( $product, $quantity = 1 ) {
		if ( $product->get_price() <= 0 ) {
			return '';
		}
		// Get the summary or default to the product title
		$summary = $this->data['display_summary'] ?? $this->get_title();

		// If custom summary is provided, use the existing placeholder logic
		if ( ! empty( $this->data['display_summary'] ) ) {
			// Format the recurring price (multiply by quantity)
			$recurring_price = $this->get_total_price_from_installment( $product->get_price() );

			$per_installment = Utility::round( $recurring_price / $this->get_billing_length() );

			// Format the down_payment (multiply by quantity)

			$downpayment_amount    = $this->get_downpayment()['amount'] ?? 0;
			$downpayment_formatted = $downpayment_amount > 0 ? wc_price( $downpayment_amount * $quantity ) : '';

			// Replace placeholders in the summary
			$placeholders = array(
				'{{installment_amount}}' => $per_installment,
				'{{down_payment}}'       => $downpayment_formatted,
				'{{full_amount}}'        => wc_price( $per_installment * $this->get_billing_length() ),
				'{{remaining_amount}}'   => wc_price( $per_installment * $this->get_billing_length() ),
			);
			$summary      = str_replace( array_keys( $placeholders ), array_values( $placeholders ), $summary );
		}

		// Apply filter and return
		return apply_filters( 'sublium_wcs_display_summary', $summary, $this, $product );
	}
	/**
	 * Calculates the downpayment amount for a product
	 *
	 * @param float       $price The product price
	 * @param \WC_Product $product The product
	 *
	 * @return float The calculated downpayment amount
	 * @since 1.0.0
	 */
	public function calculate_downpayment_amount( $price, $product ) {

		$free_trial = $this->get_free_trial();
		if ( $free_trial < 1 ) {

			$initial_price = Discount::calculate_downpayment( $this, $price );
			if ( $initial_price < $price ) {
				// Down payment was applied, return the calculated amount
				return Utility::round( $initial_price );
			}
		}

		return 0;
	}
		/**
		 * Checks if this plan type supports downpayments
		 *
		 * @return bool Whether downpayments are supported
		 * @since 1.0.0
		 */
	public function is_downpayment_supported() {
		return $this->downpayment_support;
	}
}
