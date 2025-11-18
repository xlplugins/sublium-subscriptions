<?php

namespace Sublium_WCS\Includes\API;

use Sublium_WCS\Includes\Abstracts\API;
use Sublium_WCS\Includes\Controller\Email;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * Mails API class
 */
class Mails extends API {
	/**
	 * Class constructor.
	 */
	public function __construct() {
		$this->base = 'mails';
		parent::register_routes( array( 'list' ) );

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/email-preview',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_email_preview' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/send-test-email',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'send_test_mail' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<slug>[\w-]+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_item' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<slug>[\w-]+)',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'update_mail' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<slug>[\w-]+)/save-email-content',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'save_email_content' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<slug>[\w-]+)/status',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'update_email_status' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<slug>[\w-]+)/preview',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_email_preview_by_slug' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<slug>[\w-]+)/send-test-email',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'send_test_mail_by_slug' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);
	}

	/**
	 * Fetch all mails
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_items( $request ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$email_notifications = new Email();

		$email_notifications->load_all_available_mails();

		$available_mails = $email_notifications->get_available_mails();

		$available_mails = array_map(
			function ( $mail ) {
				if ( ! empty( $mail['template_data'] ) ) {
					if ( $mail['recipient'] === 'admin' ) {
						$admin_email = array( '{{admin_email}}' );
						if ( isset( $mail['template_data']['data']['other_recipients'] ) ) {
								$admin_email = array_merge( $admin_email, explode( ',', $mail['template_data']['data']['other_recipients'] ) );
						}
						$admin_email        = array_map( 'trim', $admin_email );
						$mail['recipients'] = implode( ', ', $admin_email );
					}
					if ( ! empty( $mail['day_field_enabled'] ) ) {
						$main_val = $this->get_dynamic_content( $mail['name'] );
						$input    = $main_val;
						if ( isset( $mail['template_data']['data']['day_field_input'] ) && ! empty( $mail['template_data']['data']['day_field_input'] ) ) {
							$input = $mail['template_data']['data']['day_field_input'];
						}
						$mail['name']        = str_replace( "{{{$main_val}}}", $input, $mail['name'] );
						$mail['description'] = str_replace( "{{{$main_val}}}", $input, $mail['description'] );
					}
					unset( $mail['template_data'] );
				}

				return $mail;
			},
			$available_mails
		);

		if ( ! empty( $available_mails ) ) {
			usort(
				$available_mails,
				function ( $a, $b ) {
					return $a['priority'] <=> $b['priority'];
				}
			);
		}

		$tabs = array(
			array(
				'id'    => 'subscription',
				'label' => __( 'Subscriptions', 'sublium-subscriptions-for-woocommerce' ),
			),
			array(
				'id'    => 'installment',
				'label' => __( 'Installments', 'sublium-subscriptions-for-woocommerce' ),
			),
			array(
				'id'    => 'admin',
				'label' => __( 'Admin', 'sublium-subscriptions-for-woocommerce' ),
			),
		);

		return $this->success_response(
			array(
				'items' => array_values( $available_mails ),
				'tabs'  => $tabs,
			),
			__( 'Emails Fetched Successfully', 'sublium-subscriptions-for-woocommerce' )
		);
	}

	/**
	 * Get dynamic content between from string
	 *
	 * @param $string
	 *
	 * @return string|null
	 */
	public function get_dynamic_content( $string = '' ) {
		if ( preg_match( '/\{\{(\S+)\}\}/', $string, $matches ) ) {
			return $matches[1];
		}

		return null;
	}

	public function get_item( $request ) {
		// VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$slug = isset( $this->args['slug'] ) ? $this->sanitize_rest_args( $this->args['slug'] ) : '';

		if ( empty( $slug ) ) {
			return $this->error_response( __( 'Slug is required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$email_notifications = new Email();

		$mail_obj = $email_notifications->get_mail_by_slug( $slug );

		if ( ! $mail_obj ) {
			return $this->error_response( __( 'Mail not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$email_data = $mail_obj->get_api_data();

		$email_data['status'] = isset( $email_data['enabled'] ) && $email_data['enabled'];

		if ( isset( $email_data['template_data'] ) && is_array( $email_data['template_data'] ) ) {
			$template_data = $email_data['template_data'];
			unset( $email_data['template_data'] );
			$email_data = array_merge( $email_data, $template_data );
		}

		return $this->success_response( array( 'items' => $email_data ), __( 'Emails Fetched Successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

	public function save_email_content( $request ) {
		// VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$slug = isset( $this->args['slug'] ) ? $this->sanitize_rest_args( $this->args['slug'] ) : '';

		if ( isset( $this->args['content'] ) ) {
			$content    = $this->is_json( $this->args['content'] ) ? json_decode( $this->args['content'], true ) : array();
			$this->args = wp_parse_args( $content, $this->args );
		}

		$subject             = $this->sanitize_rest_args( $this->args['subject'] );
		$template            = isset( $this->args['template'] ) ? $this->args['template'] : '';
		$extradata           = isset( $this->args['data'] ) ? $this->args['data'] : array();
		$type                = isset( $this->args['type'] ) ? $this->args['type'] : 1;
		$email_notifications = new Email();

		$mail_obj = $email_notifications->get_mail_by_slug( $slug );

		if ( ! $mail_obj ) {
			return $this->error_response( __( 'Mail not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$data = array();

		if ( ! empty( $subject ) ) {
			$data['subject'] = $subject;
		}

		if ( ! empty( $template ) ) {
			$data['template'] = $template;
		}

		if ( ! empty( $extradata ) ) {
			$data['data'] = $extradata;
		}
		if ( ! empty( $type ) ) {
			$data['type'] = $type;
		}

		$updated = $mail_obj->update_mail_content( $data );

		return $this->success_response( array(), __( 'Emails Saved Successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

	public function update_email_status( $request ) {
		// VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$slug   = isset( $this->args['slug'] ) ? $this->sanitize_rest_args( $this->args['slug'] ) : '';
		$status = isset( $this->args['status'] ) ? $this->sanitize_rest_args( $this->args['status'], 'int' ) : 0;

		$email_notifications = new Email();

		$mail_obj = $email_notifications->get_mail_by_slug( $slug );

		if ( ! $mail_obj ) {
			return $this->error_response( __( 'Mail not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$updated = $mail_obj->update_status( $status );

		// if( ! $updated ) {
		// $this->error_response( __( 'Failed to update status', 'sublium-subscriptions-for-woocommerce' ) );
		// }

		return $this->success_response( array( 'status' => $status ), __( 'Email template status updated successfully.”', 'sublium-subscriptions-for-woocommerce' ) );
	}

	public function get_email_preview( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$content = isset( $this->args['content'] ) ? $this->args['content'] : '';

		if ( empty( $content ) ) {
			return $this->error_response( __( 'Content is required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$type      = isset( $this->args['type'] ) ? $this->sanitize_rest_args( $this->args['type'], 'integer' ) : 1;
		$mail_obj  = new Email();
		$mail_data = $mail_obj->get_mail_body( array( 'template' => $content ), $type, array( 'is_preview' => true ) );
		$body      = $mail_data['body'] ?? '';

		return $this->success_response( array( 'body' => $body ), __( 'Emails preview loaded Successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

	public function get_email_preview_by_slug( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$slug = isset( $this->args['slug'] ) ? $this->sanitize_rest_args( $this->args['slug'] ) : '';

		$mail_obj = Email::get_instance();

		$mail_type_obj = $mail_obj->get_mail_by_slug( $slug );

		if ( ! $mail_type_obj ) {
			return $this->error_response( __( 'Mail not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$email_data = $mail_type_obj->get_api_data();
		if ( ! $email_data || ! isset( $email_data['template_data'] ) ) {
			return $this->error_response( __( 'Mail not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$email_data = $email_data['template_data'] ?? array();
		$type       = $email_data['type'] ?? 1;
		$response   = $mail_obj->get_mail_body( $email_data, $type, array( 'is_preview' => true ) );
		$body       = $response['body'] ?? '';

		return $this->success_response( array( 'body' => $body ), __( 'Emails preview loaded Successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

	public function send_test_mail( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$content = isset( $this->args['content'] ) ? $this->args['content'] : array();
		$email   = isset( $this->args['email'] ) ? $this->args['email'] : '';

		$content = $this->is_json( $content ) ? json_decode( $content, true ) : $content;

		if ( empty( $email ) ) {
			return $this->error_response( __( 'Email is required', 'sublium-subscriptions-for-woocommerce' ) );
		}
		if ( empty( $content ) ) {
			return $this->error_response( __( 'Content is required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$content['email']          = $email;
		$content['merge_tag_data'] = array(
			'is_preview' => true,
		);

		$email_notifications = new Email();
		$res                 = $email_notifications->send_email( $content );
		if ( ! $res ) {
			return $this->error_response( __( 'Failed to send test mail', 'sublium-subscriptions-for-woocommerce' ) );
		}

		return $this->success_response( array(), __( 'Test mail sent Successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

	public function send_test_mail_by_slug( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$slug  = isset( $this->args['slug'] ) ? $this->sanitize_rest_args( $this->args['slug'] ) : '';
		$email = isset( $this->args['email'] ) ? $this->args['email'] : '';
		if ( empty( $email ) ) {
			return $this->error_response( __( 'Email is required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$email_notifications = new Email();
		$mail_obj            = $email_notifications->get_mail_by_slug( $slug );

		if ( ! $mail_obj ) {
			return $this->error_response( __( 'Mail not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$mail_data                   = $mail_obj->get_api_data();
		$mail_data                   = $mail_data['template_data'] ?? array();
		$mail_data['email']          = $email;
		$mail_data['merge_tag_data'] = array(
			'is_preview' => true,
		);

		$res = $email_notifications->send_email( $mail_data );
		if ( ! $res ) {
			return $this->error_response( __( 'Failed to send test mail', 'sublium-subscriptions-for-woocommerce' ) );
		}

		return $this->success_response( array(), __( 'Test mail sent Successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

	public function update_mail( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$slug = isset( $this->args['slug'] ) ? $this->sanitize_rest_args( $this->args['slug'] ) : '';

		if ( isset( $this->args['content'] ) ) {
			$content    = $this->is_json( $this->args['content'] ) ? json_decode( $this->args['content'], true ) : array();
			$this->args = wp_parse_args( $content, $this->args );
		}

		$subject             = $this->sanitize_rest_args( $this->args['subject'] );
		$template            = isset( $this->args['template'] ) ? $this->args['template'] : '';
		$extradata           = isset( $this->args['data'] ) ? $this->args['data'] : array();
		$type                = isset( $this->args['type'] ) ? $this->args['type'] : 1;
		$email_notifications = new Email();

		$mail_obj = $email_notifications->get_mail_by_slug( $slug );

		if ( ! $mail_obj ) {
			return $this->error_response( __( 'Mail not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$data = array();

		if ( ! empty( $subject ) ) {
			$data['subject'] = $subject;
		}

		if ( ! empty( $template ) ) {
			$data['template'] = $template;
		}

		if ( ! empty( $extradata ) ) {
			$data['data'] = $extradata;
		}
		if ( ! empty( $type ) ) {
			$data['type'] = $type;
		}

		$updated = $mail_obj->update_mail_content( $data );

		// if( ! $updated ) {
		// return $this->error_response( __( 'Failed to save email content', 'sublium-subscriptions-for-woocommerce' ) );
		// }

		return $this->success_response( array(), __( 'Emails Saved Successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}
}
