<?php
/**
 * Curcy Lite
 */
namespace Sublium_WCS\Compatibilities\currency;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\compatibilities\Compatibility;

class Curcy {
	private $old_currency = '';

	public function __construct() {
	}

	public function set_currency( $currency ) {
		if ( class_exists( '\WOOMULTI_CURRENCY_F_Data' ) && method_exists( '\WOOMULTI_CURRENCY_F_Data', 'set_current_currency' ) ) {
			$this->old_currency = \WOOMULTI_CURRENCY_F_Data::get_ins()->get_current_currency();
			\WOOMULTI_CURRENCY_F_Data::get_ins()->set_current_currency( $currency );
		}
	}

	public function reset_currency() {
		if ( class_exists( '\WOOMULTI_CURRENCY_F_Data' ) && method_exists( '\WOOMULTI_CURRENCY_F_Data', 'set_current_currency' ) && ! empty( $this->old_currency ) ) {
			\WOOMULTI_CURRENCY_F_Data::get_ins()->set_current_currency( $this->old_currency );
		}
	}

	public function is_enable() {
		return class_exists( '\WOOMULTI_CURRENCY_F_Data' );
	}

	public function alter_fixed_amount( $price ) {
		if ( class_exists( '\WOOMULTI_CURRENCY_F_Data' ) ) {
			$multiCurrencySettings = \WOOMULTI_CURRENCY_F_Data::get_ins();
			$wmcCurrencies         = $multiCurrencySettings->get_list_currencies();
			$currentCurrency       = $multiCurrencySettings->get_current_currency();
			$currentCurrencyRate   = (float) $wmcCurrencies[ $currentCurrency ]['rate'];

			// Convert the price to the base currency
			$price = $price / $currentCurrencyRate;
		}

		return $price;
	}

	public function get_fixed_currency_price_reverse( $price, $from = null, $base = null ) {
		if ( class_exists( '\WOOMULTI_CURRENCY_F_Data' ) ) {
			$data = new \WOOMULTI_CURRENCY_F_Data();
			$from = ( is_null( $from ) ) ? $data->get_current_currency() : $from;
			$base = ( is_null( $base ) ) ? get_option( 'woocommerce_currency' ) : $base;

			$rates = $data->get_exchange( $from, $base );
			if ( is_array( $rates ) && isset( $rates[ $base ] ) ) {
				$price = $price * $rates[ $base ];
			}
		}

		return $price;
	}
}

Compatibility::register( new Curcy(), 'curcy' );
