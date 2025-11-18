<?php

namespace Sublium_WCS\Includes\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\API;
use Sublium_WCS\Includes\database\Groupplans;
use Sublium_WCS\Includes\database\Plan;
use Sublium_WCS\Includes\database\PlanRelations;
use Sublium_WCS\Includes\Helpers\Plan as PlanHelper;
use Sublium_WCS\Includes\Main\Plans;
use WP_REST_Server;

class PlansGroup extends API {
	/**
	 * Plans constructor.
	 */
	public function __construct() {
		$this->base = 'plans-group';
		parent::register_routes();

		// Taxonomy mapping API Routes
		// Get taxonomy mapping
		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<id>[\d]+)/taxonomy-mapping',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_taxonomy_mapping' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		// Save taxonomy mapping
		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<id>[\d]+)/taxonomy-mapping',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'save_taxonomy_mapping' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<id>[\d]+)/duplicate',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'duplicate_plan_group' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<id>[\d]+)/sort-order',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'update_plan_group_sort_order' );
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

		// Setup wizard API Route
		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/setup-wizard',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'setup_wizard' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		// Products API Routes
		// Get products mapping
		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<id>[\d]+)/products',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_products_mapping' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		// Add products mapping
		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<id>[\d]+)/products',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'add_products' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		// Update products mapping
		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<id>[\d]+)/products/(?P<productId>[\d]+)',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'save_product_plan_mapping' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		// Delete products mapping
		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/(?P<id>[\d]+)/products/(?P<productId>[\d]+)/delete',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'delete_products' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		// Products one time purchase setting API Routes
		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/check-product-plans/(?P<productId>[\d]+)/',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'check_product_plans' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/one-time-purchase/(?P<productId>[\d]+)/',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'update_one_time_purchase_setting' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);
	}

	/**
	 * Update plan group sort order
	 *
	 * @param $request
	 *
	 * @return mixed|\WP_Error
	 */
	public function update_plan_group_sort_order( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$id         = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;
		$plan_order = isset( $this->args['plan_order'] ) ? $this->sanitize_rest_args( $this->args['plan_order'], 'array' ) : array();

		if ( empty( $plan_order ) ) {
			return $this->error_response( __( 'Plan Order is required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$plan_group = new Groupplans();
		$plan       = $plan_group->get( $id );

		if ( empty( $plan ) ) {
			return $this->error_response( __( 'Plan Group not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$plan_data               = $plan['data'] ?? array();
		$plan_data['plan_order'] = $plan_order;
		$updated                 = $plan_group->update_single(
			$id,
			array(
				'data'           => wp_json_encode( $plan_data ),
				'updated_at'     => current_time( 'mysql' ),
				'updated_at_utc' => gmdate( 'Y-m-d H:i:s' ),
			),
			array( '%s', '%s', '%s' )
		);

		if ( ! $updated ) {
			return $this->error_response( __( 'Failed to update sort order', 'sublium-subscriptions-for-woocommerce' ) );
		}

		return $this->success_response( array(), __( 'Successfully updated Plan Group sort order', 'sublium-subscriptions-for-woocommerce' ) );
	}


	/**
	 * Get list of plans for the API
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_items( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$args      = array();
		$search    = isset( $this->args['search'] ) ? $this->sanitize_rest_args( $this->args['search'], 'string' ) : '';
		$limit     = isset( $this->args['limit'] ) ? $this->sanitize_rest_args( $this->args['limit'], 'int' ) : 10;
		$offset    = isset( $this->args['offset'] ) ? $this->sanitize_rest_args( $this->args['offset'], 'int' ) : 0;
		$order     = isset( $this->args['order'] ) ? $this->sanitize_rest_args( $this->args['order'], 'string' ) : 'DESC';
		$orderby   = isset( $this->args['orderby'] ) ? $this->sanitize_rest_args( $this->args['orderby'], 'string' ) : 'created_at';
		$plan_type = isset( $this->args['plan_type'] ) ? $this->sanitize_rest_args( $this->args['variant'], 'integer' ) : '';

		if ( ! empty( $search ) ) {
			$args['title'] = array(
				'operator' => 'LIKE',
				'value'    => '%' . $search . '%',
			);
		}

		$groups = new Groupplans();
		$plans  = $groups->read( $args, $limit, $offset, $orderby, $order );

		if ( empty( $plans ) ) {
			return $this->success_response( array(), __( 'No Plan Groups Found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$plans = $this->get_formatted_plan_group_data( $plans );

		$this->extra_data = array(
			'total'  => $groups->count( $args ),
			'limit'  => $limit,
			'offset' => $offset,
		);

		return $this->success_response( array( 'items' => $plans ), __( 'Successfully fetched PlanGroups', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Get a single plan group
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_item( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$id = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;

		$plan_group = new Groupplans();

		$plan_group = $plan_group->get( $id );

		if ( empty( $plan_group ) ) {
			return $this->error_response( __( 'Plan Group not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$planType      = PlanHelper::get_plan_types();
		$plan          = Plans::get_plan_class( $plan_group['type'] ?? 2 );
		$schema        = array();
		$default_value = array();
		if ( ! empty( $plan ) && method_exists( $plan, 'get_plan_schema' ) ) {
			$planTypeClass = new $plan();
			$schema        = $planTypeClass->get_plan_schema();
			$default_value = $planTypeClass->get_plan_default_value();
		}

		$group_sorted_data = $plan_group['data']['plan_order'] ?? array();
		$plan_sorted_data  = $this->get_sorted_plan_data( $plan_group['id'], $group_sorted_data );

		$plan_data = array(
			'id'            => $plan_group['id'],
			'title'         => $plan_group['title'],
			'type'          => $plan_group['type'] ?? 2,
			'type_label'    => $planType[ $plan_group['type'] ?? 2 ]['name'],
			'product_type'  => $plan_group['product_type'] ?? 1,
			'created_on'    => $plan_group['created_at'],
			'updated_on'    => $plan_group['updated_at'],
			'schema'        => $schema,
			'default_value' => $default_value,
			'plans'         => $plan_sorted_data,
		);

		return $this->success_response( array( 'items' => $plan_data ), __( 'Successfully fetched Plan Group', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Get formatted plan groups data for listing API
	 *
	 * @param int   $group_id
	 * @param array $group_sorted_data
	 *
	 * @return array
	 */
	public function get_sorted_plan_data( $group_id, $group_sorted_data ) {

		if ( empty( $group_id ) ) {
			return array();
		}

		$plan_sorted_data = array();
		$plan_group_data  = $this->get_selected_plans( $group_id );

		if ( ! empty( $group_sorted_data ) ) {
			foreach ( $group_sorted_data as $plan_id ) {
				if ( isset( $plan_group_data[ $plan_id ] ) ) {
					$plan_sorted_data[] = $plan_group_data[ $plan_id ];
				}
			}
		} else {
			$plan_sorted_data = array_values( $plan_group_data );
		}

		return $plan_sorted_data;
	}

	/**
	 * Create a plan group
	 * Adds a default plan to the plan group
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function create_item( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$title             = isset( $this->args['title'] ) ? $this->sanitize_rest_args( $this->args['title'], 'string' ) : '';
		$type              = isset( $this->args['type'] ) ? $this->sanitize_rest_args( $this->args['type'], 'int' ) : 2;
		$product_type      = isset( $this->args['product_type'] ) ? $this->sanitize_rest_args( $this->args['product_type'], 'int' ) : 1;
		$is_wizard         = isset( $this->args['is_wizard'] ) ? $this->sanitize_rest_args( $this->args['is_wizard'], 'bool' ) : false;
		$billing_length    = isset( $this->args['billing_length'] ) ? $this->sanitize_rest_args( $this->args['billing_length'], 'int' ) : 0;
		$billing_frequency = isset( $this->args['billing_frequency'] ) ? $this->sanitize_rest_args( $this->args['billing_frequency'], 'int' ) : 0;
		$billing_interval  = isset( $this->args['billing_interval'] ) ? $this->sanitize_rest_args( $this->args['billing_interval'], 'int' ) : 0;
		$plan_title        = isset( $this->args['plan_title'] ) ? $this->sanitize_rest_args( $this->args['plan_title'], 'string' ) : '';
		$data              = new Groupplans();

		$group_data = array(
			'title'        => $title,
			'type'         => $type,
			'product_type' => $product_type,
		);

		$created = $data->create( $group_data );

		if ( ! $created ) {
			return $this->error_response( __( 'Failed to create', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$default_plan = new Plan();

		$plan_data = array(
			'plan_group_id' => $created,
			'title'         => $plan_title,
			'type'          => $type,
		);

		if ( $is_wizard && ( ! empty( $billing_length ) || ! empty( $billing_frequency ) || ! empty( $billing_interval ) ) ) {
			$plan_data['billing_frequency'] = $billing_frequency;
			$plan_data['billing_interval']  = $billing_interval;
			if ( empty( $plan_data['title'] ) ) {
				$plan_data['title'] = $title . ' ' . __( 'Default Plan', 'sublium-subscriptions-for-woocommerce' );
			}
		} else {
			$plan_data['billing_frequency'] = 1;
			$plan_data['billing_interval']  = 3;
			$plan_data['title']             = __( 'Every Month', 'sublium-subscriptions-for-woocommerce' );
			if ( absint( $type ) === 1 ) {
				$plan_data['display_summary'] = __( 'Shipped monthly', 'sublium-subscriptions-for-woocommerce' );
			} elseif ( absint( $type ) === 2 ) {
				$plan_data['display_summary'] = __( 'Billed monthly', 'sublium-subscriptions-for-woocommerce' );
			}
			if ( absint( $type ) === 3 ) {
				$plan_data['billing_length']  = 2;
				$plan_data['title']           = __( 'Pay in 2 Parts', 'sublium-subscriptions-for-woocommerce' );
				$plan_data['display_summary'] = __( 'Pay {{full_amount}} in {{installment_amount}} X 2 monthly payments', 'sublium-subscriptions-for-woocommerce' );
			}
		}

		$plan_data  = $this->get_formatted_db_update_data( $plan_data );
		$final_data = array_merge(
			$plan_data['data'],
			array(
				'plan_group_id' => $created,
				'type'          => $type,
				'status'        => 0,
			)
		);
		$gid        = $default_plan->create( $final_data );

		$data->update_single( $created, array( 'data' => wp_json_encode( array( 'plan_order' => array( (string) $gid ) ) ) ) );

		return $this->success_response( array( 'id' => $created ), __( 'Plan Group Created Successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Setup wizard for creating plan group with plan and relations in one request
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function setup_wizard( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		// Extract and sanitize request parameters
		$title             = isset( $this->args['title'] ) ? $this->sanitize_rest_args( $this->args['title'], 'string' ) : '';
		$type              = isset( $this->args['type'] ) ? $this->sanitize_rest_args( $this->args['type'], 'int' ) : 2;
		$product_type      = isset( $this->args['product_type'] ) ? $this->sanitize_rest_args( $this->args['product_type'], 'int' ) : 1;
		$billing_length    = isset( $this->args['billing_length'] ) ? $this->sanitize_rest_args( $this->args['billing_length'], 'int' ) : 0;
		$billing_frequency = isset( $this->args['billing_frequency'] ) ? $this->sanitize_rest_args( $this->args['billing_frequency'], 'int' ) : 1;
		$billing_interval  = isset( $this->args['billing_interval'] ) ? $this->sanitize_rest_args( $this->args['billing_interval'], 'int' ) : 3;
		$plan_title        = isset( $this->args['plan_title'] ) ? $this->sanitize_rest_args( $this->args['plan_title'], 'string' ) : '';
		$products          = isset( $this->args['products'] ) ? $this->args['products'] : array();
		$data              = isset( $this->args['data'] ) ? $this->args['data'] : array();

		// Validate required fields
		if ( empty( $title ) ) {
			return $this->error_response( __( 'Plan group title is required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		if ( empty( $plan_title ) ) {
			$plan_title = $title . ' ' . __( 'Default Plan', 'sublium-subscriptions-for-woocommerce' );
		}

		// Create plan group
		$groupplans = new Groupplans();
		$group_data = array(
			'title'        => $title,
			'type'         => $type,
			'product_type' => $product_type,
		);

		$plan_group_id = $groupplans->create( $group_data );

		if ( ! $plan_group_id ) {
			return $this->error_response( __( 'Failed to create plan group', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Create plan
		$plan_db   = new Plan();
		$plan_data = array(
			'plan_group_id'     => $plan_group_id,
			'title'             => $plan_title,
			'type'              => $type,
			'billing_length'    => $billing_length,
			'billing_frequency' => $billing_frequency,
			'billing_interval'  => $billing_interval,
		);

		$plan_data  = $this->get_formatted_db_update_data( $plan_data );
		$final_data = array_merge(
			$plan_data['data'],
			array(
				'plan_group_id' => $plan_group_id,
				'type'          => $type,
				'status'        => 0,
			)
		);

		$plan_id = $plan_db->create( $final_data );

		if ( ! $plan_id ) {
			return $this->error_response( __( 'Failed to create plan', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Update plan group data with plan order
		$groupplans->update_single( $plan_group_id, array( 'data' => wp_json_encode( array( 'plan_order' => array( (string) $plan_id ) ) ) ) );

		// Initialize plan relations
		$plan_relations = new PlanRelations();

		// Handle product relations based on product_type
		if ( 1 === absint( $product_type ) ) {
			// Specific products (product_type = 1)
			if ( ! empty( $products ) && is_array( $products ) ) {
				foreach ( $products as $product_item ) {
					if ( ! is_array( $product_item ) ) {
						continue;
					}

					$product_id       = isset( $product_item['id'] ) ? absint( $product_item['id'] ) : 0;
					$product_type_str = isset( $product_item['type'] ) ? $product_item['type'] : 'simple';
					$allow_one_time   = isset( $product_item['allow_one_time'] ) ? $product_item['allow_one_time'] : false;
					if ( empty( $product_id ) ) {
						continue;
					}

					// Handle simple products
					if ( 'simple' === $product_type_str && isset( $product_item['plan_data'] ) && is_array( $product_item['plan_data'] ) ) {
						foreach ( $product_item['plan_data'] as $plan_relation ) {
							if ( ! is_array( $plan_relation ) ) {
								continue;
							}

							$oid    = isset( $plan_relation['oid'] ) ? absint( $plan_relation['oid'] ) : $product_id;
							$vid    = isset( $plan_relation['vid'] ) ? absint( $plan_relation['vid'] ) : 0;
							$status = isset( $plan_relation['status'] ) && true === $plan_relation['status'] ? 1 : 0;

							// Build data array (exclude fields that are separate columns)
							$data_fields = array_diff_key(
								$plan_relation,
								array_flip( array( 'plan_id', 'oid', 'vid', 'status', 'type', 'created_at', 'updated_at', 'created_at_utc', 'updated_at_utc' ) )
							);

							$relation_record = array(
								'plan_id' => $plan_id,
								'oid'     => $oid,
								'vid'     => $vid,
								'type'    => 1,
								'status'  => $status,
								'data'    => $data_fields,
							);

							$plan_relations->create( $relation_record );
						}
					} elseif ( 'variable' === $product_type_str && isset( $product_item['plandata'] ) && is_array( $product_item['plandata'] ) ) {
						// Handle variable products
						foreach ( $product_item['plandata'] as $variation_id => $plan_relations_array ) {
							if ( ! is_array( $plan_relations_array ) ) {
								continue;
							}

							foreach ( $plan_relations_array as $plan_relation ) {
								if ( ! is_array( $plan_relation ) ) {
									continue;
								}

								$oid    = isset( $plan_relation['oid'] ) ? absint( $plan_relation['oid'] ) : $product_id;
								$vid    = isset( $plan_relation['vid'] ) ? absint( $plan_relation['vid'] ) : absint( $variation_id );
								$status = isset( $plan_relation['status'] ) && true === $plan_relation['status'] ? 1 : 0;

								// Build data array (exclude fields that are separate columns)
								$data_fields = array_diff_key(
									$plan_relation,
									array_flip( array( 'plan_id', 'oid', 'vid', 'status', 'type', 'created_at', 'updated_at', 'created_at_utc', 'updated_at_utc' ) )
								);

								$relation_record = array(
									'plan_id' => $plan_id,
									'oid'     => $oid,
									'vid'     => $vid,
									'type'    => 1,
									'status'  => $status,
									'data'    => $data_fields,
								);

								$plan_relations->create( $relation_record );
							}
						}
					}
					if ( ! $allow_one_time ) {
						// Disable one-time purchase - set to true
						update_post_meta( $product_id, 'sublium_wcs_disable_one_time', true );
					}
				}
			}
		} elseif ( 2 === absint( $product_type ) ) {
			// Taxonomy-based products (product_type = 2)
			$categories       = isset( $data['categories'] ) ? $data['categories'] : array();
			$tags             = isset( $data['tags'] ) ? $data['tags'] : array();
			$brands           = isset( $data['brands'] ) ? $data['brands'] : array();
			$exclude_products = isset( $data['exclude_product'] ) ? $data['exclude_product'] : array();

			// Process categories
			if ( ! empty( $categories ) && is_array( $categories ) ) {
				foreach ( $categories as $category ) {
					if ( ! is_array( $category ) ) {
						continue;
					}

					$category_id = isset( $category['id'] ) ? absint( $category['id'] ) : ( isset( $category['key'] ) ? absint( $category['key'] ) : 0 );

					if ( empty( $category_id ) ) {
						continue;
					}

					$relation_record = array(
						'plan_id' => $plan_id,
						'type'    => 2,
						'status'  => 1,
						'oid'     => $category_id,
						'vid'     => 0,
						'data'    => '',
					);

					$plan_relations->create( $relation_record );
				}
			}

			// Process tags
			if ( ! empty( $tags ) && is_array( $tags ) ) {
				foreach ( $tags as $tag ) {
					if ( ! is_array( $tag ) ) {
						continue;
					}

					$tag_id = isset( $tag['id'] ) ? absint( $tag['id'] ) : ( isset( $tag['key'] ) ? absint( $tag['key'] ) : 0 );

					if ( empty( $tag_id ) ) {
						continue;
					}

					$relation_record = array(
						'plan_id' => $plan_id,
						'type'    => 2,
						'status'  => 1,
						'oid'     => $tag_id,
						'vid'     => 0,
						'data'    => '',
					);

					$plan_relations->create( $relation_record );
				}
			}

			// Process brands
			if ( ! empty( $brands ) && is_array( $brands ) ) {
				foreach ( $brands as $brand ) {
					if ( ! is_array( $brand ) ) {
						continue;
					}

					$brand_id = isset( $brand['id'] ) ? absint( $brand['id'] ) : ( isset( $brand['key'] ) ? absint( $brand['key'] ) : 0 );

					if ( empty( $brand_id ) ) {
						continue;
					}

					$relation_record = array(
						'plan_id' => $plan_id,
						'type'    => 2,
						'status'  => 1,
						'oid'     => $brand_id,
						'vid'     => 0,
						'data'    => '',
					);

					$plan_relations->create( $relation_record );
				}
			}

			// Handle excluded products
			if ( ! empty( $exclude_products ) && is_array( $exclude_products ) ) {
				$excluded_product_ids = array();

				foreach ( $exclude_products as $exclude_product ) {
					if ( ! is_array( $exclude_product ) ) {
						continue;
					}

					$exclude_product_id = isset( $exclude_product['id'] ) ? absint( $exclude_product['id'] ) : ( isset( $exclude_product['key'] ) ? absint( $exclude_product['key'] ) : 0 );

					if ( empty( $exclude_product_id ) ) {
						continue;
					}

					$excluded_product_ids[] = $exclude_product_id;

					// Update product meta
					$existing_excluded = get_post_meta( $exclude_product_id, 'sublium_wcs_excluded_plans', true );
					if ( ! is_array( $existing_excluded ) ) {
						$existing_excluded = array();
					}

					if ( ! in_array( $plan_id, $existing_excluded, true ) ) {
						$existing_excluded[] = $plan_id;
					}

					update_post_meta( $exclude_product_id, 'sublium_wcs_excluded_plans', array_values( $existing_excluded ) );
				}

				// Update plan data with excluded products
				if ( ! empty( $excluded_product_ids ) ) {
					$current_plan_data                     = $plan_db->get( $plan_id );
					$plan_data_column                      = $current_plan_data['data'];
					$plan_data_column['excluded_products'] = $excluded_product_ids;

					$plan_db->update_single(
						$plan_id,
						array(
							'data'           => wp_json_encode( $plan_data_column ),
							'updated_at'     => current_time( 'mysql' ),
							'updated_at_utc' => gmdate( 'Y-m-d H:i:s' ),
						),
						array( '%s', '%s', '%s' )
					);
				}
			}
		}

		// Clear product index cache
		\Sublium_WCS\Includes\Helpers\ProductIndex::clear_all_index_data();

		return $this->success_response(
			array( 'id' => $plan_group_id ),
			__( 'Plan Group created successfully via wizard', 'sublium-subscriptions-for-woocommerce' )
		);
	}

	/**
	 * Update a plan group
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function update_item( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$id           = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;
		$title        = isset( $this->args['title'] ) ? $this->sanitize_rest_args( $this->args['title'], 'string' ) : '';
		$product_type = isset( $this->args['product_type'] ) ? $this->sanitize_rest_args( $this->args['product_type'], 'int' ) : null;
		$plans        = isset( $this->args['plans'] ) ? $this->args['plans'] : array();

		if ( empty( $id ) ) {
			return $this->error_response( __( 'Plan Group ID is required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$group = new Groupplans();

		$data = $group->get( $id );

		if ( empty( $data ) ) {
			return $this->error_response( __( 'Plan Group not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		unset( $data['id'] );

		// Making plangroup data to save
		if ( ! empty( $title ) ) {
			$data['title'] = $title;
		}
		$data['updated_at']     = current_time( 'mysql' );
		$data['updated_at_utc'] = gmdate( 'Y-m-d H:i:s' );

		if ( null !== $product_type ) {
			$data['product_type'] = $product_type;
		}
		$extra_data = array_diff_key(
			$this->args,
			array_flip(
				array(
					'id',
					'title',
					'plans',
					'type',
					'product_type',
					'files',
					'_locale',
				)
			)
		);

		$data['data'] = ! empty( $extra_data ) ? $extra_data : '';

		$plan_order   = array();
		$new_plan_ids = array();

		if ( ! empty( $plans ) ) {
			// Update the plans
			$plans_obj            = new Plan();
			$group_existing_plans = $plans_obj->read( array( 'plan_group_id' => $id ), 0 );

			$group_existing_plans = array_map(
				function ( $plan ) {
					return $plan['id'];
				},
				$group_existing_plans
			);

			foreach ( $plans as $plan ) {
				$plan_id = (int) ( $plan['id'] ) ?? 0;

				$formatted_data = $this->get_formatted_db_update_data( $plan );

				if ( empty( $plan_id ) || absint( $plan_id ) !== absint( $plan['id'] ) ) {
					$plandata                  = $formatted_data['data'];
					$plandata['plan_group_id'] = $id;
					$plandata['type']          = $data['type'] ?? 2;
					$plandata['status']        = 0;
					$created_id                = $plans_obj->create( $plandata );
					if ( ! empty( $created_id ) ) {
						$plan_order[]   = (string) $created_id;
						$new_plan_ids[] = $created_id;
					}
				} else {
					$plandata                   = $formatted_data['data'];
					$formats                    = $formatted_data['format'];
					$plandata['updated_at']     = current_time( 'mysql' );
					$plandata['updated_at_utc'] = gmdate( 'Y-m-d H:i:s' );
					array_push( $formats, '%s', '%s' );
					$plans_obj->update_single( $plan_id, $plandata, $formats );
					$plan_order[] = (string) $plan_id;
					// Remove the plan from the existing plans array
					if ( in_array( $plan_id, $group_existing_plans ) ) { //phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict
						unset( $group_existing_plans[ array_search( $plan_id, $group_existing_plans ) ] ); //phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict
					}
				}
			}

			if ( ! empty( $group_existing_plans ) ) {
				foreach ( $group_existing_plans as $group_existing_plan ) {
					$plans_obj->delete( $group_existing_plan );
				}
			}

			// If new plans were added, create relations for existing products
			if ( ! empty( $new_plan_ids ) ) {
				$this->create_relations_for_new_plans( $id, $new_plan_ids );
			}

			if ( ! empty( $data['data'] ) && is_array( $data['data'] ) ) {
				$data['data']['plan_order'] = $plan_order;
			} else {
				$data['data'] = array(
					'plan_order' => $plan_order,
				);
			}

			$data = $group->map_data_types( $data, true );

			// Update the plan group
			$updated = $group->update_single( $id, $data, $group->get_formats( $data ) );

			if ( ! $updated ) {
				return $this->error_response( __( 'Failed to update', 'sublium-subscriptions-for-woocommerce' ) );
			}
		}

		/** Clear products plan data on update */
		\Sublium_WCS\Includes\Helpers\ProductIndex::clear_all_index_data();
		$new_plan_data = $this->get_sorted_plan_data( $id, $plan_order );

		return $this->success_response( array( 'plans' => $new_plan_data ), __( 'Plan Group Updated Successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Delete a plan group
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function delete_item( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$id = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;

		if ( empty( $id ) ) {
			return $this->error_response( __( 'Plan Group ID is required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Get all plans for this plan group (before deletion)
		$plans_obj = new Plan();
		$plans     = $plans_obj->read( array( 'plan_group_id' => $id ), 0 );
		$plan_ids  = array();

		if ( ! empty( $plans ) ) {
			// Get all plan IDs
			$plan_ids = array_column( $plans, 'id' );
		}

		// Delete the plan group (CASCADE will delete plans at DB level)
		$data    = new Groupplans();
		$deleted = $data->delete( $id );

		if ( ! $deleted ) {
			return $this->error_response( __( 'Failed to delete', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Delete plan relations (CASCADE doesn't trigger Plan::delete() method)
		if ( ! empty( $plan_ids ) ) {
			$plan_relations = new PlanRelations();
			$plan_relations->delete_by_plan_ids( $plan_ids );
		}

		// Clear product index cache
		\Sublium_WCS\Includes\Helpers\ProductIndex::clear_all_index_data();

		return $this->success_response( array(), __( 'Plan Group Deleted Successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Get formatted plan groups data for listing API
	 *
	 * @param array $data
	 * @param int   $total_product
	 *
	 * @return array
	 */
	public function get_formatted_plan_group_data( $data = array() ) {
		$planType       = PlanHelper::get_plan_types();
		$formatted_data = array();
		// $total_products_arr = array();
		foreach ( $data as $plan_group ) {
			// if ( isset( $total_products_arr[ $plan_group['type'] ] ) ) {
			// $total_product = $total_products_arr[ $plan_group['type'] ];
			// } else {
			// $total_product                             = WC::get_filtered_products( array(), '', array(), 10, 1, array(), true, false, $plan_group['type'] );
			// $total_products_arr[ $plan_group['type'] ] = $total_product;
			// }

			$formatted_data[] = array(
				'id'            => $plan_group['id'],
				'title'         => $plan_group['title'],
				'type'          => $plan_group['type'] ?? 2,
				'type_label'    => $planType[ $plan_group['type'] ?? 2 ]['name'],
				'product_type'  => $plan_group['product_type'] ?? 1,
				'created_on'    => $plan_group['created_at'],
				'updated_on'    => $plan_group['updated_at'],
				'tags'          => $this->get_list_tags( $plan_group ),
				// 'subItems'   => array_values( $this->get_selected_plans( $plan_group['id'] ) ),
				'plan_order'    => $plan_group['data']['plan_order'] ?? array(),
				'plan_count'    => $this->get_group_plans_count( intval( $plan_group['id'] ) ),
				'product_count' => 1,
			);
		}

		return $formatted_data;
	}


	/**
	 * Get plan count in grou
	 *
	 * @param int $group_id
	 *
	 * @return int
	 */
	public function get_group_plans_count( $group_id = 0 ) {
		if ( empty( $group_id ) ) {
			return 0;
		}
		$plans       = new Plan();
		$plans_count = $plans->count(
			array(
				'plan_group_id' => $group_id,
			)
		);

		return intval( $plans_count );
	}


	/**
	 * Get list of tags for the plan group
	 * content: {{TEXT}}
	 * type: {{TAG TYPE}} => is-primary, is-primary-filled, is-secondary, is-tertiary, is-warning, is-warning-filled, is-success, is-success-filled, is-danger, is-brown, is-black, pro-tag
	 *
	 * @param $plan_group_data
	 * @param $total_product
	 *
	 * @return array
	 */
	public function get_list_tags( $plan_group_data, $total_product = 0 ) {
		$tags = array();

		if ( ! empty( $plan_group_data['type'] ) ) {
			$planType = PlanHelper::get_plan_types();
			$tags[]   = array(
				'content' => $planType[ $plan_group_data['type'] ]['name'],
				'type'    => 'default',
			);
		}
		// $products_count = $this->get_group_products_count( $plan_group_data, $total_product );

		// if ( ! empty( $products_count ) ) {
		// $tags[] = array(
		// 'content' => $products_count . ' ' . sprintf( _n( 'Product', 'Products', $products_count, 'sublium-subscriptions-for-woocommerce' ), $products_count ),
		// 'type'    => '',
		// );
		// }

		return $tags;
	}

	/**
	 * Get group products count
	 *
	 * @param array   $plan_group_data
	 * @param integer $total_product
	 *
	 * @return int
	 */
	public function get_group_products_count( $plan_group_data, $total_product = 0 ) {
		// Products are now managed through plan_relations table
		// Return 0 as default since we can't determine count without querying plan_relations
		return 0;
	}

	/**
	 * Get selected plans for the plan group
	 *
	 * @param $plan_group_id
	 *
	 * @return array
	 */
	public function get_selected_plans( $plan_group_id ) {
		$plans = new Plan();
		$plans = $plans->read(
			array(
				'plan_group_id' => $plan_group_id,
			),
			0
		);

		if ( empty( $plans ) ) {
			return array();
		}
		$formatted_data = array();
		foreach ( $plans as $plan ) {
			if ( ! empty( $plan ) ) {
				$formatted_data[ $plan['id'] ] = $this->get_formatted_plan_data( $plan );
			}
		}

		return $formatted_data;
	}

	/**
	 * Get formatted plan data
	 *
	 * @param $plan_data
	 *
	 * @return array
	 */
	public function get_formatted_plan_data( $plan_data ) {
		if ( empty( $plan_data ) ) {
			return array();
		}

		$data = array();

		foreach ( $plan_data as $key => $value ) {
			if ( in_array(
				$key,
				array(
					'created_at',
					'created_at_utc',
					'updated_at',
					'updated_at_utc',
				),
				true
			) ) {
				continue;
			}

			if ( is_array( $value ) ) {
				$data = array_merge( $data, $value );
			} else {
				$data[ $key ] = $value;
			}
		}

		return $data;
	}

	/**
	 * Form db data to update
	 *
	 * @param $data
	 *
	 * @return array
	 */
	public function get_formatted_db_update_data( $data ) {
		if ( isset( $data['type'] ) ) {
			$plan = Plans::get_plan_class( $data['type'] ?? 2 );
			if ( ! empty( $plan ) && method_exists( $plan, 'get_plan_schema' ) ) {
				$planTypeClass = new $plan();
				$default_value = $planTypeClass->get_plan_default_value() ?? array();
				$data          = array_merge( $default_value, $data );
			}
		}

		$plan_id = isset( $data['id'] ) ? (int) ( $data['id'] ) : 0;

		$formatted_data = array();
		$format         = array();
		// title
		if ( isset( $data['title'] ) ) {
			$formatted_data['title'] = $data['title'];
			$format[]                = '%s';
		}
		// billing_frequency
		if ( isset( $data['billing_frequency'] ) ) {
			$formatted_data['billing_frequency'] = (int) ( $data['billing_frequency'] );
			$format[]                            = '%d';
		}
		// billing_interval
		if ( isset( $data['billing_interval'] ) ) {
			$formatted_data['billing_interval'] = (int) ( $data['billing_interval'] );
			$format[]                           = '%d';
		}
		// billing_length
		if ( isset( $data['billing_length'] ) ) {
			$formatted_data['billing_length'] = (int) ( $data['billing_length'] );
			$format[]                         = '%d';
		}
		// signup_fee
		if ( isset( $data['signup_fee_type'] ) || isset( $data['signup_amount'] ) ) {
			$signup_fee                   = array(
				'signup_fee_type' => $data['signup_fee_type'] ?? 'fixed_amount',
				'signup_amount'   => $data['signup_amount'] ?? 0,
			);
			$formatted_data['signup_fee'] = ! empty( $plan_id ) ? wp_json_encode( $signup_fee ) : $signup_fee;
			$format[]                     = '%s';
		}
		// status
		if ( isset( $data['status'] ) ) {
			$formatted_data['status'] = (int) ( $data['status'] );
			$format[]                 = '%d';
		}
		// offer
		if ( isset( $data['price_type'] ) || isset( $data['discount_type'] ) || isset( $data['discount_value'] ) ) {
			$offer                   = array(
				'price_type'     => 'default',
				'discount_type'  => $data['discount_type'] ?? 'percentage',
				'discount_value' => $data['discount_value'] ?? 0,
			);
			$formatted_data['offer'] = ! empty( $plan_id ) ? wp_json_encode( $offer ) : $offer;

			$format[] = '%s';
		}
		// prepaid
		if ( isset( $data['prepaid'] ) ) {
			$formatted_data['prepaid'] = (int) ( $data['prepaid'] );
			$format[]                  = '%d';
		}
		// free_trial
		if ( isset( $data['free_trial'] ) ) {
			$formatted_data['free_trial'] = (int) ( $data['free_trial'] );
			$format[]                     = '%d';
		}

		// free_gift
		if ( isset( $data['free_gift_event'] ) || isset( $data['free_gift_products'] ) ) {
			$free_gift                   = array(
				'free_gift_event'    => $data['free_gift_event'] ?? '',
				'free_gift_products' => $data['free_gift_products'] ?? '',
			);
			$formatted_data['free_gift'] = ! empty( $plan_id ) ? wp_json_encode( $free_gift ) : $free_gift;
			$format[]                    = '%s';
		}
		// get extra data
		$extra_data = array_diff_key(
			$data,
			array_flip(
				array(
					'id',
					'title',
					'billing_frequency',
					'billing_interval',
					'billing_length',
					'free_gift_event',
					'free_gift_products',
					'files',
					'created_at',
					'created_at_utc',
					'updated_at',
					'updated_at_utc',
					'created_by',
					'data',
					'offer',
					'status',
					'type',
					'free_trial',
					'free_gift',
					'prepaid',
					'price_type',
					'signup_fee',
					'signup_amount',
					'signup_fee_type',
					'discount_type',
					'discount_value',
					'data',
					'plan_group_id',
					'id',
				)
			)
		);

		// set data value
		if ( ! empty( $extra_data ) ) {
			$formatted_data['data'] = ! empty( $plan_id ) ? wp_json_encode( $extra_data ) : $extra_data;
		} else {
			$formatted_data['data'] = '';
		}
		$format[] = '%s';

		return array(
			'data'   => $formatted_data,
			'format' => $format,
		);
	}

	/**
	 * Duplicate a plan group
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function duplicate_plan_group( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$id = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;
		if ( empty( $id ) ) {
			return $this->error_response( __( 'Plan Group ID is required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$group = new Groupplans();

		$data = $group->get( $id );

		if ( empty( $data ) ) {
			return $this->error_response( __( 'Plan Group not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$group_data = $data;
		unset( $group_data['id'] );
		$group_data['title']          = $data['title'] . ' (' . __( 'Copy', 'sublium-subscriptions-for-woocommerce' ) . ')';
		$group_data['created_at']     = current_time( 'mysql' );
		$group_data['created_at_utc'] = gmdate( 'Y-m-d H:i:s' );
		$group_data['updated_at']     = current_time( 'mysql' );
		$group_data['updated_at_utc'] = gmdate( 'Y-m-d H:i:s' );

		$new_group_id = $group->create( $group_data );

		if ( empty( $new_group_id ) ) {
			return $this->error_response( __( 'Failed to duplicate Plan Group', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$plan_order = isset( $group_data['data'] ) && isset( $group_data['data']['plan_order'] ) ? $group_data['data']['plan_order'] : array();

		/** Group plan data */
		$plan_obj = new Plan();
		$plans    = $plan_obj->read(
			array(
				'plan_group_id' => $data['id'],
			),
			0
		);

		if ( empty( $plans ) ) {
			return $this->success_response( array(), __( 'Plan Group Duplicated Successfully', 'sublium-subscriptions-for-woocommerce' ) );
		}

		foreach ( $plans as $key => $plan ) {
			$plan_data = $plan;
			unset( $plan_data['id'] );
			$plan_data['plan_group_id']  = $new_group_id;
			$plan_data['title']          = $plan['title'] . ' (' . __( 'Copy', 'sublium-subscriptions-for-woocommerce' ) . ')';
			$plan_data['status']         = 0;
			$plan_data['created_at']     = current_time( 'mysql' );
			$plan_data['created_at_utc'] = gmdate( 'Y-m-d H:i:s' );
			$plan_data['updated_at']     = current_time( 'mysql' );
			$plan_data['updated_at_utc'] = gmdate( 'Y-m-d H:i:s' );

			$new_plan_id = $plan_obj->create( $plan_data );

			$plan_order = array_map(
				function ( $id ) use ( $new_plan_id, $plan ) {
					if ( $id === $plan['id'] ) {
							return $new_plan_id;
					}

					return $id;
				},
				$plan_order
			);

			$plans[ $key ] = $plan_data;
		}
		$new_group_data               = is_array( $group_data['data'] ) ? $group_data['data'] : array();
		$new_group_data['plan_order'] = $plan_order;

		$group->update_single( $new_group_id, array( 'data' => $new_group_data ) );

		return $this->success_response( array(), __( 'Plan Group Duplicated Successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Bulk delete plan groups
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function bulk_delete( $request ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$ids = isset( $this->args['ids'] ) ? $this->sanitize_rest_args( $this->args['ids'], 'array' ) : 0;
		if ( empty( $ids ) ) {
			return $this->error_response( __( 'No subscription id provided', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Collect all plan IDs before deletion (CASCADE won't trigger Plan::delete())
		$plans_obj    = new Plan();
		$all_plan_ids = array();

		foreach ( $ids as $plan_group_id ) {
			$plan_group_id = absint( $plan_group_id );
			if ( empty( $plan_group_id ) ) {
				continue;
			}

			// Get plans for this plan group
			$plans = $plans_obj->read( array( 'plan_group_id' => $plan_group_id ), 0 );
			if ( ! empty( $plans ) ) {
				foreach ( $plans as $plan ) {
					$all_plan_ids[] = $plan['id'];
				}
			}
		}

		// Delete the plan groups (CASCADE will delete plans at DB level)
		$plan_group = new Groupplans();
		$deleted    = $plan_group->bulk_delete( $ids );

		if ( ! $deleted ) {
			return $this->error_response( __( 'Failed to delete', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Delete plan relations (CASCADE doesn't trigger Plan::delete() method)
		if ( ! empty( $all_plan_ids ) ) {
			$plan_relations = new PlanRelations();
			$plan_relations->delete_by_plan_ids( $all_plan_ids );
		}

		// Clear product index cache
		\Sublium_WCS\Includes\Helpers\ProductIndex::clear_all_index_data();

		return $this->success_response( array(), __( 'Successfully deleted plan groups', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Get products mapping with selling plans
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_products_mapping( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$plan_group_id = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;
		$offset        = isset( $this->args['offset'] ) ? $this->sanitize_rest_args( $this->args['offset'], 'int' ) : 0;
		$limit         = isset( $this->args['limit'] ) ? $this->sanitize_rest_args( $this->args['limit'], 'int' ) : 10;

		if ( empty( $plan_group_id ) ) {
			return $this->error_response( __( 'Plan Group ID is required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Get plan group
		$plan_group = new Groupplans();
		$group_data = $plan_group->get( $plan_group_id );

		if ( empty( $group_data ) ) {
			return $this->error_response( __( 'Plan Group not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Extract plan order for sorting
		$plan_order = $group_data['data']['plan_order'] ?? array();

		// Fetch plans for the group
		$plans     = new Plan();
		$plan_data = $plans->read( array( 'plan_group_id' => $plan_group_id ), 0 );

		if ( empty( $plan_data ) ) {
			$this->extra_data = array(
				'total'  => 0,
				'limit'  => $limit,
				'offset' => $offset,
			);
			return $this->success_response( array( 'items' => array() ), __( 'No plans found for this plan group', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Get distinct product IDs from plan_relations with limit and offset, ordered by created_at DESC
		$plan_relations = new PlanRelations();
		global $wpdb;
		$table_name = $wpdb->prefix . 'sublium_wcs_plan_relations';

		// Get plan IDs
		$plan_ids = array_column( $plan_data, 'id' );
		if ( empty( $plan_ids ) ) {
			$this->extra_data = array(
				'total'  => 0,
				'limit'  => $limit,
				'offset' => $offset,
			);
			return $this->success_response( array( 'items' => array() ), __( 'No products assigned to this plan group', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$total_count = $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT oid) as total FROM ' . esc_sql( $table_name ) . ' WHERE plan_id IN (' . implode( ',', array_fill( 0, count( $plan_ids ), '%d' ) ) . ') AND type = 1 AND status = 1', ...$plan_ids ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		// Get all distinct oids based on type (only active relations)
		$all_oids = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT oid FROM ' . esc_sql( $table_name ) . ' WHERE plan_id IN (' . implode( ',', array_fill( 0, count( $plan_ids ), '%d' ) ) . ') AND type = 1 AND status = 1', ...$plan_ids ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared

		// Get distinct product IDs with limit and offset (only active relations)
		// Use MIN(id) to get consistent ordering - products ordered by when they were first added
		$product_ids = $wpdb->get_col( $wpdb->prepare( 'SELECT oid FROM ' . esc_sql( $table_name ) . ' WHERE plan_id IN (' . implode( ',', array_fill( 0, count( $plan_ids ), '%d' ) ) . ') AND type = 1 AND status = 1 GROUP BY oid ORDER BY MIN(id) DESC LIMIT %d OFFSET %d', ...array_merge( $plan_ids, array( $limit, $offset ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( empty( $product_ids ) ) {
			$this->extra_data = array(
				'total'  => 0,
				'limit'  => $limit,
				'offset' => $offset,
			);
			return $this->success_response( array( 'items' => array() ), __( 'No products assigned to this plan group', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Fetch all plan relations for these products in ONE query (including inactive ones)
		$all_relations = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . esc_sql( $table_name ) . ' WHERE plan_id IN (' . implode( ',', array_fill( 0, count( $plan_ids ), '%d' ) ) . ') AND oid IN (' . implode( ',', array_fill( 0, count( $product_ids ), '%d' ) ) . ') AND type = 1', ...array_merge( $plan_ids, $product_ids ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		// Index relations by oid and vid for quick lookup
		$relations_map = array();
		foreach ( $all_relations as $relation ) {
			$oid = $relation['oid'];
			$vid = $relation['vid'];
			$pid = $relation['plan_id'];

			if ( ! isset( $relations_map[ $oid ] ) ) {
				$relations_map[ $oid ] = array();
			}
			if ( ! isset( $relations_map[ $oid ][ $vid ] ) ) {
				$relations_map[ $oid ][ $vid ] = array();
			}

			$relation_data                   = isset( $relation['data'] ) && ! empty( $relation['data'] ) ? json_decode( $relation['data'], true ) : array();
			$relations_map[ $oid ][ $vid ][] = array_merge(
				array(
					'plan_id'    => $pid,
					'plan_title' => '', // Will be populated below
					'status'     => isset( $relation['status'] ) && intval( $relation['status'] ) === 1,
				),
				is_array( $relation_data ) ? $relation_data : array()
			);
		}

		// Build plan_data map keyed by plan_id
		$plan_data_map = array();
		foreach ( $plan_data as $plan ) {
			$plan_data_map[ $plan['id'] ] = array(
				'plan_title'         => $plan['title'] ?? '',
				'billing_frequency'  => isset( $plan['billing_frequency'] ) ? intval( $plan['billing_frequency'] ) : 0,
				'billing_interval'   => isset( $plan['billing_interval'] ) ? intval( $plan['billing_interval'] ) : 0,
				'billing_length'     => isset( $plan['billing_length'] ) ? intval( $plan['billing_length'] ) : 0,
				'type'               => isset( $plan['type'] ) ? intval( $plan['type'] ) : 0,
				'signup_fee'         => $plan['signup_fee'] ?? '',
				'offer'              => $plan['offer'] ?? '',
				'free_trial'         => isset( $plan['free_trial'] ) ? intval( $plan['free_trial'] ) : 0,
				'status'             => isset( $plan['status'] ) ? intval( $plan['status'] ) : 0,
				'enable_downpayment' => isset( $plan['data'] ) && ! empty( $plan['data']['enable_downpayment'] ) ? $plan['data']['enable_downpayment'] : false,
			);
		}

		// Build product_data and products maps
		$product_data_map = array();
		$products_map     = array();

		foreach ( $product_ids as $product_id ) {
			$product = wc_get_product( $product_id );
			if ( ! $product instanceof \WC_Product ) {
				$products_map[ $product_id ] = array(
					'type'   => '',
					'exists' => false,
				);
				continue;
			}

			// Add main product data
			$product_data_map[ $product_id ] = array(
				'name'           => $product->get_name(),
				'image'          => wp_get_attachment_image_url( $product->get_image_id(), 'thumbnail' ),
				'price'          => $product->get_price_html(),
				'regular_price'  => $product->get_regular_price(),
				'sale_price'     => $product->get_sale_price(),
				'editlink'       => $product_id ? get_edit_post_link( $product_id ) : '',
				'viewlink'       => $product_id ? get_permalink( $product_id ) : '',
				'allow_one_time' => ! $product->get_meta( 'sublium_wcs_disable_one_time' ),
			);

			$map_data = array(
				'type'   => $product->is_type( 'variable' ) ? 'variable' : 'simple',
				'exists' => true,
				'id'     => $product_id,
			);

			if ( $product->is_type( 'variable' ) ) {
				// Variable product
				$variation_ids = $product->get_children();
				$plandata      = array();

				foreach ( $variation_ids as $variation_id ) {
					$variation = wc_get_product( $variation_id );
					if ( ! $variation instanceof \WC_Product ) {
						continue;
					}

					// Add variation data to product_data_map
					$product_data_map[ $variation_id ] = array(
						'name'          => $variation->get_name(),
						'image'         => wp_get_attachment_image_url( $variation->get_image_id(), 'thumbnail' ),
						'price'         => $variation->get_sale_price() ? $variation->get_sale_price() : $variation->get_regular_price(),
						'editlink'      => $variation_id ? get_edit_post_link( $variation_id ) : '',
						'viewlink'      => $variation_id ? get_permalink( $variation_id ) : '',
						'regular_price' => $variation->get_regular_price(),
						'sale_price'    => $variation->get_sale_price(),
					);

					// Get plan relation data from pre-fetched map and group by variation_id
					if ( isset( $relations_map[ $product_id ][ $variation_id ] ) ) {
						$plandata[ $variation_id ] = array();
						foreach ( $relations_map[ $product_id ][ $variation_id ] as $relation_item ) {
							$flattened_relation = array(
								'plan_id' => $relation_item['plan_id'],
								'oid'     => $product_id,
								'vid'     => $variation_id,
								'status'  => isset( $relation_item['status'] ) && $relation_item['status'] === true,
							);

							// Spread the data fields (excluding plan_id, plan_title, status)
							foreach ( $relation_item as $key => $value ) {
								if ( ! in_array( $key, array( 'plan_id', 'plan_title', 'status' ), true ) ) {
									$flattened_relation[ $key ] = $value;
								}
							}

							$plandata[ $variation_id ][] = $flattened_relation;
						}

						// Sort plandata by plan_order
						$plandata[ $variation_id ] = $this->sort_plans_by_order( $plandata[ $variation_id ], $plan_order );
					}
				}

				$map_data['plandata'] = $plandata;
			} else {
				// Simple product
				$map_data['data'] = $product_id;
				$plandata         = array();

				// Get plan relation data from pre-fetched map
				if ( isset( $relations_map[ $product_id ][0] ) ) {
					foreach ( $relations_map[ $product_id ][0] as $relation_item ) {
						$flattened_relation = array(
							'plan_id' => $relation_item['plan_id'],
							'oid'     => $product_id,
							'vid'     => 0,
							'status'  => isset( $relation_item['status'] ) && $relation_item['status'] === true,
						);

						// Spread the data fields (excluding plan_id, plan_title, status)
						foreach ( $relation_item as $key => $value ) {
							if ( ! in_array( $key, array( 'plan_id', 'plan_title', 'status' ), true ) ) {
								$flattened_relation[ $key ] = $value;
							}
						}

						$plandata[] = $flattened_relation;
					}

					// Sort plandata by plan_order
					$plandata = $this->sort_plans_by_order( $plandata, $plan_order );
				}

				$map_data['plandata'] = $plandata;
			}
			$products_map[] = $map_data;
		}

		$this->extra_data = array(
			'total'  => intval( $total_count ),
			'limit'  => $limit,
			'offset' => $offset,
			'oids'   => ! empty( $all_oids ) ? array_map( 'intval', $all_oids ) : array(),
		);

		return $this->success_response(
			array(
				'products'     => $products_map,
				'plan_data'    => $plan_data_map,
				'product_data' => $product_data_map,
			),
			__( 'Successfully fetched products mapping', 'sublium-subscriptions-for-woocommerce' )
		);
	}

	/**
	 * Get taxonomies mapping with selling plans
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_taxonomies_mapping( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$id     = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;
		$page   = isset( $this->args['page'] ) ? $this->sanitize_rest_args( $this->args['page'], 'int' ) : 1;
		$limit  = isset( $this->args['per_page'] ) ? $this->sanitize_rest_args( $this->args['per_page'], 'int' ) : 10;
		$search = isset( $this->args['search'] ) ? $this->sanitize_rest_args( $this->args['search'], 'string' ) : '';

		// Get plan group
		$plan_group = new Groupplans();
		$group_data = $plan_group->get( $id );

		if ( empty( $group_data ) ) {
			return $this->error_response( __( 'Plan Group not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$plan_sorted_data = $this->get_sorted_plan_data( $id, $group_data['data']['plan_order'] ?? array() );

		// Get assigned taxonomies from plan_relations table
		$plan_ids = array();
		foreach ( $plan_sorted_data as $plan ) {
			if ( ! empty( $plan['id'] ) ) {
				$plan_ids[] = $plan['id'];
			}
		}

		$has_taxonomy_relations = false;
		if ( ! empty( $plan_ids ) ) {
			$plan_relations = new PlanRelations();
			foreach ( $plan_ids as $plan_id ) {
				$relations = $plan_relations->read(
					array(
						'plan_id' => $plan_id,
						'type'    => 2,
						'status'  => 1,
					),
					0
				);
				if ( ! empty( $relations ) ) {
					$has_taxonomy_relations = true;
					break;
				}
			}
		}

		if ( ! $has_taxonomy_relations ) {
			$this->extra_data = array(
				'total'    => 0,
				'page'     => $page,
				'per_page' => $limit,
			);
			return $this->success_response( array( 'items' => array() ), __( 'Plan group is not configured for taxonomies', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Fetch product categories
		$offset = ( $page - 1 ) * $limit;
		$param  = array(
			'offset'     => $offset,
			'number'     => $limit,
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'orderby'    => 'name',
			'order'      => 'ASC',
		);

		if ( ! empty( $search ) ) {
			$param['search'] = $search;
		}

		$categories = $group_data['products'];

		// Get total count for pagination
		$count_param          = $param;
		$count_param['count'] = true;
		unset( $count_param['offset'], $count_param['number'] );
		$total_count = get_terms( $count_param );

		$formatted_taxonomies = array();

		foreach ( $categories as $category ) {
			if ( ! $category instanceof \WP_Term ) {
				continue;
			}

			$taxonomy_item = array(
				'id'               => $category->term_id,
				'title'            => $category->name,
				'type'             => 'product_cat',
				'product_count'    => $category->count,
				'exclude_products' => array(), // TODO: Backend team should fetch from database
				'selling_plans'    => $this->format_selling_plans_for_taxonomy( $plan_sorted_data, $category->term_id ),
			);

			$formatted_taxonomies[] = $taxonomy_item;
		}

		$this->extra_data = array(
			'total'    => is_numeric( $total_count ) ? $total_count : count( $categories ),
			'page'     => $page,
			'per_page' => $limit,
		);

		return $this->success_response( array( 'items' => $formatted_taxonomies ), __( 'Successfully fetched taxonomies mapping', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Format selling plans for taxonomy (STATIC - NO DATABASE READ)
	 * Backend team will implement database read logic to get saved settings
	 *
	 * @param array $plans
	 * @param int   $taxonomy_id
	 *
	 * @return array
	 */
	private function format_selling_plans_for_taxonomy( $plans, $taxonomy_id ) {
		// TODO: Backend team should fetch saved plan settings from database here
		// For now, returning default structure
		return array_map(
			function ( $plan ) {
				return array(
					'id'            => $plan['id'],
					'title'         => $plan['title'],
					'is_active'     => true,
					'regular_price' => '',
					'selling_price' => '',
					'discount'      => '',
				);
			},
			$plans
		);
	}

	/**
	 * Save product plan mapping
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function save_product_plan_mapping( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$id            = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;
		$product_id    = isset( $this->args['productId'] ) ? $this->sanitize_rest_args( $this->args['productId'], 'int' ) : 0;
		$selling_plans = ! empty( $this->args['selling_plans'] ) ? $this->args['selling_plans'] : array();

		// Validate parameters
		if ( empty( $id ) || empty( $product_id ) ) {
			return $this->error_response( __( 'Plan Group ID and Product ID are required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		if ( empty( $selling_plans ) ) {
			return $this->error_response( __( 'Selling Plans data is required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Verify plan group exists
		$plan_group = new Groupplans();
		$group_data = $plan_group->get( $id );

		if ( empty( $group_data ) ) {
			return $this->error_response( __( 'Plan Group not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Verify product exists
		$product = wc_get_product( $product_id );
		if ( ! $product instanceof \WC_Product ) {
			return $this->error_response( __( 'Product not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Initialize counters
		$updated_count = 0;
		$created_count = 0;

		// Instantiate PlanRelations
		$plan_relations = new PlanRelations();

		// Determine if selling_plans is for simple product or variable product
		// Simple product: direct array of plan objects
		// Variable product: object with variation_id keys containing arrays of plan objects
		$is_simple_product = isset( $selling_plans[0] ) && is_array( $selling_plans[0] );

		if ( $is_simple_product ) {
			// Simple product - selling_plans is a direct array of plan relations
			foreach ( $selling_plans as $plan_relation ) {
				if ( ! is_array( $plan_relation ) ) {
					continue;
				}

				// Extract required fields
				$plan_id = isset( $plan_relation['plan_id'] ) ? absint( $plan_relation['plan_id'] ) : 0;
				$oid     = isset( $plan_relation['oid'] ) ? absint( $plan_relation['oid'] ) : $product_id;
				$vid     = isset( $plan_relation['vid'] ) ? absint( $plan_relation['vid'] ) : 0;
				$status  = isset( $plan_relation['status'] ) && $plan_relation['status'] === true ? 1 : 0;

				if ( empty( $plan_id ) ) {
					continue;
				}

				// Build data array (exclude plan_id, oid, vid, status, type)
				$data_fields = array_diff_key(
					$plan_relation,
					array_flip( array( 'plan_id', 'oid', 'vid', 'status', 'type', 'created_at', 'updated_at', 'created_at_utc', 'updated_at_utc' ) )
				);

				// Check if relation exists
				$existing = $plan_relations->read(
					array(
						'plan_id' => $plan_id,
						'oid'     => $oid,
						'vid'     => $vid,
						'type'    => 1,
					),
					0
				);

				// Prepare relation record
				$relation_record = array(
					'status' => $status,
					'data'   => wp_json_encode( $data_fields ),
				);

				if ( ! empty( $existing ) ) {
					// Update existing relation
					$plan_relations->update_single( $existing[0]['id'], $relation_record );
					++$updated_count;
				} else {
					// Create new relation - include plan_id, oid, vid, type for creation
					$relation_record['plan_id'] = $plan_id;
					$relation_record['oid']     = $oid;
					$relation_record['vid']     = $vid;
					$relation_record['type']    = 1;
					$plan_relations->create( $relation_record );
					++$created_count;
				}
			}
		} else {
			// Variable product - selling_plans is keyed by variation_id
			foreach ( $selling_plans as $variation_id => $plan_relations_array ) {
				if ( ! is_array( $plan_relations_array ) ) {
					continue;
				}

				// Process each plan relation for this variation
				foreach ( $plan_relations_array as $plan_relation ) {
					// Extract required fields
					$plan_id = isset( $plan_relation['plan_id'] ) ? absint( $plan_relation['plan_id'] ) : 0;
					$oid     = isset( $plan_relation['oid'] ) ? absint( $plan_relation['oid'] ) : $product_id;
					$vid     = isset( $plan_relation['vid'] ) ? absint( $plan_relation['vid'] ) : absint( $variation_id );
					$status  = isset( $plan_relation['status'] ) && $plan_relation['status'] === true ? 1 : 0;

					if ( empty( $plan_id ) ) {
						continue;
					}

					// Build data array (exclude plan_id, oid, vid, status, type)
					$data_fields = array_diff_key(
						$plan_relation,
						array_flip( array( 'plan_id', 'oid', 'vid', 'status', 'type', 'created_at', 'updated_at', 'created_at_utc', 'updated_at_utc' ) )
					);

					// Check if relation exists
					$existing = $plan_relations->read(
						array(
							'plan_id' => $plan_id,
							'oid'     => $oid,
							'vid'     => $vid,
							'type'    => 1,
						),
						0
					);

					// Prepare relation record
					$relation_record = array(
						'status' => $status,
						'data'   => wp_json_encode( $data_fields ),
					);

					if ( ! empty( $existing ) ) {
						// Update existing relation
						$plan_relations->update_single( $existing[0]['id'], $relation_record );
						++$updated_count;
					} else {
						// Create new relation - include plan_id, oid, vid, type for creation
						$relation_record['plan_id'] = $plan_id;
						$relation_record['oid']     = $oid;
						$relation_record['vid']     = $vid;
						$relation_record['type']    = 1;
						$plan_relations->create( $relation_record );
						++$created_count;
					}
				}
			}
		}

		// Clear product index cache
		\Sublium_WCS\Includes\Helpers\ProductIndex::clear_all_index_data();

		return $this->success_response(
			array(
				'updated' => $updated_count,
				'created' => $created_count,
			),
			sprintf(
				/* translators: %1$d: number of updated relations, %2$d: number of created relations */
				__( 'Product plan mapping saved successfully. Updated: %1$d, Created: %2$d', 'sublium-subscriptions-for-woocommerce' ),
				$updated_count,
				$created_count
			)
		);
	}

	/**
	 * Add products to the plan group
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function add_products( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$plan_group_id = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;
		$products      = isset( $this->args['products'] ) ? $this->sanitize_rest_args( $this->args['products'], 'array' ) : array();

		if ( empty( $plan_group_id ) ) {
			return $this->error_response( __( 'Plan Group ID is required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$plan_group = new Groupplans();
		$group_data = $plan_group->get( $plan_group_id );

		if ( empty( $group_data ) ) {
			return $this->error_response( __( 'Plan Group not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$plans      = new Plan();
		$plans_data = $plans->read( array( 'plan_group_id' => $plan_group_id ), 0 );

		if ( empty( $plans_data ) ) {
			return $this->error_response( __( 'Plans not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Instantiate PlanRelations database class
		$plan_relations = new PlanRelations();
		$added_count    = 0;
		$updated_count  = 0;

		foreach ( $products as $pid ) {
			$product_id = intval( $pid );
			if ( empty( $product_id ) ) {
				continue;
			}

			$product = wc_get_product( $product_id );
			if ( ! $product instanceof \WC_Product ) {
				continue;
			}

			// Check if product is simple or variable
			if ( $product->is_type( 'variable' ) ) {
				// Variable product - add relation for each plan and variation combination
				$variation_ids = $product->get_children();

				if ( empty( $variation_ids ) ) {
					continue;
				}

				foreach ( $plans_data as $plan ) {
					foreach ( $variation_ids as $variation_id ) {
						$variation = wc_get_product( $variation_id );
						if ( ! $variation instanceof \WC_Product ) {
							continue;
						}

						// Build relation data based on plan type
						$relation_data = $this->build_relation_data( $plan, $variation );

						// Prepare relation record
						$relation_record = array(
							'plan_id' => $plan['id'],
							'status'  => 1,
							'oid'     => $product_id,
							'vid'     => $variation_id,
							'type'    => 1,
							'data'    => $relation_data,
						);

						// Check if relation exists
						$existing = $plan_relations->read(
							array(
								'plan_id' => $plan['id'],
								'oid'     => $product_id,
								'vid'     => $variation_id,
								'type'    => 1,
							),
							0
						);

						if ( ! empty( $existing ) ) {
							// Update existing relation
							$plan_relations->update_single( $existing[0]['id'], $relation_record );
							++$updated_count;
						} else {
							// Create new relation
							$plan_relations->create( $relation_record );
							++$added_count;
						}
					}
				}
			} else {
				// Simple product - add relation for each plan
				foreach ( $plans_data as $plan ) {
					// Build relation data based on plan type
					$relation_data = $this->build_relation_data( $plan, $product );

					// Prepare relation record
					$relation_record = array(
						'plan_id' => $plan['id'],
						'status'  => 1,
						'oid'     => $product_id,
						'vid'     => 0,
						'type'    => 1,
						'data'    => $relation_data,
					);

					// Check if relation exists
					$existing = $plan_relations->read(
						array(
							'plan_id' => $plan['id'],
							'oid'     => $product_id,
							'vid'     => 0,
							'type'    => 1,
						),
						0
					);

					if ( ! empty( $existing ) ) {
						// Update existing relation
						$plan_relations->update_single( $existing[0]['id'], $relation_record );
						++$updated_count;
					} else {
						// Create new relation
						$plan_relations->create( $relation_record );
						++$added_count;
					}
				}
			}

			// Set sublium_wcs_disable_one_time for recurring plan types
			// Check if product already has the meta set
			if ( ! $product->meta_exists( 'sublium_wcs_disable_one_time' ) ) {
				// Check if any plan in the group is recurring (type = 2)
				$has_recurring_plan = false;
				foreach ( $plans_data as $plan ) {
					if ( isset( $plan['type'] ) && absint( $plan['type'] ) === 2 ) {
						$has_recurring_plan = true;
						break;
					}
				}

				if ( $has_recurring_plan ) {
					$product->update_meta_data( 'sublium_wcs_disable_one_time', true );
					$product->save();
				}
			}
		}

		// Clear product index cache
		\Sublium_WCS\Includes\Helpers\ProductIndex::clear_all_index_data();

		return $this->success_response(
			array(
				'added'   => $added_count,
				'updated' => $updated_count,
			),
			sprintf(
				/* translators: %1$d: number of added relations, %2$d: number of updated relations */
				__( 'Products added successfully. Added: %1$d, Updated: %2$d', 'sublium-subscriptions-for-woocommerce' ),
				$added_count,
				$updated_count
			)
		);
	}

	/**
	 * Build relation data based on plan type
	 *
	 * @param array       $plan_data Plan data
	 * @param \WC_Product $product   WooCommerce product object
	 *
	 * @return array Relation data for the data field
	 */
	private function build_relation_data( $plan_data, $product ) {
		$data      = array();
		$plan_type = isset( $plan_data['type'] ) ? (int) $plan_data['type'] : 2;

		switch ( $plan_type ) {
			case 2: // Recurring
				$data['regular_price'] = $product->get_regular_price();
				$data['sale_price']    = $product->get_sale_price() ? $product->get_sale_price() : '';
				break;

			case 1: // Subscribe and Save
				// Extract discount_type and discount from plan's offer field
				$offer = array();
				if ( ! empty( $plan_data['offer'] ) ) {
					if ( is_string( $plan_data['offer'] ) ) {
						$offer = json_decode( $plan_data['offer'], true );
					} elseif ( is_array( $plan_data['offer'] ) ) {
						$offer = $plan_data['offer'];
					}
				}

				$data['discount_type']  = isset( $offer['discount_type'] ) ? $offer['discount_type'] : 'percentage';
				$data['discount_value'] = isset( $offer['discount_value'] ) ? $offer['discount_value'] : 0;
				break;

			case 3: // Installments
				$billing_length = isset( $plan_data['billing_length'] ) ? (int) $plan_data['billing_length'] : 1;
				if ( $billing_length < 1 ) {
					$billing_length = 1;
				}

				// Use sale price if available, otherwise regular price
				$price = $product->get_sale_price() ? $product->get_sale_price() : $product->get_regular_price();
				$price = floatval( $price );

				$data['downpayment']     = 0;
				$data['per_installment'] = $billing_length > 0 ? ( $price / $billing_length ) : $price;
				break;

			default:
				// Default to recurring structure
				$data['regular_price'] = $product->get_regular_price();
				$data['sale_price']    = $product->get_sale_price() ? $product->get_sale_price() : '';
				break;
		}

		return $data;
	}

	/**
	 * Delete products from plan group
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function delete_products( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$plan_group_id = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;
		$product_id    = isset( $this->args['productId'] ) ? $this->sanitize_rest_args( $this->args['productId'], 'int' ) : 0;

		if ( empty( $plan_group_id ) || empty( $product_id ) ) {
			return $this->error_response( __( 'Plan Group ID and Product ID are required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Get plan group
		$plan_group = new Groupplans();
		$group_data = $plan_group->get( $plan_group_id );

		if ( empty( $group_data ) ) {
			return $this->error_response( __( 'Plan Group not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Fetch plans for the group
		$plans     = new Plan();
		$plan_data = $plans->read( array( 'plan_group_id' => $plan_group_id ), 0 );

		if ( empty( $plan_data ) ) {
			return $this->error_response( __( 'No plans found for this plan group', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Get plan IDs
		$plan_ids = array_column( $plan_data, 'id' );

		// Delete all relations for this product across all plans in the group
		$plan_relations = new PlanRelations();
		global $wpdb;
		$table_name = $wpdb->prefix . 'sublium_wcs_plan_relations';

		$product_id_safe = absint( $product_id );

		// Delete query
		$deleted = $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . esc_sql( $table_name ) . ' WHERE plan_id IN (' . implode( ',', array_fill( 0, count( $plan_ids ), '%d' ) ) . ') AND oid = %d AND type = 1', ...array_merge( $plan_ids, array( $product_id_safe ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( false === $deleted ) {
			return $this->error_response( __( 'Failed to delete product', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Clear product index cache
		\Sublium_WCS\Includes\Helpers\ProductIndex::clear_all_index_data();

		return $this->success_response(
			array( 'deleted_count' => $deleted ),
			sprintf(
				/* translators: %d: number of deleted relations */
				__( 'Product deleted successfully. Removed %d relation(s)', 'sublium-subscriptions-for-woocommerce' ),
				$deleted
			)
		);
	}

	/**
	 * Create relations for new plans with existing products
	 *
	 * @param int   $plan_group_id The plan group ID
	 * @param array $new_plan_ids  Array of newly created plan IDs
	 *
	 * @return void
	 */
	private function create_relations_for_new_plans( $plan_group_id, $new_plan_ids ) {
		if ( empty( $new_plan_ids ) ) {
			return;
		}

		// Get all existing product IDs from plan_relations for this plan group
		$plans_obj = new Plan();
		$all_plans = $plans_obj->read( array( 'plan_group_id' => $plan_group_id ), 0 );

		if ( empty( $all_plans ) ) {
			return;
		}

		// Get all plan IDs (excluding the new ones to avoid duplication)
		$existing_plan_ids = array();
		foreach ( $all_plans as $plan ) {
			if ( ! in_array( $plan['id'], $new_plan_ids, true ) ) {
				$existing_plan_ids[] = (int) $plan['id'];
			}
		}

		if ( empty( $existing_plan_ids ) ) {
			return;
		}

		// Get distinct product IDs from existing relations
		global $wpdb;
		$table_name = $wpdb->prefix . 'sublium_wcs_plan_relations';

		// Get all distinct oids (product IDs) from existing relations
		// Build query with concatenated placeholders to avoid PHPCS interpolation warnings
		$product_ids = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT oid FROM ' . esc_sql( $table_name ) . ' WHERE plan_id IN (' . implode( ',', array_fill( 0, count( $existing_plan_ids ), '%d' ) ) . ') AND type = 1 AND status = 1', ...array_map( 'esc_sql', $existing_plan_ids ) ) ); //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( empty( $product_ids ) ) {
			return;
		}

		// Get the new plan data
		$new_plans_data = array();
		foreach ( $new_plan_ids as $new_plan_id ) {
			$plan_data = $plans_obj->get( $new_plan_id );
			if ( ! empty( $plan_data ) ) {
				$new_plans_data[] = $plan_data;
			}
		}

		if ( empty( $new_plans_data ) ) {
			return;
		}

		$plan_relations = new PlanRelations();

		// For each product, create relations for the new plans
		foreach ( $product_ids as $product_id ) {
			$product = wc_get_product( $product_id );
			if ( ! $product instanceof \WC_Product ) {
				continue;
			}

			// Check if product is simple or variable
			if ( $product->is_type( 'variable' ) ) {
				// Variable product - add relation for each new plan and variation combination
				$variation_ids = $product->get_children();

				if ( empty( $variation_ids ) ) {
					continue;
				}

				foreach ( $new_plans_data as $plan ) {
					foreach ( $variation_ids as $variation_id ) {
						$variation = wc_get_product( $variation_id );
						if ( ! $variation instanceof \WC_Product ) {
							continue;
						}

						// Build relation data based on plan type
						$relation_data = $this->build_relation_data( $plan, $variation );

						// Prepare relation record
						$relation_record = array(
							'plan_id' => $plan['id'],
							'status'  => 1,
							'oid'     => $product_id,
							'vid'     => $variation_id,
							'type'    => 1,
							'data'    => $relation_data,
						);

						// Check if relation exists (shouldn't, but just in case)
						$existing = $plan_relations->read(
							array(
								'plan_id' => $plan['id'],
								'oid'     => $product_id,
								'vid'     => $variation_id,
								'type'    => 1,
							),
							0
						);

						if ( empty( $existing ) ) {
							// Create new relation
							$plan_relations->create( $relation_record );
						}
					}
				}
			} else {
				// Simple product - add relation for each new plan
				foreach ( $new_plans_data as $plan ) {
					// Build relation data based on plan type
					$relation_data = $this->build_relation_data( $plan, $product );

					// Prepare relation record
					$relation_record = array(
						'plan_id' => $plan['id'],
						'status'  => 1,
						'oid'     => $product_id,
						'vid'     => 0,
						'type'    => 1,
						'data'    => $relation_data,
					);

					// Check if relation exists (shouldn't, but just in case)
					$existing = $plan_relations->read(
						array(
							'plan_id' => $plan['id'],
							'oid'     => $product_id,
							'vid'     => 0,
							'type'    => 1,
						),
						0
					);

					if ( empty( $existing ) ) {
						// Create new relation
						$plan_relations->create( $relation_record );
					}
				}
			}
		}

		// Clear product index cache
		\Sublium_WCS\Includes\Helpers\ProductIndex::clear_all_index_data();
	}

	/**
	 * Update one time purchase setting
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function update_one_time_purchase_setting( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$product_id = isset( $this->args['productId'] ) ? $this->sanitize_rest_args( $this->args['productId'], 'int' ) : 0;
		$status     = isset( $this->args['status'] ) ? $this->sanitize_rest_args( $this->args['status'], 'boolean' ) : false;

		// check for prduct
		$product = wc_get_product( $product_id );
		if ( ! $product instanceof \WC_Product ) {
			return $this->error_response( __( 'Product not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Update product meta sublium_wcs_disable_one_time (reversed logic)
		// status: true = allow one-time (remove/set false), status: false = disable one-time (set true)
		if ( $status ) {
			// Allow one-time purchase - remove the meta
			$product->delete_meta_data( 'sublium_wcs_disable_one_time' );
		} else {
			// Disable one-time purchase - set to true
			$product->update_meta_data( 'sublium_wcs_disable_one_time', true );
		}
		$product->save();

		return $this->success_response( array(), __( 'One time purchase setting updated successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

		/**
		 * Check product plans
		 *
		 * @param $request
		 *
		 * @return mixed
		 */
	public function check_product_plans( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$product_id = isset( $this->args['productId'] ) ? $this->sanitize_rest_args( $this->args['productId'], 'int' ) : 0;

		if ( empty( $product_id ) ) {
			return $this->error_response( __( 'Product ID is required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Verify product exists
		$product = wc_get_product( $product_id );
		if ( ! $product instanceof \WC_Product ) {
			return $this->error_response( __( 'Product not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Get all plan IDs that have active relations with this product
		global $wpdb;
		$table_name      = $wpdb->prefix . 'sublium_wcs_plan_relations';
		$product_id_safe = absint( $product_id );

		// Get distinct plan IDs that have active relations with this product
		$active_plan_ids = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT plan_id FROM ' . esc_sql( $table_name ) . ' WHERE oid = %d AND type = 1 AND status = 1', $product_id_safe ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( empty( $active_plan_ids ) ) {
			return $this->success_response(
				array( 'plans' => array() ),
				__( 'Product is not assigned to any plans', 'sublium-subscriptions-for-woocommerce' )
			);
		}

		// Fetch plan details
		$plans_obj  = new Plan();
		$plans_data = $plans_obj->find_plans_by_product( $product );

		// Build response with plan id and title
		$plans_response = array();
		foreach ( $plans_data as $plan ) {
			$plans_response[] = array(
				'id'    => $plan['id'],
				'title' => $plan['title'],
			);
		}

		return $this->success_response(
			array( 'plans' => $plans_response ),
			__( 'Successfully fetched product plans', 'sublium-subscriptions-for-woocommerce' )
		);
	}

	/**
	 * Build hierarchical term label with parent names
	 *
	 * @param int    $term_id   Term ID
	 * @param string $taxonomy  Taxonomy name
	 *
	 * @return string Hierarchical label with parent names separated by arrows
	 */
	private function build_term_hierarchy_label( $term_id, $taxonomy ) {
		$term = get_term( $term_id, $taxonomy );

		if ( ! $term instanceof \WP_Term ) {
			return '';
		}

		$hierarchy = array( $term->name );

		// Traverse up the parent hierarchy
		$parent_id = $term->parent;
		while ( $parent_id > 0 ) {
			$parent_term = get_term( $parent_id, $taxonomy );
			if ( ! $parent_term instanceof \WP_Term ) {
				break;
			}

			// Prepend parent name to hierarchy
			array_unshift( $hierarchy, $parent_term->name );
			$parent_id = $parent_term->parent;
		}

		// Join with arrow separator
		return implode( ' → ', $hierarchy );
	}

	private function get_taxonomy_schema() {
		return array(
			array(
				'key'          => 'categories',
				'type'         => 'select',
				'label'        => __( 'Allow selling plan to specific Categories', 'sublium-subscriptions-for-woocommerce' ),
				'tooltip'      => __( 'Apply the selling plan only to products within selected categories.', 'sublium-subscriptions-for-woocommerce' ),
				'checklist'    => true,
				'isSearchable' => true,
				'multiple'     => true,
				'api'          => '/v1/fk-wc/get-category',
			),
			array(
				'key'          => 'tags',
				'type'         => 'select',
				'label'        => __( 'Allow selling plan to specific Tags', 'sublium-subscriptions-for-woocommerce' ),
				'tooltip'      => __( 'Apply the selling plan only to products within selected tags.', 'sublium-subscriptions-for-woocommerce' ),
				'checklist'    => true,
				'isSearchable' => true,
				'multiple'     => true,
				'api'          => '/v1/fk-wc/tags',
			),
			array(
				'key'          => 'brands',
				'type'         => 'select',
				'label'        => __( 'Allow selling plan to specific Brands', 'sublium-subscriptions-for-woocommerce' ),
				'tooltip'      => __( 'Apply the selling plan only to products within selected brands.', 'sublium-subscriptions-for-woocommerce' ),
				'checklist'    => true,
				'isSearchable' => true,
				'multiple'     => true,
				'api'          => '/v1/fk-wc/brands',
			),
			array(
				'key'          => 'exclude_products',
				'type'         => 'select',
				'label'        => __( 'Exclude products from Selling Plan', 'sublium-subscriptions-for-woocommerce' ),
				'tooltip'      => __( 'Select products to exclude from the selling plan, even if they match other criteria (category, tag, brand).', 'sublium-subscriptions-for-woocommerce' ),
				'checklist'    => true,
				'isSearchable' => true,
				'multiple'     => true,
				'api'          => '/v1/fk-wc/products',
			),
		);
	}

	/**
	 * Get taxonomy mapping
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_taxonomy_mapping( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$plan_group_id = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;

		if ( empty( $plan_group_id ) ) {
			return $this->error_response( __( 'Plan Group ID is required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Get plan group
		$plan_group = new Groupplans();
		$group_data = $plan_group->get( $plan_group_id );

		if ( empty( $group_data ) ) {
			return $this->error_response( __( 'Plan Group not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Fetch plans for the group
		$plans     = new Plan();
		$plan_data = $plans->read( array( 'plan_group_id' => $plan_group_id ), 0 );

		if ( empty( $plan_data ) ) {
			return $this->error_response( __( 'No plans found for this plan group', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Get plan IDs
		$plan_ids = array_column( $plan_data, 'id' );

		// Initialize response arrays
		$categories       = array();
		$tags             = array();
		$brands           = array();
		$exclude_products = array();

		// Get taxonomy relations from plan_relations table (type = 2)
		$plan_relations     = new PlanRelations();
		$taxonomy_relations = $plan_relations->read(
			array(
				'plan_id' => array(
					'operator' => 'IN',
					'value'    => $plan_ids,
				),
				'type'    => 2,
				'status'  => 1,
			),
			0
		);

		// Get distinct taxonomy IDs
		$taxonomy_ids = array();
		if ( ! empty( $taxonomy_relations ) ) {
			foreach ( $taxonomy_relations as $relation ) {
				$taxonomy_ids[] = absint( $relation['oid'] );
			}
			$taxonomy_ids = array_unique( $taxonomy_ids );
		}

		// Fetch all terms in a single query for optimization
		if ( ! empty( $taxonomy_ids ) ) {
			$terms = get_terms(
				array(
					'taxonomy'   => array( 'product_cat', 'product_tag', 'product_brand' ),
					'include'    => $taxonomy_ids,
					'hide_empty' => false,
				)
			);

			if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
					if ( ! $term instanceof \WP_Term ) {
						continue;
					}

					// Build hierarchical label with parent names
					$hierarchical_label = $this->build_term_hierarchy_label( $term->term_id, $term->taxonomy );

					$term_data = array(
						'key'   => $term->term_id,
						'label' => $hierarchical_label,
					);

					// Group by taxonomy type
					switch ( $term->taxonomy ) {
						case 'product_cat':
							$categories[] = $term_data;
							break;
						case 'product_tag':
							$tags[] = $term_data;
							break;
						case 'product_brand':
							$brands[] = $term_data;
							break;
					}
				}
			}
		}

		// Get excluded products from plan data column
		// We'll get excluded_products from the first plan as they should be consistent across all plans in the group
		if ( ! empty( $plan_data ) ) {
			$first_plan           = $plan_data[0];
			$plan_data_column     = isset( $first_plan['data'] ) ? $first_plan['data'] : array();
			$excluded_product_ids = isset( $plan_data_column['excluded_products'] ) ? $plan_data_column['excluded_products'] : array();

			if ( ! empty( $excluded_product_ids ) && is_array( $excluded_product_ids ) ) {
				// Use Utility::get_product_data() to fetch all products in a single optimized query
				$products_data = \Sublium_WCS\Includes\Helpers\Utility::get_product_data( $excluded_product_ids );

				foreach ( $excluded_product_ids as $product_id ) {
					if ( isset( $products_data[ $product_id ] ) ) {
						$exclude_products[] = array(
							'key'   => $product_id,
							'label' => $products_data[ $product_id ]['name'],
						);
					}
				}
			}
		}

		$values = array(
			'categories'       => $categories,
			'tags'             => $tags,
			'brands'           => $brands,
			'exclude_products' => $exclude_products,
		);

		$schema = $this->get_taxonomy_schema();

		$response = array(
			'values' => $values,
			'schema' => $schema,
		);

		return $this->success_response( $response, __( 'Taxonomy mapping fetched successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Save taxonomy mapping
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function save_taxonomy_mapping( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$plan_group_id = isset( $this->args['id'] ) ? $this->sanitize_rest_args( $this->args['id'], 'int' ) : 0;
		$values        = isset( $this->args['values'] ) ? $this->args['values'] : array();

		$categories       = $values['categories'] ?? array();
		$tags             = $values['tags'] ?? array();
		$brands           = $values['brands'] ?? array();
		$exclude_products = $values['exclude_products'] ?? array();

		if ( empty( $plan_group_id ) ) {
			return $this->error_response( __( 'Plan Group ID is required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Get plan group
		$plan_group = new Groupplans();
		$group_data = $plan_group->get( $plan_group_id );

		if ( empty( $group_data ) ) {
			return $this->error_response( __( 'Plan Group not found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Fetch plans for the group
		$plans_obj = new Plan();
		$plan_data = $plans_obj->read( array( 'plan_group_id' => $plan_group_id ), 0 );

		if ( empty( $plan_data ) ) {
			return $this->error_response( __( 'No plans found for this plan group', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Get plan IDs
		$plan_ids = array_column( $plan_data, 'id' );

		// Initialize counters
		$taxonomy_created = 0;
		$taxonomy_deleted = 0;

		if ( ! empty( $categories ) || ! empty( $tags ) || ! empty( $brands ) ) {
			// Process Categories, Tags, and Brands
			$taxonomy_mappings = array(
				'categories' => $categories,
				'tags'       => $tags,
				'brands'     => $brands,
			);

			$plan_relations = new PlanRelations();

			// Optimization: Fetch all existing taxonomy relations for all plans at once
			$all_existing_relations = $plan_relations->read(
				array(
					'plan_id' => array(
						'operator' => 'IN',
						'value'    => implode( ',', $plan_ids ),
					),
					'type'    => 2,
					'status'  => 1,
				),
				0
			);

			// Get all unique term IDs from existing relations
			$all_term_ids = array();
			if ( ! empty( $all_existing_relations ) ) {
				foreach ( $all_existing_relations as $relation ) {
					$all_term_ids[] = absint( $relation['oid'] );
				}
				$all_term_ids = array_unique( $all_term_ids );
			}

			// Fetch all terms in a single query and create a lookup map: term_id => taxonomy_type
			$term_taxonomy_map = array();
			if ( ! empty( $all_term_ids ) ) {
				$terms = get_terms(
					array(
						'taxonomy'   => array( 'product_cat', 'product_tag', 'product_brand' ),
						'include'    => $all_term_ids,
						'hide_empty' => false,
					)
				);

				if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
					foreach ( $terms as $term ) {
						if ( $term instanceof \WP_Term ) {
							$term_taxonomy_map[ $term->term_id ] = $term->taxonomy;
						}
					}
				}
			}

			// Create a map of taxonomy_type => wordpress_taxonomy
			$taxonomy_type_map = array(
				'categories' => 'product_cat',
				'tags'       => 'product_tag',
				'brands'     => 'product_brand',
			);

			foreach ( $taxonomy_mappings as $taxonomy_type => $taxonomy_items ) {
				// Extract new taxonomy IDs from incoming data
				$new_taxonomy_ids = array();
				if ( ! empty( $taxonomy_items ) && is_array( $taxonomy_items ) ) {
					foreach ( $taxonomy_items as $item ) {
						if ( isset( $item['key'] ) ) {
							$new_taxonomy_ids[] = absint( $item['key'] );
						}
					}
				}

				$wordpress_taxonomy = $taxonomy_type_map[ $taxonomy_type ];

				// For each plan in the group
				foreach ( $plan_ids as $plan_id ) {
					// Get existing taxonomy relations for this plan (filter from pre-fetched relations)
					$existing_relations = array_filter(
						$all_existing_relations,
						function ( $relation ) use ( $plan_id ) {
							return absint( $relation['plan_id'] ) === absint( $plan_id );
						}
					);

					// Get existing taxonomy IDs for this plan (filter by taxonomy type using the lookup map)
					$existing_taxonomy_ids = array();
					foreach ( $existing_relations as $relation ) {
						$term_id = absint( $relation['oid'] );
						// Use the pre-fetched term taxonomy map instead of calling get_term()
						if ( isset( $term_taxonomy_map[ $term_id ] ) && $term_taxonomy_map[ $term_id ] === $wordpress_taxonomy ) {
							$existing_taxonomy_ids[] = $term_id;
						}
					}

					// Find taxonomy IDs to add (in new, not in existing)
					$taxonomy_ids_to_add = array_diff( $new_taxonomy_ids, $existing_taxonomy_ids );

					// Find taxonomy IDs to remove (in existing, not in new)
					$taxonomy_ids_to_remove = array_diff( $existing_taxonomy_ids, $new_taxonomy_ids );

					// Create new relations
					foreach ( $taxonomy_ids_to_add as $taxonomy_id ) {
						$relation_record = array(
							'plan_id' => $plan_id,
							'type'    => 2,
							'status'  => 1,
							'oid'     => $taxonomy_id,
							'vid'     => 0,
							'data'    => '',
						);

						$plan_relations->create( $relation_record );
						++$taxonomy_created;
					}

					// Delete removed relations
					foreach ( $existing_relations as $relation ) {
						if ( in_array( absint( $relation['oid'] ), $taxonomy_ids_to_remove, true ) ) {
							$plan_relations->delete( $relation['id'] );
							++$taxonomy_deleted;
						}
					}
				}
			}
		}

		// Process Exclude Products
		$new_exclude_product_ids = array();
		if ( ! empty( $exclude_products ) && is_array( $exclude_products ) ) {
			foreach ( $exclude_products as $item ) {
				if ( isset( $item['key'] ) ) {
					$new_exclude_product_ids[] = absint( $item['key'] );
				}
			}
		}

		// Optimization: Get old excluded products from first plan (they should be consistent across all plans in the group)
		$old_exclude_product_ids = array();
		if ( ! empty( $plan_data ) ) {
			$first_plan_data         = isset( $plan_data[0]['data'] ) ? $plan_data[0]['data'] : array();
			$old_exclude_product_ids = isset( $first_plan_data['excluded_products'] ) ? $first_plan_data['excluded_products'] : array();
			if ( ! is_array( $old_exclude_product_ids ) ) {
				$old_exclude_product_ids = array();
			}
		}

		// Calculate products to add/remove ONCE (not per plan)
		$products_to_remove = array_diff( $old_exclude_product_ids, $new_exclude_product_ids );
		$products_to_add    = array_diff( $new_exclude_product_ids, $old_exclude_product_ids );

		// Optimization: Batch fetch all product meta for products that need updating
		$products_to_update = array_merge( $products_to_remove, $products_to_add );
		$products_meta_map  = array();

		if ( ! empty( $products_to_update ) ) {
			global $wpdb;
			$product_ids_placeholder = implode( ',', array_map( 'absint', $products_to_update ) );

			// Fetch all meta in a single query
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$meta_results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT post_id, meta_value FROM {$wpdb->postmeta}
						   WHERE meta_key = 'sublium_wcs_excluded_plans'
						   AND post_id IN (" . implode( ',', array_fill( 0, count( $products_to_update ), '%d' ) ) . ')',
					...array_map( 'absint', $products_to_update )
				),
				ARRAY_A
			);

			if ( ! empty( $meta_results ) ) {
				foreach ( $meta_results as $meta_row ) {
					$post_id    = absint( $meta_row['post_id'] );
					$meta_value = maybe_unserialize( $meta_row['meta_value'] );

					if ( is_array( $meta_value ) ) {
						$products_meta_map[ $post_id ] = $meta_value;
					} else {
						$products_meta_map[ $post_id ] = array();
					}
				}
			}

			// Initialize empty arrays for products without meta
			foreach ( $products_to_update as $product_id ) {
				if ( ! isset( $products_meta_map[ $product_id ] ) ) {
					$products_meta_map[ $product_id ] = array();
				}
			}
		}

		// Update product meta for removed products (for all plan_ids)
		foreach ( $products_to_remove as $product_id ) {
			$excluded_plans = isset( $products_meta_map[ $product_id ] ) ? $products_meta_map[ $product_id ] : array();

			// Remove all plan_ids from this group
			$excluded_plans = array_diff( $excluded_plans, $plan_ids );

			// Update or delete meta
			if ( empty( $excluded_plans ) ) {
				delete_post_meta( $product_id, 'sublium_wcs_excluded_plans' );
			} else {
				update_post_meta( $product_id, 'sublium_wcs_excluded_plans', array_values( $excluded_plans ) );
			}
		}

		// Update product meta for added products (for all plan_ids)
		foreach ( $products_to_add as $product_id ) {
			$excluded_plans = isset( $products_meta_map[ $product_id ] ) ? $products_meta_map[ $product_id ] : array();

			// Add all plan_ids from this group that aren't already present
			foreach ( $plan_ids as $plan_id ) {
				if ( ! in_array( $plan_id, $excluded_plans, true ) ) {
					$excluded_plans[] = $plan_id;
				}
			}

			update_post_meta( $product_id, 'sublium_wcs_excluded_plans', array_values( $excluded_plans ) );
		}

		// Optimization: Batch update all plans in the group
		foreach ( $plan_ids as $plan_id ) {
			// Get current plan data (use from already fetched $plan_data array)
			$current_plan_data = null;
			foreach ( $plan_data as $plan ) {
				if ( absint( $plan['id'] ) === absint( $plan_id ) ) {
					$current_plan_data = $plan;
					break;
				}
			}

			if ( empty( $current_plan_data ) ) {
				continue;
			}

			// Get current plan data column
			$current_data = isset( $current_plan_data['data'] ) ? $current_plan_data['data'] : array();

			// Update plan data column with new excluded_products
			$current_data['excluded_products'] = $new_exclude_product_ids;

			// Update plan in database
			$plans_obj->update_single(
				$plan_id,
				array(
					'data'           => wp_json_encode( $current_data ),
					'updated_at'     => current_time( 'mysql' ),
					'updated_at_utc' => gmdate( 'Y-m-d H:i:s' ),
				),
				array( '%s', '%s', '%s' )
			);
		}

		// Clear product index cache
		\Sublium_WCS\Includes\Helpers\ProductIndex::clear_all_index_data();

		return $this->success_response(
			array(
				'taxonomy_created' => $taxonomy_created,
				'taxonomy_deleted' => $taxonomy_deleted,
			),
			__( 'Taxonomy mapping saved successfully.', 'sublium-subscriptions-for-woocommerce' )
		);
	}

	/**
	 * Sort plans by plan_order
	 *
	 * @param array $plans      Array of plan relations to sort
	 * @param array $plan_order Array of plan IDs in desired order
	 *
	 * @return array Sorted array of plans
	 */
	private function sort_plans_by_order( $plans, $plan_order ) {
		if ( empty( $plan_order ) ) {
			return $plans;
		}

		// Create a position map for quick lookup
		$position_map = array_flip( $plan_order );

		usort(
			$plans,
			function ( $a, $b ) use ( $position_map ) {
				$pos_a = isset( $position_map[ $a['plan_id'] ] ) ? $position_map[ $a['plan_id'] ] : PHP_INT_MAX;
				$pos_b = isset( $position_map[ $b['plan_id'] ] ) ? $position_map[ $b['plan_id'] ] : PHP_INT_MAX;
				return $pos_a - $pos_b;
			}
		);

		return $plans;
	}
}
