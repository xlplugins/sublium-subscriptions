<?php

namespace Sublium_WCS\Compatibilities\currency;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\compatibilities\Compatibility;

class WPML_MultiCurrency {
	private $old_currency = '';

	public function __construct() {
	}


	public function is_enable() {
		global $woocommerce_wpml;

		return ( class_exists( '\woocommerce_wpml' ) && $woocommerce_wpml instanceof \woocommerce_wpml );
	}

	public function set_currency( $currency ) {
		try {
			$this->old_currency = $currency;
			global $woocommerce_wpml;
			$woocommerce_wpml->get_multi_currency()->set_client_currency( $currency );

		} catch ( \Exception | \Error $e ) {
		}
	}

	public function reset_currency() {
		if ( empty( $this->old_currency ) ) {
			return false;
		}
		try {
			global $woocommerce_wpml;
			$woocommerce_wpml->get_multi_currency()->set_client_currency( $this->old_currency );

		} catch ( \Exception | \Error $e ) {
		}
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
		if ( ! class_exists( '\SitePress' ) ) {
			return $price;
		}

		global $woocommerce_wpml;
		if ( WCML_MULTI_CURRENCIES_INDEPENDENT !== $woocommerce_wpml->settings['enable_multi_currency'] ) {
			return $price;
		}

		return $woocommerce_wpml->get_multi_currency()->prices->convert_price_amount( $price );
	}

	function get_fixed_currency_price_reverse( $price, $from = null ) {
		if ( ! class_exists( '\SitePress' ) ) {
			return $price;
		}

		global $woocommerce_wpml;
		if ( WCML_MULTI_CURRENCIES_INDEPENDENT !== $woocommerce_wpml->settings['enable_multi_currency'] ) {
			return $price;
		}

		return $woocommerce_wpml->get_multi_currency()->prices->unconvert_price_amount( $price, $from );
	}
}

Compatibility::register( new WPML_MultiCurrency(), 'woowpmlmulticurrency' );
