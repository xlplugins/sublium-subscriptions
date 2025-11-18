<?php

namespace Sublium_WCS\Includes\Main;

use DateTime;
use Sublium_WCS\compatibilities\Compatibility;
use Sublium_WCS\Includes\Controller;
use Sublium_WCS\Includes\Helpers\Template;
use Sublium_WCS\Includes\Main\Subscriptions;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\database as DB;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class Processing {
	use Instance;

	const SCHEDULER_HOOK           = 'sublium_wcs_subscription_scheduler';
	const SCHEDULER_SECONDARY_HOOK = 'sublium_wcs_secondary_actions';

	const OPTION_PRODUCT_REPORT = 'sublium_wcs_product_report_scheduler';

	private function __construct() {
		/** Runs on plugins loaded */
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		/** Initialize scheduler */
		add_action( 'init', array( $this, 'initialize_scheduler' ) );

		/** Add cron schedule */
		add_filter( 'cron_schedules', array( $this, 'add_schedules' ), 100 ); //phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval

		/** 10 mins cron callbacks */
		add_action( self::SCHEDULER_HOOK, array( $this, 'process_renewals' ), 5 );

		add_action( self::SCHEDULER_SECONDARY_HOOK, array( $this, 'process_daily_summary' ), 30 );
		add_action( self::SCHEDULER_SECONDARY_HOOK, array( $this, 'process_cumulative_summary' ), 40 );

		add_action( self::SCHEDULER_SECONDARY_HOOK, array( $this, 'process_daily_product_reports' ), 41 );

		add_action( self::SCHEDULER_HOOK, array( $this, 'process_cumulative_product_report' ), 10 );

		add_action( self::SCHEDULER_SECONDARY_HOOK, array( $this, 'process_cancellation' ), 50 );

		add_action( 'woocommerce_email_after_order_table', array( $this, 'inject_subscription_details' ) );

		/** Save plan id in order item metadata */
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'save_sublium_plan_in_item' ), 10, 3 );

		/** Save data in subscription item lookup table */
		add_filter( 'sublium_wcs_subscription_payment_complete', array( $this, 'add_subscription_item_lookup' ), 10, 2 );
		add_filter( 'sublium_wcs_subscription_renewal_payment_complete', array( $this, 'add_subscription_item_lookup' ), 10, 2 );
	}

	/**
	 * Register WP cron schedules
	 *
	 * @param $schedules
	 *
	 * @return void
	 */
	public function add_schedules( $schedules ) {
		$schedules['sublium_ten_minutes'] = array(
			'interval' => 10 * MINUTE_IN_SECONDS,
			'display'  => __( 'Every Ten minutes', 'sublium-subscriptions-for-woocommerce' ),
		);
		$schedules['sublium_three_hours'] = array(
			'interval' => 3 * HOUR_IN_SECONDS,
			'display'  => __( 'Every Three hours', 'sublium-subscriptions-for-woocommerce' ),
		);

		return $schedules;
	}

	/**
	 * Initialize the Action Scheduler
	 */
	public function initialize_scheduler() {
		if ( ! wp_next_scheduled( self::SCHEDULER_HOOK ) ) {
			wp_schedule_event( time(), 'sublium_ten_minutes', self::SCHEDULER_HOOK );
		}

		if ( ! wp_next_scheduled( self::SCHEDULER_SECONDARY_HOOK ) ) {
			wp_schedule_event( time(), 'sublium_three_hours', self::SCHEDULER_SECONDARY_HOOK );
		}
	}

	/**
	 * Process renewals
	 *
	 * @return void
	 */
	public function process_renewals() {
		// Guard: Skip renewals if sandbox mode is active
		if ( \Sublium_WCS\Includes\Main\Sandbox_Mode::get_instance()->is_sandbox_mode() ) {
			do_action( 'sublium_wcs_sandbox_blocked_event', 'renewal_job', array( 'context' => 'cron' ) );
			\Sublium_WCS\Includes\Logger::log( 'Renewals skipped: Sandbox Mode is active', 'info' );
			return;
		}

		Subscriptions::get_instance()->process_scheduled_subscriptions();
	}

	/**
	 * Process daily summary data
	 *
	 * @return void
	 * @throws \DateMalformedStringException
	 */
	public function process_daily_summary() {
		$instance = new Controller\Analytics\DailySummary();
		$this->run_analytics_normalization( $instance );
	}

	/**
	 * Process cumulative summary data
	 *
	 * @return void
	 * @throws \DateMalformedStringException
	 */
	public function process_cumulative_summary() {
		$instance = new Controller\Analytics\CumulativeSummary();
		$this->run_analytics_normalization( $instance );
	}

	/**
	 * Run analytics daily to normalization and saving data
	 *
	 * @param $instance
	 * @param bool     $check_daily_exists Whether to check if daily summary exists before processing
	 *
	 * @return void
	 * @throws \DateMalformedStringException
	 */
	protected function run_analytics_normalization( $instance ) {
		/** Get last processed date */
		$last_processed_date = $instance->get_last_processed_date();
		$current_time        = current_time( 'mysql' );
		$current_date        = new DateTime( $current_time );
		$current_date->setTime( 0, 0, 0 );
		$current_date->modify( '-1 day' );

		if ( empty( $last_processed_date ) ) {
			/** Create a DateTime object for yesterday */
			$last_date = clone $current_date;
			$last_date->modify( '-1 day' );
		} else {
			$last_date = new DateTime( $last_processed_date );
		}
		if ( $last_date < $current_date ) {
			/** Run from last processed date till today */
			while ( $last_date < $current_date ) {
				$last_date->modify( '+1 day' ); // Increment the date by one day which will be used in the next iteration

				$process_date = $last_date->format( 'Y-m-d' );
				$processed    = $instance->process( $process_date );

				/** Only update normalize option if processing was successful */
				if ( $processed && method_exists( $instance, 'update_normalize_option' ) ) {
					$instance->update_normalize_option( $process_date );
				}
			}
		}
	}

	/**
	 * Check if daily summary data exists for the given date
	 *
	 * @param string $date Date in Y-m-d format
	 *
	 * @return bool True if daily summary exists
	 */
	protected function daily_summary_exists( $date ) {
		$normalize_data = get_option(
			'sublium_normalize',
			array(
				'daily'      => null,
				'cumulative' => null,
			)
		);

		$last_daily_processed = $normalize_data['daily'];

		// If no daily processing has been done yet
		if ( empty( $last_daily_processed ) ) {
			return false;
		}

		// Check if the requested date is less than or equal to the last processed daily date
		return $date <= $last_daily_processed;
	}

	public function process_cancellation() {
		Subscriptions::get_instance()->process_pending_cancelled_subscriptions();
	}

	public function inject_subscription_details( $order ) {
		Template::get( 'emails/subscription-information', array( 'order' => $order ) );
	}

	/**
	 * Checks if the memory usage has exceeded 75% of the memory limit.
	 *
	 * @return bool True if memory usage has exceeded the limit, false otherwise.
	 */
	public static function memory_exceeded() {
		$memory_limit   = self::get_memory_limit() * 0.75;
		$current_memory = memory_get_usage( true );

		return $current_memory >= $memory_limit;
	}

	/**
	 * Retrieves the configured memory limit for the environment.
	 * The method returns the memory limit value converted to bytes.
	 *
	 * @return int Memory limit in bytes.
	 */
	public static function get_memory_limit() {
		if ( function_exists( 'ini_get' ) ) {
			$memory_limit = ini_get( 'memory_limit' );
		} else {
			$memory_limit = '128M'; // Sensible default, and minimum required by WooCommerce
		}

		if ( ! $memory_limit || - 1 === $memory_limit || '-1' === $memory_limit ) {
			// Unlimited, set to 32GB.
			$memory_limit = '32G';
		}

		return self::convert_hr_to_bytes( $memory_limit );
	}

	/**
	 * Converts a human-readable size value to bytes.
	 *
	 * @param string $value A string representing the size value in human-readable format.
	 *
	 * @return int The size value converted to bytes, capped at PHP_INT_MAX if it exceeds it.
	 */
	public static function convert_hr_to_bytes( $value ) {
		if ( function_exists( 'wp_convert_hr_to_bytes' ) ) {
			return wp_convert_hr_to_bytes( $value );
		}

		$value = strtolower( trim( $value ) );
		$bytes = (int) $value;

		if ( false !== strpos( $value, 'g' ) ) {
			$bytes *= GB_IN_BYTES;
		} elseif ( false !== strpos( $value, 'm' ) ) {
			$bytes *= MB_IN_BYTES;
		} elseif ( false !== strpos( $value, 'k' ) ) {
			$bytes *= KB_IN_BYTES;
		}

		// Deal with large (float) values which run into the maximum integer size.
		return min( $bytes, PHP_INT_MAX );
	}

	/**
	 * Unschedule the current action
	 *
	 * @param string $hook
	 * @param array  $args
	 *
	 * @return bool|\WP_Error
	 */
	public function unschedule_current_action( $hook = '', $args = array() ) {
		$next_timestamp = wp_next_scheduled( $hook );
		if ( $next_timestamp ) {
			return wp_unschedule_event( $next_timestamp, $hook, $args );
		}

		return wp_clear_scheduled_hook( $hook, $args );
	}

	/**
	 * @param $item
	 * @param $item_key
	 * @param $item_data
	 *
	 * @return mixed|void
	 */
	public static function save_sublium_plan_in_item( $item, $item_key, $item_data ) {
		if ( ! isset( $item_data['sublium_wcs_plan'] ) || (int) $item_data['sublium_wcs_plan'] <= 0 ) {
			return $item;
		}
		$item->add_meta_data( '_sublium_wcs_plan', $item_data['sublium_wcs_plan'] );
	}

	/**
	 * Adds subscription item lookup for payment completion.
	 *
	 * This method adds a lookup for subscription items when a payment
	 * is completed, ensuring that the subscription is updated accordingly.
	 *
	 * @param Controller\Subscriptions\Subscription $subscription The subscription.
	 * @param \WC_Order                             $order The WooCommerce order.
	 *
	 * @return mixed The subscription object for filter compatibility.
	 */
	public function add_subscription_item_lookup( $subscription, $order ) {
		if ( ! $order instanceof \WC_Order ) {
			return $subscription;
		}

		$is_renewal    = $order->get_meta( '_sublium_subscription_renewal' ) === 'yes';
		$subscriptions = sublium_get_subscriptions_for_order( $order );

		// Ensure subscriptions is an array (function can return false)
		if ( ! is_array( $subscriptions ) ) {
			$subscriptions = array();
		}

		/** Check if order is related to this subscription */
		if ( ! $is_renewal && ! in_array( $subscription->get_id(), $subscriptions, true ) ) {
			return $subscription;
		}

		$items = $order->get_items();
		if ( empty( $items ) ) {
			return $subscription;
		}

		/** Get subscription plans */
		$subscription_items = $subscription->get_subscription_items( 1 );
		$plans              = ! empty( $subscription_items ) ? array_map( 'intval', array_column( $subscription_items, 'plan_id' ) ) : array();
		$pids               = ! empty( $subscription_items ) ? array_map( 'intval', array_column( $subscription_items, 'product_id' ) ) : array();
		$data               = array();
		foreach ( $items as $item ) {

			/** Check plan and */
			$plan_id    = $this->get_plan_id_from_meta_data( $item->get_meta_data() );
			$product_id = ! empty( $item['variation_id'] ) ? $item['variation_id'] : $item['product_id'];
			if ( ! in_array( $plan_id, $plans, true ) || ! in_array( $product_id, $pids, true ) ) {
				continue;
			}

			$item_data  = $item->get_data();
			$base_total = $item->get_total() + $item->get_total_tax();

			/** Convert into store currency */
			if ( class_exists( 'Sublium_WCS\compatibilities\Compatibility' ) ) {
				$base_total = Compatibility::get_fixed_currency_price_reverse( $base_total, $order->get_currency() );
			}

			$data[] = array(
				'sid'          => $subscription->get_id(),
				'date'         => current_time( 'mysql' ),
				'product_id'   => $item_data['product_id'],
				'variation_id' => $item_data['variation_id'],
				'quantity'     => $item_data['quantity'],
				'plan'         => $plan_id,
				'base_totals'  => $base_total,
				'renewal'      => $is_renewal ? 1 : 0,
			);
		}

		$item_lookup = new DB\SubscriptionItemsLookup();
		$item_lookup->bulk_insert( $data );

		return $subscription;
	}

	/**
	 * Extracts the plan ID from order item metadata.
	 *
	 * @param array $order_item_meta The metadata of the order item.
	 *
	 * @return int The plan ID if found, otherwise 0.
	 * @since 1.0.0
	 */
	public function get_plan_id_from_meta_data( $order_item_meta ) {
		if ( empty( $order_item_meta ) ) {
			return 0;
		}
		$plan_id = 0;
		foreach ( $order_item_meta as $item_meta ) {
			if ( ! $item_meta instanceof \WC_Meta_Data || $item_meta->key !== '_sublium_wcs_plan' ) {
				continue;
			}
			$plan_id = (int) $item_meta->value;
			break;
		}

		return $plan_id;
	}

	/**
	 * Process daily product reports
	 *
	 * @return void
	 * @throws \DateMalformedStringException
	 */
	public function process_daily_product_reports() {
		$instance = new Controller\Analytics\SubscriptionProductReport();
		$this->run_analytics_normalization( $instance );
	}

	/**
	 * Process cumulative product report
	 *
	 * @return void
	 */
	public function process_cumulative_product_report() {

		$data = get_option( self::OPTION_PRODUCT_REPORT, array() );

		if ( empty( $data ) ) {
			return;
		}

		$instance = new Controller\Analytics\SubscriptionProductReport();
		$instance->process_cumulative_product_report( $data );
	}
}
