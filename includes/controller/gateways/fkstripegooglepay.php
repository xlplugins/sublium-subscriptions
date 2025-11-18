<?php

namespace Sublium_WCS\Includes\Controller\Gateways;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class FkStripeGooglePay extends FkStripe {


	public $id                 = 'fkwcs_stripe_google_pay';
	protected $is_main_gateway = false;

	/**
	 * Get the WC Gateway Title
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Stripe Google Pay', 'sublium-subscriptions-for-woocommerce' );
	}

	/**
	 * Get the Gateway Description
	 *
	 * @return string
	 */
	public function get_description() {
		return __( 'Funnelkit Stripe Google Pay WooCommerce is an integrated solution that lets you accept subscription payments.', 'sublium-subscriptions-for-woocommerce' );
	}
}
