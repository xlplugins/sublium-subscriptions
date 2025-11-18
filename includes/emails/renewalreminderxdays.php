<?php

namespace Sublium_WCS\Includes\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\Mail;

class Renewalreminderxdays extends Mail {

	public function __construct( $data = array() ) {
		$this->slug              = 'renewalreminderxdays';
		$this->name              = __( 'Renewal Reminder: Before {{X}} Days', 'sublium-subscriptions-for-woocommerce' );
		$this->description       = __( 'This email reminds your customer that their subscription will end in {{X}} days, giving them a chance to renew before it expires.', 'sublium-subscriptions-for-woocommerce' );
		$this->subject           = __( 'Hi', 'sublium-subscriptions-for-woocommerce' ) . ' {{subscriber_first_name}}, ' . __( 'your subscription renews soon: Check your payment info', 'sublium-subscriptions-for-woocommerce' );
		$this->supported_block   = array( 'order', 'sublium-subscription-items', 'sublium-subscription-info' );
		$this->mail_group        = array( 'payment_recovery' );
		$this->merge_tag_group   = array();
		$this->day_field_enabled = true;
		if ( ! empty( $data ) ) {
			$this->set_mail_data( $data );
		}
		$this->priority  = 30;
		$this->recipient = 'customer';
		$this->lvl       = 1;
	}

	public function get_mail_rich_data() {
		return '<p>Hi {{subscriber_first_name}},</p>
		<p>Your subscription at {{site_title}} (ID: {{subscription_id}}) is set to renew soon.</p>
		<p>To avoid any interruptions, please take a moment to ensure your payment information is up to date.</p>
		<p>Act now to ensure uninterrupted access to your subscription!</p>
		<p>If you have any questions or need assistance, feel free to reach out to us anytime.</p>';
	}
}
