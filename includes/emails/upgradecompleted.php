<?php

namespace Sublium_WCS\Includes\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\Mail;

class UpgradeCompleted extends Mail {

	public function __construct( $data = array() ) {
		$this->slug            = 'upgradecompleted';
		$this->name            = __( 'Upgrade Completed', 'sublium-subscriptions-for-woocommerce' );
		$this->description     = __( 'This email is sent to the customer when a subscription is upgraded.', 'sublium-subscriptions-for-woocommerce' );
		$this->subject         = __( 'Subscription Upgraded for', 'sublium-subscriptions-for-woocommerce' ) . ' {{subscriber_first_name}} - ID: {{subscription_id}}';
		$this->supported_block = array( 'order', 'sublium-subscription-items', 'sublium-subscription-info' );
		$this->mail_group      = array( 'subscription' );
		$this->merge_tag_group = array();
		if ( ! empty( $data ) ) {
			$this->set_mail_data( $data );
		}
		$this->lvl       = 1;
		$this->priority  = 22;
		$this->recipient = 'customer';
	}

	public function get_mail_rich_data() {
		return '<p>Hi {{subscriber_first_name}},</p>
		<p>Your subscription at {{site_title}} has been successfully Upgarded to subscription ID: {{subscription_id}}</p>
		<p>👉 <a href="{{my_account_url}}">My Account Page</a></p>
		<p>If you have any questions or need assistance, feel free to reach out anytime.</p>
		<p>Thank you for being with us.</p>';
	}
}
