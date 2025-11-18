import { __ } from '@wordpress/i18n';

export const columns = [
	{
		key: 'name',
		label: __('Name', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'subscriptions',
		label: __('Subscriptions', 'sublium-subscriptions-for-woocommerce'),
		cellClassName: 'is-subscription-id',
	},
	{
		key: 'email',
		label: __('Email', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'joined_date',
		label: __('Joined On', 'sublium-subscriptions-for-woocommerce'),
		sortable: true,
	},
	{
		key: 'status',
		label: __('Subscriber Status', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'renewals_count',
		label: __('Renewal Orders', 'sublium-subscriptions-for-woocommerce'),
		sortable: true,
	},
	{
		key: 'revenue',
		label: __('Total Revenue', 'sublium-subscriptions-for-woocommerce'),
		sortable: true,
	},
	{
		key: 'items',
		label: __('Active Products', 'sublium-subscriptions-for-woocommerce'),
		sortable: true,
	},
	{
		key: 'last_order_date',
		label: __('Last Order', 'sublium-subscriptions-for-woocommerce'),
		sortable: true,
	},
	{
		key: 'next_renewal_date',
		label: __('Next Payment', 'sublium-subscriptions-for-woocommerce'),
		sortable: true,
	},
];

export const sortableColumns = columns.filter((col) => col.sortable);