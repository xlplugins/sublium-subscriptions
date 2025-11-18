<?php

namespace Sublium_WCS\Includes\Main;

use Sublium_WCS\Includes\Abstracts\Payment_Gateway;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;
use Sublium_WCS\Includes\Controller\Subscriptions\SubscriptionModifier;
use Sublium_WCS\Includes\database\Subscriptionitems as SubscriptionItemsDB;
use Sublium_WCS\Includes\database\subscriptionmeta as SubscriptionMetaDB;
use Sublium_WCS\Includes\database\Subscriptions as SubscriptionsDB;
use Sublium_WCS\Includes\Helpers\Data;
use Sublium_WCS\Includes\Helpers\Dates;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;
use Sublium_WCS\Includes\Helpers\Utility;
use Sublium_WCS\Includes\Logger;
use Sublium_WCS\Includes\Traits\Instance;
use WC_Order_Item_Coupon;
use WC_Order_Item_Fee;
use WC_Order_Item_Shipping;
use WC_Order_Item_Tax;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * Main Subscriptions Handler Class
 *
 * Manages subscription lifecycle, processing, and operations including:
 * - Subscription activation and status management
 * - Scheduled payment processing
 * - Dunning and retry handling
 * - Subscription modifications (billing, shipping, frequency)
 * - Subscription actions (pause, resume, cancel)
 *
 * @package Sublium_WCS\Includes\Main
 * @since 1.0.0
 */
class Subscriptions {
	use Instance;

	/**
	 * Database instance for subscription records
	 *
	 * @var SubscriptionsDB
	 */
	private $subscriptions_db;

	/**
	 * Database instance for subscription meta data
	 *
	 * @var SubscriptionMetaDB
	 */
	private $subscription_meta_db;

	/**
	 * Database instance for subscription items
	 *
	 * @var SubscriptionItemsDB
	 */
	private $subscription_items_db;

	/**
	 * Batch size for processing subscriptions
	 *
	 * @var int
	 */
	const BATCH_SIZE = 50;

	/**
	 * Maximum number of retry attempts for failed payments
	 *
	 * @var int
	 */
	const MAX_RETRY_ATTEMPTS = 3;

	/**
	 * Number of days to wait between retry attempts
	 *
	 * @var int
	 */
	const RETRY_DELAY_DAYS = 3;

	/**
	 * Constructor
	 *
	 * Initializes database connections and sets up WooCommerce hooks
	 */
	private function __construct() {
		$this->subscriptions_db      = new SubscriptionsDB();
		$this->subscription_meta_db  = new SubscriptionMetaDB();
		$this->subscription_items_db = new SubscriptionItemsDB();
		add_filter( 'woocommerce_prevent_adjust_line_item_product_stock', array( $this, 'skip_stock_reduction_for_installments' ), 999, 3 );
	}

	/**
	 * Mark subscriptions as active when payment is completed
	 *
	 * Processes subscription activation when an order's payment is completed.
	 * Handles both new subscriptions and subscription upgrades.
	 *
	 * @param int    $order_id The WooCommerce order ID
	 * @param string $old_order_status Previous order status
	 * @param string $new_order_status New order status
	 *
	 * @return void
	 */
	public function mark_subscriptions_active( $order_id, $old_order_status, $new_order_status ) {
		$order = wc_get_order( $order_id );
		if ( is_null( $order ) ) {
			return;
		}

		if ( ! $this->is_order_payment_completed( $order, $new_order_status, $old_order_status ) ) {
			return;
		}

		// Handle upgrade orders
		if ( $this->handle_upgrade_order( $order ) ) {
			return;
		}

		// Get subscription ID
		$order_id = $this->get_subscription_order_id( $order );

		// Process subscriptions
		$subscriptions = $this->subscriptions_db->read( array( 'parent_order_id' => $order_id ) );
		if ( empty( $subscriptions ) ) {
			return;
		}
		$this->payment_complete( $subscriptions, $order );
	}

	/**
	 * Mark subscriptions as cancelled when order is refunded
	 *
	 * @param int $order_id The WooCommerce order ID
	 * @param int $refund_id The WooCommerce order ID
	 *
	 * @return void
	 */
	public function mark_subscriptions_refunded( $order_id, $refund_id ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable -- Parameter required by WooCommerce hook
		$order = wc_get_order( $order_id );

		$subscriptions = sublium_get_subscriptions_for_order( $order, true );

		if ( ! is_array( $subscriptions ) ) {
			return;
		}

		foreach ( $subscriptions as $subscription ) {
			if ( absint( $order_id ) !== absint( $subscription->get_parent_order_id() ) ) {
				continue;
			}

			$subscription->update_status(
				Subscription::STATUSES['CANCELLED'],
				array(
					'user_type' => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
					'desc'      => __( 'Subscription marked as cancelled due to order refund.', 'sublium-subscriptions-for-woocommerce' ),
				)
			);

			$subscription->save();

			do_action(
				'sublium_wcs_send_notification',
				array( 'subscriptioncancelled', 'subscriptioncancelledadmin' ),
				array(
					'subscription' => $subscription,
				)
			);
		}
	}

	/**
	 * Check if order payment is completed
	 *
	 * Validates if an order's payment status transition indicates completion
	 *
	 * @param \WC_Order $order The order object
	 * @param string    $new_order_status New status
	 * @param string    $old_order_status Previous status
	 *
	 * @return bool True if payment is completed
	 */
	private function is_order_payment_completed( $order, $new_order_status, $old_order_status ) {
		$complete_statuses = array(
			apply_filters( 'woocommerce_payment_complete_order_status', 'processing', $order->get_id(), $order ), //phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			'processing',
			'completed',
		);

		$valid_old_statuses = apply_filters(
			'woocommerce_valid_order_statuses_for_payment', //phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			array(
				'pending',
				'on-hold',
				'failed',
			),
			$order
		);

		return in_array( $new_order_status, $complete_statuses, true ) && in_array( $old_order_status, $valid_old_statuses, true );
	}

	/**
	 * Handle subscription upgrade orders
	 *
	 * Processes orders that upgrade existing subscriptions to new plans
	 *
	 * @param \WC_Order $order The order object
	 *
	 * @return bool True if order was an upgrade
	 */
	public function handle_upgrade_order( $order ) {
		$upgrade_subscriptions = $order->get_meta( '_sublium_wcs_upgrade_subscription' );
		if ( empty( $upgrade_subscriptions ) ) {
			return false;
		}

		$old_subscription = sublium_get_subscription( $order->get_meta( '_sublium_wcs_subscription_id' ) );

		$subscriptions = array_map(
			function ( $upgrade_subscription ) {
				return $this->subscriptions_db->get( $upgrade_subscription );
			},
			$upgrade_subscriptions
		);
		foreach ( $subscriptions as $_subscription ) {
			$subscription = sublium_get_subscription( $_subscription['id'] );
			$subscription->set_renewal_count( 0 );
			$subscription->set_retry_count( 0 );
		}
		$this->payment_complete( $subscriptions, $order );
		$default_status = Subscription::get_default_status();

		$new_item_added = $order->get_meta( '_sublium_wcs_new_item_added', true );
		$new_item_added = absint( $new_item_added );
		if ( $new_item_added < 0 ) {
			$old_subscription->update_status(
				Subscription::STATUSES['CANCELLED'],
				array(
					'user_type' => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
					'desc'      => __( 'After Upgrade Payment completed, Status changed to ', 'sublium-subscriptions-for-woocommerce' ) . $default_status[ Subscription::STATUSES['CANCELLED'] ],
				)
			);
		}
		$old_subscription->set( 'subscription_upgrades', $upgrade_subscriptions );
		$old_subscription->save();

		return true;
	}

	/**
	 * Get the parent subscription order ID
	 *
	 * Determines if the current order is a renewal or has subscription ID meta,
	 * and returns the appropriate parent order ID.
	 *
	 * @param \WC_Order $order The order object
	 *
	 * @return int The subscription parent order ID
	 * @since 1.0.0
	 * @access private
	 */
	private function get_subscription_order_id( $order ) {
		$is_exist   = $order->get_meta( '_sublium_wcs_subscription_id' );
		$is_renewal = 'yes' === $order->get_meta( '_sublium_wcs_subscription_renewal' );
		if ( empty( $is_exist ) || $is_renewal ) {
			return $order->get_parent_id() > 0 ? $order->get_parent_id() : $order->get_id();
		}

		return $order->get_id();
	}

	/**
	 * Process subscription payment completion
	 *
	 * Updates subscription status, meta, and triggers related actions
	 * when payment is complete.
	 *
	 * @param array     $subscriptions Array of subscription data
	 * @param \WC_Order $order The order object
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function payment_complete( $subscriptions, $order ) {

		if ( empty( $subscriptions ) ) {
			return;
		}

		$gateway = Gateways::get_instance()->get_gateway( $order->get_payment_method() );
		if ( ! $gateway instanceof Payment_Gateway ) {
			return;
		}

		if ( ! $gateway->maybe_validate_meta( $order ) ) {
			return;
		}

		$default_status = Subscription::get_default_status();
		foreach ( $subscriptions as $data ) {
			$subscription_id = is_object( $data ) ? $data->id : $data['id'];
			$subscription    = sublium_get_subscription( $subscription_id );
			$new_status      = $subscription->get_trial() ? Subscription::STATUSES['TRIALING'] : Subscription::STATUSES['ACTIVE'];
			$gateway->maybe_update_meta( $subscription, $order );
			if ( 'yes' === $order->get_meta( '_sublium_wcs_subscription_renewal' ) ) {
				$this->handle_successful_renewal( $subscription, $order );
				$new_status = Subscription::STATUSES['ACTIVE'];
			} else {

				do_action( 'sublium_wcs_subscription_payment_complete', $subscription, $order );
				if ( 3 === (int) $subscription->get_plan_type() ) {

					$is_payoff = $order->get_meta( '_sublium_wcs_subscription_payoff' );
					if ( $is_payoff === true ) {
						$subscription->set( 'successful_payments', $subscription->get_meta( 'billing_length' ) );
						$subscription->set( '_sublium_wcs_subscription_payoff', 'yes' );
						do_action( 'sublium_wcs_subscription_installments_completed', $subscription, $order );
						do_action(
							'sublium_wcs_send_notification',
							array( 'installmentcompleted' ),
							array(
								'subscription' => $subscription,
								'order'        => $order,
							)
						);
					} else {
						do_action(
							'sublium_wcs_send_notification',
							array( 'installmentcreated' ),
							array(
								'subscription' => $subscription,
								'order'        => $order,
							)
						);
					}
				} else {
					do_action(
						'sublium_wcs_send_notification',
						array( 'subscriptioncreated' ),
						array(
							'subscription' => $subscription,
							'order'        => $order,
						)
					);
				}
			}
			$subscription->update_status(
				$new_status,
				array(
					'user_type' => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
					'desc'      => __( 'After Payment completed, Status changed to ', 'sublium-subscriptions-for-woocommerce' ) . $default_status[ $new_status ],
				)
			);
			$subscription->reset_retry_count();

			// Tag subscription if created in sandbox mode
			if ( 'yes' !== $order->get_meta( '_sublium_wcs_subscription_renewal' ) && \Sublium_WCS\Includes\Main\Sandbox_Mode::get_instance()->is_sandbox_mode() ) {
				$subscription->set( \Sublium_WCS\Includes\Main\Sandbox_Mode::META_STAGING_CREATED, 1 );
				\Sublium_WCS\Includes\Logger::log(
					sprintf( 'Subscription #%d tagged as created in Sandbox Mode', $subscription_id ),
					'info'
				);
			}

			$subscription->save();
		}
	}

	/**
	 * Process scheduled subscription payments
	 *
	 * Processes all subscriptions that are due for payment according to their schedule
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function process_scheduled_subscriptions() {
		Logger::log( 'Starting scheduled subscription processing' );
		try {
			$subscriptions = $this->subscriptions_db->get_upcoming_schedule_subscriptions();

			if ( empty( $subscriptions ) ) {
				Logger::log( 'No subscriptions due for processing' );

				return;
			}

			foreach ( $subscriptions as $subscription_id ) {
				$this->process_single_subscription( $subscription_id );
			}
		} catch ( \Exception $e ) {
			Logger::log( 'Error processing scheduled subscriptions: ' . $e->getMessage() );
		}
	}

	/**
	 * Process pending cancelled subscriptions
	 *
	 * Finalizes cancellation for subscriptions that were pending cancellation
	 * and have reached their next payment date
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function process_pending_cancelled_subscriptions() {
		try {
			$subscriptions = $this->subscriptions_db->get_upcoming_pending_cancelled_subscriptions();
			if ( empty( $subscriptions ) ) {
				return;
			}

			foreach ( $subscriptions as $subscription_id ) {
				$subscription = sublium_get_subscription( $subscription_id );
				if ( ! $subscription->exists ) {
					continue;
				}
				$status = $subscription->get_status();
				switch ( $status ) {
					case Subscription::STATUSES['PENDING_CANCEL']:
						$subscription->update_status(
							Subscription::STATUSES['CANCELLED'],
							array(
								'user_type' => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
								'desc'      => __( 'Subscription Cancel By System', 'sublium-subscriptions-for-woocommerce' ),
							)
						);

						do_action(
							'sublium_wcs_send_notification',
							array( 'subscriptioncancelled', 'subscriptioncancelledadmin' ),
							array(
								'subscription' => $subscription,
							)
						);
						break;
					case Subscription::STATUSES['ACTIVE']:
					case Subscription::STATUSES['TRIALING']:
						$subscription->update_status(
							Subscription::STATUSES['COMPLETED'],
							array(
								'user_type' => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
								'desc'      => __( 'Subscription Ended by System', 'sublium-subscriptions-for-woocommerce' ),
							)
						);
						do_action( 'sublium_wcs_subscription_completed', $subscription, null );
						break;
				}
				unset( $subscription );
			}
		} catch ( \Exception $e ) {
			Logger::log( 'Error processing process canceling subscriptions: ' . $e->getMessage() );
		}
	}

	/**
	 * Process a single subscription
	 *
	 * Creates renewal order and processes payment for a specific subscription
	 *
	 * @param int $subscription_id The subscription ID to process
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function process_single_subscription( $subscription_id ) {
		try {
			$subscription = sublium_get_subscription( $subscription_id );
			// Check if subscription is valid for processing
			if ( ! $subscription->exists || ! $this->is_valid_for_processing( $subscription, SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'] ) ) {
				return;
			}

			// Guard: Skip renewal processing if sandbox mode is active
			if ( \Sublium_WCS\Includes\Main\Sandbox_Mode::get_instance()->is_sandbox_mode() ) {
				SubscriptionHelper::create_activity(
					$subscription_id,
					array(
						'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL'],
						'action'      => SubscriptionHelper::ACTIVITY_ACTION['CANCELLED'],
						'user_type'   => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
					),
					// translators: %d: subscription ID.
					sprintf( __( 'Renewal skipped for subscription #%d: Sandbox Mode is active', 'sublium-subscriptions-for-woocommerce' ), $subscription_id )
				);
				do_action( 'sublium_wcs_sandbox_blocked_event', 'single_renewal', array( 'subscription_id' => $subscription_id ) );
				return;
			}

			SubscriptionHelper::create_activity(
				$subscription_id,
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['STARTED'],
					'user_type'   => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
				),
				// translators: %d: subscription ID.
				sprintf( __( 'Starting renewal process for subscription #%d', 'sublium-subscriptions-for-woocommerce' ), $subscription_id )
			);

			/**
			 * First find pending renewal order to prevent the Multiple Failed Creation.
			 */
			$renewal_order = SubscriptionHelper::get_subscription_pending_renewal_order( $subscription );
			if ( ! $renewal_order instanceof \WC_Order ) {
				// Create renewal order
				$renewal_order = $this->create_renewal_order( $subscription, SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'] );
			}
			if ( ! $renewal_order ) {
				SubscriptionHelper::create_activity(
					$subscription_id,
					array(
						'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_ORDER'],
						'action'      => SubscriptionHelper::ACTIVITY_ACTION['CREATED'],
						'status'      => 2,
						'user_type'   => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
					),
					sprintf( __( 'Failed to create renewal order', 'sublium-subscriptions-for-woocommerce' ) )
				);
				throw new \Exception( 'Failed to create renewal order' );
			}

			SubscriptionHelper::create_activity(
				$subscription_id,
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_ORDER'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['CREATED'],
					'object_id'   => $renewal_order->get_id(),
					'user_type'   => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
				),
				// translators: %d: renewal order ID.
				sprintf( __( 'Created renewal order %d', 'sublium-subscriptions-for-woocommerce' ), $renewal_order->get_id() )
			);

			if ( 3 === (int) ( $subscription->get_plan_type() ) ) {
				$renewal_order->update_meta_data( '_sublium_wcs_skip_stock_reduction', 'yes' );
			}

			do_action( 'sublium_wcs_before_process_renewal_payment', $subscription, $renewal_order );

			// Process payment
			$success       = $this->process_renewal_payment( $subscription, $renewal_order, SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'] );
			$renewal_order = wc_get_order( $renewal_order->get_id() );
			if ( empty( $success ) || $success['result'] !== 'success' ) {
				$this->handle_failed_renewal( $subscription, $renewal_order );
			}

			if ( $subscription->get_status() === Subscription::STATUSES['TRIALING'] ) {
				do_action( 'sublium_wcs_subscription_trial_ended', $success, $subscription, $renewal_order );
			}
		} catch ( \Exception | \Error $e ) {
			SubscriptionHelper::create_activity(
				$subscription_id,
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_ORDER'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['CREATED'],
					'status'      => 2,
					'user_type'   => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
				),
				// translators: %1$d: subscription ID, %2$s: error message.
				sprintf( __( 'Error processing renewal for %1$d. Error : %2$s', 'sublium-subscriptions-for-woocommerce' ), $subscription_id, $e->getMessage() )
			);
		}
	}


	/**
	 * Create renewal order for subscription
	 *
	 * Generates a new WooCommerce order for subscription renewal
	 *
	 * @param Subscription $subscription The subscription object
	 * @param int          $user_type The user type (system or customer)
	 *
	 * @return \WC_Order|bool The created order or false on failure
	 * @since 1.0.0
	 * @access public
	 */
	public function create_renewal_order( $subscription, $user_type = 0 ) {
		try {
			// Get subscription items
			$subscription_items = $this->subscription_items_db->read( array( 'subscription_id' => $subscription->get_id() ) );
			// Get subscription meta
			$subscription_meta = $this->subscription_meta_db->read( array( 'subscription_id' => $subscription->get_id() ), - 1 );

			if ( empty( $subscription_items ) || empty( $subscription_meta ) ) {
				SubscriptionHelper::create_activity(
					$subscription->get_id(),
					array(
						'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_ORDER'],
						'action'      => SubscriptionHelper::ACTIVITY_ACTION['CREATED'],
						'status'      => 2,
						'user_type'   => $user_type,
					),
					// translators: %d: subscription ID.
					sprintf( __( 'Failed to create renewal order for subscription #%d - Required subscription data is missing or incomplete', 'sublium-subscriptions-for-woocommerce' ), $subscription->get_id() )
				);
				throw new \Exception( 'Unable to process renewal - subscription data is missing or invalid' );
			}
			// Create order
			$order = Utility::wc_create_order(
				$subscription,
				array(
					'created_via'   => 'sublium_subscription_renewal',
					'customer_note' => __( 'Subscription Renewal Order', 'sublium-subscriptions-for-woocommerce' ),
					'parent'        => $subscription->get_parent_order_id(),
				)
			);

			// Add subscription items to order...
			foreach ( $subscription_items as $item ) {
				// Skip if item data is missing
				if ( ! isset( $item['item_data'] ) || ! isset( $item['item_type'] ) ) {
					continue;
				}

				$item_data = $item['item_data'];

				// Setting order items based on item type
				switch ( (int) ( $item['item_type'] ) ) {
					case 1: // Set Product
						if ( ! empty( $item_data['product_id'] ) ) {
							$product = wc_get_product( $item_data['product_id'] );
							if ( $product ) {
								$item_id = $order->add_product(
									$product,
									$item_data['quantity'],
									array(
										'subtotal'  => $item_data['subtotal'],
										'total'     => $item_data['total'],
										'variation' => $item_data['variation'] ?? array(),
									)
								);
								if ( isset( $item_data['meta'] ) && count( $item_data['meta'] ) ) {
									foreach ( $item_data['meta'] as $meta ) {
										wc_add_order_item_meta( $item_id, $meta['key'], $meta['value'] );
									}
								}
								if ( ! empty( $item['plan_id'] ) ) {
									wc_add_order_item_meta( $item_id, '_sublium_wcs_plan', $item['plan_id'] );
								}
							}
						}
						break;
					case 2: // Set Shipping
						$item = new WC_Order_Item_Shipping();
						$item->set_props(
							array_merge(
								$item_data,
								array(
									'order_id' => $order->get_id(),
								)
							)
						);
						$item->save();
						$order->add_item( $item );
						break;
					case 3: // Set Tax
						if ( empty( $item_data['tax_rate_id'] ) || empty( $item_data['amount'] ) ) {
							break;
						}
						$item = new WC_Order_Item_Tax();
						$item->set_props(
							array(
								'rate_id'   => $item_data['tax_rate_id'],
								'tax_total' => $item_data['amount'],
							)
						);
						$item->set_rate( $item_data['tax_rate_id'] );
						$item->set_order_id( $order->get_id() );
						$item->save();
						$order->add_item( $item );
						break;
					case 4: // Set Fee
						$item = new WC_Order_Item_Fee();
						$item->set_props(
							array_merge(
								$item_data,
								array(
									'order_id' => $order->get_id(),
								)
							)
						);
						$item->save();
						$order->add_item( $item );
						break;
					case 5: // Set Discount
						$item = new WC_Order_Item_Coupon();
						$item->set_props(
							array_merge(
								$item_data,
								array(
									'order_id' => $order->get_id(),
								)
							)
						);
						$item->save();
						$order->add_item( $item );
						break;
				}
			}

			$subscription->get_meta( 'one_time_upgrade_discount' );
			// apply negative fee for one time upgrade discount use Fee_item api
			$one_time_discount_amount = $subscription->get_meta( 'one_time_upgrade_discount' );
			if ( $one_time_discount_amount > 0 ) {
				$item_fee = new \WC_Order_Item_Fee();
				$item_fee->set_name( esc_html__( 'One-time Upgrade Discount', 'sublium-subscriptions-for-woocommerce' ) );
				$item_fee->set_amount( -$one_time_discount_amount );
				$item_fee->set_total( -$one_time_discount_amount );
				$item_fee->save();
				$order->add_item( $item_fee );
			}
			// Set totals
			$order->set_total( $subscription->get_totals() );
			// Add subscription data
			$order->update_meta_data( '_sublium_wcs_subscription_renewal', 'yes' );
			$order->update_meta_data( '_sublium_wcs_subscription_id', $subscription->get_id() );
			// Set renewal order in subscription meta
			$subscription->set_renewal_orders( $order->get_id() );
			$subscription->set( 'one_time_upgrade_discount', 0 );
			$subscription->save();

			do_action( 'sublium_wcs_renewal_order_before_calculate_totals', $order, $subscription );
			/**
			 * Calculate totals
			 * it's necessary action so that all taxes and discounts are calculated properly
			 * WC_Order::save() runs within this method
			 */
			$order->calculate_totals();

			SubscriptionHelper::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_ORDER'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['CREATED'],
					'object_id'   => $order->get_id(),
					'user_type'   => $user_type,
					'data'        => array(
						'oid'    => $order->get_id(),
						'amount' => $order->get_total(),
					),
				),
				// translators: %1$s: renewal order ID, %2$s: total amount.
				sprintf( __( 'Created renewal order #%1$s with total %2$s', 'sublium-subscriptions-for-woocommerce' ), $order->get_id(), $order->get_formatted_order_total() )
			);

			return $order;
		} catch ( \Exception $e ) {
			SubscriptionHelper::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_ORDER'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['CREATED'],
					'status'      => 2,
					'user_type'   => $user_type,
					'data'        => array(
						'oid'   => $order->get_id(),
						'error' => $e->getMessage(),
					),
				),
				// translators: %s: error message.
				sprintf( __( 'Error creating renewal order: %s', 'sublium-subscriptions-for-woocommerce' ), $e->getMessage() )
			);

			return false;
		}
	}

	/**
	 * Process renewal payment
	 *
	 * Attempts to process payment for a renewal order
	 *
	 * @param Subscription $subscription The subscription object
	 * @param \WC_Order    $order The renewal order
	 * @param int          $user_type The user type
	 *
	 * @return mixed Payment processing result
	 * @since 1.0.0
	 * @access private
	 */
	private function process_renewal_payment( $subscription, $order, $user_type = 0 ) {
		try {

			SubscriptionHelper::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['PROCESSED'],
					'object_id'   => $order->get_id(),
					'user_type'   => $user_type,
				),
				// translators: %s: renewal order ID.
				sprintf( __( 'Processing payment for renewal order #%s', 'sublium-subscriptions-for-woocommerce' ), $order->get_id() )
			);

			$older_status = $subscription->get_status();
			if ( in_array( $older_status, array( Subscription::STATUSES['UNPAID'], Subscription::STATUSES['OVERDUE'] ), true ) ) {
				$order->update_meta_data( '_sublium_wcs_recovered', 'yes' );
				$order->save();
			} elseif ( in_array( $older_status, array( Subscription::STATUSES['CANCELLED'], Subscription::STATUSES['PENDING_CANCEL'] ), true ) ) {
				$order->update_meta_data( '_sublium_wcs_resubscribe', 'yes' );
				$order->save();
			}

			if ( (float) $order->get_total() === 0.0 ) {
				return $this->handle_zero_total_renewal( $subscription, $order, $user_type );
			}
			WC()->payment_gateways();

			return Gateways::get_instance()->get_gateway( $subscription->get_gateway() )->process_renewal_payment( $subscription, $order, true, false, $user_type );
		} catch ( \Exception | \Error $e ) {

			SubscriptionHelper::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['PROCESSED'],
					'object_id'   => $order->get_id(),
					'status'      => 2,
					'data'        => array(
						'error' => $e->getMessage(),
					),
					'user_type'   => $user_type,
				),
				// translators: %1$s: renewal order ID, %2$s: error message.
				sprintf( __( 'Payment processing error on order #%1$s. Error:  %2$s', 'sublium-subscriptions-for-woocommerce' ), $order->get_id(), $e->getMessage() )
			);

			return false;
		}
	}

	public function handle_zero_total_renewal( $subscription, $order, $user_type = 0 ) {
		// Update subscription last payment date and log activity
		try {

			$subscription->update_last_payment_date( Dates::get_current_utc_date() );
			$subscription->increment_renewal_count();
			$subscription->reset_retry_count();
			$subscription->save();
			$order->payment_complete( 'none' );
			SubscriptionHelper::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_PAYMENT'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['COMPLETED'],
					'object_id'   => $order->get_id(),
					'user_type'   => $user_type,
				),
				// translators: %1$s: renewal order ID, %2$s: total amount, %3$s: transaction ID.
				sprintf( __( 'Payment successful for order #%1$s. Amount: %2$s. Transaction ID: %3$s', 'sublium-subscriptions-for-woocommerce' ), $order->get_id(), $order->get_formatted_order_total(), 'none' )
			);

			do_action( 'sublium_wcs_subscription_renewal_payment_complete', $subscription, $order );
			do_action(
				'sublium_wcs_send_notification',
				array( 'subscriptionrenewed', 'subscriptionrenewalcomplete' ),
				array(
					'subscription' => $subscription,
					'order'        => $order,
				)
			);

			return array(
				'result'   => 'success',
				'order_id' => $order->get_id(),
				'redirect' => $order->get_checkout_payment_url(),
			);
		} catch ( \Exception | \Error $e ) {
			return array();
		}
	}

	/**
	 * Handle successful renewal
	 *
	 * Updates subscription after successful payment processing
	 *
	 * @param Subscription $subscription The subscription object
	 * @param \WC_Order    $order The renewal order
	 * @param int          $user_type The user type
	 *
	 * @return void
	 * @since 1.0.0
	 * @access private
	 */
	private function handle_successful_renewal( $subscription, $order, $user_type = SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'] ) {
		// Update subscription
		$is_order_now = $order->get_meta( '_sublium_wcs_order_now' );
		// Do not update next payment date for subscribe and save Subscription
		if ( ! ( ! empty( $is_order_now ) && 1 === (int) ( $is_order_now ) ) ) {
			$skip = false;
			// Reading order meta data, not user input
			if ( 'yes' === $order->get_meta( '_sublium_wcs_force_calculate_next_payment' ) ) {
				$skip = true; // next payment date should be calculated from current next payment date
			}

			// Calculate and set next payment date
			$subscription->calculate_next_payment_date( $skip );
		}

		$end_date = $subscription->get_end_date();  // Get the end date in GMT
		if ( ! empty( $end_date ) ) {
			if ( $subscription->get_end_date_utc_object() <= Dates::get_current_utc_date() ) {
				$subscription->set_status( Subscription::STATUSES['COMPLETED'] );
				do_action( 'sublium_wcs_subscription_completed', $subscription, $order );
			}
		}

		/**
		 * Check if subscription is of type installments
		 */
		if ( $subscription->get_plan_type() === 3 ) {
			$get_all_successful_payments_count = $subscription->get_successful_payment_count();
			if ( absint( $subscription->get_meta( 'billing_length' ) ) === $get_all_successful_payments_count + 1 ) {
				$subscription->set_status( Subscription::STATUSES['COMPLETED'] );
				do_action( 'sublium_wcs_subscription_installments_completed', $subscription, $order );
				do_action(
					'sublium_wcs_send_notification',
					array( 'installmentcompleted' ),
					array(
						'subscription' => $subscription,
						'order'        => $order,
					)
				);
			} else {
				$subscription->set_successful_payment_count( $get_all_successful_payments_count + 1 );
			}
		}

		if ( $order->get_id() ) {
			$total_base = $order->get_total();
			$order->delete_meta_data( '_sublium_wcs_force_calculate_next_payment' );
			if ( empty( $order->get_meta( '_bwfan_order_total_base' ) ) ) {
				$order->update_meta_data( '_bwfan_order_total_base', $total_base );
				$order->save();
			}
		}

		$subscription->save();
		do_action( 'sublium_wcs_subscription_renewal_payment_complete', $subscription, $order );

		if ( 3 === (int) $subscription->get_plan_type() ) {
			do_action(
				'sublium_wcs_send_notification',
				array( 'installmentpaid' ),
				array(
					'subscription' => $subscription,
					'order'        => $order,
				)
			);
		} else {
			do_action(
				'sublium_wcs_send_notification',
				array( 'subscriptionrenewed', 'subscriptionrenewalcomplete' ),
				array(
					'subscription' => $subscription,
					'order'        => $order,
				)
			);
		}

		// check to log for scheduler call
		if ( SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'] === $user_type ) {
			// Log success
			SubscriptionHelper::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['COMPLETED'],
					'object_id'   => $order->get_id(),
					'user_type'   => $user_type,
					'data'        => array(
						'oid'    => $order->get_id(),
						'amount' => $order->get_total(),
					),
				),
				// translators: %s: renewal order ID.
				sprintf( __( 'Renewal successful. Order #%s has been created.', 'sublium-subscriptions-for-woocommerce' ), $order->get_id() )
			);
		}
	}

	/**
	 * Handle failed renewal
	 *
	 * Manages retry scheduling and notifications for failed payments
	 *
	 * @param Subscription $subscription The subscription object
	 * @param \WC_Order    $order The failed order
	 *
	 * @return void
	 * @since 1.0.0
	 * @access private
	 */
	private function handle_failed_renewal( $subscription, $order ) {
		$return = false;
		if ( class_exists( '\Sublium_WCS_Pro\Includes\Controller\RetryPayment' ) ) {
			$retry_ins = new \Sublium_WCS_Pro\Includes\Controller\RetryPayment( $subscription );
			$return    = $retry_ins->check_for_retry( $order );
		}

		if ( $return ) {
			return;
		}
		// else mark it failed
		$order->update_status( 'failed', __( 'Payment failed after retries. Subscription cancelled.', 'sublium-subscriptions-for-woocommerce' ) );
		$subscription->set_status( Subscription::STATUSES['UNPAID'] );
		$subscription->save();

		do_action( 'sublium_wcs_subscription_renewal_payment_failed', $subscription, $order );
		do_action(
			'sublium_wcs_send_notification',
			array( 'renewalpaymentfailed', 'renewalpaymentfailedadmin' ),
			array(
				'subscription' => $subscription,
				'order'        => $order,
			)
		);

		SubscriptionHelper::create_activity(
			$subscription->get_id(),
			array(
				'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL'],
				'action'      => SubscriptionHelper::ACTIVITY_ACTION['FAILED'],
				'object_id'   => $order->get_id(),
				'user_type'   => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
			),
			// translators: %d: renewal order number.
			sprintf( __( 'Payment failed for order #%d.', 'sublium-subscriptions-for-woocommerce' ), $order->get_order_number() )
		);
	}

	/**
	 * Handle subscription actions
	 *
	 * Processes various subscription modifications and actions
	 *
	 * @param Subscription $subscription The subscription ID
	 * @param string       $action The action to perform
	 * @param array        $posted Posted data for the action
	 *
	 * @return array Action result
	 * @since 1.0.0
	 */
	public function handle_subscription_action( $subscription, $action, $posted ) {
		$modifier = new SubscriptionModifier( $subscription );

		if ( ! $subscription->exists ) {
			return array(
				'message' => __( 'Subscription does not exist.', 'sublium-subscriptions-for-woocommerce' ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				'status'  => false,
			);
		}
		if ( $subscription->get_user_id() !== get_current_user_id() ) {
			return array(
				'message' => __( 'You do not have permission to modify this subscription.', 'sublium-subscriptions-for-woocommerce' ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				'status'  => false,
			);
		}

		// Get gateway instance to check capabilities.
		$gateway          = $subscription->get_gateway_instance();
		$is_admin_context = is_admin() && current_user_can( 'manage_woocommerce' );

		// Block unsupported actions using gateway can_* methods.
		// PayPal limitations: no proration, no item modifications, no early renewal, etc.
		$action_to_method_map = array(
			'order_now'           => array( 'support_early_renewal', __( 'Early renew', 'sublium-subscriptions-for-woocommerce' ) ),
			'skip_payment'        => array( 'can_skip_payment', __( 'Skip payment', 'sublium-subscriptions-for-woocommerce' ) ),
			'restart'             => array( 'support_early_renewal', __( 'Cancel & resubscribe', 'sublium-subscriptions-for-woocommerce' ) ),
			'add_fee'             => array( 'can_add_fee', __( 'Add fee', 'sublium-subscriptions-for-woocommerce' ) ),
			'payoff_installments' => array( 'support_downgrade_upgrade', __( 'Payoff installments', 'sublium-subscriptions-for-woocommerce' ) ),
			'reschedule'          => array( 'can_reschedule_payment', __( 'Reschedule billing date', 'sublium-subscriptions-for-woocommerce' ) ),
		);

		if ( isset( $action_to_method_map[ $action ] ) && $gateway instanceof \Sublium_WCS\Includes\Abstracts\Payment_Gateway ) {
			list( $method_name, $action_name ) = $action_to_method_map[ $action ];
			if ( method_exists( $gateway, $method_name ) && ! $gateway->$method_name( $subscription ) ) {
				SubscriptionHelper::block_paypal_unsupported( $action_name, $is_admin_context );
				return array(
					'message' => sprintf(
						/* translators: %s: Action name */
						__( 'This action (%s) is not supported for this subscription.', 'sublium-subscriptions-for-woocommerce' ),
						esc_html( $action_name )
					),
					'status'  => false,
				);
			}
		}

		switch ( $action ) {
			case 'update_subscription_address':
				return $this->handle_update_address( $modifier, $posted );

			case 'update_frequency':
				// Frequency change is allowed but may require PayPal revision for PayPal Subscription Mode.
				if ( $gateway instanceof \Sublium_WCS\Includes\Abstracts\Payment_Gateway && $gateway->can_update_frequency( $subscription ) ) {
					if ( ! $is_admin_context && SubscriptionHelper::is_paypal_subscription( $subscription ) ) {
						wc_add_notice( __( 'Note: Frequency changes for PayPal-managed subscriptions may require PayPal revision. Please contact support if the change does not take effect.', 'sublium-subscriptions-for-woocommerce' ), 'notice' );
					}
				}
				return $this->handle_update_frequency( $modifier, $subscription, $posted );

			case 'reschedule':
				return $this->handle_reschedule( $modifier, $subscription, $posted );

			case 'update_shipping_method':
				return $this->handle_update_shipping_method( $modifier, $subscription, $posted );

			case 'add_fee':
				return $this->handle_add_fee( $modifier, $subscription, $posted );

			case 'pause':
				return $this->handle_pause( $subscription );

			case 'resume':
				// Check if gateway supports resuming this subscription.
				if ( $gateway instanceof \Sublium_WCS\Includes\Abstracts\Payment_Gateway && ! $gateway->can_resume( $subscription ) ) {
					SubscriptionHelper::block_paypal_unsupported( __( 'Resume subscription', 'sublium-subscriptions-for-woocommerce' ), $is_admin_context );
					return array(
						'message' => __( 'Resuming this subscription is not supported. Please create a new subscription.', 'sublium-subscriptions-for-woocommerce' ),
						'status'  => false,
					);
				}
				return $this->handle_resume( $subscription );

			case 'cancel':
				return $this->handle_cancel( $subscription );

			case 'order_now':
				return $this->handle_order_now( $subscription );

			case 'skip_payment':
				return $this->handle_skip_payment( $subscription );

			case 'restart':
				return $this->process_resubscribe_now( $subscription );

			case 'payoff_installments':
				return $this->handle_payoff_installments( $subscription );

			case 'get_subscriptions_transactions':
				return $this->get_subscriptions_transactions( $subscription, $posted );

			default:
				$response = apply_filters(
					'sublium_wcs_handle_custom_subscription_action',
					array(
						'message' => __( 'Invalid action specified.', 'sublium-subscriptions-for-woocommerce' ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
					'status'      => false,
					),
					$action,
					$subscription,
					$posted
				);
				return $response;
		}
	}

	/**
	 * Handle billing address update
	 *
	 * Updates the billing address details for a subscription
	 *
	 * @param SubscriptionModifier $modifier The subscription modifier object
	 * @param array                $posted The posted address data
	 *
	 * @return array Result with status and message
	 * @since 1.0.0
	 * @access private
	 */
	private function handle_update_billing( $modifier, $posted ) {
		if ( ! Data::allow_update_address() ) {
			throw new \Exception( __( 'Unable to update address for subscription', 'sublium-subscriptions-for-woocommerce' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		$address_data = $this->validate_address_data( $posted, 'billing' );
		if ( is_wp_error( $address_data ) ) {
			return array(
				'message' => $address_data->get_error_message(),
				'status'  => false,
			);
		}

		$result  = $modifier->update_billing_address( $address_data, SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'] );
		$message = $result ? __( 'Billing address updated.', 'sublium-subscriptions-for-woocommerce' ) : __( 'Failed to update billing.', 'sublium-subscriptions-for-woocommerce' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped

		return array(
			'message' => $message,
			'status'  => $result,
		);
	}

	/**
	 * Handle shipping address update
	 *
	 * Updates the shipping address details for a subscription
	 *
	 * @param SubscriptionModifier $modifier The subscription modifier object
	 * @param array                $posted The posted address data
	 *
	 * @return array Result with status and message
	 * @since 1.0.0
	 * @access private
	 */
	private function handle_update_shipping( $modifier, $posted ) {
		if ( ! Data::allow_update_address() ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			throw new \Exception( __( 'Unable to update address for subscription', 'sublium-subscriptions-for-woocommerce' ) );
		}
		$address_data = $this->validate_address_data( $posted, 'shipping' );
		if ( is_wp_error( $address_data ) ) {
			return array(
				'message' => $address_data->get_error_message(),
				'status'  => false,
			);
		}

		$result  = $modifier->update_shipping_address( $address_data, SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'] );
		$message = $result ? __( 'Shipping address updated.', 'sublium-subscriptions-for-woocommerce' ) : __( 'Failed to update shipping.', 'sublium-subscriptions-for-woocommerce' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped

		return array(
			'message' => $message,
			'status'  => $result,
		);
	}

	/**
	 * Handle address update (billing or shipping)
	 *
	 * Updates the address details for a subscription
	 *
	 * @param SubscriptionModifier $modifier The subscription modifier object
	 * @param array                $posted The posted address data
	 * @param string               $type 'billing' or 'shipping'
	 *
	 * @return array Result with status and message
	 * @since 1.0.0
	 * @access private
	 */
	private function handle_update_address( $modifier, $posted, $type = 'billing' ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable

		if ( ! Data::allow_update_address() ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			throw new \Exception( __( 'Unable to update address for subscription', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$billing_address     = array();
		$shipping_address    = array();
		$has_billing_fields  = false;
		$has_shipping_fields = false;

		// Get serialized address data using filter_input (get raw value first, don't sanitize JSON)
		$address_data_raw = filter_input( INPUT_POST, 'address_data', FILTER_DEFAULT );

		if ( ! empty( $address_data_raw ) ) {
			// Decode JSON data (don't sanitize before decode as it breaks JSON structure)
			$address_data = json_decode( $address_data_raw, true );

			// Check for JSON decode errors
			if ( json_last_error() !== JSON_ERROR_NONE ) {
				// Try with wp_unslash if decode failed
				$address_data = json_decode( wp_unslash( $address_data_raw ), true );
			}

			if ( is_array( $address_data ) && ! empty( $address_data ) ) {
				foreach ( $address_data as $key => $value ) {
					// Sanitize individual values after decoding
					$value = sanitize_text_field( $value );

					if ( false !== strpos( $key, 'shipping_' ) ) {
						$has_shipping_fields      = true;
						$key                      = str_replace( 'shipping_', '', $key );
						$shipping_address[ $key ] = $value;
						continue;
					}
					if ( false !== strpos( $key, 'billing_' ) ) {
						$has_billing_fields      = true;
						$key                     = str_replace( 'billing_', '', $key );
						$billing_address[ $key ] = $value;
						continue;
					}
				}
			}
		} else {
			// Fallback to original method if address_data is not provided
			foreach ( $posted as $key => $value ) {
				if ( false !== strpos( $key, 'shipping_' ) ) {
					$has_shipping_fields      = true;
					$key                      = str_replace( 'shipping_', '', $key );
					$shipping_address[ $key ] = sanitize_text_field( $value );
					continue;
				}
				if ( false !== strpos( $key, 'billing_' ) ) {
					$has_billing_fields      = true;
					$key                     = str_replace( 'billing_', '', $key );
					$billing_address[ $key ] = sanitize_text_field( $value );
					continue;
				}
			}
		}

		// Validate billing address data before updating (always validate if billing fields are present)
		if ( $has_billing_fields ) {
			$validated_billing = $this->validate_address_data( $billing_address, 'billing' );
			if ( is_wp_error( $validated_billing ) ) {
				return array(
					'message' => $validated_billing->get_error_message(),
					'status'  => false,
				);
			}
			$billing_address = $validated_billing;
		}

		// Validate shipping address data before updating (always validate if shipping fields are present)
		if ( $has_shipping_fields ) {
			$validated_shipping = $this->validate_address_data( $shipping_address, 'shipping' );
			if ( is_wp_error( $validated_shipping ) ) {
				return array(
					'message' => $validated_shipping->get_error_message(),
					'status'  => false,
				);
			}
			$shipping_address = $validated_shipping;
		}

		// Only update addresses if they have data
		if ( ! empty( $billing_address ) ) {
			$modifier->update_billing_address( $billing_address, SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'] );
		}
		if ( ! empty( $shipping_address ) ) {
			$modifier->update_shipping_address( $shipping_address, SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'] );
		}

		$message = __( 'Address updated.', 'sublium-subscriptions-for-woocommerce' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped

		return array(
			'message' => $message,
			'status'  => true,
		);
	}

	/**
	 * Handle adding an item to subscription
	 *
	 * Adds a new product to an existing subscription
	 *
	 * @param SubscriptionModifier $modifier The subscription modifier object
	 * @param Subscription         $subscription The subscription object
	 * @param array                $posted The posted item data
	 *
	 * @return array Result with status, message and updated total
	 * @since 1.0.0
	 * @access private
	 */
	private function handle_add_item( $modifier, $subscription, $posted ) {
		if ( ! SubscriptionHelper::customer_can_add_products( $subscription->get_plan_type() ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			throw new \Exception( __( 'Unable to add item from subscription', 'sublium-subscriptions-for-woocommerce' ) );
		}
		if ( empty( $posted['product_id'] ) ) {
			return array(
				'message' => __( 'Product ID is required.', 'sublium-subscriptions-for-woocommerce' ),
				'status'  => false,
			); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		$item_data = array(
			'product_id'   => absint( $posted['product_id'] ),
			'quantity'     => isset( $posted['quantity'] ) ? absint( $posted['quantity'] ) : 1,
			'variation_id' => isset( $posted['variation_id'] ) ? absint( $posted['variation_id'] ) : 0,
		);

		$result  = $modifier->add_item( $item_data, SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'] );
		$message = $result ? __( 'Item added successfully.', 'sublium-subscriptions-for-woocommerce' ) : __( 'Failed to add item.', 'sublium-subscriptions-for-woocommerce' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped

		return array(
			'message'   => $message,
			'status'    => $result,
			'new_total' => $subscription->get_formatted_order_total(),
		);
	}

	/**
	 * Handle deleting an item from subscription
	 *
	 * Removes a product from an existing subscription
	 *
	 * @param SubscriptionModifier $modifier The subscription modifier object
	 * @param Subscription         $subscription The subscription object
	 * @param array                $posted The posted item data with item ID
	 *
	 * @return array Result with status, message and updated total
	 * @since 1.0.0
	 * @access private
	 */
	private function handle_delete_item( $modifier, $subscription, $posted ) {
		if ( ! SubscriptionHelper::customer_can_add_products( $subscription->get_plan_type() ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			throw new \Exception( __( 'Unable to delete item from subscription', 'sublium-subscriptions-for-woocommerce' ) );
		}
		if ( empty( $posted['item_id'] ) ) {
			return array(
				'message' => __( 'Item ID is required.', 'sublium-subscriptions-for-woocommerce' ),
				'status'  => false,
			); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		$result  = $modifier->delete_item( absint( $posted['item_id'] ), SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'] );
		$message = $result ? __( 'Item removed.', 'sublium-subscriptions-for-woocommerce' ) : __( 'Failed to remove item.', 'sublium-subscriptions-for-woocommerce' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped

		return array(
			'message'   => $message,
			'status'    => $result,
			'new_total' => $subscription->get_formatted_order_total(),
		);
	}

	/**
	 * Handle updating subscription frequency
	 *
	 * Changes the billing frequency for a subscription
	 *
	 * @param SubscriptionModifier $modifier The subscription modifier object
	 * @param Subscription         $subscription The subscription object
	 * @param array                $posted The posted frequency data
	 *
	 * @return array Result with status, message and next payment date
	 * @since 1.0.0
	 * @access private
	 */
	private function handle_update_frequency( $modifier, $subscription, $posted ) {

		if ( empty( $posted['frequency'] ) ) {
			return array(
				'message' => __( 'Frequency is required.', 'sublium-subscriptions-for-woocommerce' ),
				'status'  => false,
			); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		$result = $modifier->update_frequency( absint( $posted['frequency'] ), isset( $posted['interval'] ) ? absint( $posted['interval'] ) : null, SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'] );

		$message = $result ? __( 'Frequency updated.', 'sublium-subscriptions-for-woocommerce' ) : __( 'Failed to update frequency.', 'sublium-subscriptions-for-woocommerce' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped

		return array(
			'message'           => $message,
			'status'            => $result,
			'next_payment_date' => $subscription->get_next_payment_date(),
		);
	}

	/**
	 * Handle rescheduling subscription payment
	 *
	 * Changes the next payment date for a subscription
	 *
	 * @param SubscriptionModifier $modifier The subscription modifier object
	 * @param Subscription         $subscription The subscription object
	 * @param array                $posted The posted date data
	 *
	 * @return array Result with status, message and next payment date
	 * @since 1.0.0
	 * @access private
	 */
	private function handle_reschedule( $modifier, $subscription, $posted ) {

		if ( empty( $posted['next_payment_date'] ) ) {
			return array(
				'message' => __( 'Next payment date is required.', 'sublium-subscriptions-for-woocommerce' ),
				'status'  => false,
			); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		$result = $modifier->reschedule_payment( $posted['next_payment_date'], SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'] );

		$message = $result ? __( 'Payment rescheduled.', 'sublium-subscriptions-for-woocommerce' ) : __( 'Failed to reschedule payment.', 'sublium-subscriptions-for-woocommerce' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped

		return array(
			'message'           => $message,
			'status'            => $result,
			'next_payment_date' => $subscription->get_next_payment_date(),
		);
	}


	/**
	 * Handle updating shipping method
	 *
	 * Changes the shipping method for a subscription
	 *
	 * @param SubscriptionModifier $modifier The subscription modifier object
	 * @param Subscription         $subscription The subscription object
	 * @param array                $posted The posted shipping method data
	 *
	 * @return array Result with status, message and updated total
	 * @since 1.0.0
	 * @access private
	 */
	private function handle_update_shipping_method( $modifier, $subscription, $posted ) {
		if ( empty( $posted['method_id'] ) ) {
			return array(
				'message' => __( 'Shipping method details are required.', 'sublium-subscriptions-for-woocommerce' ),
				'status'  => false,
			);
		}

		$result  = $modifier->update_shipping( $posted, SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'] );
		$message = $result ? __( 'Shipping method updated.', 'sublium-subscriptions-for-woocommerce' ) : __( 'Failed to update shipping method.', 'sublium-subscriptions-for-woocommerce' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped

		return array(
			'message'   => $message,
			'status'    => $result,
			'new_total' => $subscription->get_formatted_order_total(),
		);
	}

	/**
	 * Handle adding a fee to subscription
	 *
	 * Adds a new fee to an existing subscription
	 *
	 * @param SubscriptionModifier $modifier The subscription modifier object
	 * @param Subscription         $subscription The subscription object
	 * @param array                $posted The posted fee data
	 *
	 * @return array Result with status, message and updated total
	 * @since 1.0.0
	 * @access private
	 */
	private function handle_add_fee( $modifier, $subscription, $posted ) {
		if ( empty( $posted['fee'] ) ) {
			return array(
				'message' => __( 'Fee Name Required.', 'sublium-subscriptions-for-woocommerce' ),
				'status'  => false,
			); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		$result  = $modifier->add_fee( $posted, SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'] );
		$message = $result ? __( 'Fee added successfully.', 'sublium-subscriptions-for-woocommerce' ) : __( 'Failed to Add Fee.', 'sublium-subscriptions-for-woocommerce' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped

		return array(
			'message'   => $message,
			'status'    => $result,
			'new_total' => $subscription->get_formatted_order_total(),
		);
	}

	/**
	 * Handle pausing a subscription
	 *
	 * Temporarily stops the subscription billing cycle
	 *
	 * @param Subscription $subscription The subscription object
	 *
	 * @return array Result with status and message
	 * @throws \Exception When pause is not allowed
	 * @since 1.0.0
	 * @access private
	 */
	private function handle_pause( $subscription ) {
		if ( ! SubscriptionHelper::customer_can_pause_subscriptions( $subscription->get_plan_type() ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			throw new \Exception( __( 'Unable to pause subscription', 'sublium-subscriptions-for-woocommerce' ) );
		}
		$result  = $subscription->pause( SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'] );
		$message = $result ? __( 'Subscription paused.', 'sublium-subscriptions-for-woocommerce' ) : __( 'Failed to pause subscription.', 'sublium-subscriptions-for-woocommerce' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped

		return array(
			'message' => $message,
			'status'  => $result,
		);
	}

	/**
	 * Handle resuming a paused subscription
	 *
	 * Restarts the subscription billing cycle
	 *
	 * @param Subscription $subscription The subscription object
	 *
	 * @return array Result with status and message
	 * @throws \Exception When resume is not allowed
	 * @since 1.0.0
	 * @access private
	 */
	private function handle_resume( $subscription ) {
		if ( ! SubscriptionHelper::customer_can_pause_subscriptions( $subscription->get_plan_type() ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			throw new \Exception( __( 'Unable to Resume subscription', 'sublium-subscriptions-for-woocommerce' ) );
		}
		$result  = $subscription->resume( SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'] );
		$message = $result ? __( 'Subscription resumed.', 'sublium-subscriptions-for-woocommerce' ) : __( 'Failed to resume subscription.', 'sublium-subscriptions-for-woocommerce' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped

		return array(
			'message' => $message,
			'status'  => $result,
		);
	}

	/**
	 * Handle cancelling a subscription
	 *
	 * Permanently stops the subscription
	 *
	 * @param Subscription $subscription The subscription object
	 *
	 * @return array Result with status and message
	 * @throws \Exception When cancellation is not allowed or outside cancellation window
	 * @since 1.0.0
	 * @access private
	 */
	private function handle_cancel( $subscription ) {
		if ( ! SubscriptionHelper::customer_can_cancel_subscriptions( $subscription->get_plan_type() ) ) {
			if ( 1 === $subscription->get_plan_type() || 2 === $subscription->get_plan_type() ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				throw new \Exception( __( 'Unable to cancel subscription.', 'sublium-subscriptions-for-woocommerce' ) );
			}
			if ( 3 === $subscription->get_plan_type() ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				throw new \Exception( __( 'Unable to cancel installment.', 'sublium-subscriptions-for-woocommerce' ) );
			}
		}

		// Check Cancel Limit
		$cancel_limit = Data::get_cancel_limit();
		if ( false !== $cancel_limit && $cancel_limit > 0 && intval( $subscription->get_plan_type() ) === 1 ) { // cancel limit only for subscribe & save
			$current_date     = Dates::get_current_system_obj(); // Current system date
			$renewal_date_obj = Dates::convert_to_date_obj( $subscription->get_next_payment_date_only() ); // Renewal date

			$date_remaining = $renewal_date_obj->diff( $current_date )->days;

			if ( $date_remaining < $cancel_limit ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				throw new \Exception( __( 'Unable to cancel the subscription. The cancellation period has expired.', 'sublium-subscriptions-for-woocommerce' ) );
			}
		}

		$result  = $subscription->cancel( SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'] );
		$message = $result ? __( 'Subscription cancelled.', 'sublium-subscriptions-for-woocommerce' ) : __( 'Failed to cancel subscription.', 'sublium-subscriptions-for-woocommerce' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped

		return array(
			'message' => $message,
			'status'  => $result,
		);
	}

	/**
	 * Handle processing an immediate renewal order
	 *
	 * Triggers an immediate payment cycle for a subscription
	 *
	 * @param Subscription $subscription The subscription object
	 *
	 * @return array Result with status and message
	 * @since 1.0.0
	 * @access private
	 */
	private function handle_order_now( $subscription ) {
		try {
			return $this->process_order_now( $subscription, SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'] );
		} catch ( \Exception $e ) {
			Logger::log( $e->getMessage(), 'error' );

			return array(
				'message' => $e->getMessage(),
				'status'  => false,
			);
		}
	}
	/**
	 * Handle processing an immediate renewal order
	 *
	 * Triggers an immediate payment cycle for a subscription
	 *
	 * @param Subscription $subscription The subscription object
	 *
	 * @return array Result with status and message
	 * @since 1.0.0
	 * @access private
	 */
	public function process_renew_now( $subscription, $calculate_next_payment_date = false ) {
		try {
			if ( is_super_admin() ) {
				return $this->process_order_now( $subscription, SubscriptionHelper::ACTIVITY_USER_TYPES['ADMIN'], $calculate_next_payment_date );
			}
			throw new \Exception( __( 'You do not have permission to renew this subscription.', 'sublium-subscriptions-for-woocommerce' ) );

		} catch ( \Exception $e ) {
			Logger::log( $e->getMessage(), 'error' );

			return array(
				'message' => $e->getMessage(),
				'status'  => false,
			);
		}
	}

	/**
	 * Handle skipping next payment
	 *
	 * Skips the upcoming billing cycle for a subscription
	 *
	 * @param Subscription $subscription The subscription object
	 *
	 * @return array Result with status and message
	 * @throws \Exception When skipping is not allowed or outside skip window
	 * @since 1.0.0
	 * @access private
	 */
	private function handle_skip_payment( $subscription ) {
		if ( ! SubscriptionHelper::customer_can_skip_next( $subscription->get_plan_type() ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			throw new \Exception( __( 'Unable to skip payment.', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Check Skip Limit
		$skip_limit = Data::get_skip_limit();
		if ( false !== $skip_limit && $skip_limit > 0 && intval( $subscription->get_plan_type() ) === 1 ) {// skip limit only for subscribe and save
			$current_date     = Dates::get_current_system_obj(); // Current system date
			$renewal_date_obj = Dates::convert_to_date_obj( $subscription->get_next_payment_date() ); // Renewal date

			/**
			 * Skip Payment date not exeed to subscrption end date
			 */
			$end_date = $subscription->get_end_date();

			if ( ! empty( $end_date ) ) {
				$subscription_end_date = Dates::convert_to_date_obj( $end_date );
				if ( $current_date->getTimestamp() > $subscription_end_date->getTimestamp() ) {
					throw new \Exception( __( 'Unable to skip payment. skip date exeed to subscription end date.', 'sublium-subscriptions-for-woocommerce' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				}
			}

			$date_remaining = $renewal_date_obj->diff( $current_date )->days;

			if ( $date_remaining < $skip_limit ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				throw new \Exception( __( 'Unable to skip payment. The skip payment period has expired.', 'sublium-subscriptions-for-woocommerce' ) );
			}
		}

		$result  = $subscription->skip_payment( SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'] );
		$message = $result ? __( 'Payment skipped successfully.', 'sublium-subscriptions-for-woocommerce' ) : __( 'Failed to skip payment.', 'sublium-subscriptions-for-woocommerce' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped

		$response = array(
			'message' => $message,
			'status'  => $result,
		);
		if ( $result ) {
			$response['next_payment_date'] = $subscription->get_next_payment_date();
		}

		return $response;
	}

	/**
	 * Handle paying off remaining installments
	 *
	 * Processes a single payment for all remaining installments
	 *
	 * @param Subscription $subscription The subscription object
	 *
	 * @return array Result with status and message
	 * @throws \Exception When payoff is not allowed
	 * @since 1.0.0
	 * @access private
	 */
	private function handle_payoff_installments( $subscription ) {
		if ( ! SubscriptionHelper::customer_can_order_now( $subscription->get_plan_type() ) ) {
			if ( 3 === $subscription->get_plan_type() ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				throw new \Exception( __( 'Unable to processing payoff installments.', 'sublium-subscriptions-for-woocommerce' ) );
			}
		}
		$billing_length      = $subscription->get_meta( 'billing_length' );
		$successful_payments = absint( $subscription->get_successful_payment_count() );
		$remaining_payments  = (int) ( $billing_length ) - ( $successful_payments > 1 ? $successful_payments : 1 );

		if ( $remaining_payments <= 0 ) {
			return array(
				'message' => __( 'No remaining installments to pay off.', 'sublium-subscriptions-for-woocommerce' ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				'status'  => false,
			);
		}
		WC()->payment_gateways()->get_available_payment_gateways();
		try {
			$order           = $this->create_payoff_order( $subscription, $remaining_payments );
			$payment_success = $this->process_payoff_payment( $subscription, $order );
			$default_status  = Subscription::get_default_status();
			if ( $payment_success ) {
				$subscription->set( '_sublium_wcs_subscription_payoff', 'yes' );
				$subscription->set( 'successful_payments', $billing_length );
				$subscription->set_renewal_orders( $order->get_id() );
				$subscription->save();

				return array(
					// translators: %d: number of remaining installments.
					'message'        => sprintf( __( 'Subscription paid off successfully. Processed payment for remaining %d installments.', 'sublium-subscriptions-for-woocommerce' ), $remaining_payments ),
					'status'         => true,
					'view_order_url' => $order->get_view_order_url(),
				);
			}
			$subscription->set( '_sublium_wcs_subscription_payoff', 'no' );
			$subscription->update_status( Subscription::STATUSES['ACTIVE'] );
			$subscription->save();
			return array(
				'message'       => __( 'Payment processing failed.', 'sublium-subscriptions-for-woocommerce' ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				'response_data' => array(
					'order_id'     => $order->get_id(),
					'redirect_url' => $order->get_checkout_payment_url(),
				),
				'status'        => false,
			);
		} catch ( \Exception $e ) {
			return array(
				'message' => $e->getMessage(),
				'status'  => false,
			);
		}
	}

	/**
	 * Get subscription transaction history
	 *
	 * Retrieves and formats transaction history for a subscription
	 *
	 * @param Subscription $subscription The subscription object
	 * @param array        $posted The pagination parameters
	 *
	 * @return array Result with transaction HTML and pagination
	 * @since 1.0.0
	 * @access private
	 */
	private function get_subscriptions_transactions( $subscription, $posted ) {
		try {
			$per_page     = filter_input( INPUT_POST, 'per_page', FILTER_SANITIZE_NUMBER_INT ) ?: 3;
			$current_page = filter_input( INPUT_POST, 'current_page', FILTER_SANITIZE_NUMBER_INT ) ?: 1;
			$total_orders = filter_input( INPUT_POST, 'total_orders', FILTER_SANITIZE_NUMBER_INT ) ?: 0;
			$total_pages  = ceil( $total_orders / $per_page );

			if ( $total_pages === 1 ) {
				$current_page = 1;
			}
			$orders = SubscriptionHelper::get_subscription_orders(
				$subscription,
				array(
					'status' => array(),
					'limit'  => $per_page,
					'page'   => $current_page,
					'single' => false,
				)
			);
			ob_start();
			\Sublium_WCS\Includes\Helpers\Template::get( 'myaccount/modal/transaction-items', array( 'orders' => $orders ) );
			$orders = ob_get_clean();
			// Always generate pagination HTML to allow per-page selection
			ob_start();
			\Sublium_WCS\Includes\Helpers\Template::get(
				'myaccount/modal/transaction-paginations',
				array(
					'total_pages'  => $total_pages,
					'subscription' => $subscription,
					'current_page' => $current_page,
					'total_orders' => $total_orders,
					'per_page'     => $per_page,
				)
			);
			$paginations = ob_get_clean();

			return array(
				'message'     => '',
				'order_html'  => $orders,
				'paginations' => $paginations,
				'status'      => true,
			);
		} catch ( \Exception $e ) {
			return array(
				'message' => $e->getMessage(),
				'status'  => false,
			);
		}
	}


	/**
	 * Process renewal order now
	 *
	 * Creates and processes an immediate renewal order
	 *
	 * @param Subscription $subscription The subscription object
	 * @param int          $user_type The user type
	 *
	 * @return array Result with status and order details
	 * @since 1.0.0
	 */
	public function process_order_now( $subscription, $user_type = 1, $calculate_next_payment_date = false ) {
		try {
			if ( class_exists( 'WFOCU_Core' ) && ! is_null( WFOCU_Core()->public ) ) {
				remove_action( 'woocommerce_pre_payment_complete', array( WFOCU_Core()->public, 'maybe_setup_upsell' ), 99 );
			}
			if ( ! SubscriptionHelper::customer_can_order_now( $subscription->get_plan_type(), $user_type ) ) {
				if ( 1 === $subscription->get_plan_type() ) {
					// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
					throw new \Exception( __( 'Unable to processing order now.', 'sublium-subscriptions-for-woocommerce' ) );
				}
				if ( 2 === $subscription->get_plan_type() ) {
					// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
					throw new \Exception( __( 'Unable to processing early renew now.', 'sublium-subscriptions-for-woocommerce' ) );
				}
			}
			if ( ! $subscription->exists || ! $this->is_valid_for_processing_order_now( $subscription, $user_type ) ) {
				throw new \Exception( __( 'Something went wrong.', 'sublium-subscriptions-for-woocommerce' ) );
			}
			// Create renewal order
			$renewal_order = $this->create_renewal_order( $subscription, $user_type );
			if ( ! $renewal_order ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				throw new \Exception( __( 'Failed to create renewal order.', 'sublium-subscriptions-for-woocommerce' ) );
			}
			// Nonce verification is handled by myaccount AJAX handler
			$subscription_action = filter_input( INPUT_POST, 'subscription_action', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
			if ( ( wp_doing_ajax() && 'order_now' === $subscription_action ) || $calculate_next_payment_date ) {
				$renewal_order->update_meta_data( '_sublium_wcs_force_calculate_next_payment', 'yes' );
			}
			// Process payment
			$success = $this->process_renewal_payment( $subscription, $renewal_order, $user_type );

			$status = false;
			if ( empty( $success ) || $success['result'] !== 'success' ) {
				if ( ! Dates::is_future_date( $subscription->get_next_payment_date_utc(), true ) ) {
					$this->handle_failed_renewal( $subscription, $renewal_order );
				} else {
					$renewal_order->update_status( 'failed', __( 'Payment failed. Subscription not changed as next payment date is in the future.', 'sublium-subscriptions-for-woocommerce' ) );
				}
				$message = __( 'Order failed.', 'sublium-subscriptions-for-woocommerce' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			} else {
				$message = __( 'Order processed successfully.', 'sublium-subscriptions-for-woocommerce' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				$status  = true;
			}

			$renewal_order->update_meta_data( '_sublium_wcs_order_now', $subscription->get_plan_type() );
			$renewal_order->save();

			SubscriptionHelper::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['MANUALLY_ORDERED'],
					'object_id'   => $renewal_order->get_id(),
					'user_type'   => $user_type,
				),
				// translators: %s: renewal order ID.
				sprintf( __( 'Manual order processed successfully. Order #%s', 'sublium-subscriptions-for-woocommerce' ), $renewal_order->get_id() )
			);

			return array(
				'message'       => $message,
				'result'        => $status,
				'response_data' => array(
					'order_id'          => $renewal_order->get_id(),
					'next_payment_date' => $subscription->get_next_payment_date(),
					'redirect_url'      => $renewal_order->get_checkout_payment_url(),
				),
			);
		} catch ( \Error | \Exception $e ) {
			SubscriptionHelper::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['MANUALLY_ORDERED'],
					'status'      => 2,
					'user_type'   => $user_type,
					'data'        => array(
						'error' => $e->getMessage(),
					),
				),
				__( 'Manual order processing failed.', 'sublium-subscriptions-for-woocommerce' ) . ' ' . $e->getMessage()
			);
			Logger::log( $e->getMessage(), 'error' );

			return array(
				'message' => $e->getMessage(),
				'result'  => false,
			);
		}
	}

	/**
	 * Validate address data
	 *
	 * Validates required fields for billing or shipping addresses
	 *
	 * @param array  $data The address data to validate
	 * @param string $type The address type (billing or shipping)
	 *
	 * @return array|\WP_Error Validated address data or error
	 * @since 1.0.0
	 * @access private
	 */
	private function validate_address_data( $data, $type = 'billing' ) {
		$required_fields = array(
			'first_name' => 'First name',
			'last_name'  => 'Last name',
			'address_1'  => 'Address',
			'city'       => 'City',
			'country'    => 'Country',
		);

		// Add email and phone requirement for billing
		if ( $type === 'billing' ) {
			$required_fields['email'] = 'Email';
			$required_fields['phone'] = 'Phone';
		}

		$address_data = array();

		// Validate required fields
		foreach ( $required_fields as $field => $label ) {
			if ( empty( $data[ $field ] ) ) {
				// translators: %s: field label.
				return new \WP_Error( 'missing_field', sprintf( __( '%s is required.', 'sublium-subscriptions-for-woocommerce' ), $label ) );
			}
			$address_data[ $field ] = sanitize_text_field( $data[ $field ] );
		}

		// Add optional fields
		$optional_fields = array( 'company', 'address_2', 'state', 'postcode' );
		foreach ( $optional_fields as $field ) {
			if ( isset( $data[ $field ] ) ) {
				$address_data[ $field ] = sanitize_text_field( $data[ $field ] );
			}
		}

		// Validate email for billing
		if ( $type === 'billing' && ! is_email( $address_data['email'] ) ) {
			return new \WP_Error( 'invalid_email', __( 'Invalid email address.', 'sublium-subscriptions-for-woocommerce' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		return $address_data;
	}


	/**
	 * Validate if subscription is valid for processing
	 *
	 * Checks various conditions to determine if a subscription can be processed
	 *
	 * @param Subscription $subscription The subscription object
	 * @param int          $user_type The user type
	 *
	 * @return bool Whether the subscription is valid for processing
	 * @since 1.0.0
	 * @access private
	 */
	private function is_valid_for_processing_order_now( $subscription, $user_type = 0 ) {

		// Check if subscription exists and is active
		if ( ! $subscription || ! in_array(
			$subscription->get_status(),
			array(
				Subscription::STATUSES['ACTIVE'],
				Subscription::STATUSES['TRIALING'],
				Subscription::STATUSES['OVERDUE'],
			),
			true
		) ) {
			SubscriptionHelper::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['VALIDATION_ERROR'],
					'user_type'   => $user_type,
					'data'        => array(
						'error' => __( 'Subscription not active.', 'sublium-subscriptions-for-woocommerce' ),
					),
				),
				// translators: %s: subscription status.
				sprintf( __( 'Subscription not active. Current status: %s', 'sublium-subscriptions-for-woocommerce' ), $subscription->get_subscription_status_display() )
			);

			return false;
		}

		// Check next payment date
		$next_payment_date = $subscription->get_next_payment_date_utc();

		if ( empty( $next_payment_date ) ) {
			SubscriptionHelper::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['VALIDATION_ERROR'],
					'user_type'   => $user_type,
					'data'        => array(
						'error' => __( 'No next payment date set', 'sublium-subscriptions-for-woocommerce' ),
					),
				),
				__( 'No next payment date set', 'sublium-subscriptions-for-woocommerce' )
			);
			throw new \Exception( esc_html__( 'No next payment date set', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Check if next payment is due
		$current_time = time();
		// Check end date
		$end_date = $subscription->get_end_date();

		if ( ! empty( $end_date ) ) {
			$end_date_utc  = $subscription->get_end_date_utc_object();
			$end_timestamp = $end_date_utc->getTimestamp();
			if ( $end_timestamp <= $current_time ) {
				$subscription->set_status( Subscription::STATUSES['COMPLETED'] );
				$subscription->save();
				SubscriptionHelper::create_activity(
					$subscription->get_id(),
					array(
						'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
						'action'      => SubscriptionHelper::ACTIVITY_ACTION['COMPLETED'],
						'user_type'   => $user_type,
						'data'        => array(
							'error' => __( 'Subscription has ended', 'sublium-subscriptions-for-woocommerce' ),
						),
					),
					// translators: %s: end date.
					sprintf( __( 'Subscription has ended. End date: %s', 'sublium-subscriptions-for-woocommerce' ), Dates::get_date_to_display( $end_date, true ) )
				);
				// translators: %s: end date.
				throw new \Exception( sprintf( esc_html__( 'Subscription has ended. End date: %s', 'sublium-subscriptions-for-woocommerce' ), esc_html( Dates::get_date_to_display( $end_date, true ) ) ) );

			}
		}

		$expiry_count = $subscription->get_plan()->get_expiry();
		$expiry_count = absint( $expiry_count );
		if ( $expiry_count > 0 ) {
			$all_orders = SubscriptionHelper::get_subscription_orders(
				$subscription,
				array(
					'status' => wc_get_is_paid_statuses(),
					'limit'  => - 1,
					'single' => false,
				)
			);

			if ( ! empty( $all_orders ) && count( $all_orders ) >= $expiry_count ) {
				$subscription->set_status( Subscription::STATUSES['COMPLETED'] );
				$subscription->save();
				throw new \Exception( esc_html__( 'Subscription has reached its maximum number of renewals and cannot be processed further.', 'sublium-subscriptions-for-woocommerce' ) );
			}
		}

		// Check parent order
		$parent_order_id = $subscription->get_parent_order_id();
		if ( $parent_order_id ) {
			$parent_order = wc_get_order( absint( $parent_order_id ) );
			if ( ! $parent_order || ! $parent_order->is_paid() ) {
				SubscriptionHelper::create_activity(
					$subscription->get_id(),
					array(
						'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
						'action'      => SubscriptionHelper::ACTIVITY_ACTION['VALIDATION_ERROR'],
						'user_type'   => $user_type,
						'data'        => array(
							'error' => __( 'Parent order not paid', 'sublium-subscriptions-for-woocommerce' ),
						),
					),
					// translators: %s: parent order ID.
					sprintf( __( 'Parent order #%s not paid', 'sublium-subscriptions-for-woocommerce' ), $parent_order_id )
				);
				// translators: %s: parent order ID.
				throw new \Exception( esc_html( sprintf( __( 'Parent order #%s not paid', 'sublium-subscriptions-for-woocommerce' ), $parent_order_id ) ) );
			}
		}

		return true;
	}

	private function is_valid_for_processing( $subscription, $user_type = 0 ) {
		try {
			// Check if subscription exists and is active
			if ( ! $subscription || ! in_array(
				$subscription->get_status(),
				array(
					Subscription::STATUSES['ACTIVE'],
					Subscription::STATUSES['TRIALING'],
					Subscription::STATUSES['OVERDUE'],
				),
				true
			) ) {
				SubscriptionHelper::create_activity(
					$subscription->get_id(),
					array(
						'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
						'action'      => SubscriptionHelper::ACTIVITY_ACTION['VALIDATION_ERROR'],
						'user_type'   => $user_type,
						'data'        => array(
							'error' => __( 'Subscription not active.', 'sublium-subscriptions-for-woocommerce' ),
						),
					),
					// translators: %s: subscription status.
					sprintf( __( 'Subscription not active. Current status: %s', 'sublium-subscriptions-for-woocommerce' ), $subscription->get_subscription_status_display() )
				);

				return false;
			}

			// Check next payment date
			$next_payment_date = $subscription->get_next_payment_date_utc();

			if ( empty( $next_payment_date ) ) {
				SubscriptionHelper::create_activity(
					$subscription->get_id(),
					array(
						'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
						'action'      => SubscriptionHelper::ACTIVITY_ACTION['VALIDATION_ERROR'],
						'user_type'   => $user_type,
						'data'        => array(
							'error' => __( 'No next payment date set', 'sublium-subscriptions-for-woocommerce' ),
						),
					),
					__( 'No next payment date set', 'sublium-subscriptions-for-woocommerce' )
				);

				return false;
			}

			// Check if next payment is due
			$current_time           = time();
			$next_payment_timestamp = Dates::date_to_time( $next_payment_date );
			if ( $next_payment_timestamp > $current_time ) {
				SubscriptionHelper::create_activity(
					$subscription->get_id(),
					array(
						'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
						'action'      => SubscriptionHelper::ACTIVITY_ACTION['VALIDATION_ERROR'],
						'user_type'   => $user_type,
						'data'        => array(
							// translators: %s: next payment date.
							'error' => sprintf( __( 'Payment not due yet. Next payment: %s', 'sublium-subscriptions-for-woocommerce' ), Dates::get_date_to_display( $next_payment_date, true ) ),
						),
					),
					// translators: %s: next payment date.
					sprintf( __( 'Payment not due yet. Next payment: %s', 'sublium-subscriptions-for-woocommerce' ), Dates::get_date_to_display( $next_payment_date, true ) )
				);

				return false;
			}

			// Check end date
			$end_date = $subscription->get_end_date();
			if ( ! empty( $end_date ) ) {
				$end_date_utc  = $subscription->get_end_date_utc_object();
				$end_timestamp = $end_date_utc->getTimestamp();
				if ( $end_timestamp <= $current_time ) {
					$subscription->set_status( Subscription::STATUSES['COMPLETED'] );
					$subscription->save();
					SubscriptionHelper::create_activity(
						$subscription->get_id(),
						array(
							'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
							'action'      => SubscriptionHelper::ACTIVITY_ACTION['VALIDATION_ERROR'],
							'user_type'   => $user_type,
							'data'        => array(
								'error' => __( 'Subscription has ended.', 'sublium-subscriptions-for-woocommerce' ),
							),
						),
						// translators: %s: end date.
						sprintf( __( 'Subscription has ended. End date: %s', 'sublium-subscriptions-for-woocommerce' ), Dates::get_date_to_display( $end_date, true ) )
					);

					return false;
				}
			}

			// Check parent order
			$parent_order_id = $subscription->get_parent_order_id();
			if ( $parent_order_id ) {
				$parent_order = wc_get_order( absint( $parent_order_id ) );
				if ( ! $parent_order || ! $parent_order->is_paid() ) {
					SubscriptionHelper::create_activity(
						$subscription->get_id(),
						array(
							'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
							'action'      => SubscriptionHelper::ACTIVITY_ACTION['VALIDATION_ERROR'],
							'user_type'   => $user_type,
							'data'        => array(
								'error' => __( 'Parent order not paid', 'sublium-subscriptions-for-woocommerce' ),
							),
						),
						// translators: %s: parent order ID.
						sprintf( __( 'Parent order #%s not paid', 'sublium-subscriptions-for-woocommerce' ), $parent_order_id )
					);

					return false;
				}
			}

			return true;
		} catch ( \Exception $e ) {
			SubscriptionHelper::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['VALIDATION_ERROR'],
					'user_type'   => $user_type,
					'data'        => array(
						'error' => $e->getMessage(),
					),
				),
				// translators: %s: error message.
				sprintf( __( 'Error validating subscription: %s', 'sublium-subscriptions-for-woocommerce' ), $e->getMessage() )
			);

			return false;
		}
	}


	/**
	 * Creates a payoff order for remaining installments
	 *
	 * Generates a new order that combines all remaining installment payments
	 *
	 * @param Subscription $subscription The subscription object
	 * @param int          $remaining_payments Number of remaining payments
	 *
	 * @return \WC_Order The created payoff order
	 * @throws \Exception When order creation fails
	 * @since 1.0.0
	 * @access private
	 */
	private function create_payoff_order( $subscription, $remaining_payments ) {
		// Create new order
		$order = Utility::wc_create_order(
			$subscription,
			array(
				'created_via'   => 'sublium_subscription_payoff',
				'customer_note' => __( 'Installments Payoff Order', 'sublium-subscriptions-for-woocommerce' ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			)
		);

		// Get subscription items using the subscription method
		// Parameter 1 indicates we want product items only
		$subscription_items = $subscription->get_subscription_items( 1 );

		foreach ( $subscription_items as $item ) {
			$item_data = $item['item_data'];

			if ( ! empty( $item_data['product_id'] ) ) {
				$product = wc_get_product( $item_data['product_id'] );

				if ( $product ) {
					// Calculate the total quantity for remaining payments
					$total_quantity = $item_data['quantity'] * $remaining_payments;

					// Add the product with increased quantity
					$item_id = $order->add_product(
						$product,
						$total_quantity,
						array(
							'subtotal'  => $item_data['subtotal'] * $remaining_payments,
							'total'     => $item_data['total'] * $remaining_payments,
							'variation' => isset( $item_data['variation'] ) ? $item_data['variation'] : array(),
						)
					);

					// Copy any meta data
					if ( isset( $item_data['meta'] ) && count( $item_data['meta'] ) ) {
						foreach ( $item_data['meta'] as $meta ) {
							wc_add_order_item_meta( $item_id, $meta['key'], $meta['value'] );
						}
					}

					// Add note about multiple installments
					wc_add_order_item_meta( $item_id, '_sublium_wcs_payoff_installments', $remaining_payments );
				}
			}
		}

		// Add subscription data
		$order->update_meta_data( '_sublium_wcs_subscription_payoff', 'yes' );
		$order->update_meta_data( '_sublium_wcs_subscription_id', $subscription->get_id() );
		$order->update_meta_data( '_sublium_wcs_subscription_payoff_remaining_payments', $remaining_payments );

		// Prevent stock reduction
		$order->update_meta_data( '_sublium_wcs_skip_stock_reduction', 'yes' );

		// Add order note about the payoff
		// translators: %d: number of remaining installments.
		$order->add_order_note( sprintf( __( 'Payoff order for remaining %d installments. Original items with increased quantity.', 'sublium-subscriptions-for-woocommerce' ), $remaining_payments ) );

		// Calculate totals
		$order->calculate_totals();
		$order->save();

		return $order;
	}

	/**
	 * Process the payment for a payoff order
	 *
	 * Attempts to process payment for all remaining installments
	 *
	 * @param Subscription $subscription The subscription object
	 * @param \WC_Order    $order The payoff order
	 *
	 * @return bool Whether payment was successful
	 * @throws \Exception When payment processing fails
	 * @since 1.0.0
	 * @access private
	 */
	private function process_payoff_payment( $subscription, $order ) {
		$gateway = Gateways::get_instance()->get_gateway( $subscription->get( 'gateway' ) );
		if ( ! $gateway ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			throw new \Exception( __( 'Invalid payment gateway.', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$payment_success = $gateway->process_renewal_payment( $subscription, $order, true, false, SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'] );

		if ( $payment_success['result'] === 'success' ) {
			// Update subscription status to completed
			$subscription->set_status( Subscription::STATUSES['COMPLETED'] );
			$subscription->save();

			SubscriptionHelper::create_activity(
				$subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SUBSCRIPTION'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['COMPLETED'],
					'object_id'   => $order->get_id(),
					'user_type'   => SubscriptionHelper::ACTIVITY_USER_TYPES['CUSTOMER'],
				),
				// translators: %s: payoff order ID.
				sprintf( __( 'Subscription completed after payoff installments. Order #%s', 'sublium-subscriptions-for-woocommerce' ), $order->get_id() )
			);

			// Send notifications
			do_action( 'sublium_wcs_subscription_installments_completed', $subscription, $order );
			do_action(
				'sublium_wcs_send_notification',
				array( 'installmentcompleted' ),
				array(
					'subscription' => $subscription,
					'order'        => $order,
				)
			);

			return true;
		}

		return false;
	}

	/**
	 * Skip stock reduction for installment orders
	 *
	 * Prevents WooCommerce from reducing stock multiple times for installment payments
	 *
	 * @param bool      $prevent Whether to prevent stock reduction
	 * @param mixed     $item The order item
	 * @param \WC_Order $order The order object
	 *
	 * @return bool Modified prevention status
	 * @since 1.0.0
	 */
	public function skip_stock_reduction_for_installments( $prevent, $item, $order ) {
		if ( $order && $order->get_meta( '_sublium_wcs_skip_stock_reduction' ) === 'yes' ) {
			return true;
		}

		return $prevent;
	}

	/**
	 * Process resubscribe now
	 *
	 * Processes resubscribe now for a subscription
	 *
	 * @param Subscription $subscription The subscription object
	 *
	 * @return array Result with status and message
	 */
	public function process_resubscribe_now( $subscription, $user_type = 0 ) {
		try {
			if ( ! $subscription->exists || ! in_array(
				$subscription->get_status(),
				array(
					Subscription::STATUSES['PENDING_CANCEL'],
					Subscription::STATUSES['CANCELLED'],
				),
				true
			) ) {
				throw new \Exception( __( 'Subscription is not in pending cancel or cancelled state.', 'sublium-subscriptions-for-woocommerce' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			}
			if ( ! $subscription->can_reactivate( $user_type ) ) {
				throw new \Exception( __( 'Unable to resubscribe now.', 'sublium-subscriptions-for-woocommerce' ) );// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			}
			$subscription_id   = $subscription->get_id();
			$next_payment_date = $subscription->get_next_payment_date_utc();
			if ( in_array( $subscription->get_status(), array( Subscription::STATUSES['PENDING_CANCEL'], Subscription::STATUSES['CANCELLED'] ) ) && $next_payment_date && $next_payment_date > Dates::get_current_system_date() ) {
				$subscription->update_status(
					Subscription::STATUSES['ACTIVE'],
					array(
						'user_type'         => $user_type,
						'desc'              => __( 'Subscription reactivated', 'sublium-subscriptions-for-woocommerce' ),
						'next_payment_date' => $next_payment_date,
					)
				);
				$subscription->save();
				return array(
					'message' => __( 'Subscription reactivated successfully.', 'sublium-subscriptions-for-woocommerce' ),
					'status'  => true,
				);
			}
			if ( $next_payment_date && $next_payment_date <= Dates::get_current_system_date() ) {
				$subscription->set_next_payment_date( Dates::get_utc_date_from_store( Dates::get_current_system_date() ) );
				$subscription->save();
				// Create renewal order
				$renewal_order = SubscriptionHelper::get_subscription_pending_renewal_order( $subscription );
				if ( ! $renewal_order instanceof \WC_Order ) {
					// Create renewal order
					$renewal_order = $this->create_renewal_order( $subscription, SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'] );
				}
				if ( ! $renewal_order ) {
					SubscriptionHelper::create_activity(
						$subscription_id,
						array(
							'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['RENEWAL_ORDER'],
							'action'      => SubscriptionHelper::ACTIVITY_ACTION['CREATED'],
							'status'      => 2,
							'user_type'   => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
						),
						sprintf( __( 'Failed to create renewal order', 'sublium-subscriptions-for-woocommerce' ) )
					);
					throw new \Exception( __( 'Failed to create renewal order', 'sublium-subscriptions-for-woocommerce' ) );// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				}

				do_action( 'sublium_wcs_before_process_renewal_payment', $subscription, $renewal_order );

				// Process payment
				$success       = $this->process_renewal_payment( $subscription, $renewal_order, SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'] );
				$renewal_order = wc_get_order( $renewal_order->get_id() );
				if ( empty( $success ) || $success['result'] !== 'success' ) {
					if ( $user_type === SubscriptionHelper::ACTIVITY_USER_TYPES['ADMIN'] ) {
						return array(
							'message' => __( 'Payment processing failed.', 'sublium-subscriptions-for-woocommerce' ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
							'status'  => false,
						);
					}
					return array(
						'message'       => __( 'Payment processing failed.', 'sublium-subscriptions-for-woocommerce' ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
						'response_data' => array(
							'order_id'     => $renewal_order->get_id(),
							'redirect_url' => $renewal_order->get_checkout_payment_url(),
						),
						'status'        => false,
					);
				}

				return array(
					'message' => __( 'Subscription reactivated successfully.', 'sublium-subscriptions-for-woocommerce' ),
					'status'  => true,
				);
			}
		} catch ( \Exception $e ) {
			Logger::log( $e->getMessage(), 'error' );

			return array(
				'message' => $e->getMessage(),
				'status'  => false,
			);
		}
	}
}
