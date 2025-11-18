import { get, isEmpty } from 'lodash';
import { __ } from '@wordpress/i18n';

export const getChartData = (data) => {
	return data.map((item) => ({
		date: item.start_date,
		revenue: {
			label: __('Revenue', 'sublium-subscriptions-for-woocommerce'),
			value: item.subtotals.revenue || 0,
		},
		...(!isEmpty(item.compare) && {
			compare: {
				date: get(item, 'compare.start_date'),
				revenue: {
					label: __('Revenue', 'sublium-subscriptions-for-woocommerce'),
					value: get(item, 'compare.subtotals.revenue') || 0,
				},
			},
		}),
	}));
};
