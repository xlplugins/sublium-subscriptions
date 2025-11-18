<?php

namespace Sublium_WCS\Includes\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\Mail;

class Installmentcreated extends Mail {
	public function __construct( $data = array() ) {
		$this->slug            = 'installmentcreated';
		$this->name            = __( 'Installment Created', 'sublium-subscriptions-for-woocommerce' );
		$this->description     = __( 'This email is sent to the customer when a installment subscription is created.', 'sublium-subscriptions-for-woocommerce' );
		$this->subject         = __( 'Hi', 'sublium-subscriptions-for-woocommerce' ) . ' {{subscriber_first_name}}! ' . __( 'your installment has been created!', 'sublium-subscriptions-for-woocommerce' );
		$this->supported_block = array( 'order', 'sublium-subscription-items', 'sublium-installment' );
		$this->mail_group      = array( 'installment' );
		$this->merge_tag_group = array();
		if ( ! empty( $data ) ) {
			$this->set_mail_data( $data );
		}
		$this->priority  = 6;
		$this->recipient = 'customer';
	}

	public function get_mail_rich_data() {
		return '<p>Hi {{subscriber_first_name}},</p>
<p>We wanted to let you know that a new installment has been created for your subscription {{subscription_id}} at {{site_title}}.</p>
<p><strong>Installment Details:</strong></p>
<p><strong>Installment Amount:</strong> {{subscription_total}}</p>
<p><strong>Total Installments:</strong> {{installments_total_count}}</p>
<p><strong>Due Date:</strong> {{subscription_next_payment_date}}</p>
<p>No action is needed right now. We\'ll handle the billing automatically when the due date arrives.</p>
<p>If you have any questions, feel free to reach out to us anytime.</p>
<p>Thank you for being with us!</p>';
	}
}
