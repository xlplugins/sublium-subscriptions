<?php

namespace Sublium_WCS\Includes\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\Mail;

class Paymentwithretiesleft extends Mail {

	public function __construct( $data = array() ) {
		$this->slug            = 'paymentwithretiesleft';
		$this->name            = __( 'Renewal Payment Failed: Retries Left', 'sublium-subscriptions-for-woocommerce' );
		$this->description     = __( 'This email lets your customer know that their payment is still being retried and the subscription will remain active until the final attempt.', 'sublium-subscriptions-for-woocommerce' );
		$this->subject         = __( 'Hi', 'sublium-subscriptions-for-woocommerce' ) . ' {{subscriber_first_name}}, ' . __( 'please update your billing info! [Few retries left]', 'sublium-subscriptions-for-woocommerce' );
		$this->supported_block = array( 'order', 'sublium-subscription-items', 'sublium-subscription-info' );
		$this->merge_tag_group = array();
		$this->mail_group      = array( 'payment_recovery' );
		if ( ! empty( $data ) ) {
			$this->set_mail_data( $data );
		}
		$this->priority  = 25;
		$this->recipient = 'customer';
		$this->lvl       = 1;
	}

	public function get_mail_rich_data() {
		return '<p>Hi {{subscriber_first_name}},</p>
		<p>We wanted to let you know that your recent payment for your subscription ID: {{subscription_id}} at {{site_title}} was unsuccessful. Don\'t worry, there are still a few retry attempts left to process your payment.</p>
		<p>To ensure uninterrupted access, please update your payment information before the next attempt:</p>
		<p>👉 <a href="{{card_update_url}}">Update Payment Method</a></p>		<p>Take a quick action to keep your subscription active.</p>
		<p>If you have any questions or need assistance, feel free to reach out to us anytime.</p>';
	}
}
