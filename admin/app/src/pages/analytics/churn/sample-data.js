import { __ } from '@wordpress/i18n';
import {
	generateChartData,
	generateMetricsFromTemplate,
} from '../sample-data-generator';

export function generateSampleMetrics() {
	const template = [
		{
			key: 'subscription_lost',
			title: __('Subscription Lost', 'sublium-subscriptions-for-woocommerce'),
			icon: 'add-circle',
			deltaReverse: true,
			tooltip: __('Subscriptions that are canceled, failed, or paused.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'lost_mrr',
			title: __('Lost MRR', 'sublium-subscriptions-for-woocommerce'),
			icon: 'add-circle',
			isCurrency: true,
			deltaReverse: true,
			tooltip: __('Monthly recurring revenue from lost subscriptions.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'subscriptions_cancelled',
			title: __('Subscriptions Cancelled', 'sublium-subscriptions-for-woocommerce'),
			icon: 'add-circle',
			deltaReverse: true,
			tooltip: __('Subscriptions canceled by the user.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'cancelled_mrr',
			title: __('Subscriptions Cancelled MRR', 'sublium-subscriptions-for-woocommerce'),
			icon: 'add-circle',
			isCurrency: true,
			deltaReverse: true,
			tooltip: __('Monthly recurring revenue from canceled subscriptions.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'unpaid_subscriptions',
			title: __('Subscriptions Failed', 'sublium-subscriptions-for-woocommerce'),
			icon: 'add-circle',
			deltaReverse: true,
			tooltip: __('Subscriptions that failed to renew due to payment issues.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'unpaid_mrr',
			title: __('Subscriptions Failed MRR', 'sublium-subscriptions-for-woocommerce'),
			icon: 'add-circle',
			isCurrency: true,
			deltaReverse: true,
			tooltip: __('Monthly recurring revenue from failed subscriptions.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'paused_subscriptions',
			title: __('Subscriptions Paused', 'sublium-subscriptions-for-woocommerce'),
			icon: 'add-circle',
			deltaReverse: true,
			tooltip: __('Subscriptions paused by the user.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'paused_mrr',
			title: __('Subscriptions Paused MRR', 'sublium-subscriptions-for-woocommerce'),
			icon: 'add-circle',
			isCurrency: true,
			deltaReverse: true,
			tooltip: __('Monthly recurring revenue from paused subscriptions.', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'zero_day_churn',
			title: __('Zero Day Churn', 'sublium-subscriptions-for-woocommerce'),
			icon: 'add-circle',
			deltaReverse: true,
			tooltip: __('Subcriptions which are cancelled, failed or paused within 24 hours of being created', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'zero_day_churn_mrr',
			title: __('Zero Day Churn MRR', 'sublium-subscriptions-for-woocommerce'),
			icon: 'add-circle',
			isCurrency: true,
			deltaReverse: true,
			tooltip: __('Monthly recurring revenue lost due to zero-day churn.', 'sublium-subscriptions-for-woocommerce'),
		},
	];

	return generateMetricsFromTemplate(template);
}

export function getSampleChartData() {
	return generateChartData([
		'lost_count',
		'lost_revenue',
		'cancelled_count',
		'cancelled_revenue',
		'failed_count',
		'failed_revenue',
		'paused_count',
		'paused_mrr',
	]);
}

export function getTableStats(months = 12) {
	// Helper function to generate random number within range
	const generateNumber = (min, max) =>
		Math.floor(Math.random() * (max - min + 1) + min);

	// Helper function to format month and year
	const formatDate = (date) => {
		const months = [
			'January',
			'February',
			'March',
			'April',
			'May',
			'June',
			'July',
			'August',
			'September',
			'October',
			'November',
			'December',
		];
		const month = months[date.getMonth()];
		const year = date.getFullYear();
		return `${month} ${year}`;
	};

	// Generate retention number between 50-100
	const generateRetention = () => generateNumber(50, 100);

	// Generate subscription number between 2000-45000
	const generateSubscription = () => generateNumber(2000, 45000);

	const cohortData = [];
	const currentDate = new Date();

	// Generate data for specified number of months
	for (let i = months - 1; i >= 0; i--) {
		const date = new Date(currentDate);
		date.setMonth(currentDate.getMonth() - i);

		// Create monthly data object
		const monthData = {
			// Generate retention numbers for months 0-12
			...Array.from({ length: 13 }, (_, index) => ({
				[index]: generateRetention(),
			})).reduce((acc, curr) => ({ ...acc, ...curr }), {}),
			date: formatDate(date),
			subscription: generateSubscription(),
		};

		cohortData.push(monthData);
	}

	return cohortData;
}
