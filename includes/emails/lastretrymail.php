<?php

namespace Sublium_WCS\Includes\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\Mail;

class Lastretrymail extends Mail {

	public function __construct( $data = array() ) {
		$this->slug            = 'lastretrymail';
		$this->name            = __( 'Renewal Payment Failed: Last Retry', 'sublium-subscriptions-for-woocommerce' );
		$this->description     = __( 'This email notifies your customer that this is the final attempt to recover their payment before the subscription is canceled.', 'sublium-subscriptions-for-woocommerce' );
		$this->subject         = __( 'Hi', 'sublium-subscriptions-for-woocommerce' ) . ' {{subscriber_first_name}}, ' . __( 'final attempt to keep your subscription active!', 'sublium-subscriptions-for-woocommerce' );
		$this->supported_block = array( 'order', 'sublium-subscription-items', 'sublium-subscription-info' );
		$this->mail_group      = array( 'payment_recovery' );
		$this->merge_tag_group = array();
		if ( ! empty( $data ) ) {
			$this->set_mail_data( $data );
		}
		$this->priority  = 30;
		$this->recipient = 'customer';
		$this->lvl       = 1;
	}

	public function get_mail_rich_data() {
		return '<p>Hi {{subscriber_first_name}},</p>
		<p>This is the final attempt to process your payment for your subscription at {{site_title}}.</p>
		<p><strong>Subscription ID:</strong> {{subscription_id}}</p>
		<p><strong>Plan:</strong> {{subscription_info}}</p>
		<p>If this payment fails, your subscription will be cancelled and your access to it will be paused.</p>
		<p>To avoid interruption, please update your payment information immediately:</p>
		<p>👉 <a href="{{card_update_url}}">Update Payment Method</a></p>
		<p>We urge you to act promptly to keep your subscription active.</p>
		<p>If you have any questions or need assistance, feel free to reach out to us anytime.</p>';
	}
}
