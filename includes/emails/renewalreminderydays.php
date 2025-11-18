<?php

namespace Sublium_WCS\Includes\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\Mail;

class Renewalreminderydays extends Mail {

	public function __construct( $data = array() ) {
		$this->slug              = 'renewalreminderydays';
		$this->name              = __( 'Renewal Reminder: Before {{Y}} Days', 'sublium-subscriptions-for-woocommerce' );
		$this->description       = __( 'This email notifies your customer that their subscription is expiring soon — in {{Y}} days — so they can take action if needed.', 'sublium-subscriptions-for-woocommerce' );
		$this->subject           = __( 'Hi', 'sublium-subscriptions-for-woocommerce' ) . ' {{subscriber_first_name}}, ' . __( 'your subscription renews soon: Check your payment info', 'sublium-subscriptions-for-woocommerce' );
		$this->supported_block   = array( 'order', 'sublium-subscription-items', 'sublium-subscription-info' );
		$this->mail_group        = array( 'payment_recovery' );
		$this->merge_tag_group   = array();
		$this->day_field_enabled = true;
		if ( ! empty( $data ) ) {
			$this->set_mail_data( $data );
		}
		$this->priority  = 35;
		$this->recipient = 'customer';
		$this->lvl       = 1;
	}

	public function get_mail_rich_data() {
		return '<p>Hi {{subscriber_first_name}},</p>
		<p>Your subscription at {{site_title}} (ID: {{subscription_id}}) will renew soon.</p>
		<p>We recommend checking your payment details now to ensure a smooth renewal and uninterrupted access to your subscription:</p>
		<p>If you have any questions or need help, don\'t hesitate to reach us out anytime.</p>
		<p>Thank you for being a valued subscriber!</p>';
	}
}
