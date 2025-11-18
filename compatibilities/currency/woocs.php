<?php

namespace Sublium_WCS\Compatibilities\currency;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\compatibilities\Compatibility;
use Sublium_WCS\Includes\Logger;

class Woocs {

	private $old_currency = '';

	public function __construct() {
	}


	public function is_enable() {
		return ( isset( $GLOBALS['WOOCS'] ) && $GLOBALS['WOOCS'] instanceof \WOOCS );
	}

	public function set_currency( $currency ) {
		global $WOOCS;
		$this->old_currency = $WOOCS->current_currency;
		if ( class_exists( 'WOOCS' ) && property_exists( 'WOOCS', 'storage' ) ) {

			$WOOCS->set_currency( $currency );
		}
	}

	public function reset_currency() {
		if ( class_exists( 'WOOCS' ) && property_exists( 'WOOCS', 'storage' ) && ! empty( $this->old_currency ) ) {
			global $WOOCS;
			$WOOCS->set_currency( $this->old_currency );
		}
	}


	public function get_currency_symbol( $currency ) {
		global $WOOCS;
		$WOOCS->current_currency = $currency;

		return get_woocommerce_currency_symbol( $currency );
	}

	/**
	 *
	 * Modifies the amount for the fixed discount given by the admin in the currency selected.
	 *
	 * @param integer|float $price
	 *
	 * @return float
	 */
	public function alter_fixed_amount( $price ) {
		return $GLOBALS['WOOCS']->woocs_exchange_value( $price );
	}

	function get_fixed_currency_price_reverse( $price, $from = null, $base = null ) {
		try {
			$currencies = get_option( 'woocs' );

			$from = ( is_null( $from ) ) ? $GLOBALS['WOOCS']->current_currency : $from;

			if ( is_array( $currencies ) && ! empty( $currencies ) ) { //phpcs:ignore WordPress.PHP.StrictComparisons.LooseComparison
				foreach ( $currencies as $key => $value ) {
					if ( $key === $from ) {
						$rate  = $value['rate'];
						$price = $price * ( 1 / $rate );
					}
				}
			}

			return $price;
		} catch ( \Error | \Exception $error ) {
			Logger::log( $error->getMessage(), 'error' );

			return $price;
		}
	}
}

Compatibility::register( new Woocs(), 'woocs' );
