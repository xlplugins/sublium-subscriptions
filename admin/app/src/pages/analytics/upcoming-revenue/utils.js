import { __ } from '@wordpress/i18n';
import { get, isEmpty } from 'lodash';

export const metrics = [
	{
		key: 'orders',
		title: __('Upcoming Orders', 'sublium-subscriptions-for-woocommerce'),
		icon: 'product',
	},
	{
		key: 'revenue',
		title: __('Upcoming Revenue', 'sublium-subscriptions-for-woocommerce'),
		icon: 'revenue',
		isCurrency: true,
	},
	{
		key: 'dunning',
		title: __('Undergoing Dunning', 'sublium-subscriptions-for-woocommerce'),
		icon: 'open',
	},
	{
		key: 'dunning_revenue',
		title: __('Potential Dunning Revenue', 'sublium-subscriptions-for-woocommerce'),
		icon: 'check-circle',
		isCurrency: true,
	},
];

export const getChartData = (data) => {
	return data.map((item) => ({
		date: item.start_date,
		revenue_earned: {
			label: __('Upcoming Revenue', 'sublium-subscriptions-for-woocommerce'),
			value: item.subtotals.upcoming_revenue || 0,
		},
		revenue_lost: {
			label: __('Potential Dunning Revenue', 'sublium-subscriptions-for-woocommerce'),
			value: item.subtotals.potential_dunning_revenue || 0,
		},
		...(!isEmpty(item.compare) && {
			compare: {
				date: get(item, 'compare.start_date'),
				revenue_earned: {
					label: __('Upcoming Revenue', 'sublium-subscriptions-for-woocommerce'),
					value: get(item, 'compare.subtotals.upcoming_revenue') || 0,
				},
				revenue_lost: {
					label: __(
						'Potential Dunning Revenue',
						'sublium-subscriptions-for-woocommerce'
					),
					value:
						get(
							item,
							'compare.subtotals.potential_dunning_revenue'
						) || 0,
				},
			},
		}),
	}));
};
