<?php

namespace Sublium_WCS\Includes\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class Template {
	/**
	 * Get template part for Sublium_WCS.
	 *
	 * @param string $template_slug The slug name for the generic template.
	 * @param array  $template_args Additional arguments passed to the template.
	 * @param bool   $display_template Whether to display or return the template content.
	 *
	 * @return string|void Template content if $display_template is false.
	 * @since 1.0.0
	 */
	public static function get( $template_slug, $template_args = array(), $display_template = true ) {
		if ( $template_args && is_array( $template_args ) ) {
			extract( $template_args ); // phpcs:ignore
		}

		$located_template = '';

		/** Try to locate file in theme: theme/sublium/slug.php */
		$template_file    = "{$template_slug}.php";
		$located_template = locate_template( array( 'sublium/' . $template_file ) );

		/** Can alter template directory path */
		$template_directory = apply_filters( 'sublium_wcs_set_template_path', SUBLIUM_WCS_WC_DIR . '/templates', $located_template, $template_args );

		/** Try to locate slug.php in plugin directory */
		if ( ! $located_template && file_exists( $template_directory . "/{$template_slug}.php" ) ) {
			$located_template = $template_directory . "/{$template_slug}.php";
		}

		/** Allow altering template file path */
		$located_template = apply_filters( 'sublium_wcs_get_template_part', $located_template, $template_slug );

		if ( ! $located_template ) {
			return;
		}

		/** Display template content */
		if ( true === $display_template ) {
			require $located_template;

			return '';
		}

		/** Return template content */
		ob_start();
		require $located_template;

		return ob_get_clean();
	}
}
