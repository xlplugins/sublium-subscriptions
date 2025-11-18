<?php

namespace Sublium_WCS\compatibilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Logger;

/**
 * Class Loader
 * Loads all the compatibilities files we have to provide compatibility with each plugin
 */
class Compatibility {

	private static $plugin_compatibilities = array();

	public static function load() {
		self::add_currency();
		self::add_discounting();
	}

	/**
	 * Load compatibilities after plugins loaded
	 *
	 * @return void
	 */
	public static function add_currency() {
		$files = array(
			'currency/aelia.php'                     => class_exists( '\Aelia\WC\CurrencySwitcher\WC_Aelia_CurrencySwitcher' ),
			'currency/curcy.php'                     => class_exists( '\WOOMULTI_CURRENCY_F_VERSION' ),
			'currency/woocs.php'                     => isset( $GLOBALS['WOOCS'] ) && $GLOBALS['WOOCS'] instanceof \WOOCS,
			'currency/woomulticurrency.php'          => defined( '\WOOMULTI_CURRENCY_VERSION' ),
			'currency/wpml-multicurrency.php'        => class_exists( '\woocommerce_wpml' ),
			'currency/yaycurrency.php'               => class_exists( '\Yay_Currency\Helpers\YayCurrencyHelper' ),
			'currency/wc-price-based-on-country.php' => class_exists( '\WC_Product_Price_Based_Country' ),
		);

		self::add_files( $files );
	}

	/**
	 * Load compatibilities after plugins loaded
	 *
	 * @return void
	 */
	public static function add_discounting() {
		$files = array(
			'discount/wdr.php' => defined( 'WDR_VERSION' ),
			'discount/adp.php' => defined( 'ADP_VERSION' ) || class_exists( '\ADP\Factory' ),
		);

		self::add_files( $files );
	}


	public static function add_files( $paths ) {
		foreach ( $paths as $file => $condition ) {
			if ( false === $condition ) {
				continue;
			}
			try {
				include_once __DIR__ . '/' . $file;
			} catch ( \Exception | \Error $e ) {
				Logger::log( $e->getMessage(), 'error' );
			}
		}
	}

	public static function register( $object, $slug ) {
		self::$plugin_compatibilities[ $slug ] = $object;
	}

	public static function get_compatibility_class( $slug ) {
		return ( isset( self::$plugin_compatibilities[ $slug ] ) ) ? self::$plugin_compatibilities[ $slug ] : false;
	}

	public static function get_fixed_currency_price( $price, $currency = null ) {
		try {

			if ( empty( self::$plugin_compatibilities ) ) {
				return $price;
			}

			foreach ( self::$plugin_compatibilities as $plugins_class ) {
				if ( method_exists( $plugins_class, 'is_enable' ) && $plugins_class->is_enable() && is_callable( array( $plugins_class, 'alter_fixed_amount' ) ) ) {
					return call_user_func( array( $plugins_class, 'alter_fixed_amount' ), $price, $currency );
				}
			}
		} catch ( \Exception | \Error $e ) {
			Logger::log( $e->getMessage(), 'error' );
		}

		return $price;
	}

	public static function get_fixed_currency_price_reverse( $price, $from = null, $to = null ) {
		try {

			if ( empty( self::$plugin_compatibilities ) ) {
				return $price;
			}

			foreach ( self::$plugin_compatibilities as $plugins_class ) {
				if ( method_exists( $plugins_class, 'is_enable' ) && $plugins_class->is_enable() && is_callable( array( $plugins_class, 'get_fixed_currency_price_reverse' ) ) ) {
					return call_user_func( array( $plugins_class, 'get_fixed_currency_price_reverse' ), $price, $from, $to );
				}
			}
		} catch ( \Exception | \Error $e ) {
			Logger::log( $e->getMessage(), 'error' );
		}

		return $price;
	}

	/**
	 * Get currency symbol
	 *
	 * @param $currency
	 *
	 * @return mixed|string
	 */
	public static function get_currency_symbol( $currency ) {
		if ( empty( self::$plugin_compatibilities ) ) {
			return '';
		}
		try {
			foreach ( self::$plugin_compatibilities as $plugins_class ) {
				if ( method_exists( $plugins_class, 'is_enable' ) && $plugins_class->is_enable() && is_callable( array( $plugins_class, 'get_currency_symbol' ) ) ) {
					return call_user_func( array( $plugins_class, 'get_currency_symbol' ), $currency );
				}
			}
		} catch ( \Exception | \Error $e ) {
			Logger::log( $e->getMessage(), 'error' );
		}

		return '';
	}

	/**
	 * Get currency symbol
	 *
	 * @param $currency
	 *
	 * @return mixed|string
	 */
	public static function set_currency( $currency ) {
		if ( empty( self::$plugin_compatibilities ) ) {
			return '';
		}
		try {
			foreach ( self::$plugin_compatibilities as $plugins_class ) {
				if ( method_exists( $plugins_class, 'is_enable' ) && $plugins_class->is_enable() && is_callable( array( $plugins_class, 'set_currency' ) ) ) {
					return call_user_func( array( $plugins_class, 'set_currency' ), $currency );
				}
			}
		} catch ( \Exception | \Error $e ) {
			Logger::log( $e->getMessage(), 'error' );
		}

		return '';
	}

	/**
	 * Get currency symbol
	 *
	 * @param $currency
	 *
	 * @return mixed|string
	 */
	public static function reset_currency() {
		if ( empty( self::$plugin_compatibilities ) ) {
			return '';
		}
		try {
			foreach ( self::$plugin_compatibilities as $plugins_class ) {
				if ( method_exists( $plugins_class, 'is_enable' ) && $plugins_class->is_enable() && is_callable( array( $plugins_class, 'reset_currency' ) ) ) {
					return call_user_func( array( $plugins_class, 'reset_currency' ) );
				}
			}
		} catch ( \Exception | \Error $e ) {
			Logger::log( $e->getMessage(), 'error' );
		}

		return '';
	}

	public static function get_discounted_product_price( $price, $product ) {
		if ( empty( self::$plugin_compatibilities ) ) {
			return $price;
		}
		try {
			foreach ( self::$plugin_compatibilities as $plugins_class ) {
				if ( method_exists( $plugins_class, 'is_enable' ) && $plugins_class->is_enable() && is_callable( array( $plugins_class, 'get_discounted_product_price' ) ) ) {
					return call_user_func( array( $plugins_class, 'get_discounted_product_price' ), $price, $product );
				}
			}
		} catch ( \Exception | \Error $e ) {
			Logger::log( $e->getMessage(), 'error' );

		}

		return $price;
	}
}
