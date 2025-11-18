/**
 * External dependencies
 */
import { get } from 'lodash';

/**
 * External dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * External dependencies
 */
import { Tag } from 'SUBLIUM/components';
import {
	subscriptionsStatuses,
	planTypes,
	SUBSCRIPTION_STATUS,
} from 'SUBLIUM/utils';

export const getColumns = () => [
	{
		key: 'status',
		label: __('Status', 'sublium-subscriptions-for-woocommerce'),
		sortable: true,
	},
	{
		key: 'totals',
		label: __('Amount', 'sublium-subscriptions-for-woocommerce'),
		sortable: true,
	},
	{
		key: 'products',
		label: __('Items', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'plan_type',
		label: __('Type', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'created_at',
		label: __('Start Date', 'sublium-subscriptions-for-woocommerce'),
		sortable: true,
	},
	{
		key: 'next_payment_date',
		label: __('Next Payment', 'sublium-subscriptions-for-woocommerce'),
		sortable: true,
	},
	{
		key: 'last_payment_date',
		label: __('Last Order', 'sublium-subscriptions-for-woocommerce'),
		sortable: true,
	},
	{
		key: 'end_on',
		label: __('End On', 'sublium-subscriptions-for-woocommerce'),
		sortable: true,
	},
	{
		key: 'orders',
		label: __('Orders', 'sublium-subscriptions-for-woocommerce'),
		sortable: true,
	},
];

export const getSortableColumns = () =>
	getColumns().filter(({ sortable }) => sortable === true);

export const tabs = planTypes.map((plan) => ({
	name: get(plan, `name`, ''),
	key: get(plan, `name`, '').toLowerCase().replace(/ /g, '-'),
	value: plan.type,
}));
