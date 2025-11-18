import { __ } from '@wordpress/i18n';

export const TOAST_MESSAGE = {
	DELETE_PLAN: __('Plan Deleted', 'sublium-subscriptions-for-woocommerce'),
	PUBLISH_PLAN: __('Plan activated', 'sublium-subscriptions-for-woocommerce'),
	DRAFT_PLAN: __('Plan drafted', 'sublium-subscriptions-for-woocommerce'),
	UPDATE_SELLING_PLAN: __('Selling Plan updated', 'sublium-subscriptions-for-woocommerce'),
	ADD_SELLING_PLAN: __('Selling Plan added', 'sublium-subscriptions-for-woocommerce'),
	DELETE_SELLING_PLAN: __('Selling Plan Deleted', 'sublium-subscriptions-for-woocommerce'),
	ENABLE_SELLING_PLAN: (name) => name + ' ' + __('Plan enabled', 'sublium-subscriptions-for-woocommerce'),
	DISABLE_SELLING_PLAN: (name) => name + ' ' + __('Plan disabled', 'sublium-subscriptions-for-woocommerce'),
	ADD_PLAN_PRODUCT: __('Products added', 'sublium-subscriptions-for-woocommerce'),
	ADD_PLAN_PRODUCTS: __('Products added', 'sublium-subscriptions-for-woocommerce'),
	REMOVE_PLAN_PRODUCT: __('Product removed', 'sublium-subscriptions-for-woocommerce'),
	UPDATE_PLAN_TITLE: __('Plan title updated', 'sublium-subscriptions-for-woocommerce'),
	ONE_TIME_PURCHASE_ENABLED: __('One time purchase enabled', 'sublium-subscriptions-for-woocommerce'),
	ONE_TIME_PURCHASE_DISABLED: __('One time purchase disabled', 'sublium-subscriptions-for-woocommerce'),
	SWITCH_PRODUCT_TYPE: __('Product type switched', 'sublium-subscriptions-for-woocommerce'),
};

export const EXPORT_STATUS = {
	ONGOING: 1,
	SUCCESS: 2,
	ERROR: 3,
};

export const PLAN_TYPES = {
	SUBSCRIBE_AND_SAVE: 1,
	RECURRING: 2,
	INSTALLMENTS: 3,
}