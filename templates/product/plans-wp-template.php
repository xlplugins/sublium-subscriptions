<?php
/**
 * Template for plans WP template
 *
 * @package Sublium
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
use Sublium_WCS\Includes\Helpers\Language;

?>
<!-- Template for one-time purchase option -->
<script type="text/template" id="tmpl-sublium-one-time-option"><?php // phpcs:ignore Sublium_WCS.CodeAnalysis.InlineScriptStyle.InlineScriptFound -- This is a text/template script for Underscore.js templating, not executable JavaScript. ?>
	<div class="sublium-front-purchase-group <# if(data.isSelected) { #>sublium-front-selected<# } #>">
		<label for="one-time" class="sublium-front-option">
			<div class="sublium-front-option-left">
				<input type="radio" id="one-time" name="sublium-purchase-option" class="sublium-front-radio-input" value="one-time" <# if(data.currentPlan === 0) { #>checked<# } #>>
				<label for="one-time" class="sublium-front-radio-label">
					<span class="sublium-front-radio-custom"></span>
					<span>{{ data.nice_name }}</span>
				</label>
			</div>
			<span class="sublium-price">{{{ data.formatted_price }}}</span>
		</label>
	</div>
</script>
<!-- Template for subscription group -->
<script type="text/template" id="tmpl-sublium-subscription-group"><?php // phpcs:ignore Sublium_WCS.CodeAnalysis.InlineScriptStyle.InlineScriptFound -- This is a text/template script for Underscore.js templating, not executable JavaScript. ?>
	<div class="sublium-front-purchase-group <# if(data.isSelected) { #>sublium-front-selected<# } #>" data-type="{{ data.type }}">
		<div class="sublium-front-option-wrap sublium-front-option-with-select">
			<label for="sublium-plan-type-{{ data.type }}" class="sublium-front-option">
				<div class="sublium-front-option-left">
					<input type="radio" id="sublium-plan-type-{{ data.type }}" name="sublium-purchase-option" class="sublium-front-radio-input" value="sublium-plan-type-{{ data.type }}" <# if(data.isSelected)
					{ #>checked<# } #>>
					<label for="sublium-plan-type-{{ data.type }}" class="sublium-front-radio-label">
						<span class="sublium-front-radio-custom"></span>
						<p class="sublium-product-name">
							{{ data.nice_name }}
							<# if(data.max_discount > 0) { #>
							<span class="sublium-badge">

								<# if(data.selectedPlan && data.selectedPlan.single_data.discount>0 && data.selectedPlan.single_data.discount_badge) { #>
									{{{ data.selectedPlan.single_data.discount_badge }}}
								<# } else { #>
									<?php echo esc_html( Language::get_translation( 'save-upto' ) ); ?> {{ data.max_discount }}%
								<# } #>
							</span>
							<# } #>
						</p>
					</label>
				</div>
				<span>{{{data.selectedPlan.single_data.discounted_price_html}}}</span>
			</label>
			<div class="sublium-front-creation-wrap">
				<div class="sublium-custom-dropdown">
					<div class="sublium-selected-option">
						<span class="sublium-selected-text">{{ data.selected_plan_title }}</span>
						<svg xmlns="http://www.w3.org/2000/svg" width="12" height="8" viewBox="0 0 12 8" fill="none">
							<path d="M11.6911 0.982387C11.501 0.792329 11.1938 0.792329 11.0038 0.982387L6.00031 5.98583L0.996874 0.982387C0.806816 0.792329 0.499593 0.792329 0.309535 0.982387C0.119478 1.17245 0.119478 1.47967 0.309535 1.66973L5.65665 7.01685C5.75144 7.11164 5.87587 7.15928 6.00033 7.15928C6.12479 7.15928 6.24922 7.11164 6.34401 7.01685L11.6911 1.66973C11.8812 1.47967 11.8812 1.17245 11.6911 0.982387Z" fill="black"></path>
						</svg>
					</div>
					<ul class="sublium-dropdown-options" data-old-plan-id="{{ data.currentPlan }}">
						<# _.each(data.plans, function(plan) { #>
						<li data-plan-id="{{ plan.id }}" data-single="{{ JSON.stringify(plan.single_data) }}">
							<span class="sublium-select-li-title">{{ plan.title }}</span>
							<span class="sublium-price">{{{ plan.price_html }}}</span>
							<span class="sublium-selected-item-details">{{{ plan.price_breakup }}}</span>
						</li>
						<# }); #>
					</ul>
					<# if(data.selectedPlan.summary || data.selectedPlan.description) { #>
					<div class="sublium-front-description">
						<# if(data.selectedPlan.summary) { #>
						<div class="sublium_summary">{{{ data.selectedPlan.summary }}}</div>
						<# } #>
						<# if(data.selectedPlan.description) { #>
						<div class="sublium-subscription-info">
							<div class="sublium-tooltip-trigger">
								<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none">
									<path d="M12.0016 2C17.5253 2 22.0031 6.47785 22.0031 12.0016C22.0031 17.5253 17.5253 22.0031 12.0016 22.0031C6.47785 22.0031 2 17.5253 2 12.0016C2 6.47785 6.47785 2 12.0016 2ZM12.0016 3.5C7.30627 3.5 3.5 7.30627 3.5 12.0016C3.5 16.6968 7.30627 20.5031 12.0016 20.5031C16.6968 20.5031 20.5031 16.6968 20.5031 12.0016C20.5031 7.30627 16.6968 3.5 12.0016 3.5ZM11.9979 10.5006C12.3776 10.5003 12.6916 10.7823 12.7415 11.1483L12.7484 11.2501L12.752 16.7517C12.7523 17.1659 12.4167 17.5019 12.0025 17.5022C11.6228 17.5024 11.3088 17.2205 11.2589 16.8544L11.252 16.7527L11.2484 11.2511C11.2481 10.8369 11.5837 10.5009 11.9979 10.5006ZM12.002 7.00282C12.5535 7.00282 13.0007 7.44993 13.0007 8.00148C13.0007 8.55303 12.5535 9.00014 12.002 9.00014C11.4505 9.00014 11.0033 8.55303 11.0033 8.00148C11.0033 7.44993 11.4505 7.00282 12.002 7.00282Z" fill="#82838E"></path>
								</svg>
							</div>
							<div class="sublium-info-box">
								<p class="sublium_additional_description">{{{ data.selectedPlan.description }}}</p>
							</div>
						</div>
						<# } #>
					</div>
					<# } #>
				</div>
			</div>
	</div>
	<?php
	if ( is_product() && is_single() ) {
		global $product;
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
		if ( $product instanceof \WC_Product ) {
			$product_id = $product->get_id();
		} else {
			global $post;
				$product_id = $post->ID;
		}
		// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

		?>
		<input type="hidden" name="sublium-option-plan-single-product-<?php echo esc_html( $product_id ); ?>" value="{{ data.currentPlan }}">
		<?php
	}
	?>
</div>
</script>
