<?php

namespace Sublium_WCS\Includes\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Database\Plan as PlanDB;
use Sublium_WCS\Includes\Database\Groupplans as PlanGroupsDB;
use Sublium_WCS\compatibilities\Compatibility;
use Sublium_WCS\Includes\Database\SubscriptionItemsLookup;
use Sublium_WCS_Pro\Includes\database\UpgradesLookup;
use Sublium_WCS\Includes\Main\Plans as PlansController;

class Utility {

	/**
	 * Creates a new WooCommerce order based on a subscription object and provided arguments.
	 *
	 * This method generates a WooCommerce order from the details of a subscription object.
	 * It takes optional arguments that can modify the default order settings, such as status
	 * and customer information.
	 *
	 * @param \Sublium_WCS\Includes\Controller\Subscriptions\Subscription $subscription The subscription object from which the order details will be retrieved.
	 * @param array                                                       $args Optional. Array of arguments for creating the order. Defaults to ['status' => 'pending'].
	 *
	 * @return \WC_Order The generated WooCommerce order object.
	 * @throws \WC_Data_Exception If there is an error creating the order.
	 * @since 1.0.0
	 */
	public static function wc_create_order( $subscription, $args = array() ) {
		$args  = wp_parse_args(
			$args,
			array(
				'status'      => 'pending',
				'customer_id' => $subscription->get_user_id(),
				'parent'      => $subscription->get_parent_order_id(),
			)
		);
		$order = wc_create_order( $args );
		$order->set_address( $subscription->get_meta( 'billing_details' ) );
		$order->set_address( $subscription->get_meta( 'shipping_details' ), 'shipping' );
		$order->set_payment_method( $subscription->get_gateway() );
		$order->set_currency( $subscription->get_currency() );

		return $order;
	}

	public static function round( $amount ) {
		return round( $amount, wc_get_price_decimals() );
	}

	/**
	 * Get Prepared product data
	 *
	 * @param $products [] product ids
	 *
	 * @return array
	 * @since 1.0.0
	 */
	public static function get_product_data( $products = array() ) {
		if ( ! is_array( $products ) || empty( $products ) ) {
			return array();
		}

		$product_data = array();
		$products     = array_unique( $products );

		$query = new \WP_Query(
			array(
				'post_type'      => array( 'product', 'product_variation' ),
				'post__in'       => $products,
				'posts_per_page' => - 1,
				'fields'         => 'ids',
			)
		);

		$data = $query->get_posts();

		foreach ( $data as $product ) {
			$product = wc_get_product( $product );
			if ( ! $product instanceof \WC_Product ) {
				continue;
			}

			if ( $product->get_image_id() ) {
				$image = wp_get_attachment_image_src( $product->get_image_id(), 'thumbnail' );
				$image = $image[0];
			} else {
				$image = '';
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

			$pid                  = $product->get_id();
			$product_data[ $pid ] = array(
				'id'      => $pid,
				'name'    => wp_strip_all_tags( $product->get_name() ),
				'virtual' => $is_virtual,
				'image'   => $image,
			);
		}

		return $product_data;
	}

	/**
	 * Get Prepared plan data
	 *
	 * @param $ids [] plan ids
	 *
	 * @return array
	 * @since 1.0.0
	 */
	public static function get_plans_data( $ids = array() ) {
		if ( ! is_array( $ids ) || empty( $ids ) ) {
			return array();
		}
		$plan            = new PlanDB();
		$ids             = array_unique( $ids );
		$plans           = $plan->read(
			array(
				'id' => array(
					'operator' => 'IN',
					'value'    => $ids,
				),
			)
		);
		$formatted_plans = array();
		foreach ( $plans as $plan ) {
			$formatted_plans[ $plan['id'] ] = array(
				'id'    => $plan['id'],
				'title' => $plan['title'],
				'group' => $plan['plan_group_id'],
			);
		}

		return $formatted_plans;
	}

	/**
	 * Get Prepared plan group data
	 *
	 * @param $plan_group [] plan group ids
	 *
	 * @return array
	 * @since 1.0.0
	 */
	public static function get_plan_group_data( $plan_group = '' ) {
		if ( empty( $plan_group ) ) {
			return array();
		}
		$plan = new PlanGroupsDB();
		$ids  = array_unique( (array) $plan_group );

		$condition = array(
			'id' => array(
				'operator' => 'IN',
				'value'    => $ids,
			),
		);

		$plans = $plan->read( $condition );

		$formatted_plans = array();
		foreach ( $plans as $plan ) {
			$formatted_plans[ $plan['id'] ] = array(
				'id'    => $plan['id'],
				'title' => $plan['title'],
				'type'  => $plan['type'],
			);
		}

		return $formatted_plans;
	}

	public static function get_single_variation_html( $_product ) {
		$variation_name     = $_product->get_title() . '-';
		$product_attributes = method_exists( $_product, 'get_variation_attributes' ) ? $_product->get_variation_attributes() : array();
		$tmp_var            = array();
		if ( count( $product_attributes ) <= 2 ) {
			foreach ( $product_attributes as $attribute_name => $value ) {
				$name      = str_replace( 'attribute_', '', $attribute_name );
				$label     = wc_attribute_label( $name );
				$label     = strtolower( $label );
				$value     = strtolower( $value );
				$tmp_var[] = "<span class='sublium_variation_attributes'><span>$label:</span><span>" . $value . '</span></span>';
			}
			if ( is_array( $tmp_var ) && count( $tmp_var ) > 0 ) {
				$variation_name .= implode( ',', $tmp_var );
			}
		}

		return $variation_name;
	}
	public static function mapped_plans_variation( $product, $variation, $upgrade_item = array() ) {
		$plans         = PlansController::get_sorted_plans_by_product( $variation );
		$grouped_plans = array(
			1 => array(), // Subscribe and Save
			2 => array(), // Subscriptions
			3 => array(), // Installments
		);
		foreach ( $plans as $plan ) {
			if ( method_exists( $plan, 'get_type' ) && isset( $grouped_plans[ $plan->get_type() ] ) && $plan->validate_plan( $product ) ) {
				$grouped_plans[ $plan->get_type() ][]   = $plan; // Group by 'type'
				$group_discounts[ $plan->get_type() ][] = $plan->get_discounted_price_percentage( $product ); // Group by 'type'

			}
		}
		$new_grouped_plans = array(
			1 => array(), // Subscribe and Save
			2 => array(), // Subscriptions
			3 => array(), // Installments
		);
		foreach ( $grouped_plans as $type => $group ) {
			$new_grouped_plans[ $type ] = array_map(
				function ( $plan ) use ( $variation, $upgrade_item ) {
					$variation->update_meta_data( 'sublium_upgrade_discount_data', $upgrade_item['data'] );
					return $plan->get_plan_product_data( $variation );
				},
				$group
			);
		}

		return array(
			'grouped_plans'   => array_filter( $new_grouped_plans ),
			'group_discounts' => $group_discounts,
		);
	}


	public static function get_variations_dropdown( $product_id = 0, $variations = array(), $selected = 0 ) {
		// Get variations if not provided
		if ( empty( $variations ) && $product_id ) {
			$product = wc_get_product( $product_id );
			if ( ! $product || ! $product->is_type( 'variable' ) ) {
				return '';
			}
			$variations = $product->get_children();
		}

		if ( empty( $variations ) ) {
			return '';
		}

		$html = '<select name="sublium_variation_selector" class="sublium_variation_selector">';
		foreach ( $variations as $variation_id ) {
			$variation = wc_get_product( $variation_id );
			if ( ! $variation ) {
				continue;
			}
			$mapped_plans = self::mapped_plans_variation( $product, $variation );
			$attributes   = $variation->get_attributes();
			$label        = array();
			foreach ( $attributes as $attribute_name => $value ) {
				$name            = str_replace( 'attribute_', '', $attribute_name );
				$attribute_label = wc_attribute_label( $name );
				$label[]         = ucfirst( $attribute_label ) . ': ' . ucfirst( $value );
			}
			$sublium_plans = $mapped_plans;
			$label_text    = implode( ', ', $label );
			$html         .= sprintf( '<option value="%d" %s data-sublium-plans="%s">%s</option>', $variation_id, selected( $selected, $variation_id, false ), esc_attr( json_encode( $sublium_plans ) ), esc_html( $label_text ) );
		}
		$html .= '</select>';

		return $html;
	}

	/**
	 * Get custom variation dropdown component similar to plan selections
	 *
	 * @param int    $product_id Product ID
	 * @param array  $variations Array of variation IDs
	 * @param int    $selected Selected variation ID
	 * @param string $context Context for the dropdown (default: 'upgrade')
	 * @return string HTML for custom variation dropdown
	 */
	public static function get_variations_custom_dropdown( $product_id = 0, $variations = array(), $selected = 0, $context = 'upgrade', $upgrade_index = '', $upgrade_item = array() ) {
		// Get variations if not provided
		if ( empty( $variations ) && $product_id ) {
			$product = wc_get_product( $product_id );
			if ( ! $product || ! $product->is_type( 'variable' ) ) {
				return '';
			}
			$variations = $product->get_children();
		}

		if ( empty( $variations ) ) {
			return '';
		}

		// Get parent product for fallback price
		$parent_product = wc_get_product( $product_id );

		// Start building the custom dropdown HTML
		ob_start();

		// Get first variation for default display
		$first_variation    = null;
		$selected_variation = null;
		$selected_label     = '';

		?>
		<div class="sublium-custom-dropdown sublium-variation-dropdown <?php echo esc_attr( $context ); ?>" data-product-id="<?php echo esc_attr( $product_id ); ?>">
			<div class="sublium-selected-option">
				<span class="sublium-selected-text">
					<?php
					foreach ( $variations as $variation_id ) {
						$variation = wc_get_product( $variation_id );
						if ( ! $variation ) {
							continue;
						}

						if ( is_null( $first_variation ) ) {
							$first_variation = $variation;
						}

						if ( $selected && $selected == $variation_id ) {
							$selected_variation = $variation;
							$attributes         = $variation->get_attributes();
							$label              = array();
							foreach ( $attributes as $attribute_name => $value ) {
								$name            = str_replace( 'attribute_', '', $attribute_name );
								$attribute_label = wc_attribute_label( $name );
								// Handle empty values (Any attribute)
								$display_value = ! empty( $value ) ? ucfirst( $value ) : __( 'Any', 'sublium-subscriptions-for-woocommerce' );
								$label[]       = ucfirst( $attribute_label ) . ': ' . $display_value;
							}
							$selected_label = implode( ', ', $label );
							echo esc_html( $selected_label );
							break;
						}
					}

					// If no selection, show first variation
					if ( ! $selected_variation && $first_variation ) {
						$attributes = $first_variation->get_attributes();
						$label      = array();
						foreach ( $attributes as $attribute_name => $value ) {
							$name            = str_replace( 'attribute_', '', $attribute_name );
							$attribute_label = wc_attribute_label( $name );
							// Handle empty values (Any attribute)
							$display_value = ! empty( $value ) ? ucfirst( $value ) : __( 'Any', 'sublium-subscriptions-for-woocommerce' );
							$label[]       = ucfirst( $attribute_label ) . ': ' . $display_value;
						}
						$selected_label = implode( ', ', $label );
						echo esc_html( $selected_label );
					}
					?>
				</span>
				<svg xmlns="http://www.w3.org/2000/svg" width="12" height="8" viewBox="0 0 12 8" fill="none">
					<path d="M11.6911 0.982387C11.501 0.792329 11.1938 0.792329 11.0038 0.982387L6.00031 5.98583L0.996874 0.982387C0.806816 0.792329 0.499593 0.792329 0.309535 0.982387C0.119478 1.17245 0.119478 1.47967 0.309535 1.66973L5.65665 7.01685C5.75144 7.11164 5.87587 7.15928 6.00033 7.15928C6.12479 7.15928 6.24922 7.11164 6.34401 7.01685L11.6911 1.66973C11.8812 1.47967 11.8812 1.17245 11.6911 0.982387Z" fill="black"></path>
				</svg>
			</div>
			<ul class="sublium-dropdown-options subliun-upgrade-variation-dropdown sublium-variation-options" data-product-id="<?php echo esc_attr( $product_id ); ?>" data-sublium-plans-selector-id="sublium-upgrade-plans-selector-data-<?php echo esc_attr( $upgrade_index ); ?>">
				<?php
				foreach ( $variations as $variation_id ) {
					$variation = wc_get_product( $variation_id );
					if ( ! $variation ) {
						continue;
					}

					$attributes = $variation->get_attributes();
					try {
						$mapped_plans = self::mapped_plans_variation( $parent_product, $variation, $upgrade_item );
					} catch ( \Exception | \Error $e ) {

						continue;
					}

					$label = array();
					foreach ( $attributes as $attribute_name => $value ) {
						$name            = str_replace( 'attribute_', '', $attribute_name );
						$attribute_label = wc_attribute_label( $name );
						// Handle empty values (Any attribute)
						$display_value = ! empty( $value ) ? ucfirst( $value ) : __( 'Any', 'sublium-subscriptions-for-woocommerce' );
						$label[]       = ucfirst( $attribute_label ) . ': ' . $display_value;
					}
					$label_text = implode( ', ', $label );

					// Check if this is the selected variation
					$is_selected = ( $selected && $selected == $variation_id ) || ( ! $selected && $variation_id === reset( $variations ) );
					?>
					<li class="sublium-variation-item <?php echo $is_selected ? 'selected' : ''; ?>"
						data-variation-id="<?php echo esc_attr( $variation_id ); ?>" data-sublium-plans="<?php echo esc_attr( json_encode( $mapped_plans ) ); ?>" >
						<span class="sublium-select-li-title"><?php echo esc_html( $label_text ); ?></span>
					</li>
					<?php
				}
				?>
			</ul>
			<input type="hidden" name="sublium_variation_selector" class="sublium_variation_selector" value="<?php echo esc_attr( $selected ? $selected : reset( $variations ) ); ?>">
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * Get border width CSS value from array
	 *
	 * @param array $border_width Border width array with unit, top, right, bottom, left
	 *
	 * @return string CSS border-width value
	 * @since 1.0.0
	 */
	public static function get_border_width( $border_width ) {
		if ( empty( $border_width ) || ! is_array( $border_width ) ) {
			return '1px';
		}
		$unit   = isset( $border_width['unit'] ) ? $border_width['unit'] : 'px';
		$top    = isset( $border_width['top'] ) && is_numeric( $border_width['top'] ) ? intval( $border_width['top'] ) : 0;
		$right  = isset( $border_width['right'] ) && is_numeric( $border_width['right'] ) ? intval( $border_width['right'] ) : 0;
		$bottom = isset( $border_width['bottom'] ) && is_numeric( $border_width['bottom'] ) ? intval( $border_width['bottom'] ) : 0;
		$left   = isset( $border_width['left'] ) && is_numeric( $border_width['left'] ) ? intval( $border_width['left'] ) : 0;

		return "{$top}{$unit} {$right}{$unit} {$bottom}{$unit} {$left}{$unit}";
	}

	/**
	 * Get padding CSS value from array
	 *
	 * @param array $padding Padding array with unit, top, right, bottom, left
	 *
	 * @return string CSS padding value
	 * @since 1.0.0
	 */
	public static function get_padding( $padding ) {
		if ( empty( $padding ) || ! is_array( $padding ) ) {
			return '10px';
		}
		$unit   = isset( $padding['unit'] ) ? $padding['unit'] : 'px';
		$top    = isset( $padding['top'] ) && is_numeric( $padding['top'] ) ? intval( $padding['top'] ) : 0;
		$right  = isset( $padding['right'] ) && is_numeric( $padding['right'] ) ? intval( $padding['right'] ) : 0;
		$bottom = isset( $padding['bottom'] ) && is_numeric( $padding['bottom'] ) ? intval( $padding['bottom'] ) : 0;
		$left   = isset( $padding['left'] ) && is_numeric( $padding['left'] ) ? intval( $padding['left'] ) : 0;

		return "{$top}{$unit} {$right}{$unit} {$bottom}{$unit} {$left}{$unit}";
	}

	/**
	 * Get background style CSS value from banner data
	 *
	 * @param array $banner_data Banner data array
	 *
	 * @return string CSS background value
	 * @since 1.0.0
	 */
	public static function get_background_style( $banner_data ) {
		if ( ! is_array( $banner_data ) ) {
			return '#F6F6F6';
		}
		$background = isset( $banner_data['layout_background'] ) && is_array( $banner_data['layout_background'] ) ? $banner_data['layout_background'] : array();
		$style      = isset( $banner_data['layout_background_style'] ) ? $banner_data['layout_background_style'] : 'cover';

		if ( isset( $background['image']['url'] ) && ! empty( $background['image']['url'] ) ) {
			$color = isset( $background['color'] ) ? $background['color'] : '#F6F6F6';

			return "url({$background['image']['url']}) {$color} no-repeat center/{$style}";
		}

		return isset( $background['color'] ) ? $background['color'] : '#F6F6F6';
	}

	/**
	 * Get button background color from color array
	 *
	 * @param mixed $color Color value (array or string)
	 *
	 * @return string CSS color value
	 * @since 1.0.0
	 */
	public static function get_button_background_color( $color ) {
		if ( empty( $color ) ) {
			return '#353030';
		}

		return is_array( $color ) && isset( $color[0] ) ? $color[0] : $color;
	}

	/**
	 * Get button hover background color from color array
	 *
	 * @param mixed $color Color value (array or string)
	 *
	 * @return string CSS color value
	 * @since 1.0.0
	 */
	public static function get_button_hover_background_color( $color ) {
		if ( empty( $color ) ) {
			return '#353030';
		}
		if ( is_array( $color ) && isset( $color[1] ) ) {
			return $color[1];
		}

		return is_array( $color ) && isset( $color[0] ) ? $color[0] : $color;
	}

	/**
	 * Get button text color from color array
	 *
	 * @param mixed $color Color value (array or string)
	 *
	 * @return string CSS color value
	 * @since 1.0.0
	 */
	public static function get_button_text_color( $color ) {
		if ( empty( $color ) ) {
			return '#ffffff';
		}

		return is_array( $color ) && isset( $color[0] ) ? $color[0] : $color;
	}

	/**
	 * Get button hover text color from color array
	 *
	 * @param mixed $color Color value (array or string)
	 *
	 * @return string CSS color value
	 * @since 1.0.0
	 */
	public static function get_button_hover_text_color( $color ) {
		if ( empty( $color ) ) {
			return '#ffffff';
		}
		if ( is_array( $color ) && isset( $color[1] ) ) {
			return $color[1];
		}

		return is_array( $color ) && isset( $color[0] ) ? $color[0] : $color;
	}

	/**
	 * calculate item monthly recurring revenue and annual recurring revenue
	 * monthly recurring revenue = total
	 * and annual recurring revenue = monthly recurring revenue * 12
	 *
	 * @param [type] $item_data
	 * @param [type] $plan \Sublium_WCS\Includes\Controller\Subscriptions\Subscription;
	 *
	 * @return []]
	 */
	public static function prepare_subscription_item( $item, $subscription ) {
		$total                = $item['item_data']['total'];
		$total                = Compatibility::get_fixed_currency_price_reverse( $total, $subscription->get_currency() );
		$total                = (float) $total;
		$mrr_arr_data         = self::calculate_item_mrr_arr( $total, $subscription->get_plan() );
		$item['mrr']          = $mrr_arr_data['mrr'];
		$item['arr']          = $mrr_arr_data['arr'];
		$item['base_totals']  = self::round( $total );
		$item['plan']         = $subscription->get_plan()->get_id();
		$item['product_id']   = $item['item_data']['product_id'] ?? 0;
		$item['variation_id'] = $item['item_data']['variation_id'] ?? 0;
		$item['quantity']     = $item['item_data']['quantity'] ?? 1;

		return $item;
	}

	// create new function for calculate item mrr and arr
	public static function calculate_item_mrr_arr( $total, $plan ) {

		$mrr       = 0;
		$arr       = 0;
		$frequency = (int) $plan->get_billing_frequency(); // e.g. 1, 2, 3
		$interval  = strtolower( $plan->get_billing_interval() ); // day, week, month, year

		switch ( $interval ) {
			case '1':
				// assume 30 days in a month
				$mrr = ( $total / $frequency ) * 30;
				break;

			case '2':
				// assume 4 weeks in a month
				$mrr = ( $total / $frequency ) * 4;
				break;

			case '3':
				$mrr = $total / $frequency;
				break;

			case '4':
				// spread across 12 months
				$mrr = ( $total / $frequency ) / 12;
				break;
		}

		$arr = $mrr * 12;

		return array(
			'mrr' => self::round( $mrr, 2 ),
			'arr' => self::round( $arr, 2 ),
		);
	}

	/**
	 * Insert subscription item into sublium_wcs_subscription_items_lookup table
	 *
	 * @param array                                                       $item
	 * @param \Sublium_WCS\Includes\Controller\Subscriptions\Subscription $subscription
	 *
	 * @return void
	 */
	public static function create_subscription_item_lookup( $subscription, $is_renewal = false ) {

		$subscription_item_lookup = new SubscriptionItemsLookup();
		$subscription_items       = $subscription->get_subscription_items( 1 );

		foreach ( $subscription_items as $subscription_item ) {
			$item                 = array();
			$item['sid']          = $subscription->get_id();
			$item['product_id']   = $subscription_item['product_id'];
			$item['variation_id'] = $subscription_item['variation_id'];
			$item['quantity']     = $subscription_item['quantity'];
			$item['plan']         = $subscription_item['plan'];
			$item['base_totals']  = $subscription_item['item_data']['total'];
			$item['renewal']      = $is_renewal ? 1 : 0;
			$subscription_item_lookup->create( $item );
		}

		return true;
	}

	/**
	 * Create a function for insert Upgrade data into upgrade look table
	 */
	public static function create_upgrade_item_lookup( $upgrade_data ) {
		try {
			$upgrade_item_lookup = new UpgradesLookup();
			foreach ( $upgrade_data as $upgrade ) {
				$upgrade_item_lookup->create( $upgrade );
			}
		} catch ( \Exception | \Error $e ) {

		}

		return true;
	}

	/**
	 * Prepare upgrade data
	 *
	 * @param $recurring_cart
	 * @param $subscription
	 * @param $upgrade
	 *
	 * @return array
	 */
	public static function prepare_upgrade_data( $upgrade_data, $recurring_cart, $subscription, $upgrade ) {

		foreach ( $recurring_cart->get_cart() as $values ) {

			if ( isset( $values['sublium_upgrade_data'] ) ) {
				$sublium_upgrade_data    = $values['sublium_upgrade_data'];
				$previous_item           = $values['sublium_previous_item'];
				$plan                    = PlansController::get_plan_by_id( $values['sublium_wcs_plan'] );
				$mrr_arr_data_old        = self::calculate_item_mrr_arr( $previous_item['base_totals'], $subscription->get_plan() );
				$mrr_arr_data_new        = self::calculate_item_mrr_arr( $values['line_subtotal'], $plan );
				$mrr_arr_data_old_amount = $mrr_arr_data_old['arr'];
				$mrr_arr_data_new_amount = $mrr_arr_data_new['arr'];
				$different_amount        = abs( $mrr_arr_data_old_amount - $mrr_arr_data_new_amount );
				if ( $mrr_arr_data_old_amount > $mrr_arr_data_new_amount ) {
					$type = 2;// downgrade
				} else {
					$type = 1;// upgrade
				}

				$old_product_id = $previous_item['variation_id'] > 0 ? $previous_item['variation_id'] : $previous_item['product_id'];
				$upgrade_data[] = array(
					'sid'            => $subscription->get_id(),
					'upgrade_id'     => $upgrade->get_data( 'upgrade_id' ),
					'user_id'        => $subscription->get_user_id(),
					'base_totals'    => $upgrade->get_data( 'upgrade_amount' ),
					'old_product_id' => $old_product_id,
					'old_plan'       => $sublium_upgrade_data['from_plan'],
					'old_qty'        => $previous_item['quantity'],
					'new_product_id' => $values['variation_id'] > 0 ? $values['variation_id'] : $sublium_upgrade_data['to_product'],
					'new_plan'       => $sublium_upgrade_data['to_plan'],
					'new_qty'        => $values['quantity'],
					'type'           => $type,
					'mrr'            => (float) $different_amount / 12,
					'arr'            => (float) $different_amount,
				);
			}
		}

		return $upgrade_data;
	}

	public static function apply_tax( $prorate_amount, $subscription ) {
		if ( wc_tax_enabled() ) {
			$a_data    = $subscription->get_address_data();
			$tax_rates = \WC_Tax::find_rates(
				array(
					'country'  => $a_data['billing_country'] ?? '',
					'address'  => $a_data['billing_address_1'] ?? '',
					'state'    => $a_data['billing_state'],
					'postcode' => $a_data['billing_postcode'] ?? '',
					'city'     => $a_data['billing_city'],
				)
			);

			$taxes          = \WC_Tax::calc_tax( $prorate_amount, $tax_rates, false );
			$prorate_amount = $prorate_amount + array_sum( $taxes );
		}

		return $prorate_amount;
	}

	/**
	 * Get users data
	 *
	 * @param $users
	 *
	 * @return array
	 */
	public static function get_users_data( $users ) {
		if ( ! is_array( $users ) || empty( $users ) ) {
			return array();
		}
		// @todo: will change this data on getting contact id later
		$users = array_unique( $users );

		$data = get_users( array( 'include' => $users ) );

		// Check if any users were found
		if ( empty( $data ) ) {
			return array();
		}

		$users_data = array();
		foreach ( $data as $user ) {
			$formatted_name          = ucfirst( strtolower( $user->first_name ) ) . ' ' . ucfirst( strtolower( $user->last_name ) );
			$users_data[ $user->ID ] = array(
				'id'    => $user->ID,
				'name'  => $formatted_name,
				'email' => $user->user_email,
			);
		}

		return $users_data;
	}

	static function sublium_woocommerce_form_field( $key, $args, $value = null ) {
		$defaults = array(
			'type'              => 'text',
			'label'             => '',
			'description'       => '',
			'placeholder'       => '',
			'maxlength'         => false,
			'minlength'         => false,
			'required'          => false,
			'autocomplete'      => false,
			'id'                => $key,
			'class'             => array(),
			'label_class'       => array(),
			'input_class'       => array(),
			'return'            => false,
			'options'           => array(),
			'custom_attributes' => array(),
			'validate'          => array(),
			'default'           => '',
			'autofocus'         => '',
			'priority'          => '',
			'unchecked_value'   => null,
			'checked_value'     => '1',
		);

		$args = wp_parse_args( $args, $defaults );
		$args = apply_filters( 'sublium_wcs_woocommerce_form_field_args', $args, $key, $value );

		$args['class'] = array( 'sublium-form-row' );
		if ( is_string( $args['label_class'] ) ) {
			$args['label_class'] = array( $args['label_class'] );
		}

		if ( is_null( $value ) ) {
			$value = $args['default'];
		}

		// Custom attribute handling.
		$custom_attributes         = array();
		$args['custom_attributes'] = array_filter( (array) $args['custom_attributes'], 'strlen' );

		if ( $args['required'] ) {
			// hidden inputs are the only kind of inputs that don't need an `aria-required` attribute.
			// checkboxes apply the `custom_attributes` to the label - we need to apply the attribute on the input itself, instead.
			if ( ! in_array( $args['type'], array( 'hidden', 'checkbox' ), true ) ) {
				$args['custom_attributes']['aria-required'] = 'true';
				$args['label_class'][]                      = 'required_field';
			}

			$args['class'][]    = 'validate-required';
			$required_indicator = '&nbsp;<span class="required" aria-hidden="true">*</span>';
		} else {
			$required_indicator = '&nbsp;<span class="optional">(' . esc_html__( 'optional', 'sublium-subscriptions-for-woocommerce' ) . ')</span>';
		}

		$field           = '';
		$label_id        = $args['id'];
		$sort            = $args['priority'] ? $args['priority'] : '';
		$field_container = '<div class="%1$s" id="%2$s" data-priority="' . esc_attr( $sort ) . '">%3$s</div>';

		switch ( $args['type'] ) {
			case 'country':
				$countries = 'shipping_country' === $key ? WC()->countries->get_shipping_countries() : WC()->countries->get_allowed_countries();

				if ( 1 === count( $countries ) ) {

					$field .= '<strong>' . current( array_values( $countries ) ) . '</strong>';

					$field .= '<input type="hidden" name="' . esc_attr( $key ) . '" id="' . esc_attr( $args['id'] ) . '" value="' . current( array_keys( $countries ) ) . '" ' . implode( ' ', $custom_attributes ) . ' class="country_to_state" readonly="readonly" />';

				} else {
					$data_label = ! empty( $args['label'] ) ? 'data-label="' . esc_attr( $args['label'] ) . '"' : '';

					$field = '<select name="' . esc_attr( $key ) . '" id="' . esc_attr( $args['id'] ) . '" class="country_to_state country_select ' . esc_attr( implode( ' ', $args['input_class'] ) ) . '" ' . implode( ' ', $custom_attributes ) . ' data-placeholder="' . esc_attr( $args['placeholder'] ? $args['placeholder'] : esc_attr__( 'Select a country / region&hellip;', 'sublium-subscriptions-for-woocommerce' ) ) . '" ' . $data_label . '><option value="">' . esc_html__( 'Select a country / region&hellip;', 'sublium-subscriptions-for-woocommerce' ) . '</option>';

					foreach ( $countries as $ckey => $cvalue ) {
						$field .= '<option value="' . esc_attr( $ckey ) . '" ' . selected( $value, $ckey, false ) . '>' . esc_html( $cvalue ) . '</option>';
					}

					$field .= '</select>';

				}

				break;
			case 'state':
				/* Get country this state field is representing */ $for_country = isset( $args['country'] ) ? $args['country'] : WC()->checkout->get_value( 'billing_state' === $key ? 'billing_country' : 'shipping_country' );
				$states = WC()->countries->get_states( $for_country );

				if ( is_array( $states ) && empty( $states ) ) {

					$field_container = '<p class="form-row %1$s" id="%2$s" style="display: none">%3$s</p>';

					$field .= '<input type="hidden" class="hidden" name="' . esc_attr( $key ) . '" id="' . esc_attr( $args['id'] ) . '" value="" ' . implode( ' ', $custom_attributes ) . ' placeholder="' . esc_attr( $args['placeholder'] ) . '" readonly="readonly" data-input-classes="' . esc_attr( implode( ' ', $args['input_class'] ) ) . '"/>';

				} elseif ( ! is_null( $for_country ) && is_array( $states ) ) {
					$data_label = ! empty( $args['label'] ) ? 'data-label="' . esc_attr( $args['label'] ) . '"' : '';

					$field .= '<select name="' . esc_attr( $key ) . '" id="' . esc_attr( $args['id'] ) . '" class="state_select ' . esc_attr( implode( ' ', $args['input_class'] ) ) . '" ' . implode( ' ', $custom_attributes ) . ' data-placeholder="' . esc_attr( $args['placeholder'] ? $args['placeholder'] : esc_html__( 'Select an option&hellip;', 'sublium-subscriptions-for-woocommerce' ) ) . '"  data-input-classes="' . esc_attr( implode( ' ', $args['input_class'] ) ) . '" ' . $data_label . '>
						<option value="">' . esc_html__( 'Select an option&hellip;', 'sublium-subscriptions-for-woocommerce' ) . '</option>';

					foreach ( $states as $ckey => $cvalue ) {
						$field .= '<option value="' . esc_attr( $ckey ) . '" ' . selected( $value, $ckey, false ) . '>' . esc_html( $cvalue ) . '</option>';
					}

					$field .= '</select>';

				} else {

					$field .= '<input type="text" class="input-text ' . esc_attr( implode( ' ', $args['input_class'] ) ) . '" value="' . esc_attr( $value ) . '"  placeholder="' . esc_attr( $args['placeholder'] ) . '" name="' . esc_attr( $key ) . '" id="' . esc_attr( $args['id'] ) . '" ' . implode( ' ', $custom_attributes ) . ' data-input-classes="' . esc_attr( implode( ' ', $args['input_class'] ) ) . '"/>';

				}

				break;
			case 'textarea':
				$field .= '<textarea name="' . esc_attr( $key ) . '" class="input-text ' . esc_attr( implode( ' ', $args['input_class'] ) ) . '" id="' . esc_attr( $args['id'] ) . '" placeholder="' . esc_attr( $args['placeholder'] ) . '" ' . ( empty( $args['custom_attributes']['rows'] ) ? ' rows="2"' : '' ) . ( empty( $args['custom_attributes']['cols'] ) ? ' cols="5"' : '' ) . implode( ' ', $custom_attributes ) . '>' . esc_textarea( $value ) . '</textarea>';

				break;
			case 'checkbox':
				$field = '<label class="checkbox ' . esc_attr( implode( ' ', $args['label_class'] ) ) . '" ' . implode( ' ', $custom_attributes ) . '>';

				// Output a hidden field so a value is POSTed if the box is not checked.
				if ( ! is_null( $args['unchecked_value'] ) ) {
					$field .= sprintf( '<input type="hidden" name="%1$s" value="%2$s" />', esc_attr( $key ), esc_attr( $args['unchecked_value'] ) );
				}

				$field .= sprintf( '<input type="checkbox" name="%1$s" id="%2$s" value="%3$s" class="%4$s" %5$s%6$s /> %7$s', esc_attr( $key ), esc_attr( $args['id'] ), esc_attr( $args['checked_value'] ), esc_attr( 'input-checkbox ' . implode( ' ', $args['input_class'] ) ), checked( $value, $args['checked_value'], false ), $args['required'] ? ' aria-required="true"' : '', wp_kses_post( $args['label'] ) );

				$field .= $required_indicator . '</label>';

				break;
			case 'text':
			case 'password':
			case 'datetime':
			case 'datetime-local':
			case 'date':
			case 'month':
			case 'time':
			case 'week':
			case 'number':
			case 'email':
			case 'url':
			case 'tel':
				$field .= '<input type="' . esc_attr( $args['type'] ) . '" class="input-text ' . esc_attr( implode( ' ', $args['input_class'] ) ) . '" name="' . esc_attr( $key ) . '" id="' . esc_attr( $args['id'] ) . '" placeholder="' . esc_attr( $args['placeholder'] ) . '"  value="' . esc_attr( $value ) . '" ' . implode( ' ', $custom_attributes ) . ' />';

				break;
			case 'hidden':
				$field .= '<input type="' . esc_attr( $args['type'] ) . '" class="input-hidden ' . esc_attr( implode( ' ', $args['input_class'] ) ) . '" name="' . esc_attr( $key ) . '" id="' . esc_attr( $args['id'] ) . '" value="' . esc_attr( $value ) . '" ' . implode( ' ', $custom_attributes ) . ' />';

				break;
			case 'select':
				$options = '';

				if ( ! empty( $args['options'] ) ) {
					foreach ( $args['options'] as $option_key => $option_text ) {
						if ( '' === $option_key ) {
							// A blank option is the proper way to set a placeholder. If one is supplied we make sure the placeholder key is set for selectWoo.
							if ( empty( $args['placeholder'] ) ) {
								$args['placeholder'] = $option_text ? $option_text : __( 'Choose an option', 'sublium-subscriptions-for-woocommerce' );
							}
							$custom_attributes[] = 'data-allow_clear="true"';
						}
						$options .= '<option value="' . esc_attr( $option_key ) . '" ' . selected( $value, $option_key, false ) . '>' . esc_html( $option_text ) . '</option>';
					}

					$field .= '<select name="' . esc_attr( $key ) . '" id="' . esc_attr( $args['id'] ) . '" class="select ' . esc_attr( implode( ' ', $args['input_class'] ) ) . '" ' . implode( ' ', $custom_attributes ) . ' data-placeholder="' . esc_attr( $args['placeholder'] ) . '">
							' . $options . '
						</select>';
				}

				break;
			case 'radio':
				$label_id .= '_' . current( array_keys( $args['options'] ) );

				if ( ! empty( $args['options'] ) ) {
					foreach ( $args['options'] as $option_key => $option_text ) {
						$field .= '<input type="radio" class="input-radio ' . esc_attr( implode( ' ', $args['input_class'] ) ) . '" value="' . esc_attr( $option_key ) . '" name="' . esc_attr( $key ) . '" ' . implode( ' ', $custom_attributes ) . ' id="' . esc_attr( $args['id'] ) . '_' . esc_attr( $option_key ) . '"' . checked( $value, $option_key, false ) . ' />';
						$field .= '<label for="' . esc_attr( $args['id'] ) . '_' . esc_attr( $option_key ) . '" class="radio ' . implode( ' ', $args['label_class'] ) . '">' . esc_html( $option_text ) . $required_indicator . '</label>';
					}
				}

				break;
		}

		if ( ! empty( $field ) ) {
			$field_html = '';

			if ( $args['label'] && 'checkbox' !== $args['type'] ) {
				$field_html .= '<label for="' . esc_attr( $label_id ) . '" class="' . esc_attr( implode( ' ', $args['label_class'] ) ) . '">' . wp_kses_post( $args['label'] ) . $required_indicator . '</label>';
			}

			$field_html .= '<div class="sublium_woocommerce-input-wrapper">' . $field;

			if ( $args['description'] ) {
				$field_html .= '<span class="description" id="' . esc_attr( $args['id'] ) . '-description" aria-hidden="true">' . wp_kses_post( $args['description'] ) . '</span>';
			}

			$field_html .= '</div>';

			$container_class = esc_attr( implode( ' ', $args['class'] ) );
			$container_id    = esc_attr( $args['id'] ) . '_field';
			$field           = sprintf( $field_container, $container_class, $container_id, $field_html );
		}

		/**
		 * Filter by type.
		 */
		$field = apply_filters( 'sublium_wcs_woocommerce_form_field_' . $args['type'], $field, $key, $args, $value );

		/**
		 * General filter on form fields.
		 *
		 * @since 3.4.0
		 */
		$field = apply_filters( 'woocommerce_form_field', $field, $key, $args, $value );//phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		if ( $args['return'] ) {
			return $field;
		} else {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Safe: woocommerce_form_field() escapes internal parts; values sanitized beforehand.
			echo $field;
		}
	}

	/**
	 * Check if we're in development mode
	 *
	 * @return bool
	 */
	public static function is_development() {
		return defined( 'SUBLIUM_WCS_IS_DEV' ) && SUBLIUM_WCS_IS_DEV;
	}

	/**
	 * Convert hex color to RGB format
	 *
	 * @param string $hex Hex color code (with or without #)
	 *
	 * @return string RGB values as comma-separated string (e.g., "255, 0, 0")
	 * @since 1.0.0
	 */
	public static function hex_to_rgb( $hex ) {
		// Remove # if present
		$hex = ltrim( $hex, '#' );

		// Handle 3-digit hex codes
		if ( strlen( $hex ) === 3 ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		// Validate hex code
		if ( strlen( $hex ) !== 6 ) {
			return '0, 0, 0'; // Return black as default
		}

		// Convert hex to RGB
		$r = hexdec( substr( $hex, 0, 2 ) );
		$g = hexdec( substr( $hex, 2, 2 ) );
		$b = hexdec( substr( $hex, 4, 2 ) );

		return "{$r}, {$g}, {$b}";
	}
}
