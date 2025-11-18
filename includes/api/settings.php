<?php

namespace Sublium_WCS\Includes\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\API;
use Sublium_WCS\Includes\Helpers\Data;
use Sublium_WCS\Includes\Helpers\Remote;
use WP_REST_Server;


class Settings extends API {

	/**
	 * Settings constructor.
	 */
	public function __construct() {
		$this->base = 'settings';
		parent::register_routes( array( 'list', 'create' ) );

		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/optin',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'save_optin_data' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);
	}

	/**
	 * Get settings
	 */
	public function get_items( $request ) {
	 //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$schema = $this->get_settings_schema();

		// Need to send the setting schema here
		return $this->success_response(
			array(
				'schema'       => $schema,
				'settings_tab' => $this->get_settings_tabs(),
				'settings'     => Data::get_settings(),
			),
			__( 'Settings Schema Fetched Successfully', 'sublium-subscriptions-for-woocommerce' )
		);
	}

	/**
	 * Generate learn more link for tooltips
	 *
	 * @param string $slug The documentation slug/path
	 * @return string HTML anchor tag for learn more link
	 */
	private function get_learn_more_link( $slug = '' ) {
		$base_url = 'https://sublium.com/docs/sublium-subscriptions/';
		$url      = $base_url . $slug;

		return sprintf(
			' <a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
			esc_url( $url ),
			__( 'Learn More', 'sublium-subscriptions-for-woocommerce' )
		);
	}

	/**
	 * Get settings schema
	 *
	 * @return array
	 */
	public function get_settings_schema() {
		$schema_data = apply_filters(
			'sublium_wcs_setting_schema_data',
			array(
				'general'            => array( $this->get_general_schema() ),
				'plan_switching'     => array( $this->get_plan_switching_schema() ),
				'customer_account'   => array( $this->get_customer_account_schema() ),
				'upgrades'           => array( $this->get_upgrades_schema() ),
				'dunning_management' => array( $this->get_dunning_management_schema() ),
			)
		);

		return $schema_data;
	}

	/**
	 * Get settings tabs
	 *
	 * @return array
	 */
	public function get_settings_tabs() {
		$tabs = array(
			'general'          => array(
				'label'    => __( 'General', 'sublium-subscriptions-for-woocommerce' ),
				'priority' => 1,
			),
			// 'pages'            => array(
			// 'label'    => __( 'Pages', 'sublium-subscriptions-for-woocommerce' ),
			// 'priority' => 5,
			// ),
			'customer_account' => array(
				'label'    => __( 'Customer Account', 'sublium-subscriptions-for-woocommerce' ),
				'priority' => 10,
			),
			// 'dunning_management' => [
			// 'label'    => __( 'Dunning Management', 'sublium-subscriptions-for-woocommerce' ),
			// 'priority' => 12,
			// 'isPro' => true,
			// ],
			// 'upgrades' => [
			// 'label'    => __( 'Upgrades', 'sublium-subscriptions-for-woocommerce' ),
			// 'priority' => 16,
			// 'isPro' => true,
			// ],
			'notifications'    => array(
				'label'    => __( 'Notifications', 'sublium-subscriptions-for-woocommerce' ),
				'priority' => 18,
			),
			// 'integrations'     => array(
			// 	'label'    => __( 'Integrations', 'sublium-subscriptions-for-woocommerce' ),
			// 	'priority' => 20,
			// 	'isPro'    => true,
			// ),
			'plan_switching'   => array(
				'label'    => __( 'Plan Switching', 'sublium-subscriptions-for-woocommerce' ),
				'priority' => 22,
			),
			'logs'             => array(
				'label'    => __( 'Logs', 'sublium-subscriptions-for-woocommerce' ),
				'priority' => 24,
			),
		);

		return apply_filters( 'sublium_wcs_settings_tabs', $tabs );
	}

	public function get_general_schema() {
		return array(
			'tabs' => array(
				'general' => array(
					'heading' => __( 'General', 'sublium-subscriptions-for-woocommerce' ),
					'fields'  => array(
						array(
							'key'   => 'general_page_heading',
							'type'  => 'html',
							'text'  => '<div class="fk-heading-3">' . __( 'Sublium Pro', 'sublium-subscriptions-for-woocommerce' ) . '</div class="fk-heading-3">',
							'class' => 'mt-0',
						),
						array(
							'key'   => 'pro',
							'type'  => 'pro',
							'label' => __( 'Sublium Pro', 'sublium-subscriptions-for-woocommerce' ),
						),
						// Product Page
						array(
							'key'     => 'labels_heading',
							'type'    => 'html',
							'text'    => '<div class="fk-heading-3">' . __( 'Plan Names', 'sublium-subscriptions-for-woocommerce' ) . '</div class="fk-heading-3">',
							'tooltip' => __( 'Change the plan name displayed on your website. The updated name will appear on the Product Page, Cart Page, and Checkout Page.', 'sublium-subscriptions-for-woocommerce' ),
							'class'   => 'mt-36',
						),
						array(
							'key'      => 'one_time_purchase_label',
							'type'     => 'input',
							'label'    => __( 'One Time Purchase Label', 'sublium-subscriptions-for-woocommerce' ),
							'required' => true,
						),
						array(
							'key'      => 'recurring_label',
							'type'     => 'input',
							'label'    => __( 'Recurring Label', 'sublium-subscriptions-for-woocommerce' ),
							'required' => true,
						),
						array(
							'key'      => 'subscribe_and_save_label',
							'type'     => 'input',
							'label'    => __( 'Subscribe & Save Label', 'sublium-subscriptions-for-woocommerce' ),
							'required' => true,
						),
						array(
							'key'      => 'installments_label',
							'type'     => 'input',
							'label'    => __( 'Installments Label', 'sublium-subscriptions-for-woocommerce' ),
							'required' => true,
						),
						// array(
						// 'key'   => 'add_to_cart_label',
						// 'type'  => 'input',
						// 'label' => __( 'Add to Cart button Label', 'sublium-subscriptions-for-woocommerce' ),
						// ),
						// Product Page
						array(
							'key'     => 'add_to_cart_button_text',
							'type'    => 'html',
							'text'    => '<div class="fk-heading-3">' . __( 'Add to Cart Button Text', 'sublium-subscriptions-for-woocommerce' ) . '</div class="fk-heading-3">',
							'tooltip' => __( 'Customize the button text based on the plan type. This will be shown on the product page.', 'sublium-subscriptions-for-woocommerce' ),
							'class'   => 'mt-36',
						),
						array(
							'key'      => 'add_to_cart_label',
							'type'     => 'input',
							'label'    => __( 'Recurring / Subscribe & Save', 'sublium-subscriptions-for-woocommerce' ),
							'required' => true,
						),
						array(
							'key'      => 'add_to_cart_label_installment',
							'type'     => 'input',
							'label'    => __( 'Installment', 'sublium-subscriptions-for-woocommerce' ),
							'required' => true,
						),
						array(
							'key'  => 'sandbox_mode_heading',
							'type' => 'html',
							'text' => '<div class="fk-heading-3">' . __( 'Sandbox Mode', 'sublium-subscriptions-for-woocommerce' ) . '</div class="fk-heading-3">',
							// 'tooltip' => __( 'Sandbox Mode is an environment where you can test your subscription transactions. Any subscription created during this period will not auto-renew. You will need to manually process the renewals.', 'sublium-subscriptions-for-woocommerce' ),
						),
						array(
							'key'   => 'is_sandbox_enabled',
							'type'  => 'toggle',
							'label' => __( 'Enable Test Mode (Sandbox)', 'sublium-subscriptions-for-woocommerce' ),
							'hint'  => __( "Temporarily pauses all subscription operations:<br/> - No automatic renewals or payment retries<br/> - No customer emails sent<br/> - New subscriptions tagged as 'test subscription' and can be manuualy renewed from the admin subscription page<br/><br/>Use when: Testing features, training staff, or performing maintenance<br/><br/><b>IMPORTANT:</b> Remember to disable when testing is complete!", 'sublium-subscriptions-for-woocommerce' ),
						),
						array(
							'key'   => 'theme_page_heading',
							'type'  => 'html',
							'text'  => '<div class="fk-heading-3">' . __( 'Theme', 'sublium-subscriptions-for-woocommerce' ) . '</div class="fk-heading-3">',
							'class' => 'mt-36',
						),
						array(
							'key'   => 'theme_color_p',
							'label' => __( 'Primary Color', 'sublium-subscriptions-for-woocommerce' ),
							'type'  => 'color',
						),
					),
				),
			),
		);
	}


	public function get_plan_switching_schema() {
		return array(
			'tabs' => array(
				'plan_switching' => array(
					'heading'    => __( 'Plan Switching', 'sublium-subscriptions-for-woocommerce' ),
					'subheading' => __( 'Manage how customers switch between subscription plans and choose from available selling plan options during cart and checkout.', 'sublium-subscriptions-for-woocommerce' ),
					'fields'     => array(
						array(
							'key'   => 'cart_page_plan_switching_heading',
							'type'  => 'html',
							'text'  => '<div class="fk-heading-3">' . __( 'Cart Page', 'sublium-subscriptions-for-woocommerce' ) . '</div class="fk-heading-3">',
							'class' => 'mt-0',
						),
						array(
							'key'     => 'cart_page_allow_plan_switching',
							'type'    => 'toggle',
							'label'   => __( 'Allow plan switching on the Cart page', 'sublium-subscriptions-for-woocommerce' ),
							'tooltip' => __( 'Customers can easily switch between available subscription plans on the Cart page for a more flexible shopping experience.', 'sublium-subscriptions-for-woocommerce' ) . $this->get_learn_more_link( 'plan-switching/cart-page' ),
						),
						array(
							'key'   => 'checkout_page_plan_switching_heading',
							'type'  => 'html',
							'text'  => '<div class="fk-heading-3">' . __( 'Checkout Page', 'sublium-subscriptions-for-woocommerce' ) . '</div class="fk-heading-3">',
							'class' => 'mt-36',
						),
						array(
							'key'     => 'enable_order_summary_plan_switching',
							'type'    => 'toggle',
							'label'   => __( 'Allow plan switching in the Order Summary', 'sublium-subscriptions-for-woocommerce' ),
							'tooltip' => __( 'Customers can switch between available subscription plans directly on the checkout page while reviewing their order details in the Order Summary section.', 'sublium-subscriptions-for-woocommerce' ) . $this->get_learn_more_link( 'plan-switching/order-summary' ),
						),
						array(
							'key'     => 'enable_funnelkit_mini_cart_plan_switching',
							'type'    => 'toggle',
							'label'   => __( 'Allow plan switching in the Mini Cart by FunnelKit', 'sublium-subscriptions-for-woocommerce' ),
							'tooltip' => __( 'Customers can switch between available subscription plans directly on the checkout page while reviewing their order details in the Order Summary section.', 'sublium-subscriptions-for-woocommerce' ) . $this->get_learn_more_link( 'plan-switching/mini-cart' ),
						),
						array(
							'key'     => 'enable_funnelkit_product_switcher_plan_switching',
							'type'    => 'toggle',
							'label'   => __( 'Allow plan switching with the product switcher by FunnelKit', 'sublium-subscriptions-for-woocommerce' ),
							'tooltip' => __( 'The FunnelKit product switcher lets you display multiple products or variations on checkout. By enabling this option allows customers to switch plans from the switcher.', 'sublium-subscriptions-for-woocommerce' ) . $this->get_learn_more_link( 'plan-switching/product-switcher' ),
							'class'   => ' h-40',
						),
						array(
							'key'     => 'button_text_for_plan_switching_heading',
							'type'    => 'html',
							'text'    => '<div class="fk-heading-3">' . __( 'Customize Button Text for Plan Switching', 'sublium-subscriptions-for-woocommerce' ) . '</div class="fk-heading-3">',
							'tooltip' => __( 'Customize the text on the button that appears on the cart and checkout pages. When clicked, customers can view the selling plan.', 'sublium-subscriptions-for-woocommerce' ) . $this->get_learn_more_link( 'plan-switching/button-text' ),
							'class'   => 'mt-36',
						),
						array(
							'key'   => 'recurring_plan_switching_label',
							'type'  => 'input',
							'label' => __( 'Recurring', 'sublium-subscriptions-for-woocommerce' ),
						),
						array(
							'key'   => 'subscribe_and_save_plan_switching_label',
							'type'  => 'input',
							'label' => __( 'Subscribe & Save', 'sublium-subscriptions-for-woocommerce' ),
						),
						array(
							'key'   => 'installments_plan_switching_label',
							'type'  => 'input',
							'label' => __( 'Installments', 'sublium-subscriptions-for-woocommerce' ),
						),

					),
				),
			),
		);
	}

	public function get_subscribe_and_save_scheme() {
		return array(
			// array(
			// 'key'  => 'subscribe_and_save_heading',
			// 'type' => 'html',
			// 'text' => '<div class="fk-label-wrapper"><label>' . __( 'Subscribe & Save', 'sublium-subscriptions-for-woocommerce' ) . '</label></div>',
			// ),
			// [
			// 'key'   => 'subscribe_cancel',
			// 'type'  => 'checkbox',
			// 'label' => __( 'Customer can Cancel Subscription', 'sublium-subscriptions-for-woocommerce' ),
			// 'class' => 'mt-0',
			// ],
			// [
			// 'key'   => 'subscribe_swap',
			// 'type'  => 'checkbox',
			// 'label' => __( 'Customer can Swap Products in Subscription', 'sublium-subscriptions-for-woocommerce' ),
			// ],
			// [
			// 'key'   => 'subscribe_upgrade',
			// 'type'  => 'checkbox',
			// 'label' => __( 'Customer can Upgrade Subscription plan', 'sublium-subscriptions-for-woocommerce' ),
			// 'isPro' => true,
			// 'class' => 'mt-0',
			// ],
			array(
				'key'   => 'subscribe_and_save_heading',
				'type'  => 'html',
				'text'  => '<div class="fk-heading-3">' . __( 'Subscriber & Save Plan', 'sublium-subscriptions-for-woocommerce' ) . '</div class="fk-heading-3">',
				'class' => 'mt-36',
			),
			array(
				'key'   => 'subscribe_pause',
				'type'  => 'toggle',
				'label' => __( 'Allow customers to pause their subscription', 'sublium-subscriptions-for-woocommerce' ),
				'isPro' => true,
			),
			array(
				'key'   => 'subscribe_order_now',
				'type'  => 'toggle',
				'label' => __( 'Allow customers to renew their subscription early', 'sublium-subscriptions-for-woocommerce' ),
				'isPro' => true,
			),
			array(
				'key'   => 'subscribe_skip_next',
				'type'  => 'toggle',
				'label' => __( 'Allow customers to skip their next order', 'sublium-subscriptions-for-woocommerce' ),
			),
			// [
			// 'key'   => 'subscribe_reschedule',
			// 'type'  => 'checkbox',
			// 'label' => __( 'Customer can Reschedule the Subscription', 'sublium-subscriptions-for-woocommerce' ),
			// ],
			// [
			// 'key'   => 'subscribe_add_product',
			// 'type'  => 'checkbox',
			// 'label' => __( 'Customer can Add Product to Subscription', 'sublium-subscriptions-for-woocommerce' ),
			// ],
			// [
			// 'key'   => 'subscribe_quantity',
			// 'type'  => 'checkbox',
			// 'label' => __( 'Customer can update Quantity of Products', 'sublium-subscriptions-for-woocommerce' ),
			// ],
			// [
			// 'key'   => 'subscribe_frequency',
			// 'type'  => 'checkbox',
			// 'label' => __( 'Customer can Update Frequency of subscription', 'sublium-subscriptions-for-woocommerce' ),
			// ],
			// array(
			// 'key'   => 'cancel_limit',
			// 'type'  => 'toggle',
			// 'label' => __( 'Set limitation to cancel subscription', 'sublium-subscriptions-for-woocommerce' ),
			// 'hint'  => __( 'Set maximum days before delivery time which customer can cancel the subscription', 'sublium-subscriptions-for-woocommerce' ),
			// ),
			// array(
			// 'key'          => 'cancel_limit_days',
			// 'type'         => 'number',
			// 'suffix'       => __( 'Day (s)', 'sublium-subscriptions-for-woocommerce' ),
			// 'allowDecimal' => false,
			// 'toggler'      => array(
			// 'key'   => 'cancel_limit',
			// 'value' => true,
			// ),
			// ),
			array(
				'key'   => 'skip_limit',
				'type'  => 'toggle',
				'label' => __( 'Set limitation to skip subscription', 'sublium-subscriptions-for-woocommerce' ),
				'hint'  => __( 'Set the maximum number of days before the next order that customers can skip their order in a subscription.', 'sublium-subscriptions-for-woocommerce' ),
			),
			array(
				'key'          => 'skip_limit_days',
				'type'         => 'number',
				'suffix'       => __( 'Day (s)', 'sublium-subscriptions-for-woocommerce' ),
				'allowDecimal' => false,
				'toggler'      => array(
					'key'   => 'skip_limit',
					'value' => true,
				),
			),
		);
	}

	public function get_installments_schema() {
		return array(
			array(
				'key'   => 'installments_heading',
				'type'  => 'html',
				'text'  => '<div class="fk-heading-3">' . __( 'Installment Plan', 'sublium-subscriptions-for-woocommerce' ) . '</div class="fk-heading-3">',
				'class' => 'mt-36',
			),
			array(
				'key'   => 'installments_order_now',
				'type'  => 'toggle',
				'label' => __( 'Allow customers to pay all remaining installments at once', 'sublium-subscriptions-for-woocommerce' ),
				'isPro' => true,
			),
		);
	}

	public function get_recurring_schema() {
		return array(
			array(
				'key'   => 'recurring_heading',
				'type'  => 'html',
				'text'  => '<div class="fk-heading-3">' . __( 'Recurring Plan', 'sublium-subscriptions-for-woocommerce' ) . '</div class="fk-heading-3">',
				'class' => 'mt-0',
			),
			// [
			// 'key'   => 'recurring_cancel',
			// 'type'  => 'checkbox',
			// 'label' => __( 'Customer can Cancel Subscription', 'sublium-subscriptions-for-woocommerce' ),
			// 'class' => 'mt-0',
			// ],
			// [
			// 'key'   => 'recurring_upgrade',
			// 'type'  => 'checkbox',
			// 'label' => __( 'Customer can Upgrade Subscription plan', 'sublium-subscriptions-for-woocommerce' ),
			// 'isPro' => true,
			// 'class' => 'mt-0',
			// ],
			array(
				'key'   => 'recurring_pause',
				'type'  => 'toggle',
				'label' => __( 'Allow customers to pause their subscription', 'sublium-subscriptions-for-woocommerce' ),
				'isPro' => true,
			),
			// [
			// 'key'   => 'recurring_add_product',
			// 'type'  => 'checkbox',
			// 'label' => __( 'Customer can Add Product to Subscription', 'sublium-subscriptions-for-woocommerce' ),
			// 'isPro' => true,
			// ],
			array(
				'key'   => 'recurring_order_now',
				'type'  => 'toggle',
				'label' => __( 'Allow customers to renew their subscription early', 'sublium-subscriptions-for-woocommerce' ),
				'isPro' => true,
			),
		);
	}

	/**
	 * Get customer account schema
	 *
	 * @return array
	 */
	public function get_customer_account_schema() {

		/**
		 * If subscription mode is paypal_vaulting, return null
		 */

		$data = array(
			'tabs' => array(
				'customer_account' => array(
					'heading'    => __( 'Customer Account', 'sublium-subscriptions-for-woocommerce' ),
					'subheading' => __( 'Manage customer account actions by offering pausing, updating, early renewal, and cancellation options based on their subscription plans. ', 'sublium-subscriptions-for-woocommerce' ) . $this->get_learn_more_link( 'customer-account/manage-customer-account-actions' ),
					'fields'     => array(
						...$this->get_recurring_schema(),
						...$this->get_subscribe_and_save_scheme(),
						...$this->get_installments_schema(),
						array(
							'key'   => 'update_detail_heading',
							'type'  => 'html',
							'text'  => '<div class="fk-heading-3">' . __( 'All Plans', 'sublium-subscriptions-for-woocommerce' ) . '</div class="fk-heading-3">',
							'class' => 'mt-36',
						),
						array(
							'key'   => 'can_restart',
							'type'  => 'toggle',
							'label' => __( 'Allow customers to restart their subscription', 'sublium-subscriptions-for-woocommerce' ),
							'isPro' => true,
						),
						// [
						// 'key'   => 'change_payment_method',
						// 'type'  => 'checkbox',
						// 'label' => __( 'Customer can Change Payment method of their subscription', 'sublium-subscriptions-for-woocommerce' ),
						// 'isPro' => true,
						// ],
						array(
							'key'   => 'allow_update_address',
							'type'  => 'toggle',
							'label' => __( 'Allow customers to update their address', 'sublium-subscriptions-for-woocommerce' ),
							'isPro' => true,
						),
					),
				),
			),
		);
		if ( class_exists( '\FunnelKit\PayPal\Includes\Gateways\Paypal' ) ) {
			$options = get_option( 'woocommerce_fkwcppcp_paypal_settings', array() );
			if ( isset( $options['subscription_mode'] ) && $options['subscription_mode'] !== 'paypal_vaulting' ) {
				$data['tabs']['customer_account']['notice'] = array(
					'text' => __( '<strong>Paypal Vaulting Disabled:</strong> Some of the advanced subscription features are not available in your Paypal gateway. You can enable vaulting to access these features. <a href="https://sublium.com/docs/sublium-subscriptions/paypal-vaulting/" target="_blank" rel="noopener noreferrer">Learn More</a>', 'sublium-subscriptions-for-woocommerce' ),
					'type' => 'warning',
				);
			}
		}

		return $data;
	}

	public function get_upgrades_schema() {
		$fields = array(
			array(
				'key'     => 'upgrade_page_heading',
				'type'    => 'html',
				'text'    => '<div class="fk-heading-3">' . __( 'Upgrade Details Popup Texts', 'sublium-subscriptions-for-woocommerce' ) . '</div class="fk-heading-3">',
				'class'   => 'mt-0',
				'tooltip' => __( 'These texts are shown when the customer is checking the upgrade offer details.', 'sublium-subscriptions-for-woocommerce' ),
			),
			array(
				'key'   => 'upgrade_page_offer_screen_heading',
				'type'  => 'html',
				'text'  => '<div class="fk-heading-4">' . __( 'Offer Screen', 'sublium-subscriptions-for-woocommerce' ) . '</div class="fk-heading-3">',
				'class' => 'mt-16',
			),
			array(
				'key'      => 'upgrade_offer_title',
				'type'     => 'input',
				'label'    => __( 'Title', 'sublium-subscriptions-for-woocommerce' ),
				'class'    => 'mt-16',
				'required' => true,
			),
			array(
				'key'      => 'upgrade_old_product_label',
				'type'     => 'input',
				'label'    => __( 'Old Product Label', 'sublium-subscriptions-for-woocommerce' ),
				'required' => true,
			),
			array(
				'key'      => 'upgrade_new_product_label',
				'type'     => 'input',
				'label'    => __( 'New Product Label', 'sublium-subscriptions-for-woocommerce' ),
				'required' => true,
			),
			array(
				'key'      => 'upgrade_offer_preview_cta',
				'type'     => 'input',
				'label'    => __( 'Upgrade Offer Preview CTA', 'sublium-subscriptions-for-woocommerce' ),
				'required' => true,
			),
			array(
				'key'   => 'upgrade_page_offer_confiramtion_heading',
				'type'  => 'html',
				'text'  => '<div class="fk-heading-4">' . __( 'Offer Screen Confirmation', 'sublium-subscriptions-for-woocommerce' ) . '</div class="fk-heading-3">',
				'class' => 'mt-36',
			),
			array(
				'key'      => 'upgrade_offer_confirmation_title',
				'type'     => 'input',
				'label'    => __( 'Title', 'sublium-subscriptions-for-woocommerce' ),
				'class'    => 'mt-16',
				'required' => true,
			),
			array(
				'key'      => 'upgrade_offer_confirmation_physical_product_cta',
				'type'     => 'input',
				'label'    => __( 'Subscription upgrade CTA for physical product', 'sublium-subscriptions-for-woocommerce' ),
				'required' => true,
			),
			array(
				'key'      => 'upgrade_offer_confirmation_virtual_product_cta',
				'type'     => 'input',
				'label'    => __( 'Subscription upgrade CTA for virutal product', 'sublium-subscriptions-for-woocommerce' ),
				'required' => true,
			),
			array(
				'key'      => 'upgrade_offer_confirmation_text',
				'type'     => 'input',
				'label'    => __( 'Upgrade Confirmation Text', 'sublium-subscriptions-for-woocommerce' ),
				'required' => true,
			),
			array(
				'key'     => 'upgrade_drawer_section_heading',
				'type'    => 'html',
				'text'    => '<div class="fk-heading-3">' . __( 'Dismiss Upgrade Popup Texts', 'sublium-subscriptions-for-woocommerce' ) . '</div class="fk-heading-3">',
				'tooltip' => __( 'When a customer dismisses the upgrade offer, the following content will appear in the popup. You can customize the popup content.', 'sublium-subscriptions-for-woocommerce' ),
				'class'   => 'mt-36',
			),
			array(
				'key'      => 'upgrade_pop_up_header',
				'type'     => 'input',
				'label'    => __( 'Pop-up header', 'sublium-subscriptions-for-woocommerce' ),
				'required' => true,
			),
			array(
				'key'      => 'upgrade_pop_up_body',
				'type'     => 'input',
				'label'    => __( 'Pop-up body (HTML enabled)', 'sublium-subscriptions-for-woocommerce' ),
				'required' => true,
			),
			array(
				'key'      => 'upgrade_pop_up_confirm_button_text',
				'type'     => 'input',
				'label'    => __( 'Confirm button text', 'sublium-subscriptions-for-woocommerce' ),
				'required' => true,
			),
			array(
				'key'      => 'upgrade_pop_up_show_button_text',
				'type'     => 'input',
				'label'    => __( 'Show upgrade button text', 'sublium-subscriptions-for-woocommerce' ),
				'required' => true,
			),
			array(
				'key'     => 'upgrade_global_banner_section_heading',
				'type'    => 'html',
				'text'    => '<div class="fk-heading-3">' . __( 'Global Offer Banner', 'sublium-subscriptions-for-woocommerce' ) . '</div class="fk-heading-3">',
				'tooltip' => __( 'This banner appears on the customer’s My Account page, showing upgrade offers for their subscription. Clicking ‘Show All Offers’ takes them to the subscription page with all available offers.', 'sublium-subscriptions-for-woocommerce' ),
				'class'   => 'mt-36',
			),
			array(
				'key'      => 'upgrade_global_banner_content',
				'type'     => 'input',
				'label'    => __( 'Content', 'sublium-subscriptions-for-woocommerce' ),
				'class'    => 'mt-16',
				'tooltip'  => __( 'Use {{offer_count}} to display the number of offers. Leave empty to use default text with automatic singular/plural handling.', 'sublium-subscriptions-for-woocommerce' ),
				'required' => true,
			),
			array(
				'key'      => 'upgrade_global_banner_button_text',
				'type'     => 'input',
				'label'    => __( 'Show upgrade button text', 'sublium-subscriptions-for-woocommerce' ),
				'required' => true,
			),
		);

		$upgrade_schema = array(
			'tabs' => array(
				'general' => array(
					'heading' => __( 'Upgrades', 'sublium-subscriptions-for-woocommerce' ),
					'fields'  => $fields,
				),
			),
		);
		return $upgrade_schema;
	}

	public function get_dunning_management_schema() {
		return array(
			'tabs' => array(
				'dunning_management' => array(
					'heading' => __( 'Dunning Management', 'sublium-subscriptions-for-woocommerce' ),
					'fields'  => array(
						array(
							'key'     => 'retry_failed_payments',
							'type'    => 'select',
							'label'   => __( 'Retry failed payments atomatically', 'sublium-subscriptions-for-woocommerce' ),
							'options' => array(
								array(
									'key'   => '0',
									'label' => __( 'Don’t Retry', 'sublium-subscriptions-for-woocommerce' ),
								),
								array(
									'key'   => 1,
									'label' => __( '1 Time', 'sublium-subscriptions-for-woocommerce' ),
								),
								array(
									'key'   => 2,
									'label' => __( '2 Times', 'sublium-subscriptions-for-woocommerce' ),
								),
								array(
									'key'   => 3,
									'label' => __( '3 Times', 'sublium-subscriptions-for-woocommerce' ),
								),
								array(
									'key'   => 4,
									'label' => __( '4 Times', 'sublium-subscriptions-for-woocommerce' ),
								),
								array(
									'key'   => 5,
									'label' => __( '5 Times', 'sublium-subscriptions-for-woocommerce' ),
								),
								array(
									'key'   => 6,
									'label' => __( '6 Times', 'sublium-subscriptions-for-woocommerce' ),
								),
							),
							'isPro'   => true,

						),
						array(
							'key'       => 'retry_attempts',
							'type'      => 'retry_attempts',
							'count_key' => 'retry_failed_payments',
							'label'     => __( 'Set delay time for each retry attempt', 'sublium-subscriptions-for-woocommerce' ),
							'intervals' => array(
								array(
									'key'   => 1,
									'label' => __( 'Hr (s)', 'sublium-subscriptions-for-woocommerce' ),
								),
								array(
									'key'   => 2,
									'label' => __( 'Day (s)', 'sublium-subscriptions-for-woocommerce' ),
								),
							),
							'toggler'   => array(
								'key'   => 'retry_failed_payments',
								'value' => array( 1, 2, 3, 4, 5, 6 ),
							),
							'isPro'     => true,
						),
					),
				),
			),
		);
	}

	/**
	 * Update settings
	 */
	public function create_item( $request ) {
	   //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$settings = isset( $this->args['settings'] ) ? $this->args['settings'] : array();

		if ( empty( $settings ) ) {
			return $this->error_response( __( 'Settings are required', 'sublium-subscriptions-for-woocommerce' ) );
		}

		$settings = Data::save_db_settings( $settings );

		return $this->success_response( array( 'items' => $settings ), __( 'Settings updated', 'sublium-subscriptions-for-woocommerce' ) );
	}

	/**
	 * Save opt-in data
	 */
	public function save_optin_data( $request ) {
	 //phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
		$optin_mail = isset( $this->args['optin_mail'] ) ? $this->args['optin_mail'] : array();

		if ( empty( $optin_mail ) || ! is_email( $optin_mail ) ) {
			return $this->error_response( __( 'Mail in not valid', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Process call
		$response = Remote::opt_set( $optin_mail );

		// if ( ! isset( $response['status'] ) || ! $response['status'] ) {
		// return $this->error_response( $response['message'] ?? __( 'Unable to process your request', 'sublium-subscriptions-for-woocommerce' ) );
		// }

		return $this->success_response( array(), __( 'Opt-in successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}
}
