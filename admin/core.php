<?php

namespace Sublium_WCS\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Database as DB;
use Sublium_WCS\Includes\Traits\Instance;

class Core {
	use Instance;

	private function __construct() {
		App::get_instance();
		add_action( 'admin_init', array( $this, 'check_and_update_database' ) );
		add_action( 'admin_init', array( $this, 'add_order_columns' ) );
		Sandbox_Notice::get_instance();
	}

	/**
	 * @return void
	 */
	public function check_and_update_database() {
		DB::get_instance()->check_and_update_database();
	}

	/**
	 * Add custom columns to WooCommerce order listing
	 */
	public function add_order_columns() {
		// Add custom column to shop_order post type (standard WooCommerce)
		add_filter( 'manage_shop_order_posts_columns', array( $this, 'add_sublium_order_column' ), 99 );
		add_action( 'manage_shop_order_posts_custom_column', array( $this, 'display_sublium_order_column_content' ), 10, 2 );

		// Add custom column using WooCommerce Subscriptions hooks (if available)
		add_filter( 'woocommerce_shop_order_list_table_columns', array( $this, 'add_sublium_order_column_orders_table' ), 99 );
		add_action( 'woocommerce_shop_order_list_table_custom_column', array( $this, 'display_sublium_order_column_content_orders_table' ), 10, 2 );
	}

	/**
	 * Add Sublium column to order listing
	 *
	 * @param array $columns Existing columns
	 * @return array Modified columns
	 */
	public function add_sublium_order_column( $columns ) {
		// Insert the Sublium column before the 'order_total' column
		$new_columns = array();
		foreach ( $columns as $key => $value ) {
			if ( $key === 'order_total' ) {
				$new_columns['sublium_type'] = __( 'Sublium Type', 'sublium-subscriptions-for-woocommerce' );
			}
			$new_columns[ $key ] = $value;
		}

		return $new_columns;
	}

	/**
	 * Display content for Sublium column
	 *
	 * @param string $column_name Column name
	 * @param int    $post_id Post ID (order ID)
	 */
	public function display_sublium_order_column_content( $column_name, $post_id ) {
		if ( $column_name === 'sublium_type' ) {
			$order = wc_get_order( $post_id );
			$this->render_sublium_column_content( $order, $post_id );
		}
	}

	/**
	 * Add Sublium column to WooCommerce Subscriptions orders table
	 *
	 * @param array $columns Existing columns
	 * @return array Modified columns
	 */
	public function add_sublium_order_column_orders_table( $columns ) {
		// Insert the Sublium column before the 'order_total' column
		$new_columns = array();
		foreach ( $columns as $key => $value ) {
			if ( $key === 'order_total' ) {
				$new_columns['sublium_type'] = __( 'Sublium Subscription', 'sublium-subscriptions-for-woocommerce' );
			}
			$new_columns[ $key ] = $value;
		}
		return $new_columns;
	}

	/**
	 * Display content for Sublium column in WooCommerce Subscriptions orders table
	 *
	 * @param string    $column_name Column name
	 * @param \WC_Order $order Order object
	 */
	public function display_sublium_order_column_content_orders_table( $column_name, $order ) {
		if ( $column_name === 'sublium_type' ) {
			$this->render_sublium_column_content( $order, $order ? $order->get_id() : 0 );
		}
	}

	/**
	 * Render the Sublium column content (shared logic)
	 *
	 * @param \WC_Order|null $order Order object
	 * @param int            $order_id Order ID
	 */
	private function render_sublium_column_content( $order, $order_id ) {
		if ( ! $order ) {
			echo '-';
			return;
		}

		// Check if this order is related to a subscription
		$subscription_id = $order->get_meta( '_sublium_wcs_subscription_id' );
		if ( ! $subscription_id ) {
			echo '-';
			return;
		}

		// Get the subscription
		$subscription = new \Sublium_WCS\Includes\Controller\Subscriptions\Subscription( $subscription_id );
		if ( ! $subscription ) {
			echo '-';
			return;
		}

		// Check if this is a parent or renewal order
		$parent_order_id = $subscription->get_parent_order_id();
		$is_parent       = ( absint( $order_id ) === absint( $parent_order_id ) );

		if ( $is_parent ) {
			echo esc_html__( 'Parent', 'sublium-subscriptions-for-woocommerce' );
			return;
		}

		if ( sublium_order_is_upgrade( $order ) ) {
			echo esc_html__( 'Upgrade', 'sublium-subscriptions-for-woocommerce' );
			return;
		} else {
			echo esc_html__( 'Renewal', 'sublium-subscriptions-for-woocommerce' );
		}
	}
}
