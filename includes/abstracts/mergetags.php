<?php

namespace Sublium_WCS\Includes\Abstracts;

use DateTime;
use Exception;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;
use Sublium_WCS\Includes\Main\Gateways;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

#[AllowDynamicProperties]
abstract class MergeTags {
	public $date_formats = array(
		array( 'format' => 'j M Y' ),
		array( 'format' => 'jS M Y' ),
		array( 'format' => 'M j Y' ),
		array( 'format' => 'M jS Y' ),
		array( 'format' => 'd/m/Y' ),
		array( 'format' => 'd-m-Y' ),
		array( 'format' => 'Y/m/d' ),
		array( 'format' => 'Y-m-d' ),
		array( 'format' => 'd/m/Y H:i:s' ),
		array( 'format' => 'd-m-Y H:i:s' ),
		array( 'format' => 'Y/m/d H:i:s' ),
		array( 'format' => 'Y-m-d H:i:s' ),
		array( 'format' => 'd.m.Y' ),
	);

	protected $support_date = false;

	protected $support_format  = false;
	protected $tag_name        = '';
	protected $tag_description = '';
	protected $priority        = 10;
	protected $group           = '';

	/**
	 * Get instance - to be implemented by child classes
	 */
	abstract public static function get_instance();

	/**
	 * Parse shortcode - to be implemented by child classes
	 */
	abstract public function parse_shortcode( $attr );

	/**
	 * Parse shortcode output
	 *
	 * @param string $output
	 * @param array  $atts
	 *
	 * @return string
	 */
	public function parse_shortcode_output( $output, $atts ) {
		$default = $output;

		if ( empty( $output ) && isset( $atts['fallback'] ) && ! empty( $atts['fallback'] ) ) {
			$this->fallback = $atts['fallback'];
			$output         = $this->fallback;
		}

		$output = is_array( $output ) ? implode( ', ', $output ) : $output;

		if ( ! empty( $output ) && isset( $atts['prefix'] ) ) {
			$output = $atts['prefix'] . $output;
		}

		if ( ! empty( $output ) && isset( $atts['suffix'] ) ) {
			$output = $output . $atts['suffix'];
		}

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Legacy hook for backward compatibility with previous plugin versions.
		return apply_filters( 'fkwcs_parse_merge_tag_output', $output, $atts, $default );
	}

	/**
	 * Retrieves a WooCommerce subscription object from either global scope or by ID.
	 *
	 * @param int|null $subscription The ID of the subscription to retrieve
	 *
	 * @return Subscription
	 * */
	protected function get_subscription_object( $subscription = null ) {
		if ( empty( $subscription_id ) ) {
			return null;
		}

		if ( $subscription instanceof Subscription ) {
			return $subscription;
		}

		if ( is_numeric( $subscription ) ) {
			return sublium_get_subscription( $subscription );
		}

		return null;
	}

	/**
	 * Returns API data
	 *
	 * @return array
	 */
	public function get_api_data() {
		return array(
			'tag'         => $this->tag_name,
			'description' => $this->tag_description,
			'priority'    => $this->priority,
			'group'       => $this->group,
		);
	}

	/**
	 * Get card data from stripe
	 *
	 * @param int|null $subscription_id The ID of the subscription
	 *
	 * @return array|null Card data array or null
	 */
	protected function get_card_data( $subscription_id ) {
		if ( empty( $subscription_id ) ) {
			return null;
		}

		// Get subscription object
		$subscription = $this->get_subscription_object( $subscription_id );
		if ( ! $subscription ) {
			return null;
		}

		// Get parent order ID
		$parent_order_id = $subscription->get_parent_order_id();

		// Get order object
		$order = wc_get_order( $parent_order_id );
		if ( ! $order ) {
			return null;
		}

		$token = $subscription->get_meta( '_fkwcs_source_id' );

		if ( empty( $token ) ) {
			return null;
		}

		// Get token data
		$token_data = Gateways::get_instance()->get_payment_tokens( array( 'token' => $subscription->get_meta( '_fkwcs_source_id' ) ) );

		if ( empty( $token_data ) || empty( $token_data['meta'] ) ) {
			return null;
		}

		return $token_data['meta'];
	}

	/**
	 * Get order object
	 */
	protected function get_order_object( $order_id = '' ) {

		$order = ! empty( $order_id ) ? wc_get_order( $order_id ) : '';

		if ( $order instanceof WC_Order ) {
			return $order;
		}

		return '';
	}

	/**
	 * Get price formatting settings based on attributes and order
	 *
	 * @param array         $attr Array of attributes containing format settings
	 * @param WC_Order|null $order Order or Subscription object
	 *
	 * @return array Array containing raw flag and currency format
	 */
	public static function get_formatting_for_wc_price( $attr, $order ) {
		$formatting      = isset( $attr['format'] ) && ! empty( $attr['format'] ) ? $attr['format'] : 'raw';
		$raw             = ( 'raw' === (string) ( $formatting ) ) ? true : false;
		$currency_format = '';
		if ( 'formatted-currency' === (string) ( $formatting ) ) {
			$currency        = ! empty( $order ) && ! is_null( $order->get_currency() ) ? $order->get_currency() : get_option( 'woocommerce_currency' );
			$currency_symbol = get_woocommerce_currency_symbol( $currency );
			$currency_format = html_entity_decode( $currency_symbol );
		}

		return array(
			'raw'      => $raw,
			'currency' => $currency_format,
		);
	}

	/**
	 * Format WooCommerce price based on settings
	 *
	 * @param float|string $price Price value to format
	 * @param bool         $raw If true, returns unformatted price
	 * @param string       $currency Currency symbol to add to price
	 *
	 * @return string Formatted price
	 */
	public static function get_formatted_price_wc( $price, $raw = true, $currency = '' ) {
		if ( true === $raw ) {
			return $price;
		}

		$decimal_separator  = wc_get_price_decimal_separator();
		$thousand_separator = wc_get_price_thousand_separator();
		$decimals           = wc_get_price_decimals();

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core filter.
		if ( apply_filters( 'woocommerce_price_trim_zeros', false ) && $decimals > 0 ) {
			$price = wc_trim_zeros( $price );
		}

		$output = number_format( $price, $decimals, $decimal_separator, $thousand_separator );
		if ( ! empty( $currency ) ) {
			$position = get_option( 'woocommerce_currency_pos' );
			$prefix   = '';
			$suffix   = '';

			switch ( $position ) {
				case 'left_space':
					$prefix = $currency . ' ';
					break;
				case 'left':
					$prefix = $currency;
					break;
				case 'right_space':
					$suffix = ' ' . $currency;
					break;
				case 'right':
					$suffix = $currency;
					break;
			}

			$output = $prefix . $output . $suffix;
		}

		return $output;
	}

	/**
	 * Format datetime with timezone support
	 *
	 * @param mixed $input DateTime object, timestamp, or date string
	 * @param array $parameters Format parameters
	 * @param bool  $is_gmt Whether the time is in GMT
	 *
	 * @return string|false Formatted date or false on failure
	 */
	public function format_datetime( $input, $parameters, $is_gmt = false ) {
		if ( ! $input ) {
			return false;
		}

		// Get format settings
		$input_format = ( isset( $parameters['input_format'] ) && ! empty( $parameters['input_format'] ) ) ? $parameters['input_format'] : 'Y-m-d H:i:s';

		$output_format = ( isset( $parameters['format'] ) && ! empty( $parameters['format'] ) ) ? $parameters['format'] : 'Y-m-d H:i:s';

		// Handle delay variable case
		if ( isset( $parameters['from'] ) && 'delay' === $parameters['from'] ) {
			$input_format  = ( isset( $parameters['format'] ) && ! empty( $parameters['format'] ) ) ? $parameters['format'] : 'Y-m-d H:i:s';
			$output_format = 'Y-m-d H:i:s';
		}

		try {
			// Handle different input types
			if ( $input instanceof \DateTime ) {
				$date = $input;
			} elseif ( is_numeric( $input ) ) {
				$date = new DateTime();
				$date->setTimestamp( $input );
			} else {
				$date = false !== DateTime::createFromFormat( $input_format, $input ) ? DateTime::createFromFormat( $input_format, $input ) : new DateTime( $input );
			}

			// Convert to site timezone if not GMT
			if ( false === $is_gmt ) {
				// Get WordPress timezone
				$wp_timezone = wp_timezone();

				// Set the timezone for the date
				$date->setTimezone( $wp_timezone );
			}

			// Apply any modifications
			if ( isset( $parameters['modify'] ) && ! empty( $parameters['modify'] ) ) {
				$date->modify( $parameters['modify'] );
			}

			return date_i18n( $output_format, $date->getTimestamp() );

		} catch ( Exception $e ) {
			return '';
		}
	}

	/**
	 * Check if in preview mode
	 */
	protected function is_preview() {
		global $sublium_merge_tags_data;

		return ( isset( $sublium_merge_tags_data['is_preview'] ) && true === $sublium_merge_tags_data['is_preview'] );
	}

	public function get_name() {
		return $this->tag_name;
	}

	public function get_description() {
		return $this->tag_description;
	}

	public function get_priority() {
		return $this->priority;
	}

	public function get_slug() {
		return sanitize_title( get_class( $this ) );
	}

	public function get_group() {
		return $this->group;
	}
}
