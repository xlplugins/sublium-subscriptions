<?php

namespace Sublium_WCS\Includes\Controller\Editor;

use Sublium_WCS\Includes\Controller\MergeTags;
use Sublium_WCS\Includes\Helpers\Data;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class Block {

	/**
	 * Load all blocks from blocks and initialize them
	 *
	 * @return void
	 */
	public static function load_blocks() {
		// Blocks are pro-only feature
		if ( function_exists( 'sublium_pro_init' ) || class_exists( 'Sublium_WCS_Pro\Plugin' ) ) {
			// Trigger pro to load blocks
			do_action( 'sublium_wcs_pro_load_blocks' );
		}
		// If pro is not active, do nothing - blocks will silently fail (empty string from do_shortcode)
	}

	/**
	 * Return product placeholder image
	 *
	 * @return string
	 */
	public static function get_product_placeholder() {
		return SUBLIUM_WCS_WC_URL . '/includes/controller/editor/img/placeholder.png';
	}

	/**
	 * Get product image url
	 *
	 * @param string|WC_Product $product
	 *
	 * @return string
	 */
	public static function get_product_image_url( $product = '', $size = 'thumbnail' ) {

		if ( ! empty( $product ) ) {
			if ( ! $product instanceof WC_Product || ( is_int( $product ) && intval( $product ) > 0 ) ) {
				$product = wc_get_product( $product );
			}
			if ( $product ) {
				$product_img_id = $product->get_image_id();
				if ( ! empty( $product_img_id ) ) {
					return wp_get_attachment_image_url( $product_img_id, $size );
				}

				if ( $product->get_parent_id() ) {
					$parent_product = wc_get_product( $product->get_parent_id() );
					if ( $parent_product ) {
						$image_id = $parent_product->get_image_id();
						if ( ! empty( $image_id ) ) {
							return wp_get_attachment_image_url( $image_id, $size );
						}
					}
				}
			}
		}

		return '';
	}

	/**
	 * Add block visibility shortcode
	 */
	public static function add_block_visibility_shortcode() {
		add_shortcode( 'sublium_email_block_visibility', array( self::class, 'fk_email_block_visibility' ) );
	}

	/**
	 * Validates block editor rules and returns blocks content
	 *
	 * @param $atts
	 * @param $content
	 *
	 * @return mixed|string
	 */
	public function fk_email_block_visibility( $atts, $content ) {
		return MergeTags::decode_merge_tags( $content );
	}

	/**
	 * Handle block editor attributes
	 *
	 * @param $content
	 * @param $decode
	 * @param $is_attribute
	 *
	 * @return array|false|mixed|string|string[]|null
	 */
	public static function decode_content( $content = '', $decode = false, $is_attribute = true ) {
		$content = $is_attribute ? urldecode( str_replace( '%u', "\u", $content ) ) : urldecode( $content );

		// for decoding utf-16 character
		$content = preg_replace_callback(
			'/%u([0-9A-F]{4})%u([0-9A-F]{4})/',
			function ( $matches ) {
				$surrogate1 = hexdec( $matches[1] );
				$surrogate2 = hexdec( $matches[2] );
				if ( $surrogate1 >= 0xD800 && $surrogate1 <= 0xDBFF && $surrogate2 >= 0xDC00 && $surrogate2 <= 0xDFFF ) {
					$codePoint = 0x10000 + ( ( $surrogate1 - 0xD800 ) << 10 ) + ( $surrogate2 - 0xDC00 );

					return mb_convert_encoding( pack( 'N', $codePoint ), 'UTF-8', 'UTF-32BE' );
				}

				return '';
			},
			$content
		);

		// decode unicode
		$content = preg_replace_callback(
			'/%u([0-9a-fA-F]{4})/',
			function ( $match ) {
				return mb_convert_encoding( pack( 'H*', $match[1] ), 'UTF-8', 'UCS-2BE' );
			},
			$content
		);

		if ( mb_detect_encoding( $content, 'UTF-8', true ) !== 'UTF-8' ) {
			$content = mb_convert_encoding( $content, 'UTF-8', 'ISO-8859-1' );
		}

		return $decode ? json_decode( $content ) : $content;
	}

	public static function getGlobalConstValue( $settings = array(), $attr = '', $screen = 'desktop', $subattr = '' ) {
		if ( empty( $settings ) || empty( $attr ) ) {
			return '';
		}
		$exists = isset( $settings[ $attr ][ $screen ] ) ? $settings[ $attr ][ $screen ] : array();
		if ( ! $exists ) {
			return '';
		}

		switch ( $attr ) {
			case 'background':
			case 'contentBackground':
			case 'buttonBackground':
				return isset( $exists['color'] ) ? $exists['color'] : '';
			case 'width':
				$unit = isset( $exists['unit'] ) ? $exists['unit'] : 'px';

				return isset( $exists['value'] ) ? $exists['value'] . $unit : '';
			case 'color':
			case 'linkColor':
			case 'buttonColor':
			case 'linkLineType':
			case 'align':
				return $exists;
			case 'buttonFont':
			case 'font':
			case 'fontH1':
			case 'fontH2':
			case 'fontH3':
			case 'fontH4':
			case 'fontH5':
			case 'fontH6':
			case 'backupFont':
				if ( ! empty( $subattr ) ) {
					$unit = $subattr === 'size' ? 'px' : '';

					return isset( $exists[ $subattr ] ) ? $exists[ $subattr ] . $unit : '';
				}

				return '';
			case 'buttonSize':
				if ( isset( $settings['buttonAuto'] ) && isset( $settings['buttonAuto'][ $screen ] ) && $settings['buttonAuto'][ $screen ] ) {
					return 'auto';
				}

				return isset( $exists['value'] ) ? $exists['value'] . '%' : '';
			case 'buttonBorder':
				$default = '';

				$borderSetting = isset( $settings['buttonBorder'][ $screen ] ) ? $settings['buttonBorder'][ $screen ] : array(
					'top_left'     => '8',
					'top_right'    => '8',
					'bottom_left'  => '8',
					'bottom_right' => '8',
					'radius_unit'  => 'px',
				);

				$getValue = function ( $attributeKey ) use ( $borderSetting ) {
					return isset( $borderSetting[ $attributeKey ] ) && $borderSetting[ $attributeKey ] !== '' ? $borderSetting[ $attributeKey ] : null;
				};

				$topLeft     = $getValue( 'top-left' );
				$topRight    = $getValue( 'top-right' );
				$bottomLeft  = $getValue( 'bottom-left' );
				$bottomRight = $getValue( 'bottom-right' );
				$unit        = isset( $borderSetting['radius_unit'] ) ? $borderSetting['radius_unit'] : 'px';

				if ( $topLeft === null && $topRight === null && $bottomLeft === null && $bottomRight === null ) {
					return $default;
				}

				$borderRadius = sprintf( '%s%s %s%s %s%s %s%s', $topLeft !== null ? $topLeft : '8', $unit, $topRight !== null ? $topRight : '8', $unit, $bottomRight !== null ? $bottomRight : '8', $unit, $bottomLeft !== null ? $bottomLeft : '8', $unit );

				return $borderRadius;
			case 'buttonPadding':
				$default = '';

				$borderSetting = isset( $settings['buttonPadding'][ $screen ] ) ? $settings['buttonPadding'][ $screen ] : array();

				$getValue = function ( $attributeKey ) use ( $borderSetting ) {
					return isset( $borderSetting[ $attributeKey ] ) && $borderSetting[ $attributeKey ] !== '' ? $borderSetting[ $attributeKey ] : null;
				};

				$top    = $getValue( 'top' );
				$right  = $getValue( 'right' );
				$bottom = $getValue( 'bottom' );
				$left   = $getValue( 'left' );
				$unit   = isset( $borderSetting['unit'] ) ? $borderSetting['unit'] : 'px';

				if ( $top === null && $right === null && $bottom === null && $left === null ) {
					return $default;
				}

				$padding = sprintf( '%s%s %s%s %s%s %s%s', $top !== null ? $top : '0', $unit, $right !== null ? $right : '0', $unit, $bottom !== null ? $bottom : '0', $unit, $left !== null ? $left : '0', $unit );

				return $padding;
			default:
				return '';
		}
	}

	/**
	 * Get global css variables
	 *
	 * @return array
	 */
	public static function get_global_css_variables() {
		$setting = Data::get_block_editor_settings();

		if ( ! isset( $setting['setting'] ) ) {
			return;
		}
		$global_settings = $setting['setting'];
		$backupfont      = self::getGlobalConstValue( $global_settings, 'font', 'desktop', 'family' );

		return array(
			'var(--bwfbe-linkLineType-desktop)'            => self::getGlobalConstValue( $global_settings, 'linkLineType' ),
			'var(--bwfbe-linkColor-desktop)'               => self::getGlobalConstValue( $global_settings, 'linkColor' ),
			'var(--bwfbe-font-desktop-family)'             => self::getGlobalConstValue( $global_settings, 'font', 'desktop', 'family' ) . ( ! empty( $backupfont ) ? ",$backupfont" : '' ),
			'var(--bwfbe-font-desktop-size)'               => self::getGlobalConstValue( $global_settings, 'font', 'desktop', 'size' ),
			'var(--bwfbe-color-desktop)'                   => self::getGlobalConstValue( $global_settings, 'color' ),
			'var(--bwfbe-buttonColor-desktop)'             => self::getGlobalConstValue( $global_settings, 'buttonColor' ),
			'var(--bwfbe-buttonBackground-desktop)'        => self::getGlobalConstValue( $global_settings, 'buttonBackground' ),
			'var(--bwfbe-buttonFont-desktop-size)'         => self::getGlobalConstValue( $global_settings, 'buttonFont', 'desktop', 'size' ),
			'var(--bwfbe-width-desktop-value)'             => self::getGlobalConstValue( $global_settings, 'width' ),
			'var(--bwfbe-align-desktop)'                   => self::getGlobalConstValue( $global_settings, 'align' ),
			'var(--bwfbe-background-desktop-color)'        => self::getGlobalConstValue( $global_settings, 'background' ),
			'var(--bwfbe-contentBackground-desktop-color)' => self::getGlobalConstValue( $global_settings, 'contentBackground' ),
			'var(--bwfbe-buttonWidth-desktop-value)'       => self::getGlobalConstValue( $global_settings, 'buttonSize', 'desktop' ),
			'var(--bwfbe-buttonBorder-desktop-radius)'     => self::getGlobalConstValue( $global_settings, 'buttonBorder', 'desktop' ),
			'var(--bwfbe-buttonPadding-desktop)'           => self::getGlobalConstValue( $global_settings, 'buttonPadding', 'desktop' ),
			'var(--bwfbe-fontH1-desktop-size)'             => self::getGlobalConstValue( $global_settings, 'fontH1', 'desktop', 'size' ),
			'var(--bwfbe-fontH3-desktop-size)'             => self::getGlobalConstValue( $global_settings, 'fontH3', 'desktop', 'size' ),
			'var(--bwfbe-fontH4-desktop-size)'             => self::getGlobalConstValue( $global_settings, 'fontH4', 'desktop', 'size' ),
			'var(--bwfbe-fontH5-desktop-size)'             => self::getGlobalConstValue( $global_settings, 'fontH5', 'desktop', 'size' ),
			'var(--bwfbe-fontH2-desktop-size)'             => self::getGlobalConstValue( $global_settings, 'fontH2', 'desktop', 'size' ),
			'var(--bwfbe-fontH6-desktop-size)'             => self::getGlobalConstValue( $global_settings, 'fontH6', 'desktop', 'size' ),
		);
	}

	/**
	 * Decode specific block
	 */
	public static function decode_specific_blocks_before( $block_content = '', $shortcodes = array() ) {
		if ( empty( $block_content ) || empty( $shortcodes ) ) {
			return $block_content;
		}

		MergeTags::set_merge_tag_data(
			array(
				'body_pre_decoding' => true,
			)
		);

		foreach ( $shortcodes as $codes ) {
			$pattern = '/\\[' . $codes . '.*?\\](.*?)\\[\\/' . $codes . '.*?\\]/s';
			preg_match_all( $pattern, $block_content, $closing_merge_tags );
			$closetags = $closing_merge_tags[0] ?? array();
			foreach ( $closetags as $s ) {
				$decode_val    = do_shortcode( $s );
				$block_content = str_ireplace( $s, $decode_val ?: '', $block_content );
			}
		}

		MergeTags::set_merge_tag_data(
			array(
				'body_pre_decoding' => false,
			)
		);

		return $block_content;
	}
}
