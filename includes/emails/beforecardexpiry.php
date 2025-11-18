<?php

namespace Sublium_WCS\Includes\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\Mail;

class Beforecardexpiry extends Mail {

	public function __construct( $data = array() ) {
		$this->slug            = 'beforecardexpiry';
		$this->name            = __( 'Before Card Expiry', 'sublium-subscriptions-for-woocommerce' );
		$this->description     = __( 'This email alerts your customer that their saved payment card is about to expire and encourages them to update their details to avoid interruptions.', 'sublium-subscriptions-for-woocommerce' );
		$this->subject         = __( 'Hi', 'sublium-subscriptions-for-woocommerce' ) . ' {{subscriber_first_name}}, ' . __( 'Your Card is About to Expire', 'sublium-subscriptions-for-woocommerce' );
		$this->supported_block = array( 'order', 'sublium-subscription-items', 'sublium-subscription-info' );
		$this->mail_group      = array( 'payment_recovery' );
		$this->merge_tag_group = array();
		if ( ! empty( $data ) ) {
			$this->set_mail_data( $data );
		}
		$this->priority  = 40;
		$this->recipient = 'customer';
		$this->lvl       = 1;
	}

	public function get_mail_rich_data() {
		return '<p>Hi {{subscriber_first_name}},</p>
		<p>We wanted to remind you that the card ending with {{expire_card_last4_digit}} is set to expire on {{expire_card_month}} {{expire_card_year}}.</p>
		<p>To avoid any interruptions in your service, please update your payment information promptly:</p>
		<p>👉 <a href="{{card_update_url}}">Update Payment Method</a></p>
		<p>If you have any questions or need assistance, feel free to reach out to us anytime.</p>
		<p>Thank you for keeping your subscription active!</p>';
	}
}
