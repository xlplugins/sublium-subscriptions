<?php

namespace Sublium_WCS\Includes\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\Mail;

class Subscriptioncreated extends Mail {
	public function __construct( $data = array() ) {
		$this->slug            = 'subscriptioncreated';
		$this->name            = __( 'Subscription Created', 'sublium-subscriptions-for-woocommerce' );
		$this->description     = __( 'This email is sent to the customer when a subscription is created.', 'sublium-subscriptions-for-woocommerce' );
		$this->subject         = __( 'Great news', 'sublium-subscriptions-for-woocommerce' ) . ' {{subscriber_first_name}}! ' . __( 'Your subscription has been created', 'sublium-subscriptions-for-woocommerce' );
		$this->supported_block = array( 'order', 'sublium-subscription-items', 'sublium-subscription-info' );
		$this->mail_group      = array( 'subscription' );
		$this->merge_tag_group = array();
		if ( ! empty( $data ) ) {
			$this->set_mail_data( $data );
		}
		$this->priority  = 5;
		$this->recipient = 'customer';
	}

	public function get_mail_rich_data() {
		return '<p>Hi {{subscriber_first_name}},</p>
		<p>We\'re excited to let you know that your subscription at {{site_title}} has been successfully created! 🎉</p>
		<p>Here are the details:</p>
		{{subscription_info}}
		<p>You can manage your subscription and update payment details anytime from your account:</p>
		<p>👉 <a href="{{my_account_url}}">My Account Page</a></p>
		<p>Thank you for subscribing to {{site_title}}!</p>
		<p>If you have any questions or need assistance, feel free to reach out anytime.</p>';
	}
}
