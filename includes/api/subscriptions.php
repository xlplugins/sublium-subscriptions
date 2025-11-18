<?php

namespace Sublium_WCS\Includes\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Helpers\Data;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscriptionmodifier;
use Sublium_WCS\Includes\database\SubscriptionActivity as SubscriptionActivityDb;
use Sublium_WCS\Includes\database\Subscriptions as SubscriptionsDB;
use Sublium_WCS\Includes\database\Subscribers as SubscribersDB;
use Sublium_WCS\Includes\Main\Subscriptions as SubscriptionMain;
use Sublium_WCS\Includes\Abstracts\API;
use Sublium_WCS\Includes\Helpers\Dates;
use Sublium_WCS\Includes\Helpers\Plan as PlanHelper;
use Sublium_WCS\Includes\Helpers\Subscription;
use Sublium_WCS\Includes\Helpers\Utility;
use Sublium_WCS\Includes\Main\Plans as PlansController;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription as SubscriptionController;
use WC_Order;
use WP_REST_Server;
use WC_Product;

class Subscriptions extends API {
	/**
	 * Settings constructor.
	 */
	public function __construct() {
		$this->base = 'subscriptions';
		parent::register_routes( array( 'list', 'delete', 'get', 'post' ) );

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<id>[\d]+)/status',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'update_subscription_status' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<id>[\d]+)/delete-line-item',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'delete_line_item' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<id>[\d]+)/orders',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_subscription_orders' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/bulk-delete',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'bulk_delete' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/plans',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_subscription_plans' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check_logged_in_user' ),
			)
		);
	}

	public function delete_line_item( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$id           = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;
		$line_item_id = isset( $this->args['line_item_id'] ) ? $this->sanitize_rest_args( $this->args['line_item_id'], 'int' ) : 0;
		if ( empty( $id ) ) {
			return $this->error_response( __( 'No subscription id provided', 'sublium-subscriptions-for-woocommerce' ) );
		}
		if ( empty( $line_item_id ) ) {
			return $this->error_response( __( 'No Item id provided', 'sublium-subscriptions-for-woocommerce' ) );
		}
		$subscription      = new SubscriptionsDB();
		$subscription_data = $subscription->get( $id );

		if ( empty( $subscription_data ) ) {
			return $this->error_response( __( 'Subscription entry not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$parent_order_id = $subscription_data['parent_order_id'];

		if ( empty( $parent_order_id ) ) {
			return $this->error_response( __( 'Subscription parent order not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$order = wc_get_order( $parent_order_id );
		if ( ! $order ) {
			return $this->error_response( __( 'No subscription Order Found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Remove the item
		wc_delete_order_item( $line_item_id );

		// Calculate totals and save the order
		$order->calculate_totals();
		$order->save();

		return $this->success_response( array(), __( 'Successfully item deleted', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Update subscription status
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function update_subscription_status( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$id     = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;
		$action = isset( $this->args['action'] ) ? $this->sanitize_rest_args( $this->args['action'] ) : '';
		$date   = isset( $this->args['date'] ) ? $this->sanitize_rest_args( $this->args['date'] ) : '';
		if ( $action === '' ) {
			return $this->error_response( __( 'Action is required', 'sublium-subscriptions-for-woocommerce' ) );
		}
		try {
			$subscription = new SubscriptionController( $id );

			if ( $subscription->exists === false ) {
				return $this->error_response( __( 'Subscription not found', 'sublium-subscriptions-for-woocommerce' ) );
			}

			$updated = false;
			$message = __( 'Successfully updated subscription.', 'sublium-subscriptions-for-woocommerce' );
			switch ( $action ) {
				case 'resume':
					if ( $subscription->get_status() === $subscription::STATUSES['PAUSED'] ) {
						$updated = $subscription->resume( Subscription::ACTIVITY_USER_TYPES['ADMIN'] );
						$message = __( 'Subscription Resumed', 'sublium-subscriptions-for-woocommerce' );
					} else {
						$this->error_response( __( 'Invalid status', 'sublium-subscriptions-for-woocommerce' ) );
					}
					break;
				case 'pause':
					$updated = $subscription->pause( Subscription::ACTIVITY_USER_TYPES['ADMIN'] );
					$message = __( 'Subscription Paused', 'sublium-subscriptions-for-woocommerce' );
					break;
				case 'cancel':
					$updated = $subscription->cancel( Subscription::ACTIVITY_USER_TYPES['ADMIN'] );
					$message = __( 'Subscription Cancelled', 'sublium-subscriptions-for-woocommerce' );
					break;
				case 'reschedule':
					if ( empty( $date ) ) {
						return $this->error_response( __( 'Date is required', 'sublium-subscriptions-for-woocommerce' ) );
					}
					if ( ! Dates::date_to_time( $date ) ) {
						return $this->error_response( __( 'Invalid date', 'sublium-subscriptions-for-woocommerce' ) );
					}
					$sub_modifier = new Subscriptionmodifier( $subscription );
					$updated      = $sub_modifier->reschedule_payment( $date, Subscription::ACTIVITY_USER_TYPES['ADMIN'] );
					$message      = __( 'Subscription Rescheduled', 'sublium-subscriptions-for-woocommerce' );
					break;
				case 'renew_now':
					$res = SubscriptionMain::get_instance()->process_renew_now( $subscription, true );

					if ( ! isset( $res['result'] ) || ! $res['result'] ) {
						$updated = false;
						$message = $res['message'] ?? __( 'Failed to renew', 'sublium-subscriptions-for-woocommerce' );
					} else {
						$updated = true;
						$message = __( 'Subscription Renewed', 'sublium-subscriptions-for-woocommerce' );
					}
					break;
				case 'restart':
					$updated = $subscription->restart( Subscription::ACTIVITY_USER_TYPES['ADMIN'] );
					$message = __( 'Subscription Restarted', 'sublium-subscriptions-for-woocommerce' );
					break;
				case 'resubscribe':
					$updated = SubscriptionMain::get_instance()->process_resubscribe_now( $subscription, Subscription::ACTIVITY_USER_TYPES['ADMIN'] );
					$message = __( 'Subscription Resubscribed', 'sublium-subscriptions-for-woocommerce' );
					break;
				default:
					return $this->error_response( __( 'Invalid status', 'sublium-subscriptions-for-woocommerce' ) );
			}
			if ( ! $updated ) {
				return $this->error_response( __( 'Failed to update', 'sublium-subscriptions-for-woocommerce' ) );
			}
		} catch ( \Exception $e ) {
			// translators: %s is the error message
			return $this->error_response( sprintf( __( 'Failed to update. Error: %s', 'sublium-subscriptions-for-woocommerce' ), $e->getMessage() ) );

		}

		return $this->success_response(
			array(
				'status'  => $subscription->get_status(),
				'message' => $message,
			),
			$message
		);
	}

	/**
	 * Get subscriptions
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_items( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$search      = isset( $this->args['search'] ) ? $this->sanitize_rest_args( $this->args['search'], 'string' ) : '';
		$limit       = isset( $this->args['limit'] ) ? $this->sanitize_rest_args( $this->args['limit'], 'int' ) : 10;
		$offset      = isset( $this->args['offset'] ) ? $this->sanitize_rest_args( $this->args['offset'], 'int' ) : 0;
		$order       = isset( $this->args['order'] ) ? $this->sanitize_rest_args( $this->args['order'], 'string' ) : 'DESC';
		$orderby     = isset( $this->args['orderby'] ) ? $this->sanitize_rest_args( $this->args['orderby'], 'string' ) : 'created_at';
		$filter_list = isset( $this->args['filter_list'] ) ? $this->sanitize_rest_args( $this->args['filter_list'], 'bool' ) : false;
		$filter_data = isset( $this->args['filters'] ) ? $this->args['filters'] : array();

		if ( ! empty( $filter_data ) && $this->is_json( $filter_data ) ) {
			$filter_data = json_decode( $filter_data, true );
		}

		$args         = array();
		$subscription = new SubscriptionsDB();

		if ( ! empty( $search ) ) {
			$args = array(
				'search_str' => array(
					'operator' => 'LIKE',
					'value'    => '%' . $search . '%',
				),
			);
		}

		if ( ! empty( $filter_data ) ) {
			$formatted_filters = $subscription->get_formatted_filter_args( $filter_data );

			if ( ! empty( $formatted_filters ) ) {
				$args = array_merge( $args, $formatted_filters );
			}
		}

		$subscriptions = $subscription->read( $args, $limit, $offset, $orderby, $order, 'id, user_id, items, plan_id' );

		if ( $filter_list ) {
			$this->extra_data['filterList'] = $subscription->get_filter_list();
		}

		if ( empty( $subscriptions ) ) {
			return $this->success_response( array( 'items' => array() ), __( 'No Subscriptions Found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$subscriptions = $this->get_formatted_list_data( $subscriptions );

		$this->extra_data = array_merge(
			$this->extra_data,
			array(
				'total'  => $subscription->count( $args ),
				'limit'  => $limit,
				'offset' => $offset,
			)
		);

		return $this->success_response( array( 'items' => $subscriptions ), __( 'Successfully fetched Subscriptions', 'sublium-subscriptions-for-woocommerce' ) );
	}

	public function delete_item( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$id = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;

		$subscription = new SubscriptionController( $id );

		if ( $subscription->exists === false ) {
			return $this->error_response( __( 'Subscription not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$deleted = $subscription->delete();

		if ( ! $deleted ) {
			return $this->error_response( __( 'Failed to delete', 'sublium-subscriptions-for-woocommerce' ) );
		}

		return $this->success_response( array(), __( 'Plan Group Deleted Successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

	public function get_item( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$id = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;

		$subscription = new SubscriptionController( $id );

		if ( $subscription->exists === false ) {
			return $this->error_response( __( 'Subscription not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$plan_type = $subscription->get_plan_type();

		$plan_type_label = '';

		if ( $plan_type ) {
			$planType = PlanHelper::get_plan_types();

			$plan_type_label = isset( $planType[ $plan_type ] ) ? $planType[ $plan_type ]['name'] : '';
		}

		$user_id   = $subscription->get_user_id();
		$user_data = array();
		if ( $user_id ) {
			$user_data = Utility::get_users_data( array( $user_id ) )[ $user_id ];
		}
		$order             = wc_get_order( $subscription->get_parent_order_id() );
		$user_data['name'] = ucfirst( strtolower( $order->get_billing_first_name() ) ) . ' ' . ucfirst( strtolower( $order->get_billing_last_name() ) );
		try {
			$checkout_fields = Subscription::get_merged_checkout_fields( $id ) ?? array();
		} catch ( \Error $e ) {
			$checkout_fields = array();
		}

		// Get subscriber ID
		$subscriber_id = null;
		if ( $user_id > 0 ) {
			$subscribers_db = new SubscribersDB();
			$subscriber     = $subscribers_db->get( array( 'user_id' => $user_id ) );
			if ( $subscriber ) {
				$subscriber_id = absint( $subscriber['id'] );
			}
		}

		$ids  = $subscription->get_items();
		$data = array(
			'id'                         => $subscription->get_id(),
			'contact'                    => $user_id,
			'subscriber_id'              => $subscriber_id,
			'contact_data'               => $user_data,
			'plan_label'                 => $plan_type_label,
			'frequency'                  => array(), // @todo make it dynamic with subscription meta
			'created_on'                 => $subscription->get_created_at(),
			'next_payment'               => $subscription->get_next_payment_date_only(),
			'last_order'                 => $subscription->get_last_payment_date(),
			'end_on'                     => $subscription->get_end_date(),
			'products'                   => Utility::get_product_data( $ids ),
			'plan_data'                  => $this->get_plan_data_for_subscription( $subscription ),
			'formatted_amount'           => $subscription->get_formatted_order_total( 'only_price' ),
			'status'                     => $subscription->get_status(),
			'plan_type'                  => $subscription->get_plan_type(),
			'amount'                     => $subscription->get_totals(),
			'order_id'                   => $subscription->get_parent_order_id(),
			'renewal_count'              => $subscription->get_renewal_count(),
			'subscription_items'         => $subscription->get_subscription_items(),
			'billing_address'            => $subscription->get_meta( 'billing_details' ),
			'shipping_address'           => $subscription->get_meta( 'shipping_details' ),
			'formatted_billing_address'  => $subscription->get_billing_address(),
			'free_trial_ends_on'         => $subscription->get_trial_end_date(),
			'formatted_shipping_address' => $subscription->get_shipping_address(),
			'trial'                      => $subscription->get_trial(),
			'payment_data'               => Subscription::get_payment_method( $subscription ),
			'shipping_field_schema'      => $this->get_checkout_fields_schema( 'shipping', $checkout_fields ),
			'billing_field_schema'       => $this->get_checkout_fields_schema( 'billing', $checkout_fields ),
			'frequency_text'             => \Sublium_WCS\Includes\Helpers\Data::get_subscription_period_strings( $subscription->get_meta( 'billing_frequency' ), Dates::get_billing_interval_string( $subscription->get_meta( 'billing_interval' ) ) ),
			'signup_fee'                 => '',
			'billing_frequency'          => $subscription->get_meta( 'billing_frequency' ),
			'billing_interval'           => $subscription->get_meta( 'billing_interval' ),
			'billing_length'             => $subscription->get_meta( 'billing_length' ),
			'free_trial'                 => $subscription->get_meta( 'free_trial' ),
		);

		if ( in_array(
			$subscription->get_status(),
			array(
				SubscriptionController::STATUSES['CANCELLED'],
				SubscriptionController::STATUSES['PENDING_CANCEL'],
			)
		) ) {
			$data['cancelled_by']     = '';
			$subscription_activity_db = new SubscriptionActivityDb();
			$activity_data            = $subscription_activity_db->read(
				array(
					'object_type'     => Subscription::ACTIVITY_OBJECT_TYPE['STATUS'],
					'action'          => Subscription::ACTIVITY_ACTION['MODIFIED'],
					'subscription_id' => $subscription->get_id(),
					'new_value'       => array(
						'operator' => 'IN',
						'value'    => array(
							SubscriptionController::STATUSES['CANCELLED'],
							SubscriptionController::STATUSES['PENDING_CANCEL'],
						),
					),
				),
				1,
				0,
				'id',
				'DESC'
			);
			$ac_data                  = $activity_data[0] ?? array();
			if ( ! empty( $ac_data['user_type'] ) && intval( $ac_data['user_type'] ) === Subscription::ACTIVITY_USER_TYPES['CUSTOMER'] ) {
				$data['cancelled_by'] = 'customer';
			}
			$data['cancelled_at'] = $ac_data['created_at'] ?? '';
		}

		return $this->success_response( array( 'item' => $data ), __( 'Successfully fetched Subscription', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Get subscription plan data
	 *
	 * @param $subscription SubscriptionController
	 *
	 * @return mixed
	 */
	public function get_plan_data_for_subscription( $subscription ) {

		$data   = array(
			array(
				'key'   => __( 'Name', 'sublium-subscriptions-for-woocommerce' ),
				'value' => $subscription->get_plan()->get_title(),
			),
			array(
				'key'   => __( 'Created On', 'sublium-subscriptions-for-woocommerce' ),
				'value' => Dates::get_date_to_display( $subscription->get_created_at() ),
			),
			array(
				'key'   => __( 'Frequency', 'sublium-subscriptions-for-woocommerce' ),
				'value' => Data::get_subscription_period_strings( $subscription->get_meta( 'billing_frequency' ), Dates::get_billing_interval_string( $subscription->get_meta( 'billing_interval' ) ) ),
			),
		);
		$status = (int) $subscription->get_status();
		if ( (int) ( $subscription->get_plan_type() ) === 3 ) {

			$total = $subscription->get_meta( 'billing_length' );

			if ( $subscription->get_status() === SubscriptionController::STATUSES['COMPLETED'] ) {
				$no_of_paid_installments = $total;
			} else {
				$remaining_days          = $subscription->get_plan()->get_remaining_pending_amount_pay_day( $subscription->get_created_at() );
				$no_of_paid_installments = $subscription->get_successful_payment_count() + ( $remaining_days < 1 ? 1 : 0 );
			}
			$downpayment = $subscription->get_downpayment();
			if ( $downpayment > 0 ) {
				$data[] = array(
					'key'   => __( 'Down Payment', 'sublium-subscriptions-for-woocommerce' ),
					'value' => $subscription->get_price( $downpayment ),
				);
			}
			$data[]                    = array(
				'key'   => __( 'Installment Amount', 'sublium-subscriptions-for-woocommerce' ),
				'value' => $subscription->get_price( $subscription->get_totals() ),
			);
			$installment_payment_total = Subscription::get_installment_payment_summary( $subscription, 'total' );
			$data[]                    = array(
				'key'   => __( 'Total Amount', 'sublium-subscriptions-for-woocommerce' ),
				'value' => $subscription->get_price( $installment_payment_total ),
			);
			if ( in_array( $status, SubscriptionController::STATUS_ACTIVE ) ) {
				$data[] = array(
					'key'   => __( 'Next Payment Date', 'sublium-subscriptions-for-woocommerce' ),
					'value' => date_i18n( wc_date_format() . ' ' . wc_time_format(), strtotime( $subscription->get_next_payment_date_only() ) ),
				);
			}
			$data[] = array(
				'key'   => __( 'Installments', 'sublium-subscriptions-for-woocommerce' ),
				// translators: %1$d is the number of paid installments, %2$d is the total number of installments
				'value' => sprintf( __( '%1$d/%2$d Paid', 'sublium-subscriptions-for-woocommerce' ), $no_of_paid_installments, $total ),
			);

		} else {
			$end_date    = $subscription->get_end_date();
			$data[]      = array(
				'key'   => __( 'Expiry', 'sublium-subscriptions-for-woocommerce' ),
				'value' => ! empty( $end_date ) ? Dates::get_date_to_display( $end_date ) : __( 'Until Cancelled', 'sublium-subscriptions-for-woocommerce' ),
			);
			$sign_up_fee = $subscription->get_signup_fee();
			if ( $sign_up_fee > 0 ) {
				$data[] = array(
					'key'   => __( 'Signup Fee', 'sublium-subscriptions-for-woocommerce' ),
					'value' => $subscription->get_price( $sign_up_fee ),
				);
			}
			$trial_day = $subscription->get_trial();
			if ( $trial_day > 0 ) {
				if ( $status === SubscriptionController::STATUSES['TRIALING'] ) {
					$trial_end_date = $subscription->get_next_payment_date_only();
					// calculate the trial days left from the trial end date
					$current_time       = time();
					$trial_end_time     = strtotime( $trial_end_date );
					$days_left          = max( 0, ceil( ( $trial_end_time - $current_time ) / DAY_IN_SECONDS ) );
					$formatted_end_date = date_i18n( 'j M Y', $trial_end_time );
					// translators: %1$d is the number of days left, %2$s is the formatted end date
					$trial_text = sprintf( __( '%1$d days left (ends %2$s)', 'sublium-subscriptions-for-woocommerce' ), $days_left, $formatted_end_date );
				} else {
					$trial_text = $trial_day . ' ' . _n( 'Day', 'Days', $trial_day, 'sublium-subscriptions-for-woocommerce' ) . ' (' . __( 'Completed', 'sublium-subscriptions-for-woocommerce' ) . ')';
				}

				$data[] = array(
					'key'   => __( 'Trial', 'sublium-subscriptions-for-woocommerce' ),
					'value' => $trial_text,
				);
			}
			if ( in_array( $status, SubscriptionController::STATUS_ACTIVE ) ) {
				$data[] = array(
					'key'   => __( 'Next Payment Date', 'sublium-subscriptions-for-woocommerce' ),
					'value' => date_i18n( wc_date_format() . ' ' . wc_time_format(), strtotime( $subscription->get_next_payment_date_only() ) ),
				);
			}
		}
		return $data;
	}

	/**
	 * Get formatted list data
	 *
	 * @param $items
	 *
	 * @return array
	 */
	public function get_formatted_list_data( $items ) {
		$formatted_items = array();
		$users           = array();
		$product         = array();
		$plans           = array();
		foreach ( $items as $item ) {
			$users[] = $item['user_id'];
			if ( ! empty( $item['plan_id'] ) && is_array( $item['plan_id'] ) ) {
				$plans = array_merge( $plans, $item['plan_id'] );
			}
			if ( is_array( $item['items'] ) && ! empty( $item['items'] ) ) {
				$product = array_merge( $product, $item['items'] );
			}
		}

		$users_data = ! empty( $users ) ? Utility::get_users_data( $users ) : array();

		$product_data = ! empty( $product ) ? Utility::get_product_data( $product ) : array();

		$planType = PlanHelper::get_plan_types();

		foreach ( $items as $item ) {

			$sub   = new SubscriptionController( $item['id'] );
			$order = wc_get_order( $sub->get_parent_order_id() );
			if ( ! $order instanceof WC_Order ) {
				continue;
			}
			$order_array = $sub->get_renewal_orders();

			$orders_count = '-';
			if ( is_array( $order_array ) ) {
				$total_count = count( $order_array );
				if ( $sub->get_parent_order_id() ) {
					++$total_count;
				}
				$orders_count = $total_count;
			}
			$user_data = isset( $users_data[ $item['user_id'] ] ) ? $users_data[ $item['user_id'] ] : array();

			$user_data['name'] = ucfirst( strtolower( $order->get_billing_first_name() ) ) . ' ' . ucfirst( strtolower( $order->get_billing_last_name() ) );

			// Format amount with billing period
			$billing_frequency  = $sub->get_meta( 'billing_frequency' ) ?: 1;
			$billing_interval   = $sub->get_meta( 'billing_interval' ) ?: 3;
			$interval_string    = Dates::get_billing_interval_string( $billing_interval );
			$period_text        = \Sublium_WCS\Includes\Helpers\Data::get_billing_period_text( $billing_frequency, $interval_string );
			$amount_with_period = $sub->get_formatted_order_total( 'only_price' ) . ' / ' . $period_text;

			$formatted_items[] = array(
				'id'           => $sub->get_id(),
				'contact'      => $user_data,
				'frequency'    => \Sublium_WCS\Includes\Helpers\Data::get_subscription_period_strings( $billing_frequency, $interval_string ),
				'created_on'   => $sub->get_created_at(),
				'next_payment' => $sub->get_next_payment_date_only(),
				'last_order'   => $sub->get_last_payment_date(),
				'orders'       => $orders_count,
				'end_on'       => $sub->get_end_date(),
				'plan_label'   => isset( $planType[ $sub->get_plan_type() ] ) ? $planType[ $sub->get_plan_type() ]['name'] : '',
				'products'     => is_array( $item['items'] ) && ! empty( $item['items'] ) ? array_filter(
					array_map(
						function ( $product ) use ( $product_data ) {
							return isset( $product_data[ $product ] ) ? $product_data[ $product ] : array();
						},
						$item['items']
					)
				) : array(),
				'amount'       => $amount_with_period,
				'status'       => $sub->get_status(),
			);

		}

		return $formatted_items;
	}

	/**
	 * Get plan data
	 *
	 * @param $plans
	 *
	 * @return array
	 */
	public function get_plan_data( $plans ) {

		if ( ! is_array( $plans ) || empty( $plans ) ) {
			return array();
		}

		$plan_data = array();
		$plans     = array_unique( $plans );

		foreach ( $plans as $plan ) {
			$data = PlansController::get_plan_by_id( $plan );
			if ( empty( $data ) ) {
				continue;
			}
			$plan_data[ $plan ] = $data->get_subscription_period_strings();
		}

		return $plan_data;
	}

	/**
	 * Get fields schema
	 *
	 * @param string $type
	 * @param array  $fields
	 *
	 * @return array
	 */
	public function get_checkout_fields_schema( $type = '', $fields = array() ) {
		if ( empty( $type ) ) {
			return array();
		}

		$fields_data = isset( $fields[ $type ] ) ? $fields[ $type ] : array();

		return ! empty( $fields_data ) ? $this->get_fields_schema( $fields_data, $type ) : array();
	}

	/**
	 * Get fields schema
	 *
	 * @param array  $fields
	 * @param string $type
	 *
	 * @return array
	 */
	public function get_fields_schema( $fields = array(), $type = '' ) {
		$field_schema = array();

		foreach ( $fields as $key => $value ) {
			if ( isset( $value['type'] ) && in_array( $value['type'], array( 'wfacp_html', 'wfacp_wysiwyg' ), true ) ) {
				continue;
			}
			$field = array();

			if ( ! empty( $type ) && substr( $key, 0, strlen( $type . '_' ) ) === $type . '_' ) {
				$key = substr( $key, strlen( $type . '_' ) );
			}

			$field['key']      = $key;
			$field['type']     = isset( $value['type'] ) ? $value['type'] : 'text';
			$field['label']    = isset( $value['label'] ) ? $value['label'] : '';
			$field['required'] = isset( $value['required'] ) ? $value['required'] : false;
			$field['priority'] = isset( $value['priority'] ) ? $value['priority'] : 0;
			switch ( $field['type'] ) {
				case 'radio':
				case 'wfacp_radio':
					$field['type']    = 'radio';
					$field['options'] = isset( $value['options'] ) ? $value['options'] : array();
					break;
				case 'select':
				case 'select2':
					$field['type']    = 'select';
					$field['options'] = isset( $value['options'] ) ? $value['options'] : array();
					break;
				case 'multiselect':
					$field['type']     = 'select';
					$field['multiple'] = true;
					$field['options']  = isset( $value['options'] ) ? $value['options'] : array();
					break;
				case 'tel':
					$field['type'] = 'number';
					break;
				case 'checkbox':
				case 'checkbox_bwf':
					$field['type'] = 'checkbox';
					break;

			}
			$field_schema[] = $field;
		}

		return $field_schema;
	}


	/**
	 * Get subscription orders
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_subscription_orders( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$id = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;
		if ( empty( $id ) ) {
			return $this->error_response( __( 'No subscription id provided', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$subscription       = new SubscriptionController( $id );
		$subscription_order = Subscription::get_subscription_orders(
			$subscription,
			array(
				'status' => array(),
				'limit'  => - 1,
				'single' => false,
			)
		);

		if ( empty( $subscription_order ) ) {
			return $this->success_response( array(), __( 'No subscription order found', 'sublium-subscriptions-for-woocommerce' ) );
		}
		$orders = array();
		foreach ( $subscription_order as $order ) {
			if ( ! $order instanceof \WC_Order ) {
				continue;
			}

			$order_type = $order->get_meta( '_sublium_subscription_renewal' ) === 'yes' ? __( 'Renewal', 'sublium-subscriptions-for-woocommerce' ) : ( sublium_order_is_upgrade( $order ) ? __( 'Upgrade', 'sublium-subscriptions-for-woocommerce' ) : __( 'Parent', 'sublium-subscriptions-for-woocommerce' ) );

			$orders[] = array(
				'order_id'       => $order->get_id(),
				'order_type'     => $order_type,
				'status'         => $order->get_status(),
				'order_link'     => $order->get_edit_order_url(),
				'created_on'     => $order->get_date_created()->date( 'Y-m-d H:i:s' ),
				'transaction_id' => $order->get_transaction_id(),
				'amount'         => $order->get_formatted_order_total(),
				'is_paid'        => $order->is_paid(),
			);
		}

		return $this->success_response( array( 'items' => $orders ), __( 'Successfully fetched subscription orders', 'sublium-subscriptions-for-woocommerce' ) );
	}

	public function bulk_delete( $request ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$ids = isset( $this->args['ids'] ) ? $this->sanitize_rest_args( $this->args['ids'], 'array' ) : 0;
		if ( empty( $ids ) ) {
			return $this->error_response( __( 'No subscription id provided', 'sublium-subscriptions-for-woocommerce' ) );
		}
		$subcriptiondb = new SubscriptionsDB();

		$deleted = $subcriptiondb->delete( $ids );

		if ( ! $deleted ) {
			return $this->error_response( __( 'Failed to delete', 'sublium-subscriptions-for-woocommerce' ) );
		}

		return $this->success_response( array(), __( 'Successfully deleted subscriptions', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Get product subscription plans
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_subscription_plans( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$ids = $this->sanitize_rest_args( $this->args['products'] ?? array(), 'array' );

		if ( empty( $ids ) ) {
			return $this->error_response( __( 'No subscription id provided', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$products_data = array_map(
			function ( $id ) {
				$product = wc_get_product( $id );
				if ( ! $product instanceof WC_Product ) {
						return null;
				}

				$data = array(
					'id'    => $product->get_id(),
					'name'  => wp_strip_all_tags( $product->get_name() ),
					'image' => $product->get_image_id() ? wp_get_attachment_image_url( $product->get_image_id(), 'thumbnail' ) : '',
					'price' => $product->get_price(),
					'tag'   => '',
					'plans' => array(),
				);

				$sorted_plans = PlansController::get_sorted_plans_by_product( $product );
				foreach ( $sorted_plans as $plan ) {
					// Commented out filtering logic - may be used in future
					// if ( (int)( $plan->get_type() ) !== (int)( $type ) ||
					// ( ! empty( $interval ) && (int)( $plan->get_billing_interval() ) !== (int)( $interval ) ) ||
					// ( ! empty( $frequency ) && (int)( $plan->get_billing_frequency() ) !== (int)( $frequency ) ) ||
					// ( ! empty( $period ) && interval( $plan->get_billing_length() ) !== (int)( $period ) ) ) {
					// continue;
					// }

					// Add plan to its group's selling_plans
					$data['plans'][ (int) ( $plan->get_type() ) ]['planlist'][]       = array(
						'id'                 => (string) $plan->get_id(),
						'title'              => $plan->get_title(),
						'price'              => $plan->get_discounted_price_html( $product ),
						'additional_content' => $plan->display_summary( $product ),
						'interval'           => $plan->get_billing_interval(),
						'frequency'          => $plan->get_billing_frequency(),
						'period'             => $plan->get_billing_length(),
						'type'               => $plan->get_type(),
					);
						$data['plans'][ (int) ( $plan->get_type() ) ]['discounted'][] = $plan->get_discounted_price_percentage( $product );
				}

				return $data;
			},
			$ids
		);

		$products_data = array_filter( $products_data );

		return $this->success_response( array( 'items' => $products_data ), __( 'Successfully fetched subscription plans', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Check if the user is logged in
	 *
	 * @param $request
	 *
	 * @return bool
	 */
	public function rest_api_permissions_check_logged_in_user( $request ) {
		return is_user_logged_in();
	}
}
