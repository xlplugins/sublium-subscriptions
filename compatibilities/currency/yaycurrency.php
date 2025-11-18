<?php

namespace Sublium_WCS\Compatibilities\currency;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\compatibilities\Compatibility;

class YayCurrency {
	private $old_currency = '';
	private $new_currency = '';

	public function __construct() {
	}

	public function set_currency( $currency ) {
		$this->new_currency = $currency;
		add_filter( 'yay_currency_detect_current_currency', array( $this, 'update_currency' ), 10 );
	}

	public function reset_currency() {
		remove_filter( 'yay_currency_detect_current_currency', array( $this, 'update_currency' ), 10 );
	}

	public function update_currency( $currency ) {
		$this->old_currency = $currency;
		$new_currency       = \Yay_Currency\Helpers\YayCurrencyHelper::get_currency_by_currency_code( $this->new_currency );
		if ( false === $new_currency ) {
			return $currency;
		}

		return $new_currency;
	}

	/**
	 * Modifies the amount for the fixed discount given by the admin in the currency selected.
	 *
	 * @param integer|float $price
	 *
	 * @return float
	 */
	public function alter_fixed_amount( $price, $currency = null ) {
		if ( ! $this->is_enable() ) {
			return $price;
		}

		$currency = $this->get_formatted_currency( $currency );
		if ( empty( $currency ) ) {
			return $price;
		}

		return \Yay_Currency\Helpers\YayCurrencyHelper::calculate_price_by_currency( $price, false, $currency );
	}

	public function is_enable() {
		return class_exists( '\Yay_Currency\Helpers\YayCurrencyHelper' );
	}

	public function get_formatted_currency( $from ) {
		if ( ! $this->is_enable() ) {
			return array();
		}

		return \Yay_Currency\Helpers\YayCurrencyHelper::get_currency_by_currency_code( $from );
	}

	function get_fixed_currency_price_reverse( $price, $from = null ) {
		if ( ! $this->is_enable() ) {
			return $price;
		}

		$currency = $this->get_formatted_currency( $from );
		if ( empty( $currency ) ) {
			return $price;
		}

		return \Yay_Currency\Helpers\YayCurrencyHelper::reverse_calculate_price_by_currency( $price, $currency );
	}

	public function get_currency_symbol( $currency ) {
		if ( ! class_exists( '\Yay_Currency\Helpers\YayCurrencyHelper' ) ) {
			return '';
		}
		$apply_currency = $this->get_formatted_currency( $currency );
		add_filter(
			'yay_currency_detect_current_currency',
			function () use ( $apply_currency ) {
				return $apply_currency;
			}
		);

		return \Yay_Currency\Helpers\YayCurrencyHelper::get_symbol_by_currency_code( $currency );
	}
}

Compatibility::register( new YayCurrency(), 'yaycurrency' );
