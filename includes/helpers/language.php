<?php

namespace Sublium_WCS\Includes\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

abstract class Language {
	private static $db_data = array();


	/**
	 * Get setting value
	 *
	 * @param $key
	 *
	 * @return mixed|string
	 */
	public static function get_translation( $key ) {
		try {
			$settings = self::get_settings();
			if ( isset( $settings[ $key ] ) ) {
				return maybe_unserialize( $settings[ $key ] );
			}
		} catch ( \Exception | \Error $error ) {
			return '';
		}

		return '';
	}

	/**
	 * Get database saved settings
	 *
	 * @return false|mixed|null
	 */
	public static function get_db_settings() {
		if ( is_null( self::$db_data ) ) {
			self::$db_data = \get_option( 'sublium_wcs_language_translation_settings', array() );
		}

		return self::$db_data;
	}

	public static function get_settings() {
		$db_values = self::get_db_settings();
		$db_values = self::get_translated_values( $db_values );

		return wp_parse_args( $db_values, self::get_default_texts() );
	}


	/**
	 * Get language options if any language plugin is activated
	 *
	 * @return array
	 */
	public static function get_language_options() {
		$language_options = array();
		$default_language = get_locale();
		/** WPML */
		if ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
			$languages = apply_filters( 'wpml_active_languages', null, null );//phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			if ( ! empty( $languages ) ) {
				foreach ( $languages as $language ) {
					$code = isset( $language['language_code'] ) ? $language['language_code'] : $language['code'];
					if ( $default_language !== $code ) {
						$language_options[ $code ] = ! empty( $language['translated_name'] ) ? $language['translated_name'] : $language['native_name'];
					}
				}
			}
		}

		/** Polylang */
		if ( function_exists( 'pll_the_languages' ) ) {
			$languages = pll_the_languages(
				array(
					'raw'           => 1,
					'hide_if_empty' => 0,
				)
			);
			if ( ! empty( $languages ) ) {
				foreach ( $languages as $language ) {
					if ( $default_language !== $language['locale'] ) {
						$language_options[ $language['locale'] ] = $language['name'];
					}
				}
			}
		}

		/** TranslatePress */
		if ( fkcart_is_translatepress_active() ) {
			$trp                 = \TRP_Translate_Press::get_trp_instance();
			$trp_languages       = $trp->get_component( 'languages' );
			$trp_languages_array = $trp_languages->get_languages( 'english_name' );

			$languages = ! empty( get_option( 'trp_settings' ) ) ? get_option( 'trp_settings' ) : array();
			$languages = isset( $languages['translation-languages'] ) ? $languages['translation-languages'] : array();
			if ( ! empty( $languages ) ) {
				foreach ( $languages as $language ) {
					if ( $default_language !== $language ) {
						$language_options[ $language ] = $language;
					}
				}
			}

			$language_options = array_intersect_key( $trp_languages_array, $language_options );
		}

		/** Weglot */
		if ( fkcart_is_weglot_active() ) {
			$data = \Context_Weglot::weglot_get_context()->get_service( 'Language_Service_Weglot' )->get_original_and_destination_languages();
			foreach ( $data as  $lang ) {
				if ( ! $lang instanceof \Weglot\Client\Api\LanguageEntry && $default_language === $lang->getInternalCode() ) {
					continue;
				}
				$language_options[ $lang->getInternalCode() ] = $lang->getLocalName();
			}
		}

		return $language_options;
	}

	public static function get_default_lanagage() {
		/** WPML */
		if ( function_exists( 'icl_get_languages' ) ) {
			return icl_get_default_language();
		}

		/** Polylang */
		if ( function_exists( 'pll_the_languages' ) ) {
			return pll_default_language();
		}

		/** TranslatePress */
		if ( self::is_translatepress_active() ) {
			$language_settings = ! empty( get_option( 'trp_settings' ) ) ? get_option( 'trp_settings' ) : array();
			if ( isset( $language_settings['default-language'] ) ) {
				return $language_settings['default-language'];
			}
		}

		/** Weglot */
		if ( self::is_weglot_active() ) {
			return weglot_get_original_language();
		}

		return get_locale();
	}

	/**
	 * Get translated value for front-end
	 *
	 * @param $db_values
	 *
	 * @return mixed
	 */
	public static function get_translated_values( $db_values ) {
		if ( ( is_admin() && ! wp_doing_ajax() ) || ! isset( $db_values['language'] ) || empty( self::get_language_options() ) ) {
			return $db_values;
		}
		$languages     = self::get_language_code();
		$language_data = array();
		foreach ( $languages as $current_lang ) {
			if ( isset( $db_values['language'][ $current_lang ] ) ) {
				$language_data = $db_values['language'][ $current_lang ];
				break;
			}
		}
		/** If current language data is not in db */
		if ( empty( $language_data ) ) {
			return $db_values;
		}

		/** Replace db values with translated values */
		foreach ( $language_data as $key => $value ) {
			$pos = strpos( $key, 'reward_field_' );
			if ( $pos !== false ) {
				$pos = explode( '_', $key );
				$pos = end( $pos );
				if ( isset( $db_values['reward'][ $pos - 1 ] ) ) {
					$db_values['reward'][ $pos - 1 ]['title'] = $value;
				}
				continue;
			}

			if ( ! isset( $db_values[ $key ] ) ) {
				continue;
			}

			$db_values[ $key ] = $value;
		}

		return $db_values;
	}

	/**
	 * return of language combination like en,en-us,en_US,en_us
	 *
	 * @return array
	 */
	public static function get_language_code() {
		/** We found weGlot automatically convert all pages automatically. but we need to return array with current language */
		if ( function_exists( 'weglot_get_current_language' ) ) {
			return array( weglot_get_current_language() );
		}

		$local        = get_locale();
		$current_lang = strtolower( $local );
		$separator    = false !== strpos( $current_lang, '-' ) ? '-' : '_';
		$codes        = explode( $separator, $current_lang );
		$hyphen_lang  = str_replace( '_', '-', $current_lang );

		return array( $codes[0], $current_lang, $hyphen_lang, $local );
	}


	/**
	 * Weglot language plugin active check
	 *
	 * @return bool
	 */
	static function is_weglot_active() {
		if ( defined( 'WEGLOT_NAME' ) ) {
			return true;
		}

		return in_array( 'weglot/weglot.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ), true );//phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	}


	/**
	 * Translatepress language plugin active check
	 *
	 * @return bool
	 */
	static function is_translatepress_active() {
		return in_array( 'translatepress-multilingual/index.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ), true );//phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	}


	public static function get_default_texts() {
		return array(
			'plan'                                      => 'Plan',
			'renew-subscription'                        => 'Renew Subscription',
			'you-have-no-active-subscriptions'          => 'You have no active subscriptions.',
			'my-subscriptions'                          => 'My Subscriptions',
			'transactions-history'                      => 'Transactions History',
			'renewal_due_message'                       => 'Subscription Renewal Due for ID: #%s! Confirm your renewal now to continue your services.',
			'next-order'                                => 'Next Order',
			'next-installment'                          => 'Next Installment',
			'reschedule'                                => 'Reschedule',
			'skip-order'                                => 'Skip Order',
			'manage-product'                            => 'Manage Product',
			'swap-product'                              => 'Swap Product',
			'upgrade'                                   => 'Upgrade',
			'installment-id'                            => 'Installment',
			'subscription-id'                           => 'Subscription',
			'add-product'                               => 'Add Product',
			'update-frequency'                          => 'Update Frequency',
			'update-address'                            => 'Update Address',
			'cancel'                                    => 'Cancel',
			'resume'                                    => 'Resume',
			'pause'                                     => 'Pause',
			'id'                                        => 'ID',
			'transaction-id'                            => 'Transaction ID',
			'amount'                                    => 'Amount',
			'order-date'                                => 'Order Date',
			'date'                                      => 'Date',
			'status'                                    => 'Status',
			'includes-shipping-and-taxes'               => 'Includes shipping and taxes',
			'includes-taxes'                            => 'Includes taxes',
			'created-on'                                => 'Created On',
			'payment-method'                            => 'Payment Method',
			'no-of-installments-paid'                   => 'No of Installments Paid',
			'installments-amount'                       => 'Installment Amount',
			'trial'                                     => 'Trial',
			'sign-up'                                   => 'Sign up',
			'down-payment'                              => 'Down payment',
			'ongoing'                                   => 'Ongoing',
			'completed'                                 => 'Completed',
			'confirmation'                              => 'Confirmation',
			'your-plan-has-been-changed'                => 'Your Plan Has been changed',
			'view-details'                              => 'View Details',
			'resume-subscription'                       => 'Resume Subscription',
			'you-are-about-to-resume-your-subscription' => 'You are about to Resume your subscription.',
			'resume-subscription-success'               => 'Subscription Resumed',
			'resume-subscription-success-description'   => 'Your subscription has been successfully resumed. You will be billed on your next payment date.',
			'resume-subscription-failed'                => 'Subscription Resume Failed',
			'resume-subscription-failed-description'    => 'We\'re unable to resume your subscription at the moment. Please try again later or contact support if the issue persists.',
			'confirm'                                   => 'Confirm',
			'pay-off-installments'                      => 'Pay Off Installments',
			'pay-off-installments-description'          => 'This action will immediately charge you for the remaining payments on your plan.',
			'pay-off-installments-success'              => 'Congratulations on Completing Your Payments!',
			'pay-off-installments-success-description'  => 'You’ve successfully cleared your pending installments.',
			'pay-off-installments-failed'               => 'Unfortunately, your payment could not be processed.',
			'pay-off-installments-failed-description'   => 'Please try again or contact support for assistance.',
			'page-d-of-d'                               => 'Page %d of %d',
			'per-page'                                  => 'Per Page',
			'skip-next-order'                           => 'Skip Next Order',
			'skip_order_message'                        => 'You are about to skip your next scheduled order on %s.',
			'your-next-order-will-be-scheduled-for-s'   => 'Your next order will be scheduled for %s.',
			'upgrade-subscription-summary'              => 'Upgrade Subscription Summary',
			'my_account_multi_plan_upgrade_message'     => '<span> <strong>Information:</strong> One of your items contains different plan frequencies, types, and intervals. If you proceed, a separate new subscription will be created.</span>',
			'order-now'                                 => 'Order Now',
			'order-now-success'                         => 'Order Confirmed',
			'order-now-success-description'             => 'Your order has been successfully placed.',
			'order-now-failed'                          => 'Unfortunately, your order could not be processed.',
			'order-now-failed-description'              => 'Please try again or contact support for assistance.',
			'early-renew'                               => 'Early Renew',
			'early-renew-success'                       => 'Congratulations!  subscription Renewed Early',
			'early-renew-success-description'           => 'Enjoy uninterrupted access to all your benefits!',
			'early-renew-failed'                        => 'Unfortunately, your order could not be processed.',
			'early-renew-failed-description'            => 'Please try again or contact support for assistance.',
			'redirecting-to-checkout'                   => 'Redirecting to Checkout',
			'redirecting-to-checkout-description'       => 'Please wait! You will be redirected to the checkout page to complete your purchase.',
			'renew-now'                                 => 'Renew Now',
			'upgrade-plan-offers'                       => 'Upgrade Plan Offers',
			'cancel-subscription'                       => 'Cancel Subscription',
			'pause-subscription'                        => 'Pause Subscription',
			'cancel-subscription-description'           => 'You are about to cancel your subscription. This action cannot be undone, and you will lose access to all subscription benefits.',
			'pause-subscription-description'            => 'You are about to pause your subscription. This action cannot be undone, and you will lose access to all subscription benefits.',
			'pause-subscription-failed'                 => 'Pause Subscription Failed',
			'pause-subscription-failed-description'     => 'We\'re unable to pause your subscription at the moment. Please try again later or contact support if the issue persists.',
			'pause-subscription-success'                => 'Subscription Paused',
			'pause-subscription-success-description'    => 'Your subscription has been successfully paused. You will no longer be billed.',
			'cancel-subscription-success'               => 'Subscription Cancelled',
			'cancel-subscription-success-description'   => 'Your subscription has been successfully cancelled. You will no longer be billed.',
			'cancel-subscription-failed'                => 'Subscription Cancellation Failed',
			'cancel-subscription-failed-description'    => 'We\'re unable to process your subscription cancellation at the moment. Please try again later or contact support if the issue persists.',
			'skip-order-success'                        => 'Order Skipped Successfully',
			'skip-order-success-description'            => 'Your next order has been successfully skipped. Your subscription remains active.',
			'skip-order-failed'                         => 'Skip Order Failed',
			'skip-order-failed-description'             => 'We\'re unable to skip your order at the moment. Please try again later or contact support if the issue persists.',
			'update'                                    => 'Update',
			'paid'                                      => 'Paid',
			'failed'                                    => 'Failed',
			'pending'                                   => 'Pending',
			'proceed'                                   => 'Proceed',
			'close'                                     => 'Close',
			'no-upgrade-found'                          => 'No Upgrade found.',
			'qty-d'                                     => 'Qty: %d',
			'start-date'                                => 'Start Date',
			'end-date'                                  => 'End Date',
			'recurring-total'                           => 'Recurring total',
			'subscription-information'                  => 'Subscription information',
			'next-payment-s'                            => 'Next Payment:%s',
			'one-time-purchase'                         => 'One time purchase',
			'one-time-purchase-label'                   => 'One Time Purchase',
			'recurring-label'                           => 'Subscription',
			'subscribe-and-save-label'                  => 'Subscribe & Save',
			'installments-label'                        => 'Pay in Parts',
			'add-to-cart-label'                         => 'Add to Cart',
			'add-to-cart-label-installment'             => 'Add to Cart',
			'recurring-plan-switching-label'            => 'Upgrade to Subscription',
			'subscribe-and-save-plan-switching-label'   => 'Upgrade to Subscription',
			'installments-plan-switching-label'         => 'Upgrade to Subscription',
			'upgrade-to-subscriptions'                  => 'Upgrade to Subscriptions',
			'save-upto'                                 => 'Save Upto',
			'subscriptions'                             => 'Subscriptions',
			'next-payment'                              => 'Next Payment',
			'total'                                     => 'Total',
			'view'                                      => 'View',
			'recurring-totals'                          => 'Recurring totals',
			'subtotal'                                  => 'Subtotal',
			'first-renewal-s'                           => 'First renewal: %s',
			'first-installment-s'                       => 'First installment: %s',
			'unsupported-payment-gateway-s'             => 'Unsupported payment gateway: %s',
			'subscription-upgrade-failed-s'             => 'Subscription Upgrade failed: %s',
			'failed-to-upgrade-subscription'            => 'Failed to Upgrade subscription',
			'my_account_no_upgrade_warning'             => 'Please select at least one upgrade option and plan.',
			'my_account_multi_plan_warning'             => 'One of your items contains different plan frequencies, types, and intervals. if you proceed, a separate new subscription will be created.',
			'no_product_found'                          => 'No Product Found',
			'different-plan-frequencies-text'           => 'Review and confirm your subscription upgrade changes. This will show the pricing summary and billing impact',
			'change-payment-method'                     => 'Change Payment Method',
			'tax'                                       => 'Taxes',
			'shipping'                                  => 'Shipping',
			'free'                                      => 'Free',
			'view-orders'                               => 'View Orders',
			'resubscribe'                               => 'Resubscribe',
			'resubscribe-subscription-description'      => 'You are about to resubscribe your subscription. You will be billed on your next payment date.',
			'resubscribe-subscription-success'          => 'Subscription Resubscribed',
			'resubscribe-subscription-success-desc'     => 'Your subscription has been successfully reactivated. You will be billed on your next payment date.',
			'resubscribe-subscription-failed'           => 'Resubscribe Failed',
			'resubscribe-subscription-failed-desc'      => 'We\'re unable to resubscribe your subscription at the moment. Please try again later or contact support if the issue persists.',
			'ends-on'                                   => 'Expires On',
		);
	}
}
