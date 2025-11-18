/* eslint-disable camelcase */
import { __, _n, sprintf } from '@wordpress/i18n';
import {
	currencySymbol,
	getCreateProductLink,
	TOAST_MESSAGE,
} from 'SUBLIUM/utils';
import { get } from 'lodash';

export function generatePricingBreakDown(
	{
		billing_frequency = '1',
		billing_interval = '1',
		free_trial = 0,
		billing_length,
		signup_amount,
		signup_fee_type,
		downpayment_value,
		enable_downpayment,
		downpayment_type,
	},
	type = '1'
) {
	const intervalKey = parseInt(billing_interval) || 1;
	const frequencyCount = parseInt(billing_frequency) || 1;
	const billingLength = parseInt(billing_length) || 0;
	const freeTrialDays = parseInt(free_trial) || 0;

	const intervalAdverbs = {
		1: __('daily', 'sublium-subscriptions-for-woocommerce'),
		2: __('weekly', 'sublium-subscriptions-for-woocommerce'),
		3: __('monthly', 'sublium-subscriptions-for-woocommerce'),
		4: __('yearly', 'sublium-subscriptions-for-woocommerce'),
	};

	// Unit with pluralization using literal keys for extraction
	let unit = '';
	switch (intervalKey) {
		case 1:
			/* translators: unit label for time interval */
			unit = _n('day', 'days', frequencyCount, 'sublium-subscriptions-for-woocommerce');
			break;
		case 2:
			/* translators: unit label for time interval */
			unit = _n('week', 'weeks', frequencyCount, 'sublium-subscriptions-for-woocommerce');
			break;
		case 3:
			/* translators: unit label for time interval */
			unit = _n('month', 'months', frequencyCount, 'sublium-subscriptions-for-woocommerce');
			break;
		case 4:
			/* translators: unit label for time interval */
			unit = _n('year', 'years', frequencyCount, 'sublium-subscriptions-for-woocommerce');
			break;
		default:
			unit = _n('day', 'days', frequencyCount, 'sublium-subscriptions-for-woocommerce');
	}

	const intervalDescriptor =
		frequencyCount > 1
			? sprintf(
					/* translators: 1: number of intervals, 2: unit (e.g., days, weeks) */
					__('every %1$d %2$s', 'sublium-subscriptions-for-woocommerce'),
					frequencyCount,
					unit
				)
			: intervalAdverbs[intervalKey];

	const freeTrialText =
		freeTrialDays > 0
			? sprintf(
					/* translators: %d: number of days */
					_n(
						'%d-day free trial',
						'%d-day free trial',
						freeTrialDays,
						'sublium-subscriptions-for-woocommerce'
					),
					freeTrialDays
				)
			: '';

	const signupFeeValue = signup_amount
		? signup_fee_type === 'fixed'
			? `${currencySymbol}${signup_amount}`
			: signup_fee_type === 'percentage'
				? `${signup_amount}%`
				: ''
		: '';
	const signupFeeText = signupFeeValue
		? sprintf(
				/* translators: %s: signup fee amount with currency or percentage */
				__('a one-time %s signup fee', 'sublium-subscriptions-for-woocommerce'),
				signupFeeValue
			)
		: '';

	const extras = [freeTrialText, signupFeeText].filter(Boolean);
	let withText = '';
	if (extras.length === 1) {
		withText = extras[0];
	} else if (extras.length === 2) {
		withText = sprintf(
			/* translators: 1: first extra, 2: second extra */
			__('%1$s and %2$s', 'sublium-subscriptions-for-woocommerce'),
			extras[0],
			extras[1]
		);
	}

	const hasDownPayment =
		enable_downpayment && downpayment_value && downpayment_type !== 'zero';
	const hasZeroDownPayment =
		enable_downpayment && downpayment_type === 'zero';

	let text = '';
	switch (type) {
		case '3': {
			// Format: One time $2 Down Payment and Pay $30.00 in $10 X 3 monthly payments
			// Format: zero down payment & Pay $30.00 in $10 X 3 monthly payments
			if (hasDownPayment) {
				text = sprintf(
					/* translators: 1: down payment merge tag, 2: full amount merge tag, 3: subscription price merge tag, 4: number of payments, 5: interval (monthly, weekly, etc) */
					__(
						'One time %1$s Down Payment and Pay %2$s in %3$s X %4$d %5$s payments',
						'sublium-subscriptions-for-woocommerce'
					),
					'{{down_payment}}',
					'{{remaining_amount}}',
					'{{installment_amount}}',
					billingLength,
					intervalAdverbs[intervalKey]
				);
			} else if (hasZeroDownPayment) {
				text = sprintf(
					/* translators: 1: full amount merge tag, 2: subscription price merge tag, 3: number of payments, 4: interval (monthly, weekly, etc) */
					__(
						'Zero down payment and Pay %1$s in %2$s X %3$d %4$s payments',
						'sublium-subscriptions-for-woocommerce'
					),
					'{{full_amount}}',
					'{{installment_amount}}',
					billingLength,
					intervalAdverbs[intervalKey]
				);
			} else {
				text = sprintf(
					/* translators: 1: full amount merge tag, 2: subscription price merge tag, 3: number of payments, 4: interval (monthly, weekly, etc) */
					__('Pay %1$s in %2$s X %3$d %4$s payments', 'sublium-subscriptions-for-woocommerce'),
					'{{full_amount}}',
					'{{installment_amount}}',
					billingLength,
					intervalAdverbs[intervalKey]
				);
			}

			// Add free trial if available
			if (freeTrialText) {
				text +=
					' ' +
					sprintf(
						/* translators: %s: extra info like free trial */
						__('with %s', 'sublium-subscriptions-for-woocommerce'),
						freeTrialText
					);
			}
			break;
		}
		case '2': {
			if (withText) {
				text = sprintf(
					/* translators: 1: extras (free trial and/or signup fee), 2: interval descriptor */
					__('%1$s, billed %2$s', 'sublium-subscriptions-for-woocommerce'),
					withText,
					intervalDescriptor
				);
			} else {
				text = sprintf(
					/* translators: %s: interval descriptor (e.g., "every 2 weeks" or "daily") */
					__('Billed %s', 'sublium-subscriptions-for-woocommerce'),
					intervalDescriptor
				);
			}
			break;
		}
		case '1': {
			if (withText) {
				text = sprintf(
					/* translators: 1: extras (free trial and/or signup fee), 2: interval descriptor */
					__('%1$s, shipped %2$s', 'sublium-subscriptions-for-woocommerce'),
					withText,
					intervalDescriptor
				);
			} else {
				text = sprintf(
					/* translators: %s: interval descriptor (e.g., "every 2 weeks" or "daily") */
					__('Shipped %s', 'sublium-subscriptions-for-woocommerce'),
					intervalDescriptor
				);
			}
			break;
		}
		default: {
			const paymentsText =
				billingLength > 1
					? sprintf(
							/* translators: 1: number of payments, 2: adverb (e.g., weekly) */
							__('Pay in %1$d %2$s payments', 'sublium-subscriptions-for-woocommerce'),
							billingLength,
							intervalAdverbs[intervalKey]
						)
					: sprintf(
							/* translators: %s: adverb (e.g., weekly) */
							__('Pay in %s payments', 'sublium-subscriptions-for-woocommerce'),
							intervalAdverbs[intervalKey]
						);
			text =
				paymentsText +
				(freeTrialText
					? ' ' +
						sprintf(
							/* translators: %s: extra info like free trial */
							__('with %s', 'sublium-subscriptions-for-woocommerce'),
							freeTrialText
						)
					: '');
			break;
		}
	}

	return text;
}

export function generatePlanName(
	{ billing_frequency = '1', billing_interval = '1', billing_length },
	type = '1'
) {
	// Handle installment plans (type 3) differently
	if (parseInt(type) === 3) {
		const parts = parseInt(billing_length) || 2;
		return sprintf(
			/* translators: %d: number of installment parts */
			__('Pay in %d Parts', 'sublium-subscriptions-for-woocommerce'),
			parts
		);
	}

	const intervalKey = parseInt(billing_interval) || 1;
	const frequency = parseInt(billing_frequency) || 1;

	let unit = '';
	switch (intervalKey) {
		case 1:
			/* translators: unit label for time interval */
			unit = _n('Day', 'Days', frequency, 'sublium-subscriptions-for-woocommerce');
			break;
		case 2:
			/* translators: unit label for time interval */
			unit = _n('Week', 'Weeks', frequency, 'sublium-subscriptions-for-woocommerce');
			break;
		case 3:
			/* translators: unit label for time interval */
			unit = _n('Month', 'Months', frequency, 'sublium-subscriptions-for-woocommerce');
			break;
		case 4:
			/* translators: unit label for time interval */
			unit = _n('Year', 'Years', frequency, 'sublium-subscriptions-for-woocommerce');
			break;
		default:
			unit = _n('Day', 'Days', frequency, 'sublium-subscriptions-for-woocommerce');
	}

	if (frequency > 1) {
		return sprintf(
			/* translators: 1: number, 2: unit (e.g., days, weeks) */
			__('Every %1$d %2$s', 'sublium-subscriptions-for-woocommerce'),
			frequency,
			unit
		);
	}

	return sprintf(
		/* translators: %s: unit (singular) */
		__('Every %s', 'sublium-subscriptions-for-woocommerce'),
		unit
	);
}

export const getUpdateMessage = (newVals, oldVals) => {
	const newPlans = get(newVals, 'plans');
	const oldPlans = get(oldVals, 'plans', []);

	if (newPlans) {
		if (oldPlans.length === newPlans.length) {
			const statusChanged = newPlans.find(
				(plan, index) =>
					parseInt(get(plan, 'status')) !==
					parseInt(get(oldPlans[index], 'status'))
			);
			if (statusChanged) {
				if (parseInt(statusChanged.status) === 1) {
					return TOAST_MESSAGE.ENABLE_SELLING_PLAN(
						statusChanged.title
					);
				}
				return TOAST_MESSAGE.DISABLE_SELLING_PLAN(statusChanged.title);
			}
			return TOAST_MESSAGE.UPDATE_SELLING_PLAN;
		} else if (oldPlans.length < newPlans.length) {
			return TOAST_MESSAGE.ADD_SELLING_PLAN;
		} else if (oldPlans.length > newPlans.length) {
			return TOAST_MESSAGE.DELETE_SELLING_PLAN;
		}
	}

	if (get(newVals, 'title', false)) {
		return TOAST_MESSAGE.UPDATE_PLAN_TITLE;
	}

	const newSpecificProducts = get(newVals, 'specific_products');
	const oldSpecificProducts = get(oldVals, 'specific_products', []);

	if (newSpecificProducts) {
		if (newSpecificProducts.length < oldSpecificProducts.length) {
			return TOAST_MESSAGE.REMOVE_PLAN_PRODUCT;
		}
		return newSpecificProducts.length === 1
			? TOAST_MESSAGE.ADD_PLAN_PRODUCT
			: TOAST_MESSAGE.ADD_PLAN_PRODUCTS;
	}

	const newExcludeProducts = get(newVals, 'exclude_products');
	const oldExcludeProducts = get(oldVals, 'exclude_products', []);

	if (newExcludeProducts) {
		if (newExcludeProducts.length < oldExcludeProducts.length) {
			return TOAST_MESSAGE.REMOVE_PLAN_PRODUCT;
		}
		return newExcludeProducts.length === 1
			? TOAST_MESSAGE.ADD_PLAN_PRODUCT
			: TOAST_MESSAGE.ADD_PLAN_PRODUCTS;
	}

	const oldOneTimePurchase = get(oldVals, 'display_one_time');
	const newOneTimePurchase = get(newVals, 'display_one_time');

	if (
		newOneTimePurchase &&
		parseInt(oldOneTimePurchase) !== parseInt(newOneTimePurchase)
	) {
		return parseInt(newOneTimePurchase) === 1
			? TOAST_MESSAGE.ONE_TIME_PURCHASE_ENABLED
			: TOAST_MESSAGE.ONE_TIME_PURCHASE_DISABLED;
	}

	if (
		get(newVals, 'product_type') &&
		get(newVals, 'product_type') !== get(oldVals, 'product_type')
	) {
		return TOAST_MESSAGE.SWITCH_PRODUCT_TYPE;
	}

	return __('Plan Group updated', 'sublium-subscriptions-for-woocommerce');
};

export const validatePlanPublish = (
	vals,
	setConfirmationData,
	isListing,
	storeHasProducts
) => {
	const { id } = vals;
	let showCreateProductMsg = false;
	let showMessage = false;
	if (isListing) {
		if (parseInt(vals.product_count) < 1 || parseInt(vals.plan_count) < 1) {
			showMessage = true;
		}
	} else {
		const { specific_products, plans, product_type } = vals;
		const hasProducts = specific_products?.length > 0;
		const hasPlans = plans?.length > 0;
		const missingProducts = !hasProducts && parseInt(product_type) === 1;
		if (!storeHasProducts && parseInt(product_type) === 2) {
			showCreateProductMsg = true;
		} else if (missingProducts || !hasPlans) {
			showMessage = true;
		}
	}
	if (showCreateProductMsg) {
		const message = __(
			'To publish the plan, please ensure that at least one product is added to your WooCommerce store. Add a product to proceed with publishing the plan.',
			'sublium-subscriptions-for-woocommerce'
		);
		setConfirmationData({
			ID: [id],
			title: {
				name: __('Cannot Active Plan', 'sublium-subscriptions-for-woocommerce'),
			},
			description: message,
			confirmBtn: __('Create', 'sublium-subscriptions-for-woocommerce'),
			isDelete: false,
			showCancel: true,
			key: 'publish_plan_validation',
			confirmLink: getCreateProductLink(),
		});
		return false;
	} else if (showMessage) {
		const message = __(
			'You need to add at least one selling plan and one product before publishing this plan.',
			'sublium-subscriptions-for-woocommerce'
		);
		setConfirmationData({
			ID: [id],
			title: {
				name: __('Cannot Activate Plan', 'sublium-subscriptions-for-woocommerce'),
			},
			description: message,
			confirmBtn: __('Close', 'sublium-subscriptions-for-woocommerce'),
			isDelete: false,
			showCancel: false,
			key: 'publish_plan_validation',
		});
		return false;
	}
	return true;
};

export const showSwitchProductTypeConfirmation = (
	type,
	setConfirmationData
) => {
	setConfirmationData({
		ID: [1],
		title: {
			name:
				parseInt(type) === 1
					? __('Apply Selling Plan to Specific Products', 'sublium-subscriptions-for-woocommerce')
					: __('Apply Selling Plan to Categories, Tags and Brands ', 'sublium-subscriptions-for-woocommerce'),
		},
		description:
			parseInt(type) === 1
				? __(
						'The selling plan will be applied to the selected products.',
						'sublium-subscriptions-for-woocommerce'
					)
				: __(
						'This selling plan will be applied to specific Categories, Tags & Brands.',
						'sublium-subscriptions-for-woocommerce'
					),
		confirmBtn: __('Switch', 'sublium-subscriptions-for-woocommerce'),
		isDelete: false,
		productType: type,
		key: 'switch_product_type',
	});
};

export const validateDeletePlan = (newVals, setConfirmationData) => {
	if (newVals.plans && newVals.plans.length === 1) {
		setConfirmationData({
			ID: [1],
			title: {
				name: __('This selling plan can’t be deleted.', 'sublium-subscriptions-for-woocommerce'),
			},
			description: __(
				'You need at least one selling plan in this group. This plan can’t be deleted.',
				'sublium-subscriptions-for-woocommerce'
			),
			confirmBtn: __('Close', 'sublium-subscriptions-for-woocommerce'),
			isDelete: false,
			showCancel: false,
			key: 'delete_plan_validation',
		});
		return false;
	}
	return true;
};

/**
 * Creates confirmation data for status change (draft/activate)
 * @param {boolean} isDraft - Whether the status is being changed to draft
 * @param {Object} statusData - The data for the status change action
 * @returns {Object} Confirmation data object
 */
export const createStatusConfirmation = (isDraft, statusData) => {
	return {
		ID: [statusData.id || statusData.subId],
		title: {
			name: isDraft
				? __('Draft Selling Plan', 'sublium-subscriptions-for-woocommerce')
				: __('Activate Selling Plan', 'sublium-subscriptions-for-woocommerce'),
		},
		description: isDraft
			? __(
					'You’re about to draft this selling plan. It will no longer be available for customers on your products.',
					'sublium-subscriptions-for-woocommerce'
				)
			: __(
					'You’re about to activate this selling plan. Once activated, it will appear on your product page.',
					'sublium-subscriptions-for-woocommerce'
				),
		isDelete: false,
		key: 'update_status',
		statusData,
	};
};
