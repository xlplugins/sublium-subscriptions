<?php

namespace Sublium_WCS\Includes\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\Mail;

class Subscriptioncancelledadmin extends Mail {

	public function __construct( $data = array() ) {
		$this->slug            = 'subscriptioncancelledadmin';
		$this->name            = __( 'Subscription Cancelled', 'sublium-subscriptions-for-woocommerce' );
		$this->description     = __( 'This email is sent to the admin when a subscription is cancelled.', 'sublium-subscriptions-for-woocommerce' );
		$this->subject         = __( 'Subscription Cancelled for', 'sublium-subscriptions-for-woocommerce' ) . ' {{subscriber_first_name}} - ID: {{subscription_id}}';
		$this->supported_block = array( 'order', 'sublium-subscription-items', 'sublium-subscription-info' );
		$this->mail_group      = array( 'admin' );
		$this->merge_tag_group = array();
		if ( ! empty( $data ) ) {
			$this->set_mail_data( $data );
		}
		$this->priority  = 65;
		$this->recipient = 'admin';
	}

	public function get_mail_rich_data() {
		return '<p>Hi there,</p>
		<p>The subscription for {{subscriber_first_name}} (ID: {{subscription_id}}) has been cancelled successfully.</p>
		<p>If this cancellation was made in error or the customer wishes to reactivate their subscription, please reach out to them directly at {{subscriber_email}} or assist them with the reactivation process.</p>
		<p>Thank you for managing your subscriptions carefully.</p>';
	}
}
