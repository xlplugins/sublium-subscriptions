<?php
/**
 * Template for displaying transaction paginations
 *
 * @package Sublium
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
use Sublium_WCS\Includes\Helpers\Language;
/**
 * @var $total_pages integer;
 * @var $subscription \Sublium_WCS\Includes\Controller\Subscriptions\Subscription
 * @var $current_page integer;
 * @var $per_page integer;
 * @var $all_orders integer;
 * @var $total_orders integer;
 */

?>
	<div class="sublium-pagination-container" data-subscription-id="<?php echo esc_attr( $subscription->get_id() ); ?>" data-total-order="<?php echo esc_attr( $total_orders ); ?>" data-total-pages="<?php echo esc_attr( $total_pages ); ?>" >
		<div class="sublium-pagination-left">
							<span class="sublium-page-number">
								<?php
								// Ensure we show meaningful page info even for single pages
                                // phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
								$display_total_pages  = max( 1, $total_pages );
								$display_current_page = max( 1, $current_page );
                                // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
								printf( esc_html( Language::get_translation( 'page-d-of-d' ) ), esc_html( $display_current_page ), esc_html( $display_total_pages ) );
								?>
							</span>
			<button class="sublium-pagination-button <?php echo $current_page <= 1 || $total_pages <= 1 ? 'disabled' : ''; ?>"
					data-page="<?php echo intval( max( 1, $current_page - 1 ) ); ?>"
					<?php echo $current_page <= 1 || $total_pages <= 1 ? 'disabled' : ''; ?>>
				<span class="dashicons dashicons-arrow-left-alt"></span>
			</button>
			<button class="sublium-pagination-button <?php echo $current_page >= $total_pages || $total_pages <= 1 ? 'disabled' : ''; ?>"
					data-page="<?php echo intval( min( $total_pages, $current_page + 1 ) ); ?>"
					<?php echo $current_page >= $total_pages || $total_pages <= 1 ? 'disabled' : ''; ?>>
				<span class="dashicons dashicons-arrow-right-alt"></span>
			</button>
		</div>
		<div class="sublium-pagination-right">
			<select class="sublium-per-page" data-subscription-id="<?php echo esc_attr( $subscription->get_id() ); ?>">
				<option value="3" <?php selected( $per_page, 3 ); ?>>3</option>
				<option value="10" <?php selected( $per_page, 10 ); ?>>10</option>
				<option value="20" <?php selected( $per_page, 20 ); ?>>20</option>
				<option value="30" <?php selected( $per_page, 30 ); ?>>30</option>
			</select>
			<span><?php echo esc_html( Language::get_translation( 'per-page' ) ); ?></span>
		</div>
	</div>
