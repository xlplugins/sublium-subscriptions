<?php
/**
 * Template for plan selections
 *
 * @package Sublium
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Sublium_WCS\Includes\Helpers\Language;

/**
 * @var $grouped_plans
 * @var $plans
 * @var $cart_key
 * @var $current_plan
 * @var $product WC_Product
 * @var $context String
 */

use Sublium_WCS\Includes\Helpers\Data;

if ( empty( $grouped_plans ) ) {
	return;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
$default_optgroup = isset( $default_optgroup ) ? $default_optgroup : false;
$support_one_time = isset( $support_one_time ) ? $support_one_time : true;
$hide_plans       = false;
if ( did_action( 'fkcart_before_item_meta' ) && ! empty( $cart_item ) && ! isset( $cart_item['sublium_wcs_plan'] ) ) {
	$hide_plans = true;
}

?>
	<div class="sublium-custom-dropdown <?php echo esc_attr( $context === 'cart' ? 'sublium-cart' : '' ); ?>" style="" data-cart-key="<?php echo esc_attr( $cart_key ); ?>">
		<div class="sublium-selected-option">
			<span class="sublium-selected-text">
				<?php
				$flag          = false;
				$first_plan    = null;
				$_current_plan = null;
				if ( ! empty( $current_plan ) ) {
					$_current_plan = Sublium_WCS\Includes\Main\Plans::get_plan_by_id( $current_plan, $product );
					if ( ! is_null( $_current_plan ) ) {
						echo esc_html( $_current_plan->get_title() );
						$flag = true;
					}
				}
				if ( false === $flag ) {
					echo esc_html( Language::get_translation( 'one-time-purchase' ) );
				}
				?>
			</span>
			<svg xmlns="http://www.w3.org/2000/svg" width="12" height="8" viewBox="0 0 12 8" fill="none">
				<path d="M11.6911 0.982387C11.501 0.792329 11.1938 0.792329 11.0038 0.982387L6.00031 5.98583L0.996874 0.982387C0.806816 0.792329 0.499593 0.792329 0.309535 0.982387C0.119478 1.17245 0.119478 1.47967 0.309535 1.66973L5.65665 7.01685C5.75144 7.11164 5.87587 7.15928 6.00033 7.15928C6.12479 7.15928 6.24922 7.11164 6.34401 7.01685L11.6911 1.66973C11.8812 1.47967 11.8812 1.17245 11.6911 0.982387Z" fill="black"></path>
			</svg>
		</div>
		<ul class="sublium-dropdown-options" data-cart-key="<?php echo esc_attr( $cart_key ); ?>" data-old-plan-id="<?php echo intval( $current_plan ); ?>">
			<?php
			if ( $default_optgroup === false && Sublium_WCS\Includes\Main\Product::get_instance()->if_product_supports_one_time( $plans, $product ) && $support_one_time ) {
				?>
				<li>
					<span class="sublium-select-li-title"><?php echo esc_html( Language::get_translation( 'one-time-purchase' ) ); ?></span>
					<span class="sublium-price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
				</li>
				<?php

			}
			if ( false !== $default_optgroup ) {
				// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				foreach ( $grouped_plans as $type => $type_plans ) {
					if ( $type !== $default_optgroup ) {
						unset( $grouped_plans[ $type ] );
					}
				}
			}
			// Count the number of group types available
			$group_types_count = count( array_filter( $grouped_plans ) );

			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			foreach ( $grouped_plans as $type => $type_plans ) {
				if ( ! empty( $type_plans ) ) {

					if ( $default_optgroup === false && $group_types_count > 1 ) {
						$max_discount = isset( $group_discounts[ $type ] ) ? max( $group_discounts[ $type ] ) : 0;
						?>
						<li class="sublium-dropdown-header" data-plan-id="">
							<span><?php echo esc_html( $type_plans[0]->get_nice_name() ); ?></span>
							<?php if ( $max_discount > 0 ) { ?>
								<span class="sublium-badge"><?php echo esc_html( Language::get_translation( 'save-upto' ) ); ?> <?php echo esc_html( $max_discount ); ?>%</span>
							<?php } ?>
						</li>
					<?php } ?>
					<?php
					foreach ( $type_plans as $plan ) {
						if ( is_null( $first_plan ) ) {
							$first_plan = $plan;
						}
						/**
						 * @var $plan \Sublium_WCS\Includes\Abstracts\Plan
						 */
						?>
						<li data-plan-id="<?php echo esc_attr( $plan->get_id() ); ?>" data-single="<?php echo esc_attr( wp_json_encode( $plan->get_single_plan_li_data( $product ) ) ); ?>">
							<span class="sublium-select-li-title"><?php echo esc_html( $plan->get_title() ); ?></span>
							<span class="sublium-price"><?php echo wp_kses_post( $plan->get_discounted_price_html( $product ) ); ?></span>
							<span class="sublium-selected-item-details"><?php echo wp_kses_post( $plan->price_breakup( wc_get_product( $product->get_id() ) ) ); ?></span>
						</li>
						<?php
					}
				}
			}
			?>
		</ul>
		<?php
		$summary         = '';
		$additional_info = '';
		$quantity        = isset( $cart_item['quantity'] ) && $cart_item['quantity'] ? absint( $cart_item['quantity'] ) : 1;
		if ( $_current_plan instanceof \Sublium_WCS\Includes\Abstracts\Plan ) {
			$summary         = wp_kses_post( $_current_plan->display_summary( $product, $quantity ) );
			$additional_info = wp_kses_post( $_current_plan->get_additional_description() );

		} else {

			$summary         = wp_kses_post( $first_plan->display_summary( $product, $quantity ) );
			$additional_info = wp_kses_post( $first_plan->get_additional_description() );
		}


		$show_description = true;
		if ( is_null( $_current_plan ) || $_current_plan->get_id() === 0 || empty( $summary ) ) {
			$show_description = false;
		}
		// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
		?>
		<div class="sublium-front-description" style="display: <?php echo $show_description ? 'flex' : 'none'; ?>">
			<div class="sublium_summary"><?php echo wp_kses_post( $summary ); ?></div>
			<div class="sublium-subscription-info" style="display: <?php echo ! empty( $additional_info ) ? 'flex' : 'none'; ?>">
				<div class="sublium-tooltip-trigger">
					<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none">
						<path d="M12.0016 2C17.5253 2 22.0031 6.47785 22.0031 12.0016C22.0031 17.5253 17.5253 22.0031 12.0016 22.0031C6.47785 22.0031 2 17.5253 2 12.0016C2 6.47785 6.47785 2 12.0016 2ZM12.0016 3.5C7.30627 3.5 3.5 7.30627 3.5 12.0016C3.5 16.6968 7.30627 20.5031 12.0016 20.5031C16.6968 20.5031 20.5031 16.6968 20.5031 12.0016C20.5031 7.30627 16.6968 3.5 12.0016 3.5ZM11.9979 10.5006C12.3776 10.5003 12.6916 10.7823 12.7415 11.1483L12.7484 11.2501L12.752 16.7517C12.7523 17.1659 12.4167 17.5019 12.0025 17.5022C11.6228 17.5024 11.3088 17.2205 11.2589 16.8544L11.252 16.7527L11.2484 11.2511C11.2481 10.8369 11.5837 10.5009 11.9979 10.5006ZM12.002 7.00282C12.5535 7.00282 13.0007 7.44993 13.0007 8.00148C13.0007 8.55303 12.5535 9.00014 12.002 9.00014C11.4505 9.00014 11.0033 8.55303 11.0033 8.00148C11.0033 7.44993 11.4505 7.00282 12.002 7.00282Z" fill="#82838E"></path>
					</svg>
				</div>
				<div class="sublium-info-box" role="tooltip">
					<p class="sublium_additional_description"><?php echo wp_kses_post( $additional_info ); ?></p>
					<span class="sublium-close-tooltip sublium-ismobilevisible">
				<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 16 16" fill="none">
					<path d="M0.151796 0.313588L0.226756 0.226756C0.501612 -0.0480998 0.931717 -0.0730865 1.2348 0.151796L1.32163 0.226756L8 6.90477L14.6784 0.226756C14.9807 -0.0755853 15.4709 -0.0755853 15.7732 0.226756C16.0756 0.529097 16.0756 1.01929 15.7732 1.32163L9.09523 8L15.7732 14.6784C16.0481 14.9532 16.0731 15.3833 15.8482 15.6864L15.7732 15.7732C15.4984 16.0481 15.0683 16.0731 14.7652 15.8482L14.6784 15.7732L8 9.09523L1.32163 15.7732C1.01929 16.0756 0.529097 16.0756 0.226756 15.7732C-0.0755853 15.4709 -0.0755853 14.9807 0.226756 14.6784L6.90477 8L0.226756 1.32163C-0.0480998 1.04678 -0.0730865 0.616671 0.151796 0.313588L0.226756 0.226756L0.151796 0.313588Z" fill="#ffffff"></path>
					</svg>
					</span>
				</div>
			</div>
		</div>
		<?php
		if ( 'cart' === $context ) {
			?>
			<input type="hidden" name="cart[<?php echo esc_attr( $cart_key ); ?>][sublium-option-plan]" class="sublium-cart-plan-id" value="<?php echo esc_attr( $current_plan ); ?>">
			<?php
		}
		if ( 'upgrade' === $context ) {
			?>
					<input type="hidden" name="cart[<?php echo esc_attr( $cart_key ); ?>][sublium-option-plan]" class="sublium-option-plan" value="<?php echo esc_attr( $current_plan ); ?>">
			<?php
		}
		?>

	</div>
<?php
do_action( 'sublium_wcs_after_plan_selector', isset( $cart_item ) && ! empty( $cart_item ) ? $cart_item : array(), $cart_key, $grouped_plans, $first_plan );



