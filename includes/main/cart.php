<?php

namespace Sublium_WCS\Includes\Main;

use Sublium_WCS\Includes\Helpers\Data;
use Sublium_WCS\Includes\Helpers\Language;

use Sublium_WCS\Includes\Funnelkit\Fkcart;
use Sublium_WCS\Includes\Helpers\Plan as PlansHelper;
use Sublium_WCS\Includes\Logger;
use Sublium_WCS\Includes\Main\Plans as PlansController;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Helpers\Template;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class Cart {
	/**
	 * @var Cart
	 */
	use Instance;

	private static $ajax_action_data = array();

	/**
	 * Static cache for recurring cart calculations to avoid memory issues
	 *
	 * @var array Cache key => Recurring carts array
	 * @since 1.0.0
	 */
	private static $recurring_carts_cache = array();

	public $calculation_type    = 'none';
	private $recurring_cart_key = 'none';

	private function __construct() {
		$this->register_price_calculation_hooks();
		$this->register_cart_display_hooks();
		$this->register_cart_item_hooks();
		$this->register_ajax_hooks();
		$this->register_coupon_hooks();
		$this->register_cache_clear_hooks();

		Fkcart::init();
	}

	/**
	 * Register price calculation related hooks.
	 */
	private function register_price_calculation_hooks() {

		add_action( 'woocommerce_before_calculate_totals', array( $this, 'add_calculation_price_filter' ) );
		add_filter( 'woocommerce_calculated_total', array( $this, 'calculate_subscription_totals' ), 1000 );
		add_filter( 'woocommerce_product_needs_shipping', array( $this, 'disable_shipping_for_installments_cart' ), 999, 2 );
	}

	/**
	 * Register cart display related hooks.
	 */
	private function register_cart_display_hooks() {
		add_action( 'woocommerce_review_order_after_order_total', array( $this, 'display_recurring_totals' ) );
		add_action( 'woocommerce_cart_totals_after_order_total', array( $this, 'display_recurring_totals' ) );
		// Run after ADP (priority 10000) to ensure Sublium plan selectors are not removed
		add_filter( 'woocommerce_cart_item_price', array( $this, 'display_plan_selector_at_cart' ), 10001, 3 );
		// add_filter( 'woocommerce_cart_item_subtotal', [ $this, 'display_cart_item_sub_total' ], 9999, 2 );
	}

	/**
	 * Register cart item data hooks.
	 */
	private function register_cart_item_hooks() {
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_cart_item_data' ), 10, 2 );
		add_filter( 'woocommerce_update_cart_action_cart_updated', array( $this, 'update_cart_item_data' ), 10 );
		add_action( 'woocommerce_cart_loaded_from_session', array( $this, 'update_cart_item_data' ), 5 );
		add_filter( 'woocommerce_add_cart_item', array( $this, 'update_plan_to_bump_product_switcher' ), 99999 );
	}

	private function register_coupon_hooks() {
		// Coupon hooks removed - signup fees are now included in coupon discounts by default
	}

	/**
	 * Register hooks to clear recurring carts cache when cart changes
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private function register_cache_clear_hooks() {
		add_action( 'woocommerce_remove_cart_item', array( __CLASS__, 'clear_recurring_carts_cache' ), 10 );
		add_action( 'woocommerce_cart_item_removed', array( __CLASS__, 'clear_recurring_carts_cache' ), 10 );
		add_action( 'woocommerce_cart_emptied', array( __CLASS__, 'clear_recurring_carts_cache' ), 10 );
		add_action( 'woocommerce_applied_coupon', array( __CLASS__, 'clear_recurring_carts_cache' ), 10 );
		add_action( 'woocommerce_removed_coupon', array( __CLASS__, 'clear_recurring_carts_cache' ), 10 );
	}

	/**
	 * Register AJAX related hooks.
	 */
	private function register_ajax_hooks() {
		add_action( 'woocommerce_checkout_update_order_review', array( __CLASS__, 'ajax_update_cart_plan' ), - 20 );
	}

	/**
	 * Disable shipping calculation for installment and recurring cart items.
	 *
	 * @param bool        $status Whether the product needs shipping.
	 * @param \WC_Product $product The product object.
	 *
	 * @return bool Modified status.
	 */
	public function disable_shipping_for_installments_cart( bool $status, \WC_Product $product ): bool {
		$sublium_plan = $product->get_meta( 'sublium_wcs_plan' );
		$sublium_plan = absint( $sublium_plan );

		if ( $sublium_plan === 0 ) {
			return $status;
		}

		$plan = PlansController::get_plan_by_id( $sublium_plan, $product );
		if ( is_null( $plan ) ) {
			return $status;
		}

		// Only apply shipping for type 1 plans
		if ( $plan->get_type() === 1 ) {
			return $status;
		}

		return false;
	}

	/**
	 * Update plan data for bump products during cart updates.
	 *
	 * @param array $cart_item The cart item data.
	 *
	 * @return array The modified cart item data.
	 */
	public function update_plan_to_bump_product_switcher( array $cart_item ): array {
		$plan_id = $this->get_plan_id_from_cart_item( $cart_item );
		if ( $plan_id > 0 ) {
			$cart_item['sublium_wcs_plan'] = $plan_id;
			$cart_item['data']->update_meta_data( 'sublium_wcs_plan', $plan_id );
		}

		return $cart_item;
	}

	/**
	 * Extract plan ID from cart item based on product keys.
	 *
	 * @param array $cart_item The cart item data.
	 *
	 * @return int|null The plan ID or null if not found.
	 */
	private function get_plan_id_from_cart_item( array $cart_item ): ?int {
		if ( isset( $cart_item['_wfob_product_key'] ) && isset( self::$ajax_action_data['wfob_product_key'] ) && $cart_item['_wfob_product_key'] === self::$ajax_action_data['wfob_product_key'] ) {
			return self::$ajax_action_data['plan_id'];
		}

		if ( isset( $cart_item['_wfacp_product_key'] ) && isset( self::$ajax_action_data['wfacp_product_key'] ) && $cart_item['_wfacp_product_key'] === self::$ajax_action_data['wfacp_product_key'] ) {
			return self::$ajax_action_data['plan_id'];
		}

		return null;
	}

	public function display_cart_item_sub_total( $price, $cart_item ): string {

		if ( $this->if_cart_item_is_free_trial( $cart_item ) ) {
			return wc_price( $cart_item['line_subtotal'] );
		}

		return $price;
	}

	/**
	 * Display plan selector HTML at the cart.
	 *
	 * @param string $price The price HTML.
	 * @param array  $cart_item The cart item data.
	 * @param string $cart_item_key The cart item key.
	 *
	 * @return string The modified price HTML with plan selector.
	 */
	public function display_plan_selector_at_cart( $price, array $cart_item, string $cart_item_key ): string {
		if ( did_action( 'woocommerce_before_mini_cart_contents' ) ) {
			return $price;
		}
		if ( empty( $cart_item ) ) {
			return $price;
		}
		// do not render for funnelkit cart free product
		if ( isset( $cart_item['_fkcart_free_gift'] ) ) {
			return $price;
		}
		ob_start();
		if ( \Sublium_WCS\Includes\Helpers\Data::allow_upgrade_to_subscription() ) {
			self::render_upgrade_button( $cart_item, $cart_item_key, $cart_item['data'] );
		} else {
			self::get_instance()->display_plan_price( $cart_item );
		}
		$price .= ob_get_clean();
		return $price;
	}

	/**
	 * Render the upgrade button for cart items
	 *
	 * @param array       $cart_item     The cart item data
	 * @param string      $cart_item_key The cart item key
	 * @param \WC_Product $product       The product object
	 * @return void
	 */
	public static function render_upgrade_button( $cart_item, $cart_item_key, $product ) {
		if ( empty( $cart_item ) ) {
			self::upgrade_button( $product, $cart_item_key );
			return;
		}
		$is_user_selected_before = isset( $cart_item['sublium_wcs_plan_selected'] ) && 'yes' === $cart_item['sublium_wcs_plan_selected'];
		if ( $is_user_selected_before || ( isset( $cart_item['sublium_wcs_plan'] ) && $cart_item['sublium_wcs_plan'] > 0 ) ) {
			?>
			<div class="wfacp_sublium_plan_selector">
				<?php \Sublium_WCS\Includes\Main\Plans::get_plans_selectors( $cart_item['data'], $cart_item_key ); ?>
			</div>
			<?php
		} else {
			self::upgrade_button( $cart_item['data'], $cart_item_key );
		}
	}

	/**
	 * Display upgrade button for product
	 *
	 * @param \WC_Product $product       The product object
	 * @param string      $cart_item_key The cart item key
	 * @return false|void Returns false if product is invalid, void otherwise
	 */
	public static function upgrade_button( $product, $cart_item_key = '' ) {
		if ( ! $product instanceof \WC_Product ) {
			return false;
		}
		$plans      = Plans::get_sorted_plans_by_product( $product );
		$first_plan = reset( $plans );

		if ( empty( $plans ) || ! $first_plan ) {
			return false;
		}
		?>
		<div class="sublium_plan">
				<div class='sublium_upgrade_plan'>
					<button class='sublium_upgrade_plan_btn sublium_real_cart_item' data-cart-key="<?php echo esc_attr( $cart_item_key ); ?>" data-plan-id="<?php echo esc_attr( $first_plan->get_id() ); ?>">
						<?php echo esc_html( Data::allow_upgrade_to_subscription_text( $plans ) ); ?>
						<input type="hidden" class="sublium_option_plan" name="cart[<?php echo esc_attr( $cart_item_key ); ?>][sublium-option-plan]" value="0">
					</button>

				</div>
			</div>
		<?php
	}



	/**
	 * Add a filter to modify the available variation data to add plan data.
	 */
	public function calculate_price() {
		$cart = WC()->cart;
		if ( empty( $cart->cart_contents ) ) {
			return false;
		}
		foreach ( $cart->cart_contents as $cart_item_key => $cart_item ) {
			if ( ! $this->is_plan( $cart_item ) ) {
				continue;
			}
			$is_need_calculation = apply_filters( 'sublium_wcs_need_calculate_price', true, $cart_item, $cart_item_key );
			if ( true === $is_need_calculation ) {
				// Use set_subscription_prices_for_calculation which handles base price correctly
				// It will get regular_price internally to avoid double-discounting
				$product       = $cart_item['data'];
				$sublium_price = $this->set_subscription_prices_for_calculation( $product->get_price(), $product );
				$cart_item['data']->set_price( $sublium_price );
				$cart_item['data']->update_meta_data( 'is_sublium_wcs_discount', $sublium_price );
			}
		}
	}


	/**
	 * Check if the cart contains any subscription plans.
	 *
	 * @return bool True if the cart contains a plan, false otherwise.
	 */
	public function cart_contains_plan(): bool {
		$cart = WC()->cart;

		if ( empty( $cart->cart_contents ) ) {
			return false;
		}

		foreach ( $cart->cart_contents as $cart_item ) {
			if ( $this->is_plan( $cart_item ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check if a cart item is a plan.
	 *
	 * @param array $cart_item The cart item data.
	 *
	 * @return bool True if the cart item is a plan, false otherwise.
	 */
	public function is_plan( $cart_item ) {
		return ( isset( $cart_item['sublium_wcs_plan'] ) && ! empty( $cart_item['sublium_wcs_plan'] ) ) ? true : false;
	}

	/**
	 * Set subscription prices for calculation.
	 *
	 * @param float|null  $price The product price.
	 * @param \WC_Product $product The product object.
	 *
	 * @return float|null The modified price.
	 */
	public function set_subscription_prices_for_calculation( $price, \WC_Product $product ) {

		// Return unchanged price if null or no plan ID exists
		if ( is_null( $price ) ) {
			return $price;
		}

		$is_backend_process = PlansHelper::get_runtime_meta( $product, 'sublium_is_backend' );

		if ( ! empty( $is_backend_process ) && $is_backend_process['product_status'] === 'updated' ) {
			return $price;
		}

		// do not apply discount at Upgrade UI for Normal Cart Items
		$sublium_upgrade_subscription_cart_item = PlansHelper::get_runtime_meta( $product, 'sublium_upgrade_subscription_cart_item' );
		if ( ! empty( $sublium_upgrade_subscription_cart_item ) && $sublium_upgrade_subscription_cart_item === 'yes' ) {
			return $price;
		}

		$plan_id = $this->get_product_plan_id( $product );
		if ( empty( $plan_id ) ) {
			return $price;
		}

		// Get plan and return unchanged price if no plan found
		$plan = PlansController::get_plan_by_id( $plan_id, $product );
		if ( empty( $plan ) ) {
			return $price;
		}

		$price = apply_filters( 'sublium_wcs_subscription_product_price', $price, $product, $this );

		// Calculate price based on calculation type
		$modified_price = $price;
		if ( $price > 0 ) {
			switch ( $this->calculation_type ) {
				case 'none':
					$modified_price = $plan->calculate_initial_price( $price, $product );
					break;
				case 'recurring_total':
					$modified_price = $plan->get_recurring_cart_price( $price, $product );
					break;
			}
		}
		// $this->add_calculation_price_filter();
		return apply_filters( 'sublium_wcs_subscription_price', $modified_price, $plan, $product, $this->calculation_type );
	}

	/**
	 * Get plan ID from product, checking both runtime meta and stored meta.
	 *
	 * @param \WC_Product $product The product object.
	 *
	 * @return int|null The plan ID or null if not found.
	 */
	protected function get_product_plan_id( \WC_Product $product ) {
		$runtime_plan = PlansHelper::get_runtime_meta( $product, 'sublium_wcs_plan' );
		if ( ! empty( $runtime_plan ) ) {
			return $runtime_plan;
		}

		$meta_plan = $product->get_meta( 'sublium_wcs_plan' );

		return ! empty( $meta_plan ) ? $meta_plan : null;
	}

	/**
	 * Helper method to calculate initial payment amount.
	 *
	 * @param object      $plan The plan object.
	 * @param float       $price The product price.
	 * @param \WC_Product $product The product object.
	 *
	 * @return float The initial payment amount.
	 */
	public function calculate_initial_payment( $plan, $price, $product ) {

		return $plan->calculate_initial_price( $price, $product );
	}

	/**
	 * Calculate subscription totals for the cart.
	 *
	 * This method processes subscription items and creates recurring carts
	 * to handle subscription pricing and totals.
	 *
	 * @param float $total The calculated total.
	 *
	 * @return float The modified total.
	 */
	public function calculate_subscription_totals( float $total ): float {
		try {
			if ( 'none' !== $this->calculation_type ) {
				return $total;
			}

			WC()->cart->total = ( $total < 0 ) ? 0 : $total;

			// Generate cache key based on cart contents
			$cache_key = $this->get_recurring_carts_cache_key();

			// Check if we have cached recurring carts
			if ( isset( self::$recurring_carts_cache[ $cache_key ] ) ) {
				return $total;
			}

			// Extract these sections into separate methods
			$subscription_groups = $this->group_cart_items_by_recurring_key();
			$recurring_carts     = $this->build_recurring_carts( $subscription_groups );

			// Reset calculation type and store recurring carts in static cache
			$this->calculation_type                    = $this->recurring_cart_key = 'none';
			self::$recurring_carts_cache[ $cache_key ] = $recurring_carts;

			// Also set on cart object for backward compatibility
			WC()->cart->sublium_wcs_recurring_carts = $recurring_carts;

			return $total;
		} catch ( \Exception | \Error $e ) {
			Logger::log( 'Error calculating subscription totals: ' . $e->getMessage(), 'error' );
			do_action( 'sublium_wcs_subscription_calculation_error', $e );

			return $total;
		}
	}

	/**
	 * Get cache key for recurring carts based on cart contents
	 *
	 * @return string Cache key
	 * @since 1.0.0
	 */
	private function get_recurring_carts_cache_key(): string {
		$cart = WC()->cart;
		if ( empty( $cart->cart_contents ) ) {
			return 'empty';
		}

		// Build key from cart item keys and plan IDs
		$key_parts = array();
		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			if ( $this->is_plan( $cart_item ) ) {
				$plan_id     = $cart_item['sublium_wcs_plan'] ?? 0;
				$key_parts[] = $cart_item_key . '_' . absint( $plan_id );
			}
		}

		// Add cart total and coupon codes to key
		$key_parts[] = 'total_' . $cart->get_cart_contents_total();
		$key_parts[] = 'coupons_' . implode( '_', $cart->get_applied_coupons() );

		return md5( implode( '|', $key_parts ) );
	}

	/**
	 * Get cached recurring carts for current cart
	 *
	 * @return array Recurring carts array or empty array if not cached
	 * @since 1.0.0
	 */
	private function get_cached_recurring_carts(): array {
		$cache_key = $this->get_recurring_carts_cache_key();
		return isset( self::$recurring_carts_cache[ $cache_key ] ) ? self::$recurring_carts_cache[ $cache_key ] : array();
	}

	/**
	 * Get recurring carts for current cart (public method for other classes)
	 * Returns from static cache, also sets on cart object for backward compatibility
	 *
	 * @return array Recurring carts array
	 * @since 1.0.0
	 */
	public static function get_recurring_carts(): array {
		$instance        = self::get_instance();
		$recurring_carts = $instance->get_cached_recurring_carts();

		// Set on cart object for backward compatibility with existing code
		if ( WC()->cart ) {
			WC()->cart->sublium_wcs_recurring_carts = $recurring_carts;
		}

		return $recurring_carts;
	}

	/**
	 * Clear recurring carts cache
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function clear_recurring_carts_cache(): void {
		self::$recurring_carts_cache = array();
	}

	/**
	 * Group cart items by their recurring key.
	 *
	 * @return array An array of cart item keys grouped by recurring key.
	 */
	protected function group_cart_items_by_recurring_key(): array {
		$subscription_groups = array();

		// Group cart items by their recurring key
		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			if ( $this->is_plan( $cart_item ) ) {
				$recurring_key                           = $this->get_recurring_cart_key( $cart_item );
				$subscription_groups[ $recurring_key ][] = $cart_item_key;
			}
		}

		return $subscription_groups;
	}

	/**
	 * Build recurring carts from subscription groups.
	 *
	 * @param array $subscription_groups Cart items grouped by recurring key.
	 *
	 * @return array Array of recurring cart objects.
	 */
	protected function build_recurring_carts( array $subscription_groups ): array {
		$recurring_carts        = array();
		$this->calculation_type = 'recurring_total';

		// Calculate totals for each recurring group
		foreach ( $subscription_groups as $recurring_cart_key => $subscription_group ) {
			$recurring_cart = $this->create_recurring_cart_for_group( $recurring_cart_key, $subscription_group );

			if ( $recurring_cart ) {
				$recurring_carts[ $recurring_cart_key ] = $recurring_cart;
			}
		}

		return $recurring_carts;
	}

	/**
	 * Create a recurring cart for a subscription group.
	 *
	 * @param string $recurring_cart_key The recurring cart key.
	 * @param array  $subscription_group Array of cart item keys in this group.
	 *
	 * @return object|null The recurring cart object or null on failure.
	 */
	protected function create_recurring_cart_for_group( string $recurring_cart_key, array $subscription_group ) {
		$recurring_cart    = clone WC()->cart;
		$cart_item_to_take = null;

		$applied_coupons = WC()->cart->get_applied_coupons();
		foreach ( $applied_coupons as $index => $coupon ) {
			$_coupon = new \WC_Coupon( $coupon );
			if ( ! in_array( $_coupon->get_discount_type(), array( 'subliumrecurring_discount', 'subliumrecurring_percent_discount' ), true ) ) {
				unset( $applied_coupons[ $index ] );
			}
		}
		$recurring_cart->applied_coupons = $applied_coupons;
		// Remove items not in this subscription group
		foreach ( $recurring_cart->get_cart() as $cart_item_key_inner => $cart_item_inner ) {
			if ( ! in_array( $cart_item_key_inner, $subscription_group, true ) ) {
				unset( $recurring_cart->cart_contents[ $cart_item_key_inner ] );
				continue;
			}
			$cart_item_to_take = $cart_item_inner;
		}

		if ( ! $cart_item_to_take ) {
			return null;
		}

		// Set up recurring cart with plan data
		$this->setup_recurring_cart( $recurring_cart, $recurring_cart_key, $cart_item_to_take );

		// Calculate totals, shipping, and fees
		$recurring_cart->calculate_totals();
		$recurring_cart->calculate_shipping();
		$recurring_cart->calculate_fees();

		// Clone and finalize the recurring cart
		$final_cart                        = clone $recurring_cart;
		$final_cart->removed_cart_contents = array();

		return $final_cart;
	}

	/**
	 * Set up recurring cart with plan data.
	 *
	 * @param object $recurring_cart The recurring cart object.
	 * @param string $recurring_cart_key The recurring cart key.
	 * @param array  $cart_item_to_take A representative cart item from this group.
	 */
	protected function setup_recurring_cart( $recurring_cart, string $recurring_cart_key, array $cart_item_to_take ): void {
		$plan_id = $cart_item_to_take['sublium_wcs_plan'];
		$plan    = PlansController::get_plan_by_id( $plan_id, $cart_item_to_take['data'] );

		// Skip if no valid plan
		if ( ! $plan ) {
			return;
		}

		// Set up recurring cart details
		$this->recurring_cart_key              = $recurring_cart_key;
		$recurring_cart->sublium_wcs_plan      = $plan_id;
		$recurring_cart->recurring_cart_key    = $recurring_cart_key;
		$recurring_cart->start_date            = $plan->get_start_date();
		$recurring_cart->sublium_wcs_plan_data = $plan->get_plan_data();
		$recurring_cart->sublium_wcs_plan_type = $plan->get_type();
		$recurring_cart->billing_frequency     = $plan->get_billing_frequency();
		$recurring_cart->billing_interval      = $plan->get_billing_interval();
		$recurring_cart->length                = $plan->get_billing_length();
		$recurring_cart->trial_end_date        = $plan->get_trial_end();
		$recurring_cart->trial_days            = $plan->get_free_trial();
		$recurring_cart->end_date              = $plan->get_end_date();
		$recurring_cart->end_date_utc          = $plan->get_end_date( 'Y-m-d H:i:s', '', true );
		$recurring_cart->sign_up_fee           = $plan->get_signup_fee( $cart_item_to_take['data'] );
		$recurring_cart->next_payment_date     = $plan->get_next_payment_date();
		foreach ( $recurring_cart->cart_contents as $cart_item_key => $cart_item ) {
			$recurring_cart->cart_contents[ $cart_item_key ]['data'] = clone $cart_item['data'];
			$recurring_cart->cart_contents[ $cart_item_key ]['data']->update_meta_data( 'sublium_recurring_item', 'yes' );
		}
	}

	/**
	 * Get the recurring cart key for a cart item.
	 *
	 * @param array $cart_item The cart item data.
	 *
	 * @return string The recurring cart key.
	 */
	public function get_recurring_cart_key( array $cart_item ): string {
		$plan = PlansController::get_plan_by_id( $cart_item['sublium_wcs_plan'] ?? 0, $cart_item['data'] );
		if ( empty( $plan ) ) {
			return '';

		}

		// Build cart key based on plan properties
		$cart_key = $this->build_cart_key_from_plan( $plan );

		return apply_filters( 'sublium_wcs_recurring_cart_key', $cart_key, $cart_item );
	}

	/**
	 * Build a cart key string from plan properties.
	 *
	 * @param object $plan The plan object.
	 *
	 * @return string The cart key.
	 */
	protected function build_cart_key_from_plan( $plan ): string {
		$cart_key = $plan->get_type() . $plan->get_expiry();

		// Add renewal date if available
		$renewal_time = $plan->get_next_payment_date();
		if ( $renewal_time > 0 ) {
			$cart_key .= gmdate( 'Y_m_d_', strtotime( $renewal_time ) );
		}

		// Add frequency information
		$cart_key .= $this->get_frequency_text( $plan->get_billing_frequency(), $plan->get_billing_frequency() );

		// Add billing length if available
		$length = $plan->get_billing_length();
		if ( $length > 0 ) {
			$cart_key .= sprintf( '_for_%d_%ss', $length, $plan->get_billing_frequency() );
		}

		// Add trial information if available
		$trial_length = $plan->get_free_trial();
		if ( $trial_length > 0 ) {
			$cart_key .= sprintf( '_after_a_%d_trial', $trial_length );
		}

		return $cart_key;
	}

	/**
	 * Get the frequency text for a given interval and period.
	 *
	 * @param int    $interval The interval.
	 * @param string $period The period.
	 *
	 * @return string The frequency text.
	 */
	private function get_frequency_text( $interval, $period ) {
		if ( $interval === 1 ) {
			return $period === 'day' ? 'daily' : "{$period}ly";
		}

		return "every_{$interval}_{$period}" . ( $interval > 1 ? 's' : '' );
	}

	/**
	 * Add custom data to cart items.
	 *
	 * @param array|null $cart_item_data The cart item data.
	 * @param int        $product_id The product ID.
	 *
	 * @return array The modified cart item data.
	 */
	public function add_cart_item_data( $cart_item_data, int $product_id ): array {
		// Initialize $cart_item_data if it doesn't exist
		if ( ! is_array( $cart_item_data ) ) {
			$cart_item_data = array();
		}
		// Determine plan ID from existing data or posted data
		$plan_id = $this->get_plan_id_for_cart_item( $cart_item_data, $product_id );
		if ( empty( $plan_id ) ) {
			return $cart_item_data;
		}
		return $this->setup_cart_item_plan_data( $cart_item_data, $plan_id, $product_id );
	}

	/**
	 * Get plan ID for cart item from existing data or posted data.
	 *
	 * @param array $cart_item_data The cart item data.
	 * @param int   $product_id The product ID.
	 *
	 * @return int|null The plan ID or null if not found.
	 */
	protected function get_plan_id_for_cart_item( array $cart_item_data, $product_id ) {
		// Check if plan ID already exists in cart item data
		if ( $this->is_plan( $cart_item_data ) ) {
			return $cart_item_data['sublium_wcs_plan'] ?? 0;
		}

		// Otherwise get from posted data
		return $this->get_posted_subscription_scheme( $product_id );
	}

	/**
	 * Setup cart item data with plan information.
	 *
	 * @param array $cart_item_data The cart item data.
	 * @param int   $plan_id The plan ID.
	 * @param int   $product_id The product ID.
	 *
	 * @return array The modified cart item data.
	 */
	protected function setup_cart_item_plan_data( array $cart_item_data, int $plan_id, int $product_id ): array {

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return $cart_item_data;
		}

		$plan = PlansController::get_plan_by_id( $plan_id, $product );
		if ( ! $plan ) {
			return $cart_item_data;
		}

		// Set plan ID
		$cart_item_data['sublium_wcs_plan'] = $plan_id;

		// Calculate downpayment if applicable
		$downpayment_amount                          = $plan->calculate_downpayment_amount( $product->get_price(), $product );
		$cart_item_data['sublium_downpayment']       = 0;
		$cart_item_data['sublium_wcs_plan_selected'] = 'yes';
		$cart_item_data['sublium_signup_fee']        = $plan->get_signup_fee( $product );
		if ( $downpayment_amount > 0 ) {
			$cart_item_data['sublium_initial_price'] = $downpayment_amount;
			$cart_item_data['sublium_downpayment']   = $downpayment_amount;
		} else {
			$cart_item_data['sublium_initial_price'] = $plan->calculate_initial_price( $product->get_price(), $product, array() );
		}
		return $cart_item_data;
	}

	/**
	 * Get the posted subscription scheme for a product.
	 *
	 * @param int    $product_id The product ID.
	 * @param string $cart_item_key The cart item key.
	 *
	 * @return string|null The subscription scheme key.
	 */
	public function get_posted_subscription_scheme( int $product_id ) {

		if ( $product_id > 0 ) {
			$plan_key = 'sublium-option-plan-single-product-' . $product_id;
			// Check both POST and GET as REQUEST contains both
			$plan_value = filter_input( INPUT_POST, $plan_key, FILTER_SANITIZE_FULL_SPECIAL_CHARS );
			if ( empty( $plan_value ) ) {
				$plan_value = filter_input( INPUT_GET, $plan_key, FILTER_SANITIZE_FULL_SPECIAL_CHARS );
			}
			if ( ! empty( $plan_value ) ) {
				return sublium_clean( $plan_value );
			}
		}
		return null;
	}

	/**
	 * Display recurring cart details.
	 */
	public function display_recurring_totals() {
		if ( ! $this->cart_contains_plan() ) {
			return;
		}

		$this->calculation_type       = 'recurring_total';
		$carts_with_multiple_payments = 0;
		$recurring_carts              = $this->get_cached_recurring_carts();

		// Check if recurring carts exist and are iterable
		if ( ! empty( $recurring_carts ) && is_iterable( $recurring_carts ) ) {
			foreach ( $recurring_carts as $recurring_cart ) {
				if ( ! empty( $recurring_cart->next_payment_date ) ) {
					++$carts_with_multiple_payments;
				}
			}
		}

		if ( ! apply_filters( 'sublium_wcs_display_recurring_totals', $carts_with_multiple_payments >= 1 ) ) {
			$this->calculation_type = 'none';
			return;
		}

		Template::get(
			'checkout/recurring-totals',
			array(
				'shipping_methods'              => array(),
				'recurring_carts'               => $recurring_carts,
				'carts_with_multiple_payments'  => $carts_with_multiple_payments,
				'wrapper_heading_colspan'       => 2,
				'wrapper_child_heading_colspan' => 1,
			)
		);
		$this->calculation_type = 'none';
	}

	/**
	 * Update cart item data when the cart is updated.
	 *
	 * @param bool $cart_updated Whether the cart was updated.
	 *
	 * @return bool The modified cart updated status.
	 */
	public function update_cart_item_data( $cart_updated ) {
		// Clear recurring carts cache when cart is updated
		self::clear_recurring_carts_cache();

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$cart_contents = WC()->cart->cart_contents[ $cart_item_key ];
			$_plan_id      = $cart_contents['sublium_wcs_plan'] ?? 0;
			// WooCommerce handles nonce verification for cart updates via wc-verify-cart-nonce
			// Use filter_input with INPUT_POST for nested array access
			$post_cart_data = filter_input( INPUT_POST, 'cart', FILTER_DEFAULT, FILTER_REQUIRE_ARRAY );
			if ( ! empty( $post_cart_data[ $cart_item_key ]['sublium-option-plan'] ) ) {
				$_plan_id = sublium_clean( sanitize_text_field( wp_unslash( $post_cart_data[ $cart_item_key ]['sublium-option-plan'] ) ) );
				$_plan_id = (int) $_plan_id;
			}

			if ( $_plan_id > 0 ) {
				// Update cart contents and metadata
				WC()->cart->cart_contents[ $cart_item_key ]['sublium_wcs_plan'] = $_plan_id;
				$cart_item['data']->update_meta_data( 'sublium_wcs_plan', $_plan_id );
				WC()->cart->cart_contents[ $cart_item_key ]['sublium_wcs_plan_selected'] = 'yes';
			} elseif ( isset( WC()->cart->cart_contents[ $cart_item_key ]['sublium_wcs_plan'] ) ) {
					// Remove plan data if no plan is selected
					unset( WC()->cart->cart_contents[ $cart_item_key ]['sublium_wcs_plan'] );
					$cart_item['data']->delete_meta_data( 'sublium_wcs_plan' );
			}
			foreach ( array( 'sublium_is_backend', 'sublium_upgrade_data' ) as $meta_key ) {
				if ( isset( $cart_contents[ $meta_key ] ) ) {
					$cart_item['data']->update_meta_data( $meta_key, $cart_contents[ $meta_key ] );
				}
			}

			$cart_updated = true;
		}

		return $cart_updated;
	}

	/**
	 * Display the plan price after the cart item name.
	 *
	 * @param array  $cart_item The cart item data.
	 * @param string $cart_item_key The cart item key.
	 */
	public function display_plan_price( $cart_item ) {
		$product = $cart_item['data'];
		if ( ! $product instanceof \WC_Product || ! isset( $cart_item['sublium_wcs_plan'] ) || \Sublium_WCS\Includes\Helpers\Data::allow_upgrade_to_subscription() ) {
			return false;
		}

		$plan = PlansController::get_plan_by_id( $cart_item['sublium_wcs_plan'], $product );
		if ( empty( $plan ) ) {
			return false;
		}
		echo wp_kses_post( PlansHelper::get_plan_price_string( $plan, $cart_item['data'] ) );
	}


	public static function ajax_update_cart_plan( $posted_data_str ) {
		parse_str( $posted_data_str, $posted_data );

		$plan_data              = json_decode( $posted_data['sublium_update_plan'] ?? '{}', true );
		self::$ajax_action_data = $plan_data;
		if ( empty( $plan_data['cart_key'] ) ) {
			return;
		}

		try {
			self::update_cart_item_plan( $plan_data['cart_key'], $plan_data['plan_id'] ?? 0 );
		} catch ( \Exception | \Error $e ) {
			wc_add_notice( $e->getMessage(), 'error' );
		}
	}

	/**
	 * Update the plan for a specific cart item.
	 *
	 * @param $cart_key
	 * @param $plan_id
	 *
	 * @return true|\WP_Error
	 */
	public static function update_cart_item_plan( $cart_key, $plan_id ) {

		if ( empty( WC()->cart->cart_contents[ $cart_key ] ) ) {
			return new \WP_Error( 'invalid_cart_key', __( 'Invalid cart key', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Clear recurring carts cache when plan is updated
		self::clear_recurring_carts_cache();

		$cart_item = WC()->cart->cart_contents[ $cart_key ];

		if ( empty( $plan_id ) ) {
			/**
			 * Unset sublium plan from the cart item.if plan_id is empty.
			 */
			if ( isset( $cart_item['sublium_wcs_plan'] ) ) {
				unset( $cart_item['sublium_wcs_plan'] );
				WC()->cart->cart_contents[ $cart_key ] = $cart_item;
				WC()->cart->cart_contents[ $cart_key ]['data']->delete_meta_data( 'sublium_wcs_plan' );
				WC()->cart->cart_contents[ $cart_key ]['sublium_wcs_plan_selected'] = 'yes';
			}
		} else {
			$cart_item = WC()->cart->cart_contents[ $cart_key ];
			if ( ! PlansController::get_plan_by_id( $plan_id, $cart_item['data'] ) ) {
				return new \WP_Error( 'invalid_plan', __( 'Invalid plan', 'sublium-subscriptions-for-woocommerce' ) );
			}
			WC()->cart->cart_contents[ $cart_key ]['sublium_wcs_plan'] = $plan_id;
			WC()->cart->cart_contents[ $cart_key ]['data']->update_meta_data( 'sublium_wcs_plan', $plan_id );
			WC()->cart->cart_contents[ $cart_key ]['sublium_wcs_plan_selected'] = 'yes';
		}

		WC()->cart->calculate_totals();

		return true;
	}


	/**
	 * Check if all cart items have a free trial.
	 *
	 * @return bool True if all cart items have a free trial, false otherwise.
	 */
	public function all_cart_items_have_free_trial() {
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$plan_id = $cart_item['sublium_wcs_plan'] ?? null;
			$plan    = $plan_id ? PlansController::get_plan_by_id( $plan_id, $cart_item['data'] ) : null;

			if ( $plan && empty( $plan->get_free_trial() ) ) {
				return false;
			}
		}

		return true;
	}


	/**
	 * Check if a cart item has a free trial.
	 *
	 * @param array $cart_item The cart item data.
	 *
	 * @return bool True if the cart item has a free trial, false otherwise.
	 */
	public function if_cart_item_is_free_trial( $cart_item ) {
		if ( empty( $cart_item['sublium_wcs_plan'] ) || ! ( $cart_item['data'] instanceof \WC_Product ) ) {
			return false;
		}

		$plan = PlansController::get_plan_by_id( $cart_item['sublium_wcs_plan'], $cart_item['data'] );

		return $plan && $plan->get_free_trial() > 0;
	}


	public static function apply_custom_price( $cart_item_key, $total, $quantity ) {

		try {
			// Validate inputs
			if ( empty( $cart_item_key ) || ! is_numeric( $total ) || ! is_numeric( $quantity ) ) {
				return;
			}

			// Get cart item
			$cart          = WC()->cart;
			$cart_contents = $cart->get_cart_contents();
			if ( empty( $cart_contents[ $cart_item_key ]['data'] ) ) {
				return;
			}

			// Calculate unit price
			$price_per_unit = (float) ( $total ) / max( 1, absint( $quantity ) );
			// Define price methods
			$price_methods = array( 'set_price', 'set_regular_price', 'set_sale_price' );

			// Update product pricing
			$product = $cart_contents[ $cart_item_key ]['data'];
			if ( ! $product instanceof \WC_Product ) {
				return;
			}

			foreach ( $price_methods as $method ) {
				$product->$method( $price_per_unit );
			}

			// Update cart item
			$cart->cart_contents[ $cart_item_key ] = array_merge(
				$cart_contents[ $cart_item_key ],
				array(
					'data'              => $product,
					'line_total'        => $total,
					'line_subtotal'     => $total,
					'line_tax'          => 0,
					'line_subtotal_tax' => 0,
					'custom_price'      => $price_per_unit,
				)
			);

			$parent = wc_get_product( $product->get_parent_id() );
			// Update parent product if it's a variation
			if ( $product instanceof \WC_Product_Variation && $parent ) {
				foreach ( $price_methods as $method ) {
					$parent->$method( $price_per_unit );
				}
			}

			// Update quantity & recalculate totals
			$cart->set_quantity( $cart_item_key, $quantity, false );
			$cart->calculate_totals();

		} catch ( \Exception | \Error $e ) {
			// Log errors
			Logger::log( $e->getMessage(), 'error' );
		}
	}

	/**
	 * Add a filter to modify the available variation data to add plan data.
	 */
	public function add_calculation_price_filter() {
		if ( ! $this->cart_contains_plan() ) {
			return;
		}

		// Prevent duplicate filter registration
		// Check if filters are already added to avoid adding them multiple times
		if ( has_filter( 'woocommerce_product_get_price', array( $this, 'set_subscription_prices_for_calculation' ) ) ) {
			return;
		}

		// Run after ADP (which typically uses priority 10-50) to ensure Sublium prices take precedence
		add_filter( 'woocommerce_product_get_price', array( $this, 'set_subscription_prices_for_calculation' ), 10000, 2 );
		add_filter( 'woocommerce_product_variation_get_price', array( $this, 'set_subscription_prices_for_calculation' ), 10000, 2 );
	}

	public function remove_calculation_price_filter() {

		remove_filter( 'woocommerce_product_get_price', array( $this, 'set_subscription_prices_for_calculation' ), 10000 );
		remove_filter( 'woocommerce_product_variation_get_price', array( $this, 'set_subscription_prices_for_calculation' ), 10000 );
	}
	function wc_cart_totals_coupon_html( $recurring_cart, $coupon ) {
		if ( is_string( $coupon ) ) {
			$coupon = new \WC_Coupon( $coupon );
		}

		$amount               = $recurring_cart->get_coupon_discount_amount( $coupon->get_code(), WC()->cart->display_cart_ex_tax );
		$discount_amount_html = '-' . wc_price( $amount );

		if ( $coupon->get_free_shipping() && empty( $amount ) ) {
			$discount_amount_html = __( 'Free shipping coupon', 'sublium-subscriptions-for-woocommerce' );
		}

		$discount_amount_html = apply_filters( 'woocommerce_coupon_discount_amount_html', $discount_amount_html, $coupon ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook
		// translators: %s: coupon code.
		$coupon_html = $discount_amount_html . ' <a role="button" aria-label="' . esc_attr( sprintf( __( 'Remove %s coupon', 'sublium-subscriptions-for-woocommerce' ), $coupon->get_code() ) ) . '" href="' . esc_url( add_query_arg( 'remove_coupon', rawurlencode( $coupon->get_code() ), \Automattic\Jetpack\Constants::is_defined( 'WOOCOMMERCE_CHECKOUT' ) ? wc_get_checkout_url() : wc_get_cart_url() ) ) . '" class="woocommerce-remove-coupon" data-coupon="' . esc_attr( $coupon->get_code() ) . '">' . __( '[Remove]', 'sublium-subscriptions-for-woocommerce' ) . '</a>';

		echo wp_kses( apply_filters( 'woocommerce_cart_totals_coupon_html', $coupon_html, $coupon, $discount_amount_html ), array_replace_recursive( wp_kses_allowed_html( 'post' ), array( 'a' => array( 'data-coupon' => true ) ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound,PHPCompatibility.PHP.NewFunctions.array_replace_recursiveFound -- WooCommerce core hook
	}
}
