import { __ } from '@wordpress/i18n';
import {
	generateChartData,
	generateMetricsFromTemplate,
} from '../sample-data-generator';

export function getArrSampleMetrics() {
	const template = [
		{
			key: 'current',
			title: __('Current', 'sublium-subscriptions-for-woocommerce'),
			icon: 'timeline',
			isCurrency: true,
		},
		{
			key: 'one_month_ago',
			title: __('1 Month Ago', 'sublium-subscriptions-for-woocommerce'),
			icon: 'timeline',
			isCurrency: true,
		},
		{
			key: 'three_months_ago',
			title: __('3 Months Ago', 'sublium-subscriptions-for-woocommerce'),
			icon: 'timeline',
			isCurrency: true,
		},
		{
			key: 'six_months_ago',
			title: __('6 Months Ago', 'sublium-subscriptions-for-woocommerce'),
			icon: 'timeline',
			isCurrency: true,
		},
		{
			key: 'twelve_months_ago',
			title: __('12 Months Ago', 'sublium-subscriptions-for-woocommerce'),
			icon: 'timeline',
			isCurrency: true,
		},
		{
			key: 'twenty_four_months_ago',
			title: __('24 Months Ago', 'sublium-subscriptions-for-woocommerce'),
			icon: 'timeline',
			isCurrency: true,
		},
	];

	return generateMetricsFromTemplate(template);
}

export function getSampleChartData() {
	return generateChartData(['revenue']);
}

export function getSampleTableStats(days = 30) {
	// Helper function to generate random count within a range
	const generateCount = (min = 1, max = 60) =>
		Math.floor(Math.random() * (max - min + 1) + min);

	// Helper function to generate random amount with two decimals
	const generateAmount = (min = 10, max = 700) =>
		Number((Math.random() * (max - min) + min).toFixed(2));

	// Helper function to format date
	const formatDate = (date) => {
		const year = date.getFullYear();
		const month = String(date.getMonth() + 1).padStart(2, '0');
		const day = String(date.getDate()).padStart(2, '0');
		return `${year}-${month}-${day} 00:00:00`;
	};

	// Helper function to generate category data with specific ranges
	const generateCategoryData = ({
		minCount,
		maxCount,
		minAmount,
		maxAmount,
	}) => ({
		count: generateCount(minCount, maxCount),
		amount: generateAmount(minAmount, maxAmount),
	});

	// Category configurations based on the provided data patterns
	const categoryConfigs = {
		trials: {
			minCount: 7,
			maxCount: 55,
			minAmount: 12,
			maxAmount: 95,
		},
		new_orders: {
			minCount: 5,
			maxCount: 54,
			minAmount: 115,
			maxAmount: 570,
		},
		renewals: {
			minCount: 3,
			maxCount: 58,
			minAmount: 20,
			maxAmount: 95,
		},
		upgrades: {
			minCount: 5,
			maxCount: 58,
			minAmount: 120,
			maxAmount: 682,
		},
		recovered: {
			minCount: 4,
			maxCount: 38,
			minAmount: 133,
			maxAmount: 582,
		},
		resubscribed: {
			minCount: 7,
			maxCount: 55,
			minAmount: 19,
			maxAmount: 96,
		},
		cancellations: {
			minCount: 12,
			maxCount: 60,
			minAmount: 224,
			maxAmount: 548,
		},
		payment_failure: {
			minCount: 2,
			maxCount: 57,
			minAmount: 15,
			maxAmount: 78,
		},
	};

	const tableData = [];
	const currentDate = new Date();

	// Generate data for specified number of days
	for (let i = days - 1; i >= 0; i--) {
		const date = new Date(currentDate);
		date.setDate(currentDate.getDate() - i);

		// Calculate net change between -500 and 500
		const netChange = Number((Math.random() * 1000 - 500).toFixed(2));

		const dayData = {
			date: formatDate(date),
			trials: generateCategoryData(categoryConfigs.trials),
			new_orders: generateCategoryData(categoryConfigs.new_orders),
			renewals: generateCategoryData(categoryConfigs.renewals),
			upgrades: generateCategoryData(categoryConfigs.upgrades),
			recovered: generateCategoryData(categoryConfigs.recovered),
			resubscribed: generateCategoryData(categoryConfigs.resubscribed),
			cancellations: generateCategoryData(categoryConfigs.cancellations),
			payment_failure: generateCategoryData(
				categoryConfigs.payment_failure
			),
			net_change: netChange,
		};

		tableData.push(dayData);
	}

	return tableData;
}
