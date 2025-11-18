<?php

namespace Sublium_WCS\Includes\Controller\Subscriptions;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Helpers\Dates;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;

class Subscriptionmodifier {
	/**
	 * @var \Sublium_WCS\Includes\Controller\Subscriptions\Subscription
	 *
	 * @var [type]
	 */
	private $subscription;

	/**
	 * @param $subscription \Sublium_WCS\Includes\Controller\Subscriptions\Subscription || integer
	 * @return void
	 */
	public function __construct( $subscription ) {
		if ( is_int( $subscription ) && absint( $subscription ) > 0 ) {

			$subscription = sublium_get_subscription( $subscription );
		}

		$this->subscription = $subscription;
	}

	/**
	 * Get subscription object
	 *
	 * @return Subscription
	 */
	public function get_subscription() {
		return $this->subscription;
	}

	/**
	 * Add new item to subscription
	 *
	 * @param array $item_data Product details to add
	 * @param int   $user_type User type
	 *
	 * @return bool Success status
	 */
	public function add_item( $item_data, $user_type = 0 ) {
		// Check if gateway supports adding items to this subscription.
		$gateway = $this->subscription->get_gateway_instance();
		if ( $gateway instanceof \Sublium_WCS\Includes\Abstracts\Payment_Gateway && ! $gateway->can_add_item( $this->subscription ) ) {
			$is_admin_context = is_admin() && current_user_can( 'manage_woocommerce' );
			SubscriptionHelper::block_paypal_unsupported( __( 'Add item', 'sublium-subscriptions-for-woocommerce' ), $is_admin_context );
			throw new \Exception( __( 'Adding items to this subscription is not supported. Please create a new subscription.', 'sublium-subscriptions-for-woocommerce' ) );// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		if ( ! $this->subscription->can_can_add_item() ) {
			throw new \Exception( 'Can`t add item to subscription' );
		}
		try {
			// Validate required fields
			if ( empty( $item_data['product_id'] ) || empty( $item_data['quantity'] ) ) {
				throw new \Exception( 'Invalid item data provided' );
			}

			$product = wc_get_product( $item_data['product_id'] );
			if ( ! $product ) {
				throw new \Exception( 'Invalid product' );
			}

			// Get product price and quantity
			$price = $product->get_price();
			if ( isset( $item_data['price'] ) ) {
				$price = $item_data['price'];
			}
			$quantity = $item_data['quantity'];

			// Calculate subtotal before tax
			$subtotal = $price * $quantity;

			// Get WC Tax object
			$wc_tax = new \WC_Tax();

			// Get shipping address for tax calculation
			$shipping_address = $this->subscription->get( 'shipping_details' );

			// Prepare tax args
			$tax_args = array(
				'country'   => $shipping_address['country'] ?? WC()->countries->get_base_country(),
				'state'     => $shipping_address['state'] ?? '',
				'postcode'  => $shipping_address['postcode'] ?? '',
				'city'      => $shipping_address['city'] ?? '',
				'tax_class' => $product->get_tax_class(),
			);
			// Calculate taxes
			$taxes     = $wc_tax->calc_tax( $subtotal, $wc_tax->find_rates( $tax_args ), false );
			$tax_total = array_sum( $taxes );
			// Prepare item data
			$item = array(
				'subscription_id' => $this->subscription->get_id(),
				'item_data'       => array(
					'quantity'     => $quantity,
					'variation'    => $item_data['variation'] ?? array(),
					'subtotal'     => $subtotal,
					'total'        => $subtotal, // Same as subtotal if no discounts
					'name'         => $product->get_name(),
					'tax_class'    => $product->get_tax_class(),
					'product_id'   => $item_data['product_id'],
					'variation_id' => $item_data['variation_id'] ?? 0,
					'plan'         => ( isset( $item_data['sublium_wcs_plan'] ) && (int) ( $item_data['sublium_wcs_plan'] ) > 0 ) ? (int) ( $item_data['sublium_wcs_plan'] ) : $this->subscription->get_plan_id(),
				),
				'discount'        => array(
					'subtotal' => 0,
					'total'    => 0,
				),
				'tax'             => array(
					'subtotal' => $taxes,
					'total'    => $taxes,
				),
			);
			// Add to subscription items
			$this->subscription->add_item( $item );

			// Recalculate totals
			$this->recalculate_totals();

			// Log activity
			SubscriptionHelper::create_activity(
				$this->subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['PRODUCT'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['ADDED'],
					'user_type'   => $user_type,
					'new_value'   => $item_data['product_id'],
					'data'        => array(
						'edata' => array(
							'name'     => $product->get_name(),
							'quantity' => $quantity,
							'price'    => $price,
						),
						'pid'   => $item_data['product_id'],
					),
				),
				// translators: %1$s: product name, %2$d: quantity, %3$s: tax amount.
				sprintf( __( 'Added item: %1$s (Qty: %2$d, Tax: %3$s)', 'sublium-subscriptions-for-woocommerce' ), wp_strip_all_tags( $product->get_name() ), $quantity, wc_price( $tax_total ) )
			);

			return true;

		} catch ( \Exception $e ) {
			SubscriptionHelper::create_activity(
				$this->subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['PRODUCT'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['ADDED'],
					'status'      => 2,
					'user_type'   => $user_type,
					'data'        => array(
						'error' => $e->getMessage(),
						'pid'   => $item_data['product_id'],
					),
				),
				// translators: %s: error message.
				sprintf( __( 'Failed to add item: %s', 'sublium-subscriptions-for-woocommerce' ), $e->getMessage() )
			);

			return false;
		}
	}

	/**
	 * Delete item from subscription
	 *
	 * @param int $item_id Item ID
	 * @param int $user_type User type
	 *
	 * @return bool Success status
	 */
	public function delete_item( $item_id, $user_type = 0 ) {
		// Check if gateway supports removing items from this subscription.
		$gateway = $this->subscription->get_gateway_instance();
		if ( $gateway instanceof \Sublium_WCS\Includes\Abstracts\Payment_Gateway && ! $gateway->can_remove_item( $this->subscription ) ) {
			$is_admin_context = is_admin() && current_user_can( 'manage_woocommerce' );
			SubscriptionHelper::block_paypal_unsupported( __( 'Remove item', 'sublium-subscriptions-for-woocommerce' ), $is_admin_context );
			throw new \Exception( __( 'Removing items from this subscription is not supported.', 'sublium-subscriptions-for-woocommerce' ) );// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		try {

			$status = $this->subscription->delete_item( $item_id );
			if ( false !== $status ) {

				$this->recalculate_totals();
				SubscriptionHelper::create_activity(
					$this->subscription->get_id(),
					array(
						'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['PRODUCT'],
						'action'      => SubscriptionHelper::ACTIVITY_ACTION['REMOVED'],
						'user_type'   => $user_type,
						'new_value'   => $item_id,
						'data'        => array(
							'pid' => $item_id,
						),
					),
					// translators: %d: item ID.
					sprintf( __( 'Deleted item ID: %d', 'sublium-subscriptions-for-woocommerce' ), $item_id )
				);

				return true;
			}
			SubscriptionHelper::create_activity(
				$this->subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['PRODUCT'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['REMOVED'],
					'status'      => 2,
					'new_value'   => $item_id,
					'user_type'   => $user_type,
					'data'        => array(
						'pid' => $item_id,
					),
				),
				// translators: %d: item ID.
				sprintf( __( 'Failed to delete item ID: %d', 'sublium-subscriptions-for-woocommerce' ), $item_id )
			);
		} catch ( \Exception $e ) {
			SubscriptionHelper::create_activity(
				$this->subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['PRODUCT'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['REMOVED'],
					'status'      => 2,
					'user_type'   => $user_type,
					'new_value'   => $item_id,
					'data'        => array(
						'pid' => $item_id,
					),
				),
				// translators: %s: error message.
				sprintf( __( 'Failed to delete item: %s', 'sublium-subscriptions-for-woocommerce' ), $e->getMessage() )
			);

			return false;
		}
	}

	/**
	 * Update shipping address
	 *
	 * @param array $address_data Address data
	 * @param int   $user_type User type
	 *
	 * @return bool Success status
	 */
	public function update_shipping_address( $address_data, $user_type = 0 ) {
		try {
			// Validate required fields

			$old_address = $this->subscription->get( 'shipping_details' );
			// Update shipping details in meta
			$this->subscription->set( 'shipping_details', $address_data );

			// Save changes
			$this->subscription->save();

			SubscriptionHelper::create_activity(
				$this->subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SHIPPING_ADDRESS'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['MODIFIED'],
					'new_value'   => $address_data,
					'old_value'   => $old_address,
					'user_type'   => $user_type,
					'data'        => array(
						'address' => $address_data,
					),
				),
				// translators: %1$s: first name, %2$s: last name.
				sprintf( __( 'Shipping address updated for %1$s %2$s', 'sublium-subscriptions-for-woocommerce' ), $address_data['first_name'], $address_data['last_name'] )
			);

			return true;

		} catch ( \Exception $e ) {
			SubscriptionHelper::create_activity(
				$this->subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SHIPPING_ADDRESS'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['MODIFIED'],
					'status'      => 2,
					'user_type'   => $user_type,
					'data'        => array(
						'error' => $e->getMessage(),
					),
				),
				// translators: %s: error message.
				sprintf( __( 'Failed to update shipping: %s', 'sublium-subscriptions-for-woocommerce' ), $e->getMessage() )
			);

			return false;
		}
	}

	public function save() {
		$this->subscription->save();
	}

	/**
	 * Update shipping address
	 *
	 * @param array $address_data Address data
	 * @param int   $user_type User type
	 *
	 * @return bool Success status
	 */
	public function update_billing_address( $address_data, $user_type = 0 ) {
		try {
			// Validate required fields
			$old_address = $this->subscription->get( 'billing_details' );
			// Update shipping details in meta
			$this->subscription->set( 'billing_details', $address_data );

			// Save changes
			$this->subscription->save();

			SubscriptionHelper::create_activity(
				$this->subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['BILLING_ADDRESS'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['MODIFIED'],
					'new_value'   => $address_data,
					'old_value'   => $old_address,
					'user_type'   => $user_type,
					'data'        => array(
						'address' => $address_data,
					),
				),
				// translators: %1$s: first name, %2$s: last name.
				sprintf( __( 'Billing address updated for %1$s %2$s', 'sublium-subscriptions-for-woocommerce' ), $address_data['first_name'], $address_data['last_name'] )
			);

			return true;

		} catch ( \Exception $e ) {
			SubscriptionHelper::create_activity(
				$this->subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['BILLING_ADDRESS'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['MODIFIED'],
					'status'      => 2,
					'user_type'   => $user_type,
					'data'        => array(
						'address' => $address_data,
						'error'   => $e->getMessage(),
					),
				),
				// translators: %s: error message.
				sprintf( __( 'Failed to update billing: %s', 'sublium-subscriptions-for-woocommerce' ), $e->getMessage() )
			);

			return false;
		}
	}

	/**
	 * Update subscription frequency
	 *
	 * @param int $new_frequency New billing frequency
	 * @param int $new_interval New billing interval
	 * @param int $user_type User type
	 *
	 * @return bool Success status
	 */
	public function update_frequency( $new_frequency, $new_interval = null, $user_type = 0 ) {
		if ( ! $this->subscription->can_update_frequency() ) {
			throw new \Exception( __( 'Unable to update frequency of subscription', 'sublium-subscriptions-for-woocommerce' ) );// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		try {
			$plan = $this->subscription->get_plan();
			if ( ! $plan ) {
				throw new \Exception( 'Invalid subscription plan' );
			}

			// Update plan billing frequency
			$plan_data                      = $plan->get_plan_data();
			$plan_data['billing_frequency'] = $new_frequency;
			if ( $new_interval !== null ) {
				$plan_data['billing_interval'] = $new_interval;
			}
			// Update plan data in meta
			$this->subscription->set( 'plan_data', $plan_data );
			$this->subscription->get_plan( true );
			// Recalculate next payment date
			$this->subscription->calculate_next_payment_date();
			// Save changes
			$this->subscription->save();

			SubscriptionHelper::create_activity(
				$this->subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['FREQUENCY'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['MODIFIED'],
					'new_value'   => $new_frequency,
					'old_value'   => $new_interval ?? $plan_data['billing_interval'],
					'user_type'   => $user_type,
					'data'        => array(
						'frequency' => $new_frequency,
						'interval'  => $new_interval ?? $plan_data['billing_interval'],
					),
				),
				// translators: %1$d: frequency, %2$d: interval.
				sprintf( __( 'Billing frequency updated to %1$d with interval %2$d', 'sublium-subscriptions-for-woocommerce' ), $new_frequency, $new_interval ?? $plan_data['billing_interval'] )
			);

			return true;

		} catch ( \Exception $e ) {
			SubscriptionHelper::create_activity(
				$this->subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['FREQUENCY'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['MODIFIED'],
					'status'      => 2,
					'user_type'   => $user_type,
					'new_value'   => $new_frequency,
					'data'        => array(
						'frequency' => $new_frequency,
						'interval'  => $new_interval ?? $plan_data['billing_interval'],
						'error'     => $e->getMessage(),
					),
				),
				// translators: %s: error message.
				sprintf( __( 'Failed to update frequency: %s', 'sublium-subscriptions-for-woocommerce' ), $e->getMessage() )
			);

			return false;
		}
	}

	/**
	 * Reschedule next payment date
	 *
	 * @param string $new_date New payment date
	 * @param int    $user_type User type
	 *
	 * @return bool Success status
	 */
	public function reschedule_payment( $new_date, $user_type = 0 ) {
		// Check if gateway supports rescheduling payment dates for this subscription.
		$gateway = $this->subscription->get_gateway_instance();
		if ( $gateway instanceof \Sublium_WCS\Includes\Abstracts\Payment_Gateway && ! $gateway->can_reschedule_payment( $this->subscription ) ) {
			$is_admin_context = is_admin() && current_user_can( 'manage_woocommerce' );
			SubscriptionHelper::block_paypal_unsupported( __( 'Reschedule billing date', 'sublium-subscriptions-for-woocommerce' ), $is_admin_context );
			throw new \Exception( __( 'Rescheduling billing dates for this subscription is not supported.', 'sublium-subscriptions-for-woocommerce' ) );// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		if ( ! $this->subscription->can_reschedule_payment( $user_type ) ) {
			throw new \Exception( __( 'Unable to reschedule subscription', 'sublium-subscriptions-for-woocommerce' ) );// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		try {
			// Validate date format
			if ( ! strtotime( $new_date ) ) {
				throw new \Exception( 'Invalid date format' );
			}

			// Convert to UTC
			$new_date_utc = Dates::system_to_utc( $new_date );

			$old_date = $this->subscription->get_next_payment_date_utc();

			// Update next payment date
			$this->subscription->set_next_payment_date( $new_date_utc );

			// Save changes
			$this->subscription->save();

			SubscriptionHelper::create_activity(
				$this->subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['NEXT_PAYMENT_DATE'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['MODIFIED'],
					'old_value'   => $old_date,
					'new_value'   => $new_date_utc,
					'user_type'   => $user_type,
				),
				// translators: %s: new payment date.
				sprintf( __( 'Next payment rescheduled to %s', 'sublium-subscriptions-for-woocommerce' ), $new_date )
			);

			return true;

		} catch ( \Exception $e ) {
			SubscriptionHelper::create_activity(
				$this->subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['NEXT_PAYMENT_DATE'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['MODIFIED'],
					'status'      => 2,
					'user_type'   => $user_type,
					'new_value'   => $new_date,
				),
				// translators: %s: error message.
				sprintf( __( 'Failed to reschedule payment: %s', 'sublium-subscriptions-for-woocommerce' ), $e->getMessage() )
			);

			return false;
		}
	}


	/**
	 * Update shipping method
	 *
	 * @param string $shipping_method_id Shipping method ID
	 * @param string $shipping_method_title Shipping method title
	 * @param float  $cost Shipping cost
	 * @param int    $user_type User type
	 *
	 * @return bool Success status
	 */
	public function update_shipping( $data, $user_type = 0 ) {
		try {

			$cost          = (float) ( $data['cost'] ?? 0 );
			$shipping_item = array(
				'method_title' => $data['method_title'],
				'method_id'    => $data['method_id'],
				'instance_id'  => $data['method_instance_id'] ?? 0,
				'total'        => $cost,
				'tax'          => array(),
			);

			if ( wc_tax_enabled() && $cost > 0 ) {
				$wc_tax = new \WC_Tax();
				// Get shipping address for tax calculation
				$shipping_address = $this->subscription->get( 'shipping_details' );

				// Prepare tax args
				$tax_args = array(
					'country'  => $shipping_address['country'] ?? WC()->countries->get_base_country(),
					'state'    => $shipping_address['state'] ?? '',
					'postcode' => $shipping_address['postcode'] ?? '',
					'city'     => $shipping_address['city'] ?? '',
				);
				// Calculate taxes
				$tax                  = $wc_tax->calc_tax( $cost, $wc_tax->find_rates( $tax_args ), false );
				$shipping_item['tax'] = \Sublium_WCS\Includes\Helpers\Subscription::map_tax( $tax );

			}

			$this->subscription->add_item(
				array(
					'item_type' => 2,
					'item_data' => $shipping_item,
				)
			);

			// Recalculate totals
			$this->recalculate_totals();
			SubscriptionHelper::create_activity(
				$this->subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SHIPPING'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['MODIFIED'],
					'new_value'   => $data['method_id'],
					'user_type'   => $user_type,
					'data'        => array(
						'shipdata' => array(
							'method_id'    => $data['method_id'],
							'method_title' => $data['method_title'],
							'cost'         => $cost,
						),
					),
				),
				// translators: %s: shipping method ID.
				sprintf( __( 'Shipping method updated to %s', 'sublium-subscriptions-for-woocommerce' ), $data['method_id'] )
			);

			return true;

		} catch ( \Exception $e ) {
			SubscriptionHelper::create_activity(
				$this->subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['SHIPPING'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['MODIFIED'],
					'status'      => 2,
					'user_type'   => $user_type,
					'new_value'   => $data['method_id'],
					'data'        => array(
						'shipdata' => array(
							'method_id'    => $data['method_id'],
							'method_title' => $data['method_title'],
							'cost'         => $cost,
						),
						'error'    => $e->getMessage(),
					),
				),
				// translators: %s: error message.
				sprintf( __( 'Failed to update shipping method: %s', 'sublium-subscriptions-for-woocommerce' ), $e->getMessage() )
			);

			return false;
		}
	}

	public function add_fee( $data, $user_type = 0 ) {
		// Check if gateway supports adding fees to this subscription.
		$gateway = $this->subscription->get_gateway_instance();
		if ( $gateway instanceof \Sublium_WCS\Includes\Abstracts\Payment_Gateway && ! $gateway->can_add_fee( $this->subscription ) ) {
			$is_admin_context = is_admin() && current_user_can( 'manage_woocommerce' );
			SubscriptionHelper::block_paypal_unsupported( __( 'Add fee', 'sublium-subscriptions-for-woocommerce' ), $is_admin_context );
			throw new \Exception( __( 'Adding fees to this subscription is not supported.', 'sublium-subscriptions-for-woocommerce' ) );// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		try {

			$cost          = (float) ( $data['fee'] ?? 0 );
			$shipping_item = array(
				'id'       => sanitize_title( $data['name'] ),
				'name'     => $data['name'],
				'amount'   => $cost,
				'total'    => $cost,
				'tax'      => 0,
				'tax_data' => array(),
			);

			if ( wc_tax_enabled() && $cost > 0 ) {
				$wc_tax = new \WC_Tax();
				// Get shipping address for tax calculation
				$shipping_address = $this->subscription->get( 'shipping_details' );

				// Prepare tax args
				$tax_args = array(
					'country'  => $shipping_address['country'] ?? WC()->countries->get_base_country(),
					'state'    => $shipping_address['state'] ?? '',
					'postcode' => $shipping_address['postcode'] ?? '',
					'city'     => $shipping_address['city'] ?? '',
				);
				// Calculate taxes
				$shipping_item['tax'] = $wc_tax->calc_tax( $cost, $wc_tax->find_rates( $tax_args ), false );
			}

			$this->subscription->add_item(
				array(
					'item_type' => 4,
					'item_data' => $shipping_item,
				)
			);

			// Recalculate totals
			$this->recalculate_totals();
			SubscriptionHelper::create_activity(
				$this->subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['FEES'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['MODIFIED'],
					'new_value'   => $data['method_id'],
					'user_type'   => $user_type,
					'data'        => array(
						'feedata' => array(
							'name' => $data['name'],
							'cost' => $cost,
						),
					),
				),
				// translators: %s: fee name or ID.
				sprintf( __( 'Fee added: %s', 'sublium-subscriptions-for-woocommerce' ), $data['name'] ?? $data['method_id'] ?? '' )
			);

			return true;

		} catch ( \Exception $e ) {
			SubscriptionHelper::create_activity(
				$this->subscription->get_id(),
				array(
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['FEES'],
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['MODIFIED'],
					'status'      => 2,
					'user_type'   => $user_type,
					'new_value'   => $data['method_id'],
					'data'        => array(
						'feedata' => array(
							'name' => $data['name'],
							'cost' => $cost,
						),
						'error'   => $e->getMessage(),
					),
				),
				// translators: %s: error message.
				sprintf( __( 'Failed to add fee: %s', 'sublium-subscriptions-for-woocommerce' ), $e->getMessage() )
			);

			return false;
		}
	}

	/**
	 * Recalculate subscription totals
	 */
	public function recalculate_totals( $upgrade = false ) {
		$items = $this->subscription->get_subscription_items();
		$total = 0;
		foreach ( $items as $item ) {
			if ( isset( $item['item_data']['amount'] ) ) {
				$total += $item['item_data']['amount'];
			} else {
				$total += is_array( $item['item_data']['total'] ) ? array_sum( $item['item_data']['total'] ) : $item['item_data']['total'];
			}

			$total += isset( $item['shipping'] ) ? ( is_array( $item['shipping']['total'] ) ? array_sum( $item['shipping']['total'] ) : $item['shipping']['total'] ) : 0;
		}

		$this->subscription->update_totals( $total );
		if ( $upgrade ) {
			if ( $total <= 0 && $this->subscription->get_plan()->get_type() === 3 ) {
				$this->subscription->update_status( Subscription::STATUSES['COMPLETED'] );

			}
		}
		$this->subscription->save();
	}

	public function __call( $name, $arguments ) {
		if ( ! is_null( $this->subscription ) && method_exists( $this->subscription, $name ) ) {
			return call_user_func_array( array( $this->subscription, $name ), $arguments );
		}
	}
}
