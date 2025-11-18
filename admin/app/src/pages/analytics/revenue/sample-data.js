import { __ } from '@wordpress/i18n';
import {
	generateChartData,
	generateMetricsFromTemplate,
} from '../sample-data-generator';

export function generateSampleMetrics() {
	const template = [
		{
			key: 'active_subscriptions',
			title: __('Active Subscriptions', 'sublium-subscriptions-for-woocommerce'),
			icon: 'open',
			tooltip: __('Total active subscriptions.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'total_revenue',
			title: __('Total Revenue', 'sublium-subscriptions-for-woocommerce'),
			icon: 'revenue-recovered',
			isCurrency: true,
			tooltip: __('Total revenue from new orders, renewals, and upgrades.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'active_subscriptions_mrr',
			title: __('Active MRR', 'sublium-subscriptions-for-woocommerce'),
			icon: 'growth',
			isCurrency: true,
			tooltip: __('Total monthly recurring revenue from active subscriptions.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'new_subscriptions_count',
			title: __('New Subscriptions', 'sublium-subscriptions-for-woocommerce'),
			icon: 'add-circle',
			tooltip: __('Total number of new subscriptions.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'new_subscriptions_revenue',
			title: __('New Subscriptions Revenue', 'sublium-subscriptions-for-woocommerce'),
			icon: 'add-circle',
			isCurrency: true,
			tooltip: __('Total revenue from new orders.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'renewal_subscriptions',
			title: __('Renewals', 'sublium-subscriptions-for-woocommerce'),
			icon: 'product-add',
			tooltip: __('Total number of renewal orders.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'renewal_revenue',
			title: __('Renewal Revenue', 'sublium-subscriptions-for-woocommerce'),
			icon: 'order-revenue',
			isCurrency: true,
			tooltip: __('Total revenue from renewed subscriptions.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'churn_subscriptions',
			title: __('Churn', 'sublium-subscriptions-for-woocommerce'),
			icon: 'product-add',
			deltaReverse: true,
			tooltip: __('Total number of subscriptions that are pending cancel, canceled, unpaid, or paused.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'churn_mrr',
			title: __('Churn MRR', 'sublium-subscriptions-for-woocommerce'),
			icon: 'order-revenue',
			isCurrency: true,
			deltaReverse: true,
			tooltip: __('Total monthly recurring revenue from subscriptions that are pending cancel, canceled, unpaid, or paused.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'zero_day_churn_subscriptions',
			title: __('Zero Day Churn', 'sublium-subscriptions-for-woocommerce'),
			icon: 'timeline',
			deltaReverse: true,
			tooltip: __('Total subscriptions that changed to pending cancel, canceled, unpaid, or paused status within 24 hours.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'zero_day_churn_mrr',
			title: __('Zero Day Churn MRR', 'sublium-subscriptions-for-woocommerce'),
			icon: 'timeline',
			isCurrency: true,
			deltaReverse: true,
			tooltip: __('Total monthly recurring revenue from subscriptions that changed to pending cancel, canceled, unpaid, or paused status within 24 hours.', 'sublium-subscriptions-for-woocommerce'),
		},
	];

	return generateMetricsFromTemplate(template);
}

export function getSampleChartData() {
	return generateChartData([
		'active_count',
		'active_revenue',
		'new_count',
		'new_revenue',
		'renewal_count',
		'renewal_revenue',
		'cancelled_count',
		'cancelled_mrr',
		'unpaid_count',
		'unpaid_mrr',
		'paused_count',
		'paused_mrr',
	]);
}

export function getSampleTableData(days = 10) {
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
		const { min: minAmount = 20, max: maxAmount = 700 } = amountRange;

		return {
			count: generateCount(minCount, maxCount),
			amount: generateAmount(minAmount, maxAmount),
		};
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
