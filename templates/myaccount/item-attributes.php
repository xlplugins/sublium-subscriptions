<?php
/**
 * Template for displaying item attributes
 *
 * @package Sublium
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// Define the attributes as key-value pairs in an associative array
// Start the wrapper `<p>` tag with the class "varaition"
echo '<span class="sublium-varaition">';
if ( ! empty( $attributes ) && ( is_array( $attributes ) || is_object( $attributes ) ) ) {
	// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
	$attributes_a = array();
	foreach ( $attributes as $attribute_name => $value ) {
		// Get the attribute label/title
		if ( strpos( $attribute_name, 'attribute_pa_' ) === 0 ) {
			// For taxonomy-based attributes (pa_)
			$taxonomy_name   = str_replace( 'attribute_', '', $attribute_name );
			$term_obj        = get_term_by( 'slug', $value, $taxonomy_name );
			$attribute_label = wc_attribute_label( $taxonomy_name );
			$value_label     = $term_obj ? $term_obj->name : $value;
		} else {
			// For custom product attributes
			$attribute_name  = str_replace( 'attribute_', '', $attribute_name );
			$attribute_label = wc_attribute_label( $attribute_name, wc_get_product( $product_id ) );
			$value_label     = $value;
		}
		$attributes_a[] = '<span class="sublium-varaition-title">' . esc_html( $attribute_label ) . ': </span>' . '<span class="sublium-varaition-type">' . esc_html( $value_label ) . ' </span>';


	}
	// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
	echo implode( ', ', $attributes_a ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Safe: implode() is safe.
}


// Close the `<p>` tag
echo '</span>';
