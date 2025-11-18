<?php

namespace Sublium_WCS\Includes\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\API;
use WC_Coupon;
use WC_Customer;
use WC_Data_Store;
use WC_DateTime;
use WP_Query;
use WP_REST_Server;
use WP_Term;

class WC extends API {
	/**
	 * Products constructor.
	 */
	public function __construct() {
		$this->base = 'fk-wc';

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/products',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_products' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check_logged_in_user' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/product/search',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_searched_products' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/categories',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_product_categories' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check_logged_in_user' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/customers',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_wc_customers' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/coupons',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_wc_coupons' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/country',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_country_data' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/taxonomies',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_taxonomies' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check_logged_in_user' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/get-category',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_wc_categories' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/tags',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_wc_tags' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/brands',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'get_wc_brands' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);
	}

	/**
	 * Get coupons
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_wc_coupons( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$search = isset( $this->args['search'] ) ? $this->sanitize_rest_args( $this->args['search'], 'string' ) : '';
		$limit  = isset( $this->args['limit'] ) ? $this->sanitize_rest_args( $this->args['limit'], 'int' ) : 10;

		// @todo: Will filter out custom coupons later

		$args = array(
			'posts_per_page' => $limit,
			'orderby'        => 'name',
			'order'          => 'asc',
			'post_type'      => 'shop_coupon',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'meta_query'     => array(
				array(
					'key'     => 'discount_type',
					'value'   => array(
						'subliumrecurring_discount',
						'subliumrecurring_percent_discount',
					),
					'compare' => 'IN',
				),
			),
			'post_status'    => 'publish',
			's'              => $search,
		);

		$coupon_posts = get_posts( $args ); //phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.get_posts_get_posts

		$coupon_data = array();
		foreach ( $coupon_posts as $coupon_post ) {
			$expiry      = false;
			$coupon      = new WC_Coupon( $coupon_post->ID );
			$expiry_date = $coupon->get_date_expires();
			if ( $expiry_date ) {
				$timezone        = $coupon->get_date_expires()->getTimezone(); // get timezone
				$expiry_datetime = new WC_DateTime( $expiry_date->date( 'Y-m-d' ) );
				$now_datetime    = new WC_DateTime();

				$expiry_datetime->setTimezone( $timezone );
				$now_datetime->setTimezone( $timezone );

				$expiry = $now_datetime->getTimestamp() > $expiry_datetime->getTimestamp();
			}
			$coupon_data[] = array(
				'code'          => $coupon->get_code(),
				'discount'      => $coupon->get_amount(),
				'discount_type' => $coupon->get_discount_type(),
				'id'            => $coupon->get_id(),
				'expired'       => $expiry,
			);
		}

		return $this->success_response( array( 'items' => $coupon_data ), empty( $coupon_data ) ? __( 'No coupons found', 'sublium-subscriptions-for-woocommerce' ) : __( 'Coupons fetched successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Get customers
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_wc_customers( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$term  = isset( $this->args['search'] ) ? $this->sanitize_rest_args( $this->args['search'], 'string' ) : '';
		$limit = isset( $this->args['limit'] ) ? $this->sanitize_rest_args( $this->args['limit'], 'int' ) : 10;
		$ids   = array();
		// Search by ID.
		if ( is_numeric( $term ) ) {
			try {
				$customer = new WC_Customer( (int) ( $term ) );
			} catch ( \Exception $e ) {
				return $this->error_response( $e->getMessage() );
			}

			// Customer does not exists.
			if ( 0 !== $customer->get_id() ) {
				$ids = array( $customer->get_id() );
			}
		}

		if ( empty( $ids ) ) {
			try {
				$data_store = WC_Data_Store::load( 'customer' );
			} catch ( \Exception $e ) {
				return $this->error_response( $e->getMessage() );
			}

			$ids = $data_store->search_customers( $term, $limit );
		}

		$found_customers = array();

		foreach ( $ids as $id ) {
			try {
				$customer = new WC_Customer( $id );
			} catch ( \Exception $e ) {
				return $this->error_response( $e->getMessage() );
			}
			/* translators: 1: user display name 2: user ID 3: user email */
			$found_customers[] = array(
				'id'    => $customer->get_id(),
				'email' => $customer->get_email(),
				'name'  => $customer->get_first_name() . ' ' . $customer->get_last_name(),
			);
		}

		return $this->success_response( array( 'items' => $found_customers ), empty( $found_customers ) ? __( 'No customers found', 'sublium-subscriptions-for-woocommerce' ) : __( 'Customers fetched successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Get products
	 */
	public function get_products( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$category_ids  = isset( $this->args['category_ids'] ) ? $this->sanitize_rest_args( $this->args['category_ids'], 'array' ) : array();
		$exclude_ids   = isset( $this->args['exclude_ids'] ) ? $this->sanitize_rest_args( $this->args['exclude_ids'], 'array' ) : array();
		$search        = isset( $this->args['search'] ) ? $this->sanitize_rest_args( $this->args['search'], 'string' ) : '';
		$ids           = isset( $this->args['ids'] ) ? $this->sanitize_rest_args( $this->args['ids'], 'array' ) : array();
		$limit         = isset( $this->args['limit'] ) ? $this->sanitize_rest_args( $this->args['limit'], 'int' ) : 10;
		$page          = isset( $this->args['page'] ) ? $this->sanitize_rest_args( $this->args['page'], 'int' ) : 1;
		$variant       = isset( $this->args['variant'] ) ? $this->sanitize_rest_args( $this->args['variant'], 'bool' ) : false;
		$plan_type     = isset( $this->args['plan_type'] ) ? $this->sanitize_rest_args( $this->args['plan_type'], 'integer' ) : '';
		$taxonomy_id   = isset( $this->args['taxonomy_id'] ) ? $this->sanitize_rest_args( $this->args['taxonomy_id'], 'integer' ) : 0;
		$taxonomy_type = isset( $this->args['taxonomy_type'] ) ? $this->sanitize_rest_args( $this->args['taxonomy_type'], 'string' ) : '';

		$data = self::get_filtered_products( $category_ids, $search, $ids, $limit, $page, $exclude_ids, false, $variant, $plan_type, $taxonomy_id, $taxonomy_type );

		return $this->success_response(
			array(
				'items' => $data['products'],
				'total' => $data['count'],
			),
			empty( $data['products'] ) ? __( 'No products found', 'sublium-subscriptions-for-woocommerce' ) : __( 'Products fetched successfully', 'sublium-subscriptions-for-woocommerce' )
		);
	}

	/**
	 * Get products data
	 *
	 * @param array   $category_ids
	 * @param string  $search
	 * @param array   $ids
	 * @param int     $limit
	 * @param int     $page
	 * @param array   $exclude_ids
	 * @param bool    $only_count
	 * @param bool    $variant
	 * @param integer $plan_type 1=subscribe and save, 2=recurring,3=installment
	 * @param integer $taxonomy_id
	 * @param string  $taxonomy_type
	 *
	 * @return array|int
	 */
	public static function get_filtered_products( $category_ids = array(), $search = '', $ids = array(), $limit = 10, $page = 1, $exclude_ids = array(), $only_count = false, $variant = false, $plan_type = '', $taxonomy_id = 0, $taxonomy_type = '' ) {

		$args = array(
			'post_type'      => ! empty( $ids ) ? array( 'product', 'product_variation' ) : array( 'product' ),
			'posts_per_page' => $limit,
			'paged'          => $page,
			'post_status'    => 'publish',
			'fields'         => 'ids',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			'tax_query'      => array(
				array(
					'taxonomy' => 'product_type',
					'field'    => 'slug',
					'terms'    => \Sublium_WCS\Includes\Main\Plans::get_supported_types(),
					'operator' => 'IN',
				),
				// Filter out products that are excluded from catalog and search (hidden products)
				array(
					'taxonomy' => 'product_visibility',
					'field'    => 'name',
					'terms'    => array( 'exclude-from-catalog', 'exclude-from-search' ),
					'operator' => 'NOT IN',
				),
			),
		);

		// If category IDs are provided, filter by category
		if ( ! empty( $category_ids ) ) {
			$args['tax_query'][] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'term_id',
				'terms'    => $category_ids,
			);
		}

		// If taxonomy ID and type are provided, filter by taxonomy
		if ( ! empty( $taxonomy_id ) && ! empty( $taxonomy_type ) ) {
			$args['tax_query'][] = array(
				'taxonomy' => $taxonomy_type,
				'field'    => 'term_id',
				'terms'    => $taxonomy_id,
			);
		}

		// If specific product IDs are provided, filter by IDs
		if ( ! empty( $ids ) ) {
			$args['post__in'] = $ids;
		}

		// If exclude product IDs are provided, will not be included in the result
		if ( ! empty( $exclude_ids ) ) {
			// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
			$args['post__not_in'] = $exclude_ids;
		}

		// If a search term is provided, filter by search term
		if ( ! empty( $search ) ) {
			$args['s'] = $search;
		}
		if ( ! empty( $search ) ) {
			// Modify the search query to ensure tax_query is respected
			add_filter(
				'posts_search',
				function ( $search, $query ) {
					global $wpdb;

					// Only apply to main query and if 's' is set
					if ( $query->is_main_query() && ! is_admin() && $query->is_search() ) {
						$search = "AND ({$wpdb->posts}.post_title LIKE '%" . esc_sql( $query->get( 's' ) ) . "%')";
					}

					return $search;
				},
				99,
				2
			);
		}

		$include_ids = array();
		if ( ! empty( $plan_type ) && in_array( absint( $plan_type ), array( 1, 2 ) ) ) {
			// For plan types 1 and 2, we need to get the accurate count by calling the function with only_count = true and no pagination
			$count_args                   = $args;
			$count_args['posts_per_page'] = -1; // Get all products for accurate count
			$count_query                  = new WP_Query( $count_args );
			$all_product_ids              = $count_query->posts;

			if ( empty( $all_product_ids ) ) {
				$actual_count = 0;
			} else {
				// Count products that pass the virtual filtering
				$filtered_count = 0;
				foreach ( $all_product_ids as $pid ) {
					$product = wc_get_product( $pid );

					if ( ! $product instanceof \WC_Product ) {
						continue;
					}

					// For plan type 2 (recurring), filter products based on virtual status
					if ( absint( $plan_type ) === 2 ) {
						$should_include = false;

						if ( $product->is_type( 'simple' ) ) {
							// For simple products, include only if virtual
							$should_include = $product->is_virtual();
						} elseif ( $product->is_type( 'variable' ) ) {
							// For variable products, include if at least one variant is virtual
							$variations = $product->get_children();
							foreach ( $variations as $variation_id ) {
								$variation = wc_get_product( $variation_id );
								if ( $variation && $variation->is_virtual() ) {
									$should_include = true;
									break;
								}
							}
						}
					}
					// For plan type 1 (subscribe and save), exclude virtual products
					elseif ( absint( $plan_type ) === 1 ) {
						$should_exclude = false;

						if ( $product->is_type( 'simple' ) ) {
							// For simple products, exclude if virtual
							$should_exclude = $product->is_virtual();
						} elseif ( $product->is_type( 'variable' ) ) {
							// For variable products, exclude if all variants are virtual
							$variations  = $product->get_children();
							$all_virtual = true;
							foreach ( $variations as $variation_id ) {
								$variation = wc_get_product( $variation_id );
								if ( $variation && ! $variation->is_virtual() ) {
									$all_virtual = false;
									break;
								}
							}
							$should_exclude = $all_virtual;
						}

						$should_include = ! $should_exclude;
					}

					if ( $should_include ) {
						++$filtered_count;
						$include_ids[] = (int) $product->get_id();
					}
				}

				$actual_count = $filtered_count;
			}
			if ( ! empty( $include_ids ) ) {
				$args['post__in'] = $include_ids;
			}
		}
		// Fetch products using WP_Query
		$query = new WP_Query( $args );

		if ( ! in_array( absint( $plan_type ), array( 1, 2 ) ) ) {
			$actual_count = $query->found_posts;
		}

		if ( $only_count ) {
			return $actual_count;
		}

		if ( ! $query->have_posts() && empty( $product_ids ) ) {
			return array(
				'products' => array(),
				'count'    => 0,
			);
		}
		$product_ids = $query->posts;

		$products = self::get_product_data( $product_ids, $variant, $exclude_ids, $plan_type );

		return array(
			'products' => $products,
			'count'    => $actual_count,
		);
	}


	/**
	 * Get formatted product data
	 *
	 * @param array  $product_ids
	 * @param bool   $variant
	 * @param array  $exclude_ids
	 * @param string $plan_type
	 *
	 * @return array
	 */
	public static function get_product_data( $product_ids = array(), $variant = false, $exclude_ids = array(), $plan_type = '' ) {
		if ( empty( $product_ids ) ) {
			return array();
		}

		$products = array();
		foreach ( $product_ids as $pid ) {
			$product = wc_get_product( $pid );

			if ( ! $product instanceof \WC_Product ) {
				continue;
			}

			// For plan type 2 (recurring), filter products based on virtual status
			if ( absint( $plan_type ) === 2 ) {
				$should_include = false;

				if ( $product->is_type( 'simple' ) ) {
					// For simple products, include only if virtual
					$should_include = $product->is_virtual();
				} elseif ( $product->is_type( 'variable' ) ) {
					// For variable products, include if at least one variant is virtual
					$variations = $product->get_children();
					foreach ( $variations as $variation_id ) {
						$variation = wc_get_product( $variation_id );
						if ( $variation && $variation->is_virtual() ) {
							$should_include = true;
							break;
						}
					}
				}

				if ( ! $should_include ) {
					continue;
				}
			}

			// For plan type 1 (subscribe and save), exclude virtual products
			if ( absint( $plan_type ) === 1 ) {
				$should_exclude = false;

				if ( $product->is_type( 'simple' ) ) {
					// For simple products, exclude if virtual
					$should_exclude = $product->is_virtual();
				} elseif ( $product->is_type( 'variable' ) ) {
					// For variable products, exclude if all variants are virtual
					$variations  = $product->get_children();
					$all_virtual = true;
					foreach ( $variations as $variation_id ) {
						$variation = wc_get_product( $variation_id );
						if ( $variation && ! $variation->is_virtual() ) {
							$all_virtual = false;
							break;
						}
					}
					$should_exclude = $all_virtual;
				}

				if ( $should_exclude ) {
					continue;
				}
			}

			// Determine virtual status
			$is_virtual = $product->is_virtual();
			if ( $product->is_type( 'variable' ) ) {
				// For variable products, check if all variations are virtual
				$variations  = $product->get_children();
				$all_virtual = true;
				foreach ( $variations as $variation_id ) {
					$variation = wc_get_product( $variation_id );
					if ( $variation && ! $variation->is_virtual() ) {
						$all_virtual = false;
						break;
					}
				}
				$is_virtual = $all_virtual;
			}

			// Basic product data
			$product_data = array(
				'id'            => $product->get_id(),
				'title'         => wp_strip_all_tags( $product->get_name() ),
				'price_html'    => $product->get_price_html(),
				'price'         => $product->get_price(),
				'regular_price' => $product->get_regular_price(),
				'sale_price'    => $product->get_sale_price(),
				'virtual'       => $is_virtual,
				'image'         => wp_get_attachment_image_url( $product->get_image_id(), 'thumbnail' ),
				'permalink'     => $product->get_permalink(),
				'type'          => $product->get_type(),
				'variants'      => array(),
			);

			// If the product is a variable product, get its variations
			if ( $variant && $product->is_type( 'variable' ) ) {

				// Get child products (variations)
				$variations = $product->get_children();
				foreach ( $variations as $variation_id ) {
					if ( in_array( (int) ( $variation_id ), $exclude_ids, true ) ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UndefinedVariable
						continue;
					}
					// Get WC_Product_Variation object
					$variation = wc_get_product( $variation_id );

					if ( absint( $plan_type ) === 2 && ! $variation->is_virtual() ) {
						continue;

					}
					if ( absint( $plan_type ) === 1 && $variation->is_virtual() ) {
						continue;

					}
					$attributes = $variation->get_attributes();

					if ( count( $attributes ) > 2 ) {
						$_title = $variation->get_title() . ' - ' . wc_get_formatted_variation( $variation, true, true, true );
					} else {
						$_title = $variation->get_name();
					}

					// Variation data
					$variant_data = array(
						'id'            => $variation->get_id(),
						'title'         => $_title,
						'parent'        => $product->get_id(),
						'price_html'    => $variation->get_price_html(),
						'virtual'       => $variation->is_virtual(),
						'price'         => $variation->get_price(),
						'regular_price' => $variation->get_regular_price(),
						'sale_price'    => $variation->get_sale_price(),
						'image'         => wp_get_attachment_image_url( $variation->get_image_id(), 'thumbnail' ) ?: $product_data['image'],
						// Use parent image if variation lacks one
					);
					$product_data['variants'][] = $variant_data;
				}
			}

			$products[] = $product_data;
		}

		return $products;
	}

	/**
	 * Get searched products By using woocommerce datastore
	 * no support for category
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_searched_products( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$exclude_ids = isset( $this->args['exclude_ids'] ) ? $this->sanitize_rest_args( $this->args['exclude_ids'], 'array' ) : array();
		$search      = isset( $this->args['search'] ) ? $this->sanitize_rest_args( $this->args['search'], 'string' ) : '';
		$ids         = isset( $this->args['ids'] ) ? $this->sanitize_rest_args( $this->args['ids'], 'array' ) : array();
		$limit       = isset( $this->args['limit'] ) ? $this->sanitize_rest_args( $this->args['limit'], 'int' ) : 10;
		$variant     = isset( $this->args['variant'] ) ? $this->sanitize_rest_args( $this->args['variant'], 'bool' ) : false;
		$plan_type   = isset( $this->args['plan_type'] ) ? $this->sanitize_rest_args( $this->args['plan_type'], 'integer' ) : '';

		$data_store  = WC_Data_Store::load( 'product' );
		$product_ids = $data_store->search_products( $search, '', ! empty( $ids ), false, $limit, $ids, $exclude_ids );

		$products = self::get_product_data( $product_ids, $variant, $exclude_ids, $plan_type );

		return $this->success_response( array( 'items' => $products ), empty( $products ) ? __( 'No products found', 'sublium-subscriptions-for-woocommerce' ) : __( 'Products fetched successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Get product categories
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_product_categories( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$search = isset( $this->args['search'] ) ? $this->sanitize_rest_args( $this->args['search'], 'string' ) : '';

		$param = array(
			'offset'     => 0,
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'orderby'    => 'name',
			'order'      => 'ASC',
			'search'     => $search,
		);

		$categories = get_terms( $param );

		$category_data = array();

		foreach ( $categories as $category ) {
			if ( ! $category instanceof WP_Term ) {
				continue;
			}
			$category_data[] = array(
				'key'   => $category->term_id,
				'label' => $category->name,
			);
		}

		return $this->success_response( array( 'items' => $category_data ), empty( $categories ) ? __( 'No categories found', 'sublium-subscriptions-for-woocommerce' ) : __( 'Categories fetched successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Get country data
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_country_data( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$search    = isset( $this->args['search'] ) ? $this->sanitize_rest_args( $this->args['search'], 'string' ) : '';
		$countries = WC()->countries->get_countries();
		$states    = WC()->countries->get_states();
		$result    = array();

		foreach ( $countries as $code => $country_name ) {
			if ( empty( $search ) || stripos( $country_name, $search ) !== false ) {
				$result[] = array(
					'country_code' => $code,
					'country_name' => $country_name,
					'states'       => isset( $states[ $code ] ) ? $states[ $code ] : array(),
				);
			}
		}

		return $this->success_response( array( 'items' => $result ), empty( $result ) ? __( 'No countries found', 'sublium-subscriptions-for-woocommerce' ) : __( 'Countries fetched successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Get taxonomies (categories, brands, tags)
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_taxonomies( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$search   = isset( $this->args['search'] ) ? $this->sanitize_rest_args( $this->args['search'], 'string' ) : '';
		$type     = isset( $this->args['type'] ) ? $this->sanitize_rest_args( $this->args['type'], 'string' ) : 'categories';
		$taxonomy = $type;

		// Check if taxonomy exists
		if ( ! taxonomy_exists( $taxonomy ) ) {
			// Try alternative brand taxonomies
			if ( $type === 'brands' ) {
				$brand_taxonomies = apply_filters( 'sublium_wcs_brand_taxonomies', array( 'product_brand' ) );
				$taxonomy_found   = false;

				foreach ( $brand_taxonomies as $brand_taxonomy ) {
					if ( taxonomy_exists( $brand_taxonomy ) ) {
						$taxonomy       = $brand_taxonomy;
						$taxonomy_found = true;
						break;
					}
				}

				if ( ! $taxonomy_found ) {
					return $this->success_response( array( 'items' => array() ), __( 'Brand taxonomy not found.', 'sublium-subscriptions-for-woocommerce' ) );
				}
			} else {
				/* translators: %s: taxonomy name */
				return $this->error_response( sprintf( __( 'Taxonomy %s does not exist', 'sublium-subscriptions-for-woocommerce' ), $taxonomy ) );
			}
		}

		$param = array(
			'offset'     => 0,
			'taxonomy'   => $taxonomy,
			'hide_empty' => true,
			'orderby'    => 'name',
			'order'      => 'ASC',
		);

		if ( ! empty( $search ) ) {
			$param['search'] = $search;
		}

		$terms = get_terms( $param );

		if ( is_wp_error( $terms ) ) {
			return $this->error_response( $terms->get_error_message() );
		}

		$items = array();

		foreach ( $terms as $term ) {
			if ( ! $term instanceof WP_Term ) {
				continue;
			}
			$items[] = array(
				'key'   => $term->term_id,
				'label' => $term->name,
				'slug'  => $term->slug,
				'count' => $term->count,
			);
		}

		/* translators: %s: taxonomy type (e.g., categories, tags, brands) */
		$message = empty( $items ) ? sprintf( __( 'No %s found', 'sublium-subscriptions-for-woocommerce' ), $type ) : sprintf( __( '%s fetched successfully', 'sublium-subscriptions-for-woocommerce' ), ucfirst( $type ) );

		return $this->success_response( array( 'items' => $items ), $message );
	}

	/**
	 * Build hierarchical term structure recursively
	 *
	 * @param int    $parent_id Parent term ID
	 * @param string $taxonomy Taxonomy name
	 * @param array  $exclude_ids Array of term IDs to exclude
	 * @param string $search Optional search term
	 * @param string $parent_label Parent label path for building hierarchical labels
	 *
	 * @return array Array of child terms with hierarchical structure
	 */
	protected function build_hierarchical_terms( $parent_id, $taxonomy, $exclude_ids = array(), $search = '', $parent_label = '' ) {
		$args = array(
			'taxonomy'   => $taxonomy,
			'parent'     => $parent_id,
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		);

		if ( ! empty( $search ) ) {
			$args['search'] = $search;
		}

		if ( ! empty( $exclude_ids ) ) {
			$args['exclude'] = $exclude_ids;// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude
		}

		$terms = get_terms( $args );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return array();
		}

		$result = array();

		foreach ( $terms as $term ) {
			if ( ! $term instanceof WP_Term ) {
				continue;
			}

			// Build hierarchical label
			$label = ! empty( $parent_label ) ? $parent_label . ' → ' . $term->name : $term->name;

			$term_data = array(
				'id'    => $term->term_id,
				'label' => $term->name,
				'title' => $label,
			);

			// Recursively get children
			$children = $this->build_hierarchical_terms( $term->term_id, $taxonomy, $exclude_ids, $search, $label );

			if ( ! empty( $children ) ) {
				$term_data['children'] = $children;
			}

			$result[] = $term_data;
		}

		return $result;
	}

	/**
	 * Get WooCommerce product categories with hierarchical structure
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_wc_categories( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$search      = isset( $this->args['search'] ) ? $this->sanitize_rest_args( $this->args['search'], 'string' ) : '';
		$exclude_ids = isset( $this->args['exclude_ids'] ) ? $this->sanitize_rest_args( $this->args['exclude_ids'], 'array' ) : array();
		$limit       = isset( $this->args['limit'] ) ? $this->sanitize_rest_args( $this->args['limit'], 'int' ) : 10;
		$offset      = isset( $this->args['offset'] ) ? $this->sanitize_rest_args( $this->args['offset'], 'int' ) : 0;

		// Get top-level categories (parent = 0)
		$args = array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
			'number'     => $limit,
			'offset'     => $offset,
		);

		if ( ! empty( $search ) ) {
			$args['search'] = $search;
		}

		if ( ! empty( $exclude_ids ) ) {
			$args['exclude'] = $exclude_ids;// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude
		}

		$parent_categories = get_terms( $args );

		if ( is_wp_error( $parent_categories ) ) {
			return $this->error_response( $parent_categories->get_error_message() );
		}

		$category_data = array();

		foreach ( $parent_categories as $category ) {
			if ( ! $category instanceof WP_Term ) {
				continue;
			}

			$cat_data = array(
				'id'    => $category->term_id,
				'title' => $category->name,
				'label' => $category->name,
			);

			// Get child categories recursively
			$children = $this->build_hierarchical_terms( $category->term_id, 'product_cat', $exclude_ids, $search, $category->name );

			if ( ! empty( $children ) ) {
				$cat_data['children'] = $children;
			}

			$category_data[] = $cat_data;
		}

		return $this->success_response(
			array( 'items' => $category_data ),
			empty( $category_data ) ? __( 'No categories found', 'sublium-subscriptions-for-woocommerce' ) : __( 'Categories fetched successfully', 'sublium-subscriptions-for-woocommerce' )
		);
	}

	/**
	 * Get WooCommerce product tags (flat structure)
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_wc_tags( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$search      = isset( $this->args['search'] ) ? $this->sanitize_rest_args( $this->args['search'], 'string' ) : '';
		$exclude_ids = isset( $this->args['exclude_ids'] ) ? $this->sanitize_rest_args( $this->args['exclude_ids'], 'array' ) : array();
		$limit       = isset( $this->args['limit'] ) ? $this->sanitize_rest_args( $this->args['limit'], 'int' ) : 10;
		$offset      = isset( $this->args['offset'] ) ? $this->sanitize_rest_args( $this->args['offset'], 'int' ) : 0;

		$args = array(
			'taxonomy'   => 'product_tag',
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
			'number'     => $limit,
			'offset'     => $offset,
		);

		if ( ! empty( $search ) ) {
			$args['search'] = $search;
		}

		if ( ! empty( $exclude_ids ) ) {
			$args['exclude'] = $exclude_ids;// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude
		}

		$tags = get_terms( $args );

		if ( is_wp_error( $tags ) ) {
			return $this->error_response( $tags->get_error_message() );
		}

		$tag_data = array();

		foreach ( $tags as $tag ) {
			if ( ! $tag instanceof WP_Term ) {
				continue;
			}

			$tag_data[] = array(
				'id'    => $tag->term_id,
				'label' => $tag->name,
			);
		}

		return $this->success_response(
			array( 'items' => $tag_data ),
			empty( $tag_data ) ? __( 'No tags found', 'sublium-subscriptions-for-woocommerce' ) : __( 'Tags fetched successfully', 'sublium-subscriptions-for-woocommerce' )
		);
	}

	/**
	 * Get WooCommerce product brands with hierarchical structure
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_wc_brands( $request ) { //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$search      = isset( $this->args['search'] ) ? $this->sanitize_rest_args( $this->args['search'], 'string' ) : '';
		$exclude_ids = isset( $this->args['exclude_ids'] ) ? $this->sanitize_rest_args( $this->args['exclude_ids'], 'array' ) : array();
		$limit       = isset( $this->args['limit'] ) ? $this->sanitize_rest_args( $this->args['limit'], 'int' ) : 10;
		$offset      = isset( $this->args['offset'] ) ? $this->sanitize_rest_args( $this->args['offset'], 'int' ) : 0;

		// Detect brand taxonomy
		$brand_taxonomies = apply_filters( 'sublium_wcs_brand_taxonomies', array( 'product_brand' ) );
		$brand_taxonomy   = null;

		foreach ( $brand_taxonomies as $taxonomy ) {
			if ( taxonomy_exists( $taxonomy ) ) {
				$brand_taxonomy = $taxonomy;
				break;
			}
		}

		if ( ! $brand_taxonomy ) {
			return $this->success_response( array( 'items' => array() ), __( 'Brand taxonomy not found.', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Get top-level brands (parent = 0)
		$args = array(
			'taxonomy'   => $brand_taxonomy,
			'parent'     => 0,
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
			'number'     => $limit,
			'offset'     => $offset,
		);

		if ( ! empty( $search ) ) {
			$args['search'] = $search;
		}

		if ( ! empty( $exclude_ids ) ) {
			$args['exclude'] = $exclude_ids;// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude
		}

		$parent_brands = get_terms( $args );

		if ( is_wp_error( $parent_brands ) ) {
			return $this->error_response( $parent_brands->get_error_message() );
		}

		$brand_data = array();

		foreach ( $parent_brands as $brand ) {
			if ( ! $brand instanceof WP_Term ) {
				continue;
			}

			$brand_item = array(
				'id'    => $brand->term_id,
				'title' => $brand->name,
				'label' => $brand->name,
			);

			// Get child brands recursively
			$children = $this->build_hierarchical_terms( $brand->term_id, $brand_taxonomy, $exclude_ids, $search, $brand->name );

			if ( ! empty( $children ) ) {
				$brand_item['children'] = $children;
			}

			$brand_data[] = $brand_item;
		}

		return $this->success_response(
			array( 'items' => $brand_data ),
			empty( $brand_data ) ? __( 'No brands found', 'sublium-subscriptions-for-woocommerce' ) : __( 'Brands fetched successfully', 'sublium-subscriptions-for-woocommerce' )
		);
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
