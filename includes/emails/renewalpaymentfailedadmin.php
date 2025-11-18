<?php

namespace Sublium_WCS\Includes\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\Mail;

class Renewalpaymentfailedadmin extends Mail {

	public function __construct( $data = array() ) {
		$this->slug            = 'renewalpaymentfailedadmin';
		$this->name            = __( 'Renewal Payment Failure', 'sublium-subscriptions-for-woocommerce' );
		$this->description     = __( 'This email is sent to the admin when a subscription renewal payment is failed.', 'sublium-subscriptions-for-woocommerce' );
		$this->subject         = __( 'Payment Failed for ', 'sublium-subscriptions-for-woocommerce' ) . ' {{subscriber_first_name}}' . __( '(ID: ', 'sublium-subscriptions-for-woocommerce' ) . '{{subscription_id}} )';
		$this->supported_block = array( 'order', 'sublium-subscription-items', 'sublium-subscription-info' );
		$this->mail_group      = array( 'admin' );
		$this->merge_tag_group = array();
		if ( ! empty( $data ) ) {
			$this->set_mail_data( $data );
		}
		$this->priority  = 70;
		$this->recipient = 'admin';
	}

	public function get_mail_rich_data() {
		return '<h1><span data-heading-level="3">Payment Failed for {{subscription_id}}</span></h1>
		<h3><span class="has-inline-color"><span data-heading-level="6"><strong>Hey there </strong></span></span></h3>
		<p>The renewal payment for <strong>{{subscriber_first_name}} </strong>subscription id: <strong>{{subscription_id}}</strong> has failed, and their subscription is currently inactive.</p>
		<p>Please follow up with the customer to resolve the issue. <br />You can contact them directly via {{subscriber_email}} or suggest they update their payment details through the customer portal.</p>
		<p>Thankyou<br /><br /></p>';
	}
}
