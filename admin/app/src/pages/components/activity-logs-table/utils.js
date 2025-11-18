import { __ } from '@wordpress/i18n';

export const getSortableColumns = () => [
	{
		key: 'created_at',
		label: __('Date', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'subscription_id',
		label: __('Subscription ID', 'sublium-subscriptions-for-woocommerce'),
	},
];

