<?php

namespace Sublium_WCS\Includes\Main;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\Payment_Gateway;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;
/**
 * Class for managing payment gateways in the system.
 *
 * This class handles the initialization and registration of supported
 * payment gateways in WooCommerce, as well as filtering available gateways
 * and managing their setup based on configuration settings.
 *
 * @since 1.0.0
 */
class Gateways {
	use Instance;

	/**
	 * @var array List of registered gateways.
	 */
	private $gateways = array();

	/**
	 * Constructor - sets up hooks and filters for payment gateways.
	 *
	 * This method initializes the necessary filter for available payment gateways
	 * and ensures that the gateway configuration is loaded when WooCommerce is set up.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'filter_supported_gateways' ), 10, 1 );

		// Stripe hook on connect state
		add_filter( 'fkwcs_app_localize_vars', array( $this, 'may_update_setting_redirect_to_plan' ) );
		add_filter( 'fkwcs_stripe_connect_redirect_url', array( $this, 'maybe_redirect_to_plan_page_on_error' ) );

		// Hide save card checkbox when cart contains Sublium subscription
		add_filter( 'fkwcs_stripe_display_save_payment_method_checkbox', array( $this, 'control_checkbox_visibility' ), 999 );
		add_filter( 'fkwcsq_square_display_save_payment_method_checkbox', array( $this, 'control_checkbox_visibility' ), 999 );
		add_filter( 'fkwcs_stripe_cashapp_display_save_payment_method_checkbox', array( $this, 'control_checkbox_visibility' ), 999 );
		add_filter( 'fkwcs_stripe_ach_display_save_payment_method_checkbox', array( $this, 'control_checkbox_visibility' ), 999 );

		// hooks for update subscription after dispute
		// stripe
		add_action( 'fkwcs_charge_dispute_created', array( $this, 'update_subscription_after_dispute_created' ) );
		add_action( 'fkwcs_charge_dispute_closed', array( $this, 'payment_update_subscription_dispute_closed' ) );
		// //sqre
		add_action( 'fkwcsq_dispute_created', array( $this, 'update_subscription_after_dispute_created' ) );
		add_action( 'fkwcsq_dispute_state_updated', array( $this, 'payment_update_subscription_dispute_closed' ) );
		// //paypal
		add_action( 'fkwcppcp_dispute_created', array( $this, 'update_subscription_after_dispute_created' ) );
		add_action( 'fkwcppcp_dispute_resolved', array( $this, 'fkwcppcp_payment_update_subscription_dispute_closed' ) );
	}

	private function get_supported_gateways() {
		return array(
			'fkwcs_stripe'            => 'Sublium_WCS\Includes\Controller\Gateways\FkStripe',
			'fkwcs_stripe_google_pay' => 'Sublium_WCS\Includes\Controller\Gateways\FkStripeGooglePay',
			'fkwcs_stripe_apple_pay'  => 'Sublium_WCS\Includes\Controller\Gateways\FkStripeApplePay',
			'fkwcs_stripe_sepa'       => 'Sublium_WCS\Includes\Controller\Gateways\FkStripeSepa',
			'fkwcs_stripe_cashapp'    => 'Sublium_WCS\Includes\Controller\Gateways\FkStripeCashApp',
			'fkwcs_stripe_ach'        => 'Sublium_WCS\Includes\Controller\Gateways\FkStripeACH',
			'fkwcppcp_paypal'         => 'Sublium_WCS\Includes\Controller\Gateways\FunnelkitPaypal',
			'fkwcsq_square'           => 'Sublium_WCS\Includes\Controller\Gateways\FkSquare',
			// 'fkwc_mollie'             => 'Sublium_WCS\Includes\Controller\Gateways\Mollie',
		);
	}


	/**
	 * Initiates the supported payment gateways.
	 *
	 * This method checks if the available payment gateways in WooCommerce match
	 * the supported ones, and if they are enabled, it registers them in the system.
	 *
	 * @param \WC_Payment_Gateways $wc_gateways The WooCommerce payment gateways instance.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function maybe_initiate_gateways( $wc_gateways ) {
		$gateways = $this->get_supported_gateways();
		foreach ( $wc_gateways->payment_gateways as $gateway ) {
			if ( array_key_exists( $gateway->id, $gateways ) ) {
				if ( 'yes' === $gateway->enabled ) {
					$this->register_gateway( $gateway->id, $gateways[ $gateway->id ] );
				}
			}
		}
	}

	/**
	 * Registers a payment gateway in the system.
	 *
	 * This method adds the gateway to the system by initializing the class
	 * associated with the gateway ID and sets up necessary hooks.
	 *
	 * @param string $id The ID of the gateway being registered.
	 * @param string $class The class name of the gateway to register.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private function register_gateway( $id, $class ) {
		try {
			$gateway_instance      = new $class();
			$this->gateways[ $id ] = $gateway_instance;

			// Add hooks for gateway-specific checkbox display and handling
			if ( method_exists( $gateway_instance, 'display_update_subs_payment_checkout' ) ) {
				// Hook into the add payment method form bottom
				add_action( 'woocommerce_add_payment_method_form_bottom', array( $gateway_instance, 'display_update_subs_payment_checkout' ) );
			}

			if ( method_exists( $gateway_instance, 'handle_add_payment_method_success' ) ) {
				add_action( 'sublium_wcs_add_payment_method_' . $id . '_success', array( $gateway_instance, 'handle_add_payment_method_success' ), 10 );
			}
		} catch ( \Exception | \Error $e ) {

		}
	}


	/**
	 * @param $id
	 *
	 * @return Payment_Gateway
	 */
	public function get_gateway( $id ) {
		/**
		 * Ensure that the gateways are loaded before trying to access them.
		 */
		if ( empty( $this->gateways ) ) {
			WC()->payment_gateways()->get_available_payment_gateways();
		}
		if ( ! isset( $this->gateways[ $id ] ) ) {
			return null;
		}

		return $this->gateways[ $id ];
	}

	/**
	 * Check if the current request is a pay_for_order with a subscription plan
	 *
	 * @return bool True if pay_for_order with plan, false otherwise
	 * @since 1.0.0
	 */
	private function is_pay_for_order_with_plan() {
		// Check if this is a pay_for_order request
		// This is a public pay_for_order URL, nonce verification not required
		$pay_for_order = filter_input( INPUT_GET, 'pay_for_order', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		$order_key     = filter_input( INPUT_GET, 'key', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		if ( empty( $pay_for_order ) || empty( $order_key ) ) {
			return false;
		}
		$order_id = wc_get_order_id_by_order_key( $order_key );
		if ( ! $order_id ) {
			return false;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return false;
		}

		// Check if order has subscription metadata
		$subscription_id = $order->get_meta( '_sublium_wcs_subscription_id' );
		return ! empty( $subscription_id );
	}

	/**
	 * Filters the supported payment gateways.
	 *
	 * This function filters the available gateways in WooCommerce to ensure only
	 * supported gateways are displayed.
	 *
	 * @param array $gateways The available gateways in WooCommerce.
	 *
	 * @return array Filtered list of supported gateways.
	 * @since 1.0.0
	 */
	public function filter_supported_gateways( $available_gateways ) {
		// Check if cart contains plan
		$cart_contains_plan = Cart::get_instance()->cart_contains_plan();

		// Check if this is a pay_for_order request and order contains plan
		$is_pay_for_order_with_plan = $this->is_pay_for_order_with_plan();

		// If neither cart contains plan nor pay_for_order with plan, return all gateways
		if ( ! $cart_contains_plan && ! $is_pay_for_order_with_plan ) {
			return $available_gateways;
		}

		return array_filter(
			$available_gateways,
			function ( $gateway ) {
				return array_key_exists( $gateway->id, $this->gateways );
			},
			ARRAY_FILTER_USE_BOTH
		);
	}

	/**
	 * Pull Payment Token of user
	 *
	 * This function filters pull the payment saved from token table using user_id,gateway_id. etc
	 *
	 * @param array $args Search Argument
	 *
	 * @return array
	 * @since 1.0.0
	 */
	public function get_payment_tokens( $args = array() ) {
		global $wpdb;

		$default_args = array(
			'user_id'    => 0,
			'gateway_id' => '',
			'token'      => '',
		);

		$args = wp_parse_args( $args, $default_args );

		$where        = array( '1=1' );
		$prepare_args = array();

		if ( ! empty( $args['user_id'] ) ) {
			$where[]        = 't.user_id = %d';
			$prepare_args[] = esc_sql( $args['user_id'] );
		}

		if ( ! empty( $args['gateway_id'] ) ) {
			$where[]        = 't.gateway_id = %s';
			$prepare_args[] = esc_sql( $args['gateway_id'] );
		}

		if ( ! empty( $args['token'] ) ) {
			$where[]        = 't.token = %s';
			$prepare_args[] = esc_sql( $args['token'] );
		}
		//@codingStandardsIgnoreStart
		$query = $wpdb->prepare( "SELECT t.*, GROUP_CONCAT(CONCAT(tm.meta_key, ':::', tm.meta_value) SEPARATOR '|||') as meta_data
      FROM {$wpdb->prefix}woocommerce_payment_tokens t
      LEFT JOIN {$wpdb->prefix}woocommerce_payment_tokenmeta tm ON t.token_id = tm.payment_token_id
      WHERE " . implode( ' AND ', $where ) . "
      GROUP BY t.token_id
      ORDER BY t.token_id DESC limit 1", $prepare_args ); //phpcs:ignore WordPress.DB.PreparedSQL.UnfinishedPrepare
		//@codingStandardsIgnoreEnd

		$results = $wpdb->get_results( $query ); //phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		// Format the results to include meta as array
		$f_results = array_map(
			function ( $token ) {
				$token_data = (array) $token;
				$meta       = array();

				// Convert meta-string to array
				if ( ! empty( $token->meta_data ) ) {
						$meta_pairs = explode( '|||', $token->meta_data );
					foreach ( $meta_pairs as $pair ) {
						list( $key, $value ) = explode( ':::', $pair );
						$meta[ $key ]        = $value;
					}
				}

				unset( $token_data['meta_data'] );
				$token_data['meta'] = $meta;

				return (object) $token_data;
			},
			$results
		);

		return ! empty( $f_results ) && is_array( $f_results ) ? (array) $f_results[0] : array();
	}

	/**
	 * Gets plugin installation and activation status
	 *
	 * @param string $plugin_basename Plugin basename (e.g., 'plugin-name/plugin.php').
	 * @return array Plugin status data.
	 */
	private function get_plugin_status( $plugin_basename ) {
		// Ensure admin files are available
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$all_plugins      = get_plugins();
		$install_status   = array_key_exists( $plugin_basename, $all_plugins );
		$active_status    = $install_status && is_plugin_active( $plugin_basename );
		$configure_status = $install_status && isset( $all_plugins[ $plugin_basename ]['Version'] );

		return array(
			'installed'   => $install_status,
			'activated'   => $active_status,
			'configured'  => $configure_status,
			'plugin_data' => $install_status ? $all_plugins[ $plugin_basename ] : null,
		);
	}

	public function get_available_gateways_data( $is_rest = true ) {
		$supported_gateways = $this->get_supported_gateways();
		$available_gateways = array();
		foreach ( $supported_gateways as $gateway ) {
			if ( class_exists( $gateway ) && is_subclass_of( $gateway, Payment_Gateway::class ) ) {
				$instance = new $gateway();

				if ( ! $instance->is_main_gateway() ) {
					continue;
				}

				$status_data  = method_exists( $instance, 'get_plugin_base_file' ) ? $this->get_plugin_status( $instance->get_plugin_base_file() ) : array();
				$connect_url  = '';
				$settings_url = '';
				$status       = 'not_installed';
				if ( ! empty( $status_data ) && ! empty( $status_data['installed'] ) ) {
					if ( ! empty( $status_data['activated'] ) ) {
						$is_connected = method_exists( $instance, 'is_connected' ) ? $instance->is_connected() : false;
						if ( $is_connected ) {
							$status       = 'connected';
							$settings_url = method_exists( $instance, 'get_settings_url' ) ? $instance->get_settings_url() : '';
						} else {
							$connect_url = method_exists( $instance, 'get_connect_url' ) ? $instance->get_connect_url() : '';
							set_transient( 'sublium_gateway_connect_link_' . $instance->get_id(), array( current_time( 'mysql' ) ), MINUTE_IN_SECONDS * 5 ); // Cache for 5 mins
							$status = 'not_connected';
						}
					} else {
						$status = 'installed';
					}
				}

				// Get WordPress.org plugin slug from Plugin_Info if available
				$wp_slug         = '';
				$plugin_basename = method_exists( $instance, 'get_plugin_base_file' ) ? $instance->get_plugin_base_file() : '';
				if ( ! empty( $plugin_basename ) ) {
					// Map plugin basename to WordPress.org slug using Plugin_Info from Ajax\Plugins
					$plugin_info_map = array(
						'cart-for-woocommerce/plugin.php' => 'cart-for-woocommerce',
						'funnelkit-stripe-woo-payment-gateway/funnelkit-stripe-woo-payment-gateway.php' => 'funnelkit-stripe-woo-payment-gateway',
						'funnelkit-payment-gateway-square-for-woocommerce/funnelkit-square.php' => 'funnelkit-payment-gateway-square-for-woocommerce',
						'funnelkit-payment-gateway-paypal-for-woocommerce/funnelkit-paypal.php' => 'funnelkit-payment-gateway-paypal-for-woocommerce',
						'mollie-payments-for-woocommerce/mollie-payments-for-woocommerce.php' => 'mollie-payments-for-woocommerce',
					);
					$wp_slug         = isset( $plugin_info_map[ $plugin_basename ] ) ? $plugin_info_map[ $plugin_basename ] : '';
				}

				$available_gateways[ $instance->get_id() ] = array(
					'key'             => $instance->get_id(),
					'title'           => $instance->get_title(),
					'description'     => $instance->get_description(),
					'status'          => $status,
					'connect_url'     => $connect_url,
					'settings_url'    => $settings_url,
					'icon'            => $instance->get_icon(),
					'banner_link'     => $instance->is_main_gateway_banner_link(),
					'tags'            => $instance->get_tags(),
					'notice'          => $instance->get_notice(),
					'is_pro'          => $instance->is_pro,
					'priority'        => isset( $instance->priority ) ? $instance->priority : 999,
					'is_external'     => isset( $instance->is_external ) ? $instance->is_external : false,
					'install_link'    => isset( $instance->install_link ) ? $instance->install_link : '',
					'plugin_basename' => $plugin_basename,
					'wp_slug'         => $wp_slug,
				);
			}
		}
		return $available_gateways;
	}

	/**
	 * Get connect link for a specific gateway
	 *
	 * @param string $slug The slug of the gateway.
	 *
	 * @return string The connect link for the gateway.
	 */
	public function get_gateway_connect_link( $slug ) {
		$supported_gateways = $this->get_supported_gateways();
		if ( ! array_key_exists( $slug, $supported_gateways ) ) {
			return '';
		}
		if ( class_exists( $supported_gateways[ $slug ] ) && is_subclass_of( $supported_gateways[ $slug ], Payment_Gateway::class ) ) {
			$instance = new $supported_gateways[ $slug ]();
			if ( method_exists( $instance, 'get_connect_url' ) ) {
				set_transient( 'sublium_gateway_connect_link_' . $slug, array( current_time( 'mysql' ) ), MINUTE_IN_SECONDS * 5 ); // Cache for 5 mins

				return $instance->get_connect_url();
			}
		}

		return '';
	}


	/**
	 * Redirect to plan page on connect
	 *
	 * @param string $url The URL to redirect to.
	 *
	 * @return array
	 */
	public function may_update_setting_redirect_to_plan( $data ) {
		$stripe_transient = get_transient( 'sublium_gateway_connect_link_fkwcs_stripe' );
		if ( empty( $stripe_transient ) ) {
			return $data;
		}

		$data['settings_link'] = admin_url( 'admin.php?page=sublium&path=/plans' );

		return $data;
	}

	/**
	 * Redirect to plan page on error
	 *
	 * @param string $url The URL to redirect to.
	 *
	 * @return string
	 */
	public function maybe_redirect_to_plan_page_on_error( $url ) {
		$stripe_transient = get_transient( 'sublium_gateway_connect_link_fkwcs_stripe' );
		$error_param      = filter_input( INPUT_GET, 'error', FILTER_SANITIZE_FULL_SPECIAL_CHARS );

		if ( empty( $stripe_transient ) || empty( $error_param ) ) {
			return $url;
		}

		return admin_url( '?page=sublium&path=/payment-gateways&gateway_connect_failed=fkwcs_stripe' );
	}

	/**
	 * Control the visibility of save payment method checkbox
	 *
	 * @param bool $is_show Whether to show the checkbox
	 * @return bool Whether to show the checkbox
	 * @since 1.0.0
	 */
	public function control_checkbox_visibility( $is_show ) {
		$cart_contains_plan = Cart::get_instance()->cart_contains_plan();

		$is_pay_for_order_with_plan = $this->is_pay_for_order_with_plan();

		if ( $cart_contains_plan || $is_pay_for_order_with_plan ) {
			return false;
		}

		return $is_show;
	}

	/**
	 * Update subscription after dispute
	 * if status us true then update the subscription to active
	 * if status is false then update the subscription to cancelled
	 *
	 * @param object $dispute Dispute object.
	 * @param object $order Order object.
	 *
	 * @return bool
	 *
	 * @since 1.0.0
	 */
	public function update_subscription_after_dispute_created( $dispute, $order ) {
		$this->update_subscription_after_dispute( $order, Subscription::STATUSES['DISPUTED'] );
	}

	/**
	 * Update subscription after dispute dispute closed
	 * if status us true then update the subscription to active
	 * if status is false then update the subscription to cancelled
	 *
	 * @param object $dispute Dispute object.
	 * @param object $order Order object.
	 * @param string $status Status of the dispute- lost, won
	 *
	 * @return void
	 *
	 * @since 1.0.0
	 */
	public function payment_update_subscription_dispute_closed( $dispute, $order, $status = '' ) {
		if ( $status === 'won' ) {
			$this->update_subscription_after_dispute( $order, Subscription::STATUSES['ACTIVE'] );
		}
	}

	/**
	 * Update subscription after dispute- for paypal- dispute closed
	 * if status us true then update the subscription to active
	 * if status is false then update the subscription to cancelled
	 *
	 * @param object $dispute Dispute object.
	 * @param object $order Order object.
	 * @param string $status Status of the dispute- RESOLVED or else
	 *
	 * @return void
	 *
	 * @since 1.0.0
	 */
	public function fkwcppcp_payment_update_subscription_dispute_closed( $dispute, $order, $status = '' ) {
		if ( $status === 'RESOLVED' ) {
			$this->update_subscription_after_dispute( $order, Subscription::STATUSES['ACTIVE'] );
		}
	}

	/**
	 * Update subscription after dispute
	 * if status us true then update the subscription to active
	 * if status is false then update the subscription to cancelled
	 *
	 * @param object $order Order object.
	 * @param int    $status Status of the dispute.
	 *
	 * @return bool
	 *
	 * @since 1.0.0
	 */
	protected function update_subscription_after_dispute( $order, $status = 0 ) {
		if ( ! $order || ! $order instanceof \WC_Order ) {
			return false;
		}
		$subscriptions = sublium_get_subscriptions_for_order( $order, true );
		if ( empty( $subscriptions ) ) {
			return false;
		}

		$dispaute_status = '';
		switch ( $status ) {
			case Subscription::STATUSES['ACTIVE']:
				$dispaute_status = __( 'won', 'sublium-subscriptions-for-woocommerce' );
				break;
			case Subscription::STATUSES['DISPUTED']:
				$dispaute_status = __( 'created', 'sublium-subscriptions-for-woocommerce' );
				break;
		}

		foreach ( $subscriptions as $subscription ) {
			$data = array(
				'user_type' => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
				// translators: %1$s: dispute status, %2$s: subscription ID.
				'desc'      => sprintf( __( 'Subscription Status Updated after dispute %1$s for Subscription ID #%2$s', 'sublium-subscriptions-for-woocommerce' ), $dispaute_status, $subscription->get_id() ),
			);
			$subscription->update_status( $status, $data );
		}
		return true;
	}
}
