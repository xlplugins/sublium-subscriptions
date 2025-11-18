<?php

namespace Sublium_WCS\Includes\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Main\Product;
use Sublium_WCS\compatibilities\Compatibility;

class Discount {

	/**
	 * @param $original_price
	 * @param $options
	 * @param \WC_Product    $product
	 *
	 * @return float|int|mixed
	 */
	public static function calculate( $original_price, $options, $product ) {//phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		\Sublium_WCS\Includes\Main\Cart::get_instance()->remove_calculation_price_filter();
		try {
			if ( empty( $options['offer'] ) ) {
				return $original_price;
			}
			$options = $options['offer'];
			if ( is_string( $options ) ) {
				$options = json_decode( $options, true );
			}
			if ( ! isset( $options['discount_type'] ) || empty( $options['discount_type'] ) ) {
				return $original_price;
			}
			$discount_type  = $options['discount_type'] ?? '';
			$discount_value = (float) ( $options['discount_value'] ?? 0 );
			switch ( $discount_type ) {
				case 'fixed_amount':
					$sale_price = $original_price;
					// Apply currency conversion to fixed discount amount
					$converted_discount_value = Compatibility::get_fixed_currency_price( $discount_value );
					$final_price              = max( 0, $sale_price - $converted_discount_value );
					break;
				case 'percentage':
					$sale_price  = $original_price;
					$final_price = $sale_price * ( 1 - $discount_value / 100 );
					break;
				default:
					$final_price = $original_price;
			}
			return $final_price;
		} finally {
			\Sublium_WCS\Includes\Main\Cart::get_instance()->add_calculation_price_filter();
		}
	}

	public static function calculate_downpayment( $plan, $price ) {
		if ( ! ( $plan instanceof \Sublium_WCS\Includes\Abstracts\Plan ) ) {
			return 0;
		}

		$downpayment = $plan->get_downpayment();
		if ( empty( $downpayment ) || ! isset( $downpayment['type'], $downpayment['amount'] ) ) {
			return 0;
		}

		$downpayment_amount = 0;
		$amount             = $downpayment['amount'];

		// Apply currency conversion to fixed downpayment amount
		$converted_amount = Compatibility::get_fixed_currency_price( $amount );
		if ( $converted_amount > $price ) {// if fixed amount is greater than price, no downpayment
			return 0;
		}
		$downpayment_amount = min( $converted_amount, $price );

		return $downpayment_amount;
	}
}
