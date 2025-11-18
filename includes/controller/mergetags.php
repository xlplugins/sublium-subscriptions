<?php

namespace Sublium_WCS\Includes\Controller;

use Sublium_WCS\Includes\Traits\Instance;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class MergeTags {
	use Instance;

	private static $localize_tags_with_group = array();
	private static $group_priorities         = array(
		'General'      => 10,
		'Customer'     => 20,
		'Subscription' => 30,
		'Order'        => 40,
	);

	/**
	 * Load all merge tags
	 *
	 * @return void
	 */
	public static function load_merge_tags() {
		$merge_tags_path = dirname( __DIR__ ) . '/mergetags/';

		if ( ! is_dir( $merge_tags_path ) ) {
			return;
		}

		$files = glob( $merge_tags_path . 'class-*.php' );
		foreach ( $files as $filename ) {
			require_once $filename; // Make sure each file is included before checking for the class

			$class_name = str_replace( array( 'class-', '.php' ), '', basename( $filename ) );
			$class_name = str_replace( '-', ' ', $class_name );
			$class_name = ucwords( $class_name );
			$class_name = str_replace( ' ', '', $class_name );

			$class = '\\Sublium_WCS\\Includes\\MergeTags\\' . $class_name;
			if ( class_exists( $class ) ) {
				self::register( $class );
			}
		}
	}

	/**
	 * Register merge tag
	 *
	 * @param string $merge_tag
	 * @param string $class
	 *
	 * @return void
	 */
	public static function register( $class ) {
		if ( ! class_exists( $class ) ) {
			return;
		}

		$instance = $class::get_instance();
		$slug     = $instance->get_name();
		$group    = $instance->get_group();

		// Store by group for API response
		self::$localize_tags_with_group[ $group ][ $slug ] = $instance;
	}

	/**
	 * Get merge tags grouped by their type
	 *
	 * @return array
	 */
	public function get_localize_tags_with_group() {
		$grouped_tags = array();

		foreach ( self::$localize_tags_with_group as $group => $tags ) {
			foreach ( $tags as $slug => $instance ) {
				$grouped_tags[ $group ][ $slug ] = array(
					'tag_name'        => $instance->get_name(),
					'tag_description' => $instance->get_description(),
					'priority'        => $instance->get_priority(),
				);

				if ( method_exists( $instance, 'get_setting_schema' ) ) {
					$grouped_tags[ $group ][ $slug ]['schema'] = $instance->get_setting_schema();
				}
			}
		}

		// Sort by group priority
		uksort(
			$grouped_tags,
			function ( $a, $b ) {
				return ( self::$group_priorities[ $a ] ?? 999 ) <=> ( self::$group_priorities[ $b ] ?? 999 );
			}
		);

		return $grouped_tags;
	}

	/**
	 * Get merge tag data
	 *
	 * @return array
	 */
	public static function get_merge_tag_data() {
		global $sublium_merge_tags_data;

		return is_array( $sublium_merge_tags_data ) ? $sublium_merge_tags_data : array();
	}

	/**
	 * Set merge tag data
	 *
	 * @param array $data
	 */
	public static function set_merge_tag_data( $data, $force = false ) {
		global $sublium_merge_tags_data;

		$sublium_merge_tags_data = $force ? $data : array_merge( self::get_merge_tag_data(), $data );
	}

	/**
	 * Decode merge tags
	 *
	 * @param string $string
	 *
	 * @return string
	 */
	public static function decode_merge_tags( $string ) {
		if ( trim( $string ) === '' ) {
			return '';
		}

		// Check if the body is excluded from decoding the merge tags
		$mergeTagData = self::get_merge_tag_data();
		if ( isset( $mergeTagData['body_pre_decoding'] ) && $mergeTagData['body_pre_decoding'] === true ) {
			return $string;
		}

		$string = do_shortcode( $string );
		$string = self::strip_merge_tags( $string );
		$string = apply_filters( 'sublium_wcs_pre_decode_merge_tags', $string );

		$string = str_replace( '[if', '[sublium_wcs_if', $string );
		$string = str_replace( '[endif', '[sublium_wcs_endif', $string );

		do_action( 'sublium_wcs_before_decode_merge_tags', $string );
		$string = self::maybe_parse_nested_merge_tags( $string );

		do_action( 'sublium_wcs_after_decode_merge_tags', $string );

		$string = str_replace( '[sublium_wcs_if', '[if', $string );
		$string = str_replace( '[sublium_wcs_endif', '[endif', $string );

		$string = apply_filters( 'sublium_wcs_post_decode_merge_tags', $string );

		return $string;
	}

	/**
	 * Parse merge tags that may be nested
	 *
	 * @param string $string
	 *
	 * @return string
	 */
	protected static function maybe_parse_nested_merge_tags( $string ) {
		$position_end = strpos( $string, ']' );
		if ( false === $position_end ) {
			return $string;
		}

		$split          = str_split( $string, $position_end );
		$position_start = strrpos( $split[0], '[', - 1 );

		if ( false === $position_start ) {
			return $string;
		}

		$shortcode_array = explode( '[', $split[0] );
		$shortcode       = end( $shortcode_array );
		$result          = do_shortcode( '[' . $shortcode . ']' );

		// Prevent infinite loops from shortcode output containing shortcodes
		$result = str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), $result );

		$string = str_replace( '[' . $shortcode . ']', $result, $string );

		return unescape_invalid_shortcodes( self::maybe_parse_nested_merge_tags( $string ) );
	}

	/**
	 * Strip merge tags from content
	 *
	 * @param string $string
	 *
	 * @return string
	 */
	public static function strip_merge_tags( $string ) {
		/** Don't strip from the style tag */
		$elements = explode( '</style>', $string );

		$stripped_merge_tags = array();
		foreach ( $elements as $element ) {
			$strings = explode( '<style', $element );

			if ( preg_match_all( '/{{(.*?)}}/', $strings[0], $matches ) ) {
				foreach ( $matches[1] as $match ) {
					$tag        = str_replace( 'sublium_wcs_', '', $match );
					$strings[0] = str_replace( '{{' . $match . '}}', '[sublium_wcs_' . $tag . ']', $strings[0] );
				}
			}

			$stripped_merge_tags[] = implode( '<style', $strings );
		}

		return implode( '</style>', $stripped_merge_tags );
	}
}
