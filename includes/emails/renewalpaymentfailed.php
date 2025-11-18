<?php

namespace Sublium_WCS\Includes\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\Mail;

class Renewalpaymentfailed extends Mail {

	public function __construct( $data = array() ) {
		$this->slug            = 'renewalpaymentfailed';
		$this->name            = __( 'Renewal Payment Failed', 'sublium-subscriptions-for-woocommerce' );
		$this->description     = __( 'This email is sent to the customer when a subscription is failed to renew.', 'sublium-subscriptions-for-woocommerce' );
		$this->subject         = __( 'Hi', 'sublium-subscriptions-for-woocommerce' ) . ' {{subscriber_first_name}}, ' . __( 'Your subscription renewal payment couldn’t be processed', 'sublium-subscriptions-for-woocommerce' );
		$this->supported_block = array( 'order', 'sublium-subscription-items', 'sublium-subscription-info' );
		$this->mail_group      = array( 'subscription' );
		$this->merge_tag_group = array();
		if ( ! empty( $data ) ) {
			$this->set_mail_data( $data );
		}
		$this->priority  = 20;
		$this->recipient = 'customer';
	}

	public function get_mail_rich_data() {
		return '<p>Hi {{subscriber_first_name}},</p>
		<p>We weren\'t able to process the renewal payment for your subscription at {{site_title}}.</p>
		<p><strong>Subscription ID:</strong> {{subscription_id}}</p>
		<p><strong>Status:</strong> Inactive until payment is updated</p>
		<p>To keep your subscription active, please update your billing details:</p>
		<p>👉 <a href="{{card_update_url}}">Update Payment Method</a></p>
		<p>If you have any questions or need assistance, feel free to reach us out anytime.</p>
		<p>Thank you for your prompt attention to this matter.</p>';
	}
}
