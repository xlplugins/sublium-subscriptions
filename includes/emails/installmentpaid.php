<?php

namespace Sublium_WCS\Includes\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\Mail;

class Installmentpaid extends Mail {
	public function __construct( $data = array() ) {
		$this->slug            = 'installmentpaid';
		$this->name            = __( 'Installment Paid', 'sublium-subscriptions-for-woocommerce' );
		$this->description     = __( 'This email is sent to the customer when a installment amount is paid.', 'sublium-subscriptions-for-woocommerce' );
		$this->subject         = __( 'Hi', 'sublium-subscriptions-for-woocommerce' ) . ' {{subscriber_first_name}}, ' . __( 'your installment payment for subscription', 'sublium-subscriptions-for-woocommerce' ) . ' {{subscription_id}} ' . __( 'was successful', 'sublium-subscriptions-for-woocommerce' );
		$this->supported_block = array( 'order', 'sublium-subscription-items', 'sublium-installment' );
		$this->merge_tag_group = array();
		$this->mail_group      = array( 'installment' );
		if ( ! empty( $data ) ) {
			$this->set_mail_data( $data );
		}
		$this->priority  = 15;
		$this->recipient = 'customer';
	}

	public function get_mail_rich_data() {
		return '<p>Hi {{subscriber_first_name}},</p>
		<p>Great news! Your {{installments_paid_count}} out of {{installments_total_count}} installments for subscription {{subscription_id}} at {{site_title}} has been successfully paid.</p>
		<p><strong>Payment Details:</strong></p>
		<p><strong>Amount Paid:</strong> {{installment_amount}}</p>
		<p><strong>Status:</strong> Paid ✅</p>
		<p><strong>Installments Left:</strong> {{installments_left}}</p>
		<p><strong>Next Installment Due On:</strong> {{subscription_next_payment_date}}</p>
		<p>To avoid any interruption in your subscription, please make sure your payment method is up to date before the next installment date.</p>
		<p>👉 <a href="{{card_update_url}}">Update Payment Method</a></p>
		<p>If you have any questions about your payment or subscription, feel free to reach out anytime.</p>
		<p>Thank you for choosing us!</p>';
	}
}
