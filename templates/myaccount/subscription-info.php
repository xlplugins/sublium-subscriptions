<?php

/**
 * Template for displaying subscription info
 *
 * @package Sublium
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
use Sublium_WCS\Includes\Helpers\Language;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;
use Sublium_WCS\Includes\Helpers\Data;
use Sublium_WCS\Includes\Helpers\Dates;
use Sublium_WCS\Includes\Helpers\Template;

use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;

/**
 * @var Subscription $subscription
 */
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
$subscription_status = $subscription->get_status();
$status_cls          = SubscriptionHelper::get_my_account_status_tag_class( $subscription_status );
$plan_type           = $subscription->get_plan_type();
$_sub_data           = array( 'subscription' => $subscription );
$billing_frequency   = $subscription->get_plan()->get_billing_frequency();
$billing_interval    = $subscription->get_plan()->get_billing_interval_string();
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<div class="sublium-subscription-info">
	<div class="sublium-left-sec">
		<h2>
			<?php echo esc_html( 3 === $plan_type ? Language::get_translation( 'installment-id' ) : Language::get_translation( 'subscription-id' ) ); ?>
			#<?php echo esc_html( $subscription->get_id() ); ?>
			<span class="sublium-status <?php echo esc_attr( $status_cls ); ?>"><?php echo esc_html( $subscription->get_subscription_status_display() ); ?></span>
		</h2>
		<p class="sublium-duration">
			<?php echo esc_html( Data::get_subscription_period_strings( $billing_frequency, $billing_interval ) ); ?>
		</p>
	</div>
	<div class="sublium-right-sec">

		<?php
		do_action( 'sublium_wcs_myaccount_subscription_info_actions', $subscription, $_sub_data );

		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
		$menus = Template::get(
			'myaccount/subscription-info-menu',
			array(
				'subscription' => $subscription,
				'_sub_data'    => $_sub_data,
			),
			false
		);
		// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

		if ( false !== strpos( $menus, '<li' ) ) {
			?>
			<div class="sublium-elipssis">
				<a href="#" class="sublium-btn-ellipsis">
					<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 18 18" fill="none">
						<g clip-path="url(#clip0_4402_76021)">
							<path
								d="M9 6C8.37868 6 7.875 5.49632 7.875 4.875C7.875 4.25368 8.37868 3.75 9 3.75C9.62132 3.75 10.125 4.25368 10.125 4.875C10.125 5.49632 9.62132 6 9 6ZM9 9.85714C8.37868 9.85714 7.875 9.35346 7.875 8.73214C7.875 8.11082 8.37868 7.60714 9 7.60714C9.62132 7.60714 10.125 8.11082 10.125 8.73214C10.125 9.35346 9.62132 9.85714 9 9.85714ZM7.875 12.5893C7.875 13.2106 8.37868 13.7143 9 13.7143C9.62132 13.7143 10.125 13.2106 10.125 12.5893C10.125 11.968 9.62132 11.4643 9 11.4643C8.37868 11.4643 7.875 11.968 7.875 12.5893Z"
								fill="#0073AA"/>
						</g>
						<defs>
							<clipPath id="clip0_4402_76021">
								<rect width="18" height="18" fill="white"/>
							</clipPath>
						</defs>
					</svg>
				</a>
				<?php echo wp_kses_post( $menus ); ?>
			</div>
		<?php } ?>
	</div>
</div>
