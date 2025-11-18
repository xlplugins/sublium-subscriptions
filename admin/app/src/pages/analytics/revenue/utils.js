/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { generateChartDataWithTooltips } from 'SUBLIUM/components/chart/d3chart/utils/tooltip-generator';

/**
 * Metric configuration for revenue analytics chart tooltips
 */
const BASIC_METRICS = [
	{ label: __('Active', 'sublium-subscriptions-for-woocommerce'), path: 'active_count', isCurrency: false, higherIsBetter: true },
	{ label: __('Active MRR', 'sublium-subscriptions-for-woocommerce'), path: 'active_revenue', isCurrency: true, higherIsBetter: true },
];

const COUNT_REVENUE_METRICS = [
	{ label: __('New Subscription', 'sublium-subscriptions-for-woocommerce'), countPath: 'new_count', revenuePath: 'new_revenue', higherIsBetter: true },
	{ label: __('Renewed', 'sublium-subscriptions-for-woocommerce'), countPath: 'renewal_count', revenuePath: 'renewal_revenue', higherIsBetter: true },
	{ label: __('Cancelled', 'sublium-subscriptions-for-woocommerce'), countPath: 'cancelled_count', revenuePath: 'cancelled_mrr', higherIsBetter: false },
	{ label: __('Failed', 'sublium-subscriptions-for-woocommerce'), countPath: 'unpaid_count', revenuePath: 'unpaid_mrr', higherIsBetter: false },
	{ label: __('Paused', 'sublium-subscriptions-for-woocommerce'), countPath: 'paused_count', revenuePath: 'paused_mrr', higherIsBetter: false },
];

/**
 * Transform raw API data into chart data format with tooltips
 * Uses the reusable tooltip generator for consistent tooltip rendering
 * 
 * @param {Array} data - Raw data from API
 * @returns {Array} Transformed chart data
 */
export const getChartData = (data) => {
	return generateChartDataWithTooltips(data, {
		primaryKey: 'active_count',
		primaryLabel: __('Active', 'sublium-subscriptions-for-woocommerce'),
		primaryPath: 'subtotals.active_count',
		basicMetrics: BASIC_METRICS,
		countRevenueMetrics: COUNT_REVENUE_METRICS,
		datePath: 'start_date',
		compareDatePath: 'compare.start_date',
	});
};
