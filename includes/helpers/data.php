<?php

namespace Sublium_WCS\Includes\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Helpers\Plan as PlanHelper;
use Sublium_WCS\Includes\Helpers\Language;

class Data {
	private static $db_data = null;

	/**
	 * Get plugin all settings
	 *
	 * @return array
	 */
	public static function get_settings() {
		$db_values = self::get_db_settings();

		return wp_parse_args( $db_values, self::get_default_settings() );
	}

	/**
	 * Get database saved settings
	 *
	 * @return false|mixed|null
	 */
	public static function get_db_settings() {
		if ( is_null( self::$db_data ) ) {
			self::$db_data = \get_option( 'sublium_wcs_settings', array() );
		}

		return self::$db_data;
	}

	/**
	 * Save database saved settings
	 *
	 * @return false|mixed|null
	 */
	public static function save_db_settings( $new_settings = array() ) {
		$new_settings = array_merge( self::get_default_settings(), $new_settings );
		$updated      = \update_option( 'sublium_wcs_settings', $new_settings );

		if ( ! $updated ) {
			return false;
		}
		self::$db_data = $new_settings;

		return self::$db_data;
	}

	/**
	 * Get default settings with all values set to true
	 *
	 * @return array
	 */
	public static function get_default_settings() {
		return apply_filters(
			'sublium_wcs_default_app_settings',
			array(
				'allow_update_address'                    => true,
				'change_payment_method'                   => true,
				'cancel_limit'                            => false,
				'cancel_limit_days'                       => 0,
				'skip_limit'                              => false,
				'skip_limit_days'                         => 0,
				'one_time_purchase_label'                 => Language::get_translation( 'one-time-purchase-label' ),
				'recurring_label'                         => Language::get_translation( 'recurring-label' ),
				'subscribe_and_save_label'                => Language::get_translation( 'subscribe-and-save-label' ),
				'installments_label'                      => Language::get_translation( 'installments-label' ),
				'add_to_cart_label'                       => Language::get_translation( 'add-to-cart-label' ),
				'theme_color_p'                           => '#0073aa',
				'add_to_cart_label_installment'           => Language::get_translation( 'add-to-cart-label-installment' ),
				'wc_cart_page_upgrade_label'              => Language::get_translation( 'upgrade-to-subscription-label' ),
				'cart_page_allow_plan_switching'          => true,
				'enable_funnelkit_mini_cart_plan_switching' => true,
				'enable_order_summary_plan_switching'     => true,
				'enable_funnelkit_product_switcher_plan_switching' => true,
				'recurring_plan_switching_label'          => Language::get_translation( 'recurring-label' ),
				'subscribe_and_save_plan_switching_label' => Language::get_translation( 'subscribe-and-save-label' ),
				'installments_plan_switching_label'       => Language::get_translation( 'installments-label' ),
				'recurring_cancel'                        => false,
				'recurring_upgrade'                       => false,
				'recurring_pause'                         => true,
				'recurring_add_product'                   => false,
				'recurring_order_now'                     => true,
				'installments_order_now'                  => true,
				'subscribe_cancel'                        => false,
				'subscribe_swap'                          => false,
				'subscribe_upgrade'                       => false,
				'subscribe_pause'                         => true,
				'subscribe_skip_next'                     => true,
				'subscribe_reschedule'                    => false,
				'subscribe_add_product'                   => false,
				'subscribe_quantity'                      => false,
				'subscribe_frequency'                     => false,
				'subscribe_order_now'                     => true,
				'can_restart'                             => true,

				'retry_failed_payments'                   => 2,
				'retry_attempts'                          => array(
					1 => array(
						'frequency' => 1,
						'interval'  => 2,
					),
					2 => array(
						'frequency' => 3,
						'interval'  => 2,
					),
				),
				'upgrade_old_product_label'               => __( 'Old Product', 'sublium-subscriptions-for-woocommerce' ),
				'upgrade_new_product_label'               => __( 'New Product', 'sublium-subscriptions-for-woocommerce' ),
				'upgrade_pop_up_header'                   => __( 'Miss the Upgrade?', 'sublium-subscriptions-for-woocommerce' ),
				'upgrade_pop_up_body'                     => __( 'Are you sure you want to miss out on additional benefits?', 'sublium-subscriptions-for-woocommerce' ),
				'upgrade_pop_up_confirm_button_text'      => __( 'I don\'t want to Upgrade!', 'sublium-subscriptions-for-woocommerce' ),
				'upgrade_pop_up_show_button_text'         => __( 'Show Upgrade Offer', 'sublium-subscriptions-for-woocommerce' ),
				'upgrade_offer_title'                     => __( 'Upgrade Offer', 'sublium-subscriptions-for-woocommerce' ),
				'upgrade_offer_preview_cta'               => __( 'Proceed', 'sublium-subscriptions-for-woocommerce' ),
				'upgrade_offer_confirmation_title'        => __( 'Subscription Upgrade Summary', 'sublium-subscriptions-for-woocommerce' ),
				'upgrade_offer_confirmation_physical_product_cta' => __( 'Upgrade and Order Now', 'sublium-subscriptions-for-woocommerce' ),
				'upgrade_offer_confirmation_virtual_product_cta' => __( 'Upgrade', 'sublium-subscriptions-for-woocommerce' ),
				'upgrade_offer_confirmation_text'         => __( 'Subscription Upgraded', 'sublium-subscriptions-for-woocommerce' ),
				'upgrade_offer_confirmation_text_description' => __( 'Enjoy uninterrupted access to all your benefits!', 'sublium-subscriptions-for-woocommerce' ),
				'upgrade_offer_confirmation_cta'          => __( 'Upgrade Now', 'sublium-subscriptions-for-woocommerce' ),
				'upgrade_global_banner_content'           => __( ' Don’t Miss ! {{offer_count}} upgrade offers are available for you', 'sublium-subscriptions-for-woocommerce' ),
				'upgrade_global_banner_button_text'       => __( 'Show All Offers', 'sublium-subscriptions-for-woocommerce' ),
			)
		);
	}

	/**
	 * Check if a specific setting is enabledO   *
	 *
	 * @param string $key
	 *
	 * @return bool
	 */
	public static function is_enabled( $key ) {
		$db_data = self::get_settings();

		return $db_data[ $key ] ?? true;  // Default to true if key doesn't exist
	}


	/**
	 * Allow payment method change
	 *
	 * @return bool
	 */
	public static function allow_update_address() {
		return self::$db_data['allow_update_address'] ?? true;
	}

	public static function allow_upgrade_to_subscription( $context = '' ) {

		$allow_upgrade = false;
		if ( is_checkout() ) {
			if ( 'order_summary' === $context ) {
				$allow_upgrade = ( self::$db_data['enable_order_summary_plan_switching'] ?? false );
			} elseif ( 'product_switcher' === $context ) {
				$allow_upgrade = ( self::$db_data['enable_funnelkit_product_switcher_plan_switching'] ?? false );
			} elseif ( 'mini_cart' === $context ) {
				$allow_upgrade = ( self::$db_data['enable_funnelkit_mini_cart_plan_switching'] ?? false );
			}
			return $allow_upgrade;
		} elseif ( did_action( 'fkcart_before_item_meta' ) ) {// Funnelkit Slide Cart
			$allow_upgrade = ( self::$db_data['cart_page_allow_plan_switching'] ?? false );
		} elseif ( is_cart() ) {
			$allow_upgrade = ( self::$db_data['cart_page_allow_plan_switching'] ?? false );
		}

		return apply_filters( 'sublium_wcs_allow_upgrade_to_subscription', $allow_upgrade );
	}

	public static function allow_upgrade_to_subscription_text( $plans = array() ) {

		$recurring_plan          = null;
		$installment_plan        = null;
		$subscribe_and_save_plan = null;

		if ( ! empty( $plans ) ) {
			foreach ( $plans as $plan ) {
				if ( $plan->get_type() === 2 ) {
					$recurring_plan = true;
				}
				if ( $plan->get_type() === 3 ) {
					$installment_plan = true;
				}
				if ( $plan->get_type() === 1 ) {
					$subscribe_and_save_plan = true;
				}
			}

			if ( ( $recurring_plan && $installment_plan ) || $recurring_plan ) {
				$allow_upgrade = self::$db_data['recurring_plan_switching_label'];
			} elseif ( ( $installment_plan && $subscribe_and_save_plan ) || $subscribe_and_save_plan ) {
				$allow_upgrade = self::$db_data['subscribe_and_save_plan_switching_label'];
			} elseif ( $installment_plan ) {
				$allow_upgrade = self::$db_data['installments_plan_switching_label'];
			} else {
				$allow_upgrade = Language::get_translation( 'upgrade-to-subscriptions' );
			}
		}

		return apply_filters( 'sublium_wcs_allow_upgrade_to_subscription_text', $allow_upgrade );
	}

	/**
	 * Get customer actions settings based on type
	 *
	 * @return int
	 */
	public static function is_subscription_action_allowed( $type = '', $action = '' ) {
		if ( empty( $type ) || empty( $action ) ) {
			return false;
		}

		$plan_type = PlanHelper::get_plan_types();

		if ( ! isset( $plan_type[ (int) ( $type ) ] ) ) {
			return false;
		}
		$setting_key = $plan_type[ (int) ( $type ) ]['slug'] . '_' . $action; // phpcs:ignore Generic.PHP.Syntax.PHPSyntax

		return self::$db_data[ $setting_key ] ?? false;
	}

	protected static $block_settings = array(
		'site'    => array(
			'logo'     => '',
			'url'      => '',
			'logoAuto' => array(
				'desktop' => true,
			),
			'logoSize' => array(
				'desktop' => array(
					'value' => 100,
				),
			),
		),
		'setting' => array(
			'background'        => array(
				'desktop' => array(
					'color' => '#f6f6f6',
				),
			),
			'contentBackground' => array(
				'desktop' => array(
					'color' => '#ffffff',
				),
			),
			'width'             => array(
				'desktop' => array(
					'value' => 640,
					'unit'  => 'px',
				),
			),
			'align'             => array(
				'desktop' => 'center',
			),
			'color'             => array(
				'desktop' => '#353030',
			),
			'font'              => array(
				'desktop' => array(
					'family' => 'arial,helvetica,sans-serif',
					'size'   => 16,
				),
			),
			'fontH1'            => array(
				'desktop' => array(
					'size' => 40,
				),
			),
			'fontH2'            => array(
				'desktop' => array(
					'size' => 32,
				),
			),
			'fontH3'            => array(
				'desktop' => array(
					'size' => 28,
				),
			),
			'fontH4'            => array(
				'desktop' => array(
					'size' => 24,
				),
			),
			'fontH5'            => array(
				'desktop' => array(
					'size' => 20,
				),
			),
			'fontH6'            => array(
				'desktop' => array(
					'size' => 16,
				),
			),
			'linkLineType'      => array(
				'desktop' => 'underline',
			),
			'linkColor'         => array(
				'desktop' => '#236fa1',
			),
			'linkLineColor'     => array(),
			'buttonColor'       => array(
				'desktop' => '#ffffff',
			),
			'buttonBackground'  => array(
				'desktop' => array(
					'color'    => '#353030',
					'gradient' => null,
				),
			),
			'buttonSize'        => array(
				'desktop' => array(
					'value' => 100,
				),
			),
			'buttonAuto'        => array(
				'desktop' => true,
			),
			'buttonBorder'      => array(
				'desktop' => array(
					'top-left'     => '8',
					'top-right'    => '8',
					'bottom-left'  => '8',
					'bottom-right' => '8',
					'radius_unit'  => 'px',
				),
			),
			'buttonPadding'     => array(
				'desktop' => array(
					'left'   => '24',
					'right'  => '24',
					'top'    => '16',
					'bottom' => '16',
					'unit'   => 'px',
				),
			),
			'buttonFont'        => array(
				'desktop' => array(
					'size' => 16,
				),
			),
			'backupFont'        => array(
				'desktop' => array(
					'family' => 'arial,helvetica,sans-serif',
				),
			),
			'social'            => array(
				array(
					'iconName' => 'facebook',
					'link'     => '',
				),
				array(
					'iconName' => 'instagram',
					'link'     => '',
				),
				array(
					'iconName' => 'youtube',
					'link'     => '',
				),
				array(
					'iconName' => 'pinterest',
					'link'     => '',
				),
			),
			'socialType'        => 'circle',
		),
	);

	public static function get_cancel_limit() {
		$is_cancel = self::get( 'cancel_limit' );
		if ( false === $is_cancel ) {
			return false;
		}

		return absint( self::get( 'cancel_limit_days' ) );
	}

	public static function get_skip_limit() {
		$is_cancel = self::get( 'skip_limit' );
		if ( false === $is_cancel ) {
			return false;
		}

		return absint( self::get( 'skip_limit_days' ) );
	}

	/**
	 * Get Block settings
	 *
	 * @return array
	 */
	public static function get_block_editor_settings() {
		return get_option( 'sublium_wcs_global_block_editor_setting', self::$block_settings );
	}

	/**
	 * Has custom Block settings
	 *
	 * @return bool
	 */
	public static function check_block_editor_settings() {
		return ! empty( get_option( 'sublium_wcs_global_block_editor_setting', array() ) ) ? true : false;
	}

	/**
	 * Get the status of Sublium menu
	 *
	 * @return false|mixed|null
	 */
	public static function get_menu_status() {
		return get_option( 'sublium_wcs_menu_status', 0 );
	}

	/**
	 * Check if Sublium should work
	 *
	 * @return bool
	 */
	public static function should_sublium_work() {
		if ( false === \Sublium_WCS\Compatibilities\WC::is_enable() ) {
			return false;
		}

		if ( false === \FKWCS\Gateway\Stripe\Admin::get_instance()->is_stripe_connected() ) {
			return false;
		}

		return true;
	}


	/**
	 * Get subscription period strings.
	 *
	 * This method returns the translated subscription period strings based on the frequency, period, and optional expiry.
	 *
	 * @param int      $frequency The frequency of the subscription period.
	 * @param string   $period The period type (day, week, month, year).
	 * @param int|bool $expiry Optional. The expiry period.
	 *
	 * @return string The translated subscription period string.
	 */
	public static function get_subscription_period_strings( $frequency, $period, $expiry = false ) {

		$translated_periods = apply_filters(
			'sublium_payment_period_string',
			array(
				// translators: %1$s: frequency number. Singular form is used when frequency is 1, plural form otherwise.
				'day'   => sprintf( _nx( 'Every %1$s Day', 'Every %1$s Days', $frequency, 'Subscription billing period.', 'sublium-subscriptions-for-woocommerce' ), $frequency ),
				// translators: %1$s: frequency number. Singular form is used when frequency is 1, plural form otherwise.
				'week'  => sprintf( _nx( 'Every %1$s Week', 'Every %1$s Weeks', $frequency, 'Subscription billing period.', 'sublium-subscriptions-for-woocommerce' ), $frequency ),
				// translators: %1$s: frequency number. Singular form is used when frequency is 1, plural form otherwise.
				'month' => sprintf( _nx( 'Every %1$s Month', 'Every %1$s Months', $frequency, 'Subscription billing period.', 'sublium-subscriptions-for-woocommerce' ), $frequency ),
				// translators: %1$s: frequency number. Singular form is used when frequency is 1, plural form otherwise.
				'year'  => sprintf( _nx( 'Every %1$s Year', 'Every %1$s Years', $frequency, 'Subscription billing period.', 'sublium-subscriptions-for-woocommerce' ), $frequency ),
			),
			$frequency
		);

		if ( ! empty( $expiry ) ) {
			$translated_for_expiry = apply_filters(
				'sublium_payment_expiry_string',
				array(
					// translators: %1$s: expiry number. Singular form is used when expiry is 1, plural form otherwise.
					'day'   => sprintf( _nx( 'for %1$s day', 'for %1$s days', $expiry, 'Subscription expiration period.', 'sublium-subscriptions-for-woocommerce' ), $expiry ),
					// translators: %1$s: expiry number. Singular form is used when expiry is 1, plural form otherwise.
					'week'  => sprintf( _nx( 'for %1$s week', 'for %1$s weeks', $expiry, 'Subscription expiration period.', 'sublium-subscriptions-for-woocommerce' ), $expiry ),
					// translators: %1$s: expiry number. Singular form is used when expiry is 1, plural form otherwise.
					'month' => sprintf( _nx( 'for %1$s month', 'for %1$s months', $expiry, 'Subscription expiration period.', 'sublium-subscriptions-for-woocommerce' ), $expiry ),
					// translators: %1$s: expiry number. Singular form is used when expiry is 1, plural form otherwise.
					'year'  => sprintf( _nx( 'for %1$s year', 'for %1$s years', $expiry, 'Subscription expiration period.', 'sublium-subscriptions-for-woocommerce' ), $expiry ),
				),
				$expiry
			);

			return ( ! empty( $period ) ) ? $translated_periods[ $period ] . ' ' . $translated_for_expiry[ $period ] : '';
		}

		return ( ! empty( $period ) ) ? $translated_periods[ $period ] : '';
	}

	public static function get( $key ) {
		$data = self::get_settings();

		return $data[ $key ] ?? '';
	}

	/**
	 * Get formatted billing period text without "Every" prefix
	 *
	 * @param int    $frequency Billing frequency (e.g., 1, 2, 3)
	 * @param string $period Period type ('day', 'week', 'month', 'year')
	 *
	 * @return string Formatted period string (e.g., 'Month', '2 Years')
	 */
	public static function get_billing_period_text( $frequency, $period ) {
		$frequency = absint( $frequency );

		$period_singular = array(
			'day'   => __( 'Day', 'sublium-subscriptions-for-woocommerce' ),
			'week'  => __( 'Week', 'sublium-subscriptions-for-woocommerce' ),
			'month' => __( 'Month', 'sublium-subscriptions-for-woocommerce' ),
			'year'  => __( 'Year', 'sublium-subscriptions-for-woocommerce' ),
		);

		$period_plural = array(
			'day'   => __( 'Days', 'sublium-subscriptions-for-woocommerce' ),
			'week'  => __( 'Weeks', 'sublium-subscriptions-for-woocommerce' ),
			'month' => __( 'Months', 'sublium-subscriptions-for-woocommerce' ),
			'year'  => __( 'Years', 'sublium-subscriptions-for-woocommerce' ),
		);

		if ( $frequency === 1 ) {
			return $period_singular[ $period ] ?? '';
		}

		$period_text = $period_plural[ $period ] ?? '';
		return $frequency . ' ' . $period_text;
	}

	/**
	 * Check if sandbox mode is currently active
	 *
	 * Checks the 'is_sandbox_enabled' setting key to determine if sandbox mode is on.
	 * For full sandbox functionality, use Sandbox_Mode class directly.
	 *
	 * @return bool True if sandbox mode is active
	 */
	public static function is_sandbox_mode() {
		$settings = self::get_settings();
		return ! empty( $settings['is_sandbox_enabled'] );
	}
}
Data::get_settings();
