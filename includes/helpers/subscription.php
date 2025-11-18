<?php

namespace Sublium_WCS\Includes\Helpers;

use Sublium_WCS\Includes\Abstracts\Payment_Gateway;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription as Controller_Subscription;
use Sublium_WCS\Includes\database\SubscriptionActivity as SubscriptionActivityDB;
use Sublium_WCS\Includes\Helpers\Data;
use Sublium_WCS\Includes\Logger;
use Sublium_WCS\Includes\Main\Gateways;
use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class Subscription {

	public const ACTIVITY_ACTION = array(
		'CREATED'            => 1,
		'STATUS'             => 2,
		'ADDED'              => 3,
		'REMOVED'            => 4,
		'MODIFIED'           => 5,
		'RETRY'              => 6,
		'MANUAL_NOTE'        => 7,
		'SWAPPED'            => 8,
		'QUANTITY_CHANGED'   => 9,
		'PRICE_CHANGED'      => 10,
		'MANUALLY_ORDERED'   => 11,
		'SKIPPED'            => 12,
		'STARTED'            => 13,
		'FAILED'             => 14,
		'PROCESSED'          => 15,
		'AUTHENTICATION_REQ' => 16,
		'COMPLETED'          => 17,
		'PENDING'            => 18,
		'VALIDATION_ERROR'   => 19,
		'VIEWED'             => 20,
		'CLICKED'            => 21,
	);

	public const ACTIVITY_OBJECT_TYPE = array(
		'SUBSCRIPTION'      => 0,
		'STATUS'            => 1,
		'FREQUENCY'         => 2,
		'INTERVAL'          => 3,
		'INSTALLMENT'       => 4,
		'NEXT_PAYMENT_DATE' => 5,
		'EXPIRY_DATE'       => 6,
		'TRIAL_DATE'        => 7,
		'BILLING_ADDRESS'   => 8,
		'SHIPPING_ADDRESS'  => 9,
		'PRODUCT'           => 10,
		'COUPON'            => 11,
		'FEES'              => 12,
		'SHIPPING'          => 13,
		'TAX'               => 14,
		'RENEWAL'           => 15,
		'RENEWAL_ORDER'     => 16,
		'RENEWAL_PAYMENT'   => 17,
		'UPGRADE_PAYMENT'   => 18,
		'UPGRADE'           => 19,
		'DUNNING'           => 20,
		'EMAIL_SENT'        => 21,
		'PAYMENT'           => 22,
	);

	public const ACTIVITY_USER_TYPES = array(
		'OTHER'    => 0,
		'CUSTOMER' => 1,
		'ADMIN'    => 2,
		'SYSTEM'   => 3,
		'FKA'      => 4,
	);

	/**
	 * @param $recurring_cart \WC_Cart
	 *
	 * @return array
	 */
	public static function get_shipping_methods( $recurring_cart ) {
		$shipping_line_item = array();

		if ( ! $recurring_cart->needs_shipping() ) {
			return $shipping_line_item;
		}
		$chosen_shipping_methods = WC()->session->get( 'chosen_shipping_methods' );
		$packages                = WC()->shipping()->get_packages();

		foreach ( $packages as $package_key => $package ) {

			if ( isset( $chosen_shipping_methods[ $package_key ], $package['rates'][ $chosen_shipping_methods[ $package_key ] ] ) ) {
				$shipping_rate        = $package['rates'][ $chosen_shipping_methods[ $package_key ] ];
				$shipping_line_item[] = array(
					'item_type' => 2,
					'item_data' => array(
						'method_title' => $shipping_rate->label,
						'method_id'    => $shipping_rate->method_id,
						'instance_id'  => $shipping_rate->instance_id,
						'total'        => wc_format_decimal( $shipping_rate->cost ),
						'tax'          => array(
							'total' => $shipping_rate->taxes,
						),
					),
				);
			}
		}

		return $shipping_line_item;
	}

	public static function get_sublium_order_type() {
		return 'sublium-subscriptions-for-woocommerce';
	}

	public static function create_activity( $subscription_id, $data = array(), $description = '' ) {
		if ( empty( $subscription_id ) || ! isset( $data['action'] ) || empty( $data['action'] ) ) {
			return false;
		}
		$db = new SubscriptionActivityDB();

		$data['subscription_id'] = $subscription_id;
		$user_type               = $data['user_type'] ?? self::ACTIVITY_USER_TYPES['OTHER'];
		$data['user_id']         = in_array( (int) ( $user_type ), array( self::ACTIVITY_USER_TYPES['CUSTOMER'], self::ACTIVITY_USER_TYPES['ADMIN'] ), true ) ? get_current_user_id() : 0;
		if ( ! isset( $data['user_type'] ) || ! in_array( (int) ( $data['user_type'] ), array_values( self::ACTIVITY_USER_TYPES ), true ) ) {
			$data['user_type'] = self::ACTIVITY_USER_TYPES['OTHER'];
		}
		if ( ! isset( $data['data'] ) ) {
			$data['data'] = array();
		}

		$activity_id = $db->add_activity( $data );

		if ( ! empty( $activity_id ) ) {
			do_action( 'sublium_wcs_subscription_activity_created', $activity_id, $data );
		}

		return $activity_id;
	}

	public static function delete_activity( $id = '' ) {
		if ( empty( $id ) ) {
			return false;
		}
		$db = new SubscriptionActivityDB();

		$db->delete( $id );
	}

	public static function get_subscription_orders( $subscription, $args = array() ) {
		// Default arguments
		$default_args = array(
			'status'                       => array( 'pending', 'failed' ),
			'limit'                        => 1,
			'page'                         => 1,
			'orderby'                      => 'date',
			'order'                        => 'DESC',
			'single'                       => true,  // Whether to return single order or array
			'_sublium_wcs_subscription_id' => $subscription->get_id(),
			'customer_id'                  => $subscription->get_user_id(),
		);

		// Merge with user provided args
		$args = wp_parse_args( $args, $default_args );

		// Calculate offset if pagination is needed
		if ( $args['page'] > 1 && $args['limit'] > 0 ) {
			$args['offset'] = ( $args['page'] - 1 ) * $args['limit'];
		}

		// Store single flag and remove from args
		$return_single = $args['single'];
		unset( $args['single'] );

		// Check if HPOS is enabled
		$is_hpos_enabled = get_option( 'woocommerce_custom_orders_table_enabled' ) === 'yes';

		if ( $is_hpos_enabled ) {
			// Use existing HPOS method
			add_filter( 'woocommerce_order_query_args', array( __CLASS__, 'handle_hpos_meta_query' ), 10 );
			$orders = wc_get_orders( $args );

			remove_filter( 'woocommerce_order_query_args', array( __CLASS__, 'handle_hpos_meta_query' ), 10 );
		} else {
			// Handle traditional post meta storage
			$meta_query = array();

			$subscription_query = array(
				'key'   => '_sublium_wcs_subscription_id',
				'value' => $args['_sublium_wcs_subscription_id'],
			);
			if ( ! empty( $args['_sublium_wcs_subscription_id_compare'] ) ) {
				$subscription_query['compare'] = $args['_sublium_wcs_subscription_id_compare'];
			}
			$meta_query[] = $subscription_query;

			if ( ! empty( $args['_sublium_subscription_renewal'] ) ) {
				$renewal_query = array(
					'key'   => '_sublium_subscription_renewal',
					'value' => $args['_sublium_subscription_renewal'],
				);
				if ( ! empty( $args['_sublium_subscription_renewal_compare'] ) ) {
					$renewal_query['compare'] = $args['_sublium_subscription_renewal_compare'];
				}
				$meta_query[] = $renewal_query;
			}

			$post_statuses = array();
			if ( ! empty( $args['status'] ) ) {
				foreach ( (array) $args['status'] as $status ) {
					$post_statuses[] = 'wc-' . str_replace( 'wc-', '', $status );
				}
			} else {
				$post_statuses = array_keys( wc_get_order_statuses() );
			}
			$query_args = array(
				'post_type'        => 'shop_order',
				'post_status'      => $post_statuses,
				'posts_per_page'   => $args['limit'],
				'paged'            => $args['page'],
				'orderby'          => $args['orderby'],
				'order'            => $args['order'],
				'meta_query'       => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'suppress_filters' => false,
			);

			if ( isset( $args['customer_id'] ) ) {
				$query_args['meta_query'][] = array(
					'key'   => '_customer_user',
					'value' => $args['customer_id'],
				);
			}

			$query  = new WP_Query( $query_args );
			$orders = array_filter( array_map( 'wc_get_order', $query->posts ) );
		}

		// Return results based on single flag
		if ( empty( $orders ) ) {
			return false;
		}

		return $return_single ? current( $orders ) : $orders;
	}

	/**
	 * Get count of renewal orders for a subscription
	 *
	 * @param \Sublium_WCS\Includes\Controller\Subscriptions\Subscription $subscription
	 *
	 * @return int Count of renewal orders
	 */
	public static function get_renewal_orders_count() {

		try {

			// Check if HPOS is enabled
			$is_hpos_enabled = get_option( 'woocommerce_custom_orders_table_enabled' ) === 'yes';

			if ( $is_hpos_enabled ) {
				// Use HPOS method with count query
				add_filter( 'woocommerce_order_query_args', array( __CLASS__, 'handle_hpos_meta_query' ), 10 );
				$args   = array(
					'type'                          => 'shop_order',
					'limit'                         => - 1,
					'_sublium_subscription_renewal' => 'yes',
					'return'                        => 'ids',
					'customer_id'                   => get_current_user_id(),
				);
				$orders = wc_get_orders( $args );
				remove_filter( 'woocommerce_order_query_args', array( __CLASS__, 'handle_hpos_meta_query' ), 10 );

				return count( $orders );
			}

			// Use traditional WordPress query for count
			$meta_query = array(
				'relation' => 'AND',
				array(
					'key'   => '_sublium_subscription_renewal',
					'value' => 'yes',
				),
			);

			$query_args = array(
				'post_type'        => 'shop_order',
				'post_status'      => array_keys( wc_get_order_statuses() ),
				'posts_per_page'   => - 1,
				'meta_query'       => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'fields'           => 'ids',
				'post_author'      => get_current_user_id(),
				'suppress_filters' => false,
			);

			return ( new \WP_Query( $query_args ) )->found_posts;

		} catch ( \Exception | \Error $e ) {
			return 0;
		}
	}

	public static function handle_hpos_meta_query( $query_vars ) {
		/**
		 * @todo hpos condition check here
		 */

		return self::add_meta_query( $query_vars, $query_vars );
	}

	/**
	 * Add meta query filters
	 *
	 * @param array $query Query arguments
	 * @param array $query_vars Query variables
	 *
	 * @return array Modified query
	 */
	public static function add_meta_query( $query, $query_vars ) {

		if ( ! empty( $query_vars['_sublium_wcs_subscription_id'] ) ) {
			$meta_query = array(
				'key'   => '_sublium_wcs_subscription_id',
				'value' => esc_attr( $query_vars['_sublium_wcs_subscription_id'] ),
			);

			// Add compare if provided
			if ( ! empty( $query_vars['_sublium_wcs_subscription_id_compare'] ) ) {
				$meta_query['compare'] = $query_vars['_sublium_wcs_subscription_id_compare'];
			}

			$query['meta_query'][] = $meta_query;
		}

		if ( ! empty( $query_vars['_sublium_subscription_renewal'] ) ) {
			$meta_query = array(
				'key'   => '_sublium_subscription_renewal',
				'value' => esc_attr( $query_vars['_sublium_subscription_renewal'] ),
			);

			// Add compare if provided
			if ( ! empty( $query_vars['_sublium_subscription_renewal_compare'] ) ) {
				$meta_query['compare'] = $query_vars['_sublium_subscription_renewal_compare'];
			}

			$query['meta_query'][] = $meta_query;
		} else {
			unset( $query['_sublium_subscription_renewal'] );
		}

		return $query;
	}


	/**
	 * @param \Sublium_WCS\Includes\Controller\Subscriptions\Subscription $subscription
	 *
	 * @return mixed
	 */
	public static function get_payment_method( $subscription ) {
		$rsp = array( 'payment_method_string' => '' );
		try {

			if ( $subscription->get_gateway() === '' ) {
				return $rsp;
			}

			$gateway = Gateways::get_instance()->get_gateway( $subscription->get_gateway() );

			if ( ! $gateway instanceof Payment_Gateway ) {
				$rsp['payment_method_string'] = wc_get_order( $subscription->get_parent_order_id() )->get_payment_method_title();

				return $rsp;
			}

			return $gateway->get_payment_data( $subscription );
		} catch ( \Exception | \Error $e ) {
			return $rsp;
		}
	}

	public static function get_subscription_pending_renewal_order( $subscription ) {
		return self::get_subscription_orders(
			$subscription,
			array(
				'status'                        => array( 'pending', 'failed', 'on-hold' ),
				'limit'                         => 1,
				'single'                        => true,
				'_sublium_subscription_renewal' => 'yes',
			)
		);
	}

	/**
	 * Get filtered order meta data.
	 *
	 * @param \WC_Order $order The order object.
	 *
	 * @return array Filtered meta data.
	 */
	public static function get_filtered_order_meta_data( $order ) {
		$meta_data = array();

		// Keys to exclude
		$keys = apply_filters( 'sublium_wcs_order_meta_copy_to_subscription', array() );

		if ( $order ) {
			// Get all meta data
			$order_meta = $order->get_meta_data();

			// Filter and format into clean array
			foreach ( $order_meta as $meta ) {
				if ( in_array( $meta->key, $keys, true ) ) {
					$meta_data[ $meta->key ] = $meta->value;
				}
			}
		}

		return $meta_data;
	}


	/**
	 * Get merged checkout fields for a subscription, combining native WooCommerce
	 * checkout fields with Aero Checkout fields if available.
	 *
	 * @param int $subscription_id The ID of the subscription
	 *
	 * @return array Combined checkout fields
	 */
	public static function get_merged_checkout_fields( $subscription_id ) {
		if ( ! class_exists( '\WC_Checkout' ) ) {
			return array();
		}

		// Get native WooCommerce checkout fields
		$checkout        = new \WC_Checkout();
		$checkout_fields = $checkout->get_checkout_fields();
		// Get subscription instance
		$subscription = new Controller_Subscription( $subscription_id );
		if ( ! $subscription ) {
			return $checkout_fields;
		}

		// Try to get Aero Checkout ID first from subscription meta
		$aero_checkout_id = $subscription->get_meta( '_wfacp_post_id' );

		if ( ! class_exists( '\WFACP_Core' ) ) {
			return $checkout_fields;
		}

		// If not found in subscription meta, try to get from parent order
		if ( empty( $aero_checkout_id ) ) {
			$parent_order_id = $subscription->get_parent_order_id();

			if ( $parent_order_id ) {
				$order = wc_get_order( $parent_order_id );
				if ( $order ) {
					$aero_checkout_id = $order->get_meta( '_wfacp_post_id', true );
				}
			}
		}

		// If we have a valid Aero Checkout ID, merge its fields
		if ( ! empty( $aero_checkout_id ) && $aero_checkout_id > 0 ) {
			$instance = \WFACP_Template_loader::get_instance()->load_template( $aero_checkout_id );
			if ( $instance instanceof \WFACP_Template_Common ) {
				$aero_fields = get_post_meta( $aero_checkout_id, '_wfacp_checkout_fields', true );
				if ( ! empty( $aero_fields ) ) {
					$checkout_fields = array_merge( $aero_fields, $checkout_fields );
				}
			}
		}

		return $checkout_fields;
	}

	public static function subscription_is_in_cancelled_state( $status ) {
		$cancelled_statuses = array( Controller_Subscription::STATUSES['CANCELLED'] );

		// For customers, also treat PENDING_CANCEL as cancelled (since they see it as "Cancelled")
		if ( self::is_customer_context() ) {
			$cancelled_statuses[] = Controller_Subscription::STATUSES['PENDING_CANCEL'];
		}

		return in_array( (int) ( $status ), $cancelled_statuses, true );
	}

	/**
	 * Check if we should show customer-friendly status labels
	 *
	 * @return bool True if customer-friendly labels should be shown
	 */
	public static function is_customer_context() {
		if ( \is_admin() || \wp_is_json_request() ) {
			return false;
		}

		// For frontend pages and my-account area, show customer-friendly labels
		return true;
	}

	/**
	 * Get activity configuration for message templates
	 *
	 * @return array Configuration array mapping actions to message templates
	 */
	private static function get_activity_config() {
		return array(
			self::ACTIVITY_ACTION['CREATED']            => array(
				'template' => '{object_type} {status_text}',
				'status'   => array(
					1 => __( 'created', 'sublium-subscriptions-for-woocommerce' ),
					2 => __( 'creation failed', 'sublium-subscriptions-for-woocommerce' ),
				),
			),
			self::ACTIVITY_ACTION['STATUS']             => array(
				'template'     => '{object_type} {status_text} ' . __( 'from', 'sublium-subscriptions-for-woocommerce' ) . ' {old_value_label} ' . __( 'to', 'sublium-subscriptions-for-woocommerce' ) . ' {new_value_label}',
				'needs_labels' => array( 'old_value', 'new_value' ),
				'status'       => array(
					1 => __( 'status updated', 'sublium-subscriptions-for-woocommerce' ),
					2 => __( 'status update failed', 'sublium-subscriptions-for-woocommerce' ),
				),
			),
			self::ACTIVITY_ACTION['ADDED']              => array(
				'template' => '{object_type} {status_text}',
				'status'   => array(
					1 => __( 'added', 'sublium-subscriptions-for-woocommerce' ),
					2 => __( 'add failed', 'sublium-subscriptions-for-woocommerce' ),
				),
			),
			self::ACTIVITY_ACTION['REMOVED']            => array(
				'template' => '{object_type} {status_text}',
				'status'   => array(
					1 => __( 'removed', 'sublium-subscriptions-for-woocommerce' ),
					2 => __( 'remove failed', 'sublium-subscriptions-for-woocommerce' ),
				),
			),
			self::ACTIVITY_ACTION['MODIFIED']           => array(
				'template' => '{object_type} {status_text}',
				'status'   => array(
					1 => __( 'updated', 'sublium-subscriptions-for-woocommerce' ),
					2 => __( 'update failed', 'sublium-subscriptions-for-woocommerce' ),
				),
			),
			self::ACTIVITY_ACTION['RETRY']              => array(
				'template' => '{object_type} ' . __( 'retried', 'sublium-subscriptions-for-woocommerce' ),
			),
			self::ACTIVITY_ACTION['MANUAL_NOTE']        => array(
				'template' => '{object_type} ' . __( 'note added', 'sublium-subscriptions-for-woocommerce' ),
			),
			self::ACTIVITY_ACTION['SWAPPED']            => array(
				'template' => '{object_type} {status_text}',
				'status'   => array(
					1 => __( 'swapped', 'sublium-subscriptions-for-woocommerce' ),
					2 => __( 'swap failed', 'sublium-subscriptions-for-woocommerce' ),
				),
			),
			self::ACTIVITY_ACTION['QUANTITY_CHANGED']   => array(
				'template' => '{object_type} {status_text}',
				'status'   => array(
					1 => __( 'quantity changed', 'sublium-subscriptions-for-woocommerce' ),
					2 => __( 'quantity change failed', 'sublium-subscriptions-for-woocommerce' ),
				),
			),
			self::ACTIVITY_ACTION['PRICE_CHANGED']      => array(
				'template' => '{object_type} ' . __( 'price changed', 'sublium-subscriptions-for-woocommerce' ),
			),
			self::ACTIVITY_ACTION['MANUALLY_ORDERED']   => array(
				'template' => '{object_type} {status_text}',
				'status'   => array(
					1 => __( 'manually ordered', 'sublium-subscriptions-for-woocommerce' ),
					2 => __( 'manual order failed', 'sublium-subscriptions-for-woocommerce' ),
				),
			),
			self::ACTIVITY_ACTION['SKIPPED']            => array(
				'template' => '{object_type} ' . __( 'skipped', 'sublium-subscriptions-for-woocommerce' ),
			),
			self::ACTIVITY_ACTION['STARTED']            => array(
				'template' => '{object_type} ' . __( 'started', 'sublium-subscriptions-for-woocommerce' ),
			),
			self::ACTIVITY_ACTION['FAILED']             => array(
				'template' => '{object_type} ' . __( 'failed', 'sublium-subscriptions-for-woocommerce' ),
			),
			self::ACTIVITY_ACTION['PROCESSED']          => array(
				'template' => '{object_type} {status_text}',
				'status'   => array(
					1 => __( 'processed', 'sublium-subscriptions-for-woocommerce' ),
					2 => __( 'process failed', 'sublium-subscriptions-for-woocommerce' ),
				),
			),
			self::ACTIVITY_ACTION['AUTHENTICATION_REQ'] => array(
				'template' => '{object_type} ' . __( 'authentication required', 'sublium-subscriptions-for-woocommerce' ),
			),
			self::ACTIVITY_ACTION['COMPLETED']          => array(
				'template' => '{object_type} {status_text}',
				'status'   => array(
					1 => __( 'completed', 'sublium-subscriptions-for-woocommerce' ),
					2 => __( 'failed', 'sublium-subscriptions-for-woocommerce' ),
				),
			),
			self::ACTIVITY_ACTION['PENDING']            => array(
				'template' => '{object_type} ' . __( 'is pending', 'sublium-subscriptions-for-woocommerce' ),
			),
			self::ACTIVITY_ACTION['VALIDATION_ERROR']   => array(
				'template' => '{object_type} ' . __( 'error validating', 'sublium-subscriptions-for-woocommerce' ),
			),
			self::ACTIVITY_ACTION['VIEWED']             => array(
				'template' => '{object_type} ' . __( 'viewed', 'sublium-subscriptions-for-woocommerce' ),
			),
			self::ACTIVITY_ACTION['CLICKED']            => array(
				'template' => '{object_type} ' . __( 'clicked', 'sublium-subscriptions-for-woocommerce' ),
			),
		);
	}

	/**
	 * Get action label for activity header
	 *
	 * @param int $action Action type
	 * @param int $object_type Object type
	 * @param int $status Status (1=success, 2=failed)
	 *
	 * @return string Formatted action label
	 */
	private static function get_action_label( $action, $object_type, $status ) {
		$object_label = self::get_object_type_label( $object_type );
		$config       = self::get_activity_config();

		if ( ! isset( $config[ $action ] ) ) {
			return $object_label;
		}

		$action_config = $config[ $action ];

		if ( isset( $action_config['status'][ $status ] ) ) {
			$status_label = $action_config['status'][ $status ];
			// Capitalize first letter
			return $object_label . ' ' . ucfirst( $status_label );
		}

		// Parse template for action label
		$template = str_replace( '{object_type}', '', $action_config['template'] );
		$template = str_replace( '{status_text}', '', $template );
		$template = trim( $template );

		return $object_label . ( ! empty( $template ) ? ' ' . ucfirst( $template ) : '' );
	}

	/**
	 * Get human-readable status label
	 *
	 * @param int $status_id Status ID
	 *
	 * @return string Status label
	 */
	private static function get_status_label( $status_id ) {
		$default_status = Controller_Subscription::get_default_status();
		return $default_status[ intval( $status_id ) ] ?? (string) $status_id;
	}

	/**
	 * Get product name with caching
	 *
	 * @param int $product_id Product ID
	 *
	 * @return string Product name
	 */
	private static function get_product_name( $product_id ) {
		static $cache = array();

		if ( isset( $cache[ $product_id ] ) ) {
			return $cache[ $product_id ];
		}

		$product = wc_get_product( $product_id );
		$name    = $product ? $product->get_name() : '';

		$cache[ $product_id ] = $name;

		return $name;
	}

	/**
	 * Get order link for activity
	 *
	 * @param int $order_id Order ID
	 *
	 * @return string Order reference with anchor tag
	 */
	private static function get_order_link( $order_id ) {
		if ( empty( $order_id ) ) {
			return '';
		}

		// Get order edit URL
		$order_url = admin_url( 'post.php?post=' . $order_id . '&action=edit' );

		return sprintf(
			'<a href="%s" target="_blank">' . __( 'Order', 'sublium-subscriptions-for-woocommerce' ) . ' #%d</a>',
			esc_url( $order_url ),
			$order_id
		);
	}

	/**
	 * Get upgrade link for activity
	 *
	 * @param int $upgrade_id Upgrade ID
	 *
	 * @return string Upgrade reference with anchor tag
	 */
	private static function get_upgrade_link( $upgrade_id ) {
		if ( empty( $upgrade_id ) ) {
			return '';
		}

		// Get upgrade URL
		$upgrade_url = admin_url( '?page=sublium&path=/upgrades/' . $upgrade_id );

		return sprintf(
			'<a href="%s" target="_blank">%s</a>',
			esc_url( $upgrade_url ),
			__( 'Upgrade', 'sublium-subscriptions-for-woocommerce' ) . ' #' . $upgrade_id
		);
	}

	/**
	 * Get user profile link
	 *
	 * @param int $user_id User ID
	 *
	 * @return string User link with anchor tag
	 */
	private static function get_user_link( $user_id ) {
		if ( empty( $user_id ) ) {
			return '';
		}

		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return '';
		}

		// Get user edit URL
		$user_url = admin_url( 'user-edit.php?user_id=' . $user_id );

		return sprintf(
			'<a href="%s" target="_blank">%s</a>',
			esc_url( $user_url ),
			esc_html( $user->display_name )
		);
	}

	/**
	 * Get product link
	 *
	 * @param int    $product_id Product ID
	 * @param string $product_name Product name (optional)
	 *
	 * @return string Product link with anchor tag
	 */
	private static function get_product_link( $product_id, $product_name = '' ) {
		if ( empty( $product_id ) ) {
			return '';
		}

		if ( empty( $product_name ) ) {
			$product_name = self::get_product_name( $product_id );
		}

		if ( empty( $product_name ) ) {
			return '';
		}

		// Get product edit URL
		$product_url = admin_url( 'post.php?post=' . $product_id . '&action=edit' );

		return sprintf(
			'<a href="%s" target="_blank">' . __( 'Product', 'sublium-subscriptions-for-woocommerce' ) . ': %s</a>',
			esc_url( $product_url ),
			esc_html( $product_name )
		);
	}

	/**
	 * Format amount for display
	 *
	 * @param float  $amount Amount to format
	 * @param string $currency Currency code
	 *
	 * @return string Formatted amount
	 */
	private static function format_amount( $amount, $currency = '' ) {
		if ( empty( $amount ) ) {
			return '';
		}

		if ( empty( $currency ) ) {
			return wc_price( $amount );
		}

		return wc_price( $amount, array( 'currency' => $currency ) );
	}

	/**
	 * Enrich activity context with additional data
	 *
	 * @param array $data Activity data
	 *
	 * @return array Enriched context
	 */
	private static function enrich_activity_context( $data ) {
		$context = array();

		$action      = $data['action'] ?? 0;
		$object_type = $data['object_type'] ?? 0;
		$object_id   = $data['object_id'] ?? 0;
		$old_value   = $data['old_value'] ?? '';
		$new_value   = $data['new_value'] ?? '';
		$user_id     = $data['user_id'] ?? 0;

		// Decode additional data if present
		$additional_data = array();
		if ( ! empty( $data['data'] ) ) {
			if ( is_string( $data['data'] ) ) {
				$additional_data = json_decode( $data['data'], true );
			} elseif ( is_array( $data['data'] ) ) {
				$additional_data = $data['data'];
			}
		}

		if ( isset( $additional_data['error'] ) && ! empty( $additional_data['error'] ) ) {
			$context['error'] = $additional_data['error'];
		}
		if ( isset( $additional_data['msg'] ) && ! empty( $additional_data['msg'] ) ) {
			$context['msg'] = $additional_data['msg'];
		}

		// Extract email information when object type is EMAIL_SENT
		if ( intval( $object_type ) === self::ACTIVITY_OBJECT_TYPE['EMAIL_SENT'] ) {
			// Get template name only
			$email_name = '';

			if ( ! empty( $additional_data['name'] ) ) {
				$email_name = $additional_data['name'];
			}
			if ( ! empty( $additional_data['slug'] ) && strpos( $additional_data['slug'], 'admin' ) !== false ) {
				$email_name .= ' - ' . __( 'Admin', 'sublium-subscriptions-for-woocommerce' );
			}

			if ( ! empty( $email_name ) ) {
				$context['email_name'] = '(' . $email_name . ')';
			}
		}

		// Get status labels for old and new values when dealing with status changes
		if ( intval( $action ) === self::ACTIVITY_ACTION['MODIFIED'] && intval( $object_type ) === self::ACTIVITY_OBJECT_TYPE['STATUS'] ) {
			$context['old_value_label'] = self::get_status_label( intval( $old_value ) );
			$context['new_value_label'] = self::get_status_label( intval( $new_value ) );
		}

		// Get product name and link when object type is product
		if ( intval( $object_type ) === self::ACTIVITY_OBJECT_TYPE['PRODUCT'] && ! empty( $object_id ) ) {
			$product_name = self::get_product_name( $object_id );
			if ( ! empty( $product_name ) ) {
				$context['product_name'] = $product_name;
				$context['product_link'] = self::get_product_link( $object_id, $product_name );
			}
		}

		// Get upgrade reference and link when object type is UPGRADE
		if ( intval( $object_type ) === self::ACTIVITY_OBJECT_TYPE['UPGRADE'] && ! empty( $object_id ) ) {
			$context['upgrade_reference'] = sprintf( '#%d', $object_id );
			$context['upgrade_link']      = self::get_upgrade_link( $object_id );

			// Get order amount if available (upgrade might link to an order)
			$order = wc_get_order( $object_id );
			if ( $order ) {
				$context['order_amount'] = $order->get_formatted_order_total();
			}
		}

		// Get order reference and link when object type is order-related
		if ( in_array(
			intval( $object_type ),
			array(
				self::ACTIVITY_OBJECT_TYPE['RENEWAL_ORDER'],
				self::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT'],
				self::ACTIVITY_OBJECT_TYPE['UPGRADE_PAYMENT'],
			),
			true
		) && ! empty( $object_id ) ) {
			$context['order_reference'] = sprintf( '#%d', $object_id );
			$context['order_link']      = self::get_order_link( $object_id );

			// Get order amount if available
			$order = wc_get_order( $object_id );
			if ( $order ) {
				$context['order_amount'] = $order->get_formatted_order_total();
			}
		}

		// Get amount from additional data
		if ( isset( $additional_data['amount'] ) && ! empty( $additional_data['amount'] ) ) {
			$currency          = $additional_data['currency'] ?? '';
			$context['amount'] = self::format_amount( $additional_data['amount'], $currency );
		}

		// Get user link for activities performed by users (admin/customer)
		if ( ! empty( $user_id ) && in_array(
			intval( $data['user_type'] ?? 0 ),
			array(
				self::ACTIVITY_USER_TYPES['CUSTOMER'],
				self::ACTIVITY_USER_TYPES['ADMIN'],
			),
			true
		) ) {
			$user_link = self::get_user_link( $user_id );
			if ( ! empty( $user_link ) ) {
				$context['user_link'] = $user_link;
			}
		}

		return $context;
	}

	/**
	 * Build activity message from configuration
	 *
	 * @param int   $action Action type
	 * @param int   $object_type Object type
	 * @param int   $status Status (1=success, 2=failed)
	 * @param array $context Context data for placeholders
	 *
	 * @return array Array with 'activity_text' and 'action_text'
	 */
	private static function build_activity_message( $action, $object_type, $status, $context ) {
		$config = self::get_activity_config();

		// Get action text (header)
		$action_text = self::get_action_label( $action, $object_type, $status );

		// Default activity text if no config found
		if ( ! isset( $config[ $action ] ) ) {
			$activity_text = self::get_object_type_label( $object_type );
			return array(
				'activity_text' => $activity_text,
				'action_text'   => $action_text,
			);
		}

		$action_config = $config[ $action ];
		$template      = $action_config['template'];

		// Special handling for MODIFIED action with STATUS object type
		if ( intval( $action ) === self::ACTIVITY_ACTION['MODIFIED'] && intval( $object_type ) === self::ACTIVITY_OBJECT_TYPE['STATUS'] ) {
			// Use special template for status modifications showing from/to
			if ( isset( $context['old_value_label'] ) && isset( $context['new_value_label'] ) ) {
				$status_text  = isset( $action_config['status'][ $status ] ) ? $action_config['status'][ $status ] : '';
				$object_label = self::get_object_type_label( $object_type );
				$template     = sprintf( '%s %s %s %s %s %s', $object_label, $status_text, __( 'from', 'sublium-subscriptions-for-woocommerce' ), $context['old_value_label'], __( 'to', 'sublium-subscriptions-for-woocommerce' ), $context['new_value_label'] );
			}
		} else {
			// Replace {object_type} placeholder
			$object_label = self::get_object_type_label( $object_type );
			$template     = str_replace( '{object_type}', $object_label, $template );

			// Replace {status_text} placeholder
			if ( isset( $action_config['status'][ $status ] ) ) {
				$template = str_replace( '{status_text}', $action_config['status'][ $status ], $template );
			}
		}

		// Replace other context placeholders
		foreach ( $context as $key => $value ) {
			// Skip msg, error, link fields, email name, and status labels from placeholder replacement
			if ( in_array( $key, array( 'msg', 'error', 'product_link', 'order_link', 'upgrade_link', 'subscription_link', 'user_link', 'email_name', 'old_value_label', 'new_value_label' ), true ) ) {
				continue;
			}
			$template = str_replace( '{' . $key . '}', $value, $template );
		}

		// Add enrichment based on context
		$enrichments = array();

		// Use product link if available (already includes "Product:" label)
		if ( isset( $context['product_link'] ) ) {
			$enrichments[] = $context['product_link'];
		}

		// Use order link if available
		if ( isset( $context['order_link'] ) ) {
			$enrichments[] = $context['order_link'];

			// Add order amount after order link
			if ( isset( $context['order_amount'] ) ) {
				$enrichments[] = sprintf( '(%s)', $context['order_amount'] );
			}
		}

		// Use upgrade link if available
		if ( isset( $context['upgrade_link'] ) ) {
			$enrichments[] = $context['upgrade_link'];

			// Add order amount after upgrade link if available
			if ( isset( $context['order_amount'] ) && ! isset( $context['order_link'] ) ) {
				$enrichments[] = sprintf( '(%s)', $context['order_amount'] );
			}
		}

		// Use subscription link if available
		if ( isset( $context['subscription_link'] ) ) {
			$enrichments[] = $context['subscription_link'];
		}

		// Add email template name for EMAIL_SENT activities
		if ( isset( $context['email_name'] ) ) {
			$enrichments[] = sprintf( '<strong>%s</strong>', esc_html( $context['email_name'] ) );
		}

		// Append enrichments to activity text
		$activity_text = ucfirst( $template );
		if ( ! empty( $enrichments ) ) {
			$activity_text .= ' ' . implode( ' ', $enrichments );
		}

		// Add error message if present (with error styling hint)
		if ( ! empty( $context['error'] ) ) {
			$activity_text .= sprintf( '<br/> <span class="sublium-error-text">%s</span>', '<b>' . __( 'Error', 'sublium-subscriptions-for-woocommerce' ) . '</b>: ' . esc_html( $context['error'] ) );
		}

		// Add additional message if present (not from manual note)
		if ( ! empty( $context['msg'] ) && intval( $action ) === self::ACTIVITY_ACTION['MANUAL_NOTE'] ) {
			$activity_text .= sprintf( '<br/> <span class="sublium-msg-text">%s</span>', '<b>' . __( 'Message', 'sublium-subscriptions-for-woocommerce' ) . '</b>: ' . $context['msg'] );
		}

		return array(
			'activity_text' => $activity_text,
			'action_text'   => $action_text,
		);
	}

	/**
	 * Prepare final output by cleaning up and formatting data
	 *
	 * @param array $data Activity data
	 *
	 * @return array Formatted output
	 */
	private static function prepare_output( $data ) {
		// Get user type label
		$user_type               = $data['user_type'] ?? self::ACTIVITY_USER_TYPES['OTHER'];
		$user_types              = Controller_Subscription::get_default_user_types();
		$data['user_type_label'] = $user_types[ $user_type ] ?? __( 'Other', 'sublium-subscriptions-for-woocommerce' );

		// Clean up empty values
		if ( empty( $data['old_value'] ) ) {
			unset( $data['old_value'] );
		}
		if ( empty( $data['new_value'] ) ) {
			unset( $data['new_value'] );
		}

		return $data;
	}

	/**
	 * Return readable text with for subscription activity
	 *
	 * @param $data
	 *
	 * @return array|mixed|string
	 */
	public static function get_subscription_activity_readable_text( $data = array() ) {
		if ( empty( $data ) ) {
			return '';
		}

		// Step 1: Extract base data
		$action      = $data['action'] ?? '';
		$object_type = $data['object_type'] ?? '';
		$status      = ! empty( $data['status'] ) ? intval( $data['status'] ) : 1;

		// Step 2: Decode additional data if needed
		$additional_data = array();
		if ( ! empty( $data['data'] ) ) {
			if ( is_string( $data['data'] ) ) {
				$additional_data = json_decode( $data['data'], true );
				$additional_data = is_array( $additional_data ) ? $additional_data : array();
			} elseif ( is_array( $data['data'] ) ) {
				$additional_data = $data['data'];
			}
		}
		$data['data'] = $additional_data;

		// Step 3: Enrich context with additional data
		$context = self::enrich_activity_context( $data );

		// Step 4: Build message from configuration
		$messages = self::build_activity_message( $action, $object_type, $status, $context );

		// Step 5: Merge and prepare final output
		$result = array_merge( $data, $messages, $context );

		return self::prepare_output( $result );
	}

	/**
	 * Get readable text for object type
	 *
	 * @param int $type
	 *
	 * @return string
	 */
	public static function get_object_type_label( $type = 0 ) {
		$array = array(
			self::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION']     => __( 'Subscription', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['STATUS']           => __( 'Status', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['FREQUENCY']        => __( 'Frequency', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['INTERVAL']         => __( 'Interval', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['INSTALLMENT']      => __( 'Installment', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['NEXT_PAYMENT_DATE'] => __( 'Next Payment Date', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['EXPIRY_DATE']      => __( 'Expiry Date', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['TRIAL_DATE']       => __( 'Trial Date', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['BILLING_ADDRESS']  => __( 'Billing Address', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['SHIPPING_ADDRESS'] => __( 'Shipping Address', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['PRODUCT']          => __( 'Product', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['COUPON']           => __( 'Coupon', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['FEES']             => __( 'Fees', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['SHIPPING']         => __( 'Shipping Method', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['TAX']              => __( 'Tax', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['RENEWAL']          => __( 'Renewal', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['RENEWAL_ORDER']    => __( 'Renewal Order', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT']  => __( 'Renewal Payment', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['UPGRADE_PAYMENT']  => __( 'Upgrade Payment', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['UPGRADE']          => __( 'Upgrade', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['DUNNING']          => __( 'Dunning', 'sublium-subscriptions-for-woocommerce' ),
			self::ACTIVITY_OBJECT_TYPE['EMAIL_SENT']       => __( 'Email Sent', 'sublium-subscriptions-for-woocommerce' ),
		);

		if ( isset( $array[ $type ] ) ) {
			return $array[ $type ];
		}

		return '';
	}

	public static function get_recurring_shipping_details() {
		$chosen_methods = WC()->session->get( 'chosen_shipping_methods', array() );
		$packages       = WC()->shipping()->get_packages();

		if ( empty( $chosen_methods ) || empty( $packages ) ) {
			return array();
		}

		$chosen_method = reset( $chosen_methods );
		$package       = reset( $packages );

		if ( isset( $package['rates'][ $chosen_method ] ) ) {
			$rate = $package['rates'][ $chosen_method ];

			return array(
				'label' => $rate->label,
				'cost'  => $rate->cost === 0 ? __( 'Free', 'sublium-subscriptions-for-woocommerce' ) : $rate->cost,
			);
		}

		return array();
	}

	/**
	 * Get MRR and ARR values from frequency, interval and amount
	 *
	 * @param $frequency
	 * @param $interval
	 * @param $amount
	 *
	 * @return float[]|int[]
	 */
	public static function get_mrr_arr_values( $frequency = '', $interval = '', $amount = 0 ) {
		if ( empty( $frequency ) || empty( $interval ) || empty( $amount ) ) {
			return array(
				'mrr' => 0,
				'arr' => 0,
			);
		}

		try {
			$days = 0;
			switch ( $interval ) {
				case 'day':
					$days = (int) ( $frequency ) * 1;
					break;
				case 'week':
					$days = (int) ( $frequency ) * 7;
					break;
				case 'month':
					$days = (int) ( $frequency ) * 30;
					break;
				case 'year':
					$days = (int) ( $frequency ) * 365;
					break;
			}
			$day_price = (float) ( $amount ) / $days;
			if ( $day_price > 0 ) {
				return array(
					'mrr' => ( $day_price * 30 ),
					'arr' => ( $day_price * 365 ),
				);
			}
		} catch ( \Error $e ) {
			Logger::log( $e->getMessage(), 'debug' );
		}

		return array(
			'mrr' => 0,
			'arr' => 0,
		);
	}


	/**
	 * Get the order label by plan type
	 *
	 * @param int $plan_type
	 *
	 * @return string
	 */
	public static function get_my_account_order_label_by_plan( $plan_type ) {
		switch ( $plan_type ) {
			case 2:
				return __( 'Early Renew', 'sublium-subscriptions-for-woocommerce' );
			case 3:
				return __( 'Pay off Installments', 'sublium-subscriptions-for-woocommerce' );
			default:
				return __( 'Order Now', 'sublium-subscriptions-for-woocommerce' );
		}
	}

	public static function get_my_account_status_tag_class( $status ) {
		switch ( $status ) {
			case Controller_Subscription::STATUSES['ACTIVE']:
			case Controller_Subscription::STATUSES['TRIALING']:
				return 'sublium-active';
			case Controller_Subscription::STATUSES['COMPLETED']:
				return 'sublium-default';
			case Controller_Subscription::STATUSES['PAUSED']:
			case Controller_Subscription::STATUSES['OVERDUE']:
			case Controller_Subscription::STATUSES['UNPAID']:
			case Controller_Subscription::STATUSES['PENDING']:
				return 'sublium-onhold';
			case Controller_Subscription::STATUSES['PENDING_CANCEL']:
			case Controller_Subscription::STATUSES['CANCELLED']:
			case Controller_Subscription::STATUSES['DISPUTED']:
			case Controller_Subscription::STATUSES['ONHOLD']:
				return 'sublium-error';
		}
	}

	public static function map_tax( $raw_tax_data ) {
		$raw_tax_data = maybe_unserialize( $raw_tax_data );
		$tax_data     = array(
			'total' => array(),
		);
		if ( isset( $raw_tax_data['total'] ) ) {
			$tax_data['total'] = array_map( 'wc_format_decimal', $raw_tax_data['total'] );
		} elseif ( ! empty( $raw_tax_data ) && is_array( $raw_tax_data ) ) {
			// Older versions just used an array.
			$tax_data['total'] = array_map( 'wc_format_decimal', $raw_tax_data );
		}

		return $tax_data;
	}

	/**
	 * Only for subscription route functions
	 */
	public static function override_product_hooks() {
		add_filter( 'woocommerce_product_is_in_stock', '__return_true', 999999 );
		add_filter( 'woocommerce_product_variation_is_in_stock', '__return_true', 999999 );
		add_filter( 'woocommerce_is_sold_individually', '__return_false', 999999 );
		add_filter( 'woocommerce_product_backorders_allowed', '__return_true', 999999 );
	}


	/**
	 * Helper function to check if user has customer role.
	 *
	 * @param int $user_id User ID to check.
	 *
	 * @return bool True if user has customer role.
	 * @since 1.0.0
	 */
	private static function is_customer( $user_id = 0 ) {
		if ( empty( $user_id ) ) {
			$user_id = get_current_user_id();
		}

		if ( is_user_admin() || is_super_admin() ) {
			return true;
		}
		$user = get_userdata( $user_id );

		return $user && ( in_array( 'customer', $user->roles, true ) || in_array( 'subscriber', $user->roles, true ) );
	}

	/**
	 * Check if customer can cancel their subscription.
	 *
	 * @param int $plan_type Subscription plan type.
	 * @param int $user_type User type
	 *
	 * @return bool True if cancellation is allowed.
	 * @since 1.0.0
	 */
	public static function customer_can_cancel_subscriptions( $plan_type, $user_type = 0 ) {
		if ( $user_type === self::ACTIVITY_USER_TYPES['ADMIN'] ) {
			return true;
		}
		if ( ! self::is_customer() ) {
			return false;
		}
		// Cancellation rules: Subscribe - Yes, Recurring - Yes, Installments - No
		$cancellation_rules = array(
			1 => true,
			2 => true,
			3 => false,
		);

		return $cancellation_rules[ $plan_type ] ?? false;
	}


	/**
	 * Check if customer can Payoff all remaining installment at once
	 *
	 * @param int $plan_type Subscription plan type.
	 * @param int $user_type User Type
	 *
	 * @return bool True if upgrade is allowed.
	 * @since 1.0.0
	 */
	public static function customer_can_reschedule_subscriptions( $plan_type, $user_type = 0 ) {
		if ( $user_type === self::ACTIVITY_USER_TYPES['ADMIN'] ) {
			return true;
		}
		if ( ! self::is_customer() ) {
			return false;
		}

		$settings = Data::get_settings();

		return ( $settings['subscribe_reschedule'] ?? false ) && 1 === $plan_type;
	}

	/**
	 * Check if customer can Payoff all remaining installment at once
	 *
	 * @param int $plan_type Subscription plan type.
	 * @param int $user_id User ID to check permissions for.
	 *
	 * @return bool True if upgrade is allowed.
	 * @since 1.0.0
	 */
	public static function customer_can_installment_payoff( $plan_type, $user_id = 0 ) {
		if ( ! self::is_customer( $user_id ) ) {
			return false;
		}

		$settings = Data::get_settings();

		return ( $settings['installments_order_now'] ?? false ) && 3 === $plan_type;
	}


	/**
	 * Check if customer can upgrade their subscription.
	 *
	 * @param int $plan_type Subscription plan type.
	 * @param int $user_id User ID to check permissions for.
	 *
	 * @return bool True if upgrade is allowed.
	 * @since 1.0.0
	 */
	public static function customer_can_upgrade_subscriptions( $plan_type, $user_id = 0 ) {
		if ( ! self::is_customer( $user_id ) ) {
			return false;
		}

		$settings      = Data::get_settings();
		$upgrade_rules = array(
			1 => true,
			2 => true,
			3 => false,
		);

		return $upgrade_rules[ $plan_type ] ?? false;
	}

	/**
	 * Check if customer can pause their subscription.
	 *
	 * @param int $plan_type Subscription plan type.
	 * @param int $user_type User ID to check permissions for.
	 *
	 * @return bool True if pause is allowed.
	 * @since 1.0.0
	 */
	public static function customer_can_pause_subscriptions( $plan_type, $user_type = 0 ) {
		if ( $user_type === self::ACTIVITY_USER_TYPES['ADMIN'] ) {
			return true;
		}
		if ( ! self::is_customer() ) {
			return false;
		}

		$settings    = Data::get_settings();
		$pause_rules = array(
			1 => $settings['subscribe_pause'] ?? false,
			2 => $settings['recurring_pause'] ?? false,
			3 => false,
		);

		return $pause_rules[ $plan_type ] ?? false;
	}

	public static function customer_can_restart_subscriptions( $plan_type, $user_type = 0 ) {
		if ( $user_type === self::ACTIVITY_USER_TYPES['ADMIN'] ) {
			return true;
		}
		if ( ! self::is_customer() ) {
			return false;
		}
		$settings = Data::get_settings();

		return $settings['can_restart'] ?? false;
	}


	/**
	 * Check if customer can add products to their subscription.
	 *
	 * @param int $plan_type Subscription plan type.
	 * @param int $user_id User ID to check permissions for.
	 *
	 * @return bool True if adding products is allowed.
	 * @since 1.0.0
	 */
	public static function customer_can_add_products( $plan_type, $user_id = 0 ) {
		if ( ! self::is_customer( $user_id ) ) {
			return false;
		}

		$settings          = Data::get_settings();
		$add_product_rules = array(
			1 => $settings['subscribe_add_product'] ?? false,
			2 => $settings['recurring_add_product'] ?? false,
			3 => false,
		);

		return $add_product_rules[ $plan_type ] ?? false;
	}

	/**
	 * Check if customer can order now.
	 *
	 * @param int $plan_type Subscription plan type.
	 * @param int $user_type User type
	 *
	 * @return bool True if ordering now is allowed.
	 * @since 1.0.0
	 */
	public static function customer_can_order_now( $plan_type, $user_type = 0 ) {
		if ( $user_type === self::ACTIVITY_USER_TYPES['ADMIN'] ) {
			return true;
		}
		if ( ! self::is_customer() ) {
			return false;
		}

		$settings        = Data::get_settings();
		$order_now_rules = array(
			1 => $settings['subscribe_order_now'] ?? false,
			2 => $settings['recurring_order_now'] ?? false,
			3 => $settings['installments_order_now'] ?? false,
		);

		return $order_now_rules[ $plan_type ] ?? false;
	}

	/**
	 * Check if customer can skip next subscription.
	 *
	 * @param int $plan_type Subscription plan type.
	 * @param int $user_type User Type
	 *
	 * @return bool True if skipping next is allowed.
	 * @since 1.0.0
	 */
	public static function customer_can_skip_next( $plan_type, $user_type = 0 ) {
		if ( $user_type === self::ACTIVITY_USER_TYPES['ADMIN'] ) {
			return true;
		}
		if ( ! self::is_customer() ) {
			return false;
		}

		$settings   = Data::get_settings();
		$skip_rules = array(
			1 => $settings['subscribe_skip_next'] ?? false,
			2 => false, // Skipping not supported for recurring plans.
			3 => false,
		);

		return $skip_rules[ $plan_type ] ?? false;
	}

	/**
	 * Check if customer can change subscription quantity.
	 *
	 * @param int $plan_type Subscription plan type.
	 * @param int $user_id User ID to check permissions for.
	 *
	 * @return bool True if quantity changes are allowed.
	 * @since 1.0.0
	 */
	public static function customer_can_change_quantity( $plan_type, $user_id = 0 ) {
		if ( ! self::is_customer( $user_id ) ) {
			return false;
		}

		$settings       = Data::get_settings();
		$quantity_rules = array(
			1 => $settings['subscribe_quantity'] ?? false,
			2 => false, // Quantity changes not supported for recurring.
			3 => false,
		);

		return $quantity_rules[ $plan_type ] ?? false;
	}

	/**
	 * Check if customer can change subscription frequency.
	 *
	 * @param int $plan_type Subscription plan type.
	 * @param int $user_id User ID to check permissions for.
	 *
	 * @return bool True if frequency changes are allowed.
	 * @since 1.0.0
	 */
	public static function customer_can_change_frequency( $plan_type, $user_id = 0 ) {
		if ( ! self::is_customer( $user_id ) ) {
			return false;
		}

		$settings        = Data::get_settings();
		$frequency_rules = array(
			1 => $settings['subscribe_frequency'] ?? false,
			2 => false, // Frequency changes not supported for recurring.
			3 => false,
		);

		return $frequency_rules[ $plan_type ] ?? false;
	}

	/**
	 * Check if customer can skip next subscription.
	 *
	 * @param int $plan_type Subscription plan type.
	 * @param int $user_id User ID to check permissions for.
	 *
	 * @return bool True if skipping next is allowed.
	 * @since 1.0.0
	 */
	public static function customer_can_update_address( $plan_type, $user_id = 0 ) {
		if ( ! self::is_customer( $user_id ) ) {
			return false;
		}

		$settings = Data::get_settings();

		return $settings['allow_update_address'] ?? false;
	}

	public static function subsciption_need_shipping( $subscription ) {

		if ( ! wc_shipping_enabled() ) {
			return false;
		}

		if ( wc_ship_to_billing_address_only() ) {
			return false;
		}

		$need_shipping_address = false;
		foreach ( $subscription->get_subscription_items() as $item ) {
			if ( ! isset( $item['item_data']['product_id'] ) ) {
				return false;
			}
			$product_id = ( $item['item_data']['product_id'] );
			$product    = wc_get_product( $product_id );
			if ( $product instanceof \WC_Product ) {
				if ( $product->needs_shipping() ) {
					$need_shipping_address = true;
					break;
				}
			}
		}

		return $need_shipping_address;
	}

	/**
	 * Get subscription count.
	 *
	 * @param string|array $status Subscription status (e.g. 'wc-active', ['wc-active','wc-on-hold']), or empty for all.
	 * @param int|null     $user_id User ID to filter, or null for all.
	 *
	 * @return int Count of subscriptions.
	 */
	public static function get_wc_subscription_count( $status = array(), $user_id = null ) {
		if ( class_exists( '\WC_Subscriptions' ) ) {
			$args = array(
				'subscriptions_per_page' => 1, // no limit
				'return'                 => 'ids',
			);

			if ( ! empty( $status ) ) {
				$args['status'] = (array) $status;
			}

			$subscriptions = wcs_get_subscriptions( $args );

			return is_array( $subscriptions ) ? count( $subscriptions ) : 0;
		}

		return 0;
	}

	/**
	 * Get installment payment summary for a subscription
	 *
	 * @param int|Controller_Subscription $subscription Subscription ID or object
	 * @param string                      $return_type What to return: 'both' (default), 'total', or 'summary'
	 *
	 * @return array|float Array with payment details and/or total, or just the total amount
	 */
	public static function get_installment_payment_summary( $subscription, $return_type = 'summary' ) {

		// Initialize response array
		$payment_summary = array();
		$total_amount    = 0;

		// Get subscription object if ID was passed
		if ( is_numeric( $subscription ) ) {
			$subscription = new Controller_Subscription( $subscription );
		}

		// Validate subscription object
		if ( ! $subscription instanceof Controller_Subscription || ! $subscription->exists ) {
			if ( $return_type === 'total' ) {
				return 0;
			} elseif ( $return_type === 'summary' ) {
				return $payment_summary;
			}
			return array(
				'payments' => $payment_summary,
				'total'    => 0,
			);
		}

		// Get subscription meta data
		$downpayment         = $subscription->get_meta( 'downpayment' );
		$billing_length      = absint( $subscription->get_meta( 'billing_length' ) );
		$billing_frequency   = absint( $subscription->get_meta( 'billing_frequency' ) );
		$billing_interval    = $subscription->get_meta( 'billing_interval' );
		$subscription_status = $subscription->get_status();
		$is_completed        = $subscription_status === Controller_Subscription::STATUSES['COMPLETED'];

		// Get parent order (initial payment)
		$parent_order_id = $subscription->get_parent_order_id();
		$parent_order    = $parent_order_id ? wc_get_order( $parent_order_id ) : null;

		// Get renewal orders sorted by creation date
		$renewal_orders = array();
		if ( $parent_order ) {
			$renewal_order_ids = sublium_get_subscription_renewal_orders( $subscription->get_id() );
			if ( ! empty( $renewal_order_ids ) ) {
				foreach ( $renewal_order_ids as $order_id ) {
					$order = wc_get_order( $order_id );
					if ( $order && ( $order->get_meta( '_sublium_subscription_renewal' ) === 'yes' || $order->get_meta( '_sublium_subscription_payoff' ) === 'yes' ) ) {
						$renewal_orders[] = array(
							'order' => $order,
							'date'  => $order->get_date_created()->getTimestamp(),
						);
					}
				}
				// Sort by creation date (oldest first)
				usort(
					$renewal_orders,
					function ( $a, $b ) {
						return $a['date'] - $b['date'];
					}
				);
			}
		}

		$installment_count = 0; // Start with 0, will increment for each installment
		$current_date      = $subscription->get_created_at();
		// Handle downpayment (separate from installments)
		if ( ! empty( $downpayment ) && $parent_order ) {
			$formatted_due_date = self::format_due_date( $current_date );
			$parent_order_total = (float) $parent_order->get_total();
			if ( $parent_order_total > 0 ) {
				$total_amount += (float) $downpayment;
			}
			$payment_summary[] = array(
				'payment'      => __( 'Down payment', 'sublium-subscriptions-for-woocommerce' ),
				'due_date'     => $formatted_due_date,
				'status'       => 'paid',
				'status_label' => __( 'Paid', 'sublium-subscriptions-for-woocommerce' ),
				'amount'       => wc_price( $downpayment, array( 'currency' => $subscription->get_currency() ) ),
			);
		} elseif ( $parent_order ) {
			// Handle first installment (if parent order exists and it's not just a downpayment)
			++$installment_count;
			$formatted_due_date = self::format_due_date( $current_date );
			$installment_amount = (float) self::get_total_subscription_amount_from_order( $parent_order, $subscription );

			$total_amount     += $installment_amount;
			$payment_summary[] = array(
				// translators: %s: installment number.
				'payment'      => sprintf( __( '%s Installment', 'sublium-subscriptions-for-woocommerce' ), self::get_ordinal_number( $installment_count ) ),
				'due_date'     => $formatted_due_date,
				'status'       => 'paid',
				'status_label' => __( 'Paid', 'sublium-subscriptions-for-woocommerce' ),
				'amount'       => $installment_amount,
			);
		}
		// Handle renewal orders (paid installments)
		foreach ( $renewal_orders as $renewal_data ) {
			$order = $renewal_data['order'];
			++$installment_count;

			if ( $order->get_meta( '_sublium_subscription_payoff' ) === 'yes' ) {
				$label = __( 'Payoff Installment', 'sublium-subscriptions-for-woocommerce' );
			} else {
				// translators: %s: installment number.
				$label = sprintf( __( '%s Installment', 'sublium-subscriptions-for-woocommerce' ), self::get_ordinal_number( $installment_count ) );
			}
			$current_date       = $order->get_date_created()->date( 'Y-m-d H:i:s' );
			$formatted_due_date = self::format_due_date( $current_date );
			$order_total        = (float) $order->get_total();
			$total_amount      += $order_total;
			$payment_summary[]  = array(
				'payment'      => $label,
				'due_date'     => $formatted_due_date,
				'status'       => $order->is_paid() ? 'paid' : 'pending',
				'status_label' => $order->is_paid() ? __( 'Paid', 'sublium-subscriptions-for-woocommerce' ) : __( 'Pending', 'sublium-subscriptions-for-woocommerce' ),
				'amount'       => $order->get_formatted_order_total(),
			);
			if ( $order->get_meta( '_sublium_subscription_payoff' ) === 'yes' ) {
				break;
			}
		}
		// Handle remaining installments (upcoming payments)
		if ( ! $is_completed && $billing_length > 0 ) {
			$remaining_installments = $billing_length - $installment_count;

			if ( $remaining_installments > 0 ) {
				$next_payment_date = $subscription->get_next_payment_date_only();

				for ( $i = 1; $i <= $remaining_installments; $i++ ) {
					++$installment_count;
					$due_date = '';
					// Determine due date
					if ( $i === 1 && ! empty( $next_payment_date ) ) {
						$due_date     = $next_payment_date;
						$current_date = $subscription->get_created_at();
					} else {
						// Calculate next payment date based on billing frequency and interval
						$due_date     = self::calculate_next_installment_date( $current_date, $billing_frequency, $billing_interval );
						$current_date = $due_date;
					}
					$formatted_due_date = self::format_due_date( $due_date );
					$total_amount      += $subscription->get_totals();

					$payment_summary[] = array(
						// translators: %s: installment number.
						'payment'      => sprintf( __( '%s Installment', 'sublium-subscriptions-for-woocommerce' ), self::get_ordinal_number( $installment_count ) ),
						'due_date'     => $formatted_due_date,
						'status'       => 'upcoming',
						'status_label' => __( 'Upcoming', 'sublium-subscriptions-for-woocommerce' ),
						'amount'       => $subscription->get_formatted_order_total( 'only_price' ),
					);
				}
			}
		}

		// If subscription is completed, mark all as paid
		if ( $is_completed ) {
			foreach ( $payment_summary as &$payment ) {
				if ( $payment['status'] !== 'paid' ) {
					$payment['status']       = 'paid';
					$payment['status_label'] = __( 'Paid', 'sublium-subscriptions-for-woocommerce' );
				}
			}
		}

		// Return based on return_type parameter
		switch ( $return_type ) {
			case 'total':
				return $total_amount;
			case 'both':
				return array(
					'payments' => $payment_summary,
					'total'    => $total_amount,
				);
			case 'summary':
			default:
				return $payment_summary;
		}
	}

	/**
	 * Returns total amount of subscription from order
	 *
	 * @param \WC_Order                                                   $order The order object
	 * @param \Sublium_WCS\Includes\Controller\Subscriptions\Subscription $subscription The subscription object
	 *
	 * @return float Total subscription amount
	 */
	public static function get_total_subscription_amount_from_order( $order, $subscription ) {
		// Validate inputs
		if ( ! $order instanceof \WC_Order || ! $subscription instanceof Controller_Subscription ) {
			return 0.0;
		}

		$base_amount = 0.0;
		try {
			// Get subscription items
			$subscription_items = $subscription->get_subscription_items();
			if ( empty( $subscription_items ) ) {
				return 0.0;
			}

			// Build array of subscription product IDs and variation IDs
			$subscription_product_ids = array();
			$subscription_plan_ids    = array();
			foreach ( $subscription_items as $item ) {
				if ( isset( $item['item_data']['product_id'] ) ) {
					$subscription_product_ids[] = absint( $item['item_data']['product_id'] );
					$subscription_plan_ids[]    = absint( $item['item_data']['plan'] );
				}
				if ( isset( $item['item_data']['variation_id'] ) && $item['item_data']['variation_id'] > 0 ) {
					$subscription_product_ids[] = absint( $item['item_data']['variation_id'] );
				}
			}

			if ( empty( $subscription_product_ids ) ) {
				return 0.0;
			}

			// Get order items
			$order_items = $order->get_items( 'line_item' );
			if ( empty( $order_items ) ) {
				return 0.0;
			}

			// Check if order contains ONLY subscription items
			$order_has_only_subscription_items = true;
			$subscription_items_total          = 0.0;

			foreach ( $order_items as $order_item ) {
				/** @var \WC_Order_Item_Product $order_item */
				$product_id   = absint( $order_item->get_product_id() );
				$variation_id = absint( $order_item->get_variation_id() );
				$item_id      = $variation_id > 0 ? $variation_id : $product_id;
				$plan_id      = absint( $order_item->get_meta( '_sublium_wcs_plan', true ) );
				if ( in_array( $item_id, $subscription_product_ids, true ) && in_array( $plan_id, $subscription_plan_ids, true ) ) {
					// This is a subscription item - add its total
					$subscription_items_total += (float) ( $order_item->get_total() + $order_item->get_total_tax() );
				} else {
					// Order contains non-subscription items
					$order_has_only_subscription_items = false;
				}
			}

			// Determine the base amount to calculate from
			if ( $order_has_only_subscription_items ) {
				// Use full order total
				$base_amount = (float) $order->get_total();
			} else {
				// Use only subscription items total
				$base_amount = $subscription_items_total;
			}

			return $base_amount;
		} catch ( \Exception | \Error $e ) {
			Logger::log( 'Error calculating subscription total: ' . $e->getMessage(), 'error' );
			return 0.0;
		}

		return $base_amount;
	}

	/**
	 * Get ordinal number (1st, 2nd, 3rd, etc.)
	 *
	 * @param int $number
	 * @return string
	 */
	private static function get_ordinal_number( $number ) {
		$ends = array( 'th', 'st', 'nd', 'rd', 'th', 'th', 'th', 'th', 'th', 'th' );
		if ( ( ( $number % 100 ) >= 11 ) && ( ( $number % 100 ) <= 13 ) ) {
			return $number . 'th';
		} else {
			return $number . $ends[ $number % 10 ];
		}
	}

	/**
	 * Format due date for display
	 *
	 * @param string $date
	 * @return string
	 */
	private static function format_due_date( $date ) {
		return date_i18n( get_option( 'date_format' ), strtotime( $date ) );
	}

	/**
	 * Calculate next installment date based on billing frequency and interval
	 *
	 * @param string $current_date
	 * @param int    $frequency
	 * @param string $interval
	 * @return string
	 */
	private static function calculate_next_installment_date( $current_date, $frequency, $interval ) {
		$date = new \DateTime( $current_date );

		switch ( $interval ) {
			case 'day':
				$date->add( new \DateInterval( 'P' . $frequency . 'D' ) );
				break;
			case 'week':
				$date->add( new \DateInterval( 'P' . ( $frequency * 7 ) . 'D' ) );
				break;
			case 'month':
				$date->add( new \DateInterval( 'P' . $frequency . 'M' ) );
				break;
			case 'year':
				$date->add( new \DateInterval( 'P' . $frequency . 'Y' ) );
				break;
			default:
				$date->add( new \DateInterval( 'P1M' ) ); // Default to 1 month
				break;
		}

		return $date->format( 'Y-m-d H:i:s' );
	}

	/**
	 * Check if a subscription is PayPal-managed (PayPal Subscription Mode).
	 *
	 * PayPal Subscription Mode subscriptions are created directly in PayPal
	 * and have limitations that don't exist in Local Token Mode.
	 *
	 * @param int|Controller_Subscription $subscription Subscription ID or Subscription object.
	 * @return bool True if subscription is PayPal-managed, false otherwise.
	 * @since 1.0.0
	 */
	public static function is_paypal_subscription( $subscription ) {
		// Get subscription object if ID provided.
		if ( is_int( $subscription ) || is_string( $subscription ) ) {
			$subscription = sublium_get_subscription( absint( $subscription ) );
		}

		if ( ! $subscription instanceof Controller_Subscription ) {
			return false;
		}

		// Check if gateway is PayPal.
		$gateway = $subscription->get_gateway();
		if ( 'fkwcppcp_paypal' !== $gateway ) {
			return false;
		}

		// Check if subscription has PayPal subscription ID meta (PayPal Subscription Mode indicator).
		$paypal_subscription_id = $subscription->get_meta( '_fkwcppcp_subscription_id' );
		if ( ! empty( $paypal_subscription_id ) ) {
			return true;
		}

		// Check parent order for subscription mode indicator.
		$parent_order_id = $subscription->get_parent_order_id();
		if ( $parent_order_id > 0 ) {
			$order = wc_get_order( $parent_order_id );
			if ( $order instanceof \WC_Order ) {
				$subscription_mode = $order->get_meta( '_fkwcppcp_subscription_mode' );
				// PayPal Subscription Mode uses 'paypal_subscriptions', Local Token Mode uses 'paypal_vaulting' or empty.
				if ( 'paypal_subscriptions' === $subscription_mode ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Block unsupported action for PayPal-managed subscriptions and show notice.
	 *
	 * PayPal Subscription Mode has limitations:
	 * - No proration/upgrade/downgrade
	 * - No item add/remove/modify after creation
	 * - No manual price changes
	 * - No early renewal
	 * - No cancel & resubscribe
	 * - No mid-cycle billing adjustments
	 * - No dynamic tax updates
	 * - No quantity changes after creation
	 *
	 * @param string $feature_name The feature/action name being blocked.
	 * @param bool   $is_admin_context Whether this is in admin context (default: false).
	 * @return bool True if action was blocked, false otherwise.
	 * @since 1.0.0
	 */
	public static function block_paypal_unsupported( $feature_name, $is_admin_context = false ) {
		$message = sprintf(
			/* translators: %s: Feature/action name */
			__( 'This action (%s) is not supported for PayPal-managed subscriptions.', 'sublium-subscriptions-for-woocommerce' ),
			esc_html( $feature_name )
		);

		// Add WooCommerce notice.
		if ( function_exists( 'wc_add_notice' ) ) {
			wc_add_notice( $message, 'error' );
		}

		// Log for admin context.
		if ( $is_admin_context ) {
			Logger::log( 'PayPal Subscription Mode restriction: ' . $feature_name, 'info' );
		}

		return true;
	}
}
