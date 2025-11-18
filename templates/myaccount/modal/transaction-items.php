<?php
/**
 * Template for displaying transaction items
 *
 * @package Sublium
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
use Sublium_WCS\Includes\Helpers\Language;
/**
 * Represents the collection of orders in the system.
 *
 * This variable typically contains data regarding customer orders,
 * including details such as order id, customer information,
 * item descriptions, quantity, price, status, and other related information.
 *
 * The structure and content of the variable may vary based on the application context.
 *
 * @var $orders []
 * @var $order WC_Order
 */
if ( ! is_array( $orders ) ) {
	return;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are scoped locally.
foreach ( $orders as $order ) :
	$status_class = '';
	$order_status = $order->get_status();
	switch ( $order_status ) {
		case 'completed':
		case 'processing':
			$status_class = 'sublium-active';
			$status_text  = Language::get_translation( 'paid' );
			break;
		case 'failed':
			$status_class = 'sublium-error';
			$status_text  = Language::get_translation( 'failed' );
			break;
		case 'pending':
			$status_class = 'sublium-onhold';
			$status_text  = Language::get_translation( 'pending' );
			break;
		default:
			$status_class = 'sublium-status-' . $order_status;
			$status_text  = wc_get_order_status_name( $order_status );
	}
	?>
	<tr>
		<td><a href="<?php echo esc_url( $order->get_view_order_url() ); ?>">#<?php echo esc_html( $order->get_order_number() ); ?></a></td>
		<td><?php echo esc_html( $order->get_transaction_id() ?: '-' ); ?></td>
		<td><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></td>
		<td>
			<?php
			$date_created = $order->get_date_created();
			if ( $date_created ) {
				echo esc_html( $date_created->date_i18n( 'F j Y' ) );
			}
			?>
		</td>
		<td><span class="sublium-status <?php echo esc_attr( $status_class ); ?>"> <?php echo esc_html( $status_text ); ?></span></td>
	</tr>
<?php endforeach; ?>
<?php
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
