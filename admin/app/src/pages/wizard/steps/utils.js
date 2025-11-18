/**
 * External dependencies
 */
import { get } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { planTypes } from 'SUBLIUM/utils';
import { Tag } from 'SUBLIUM/components';

export const productTypes = [
	{
		key: 'virtual',
		label: __('Virtual Products', 'sublium-subscriptions-for-woocommerce'),
		description: __(
			'Digital products like software, eBooks, or online courses.',
			'sublium-subscriptions-for-woocommerce'
		),
	},
	{
		key: 'physical',
		label: __('Physical Products', 'sublium-subscriptions-for-woocommerce'),
		description: __(
			'Tangible items like clothing, electronics, or books.',
			'sublium-subscriptions-for-woocommerce'
		),
	},
	{
		key: 'both',
		label: __(
			'Both Virtual and Physical Products',
			'sublium-subscriptions-for-woocommerce'
		),
		description: __(
			'A mix of digital and physical products.',
			'sublium-subscriptions-for-woocommerce'
		),
	},
];

export const getFormFields = () => {
	return [
		{
			type: 'text',
			key: 'title',
			label: __('Name', 'sublium-subscriptions-for-woocommerce'),
			required: true,
		},
		{
			type: 'select',
			key: 'type',
			label: __('Plan Type', 'sublium-subscriptions-for-woocommerce'),
			inline: true,
			options: planTypes.map((plan) => ({
				key: plan.type,
				label: (
					<>
						<div className="fk-flex fk-g8">
							{get(plan, `name`, '')}
							<Tag content={get(plan, `sub_title`, '')} />
						</div>
						<div className="fk-font-normal fk-text-light">
							{get(plan, `description`, '')}
						</div>
					</>
				),
				// disabled: true,
			})),
			className: 'fk-wizard__plan-type-select',
		},
		{
			type: 'html',
			key: 'deliver_heading',
			text:
				"<div class='fk-heading-5'>" +
				__('Deliver Every', 'sublium-subscriptions-for-woocommerce') +
				'</div>',
			toggler: {
				key: 'type',
				value: ['1'],
			},
			class: 'fk-plan-billing-heading',
		},
		{
			type: 'html',
			key: 'deliver_heading',
			text:
				"<div class='fk-heading-5'>" +
				__('Billing Every', 'sublium-subscriptions-for-woocommerce') +
				'</div>',
			toggler: {
				key: 'type',
				value: ['2'],
			},
			class: 'fk-plan-billing-heading',
		},
		{
			type: 'html',
			key: 'deliver_heading',
			text:
				"<div class='fk-heading-5'>" +
				__('Billing', 'sublium-subscriptions-for-woocommerce') +
				'</div>',
			toggler: {
				key: 'type',
				value: ['3'],
			},
			class: 'fk-plan-billing-heading',
		},
		{
			type: 'number',
			key: 'billing_frequency',
			label: __('Frequency', 'sublium-subscriptions-for-woocommerce'),
			class: 'is-half',
			min: 1,
			max: 31,
			required: true,
			toggler: {
				key: 'type',
				value: ['1', '2'],
			},
		},
		{
			type: 'number',
			key: 'billing_length',
			label: __(
				'Installment Count',
				'sublium-subscriptions-for-woocommerce'
			),
			class: 'is-half',
			min: 2,
			max: 31,
			required: true,
			toggler: {
				key: 'type',
				value: ['3'],
			},
		},
		{
			type: 'select',
			key: 'billing_interval',
			label: __(
				'Interval (Every)',
				'sublium-subscriptions-for-woocommerce'
			),
			options: [
				{
					key: 1,
					label: __(
						'Day (s)',
						'sublium-subscriptions-for-woocommerce'
					),
				},
				{
					key: 2,
					label: __(
						'Week (s)',
						'sublium-subscriptions-for-woocommerce'
					),
				},
				{
					key: 3,
					label: __(
						'Month (s)',
						'sublium-subscriptions-for-woocommerce'
					),
				},
				{
					key: 4,
					label: __(
						'Year (s)',
						'sublium-subscriptions-for-woocommerce'
					),
				},
			],
			class: 'is-half',
			required: true,
			toggler: {
				key: 'type',
				value: ['1', '2', '3'],
			},
		},
	];
};
export const validationRules = {
	title: (value) => {
		if (!value.trim()) {
			return __(
				'Please enter plan name',
				'sublium-subscriptions-for-woocommerce'
			);
		}
		return null;
	},
	type: (value) => {
		if (!value) {
			return __(
				'Please select a plan type',
				'sublium-subscriptions-for-woocommerce'
			);
		}
		return null;
	},
	billing_frequency: (value) => {
		if (!value) {
			return __(
				'Please enter frequency',
				'sublium-subscriptions-for-woocommerce'
			);
		}
		return null;
	},
	billing_length: (value) => {
		if (!value) {
			return __(
				'Please enter installment count',
				'sublium-subscriptions-for-woocommerce'
			);
		}
		return null;
	},
};
