<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * Quantity Switcher Component
 *
 * @var int    $value              The initial quantity value (default: 1)
 * @var string $name               The input name attribute
 * @var int    $min                Minimum quantity value (default: 1)
 * @var string $additional_classes Additional CSS classes for the input (default: '')
 */

// Set defaults if not provided
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
$value              = $value ?? 1;
$min                = $min ?? 1;
$additional_classes = $additional_classes ?? '';
$input_classes      = 'sublium-quantity' . ( ! empty( $additional_classes ) ? ' ' . esc_attr( $additional_classes ) : '' );
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<div class="sublium-qty-switcher">
	<button type="button" class="sublium-minus"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 12 12" fill="none">
<path d="M2.33348 6.25034H9.66652C9.85069 6.25034 10 6.08237 10 5.87517C10 5.66797 9.85069 5.5 9.66652 5.5H2.33348C2.14931 5.5 2 5.66797 2 5.87517C2 6.08237 2.14931 6.25034 2.33348 6.25034Z" fill="black" stroke="black" stroke-width="0.5"/>
</svg></button>
	<input type="number"
			value="<?php echo esc_attr( $value ); ?>"
			min="<?php echo esc_attr( $min ); ?>"
			name="<?php echo esc_attr( $name ); ?>"
			class="<?php echo esc_attr( $input_classes ); ?>"/>
	<button type="button" class="sublium-plus"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 12 12" fill="none">
<path d="M6.00091 2C5.82733 2 5.68385 2.12893 5.66111 2.29628L5.65797 2.3428L5.65742 5.6573H2.34158C2.15222 5.6573 1.99871 5.81081 1.99871 6.00017C1.99871 6.17375 2.1277 6.31721 2.29505 6.33991L2.34158 6.34304H5.65742L5.65648 9.65706C5.65644 9.84642 5.80992 10 5.99928 10C6.17287 10 6.31635 9.87107 6.33909 9.70372L6.34223 9.6572L6.34316 6.34304H9.65713C9.84649 6.34304 10 6.18953 10 6.00017C10 5.82659 9.87101 5.68313 9.70365 5.66043L9.65713 5.6573H6.34316L6.34371 2.34294C6.34375 2.15358 6.19027 2 6.00091 2Z" fill="black" stroke="black" stroke-width="0.5"/>
</svg></button>
</div>

