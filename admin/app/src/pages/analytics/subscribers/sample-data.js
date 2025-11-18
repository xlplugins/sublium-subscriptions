import { __ } from '@wordpress/i18n';
import {
	generateChartData,
	generateMetricsFromTemplate,
} from '../sample-data-generator';

export function generateSampleMetrics() {
	const template = [
		{
			key: 'active_subscribers',
			title: __('Active Subscribers', 'sublium-subscriptions-for-woocommerce'),
			icon: 'open',
			tooltip: __('Total active subscribers.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'new_subscribers',
			title: __('New Subscribers', 'sublium-subscriptions-for-woocommerce'),
			icon: 'contact',
			tooltip: __('Total subscribers who started new subscriptions.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'churned_subscribers',
			title: __('Churned Subscribers', 'sublium-subscriptions-for-woocommerce'),
			icon: 'open',
			tooltip: __('Subscribers who canceled, failed payments, or paused their subscriptions.', 'sublium-subscriptions-for-woocommerce'),
		},
	];

	return generateMetricsFromTemplate(template);
}

export function getSampleChartData() {
	return generateChartData([
		'active_subscribers',
		'new_subscribers',
		'reactivated_subscribers',
		'resumed_subscribers',
		'paused_subscribers',
		'churned_subscribers',
		'expired_subscribers',
	]);
}

export function getSampleTableData(days = 30) {
	// Helper function to generate random count between min and max
	const generateCount = (min = 1, max = 60) =>
		Math.floor(Math.random() * (max - min + 1) + min);

	// Helper function to generate random amount with two decimals
	const generateAmount = (min = 20, max = 700) =>
		Number((Math.random() * (max - min) + min).toFixed(2));

	// Helper function to format date
	const formatDate = (date) => {
		const year = date.getFullYear();
		const month = String(date.getMonth() + 1).padStart(2, '0');
		const day = String(date.getDate()).padStart(2, '0');
		return `${year}-${month}-${day} 00:00:00`;
	};

	// Helper function to generate category data
	const generateCategoryData = (countRange = {}, amountRange = {}) => {
		const { min: minCount = 1, max: maxCount = 60 } = countRange;
		// const { min: minAmount = 20, max: maxAmount = 700 } = amountRange;

		return generateCount(minCount, maxCount);
	};

	const tableData = [];
	const currentDate = new Date();

	// Generate data for specified number of days
	for (let i = days - 1; i >= 0; i--) {
		const date = new Date(currentDate);
		date.setDate(currentDate.getDate() - i);

		// Calculate net change as a random value between -500 and 500
		const netChange = Number((Math.random() * 1000 - 500).toFixed(2));

		tableData.push({
			date: formatDate(date),
			trials: generateCategoryData(
				{ min: 10, max: 55 },
				{ min: 20, max: 100 }
			),
			new_orders: generateCategoryData(
				{ min: 4, max: 60 },
				{ min: 150, max: 550 }
			),
			renewals: generateCategoryData(
				{ min: 5, max: 60 },
				{ min: 20, max: 100 }
			),
			upgrades: generateCategoryData(
				{ min: 9, max: 60 },
				{ min: 100, max: 700 }
			),
			recovered: generateCategoryData(
				{ min: 25, max: 60 },
				{ min: 150, max: 550 }
			),
			resubscribed: generateCategoryData(
				{ min: 9, max: 55 },
				{ min: 35, max: 95 }
			),
			cancellations: generateCategoryData(
				{ min: 2, max: 55 },
				{ min: 100, max: 600 }
			),
			payment_failure: generateCategoryData(
				{ min: 25, max: 60 },
				{ min: 20, max: 100 }
			),
			net_change: netChange,
		});
	}

	return tableData;
}
