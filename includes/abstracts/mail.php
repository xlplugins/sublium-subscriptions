<?php

namespace Sublium_WCS\Includes\Abstracts;

use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;
use Sublium_WCS\Includes\Helpers\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

abstract class Mail {
	/**
	 * Slug of mail should be same as class name BWFCRM_Transactional_Mail_Base{ slug }
	 *
	 * @var string
	 */
	protected $slug = '';

	/**
	 * Name of mail
	 *
	 * @var string
	 */
	protected $name = '';

	/**
	 * Description of mail
	 *
	 * @var string
	 */
	protected $description = '';
	/**
	 * Description of mail
	 *
	 * @var string
	 */
	protected $subject = '';
	/**
	 * Is enabled by user
	 *
	 * @var bool
	 */
	protected $enabled = false;

	/**
	 * Supported block
	 *
	 * @var array
	 */
	protected $supported_block = array();

	/**
	 * Priority of mail to change position of mail in mail list
	 *
	 * @var int
	 */
	protected $priority = 10;

	/**
	 * Supported merge tag groups
	 *
	 * @var array
	 */
	protected $merge_tag_group = array();

	/**
	 * Recipient of mail Admin | Customer
	 *
	 * @var string
	 */
	protected $recipient = '';

	/**
	 * Data for template data to make mail
	 *
	 * @var array
	 */
	protected $template_data = array();
	/**
	 * Day input field enabled
	 */
	protected $day_field_enabled = false;

	protected $mail_group = array( 'general' );

	/**
	 * notification lvl
	 *
	 * @var bool
	 */
	protected $lvl = 0;

	/**
	 * @function get_data
	 */
	public function get_data( $key ) {
		if ( property_exists( $this, $key ) ) {
			return $this->{$key};
		}

		return null;
	}

	/**
	 * Check if mail is valid with dependency
	 *
	 * @return bool
	 */
	public function is_valid() {
		return true;
	}

	/**
	 * Is enabled
	 */
	public function is_enabled() {
		return $this->enabled;
	}

	/**
	 * Set status based on template data
	 *
	 * @return void
	 */
	public function set_mail_data( $data ) {
		if ( empty( $data ) ) {
			return;
		}
		if ( isset( $data['status'] ) ) {
			$this->enabled = $data['status'] === 'enabled';
			unset( $data['status'] );
		}
		$this->template_data = $data;
	}

	/**
	 * Returns API data
	 *
	 * @return array
	 */
	public function get_api_data() {
		return array(
			'slug'              => $this->slug,
			'name'              => $this->name,
			'mail_group'        => $this->mail_group,
			'description'       => $this->description,
			'subject'           => $this->subject,
			'enabled'           => $this->enabled,
			'priority'          => $this->priority,
			'recipient'         => $this->recipient,
			'template_data'     => $this->template_data,
			'merge_tag_group'   => $this->merge_tag_group,
			'supported_block'   => $this->supported_block,
			'day_field_enabled' => $this->day_field_enabled,
			'lvl'               => $this->lvl,
		);
	}

	/**
	 * Get mail plain data
	 *
	 * @return array
	 */
	public function get_mail_plain_data() {
		$from_name        = get_option( 'woocommerce_email_from_name', get_option( 'blogname' ) );
		$from_email       = get_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) );
		$reply_to_address = get_option( 'woocommerce_email_reply_to_address', '' );

		return array(
			'subject'  => $this->subject,
			'type'     => 1, // 1 for html, 2 for block editor
			'template' => $this->get_mail_rich_data(),
			'data'     => array(
				'preheader'      => '',
				'utmEnabled'     => false,
				'utm'            => array(),
				'from_name'      => $from_name,
				'from_email'     => $from_email,
				'reply_to_email' => $reply_to_address,
			),
		);
	}

	/**
	 * Get mail rich data
	 *
	 * @return string
	 */
	abstract public function get_mail_rich_data();

	/**
	 * Update status of mail
	 *
	 * @param $status
	 *
	 * @return bool
	 */
	public function update_status( $status ) {
		$this->template_data['status'] = $status ? 'enabled' : 'disabled';

		return update_option( "sublium_wcs_email_template_$this->slug", $this->template_data );
	}

	/**
	 * Update mail content
	 *
	 * @param $data
	 *
	 * @return bool
	 */
	public function update_mail_content( $data ) {
		$updated_data           = array_merge( $this->template_data, $data );
		$updated_data['status'] = $this->enabled ? 'enabled' : 'disabled';

		if ( ! get_option( 'sublium_wcs_email_template_updated', false ) ) {
			update_option( 'sublium_wcs_email_template_updated', true );
		}

		return update_option( "sublium_wcs_email_template_$this->slug", $updated_data );
	}

	/**
	 * Get mail Recipients
	 *
	 * @return string
	 */
	public function get_recipients( $data = array() ) {
		if ( $this->recipient === 'customer' ) {
			if ( ! empty( $data['order'] ) && $data['order'] instanceof \WC_Order ) {
				return $data['order']->get_billing_email();
			}
			if ( isset( $data['subscription'] ) && $data['subscription'] instanceof Subscription ) {
				$meta_data_of_subscription = $data['subscription']->get_meta_data();
				$email                     = isset( $meta_data_of_subscription['billing_details']['email'] ) ? $meta_data_of_subscription['billing_details']['email'] : '';

				return $email;
			}
		} else {
			if ( $this->template_data && isset( $this->template_data['data'] ) && isset( $this->template_data['data']['other_recipients'] ) && ! empty( $this->template_data['data']['other_recipients'] ) ) {
				return $this->template_data['data']['other_recipients'];
			}

			return get_option( 'admin_email' );
		}

		return '';
	}
}
