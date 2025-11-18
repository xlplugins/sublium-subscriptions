<?php

/**
 * Template for displaying subscription info menu
 *
 * @package Sublium
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
use Sublium_WCS\Includes\Helpers\Template;
use Sublium_WCS\Includes\Helpers\Language;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
$parent_order_id = $subscription->get_parent_order_id();
/**
 * @var \Sublium_WCS\Includes\Controller\Subscriptions\Subscription $subscription
 * @var array $_sub_data
 */
$order_url = wc_get_endpoint_url( 'view-order', $parent_order_id, wc_get_page_permalink( 'myaccount' ) );
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
	<ul class="sublium-menu-ellipsis">
		<?php
		do_action( 'sublium_wcs_myaccount_subscription_info_ellispse_actions', $subscription, $_sub_data );
		// Add Change Payment Method action
		if ( $subscription->can_change_payment_method() ) {
			?>
			<li>
				<a href="<?php echo esc_url( add_query_arg( 'change_payment_method', $subscription->get_id(), wc_get_account_endpoint_url( 'add-payment-method' ) ) ); ?>" class="sublium-change-payment-method">
					<?php echo esc_html( Language::get_translation( 'change-payment-method' ) ); ?>
				</a>
			</li>
			<?php
		}
		?>
		<li><a href="<?php echo esc_url( $order_url ); ?>"><?php echo esc_html( Language::get_translation( 'view-orders' ) ); ?></a>			</li>
		<?php
		if ( $subscription->can_cancel() ) {
			?>
			<li>
				<a href="#" class="sublium-openModalBtn"><?php echo esc_html( Language::get_translation( 'cancel' ) ); ?></a>
				<?php Template::get( 'myaccount/modal/cancel-subscription', $_sub_data ); ?>
			</li>
			<?php
		}
		?>
	</ul>
<?php
