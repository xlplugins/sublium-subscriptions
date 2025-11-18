<?php
/**
 * Template for displaying subscription items action
 *
 * @package Sublium
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
use Sublium_WCS\Includes\Helpers\Language;
use Sublium_WCS\Includes\Helpers\Data;
use Sublium_WCS\Includes\Helpers\Template;

/**
 * @var $subscription \Sublium_WCS\Includes\Controller\Subscriptions\Subscription
 */
if ( Data::is_enabled( 'sublium-manage_product' ) ) {
	return;
	?>
	<!-- Actions -->
	<div class="sublium-actions">
		<ul>

			<?php
			if ( Data::is_enabled( 'can_add_products' ) ) {
				?>
				<li>
					<a href="#" class="sublium-manage-product sublium-openModalBtn"><?php echo esc_html( Language::get_translation( 'manage-product' ) ); ?></a>
					<?php Template::get( 'myaccount/modal/manage-product', array( 'subscription' => $subscription ) ); ?>
				</li>
				<?php
			}
			if ( Data::is_enabled( 'can_add_products' ) ) {
				?>
				<li>
					<a href="#" class="sublium-swap_product sublium-openModalBtn"><?php echo esc_html( Language::get_translation( 'swap-product' ) ); ?></a>
					<?php Template::get( 'myaccount/modal/swap-product', array( 'subscription' => $subscription ) ); ?>
				</li>
				<?php
			}
			?>
		</ul>
	</div>
	<?php
}

