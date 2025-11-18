import { __ } from '@wordpress/i18n';
import {
	generateChartData,
	generateMetricsFromTemplate,
} from '../sample-data-generator';

export function getSampleMetrics() {
	const template = [
		{
			key: 'upcoming_orders',
			title: __('Upcoming Orders', 'sublium-subscriptions-for-woocommerce'),
			icon: 'product',
			tooltip: __('Upcoming orders to be fulfilled in the upcoming period.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'upcoming_revenue',
			title: __('Upcoming Revenue', 'sublium-subscriptions-for-woocommerce'),
			icon: 'revenue',
			isCurrency: true,
			tooltip: __('Revenue from upcoming orders.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'undergoing_dunning',
			title: __('Undergoing Payment Recovery', 'sublium-subscriptions-for-woocommerce'),
			icon: 'open',
			tooltip: __('Subscriptions are currently under payment recovery.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'potential_dunning_revenue',
			title: __('Potential Payment Recovery Revenue', 'sublium-subscriptions-for-woocommerce'),
			icon: 'check-circle',
			isCurrency: true,
			tooltip: __('Potential revenue that can still be recovered.', 'sublium-subscriptions-for-woocommerce'),
		},
	];

	return generateMetricsFromTemplate(template);
}

export function getSampleChartData() {
	return generateChartData(['upcoming_revenue', 'potential_dunning_revenue']);
}

export function getSampleTableStats(days = 30) {
	// Helper function to generate random number within range
	const generateNumber = (min, max) =>
		Math.floor(Math.random() * (max - min + 1) + min);

	// Helper function to format date
	const formatDate = (date) => {
		const year = date.getFullYear();
		const month = String(date.getMonth() + 1).padStart(2, '0');
		const day = String(date.getDate()).padStart(2, '0');
		return `${year}-${month}-${day} 00:00:00`;
	};

	// Configuration for value ranges based on the provided data
	const ranges = {
		orders: {
			min: 5,
			max: 45,
		},
		revenue: {
			min: 8,
			max: 55,
		},
		dunning: {
			min: 1,
			max: 55,
		},
		dunning_revenue: {
			min: 8,
			max: 58,
		},
	};

	const statsData = [];
	const currentDate = new Date();

	// Generate data for specified number of days
	for (let i = days - 1; i >= 0; i--) {
		const date = new Date(currentDate);
		date.setDate(currentDate.getDate() - i);

		statsData.push({
			date: formatDate(date),
			orders: generateNumber(ranges.orders.min, ranges.orders.max),
			revenue: generateNumber(ranges.revenue.min, ranges.revenue.max),
			dunning: generateNumber(ranges.dunning.min, ranges.dunning.max),
			dunning_revenue: generateNumber(
				ranges.dunning_revenue.min,
				ranges.dunning_revenue.max
			),
		});
	}

	return statsData;
}