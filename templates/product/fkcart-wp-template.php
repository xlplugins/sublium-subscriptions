<?php
/**
 * Template for FKCart plan selector
 *
 * @package Sublium
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<script type="text/template" id="tmpl-single-groupsublium-plan-selector"><?php // phpcs:ignore Sublium_WCS.CodeAnalysis.InlineScriptStyle.InlineScriptFound -- This is a text/template script for Underscore.js templating, not executable JavaScript. ?>
	<div class="sublium-custom-dropdown sublium-custom-dropdown1">
		<div class="sublium-selected-option">
					<span class="sublium-selected-text">
						{{{ data.default_plan.title }}}
				</span>
			<svg xmlns="http://www.w3.org/2000/svg" width="12" height="8" viewBox="0 0 12 8" fill="none">
				<path d="M11.6911 0.982387C11.501 0.792329 11.1938 0.792329 11.0038 0.982387L6.00031 5.98583L0.996874 0.982387C0.806816 0.792329 0.499593 0.792329 0.309535 0.982387C0.119478 1.17245 0.119478 1.47967 0.309535 1.66973L5.65665 7.01685C5.75144 7.11164 5.87587 7.15928 6.00033 7.15928C6.12479 7.15928 6.24922 7.11164 6.34401 7.01685L11.6911 1.66973C11.8812 1.47967 11.8812 1.17245 11.6911 0.982387Z" fill="black"></path>
			</svg>
		</div>

		<ul class="sublium-dropdown-options" data-old-plan-id="{{ data.current_plan }}">

			<# if (data.support_one_time) { #>
			<li>
				<span class="sublium-select-li-title">{{data.one_time_translation}}</span>
				<span class="sublium-price">{{{data.one_time_price}}}</span>
			</li>
			<# } #>

			<# if (data.group_plans) {
			console.log(data.group_plans);
			// Count the number of group types available
			var group_types_count = 0;
			_.each(data.group_plans, function(group_plans) {
				if (group_plans && group_plans.length > 0) {
					group_types_count++;
				}
			});
			#>
				<# _.each( data.group_plans, function( group_plans, group_type ) { #>
					<# if (group_plans && group_plans.length > 0) { #>
						<# var max_discount = 0; #>
						<# if (data.group_discounts && data.group_discounts[group_type]) { #>
							<# max_discount = Math.max.apply(Math, data.group_discounts[group_type]); #>
						<# } #>

						<# if (group_types_count > 1) { #>
						<li class="sublium-dropdown-header" data-plan-id="">
							<span>{{ group_plans[0].nice_name }}</span>
							<# if (max_discount > 0) { #>
								<span class="sublium-badge">{{ data.save_text || 'Save up to' }} {{ max_discount }}%</span>
							<# } #>
						</li>
						<# } #>

						<# _.each( group_plans, function( plan ) { #>
						<li data-plan-id="{{ plan.id }}"
							data-single="{{ JSON.stringify( plan.single_data ) }}"
							class="<# if ( plan.id == data.current_plan || (!data.current_plan && plan.id == data.first_plan.id) ) { #>selected<# } #>">

							<span class="sublium-select-li-title">{{ plan.title }}</span>
							<span class="sublium-price">{{{ plan.price_html }}}</span>
							<span class="sublium-selected-item-details">{{{ plan.price_breakup }}}</span>
						</li>
						<# }); #>
					<# } #>
				<# }); #>
			<# } else { #>
				<# _.each( data.plans, function( plan ) { #>
				<li data-plan-id="{{ plan.id }}"
					data-single="{{ JSON.stringify( plan.single_data ) }}"
					class="<# if ( plan.id == data.current_plan || (!data.current_plan && plan.id == data.first_plan.id) ) { #>selected<# } #>">

					<span class="sublium-select-li-title">{{ plan.title }}</span>
					<span class="sublium-price">{{{ plan.price_html }}}</span>
					<span class="sublium-selected-item-details">{{{ plan.price_breakup }}}</span>
				</li>
				<# }) #>
			<# } #>
		</ul>
		<div class="sublium-front-description" style="">
			<span class="sublium_summary"> {{{ data.default_plan.display_summary }}}</span>
			<div class="sublium-subscription-info" style="">
				<div class="sublium-tooltip-trigger">
					<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none">
						<path d="M12.0016 2C17.5253 2 22.0031 6.47785 22.0031 12.0016C22.0031 17.5253 17.5253 22.0031 12.0016 22.0031C6.47785 22.0031 2 17.5253 2 12.0016C2 6.47785 6.47785 2 12.0016 2ZM12.0016 3.5C7.30627 3.5 3.5 7.30627 3.5 12.0016C3.5 16.6968 7.30627 20.5031 12.0016 20.5031C16.6968 20.5031 20.5031 16.6968 20.5031 12.0016C20.5031 7.30627 16.6968 3.5 12.0016 3.5ZM11.9979 10.5006C12.3776 10.5003 12.6916 10.7823 12.7415 11.1483L12.7484 11.2501L12.752 16.7517C12.7523 17.1659 12.4167 17.5019 12.0025 17.5022C11.6228 17.5024 11.3088 17.2205 11.2589 16.8544L11.252 16.7527L11.2484 11.2511C11.2481 10.8369 11.5837 10.5009 11.9979 10.5006ZM12.002 7.00282C12.5535 7.00282 13.0007 7.44993 13.0007 8.00148C13.0007 8.55303 12.5535 9.00014 12.002 9.00014C11.4505 9.00014 11.0033 8.55303 11.0033 8.00148C11.0033 7.44993 11.4505 7.00282 12.002 7.00282Z" fill="#82838E"></path>
					</svg>
				</div>
				<div class="sublium-info-box" role="tooltip">
					<p class="sublium_additional_description">{{{ data.default_plan.display_summary }}}</p>
					<span class="sublium-close-tooltip sublium-ismobilevisible">
						<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 16 16" fill="none">
							<path d="M0.151796 0.313588L0.226756 0.226756C0.501612 -0.0480998 0.931717 -0.0730865 1.2348 0.151796L1.32163 0.226756L8 6.90477L14.6784 0.226756C14.9807 -0.0755853 15.4709 -0.0755853 15.7732 0.226756C16.0756 0.529097 16.0756 1.01929 15.7732 1.32163L9.09523 8L15.7732 14.6784C16.0481 14.9532 16.0731 15.3833 15.8482 15.6864L15.7732 15.7732C15.4984 16.0481 15.0683 16.0731 14.7652 15.8482L14.6784 15.7732L8 9.09523L1.32163 15.7732C1.01929 16.0756 0.529097 16.0756 0.226756 15.7732C-0.0755853 15.4709 -0.0755853 14.9807 0.226756 14.6784L6.90477 8L0.226756 1.32163C-0.0480998 1.04678 -0.0730865 0.616671 0.151796 0.313588L0.226756 0.226756L0.151796 0.313588Z" fill="#ffffff"></path>
						</svg>
					</span>
				</div>
			</div>
		</div>
		<input type="hidden" name="sublium_upgraded_plan" class="sublium_upgraded_plan" value="{{ data.default_plan.id }}">
		<input type="hidden" name="sublium-option-plan" class="sublium-option-plan" value="{{ data.default_plan.id }}">
	</div>
</script>
