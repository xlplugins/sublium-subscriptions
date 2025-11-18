<?php

namespace Sublium_WCS\Includes\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\Mail;

class Installmentcompleted extends Mail {
	public function __construct( $data = array() ) {
		$this->slug            = 'installmentcompleted';
		$this->name            = __( 'Installment Complete', 'sublium-subscriptions-for-woocommerce' );
		$this->description     = __( 'This email is sent to the customer when all installment payments are completed.', 'sublium-subscriptions-for-woocommerce' );
		$this->subject         = __( 'Hi', 'sublium-subscriptions-for-woocommerce' ) . ' {{subscriber_first_name}}, ' . __( 'your all installments for subscription', 'sublium-subscriptions-for-woocommerce' ) . ' {{subscription_id}} ' . __( 'is successfully completed!', 'sublium-subscriptions-for-woocommerce' );
		$this->supported_block = array( 'order', 'sublium-subscription-items', 'sublium-installment' );
		$this->mail_group      = array( 'installment' );
		$this->merge_tag_group = array();
		if ( ! empty( $data ) ) {
			$this->set_mail_data( $data );
		}
		$this->priority  = 16;
		$this->recipient = 'customer';
	}

	public function get_mail_rich_data() {
		return '<p>Hi {{subscriber_first_name}},</p>
		<p>We\'re excited to let you know that your all installments has been successfully completed for subscription {{subscription_id}}.</p>
		<p>You\'re all set. There is no further action needed from your side. 🙌</p>
		<p>Thank you for keeping your subscription on track. We truly appreciate your continued support!</p>';
	}
}
