/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

export const columns = [
	{
		key: 'name',
		label: __('Log Name', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'created',
		label: __('Date Created', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'modified',
		label: __('Date Modified', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'size',
		label: __('File Size', 'sublium-subscriptions-for-woocommerce'),
	},
];

export const getColumns = () => {
	return columns;
};

