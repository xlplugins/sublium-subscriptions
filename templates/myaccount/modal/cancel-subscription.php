<?php

/**
 * Template for displaying cancel subscription modal
 *
 * @package Sublium
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
use Sublium_WCS\Includes\Helpers\Language;

?>
<div class="sublium-modal-overlay sublium-cancel-modal sublium-cancel-subscription-modal">
	<div class="sublium-modal">
		<div class="sublium-modal-header">
			<div class="sublium-modal-title"><?php echo esc_html( Language::get_translation( 'cancel-subscription' ) ); ?></div>
			<span class="sublium-closeModalBtn"><span class="dashicons dashicons-no-alt"></span></span>
		</div>
		<div class="sublium-modal-content">
			<div class="sublium-modal-desc">
				<?php echo esc_html( Language::get_translation( 'cancel-subscription-description' ) ); ?>
			</div>
		</div>
		<div class="sublium-modal-footer">
			<div class="sublium-modal-actions">
				<a href="#" class="sublium-btn-cancel" class="closeModalBtn"><?php echo esc_html( Language::get_translation( 'cancel' ) ); ?></a>
				<a href="#" class="sublium-btn-danger sublium-cancel" data-subscription-id="<?php echo intval( $subscription->get_id() ); ?>"><span><?php echo esc_html( Language::get_translation( 'confirm' ) ); ?></span></a>
			</div>
		</div>
	</div>
</div>
