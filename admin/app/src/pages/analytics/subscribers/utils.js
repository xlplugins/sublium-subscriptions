/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { generateChartDataWithTooltips } from 'SUBLIUM/components/chart/d3chart/utils/tooltip-generator';

/**
 * Metric configuration for subscribers analytics chart tooltips
 */
const BASIC_METRICS = [
	{ label: __('Active', 'sublium-subscriptions-for-woocommerce'), path: 'active_subscribers', isCurrency: false, higherIsBetter: true },
];

const SECONDARY_METRICS = [
	{ label: __('New', 'sublium-subscriptions-for-woocommerce'), path: 'new_subscribers', isCurrency: false, higherIsBetter: true },
	{ label: __('Reactivated', 'sublium-subscriptions-for-woocommerce'), path: 'reactivated_subscribers', isCurrency: false, higherIsBetter: true },
	{ label: __('Resumed', 'sublium-subscriptions-for-woocommerce'), path: 'resumed_subscribers', isCurrency: false, higherIsBetter: true },
	{ label: __('Paused', 'sublium-subscriptions-for-woocommerce'), path: 'paused_subscribers', isCurrency: false, higherIsBetter: false },
	{ label: __('Churned', 'sublium-subscriptions-for-woocommerce'), path: 'churned_subscribers', isCurrency: false, higherIsBetter: false },
	{ label: __('Expired', 'sublium-subscriptions-for-woocommerce'), path: 'expired_subscribers', isCurrency: false, higherIsBetter: false },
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
		primaryKey: 'active_subscribers',
		primaryLabel: __('Active', 'sublium-subscriptions-for-woocommerce'),
		primaryPath: 'subtotals.active_subscribers',
		basicMetrics: BASIC_METRICS,
		secondaryMetrics: SECONDARY_METRICS,
		countRevenueMetrics: [],
		datePath: 'start_date',
		compareDatePath: 'compare.start_date',
	});
};
