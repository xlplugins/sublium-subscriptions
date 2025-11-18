<?php

namespace Sublium_WCS\Includes\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\API;

class Notifications extends API {
	/**
	 * Notifications constructor.
	 */
	public function __construct() {
		$this->base = 'notifications';
		parent::register_routes( array( 'list' ) );
	}

	/**
	 * Get notifications list
	 *
	 * @param \WP_REST_Request $request
	 *
	 * @return \WP_Error|\WP_REST_Response
	 */
	public function get_items( $request ) {
		$notifications = $this->get_notifications();

		return $this->success_response(
			array(
				'items'      => $notifications,
				'total'      => count( $notifications ),
				'pagination' => array(
					'total' => count( $notifications ),
					'page'  => 1,
					'pages' => 1,
				),
			),
			__( 'Notifications retrieved successfully', 'sublium-subscriptions-for-woocommerce' )
		);
	}

	/**
	 * Get static notifications data
	 *
	 * @return array
	 */
	private function get_notifications() {
		$notifications = array();

		// Static notification 1: Cron is not working
		$notifications[] = array(
			'key'     => 'cron_not_working',
			'type'    => 'error',
			'title'   => __( 'Error! Cron is not working', 'sublium-subscriptions-for-woocommerce' ),
			'content' => __( 'Sublium can\'t run renewals because cron isn\'t executing. Scheduled actions are queued but not processing.', 'sublium-subscriptions-for-woocommerce' ),
			'actions' => array(
				array(
					'label'     => __( 'Contact Support', 'sublium-subscriptions-for-woocommerce' ),
					'className' => 'fk-primary-button',
					'href'      => '',
					'target'    => '_blank',
				),
				array(
					'label'     => __( 'Learn More', 'sublium-subscriptions-for-woocommerce' ),
					'className' => 'fk-learn-more-button',
					'href'      => '',
					'target'    => '_blank',
					'icon'      => 'external-link',
				),
			),
		);

		// Static notification 2: No saved payment token
		$notifications[] = array(
			'key'     => 'no_payment_token_1',
			// 'type'    => 'error',
			'title'   => __( 'Error! No saved payment token', 'sublium-subscriptions-for-woocommerce' ),
			'content' => __( '{Subscription-name} has no saved payment token, so automatic renewal can\'t be charged.', 'sublium-subscriptions-for-woocommerce' ),
			'actions' => array(
				array(
					'label'     => __( 'Learn More', 'sublium-subscriptions-for-woocommerce' ),
					'className' => 'fk-learn-more-button',
					'href'      => '',
					'target'    => '_blank',
					'icon'      => 'external-link',
				),
			),
		);

		// Static notification 3: No saved payment token (another example)
		$notifications[] = array(
			'key'     => 'no_payment_token_2',
			'type'    => 'error',
			'title'   => __( 'Error! No saved payment token', 'sublium-subscriptions-for-woocommerce' ),
			'content' => __( '{Subscription-name} has no saved payment token, so automatic renewal can\'t be charged.', 'sublium-subscriptions-for-woocommerce' ),
			'actions' => array(
				array(
					'label'     => __( 'Learn More', 'sublium-subscriptions-for-woocommerce' ),
					'className' => 'fk-learn-more-button',
					'href'      => '',
					'target'    => '_blank',
					'icon'      => 'external-link',
				),
			),
		);

		// Static notification 4: Gateway API error
		$notifications[] = array(
			'key'     => 'gateway_error_1',
			'type'    => 'error',
			'title'   => __( 'Error!', 'sublium-subscriptions-for-woocommerce' ),
			'content' => __( '{gateway_name} returned an API error while charging subscription.', 'sublium-subscriptions-for-woocommerce' ),
			'actions' => array(
				array(
					'label'     => __( 'Go to Logs', 'sublium-subscriptions-for-woocommerce' ),
					'className' => 'fk-primary-button',
					'href'      => admin_url( 'admin.php?page=sublium#/logs' ),
					'target'    => '_self',
				),
				array(
					'label'     => __( 'Learn More', 'sublium-subscriptions-for-woocommerce' ),
					'className' => 'fk-learn-more-button',
					'href'      => '',
					'target'    => '_blank',
					'icon'      => 'external-link',
				),
			),
		);

		// Static notification 5: Warning example
		$notifications[] = array(
			'key'     => 'warning_example',
			'type'    => 'error',
			'title'   => __( 'Warning! Action required', 'sublium-subscriptions-for-woocommerce' ),
			'content' => __( 'Some subscriptions require your attention. Please review and take necessary actions.', 'sublium-subscriptions-for-woocommerce' ),
			'actions' => array(
				array(
					'label'     => __( 'Review Now', 'sublium-subscriptions-for-woocommerce' ),
					'className' => 'fk-primary-button',
					'href'      => admin_url( 'admin.php?page=sublium#/subscriptions' ),
					'target'    => '_self',
				),
			),
		);

		return apply_filters( 'sublium_wcs_admin_api_notifications', $notifications );
	}
}
