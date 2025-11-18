/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { generateChartDataWithTooltips } from 'SUBLIUM/components/chart/d3chart/utils/tooltip-generator';

/**
 * Metric configuration for churn analytics chart tooltips
 * Note: All churn metrics are "lower is better" (fewer lost subscriptions is good)
 */
const BASIC_METRICS = [
	{ label: __('Subscription Lost', 'sublium-subscriptions-for-woocommerce'), path: 'lost_count', isCurrency: false, higherIsBetter: false },
];

const COUNT_REVENUE_METRICS = [
	{ label: __('Cancelled', 'sublium-subscriptions-for-woocommerce'), countPath: 'cancelled_count', revenuePath: 'cancelled_revenue', higherIsBetter: false },
	{ label: __('Failed', 'sublium-subscriptions-for-woocommerce'), countPath: 'failed_count', revenuePath: 'failed_revenue', higherIsBetter: false },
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
		primaryKey: 'lost_count',
		primaryLabel: __('Subscription Lost', 'sublium-subscriptions-for-woocommerce'),
		primaryPath: 'subtotals.lost_count',
		basicMetrics: BASIC_METRICS,
		countRevenueMetrics: COUNT_REVENUE_METRICS,
		datePath: 'start_date',
		compareDatePath: 'compare.start_date',
	});
};
