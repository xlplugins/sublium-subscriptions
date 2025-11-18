<?php
/**
 * Curcy Pro
 */
namespace Sublium_WCS\Compatibilities\currency;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\compatibilities\Compatibility;

class WooMultiCurrency {

	private $old_currency = '';

	public function __construct() {
	}

	public function is_enable() {
		return defined( 'WOOMULTI_CURRENCY_VERSION' );
	}

	public function set_currency( $currency ) {
		if ( class_exists( '\WOOMULTI_CURRENCY_Data' ) && method_exists( '\WOOMULTI_CURRENCY_Data', 'set_current_currency' ) ) {
			$this->old_currency = \WOOMULTI_CURRENCY_Data::get_ins()->get_current_currency();
			\WOOMULTI_CURRENCY_Data::get_ins()->set_current_currency( $currency );
		}
	}

	public function reset_currency() {
		if ( class_exists( '\WOOMULTI_CURRENCY_Data' ) && method_exists( '\WOOMULTI_CURRENCY_Data', 'set_current_currency' ) && ! empty( $this->old_currency ) ) {
			\WOOMULTI_CURRENCY_Data::get_ins()->set_current_currency( $this->old_currency );
		}
	}

	/**
	 *
	 * @param $url
	 * @param \WC_Order $order
	 *
	 * @return string
	 */
	public function maybe_add_currency_converter_url( $url, $order ) {
		if ( ! $order instanceof \WC_Order ) {
			return $url;
		}

		return add_query_arg( array( 'wmc-currency' => strtoupper( $order->get_currency() ) ), $url );
	}

	/**
	 *
	 * Modifies the amount for the fixed discount given by the admin in the currency selected.
	 *
	 * @param integer|float $price
	 *
	 * @return float
	 */
	public function alter_fixed_amount( $price, $currency = null ) {
		return wmc_get_price( $price, $currency );
	}

	/**
	 * Return the price in specific Currency using base and from currency
	 *
	 * @param $price
	 * @param $from
	 * @param $base
	 *
	 * @return float|int|mixed
	 */
	function get_fixed_currency_price_reverse( $price, $from = null, $base = null ) {
		try {
			$data = new \WOOMULTI_CURRENCY_Data();
			$from = ( is_null( $from ) ) ? $data->get_current_currency() : $from;
			$base = ( is_null( $base ) ) ? get_option( 'woocommerce_currency' ) : $base;

			$rates = $data->get_exchange( $from, $base );
			if ( is_array( $rates ) && isset( $rates[ $base ] ) ) {
				$price = $price * $rates[ $base ];
			}
		} catch ( \Exception | \Error $e ) {
			return $price;
		}

		return $price;
	}
}

Compatibility::register( new WooMultiCurrency(), 'woomulticurrency' );
