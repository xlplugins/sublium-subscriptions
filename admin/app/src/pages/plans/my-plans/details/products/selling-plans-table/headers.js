/**
 * Wordpress dependencies
 */
import { __ } from "@wordpress/i18n";

/**
 * Internal dependencies
 */
import { PLAN_TYPES } from "SUBLIUM/utils";
import ToolTip from "SUBLIUM/components/tool-tip";

const createLabelWithTooltip = (text, tooltipText, tooltipIcon = 'info', tooltipPosition = 'center', tooltipSize = '360') => {
	if (!tooltipText) {
		return text;
	}

	return (
		<div className="fk-flex fk-g8">
			{text}
			<ToolTip
				toolTipText={tooltipText}
				icon={tooltipIcon}
				positionAlign={tooltipPosition}
				size={tooltipSize}
			/>
		</div>
	);
};

const recurringHeaders = [
	{
		key: 'plan_title',
		label: __('Selling Plan', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'regular_price',
		label: __('Regular Price', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'sale_price',
		label: __('Selling Price', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'checkbox',
		label: createLabelWithTooltip(
			__('Exclude Plan', 'sublium-subscriptions-for-woocommerce'),
			__('Excludes this selling plan from the product, so it won’t be shown to customers during purchase.', 'sublium-subscriptions-for-woocommerce'), 'info', 'end'
		),
		cellClassName: 'is-toggle',
	},
];

const subscribeAndSaveHeaders = [
	{
		key: 'plan_title',
		label: __('Selling Plan', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'regular_price_s',
		label: __('Regular Price', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'sale_price_s',
		label: 'Selling Price',
	},
	{
		key: 'discount_value',
		label: __('Discount', 'sublium-subscriptions-for-woocommerce'),
		cellClassName: 'is-small-input',
	},
	{
		key: 'offer_price',
		label: 'Offer Price',
		cellClassName: 'has-tooltip',
	},
	{
		key: 'checkbox',
		label: createLabelWithTooltip(
			__('Exclude Plan', 'sublium-subscriptions-for-woocommerce'),
			__('Excludes this selling plan from the product, so it won’t be shown to customers during purchase.', 'sublium-subscriptions-for-woocommerce'), 'info', 'end'
		),
		cellClassName: 'is-toggle',
	},
];

const installmentHeaders = [
	{
		key: 'plan_title',
		label: __('Selling Plan', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'installment_amount',
		label: __(
			'Price Per Installment',
			'sublium-subscriptions-for-woocommerce'
		),
		cellClassName: 'is-small-input',
	},
	{
		key: 'billing_length',
		label: __('Installment Count', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'downpayment',
		label: createLabelWithTooltip(
			__('Down Payment', 'sublium-subscriptions-for-woocommerce'),
			__(
				'Upfront initial payment charged at the start of your installment plan. This one-time fee is deducted from the total cost of your subscription, with the remaining balance divided into manageable installments over the payment period.',
				'sublium-subscriptions-for-woocommerce'
			)
		),
		cellClassName: 'is-small-input',
	},
	{
		key: 'total_price',
		label: __('Total Price', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'checkbox',
		label: createLabelWithTooltip(
			__('Exclude Plan', 'sublium-subscriptions-for-woocommerce'),
			__('Excludes this selling plan from the product, so it won’t be shown to customers during purchase.', 'sublium-subscriptions-for-woocommerce'), 'info', 'end'
		),
		cellClassName: 'is-toggle',
	},
];

export const PlanHeaders = {
	[PLAN_TYPES.SUBSCRIBE_AND_SAVE]: subscribeAndSaveHeaders,
	[PLAN_TYPES.RECURRING]: recurringHeaders,
	[PLAN_TYPES.INSTALLMENTS]: installmentHeaders,
};
