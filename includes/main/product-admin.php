<?php
declare(strict_types=1);

namespace Sublium_WCS\Includes\Main;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Traits\Instance;

/**
 * Class Product_Admin
 *
 * Handles the Sublium Subscription tab on WooCommerce product edit screen
 *
 * @package Sublium_WCS\Includes\Main
 */
class Product_Admin {
	use Instance;

	/**
	 * Constructor
	 */
	private function __construct() {
		// Register product data tab
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_product_data_tab' ), 50 );

		// Render panel content
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_product_data_panel' ) );

		// Save product meta
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_product_meta' ) );

		// Enqueue admin styles
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Add Sublium Subscription tab to product data tabs
	 *
	 * @param array $tabs Existing tabs
	 * @return array Modified tabs
	 */
	public function add_product_data_tab( $tabs ) {
		$tabs['sublium_subscriptions'] = array(
			'label'    => __( 'Sublium Subscription', 'sublium-subscriptions-for-woocommerce' ),
			'target'   => 'sublium_subscription_product_data',
			'class'    => array(),
			'priority' => 100,
		);

		return $tabs;
	}

	/**
	 * Render the Sublium Subscription panel content
	 */
	public function render_product_data_panel() {
		global $post;

		if ( ! $post ) {
			return;
		}

		$product = wc_get_product( $post->ID );
		if ( ! $product ) {
			return;
		}

		// Get data for the panel
		$is_variable             = $product->is_type( 'variable' );
		$directly_assigned_plans = $this->get_directly_assigned_plans( $product );
		$taxonomy_plans          = $this->get_taxonomy_inherited_plans( $product );
		$allow_one_time          = ! wc_string_to_bool( $product->get_meta( 'sublium_wcs_disable_one_time', true ) );

		// Include the template
		include dirname( dirname( __DIR__ ) ) . '/templates/admin/product-subscription-panel.php';
	}

	/**
	 * Get directly assigned plans (type=1) for a product
	 *
	 * @param \WC_Product $product The product
	 * @return array Array of plan data, grouped by plan group
	 */
	private function get_directly_assigned_plans( $product ) {
		global $wpdb;

		$product_id = $product->get_id();
		$parent_id  = $product->get_parent_id();

		// For variations, use parent product ID
		if ( $parent_id > 0 ) {
			$product_id = $parent_id;
		}

		$plan_table           = esc_sql( $wpdb->prefix . 'sublium_wcs_plan' );
		$plan_group_table     = esc_sql( $wpdb->prefix . 'sublium_wcs_plan_group' );
		$plan_relations_table = esc_sql( $wpdb->prefix . 'sublium_wcs_plan_relations' );

		// Check if this is a variable product
		$is_variable = $product->is_type( 'variable' );

		if ( $is_variable ) {
			// For variable products, get plans with group info
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$results = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT
				p.id,
				p.title,
				p.type as plan_type,
				p.status as plan_status,
				p.billing_frequency,
				p.billing_interval,
				pr.status as relation_status,
				pr.vid as variation_id,
				pr.oid,
				pr.data,
				pg.id as group_id,
				pg.title as group_name,
				pg.type as group_type
				FROM ' . esc_sql( $plan_relations_table ) . ' pr
				INNER JOIN ' . esc_sql( $plan_table ) . ' p ON pr.plan_id = p.id
				INNER JOIN ' . esc_sql( $plan_group_table ) . ' pg ON p.plan_group_id = pg.id
				WHERE pr.type = 1
				AND pr.oid = %d
				ORDER BY pg.title, pr.vid, p.title',
					(int) $product_id
				),
				ARRAY_A
			);

			if ( empty( $results ) ) {
				return array();
			}

			// Group plans by plan group, then by variation
			$grouped_plans = array();
			foreach ( $results as $plan ) {
				$group_id     = absint( $plan['group_id'] );
				$variation_id = absint( $plan['variation_id'] );

				if ( ! isset( $grouped_plans[ $group_id ] ) ) {
					$grouped_plans[ $group_id ] = array(
						'group_id'   => $group_id,
						'group_name' => $plan['group_name'],
						'group_type' => $plan['group_type'],
						'variations' => array(),
					);
				}

				if ( ! isset( $grouped_plans[ $group_id ]['variations'][ $variation_id ] ) ) {
					$grouped_plans[ $group_id ]['variations'][ $variation_id ] = array(
						'variation_id'   => $variation_id,
						'variation_name' => $this->get_variation_name( $variation_id ),
						'plans'          => array(),
					);
				}

				$grouped_plans[ $group_id ]['variations'][ $variation_id ]['plans'][] = $plan;
			}

			return $grouped_plans;
		} else {
			// For simple products, group by plan group

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$results = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT
					p.id,
					p.title,
					p.type as plan_type,
					p.status as plan_status,
					p.billing_frequency,
					p.billing_interval,
					pr.status as relation_status,
					pr.data,
					pg.id as group_id,
					pg.title as group_name,
					pg.type as group_type
				FROM ' . esc_sql( $plan_relations_table ) . ' pr
				INNER JOIN ' . esc_sql( $plan_table ) . ' p ON pr.plan_id = p.id
				INNER JOIN ' . esc_sql( $plan_group_table ) . ' pg ON p.plan_group_id = pg.id
				WHERE pr.type = 1
				AND pr.oid = %d
				AND pr.vid = 0
				ORDER BY pg.title, p.title',
					(int) $product_id
				),
				ARRAY_A
			);

			if ( empty( $results ) ) {
				return array();
			}

			// Group plans by plan group
			$grouped_plans = array();
			foreach ( $results as $plan ) {
				$group_id = absint( $plan['group_id'] );

				if ( ! isset( $grouped_plans[ $group_id ] ) ) {
					$grouped_plans[ $group_id ] = array(
						'group_id'   => $group_id,
						'group_name' => $plan['group_name'],
						'group_type' => $plan['group_type'],
						'plans'      => array(),
					);
				}

				$grouped_plans[ $group_id ]['plans'][] = $plan;
			}

			return $grouped_plans;
		}
	}

	/**
	 * Get variation name with attributes
	 *
	 * @param int $variation_id Variation ID
	 * @return string Formatted variation name
	 */
	private function get_variation_name( $variation_id ) {
		if ( 0 === $variation_id ) {
			return __( 'Product Level', 'sublium-subscriptions-for-woocommerce' );
		}

		$variation = wc_get_product( $variation_id );
		if ( ! $variation || ! $variation->is_type( 'variation' ) ) {
			/* translators: %d: variation ID */
			return sprintf( __( 'Variation #%d', 'sublium-subscriptions-for-woocommerce' ), $variation_id );
		}

		// Get variation attributes
		$attributes = $variation->get_attributes();
		if ( empty( $attributes ) ) {
			/* translators: %d: variation ID */
			return sprintf( __( 'Variation #%d', 'sublium-subscriptions-for-woocommerce' ), $variation_id );
		}

		// Format attributes
		$formatted_attributes = array();
		foreach ( $attributes as $key => $value ) {
			$taxonomy = str_replace( 'attribute_', '', $key );

			if ( taxonomy_exists( $taxonomy ) ) {
				$term = get_term_by( 'slug', $value, $taxonomy );
				if ( $term ) {
					$attribute_name         = wc_attribute_label( $taxonomy );
					$formatted_attributes[] = $attribute_name . ': ' . $term->name;
				} else {
					$formatted_attributes[] = ucfirst( str_replace( array( 'pa_', '_', '-' ), array( '', ' ', ' ' ), $taxonomy ) ) . ': ' . $value;
				}
			} else {
				$formatted_attributes[] = ucfirst( str_replace( array( 'pa_', '_', '-' ), array( '', ' ', ' ' ), $taxonomy ) ) . ': ' . $value;
			}
		}

		return implode( ', ', $formatted_attributes );
	}

	/**
	 * Get taxonomy-inherited plans (type=2) for a product
	 *
	 * @param \WC_Product $product The product
	 * @return array Array of plan data grouped by plan group with taxonomy information
	 */
	private function get_taxonomy_inherited_plans( $product ) {
		global $wpdb;

		$product_id = $product->get_id();
		$parent_id  = $product->get_parent_id();

		// For variations, use parent product ID
		if ( $parent_id > 0 ) {
			$product_id = $parent_id;
		}

		// Get product taxonomies
		$taxonomies = array( 'product_cat', 'product_tag', 'product_brand' );
		$term_ids   = array();

		foreach ( $taxonomies as $taxonomy ) {
			$terms = wp_get_object_terms( $product_id, $taxonomy, array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
				$term_ids = array_merge( $term_ids, $terms );
			}
		}

		if ( empty( $term_ids ) ) {
			return array();
		}

		$term_ids = array_unique( $term_ids );

		// Get excluded plans for this product
		$excluded_plans = get_post_meta( $product_id, 'sublium_wcs_excluded_plans', true );
		if ( ! is_array( $excluded_plans ) ) {
			$excluded_plans = array();
		}

		$plan_table           = esc_sql( $wpdb->prefix . 'sublium_wcs_plan' );
		$plan_group_table     = esc_sql( $wpdb->prefix . 'sublium_wcs_plan_group' );
		$plan_relations_table = esc_sql( $wpdb->prefix . 'sublium_wcs_plan_relations' );

		$term_ids_placeholder = implode( ',', array_fill( 0, count( $term_ids ), '%d' ) );

	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT DISTINCT
			p.id,
			p.title,
			p.type as plan_type,
			p.status as plan_status,
			p.billing_frequency,
			p.billing_interval,
			pr.oid as term_id,
			pr.status as relation_status,
			pr.data,
			pg.id as group_id,
			pg.title as group_name,
			pg.type as group_type
		FROM ' . esc_sql( $plan_relations_table ) . ' pr
		INNER JOIN ' . esc_sql( $plan_table ) . ' p ON pr.plan_id = p.id
		INNER JOIN ' . esc_sql( $plan_group_table ) . ' pg ON p.plan_group_id = pg.id
		WHERE pr.type = 2
		AND pr.oid IN (' . implode( ',', array_fill( 0, count( $term_ids ), '%d' ) ) . ')
		AND pr.status = 1
		ORDER BY pg.title, p.title',
				$term_ids
			),
			ARRAY_A
		); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( empty( $results ) ) {
			return array();
		}

		// Group plans by plan group
		$grouped_plans = array();
		foreach ( $results as $plan ) {
			$group_id = absint( $plan['group_id'] );
			$plan_id  = absint( $plan['id'] );

			// Get taxonomy information
			$term            = get_term( $plan['term_id'] );
			$taxonomy_source = __( 'Unknown', 'sublium-subscriptions-for-woocommerce' );

			if ( $term && ! is_wp_error( $term ) ) {
				$taxonomy_label = '';
				switch ( $term->taxonomy ) {
					case 'product_cat':
						$taxonomy_label = __( 'Category', 'sublium-subscriptions-for-woocommerce' );
						break;
					case 'product_tag':
						$taxonomy_label = __( 'Tag', 'sublium-subscriptions-for-woocommerce' );
						break;
					case 'product_brand':
						$taxonomy_label = __( 'Brand', 'sublium-subscriptions-for-woocommerce' );
						break;
				}
				$taxonomy_source = sprintf( '%s: %s', $taxonomy_label, $term->name );
			}

			$plan['taxonomy_source'] = $taxonomy_source;
			$plan['is_excluded']     = in_array( $plan_id, $excluded_plans, true );

			if ( ! isset( $grouped_plans[ $group_id ] ) ) {
				$grouped_plans[ $group_id ] = array(
					'group_id'   => $group_id,
					'group_name' => $plan['group_name'],
					'group_type' => $plan['group_type'],
					'plans'      => array(),
				);
			}

			$grouped_plans[ $group_id ]['plans'][] = $plan;
		}

		return $grouped_plans;
	}

	/**
	 * Get plan type display string
	 *
	 * @param int $plan_type Plan type
	 * @return string Formatted plan type
	 */
	public static function get_plan_type_string( $plan_type ) {
		$plan_type = absint( $plan_type );

		$plan_types = array(
			1 => __( 'Subscribe & Save', 'sublium-subscriptions-for-woocommerce' ),
			2 => __( 'Recurring', 'sublium-subscriptions-for-woocommerce' ),
			3 => __( 'Installment', 'sublium-subscriptions-for-woocommerce' ),
		);

		return isset( $plan_types[ $plan_type ] ) ? $plan_types[ $plan_type ] : __( 'Unknown', 'sublium-subscriptions-for-woocommerce' );
	}

	/**
	 * Get selling plan details (frequency description)
	 *
	 * @param int $plan_type Plan type (1=Subscribe & Save, 2=Recurring, 3=Installment)
	 * @param int $frequency Billing frequency
	 * @param int $interval Billing interval
	 * @return string Formatted selling plan
	 */
	public static function get_selling_plan_string( $plan_type, $frequency, $interval ) {
		$plan_type = absint( $plan_type );
		$cycle     = self::get_billing_cycle_string( $frequency, $interval );

		switch ( $plan_type ) {
			case 1: // Subscribe & Save
				return sprintf(
					/* translators: %s: billing cycle */
					__( 'Delivery Every %s', 'sublium-subscriptions-for-woocommerce' ),
					$cycle
				);

			case 2: // Recurring
				return sprintf(
					/* translators: %s: billing cycle */
					__( 'Delivery Every %s', 'sublium-subscriptions-for-woocommerce' ),
					$cycle
				);

			case 3: // Installment
				$interval = absint( $interval );
				if ( $interval > 1 ) {
					return sprintf(
						/* translators: 1: number of installments, 2: frequency period */
						__( '%1$d Installments Every %2$s', 'sublium-subscriptions-for-woocommerce' ),
						$interval,
						$cycle
					);
				}
				return sprintf(
					/* translators: %s: billing cycle */
					__( 'Installment Every %s', 'sublium-subscriptions-for-woocommerce' ),
					$cycle
				);

			default:
				return $cycle;
		}
	}

	/**
	 * Get price display from plan data
	 *
	 * @param array $plan Plan data
	 * @return string Formatted price
	 */
	public static function get_plan_price_display( $plan ) {
		$data = array();

		if ( ! empty( $plan['data'] ) ) {
			$data = is_string( $plan['data'] ) ? json_decode( $plan['data'], true ) : $plan['data'];
		}

		$plan_type = absint( $plan['plan_type'] );

		// For Subscribe & Save, show discount
		if ( 1 === $plan_type && ! empty( $data['discount_value'] ) ) {
			$discount_type = isset( $data['discount_type'] ) ? $data['discount_type'] : 'percentage';
			if ( 'percentage' === $discount_type ) {
				return sprintf( '%s%% off', $data['discount_value'] );
			} else {
				return wc_price( $data['discount_value'] ) . ' ' . __( 'off', 'sublium-subscriptions-for-woocommerce' );
			}
		}

		// For Recurring/Installment, show price if available
		if ( ! empty( $data['regular_price'] ) ) {
			return wc_price( $data['regular_price'] );
		}

		if ( ! empty( $data['sale_price'] ) ) {
			return wc_price( $data['sale_price'] );
		}

		return '-';
	}

	/**
	 * Get billing cycle display string
	 *
	 * @param int $frequency Billing frequency
	 * @param int $interval Billing interval
	 * @return string Formatted billing cycle
	 */
	public static function get_billing_cycle_string( $frequency, $interval ) {
		$frequency = absint( $frequency );
		$interval  = absint( $interval );

		// Validate frequency (must be 1-4)
		if ( $frequency < 1 || $frequency > 4 ) {
			return __( 'Invalid billing cycle', 'sublium-subscriptions-for-woocommerce' );
		}

		// Ensure interval is at least 1
		if ( $interval < 1 ) {
			$interval = 1;
		}

		$period_strings = array(
			1 => __( 'day', 'sublium-subscriptions-for-woocommerce' ),
			2 => __( 'week', 'sublium-subscriptions-for-woocommerce' ),
			3 => __( 'month', 'sublium-subscriptions-for-woocommerce' ),
			4 => __( 'year', 'sublium-subscriptions-for-woocommerce' ),
		);

		$period_strings_plural = array(
			1 => __( 'days', 'sublium-subscriptions-for-woocommerce' ),
			2 => __( 'weeks', 'sublium-subscriptions-for-woocommerce' ),
			3 => __( 'months', 'sublium-subscriptions-for-woocommerce' ),
			4 => __( 'years', 'sublium-subscriptions-for-woocommerce' ),
		);

		$period = $interval > 1 ? $period_strings_plural[ $frequency ] : $period_strings[ $frequency ];

		if ( $interval > 1 ) {
			return sprintf( '%d %s', $interval, $period );
		}

		return $period;
	}

	/**
	 * Save product meta data
	 *
	 * @param int $product_id Product ID
	 */
	public function save_product_meta( $product_id ) {
		// Check user capabilities
		if ( ! current_user_can( 'edit_product', $product_id ) ) {
			return;
		}

		$nonce = filter_input( INPUT_POST, 'woocommerce_meta_nonce', FILTER_SANITIZE_FULL_SPECIAL_CHARS );

		// Verify nonce
		if ( ! isset( $nonce ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), 'woocommerce_save_data' ) ) {
			return;
		}

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return;
		}

		// Handle "Allow One Time Purchase" checkbox
		// Checkbox is present = allow one time = don't disable one time
		// Checkbox is absent = don't allow one time = disable one time
		$allow_one_time = filter_input( INPUT_POST, 'sublium_allow_one_time', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		if ( ! empty( $allow_one_time ) ) {
			// Allow one time purchase - remove or set to false
			$product->delete_meta_data( 'sublium_wcs_disable_one_time' );
		} else {
			// Don't allow one time purchase - set to true
			$product->update_meta_data( 'sublium_wcs_disable_one_time', 'yes' );
		}

		$product->save();
	}

	/**
	 * Enqueue admin assets
	 *
	 * @param string $hook Current admin page hook
	 */
	public function enqueue_admin_assets( $hook ) {
		// Only load on product edit page
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}

		global $post;
		if ( ! $post || 'product' !== $post->post_type ) {
			return;
		}

		// Enqueue admin CSS
		$instance = \Sublium_WCS\Plugin::get_instance();
		wp_enqueue_style(
			'sublium-product-admin',
			$instance->url( 'admin/assets/css/admin.css' ),
			array(),
			SUBLIUM_WCS_VERSION
		);
	}
}
