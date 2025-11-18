<?php
/**
 * Template for plan single
 *
 * @package Sublium
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! $plan instanceof \Sublium_WCS\Includes\Abstracts\Plan ) {
	return;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
$summary         = $plan->display_summary( $product );
$additional_info = $plan->get_additional_description();
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<div class="sublium-single-plan">
	<?php
	if ( 'upgrade' === $context ) {
		?>
		<div class="sublium-upgrade-preview-item-plan">
			<?php echo esc_html( $plan->get_title() ); ?>
		</div>
		<?php
	}

	if ( empty( $context ) ) {
		?>
		<div class="sublium-single-plan-inner">
			<div class="sublium-single-product-amount"><?php echo wp_kses_post( $plan->get_price_string( $product ) ); ?></div>
		</div>
	<?php } ?>
	<div class="sublium-front-description" style="display: <?php echo ! empty( $summary ) ? 'flex' : 'none'; ?>">
		<div class="sublium_summary"><?php echo wp_kses_post( $summary ); ?></div>
		<div class="sublium-subscription-info" style="display: <?php echo ! empty( $additional_info ) ? 'flex' : 'none'; ?>">
			<div class="sublium-tooltip-trigger">
				<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none">
					<path d="M12.0016 2C17.5253 2 22.0031 6.47785 22.0031 12.0016C22.0031 17.5253 17.5253 22.0031 12.0016 22.0031C6.47785 22.0031 2 17.5253 2 12.0016C2 6.47785 6.47785 2 12.0016 2ZM12.0016 3.5C7.30627 3.5 3.5 7.30627 3.5 12.0016C3.5 16.6968 7.30627 20.5031 12.0016 20.5031C16.6968 20.5031 20.5031 16.6968 20.5031 12.0016C20.5031 7.30627 16.6968 3.5 12.0016 3.5ZM11.9979 10.5006C12.3776 10.5003 12.6916 10.7823 12.7415 11.1483L12.7484 11.2501L12.752 16.7517C12.7523 17.1659 12.4167 17.5019 12.0025 17.5022C11.6228 17.5024 11.3088 17.2205 11.2589 16.8544L11.252 16.7527L11.2484 11.2511C11.2481 10.8369 11.5837 10.5009 11.9979 10.5006ZM12.002 7.00282C12.5535 7.00282 13.0007 7.44993 13.0007 8.00148C13.0007 8.55303 12.5535 9.00014 12.002 9.00014C11.4505 9.00014 11.0033 8.55303 11.0033 8.00148C11.0033 7.44993 11.4505 7.00282 12.002 7.00282Z" fill="#82838E"></path>
				</svg>
			</div>
			<div class="sublium-info-box" role="tooltip">
				<p class="sublium_additional_description"><?php echo wp_kses_post( $additional_info ); ?></p>
				<span class="sublium-close-tooltip sublium-ismobilevisible"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 16 16" fill="none">                     <path d="M0.151796 0.313588L0.226756 0.226756C0.501612 -0.0480998 0.931717 -0.0730865 1.2348 0.151796L1.32163 0.226756L8 6.90477L14.6784 0.226756C14.9807 -0.0755853 15.4709 -0.0755853 15.7732 0.226756C16.0756 0.529097 16.0756 1.01929 15.7732 1.32163L9.09523 8L15.7732 14.6784C16.0481 14.9532 16.0731 15.3833 15.8482 15.6864L15.7732 15.7732C15.4984 16.0481 15.0683 16.0731 14.7652 15.8482L14.6784 15.7732L8 9.09523L1.32163 15.7732C1.01929 16.0756 0.529097 16.0756 0.226756 15.7732C-0.0755853 15.4709 -0.0755853 14.9807 0.226756 14.6784L6.90477 8L0.226756 1.32163C-0.0480998 1.04678 -0.0730865 0.616671 0.151796 0.313588L0.226756 0.226756L0.151796 0.313588Z" fill="#ffffff"></path>                  </svg>                    </span>
			</div>
		</div>
	</div>
	<?php
	if ( 'upgrade' === $context ) {
		?>
		<input type="hidden" name="sublium_upgraded_plan" class="sublium_upgraded_plan" value="<?php echo esc_attr( $plan->get_id() ); ?>">
		<?php
	}
	?>
	<input type="hidden" name="<?php echo esc_attr( empty( $input_add ) ? 'sublium-purchase-option' : $input_add . '[sublium-purchase-option]' ); ?>" class="sublium-front-radio-input" value="sublium-plan-type-<?php echo esc_attr( $plan->get_type() ); ?>">
	<input type="hidden" name="<?php echo esc_attr( empty( $input_add ) ? 'sublium-option-plan' : $input_add . '[sublium-option-plan]' ); ?>" value="<?php echo intval( $plan->get_id() ); ?>">
</div>
