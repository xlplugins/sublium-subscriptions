<?php
declare(strict_types=1);

namespace Sublium_WCS\Admin;

use Sublium_WCS\Includes\Main\Sandbox_Mode;
use Sublium_WCS\Includes\Traits\Instance;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * Class Sandbox_Notice
 *
 * Displays admin notices when sandbox mode is active and handles
 * user actions (mark as live, whitelist, dismiss).
 *
 * @package Sublium_WCS\Admin
 * @since 1.0.0
 */
class Sandbox_Notice {
	use Instance;

	/**
	 * Transient key for user dismissal
	 */
	const DISMISS_TRANSIENT_KEY = 'sublium_sandbox_notice_dismissed_';

	/**
	 * Nonce action names
	 */
	const NONCE_ACTION_WHITELIST     = 'sublium_sandbox_whitelist';
	const NONCE_ACTION_WHITELIST_24H = 'sublium_sandbox_whitelist_24h';
	const NONCE_ACTION_DISMISS       = 'sublium_sandbox_dismiss';

	/**
	 * Constructor
	 */
	private function __construct() {
		add_action( 'admin_notices', array( $this, 'display_notice' ) );
		add_action( 'admin_init', array( $this, 'handle_actions' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_styles' ) );
	}

	/**
	 * Display the sandbox mode notice
	 *
	 * @return void
	 */
	public function display_notice() {
		// Check if user has permission
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$sandbox = Sandbox_Mode::get_instance();

		// Check if sandbox mode is active (includes domain validation)
		if ( ! $sandbox->is_sandbox_mode() ) {
			return;
		}

		// Check if user has dismissed the notice
		$user_id = get_current_user_id();
		if ( get_transient( self::DISMISS_TRANSIENT_KEY . $user_id ) ) {
			return;
		}

		// Get configuration for display
		$config         = $sandbox->get_config();
		$current_domain = $config['current_domain'];
		$main_domain    = $config['main_domain'];
		$is_forced      = $config['is_forced'];
		$sandbox_since  = $config['sandbox_since'];

		// Check if manually enabled (not by domain detection)
		$is_manually_enabled = $sandbox->is_manually_enabled();
		$is_domain_mismatch  = $sandbox->is_sandbox_by_domain_mismatch();

		$sandbox_duration = '';
		if ( $sandbox_since > 0 ) {
			$duration         = time() - $sandbox_since;
			$sandbox_duration = human_time_diff( $sandbox_since, time() );
		}

		?>
		<div class="notice notice-warning is-dismissible sublium-sandbox-notice" style="border-left-color: #f0ad4e; padding: 15px;">
			<h3 style="margin-top: 0;">
				<span class="dashicons dashicons-warning" style="color: #f0ad4e; margin-right: 5px;"></span>
				<?php esc_html_e( 'Sandbox Mode is Active', 'sublium-subscriptions-for-woocommerce' ); ?>
			</h3>

			<?php if ( $is_manually_enabled ) : ?>
				<p>
					<?php
					echo wp_kses_post(
						sprintf(
							/* translators: %s: Link to settings page */
							__( 'Sandbox mode has been manually enabled via settings. <a href="%s">Go to Settings</a> to disable it.', 'sublium-subscriptions-for-woocommerce' ),
							esc_url( admin_url( 'admin.php?page=sublium&path=/settings/advanced' ) )
						)
					);
					?>
				</p>
			<?php elseif ( $is_domain_mismatch ) : ?>
				<p>
					<strong><?php esc_html_e( '⚠️ Domain Mismatch Detected (Auto-Protection Active)', 'sublium-subscriptions-for-woocommerce' ); ?></strong>
				</p>
				<p>
					<?php
					echo wp_kses_post(
						sprintf(
							/* translators: 1: Current domain, 2: Main/live domain */
							__( 'This site is running on <strong>%1$s</strong> but your primary production domain is <strong>%2$s</strong>. Sandbox Mode has been automatically activated to protect your live customers.', 'sublium-subscriptions-for-woocommerce' ),
							esc_html( $current_domain ),
							esc_html( $main_domain )
						)
					);
					?>
				</p>
			<?php endif; ?>

			<p>
				<strong><?php esc_html_e( 'The following operations are paused:', 'sublium-subscriptions-for-woocommerce' ); ?></strong>
			</p>
			<ul style="list-style: disc; margin-left: 20px;">
				<li><?php esc_html_e( 'Subscription renewals (automatic & manual)', 'sublium-subscriptions-for-woocommerce' ); ?></li>
				<li><?php esc_html_e( 'Dunning / payment retry flows', 'sublium-subscriptions-for-woocommerce' ); ?></li>
				<li><?php esc_html_e( 'Pre-renewal email notifications', 'sublium-subscriptions-for-woocommerce' ); ?></li>
			</ul>

			<?php if ( $sandbox_duration ) : ?>
				<p style="margin-bottom: 15px;">
					<em>
						<?php
						echo wp_kses_post(
							sprintf(
								/* translators: %s: Duration in human-readable format */
								__( 'Sandbox mode has been active for %s.', 'sublium-subscriptions-for-woocommerce' ),
								'<strong>' . esc_html( $sandbox_duration ) . '</strong>'
							)
						);
						?>
					</em>
				</p>
			<?php endif; ?>

			<?php if ( $is_forced ) : ?>
				<div class="notice notice-info inline" style="padding: 10px; margin: 15px 0;">
					<p style="margin: 0;">
						<strong><?php esc_html_e( 'Note:', 'sublium-subscriptions-for-woocommerce' ); ?></strong>
						<?php esc_html_e( 'Sandbox mode is controlled by the SUBLIUM_WCS_SANDBOX_MODE constant in your wp-config.php file. Remove or set it to false to allow manual control.', 'sublium-subscriptions-for-woocommerce' ); ?>
					</p>
				</div>
			<?php endif; ?>

			<div class="sublium-sandbox-actions" style="margin-top: 15px;">
				<?php if ( ! $is_forced ) : ?>

					<?php if ( $is_domain_mismatch ) : ?>
					<!-- Domain mismatch actions -->
					<form method="post" style="display: inline-block; margin-right: 10px;">
						<?php wp_nonce_field( self::NONCE_ACTION_WHITELIST, 'sublium_sandbox_nonce' ); ?>
						<input type="hidden" name="sublium_sandbox_action" value="whitelist">
						<button type="submit" class="button button-primary">
							<?php esc_html_e( 'Whitelist This Domain (Permanent)', 'sublium-subscriptions-for-woocommerce' ); ?>
						</button>
					</form>

					<form method="post" style="display: inline-block; margin-right: 10px;">
						<?php wp_nonce_field( self::NONCE_ACTION_WHITELIST_24H, 'sublium_sandbox_nonce' ); ?>
						<input type="hidden" name="sublium_sandbox_action" value="whitelist_24h">
						<button type="submit" class="button">
							<?php esc_html_e( 'Whitelist for 24 Hours', 'sublium-subscriptions-for-woocommerce' ); ?>
						</button>
					</form>
					<?php endif; ?>

					<?php if ( $is_manually_enabled ) : ?>
					<!-- Settings button for manually enabled mode -->
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=sublium-settings' ) ); ?>" class="button button-primary" style="margin-right: 10px;">
						<?php esc_html_e( 'Go to Settings', 'sublium-subscriptions-for-woocommerce' ); ?>
					</a>
					<?php endif; ?>
				<?php endif; ?>

				<form method="post" style="display: inline-block;">
					<?php wp_nonce_field( self::NONCE_ACTION_DISMISS, 'sublium_sandbox_nonce' ); ?>
					<input type="hidden" name="sublium_sandbox_action" value="dismiss">
					<button type="submit" class="button">
						<?php esc_html_e( 'Dismiss Notice (24h)', 'sublium-subscriptions-for-woocommerce' ); ?>
					</button>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Handle admin actions from the notice buttons
	 *
	 * @return void
	 */
	public function handle_actions() {
		// Check user permission
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$action = filter_input( INPUT_POST, 'sublium_sandbox_action', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		// Check if action is set
		if ( ! isset( $action ) ) {
			return;
		}

		// Verify nonce based on action
		$nonce_action = '';
		switch ( $action ) {
			case 'whitelist':
				$nonce_action = self::NONCE_ACTION_WHITELIST;
				break;
			case 'whitelist_24h':
				$nonce_action = self::NONCE_ACTION_WHITELIST_24H;
				break;
			case 'dismiss':
				$nonce_action = self::NONCE_ACTION_DISMISS;
				break;
			default:
				return;
		}

		$nonce = filter_input( INPUT_POST, 'sublium_sandbox_nonce', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		if ( ! isset( $nonce ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), $nonce_action ) ) {
			wp_die( esc_html__( 'Security check failed. Please try again.', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$sandbox = Sandbox_Mode::get_instance();
		$user_id = get_current_user_id();
		$success = false;
		$message = '';

		switch ( $action ) {
			case 'whitelist':
				$success = $sandbox->whitelist_current_domain( $user_id );
				$message = $success
					? __( 'Current domain has been permanently whitelisted. Sandbox mode disabled.', 'sublium-subscriptions-for-woocommerce' )
					: __( 'Failed to whitelist domain.', 'sublium-subscriptions-for-woocommerce' );
				break;

			case 'whitelist_24h':
				// Add domain to temporary whitelist using transient
				$current_domain = $sandbox->get_current_domain();
				set_transient( 'sublium_temp_whitelist_' . md5( $current_domain ), $current_domain, 24 * HOUR_IN_SECONDS );
				$success = true;
				$message = __( 'Domain temporarily whitelisted for 24 hours. Sandbox mode disabled temporarily.', 'sublium-subscriptions-for-woocommerce' );
				break;

			case 'dismiss':
				// Set transient for 24 hours
				set_transient( self::DISMISS_TRANSIENT_KEY . $user_id, true, 24 * HOUR_IN_SECONDS );
				$success = true;
				$message = __( 'Sandbox mode notice dismissed for 24 hours.', 'sublium-subscriptions-for-woocommerce' );
				break;
		}

		// Add admin notice
		if ( $success ) {
			add_settings_error(
				'sublium_sandbox',
				'sublium_sandbox_success',
				$message,
				'success'
			);
		} else {
			add_settings_error(
				'sublium_sandbox',
				'sublium_sandbox_error',
				$message,
				'error'
			);
		}

		// Store notices in transient for display after redirect
		set_transient( 'sublium_sandbox_admin_notices', get_settings_errors( 'sublium_sandbox' ), 30 );

		// Redirect to remove POST data
		$redirect_url = remove_query_arg( array( 'sublium_sandbox_action', 'sublium_sandbox_nonce' ) );
		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Enqueue admin styles for the notice
	 *
	 * @return void
	 */
	public function enqueue_styles(): void {
		// Only enqueue if sandbox is active (with domain validation)
		$sandbox = Sandbox_Mode::get_instance();
		if ( ! $sandbox->is_sandbox_mode() ) {
			return;
		}

		// Inline styles
		$custom_css = '
			.sublium-sandbox-notice {
				position: relative;
			}
			.sublium-sandbox-notice h3 {
				font-size: 16px;
				display: flex;
				align-items: center;
			}
			.sublium-sandbox-notice .dashicons {
				font-size: 20px;
				width: 20px;
				height: 20px;
			}
			.sublium-sandbox-actions button {
				margin-bottom: 5px;
			}
		';
		wp_add_inline_style( 'wp-admin', $custom_css );
	}
}

