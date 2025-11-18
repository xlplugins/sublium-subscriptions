<?php

namespace Sublium_WCS\Includes\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\Mail;

class Subscriptionrenewalcomplete extends Mail {

	public function __construct( $data = array() ) {
		$this->slug            = 'subscriptionrenewalcomplete';
		$this->name            = __( 'Renewal Complete', 'sublium-subscriptions-for-woocommerce' );
		$this->description     = __( 'This email is sent to the customer when a subscription is renewed.', 'sublium-subscriptions-for-woocommerce' );
		$this->subject         = __( 'Hi', 'sublium-subscriptions-for-woocommerce' ) . ' {{subscriber_first_name}}, ' . __( 'Your subscription has been renewed', 'sublium-subscriptions-for-woocommerce' );
		$this->supported_block = array( 'order', 'sublium-subscription-items', 'sublium-subscription-info' );
		$this->merge_tag_group = array();
		$this->mail_group      = array( 'subscription' );
		if ( ! empty( $data ) ) {
			$this->set_mail_data( $data );
		}
		$this->priority  = 15;
		$this->recipient = 'customer';
	}

	public function get_mail_rich_data() {
		return '<p>Hi {{subscriber_first_name}},</p>
		<p>We\'re happy to confirm that your subscription at {{site_title}} has been successfully renewed. 🎉</p>
		<p>Here are the details:</p>
		<p><strong>Subscription ID:</strong> {{subscription_id}}</p>
		<p><strong>Plan:</strong> {{subscription_info}}</p>
		<p><strong>Next Billing Date:</strong> {{subscription_next_payment_date}}</p>
		<p>You can manage your subscription and payment details anytime from your account:</p>
		<p>👉 <a href="{{my_account_url}}">My Account Page</a></p>
		<p>Thank you for continuing with {{site_title}}!</p>
		<p>If you have any questions or need assistance, feel free to reach out to us anytime.</p>';
	}
}
