<?php

namespace Sublium_WCS\Compatibilities\currency;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\compatibilities\Compatibility;

class WC_Price_Based_On_Country {

	/**
	 *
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
		if ( empty( $currency ) ) {
			$currency = get_woocommerce_currency();
		}
		$rate = $this->get_exchange_rate( $currency );
		return $price * $rate;
	}

	public function is_enable() {
		return class_exists( '\WC_Product_Price_Based_Country' );
	}

	/**
	 * Get exchange rate
	 *
	 * @param $currency
	 *
	 * @return float|int
	 */
	public function get_exchange_rate( $currency ) {
		if ( ! class_exists( '\WCPBC_Pricing_Zones' ) ) {
			return 1;
		}
		$zones = \WCPBC_Pricing_Zones::get_zones();
		foreach ( $zones as $zone ) {
			/** @var $zone \WCPBC_Pricing_Zone */
			if ( $currency !== $zone->get_currency() ) {
				continue;
			}

			return $zone->get_exchange_rate();
		}

		return 1;
	}

	public function get_fixed_currency_price_reverse( $price, $currency = null ) {
		try {
			if ( ! $this->is_enable() ) {
				return $price;
			}

			$rate = $this->get_exchange_rate( $currency );

			return $price / $rate;
		} catch ( \Error | \Exception $error ) {
			return $price;
		}
	}
}

Compatibility::register( new WC_Price_Based_On_Country(), 'wc_price_based_on_country' );
