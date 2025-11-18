<?php

namespace Sublium_WCS\Includes\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\Mail;

class Subscriptionrenewed extends Mail {

	public function __construct( $data = array() ) {
		$this->slug            = 'subscriptionrenewed';
		$this->name            = __( 'Subscription Renewal Complete', 'sublium-subscriptions-for-woocommerce' );
		$this->description     = __( 'This email is sent to the admin when a subscription is renewed.', 'sublium-subscriptions-for-woocommerce' );
		$this->subject         = __( 'Subscription renewed for', 'sublium-subscriptions-for-woocommerce' ) . ' {{subscriber_first_name}}, ' . __( '(ID : ', 'sublium-subscriptions-for-woocommerce' ) . '{{subscription_id}} )';
		$this->supported_block = array( 'order', 'sublium-subscription-items', 'sublium-subscription-info' );
		$this->merge_tag_group = array();
		$this->mail_group      = array( 'admin' );
		if ( ! empty( $data ) ) {
			$this->set_mail_data( $data );
		}
		$this->priority  = 60;
		$this->recipient = 'admin';
	}

	public function get_mail_rich_data() {
		return '<h1><span data-heading-level="3">Subscription Renewal is Complete</span></h1>
			<h3>Hi there</h3>
			<p>Good News! The subscription for <strong>{{subscriber_first_name}} </strong>subscription id: {{subscription_id}} is renewed <strong data-rich-text-format-boundary="true">{subscription_info}}</strong> successfully  The next billing date is set for <strong>{{subscription_next_payment_date}}</strong></p>
			<p>If you have any questions, please reach out to them directly at {{subscriber_email}} or assist them with the renewal process.</p>
			<p>Thankyou</p>';
	}
}
