/**
 * External dependencies
 */
import { get, isEmpty } from 'lodash';
import { renderToString } from '@wordpress/element';
import classNames from 'classnames';

/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { currencyFactory, getFormattedDate } from 'SUBLIUM/utils';

/**
 * Helper function to get comparison class for CURRENT value based on comparison with previous
 * Now applies the color to the current value (not the previous value)
 * 
 * @param {number} compareValue - Value from comparison period (previous)
 * @param {number} currentValue - Current period value
 * @param {boolean} higherIsBetter - Whether higher values are better
 * @returns {string} CSS class name for the CURRENT value
 */
const getComparisonClass = (compareValue, currentValue, higherIsBetter = true) => {
	const compare = parseFloat(compareValue) || 0;
	const current = parseFloat(currentValue) || 0;

    if (compare === current) return 'fk-text-light';
	
	// Since we're coloring the CURRENT value, logic is:
	// - If current > previous and higher is better → green (improved)
	// - If current < previous and higher is better → red (declined)
	// - If current < previous and lower is better → green (improved)
	// - If current > previous and lower is better → red (declined)
	return higherIsBetter
		? current > compare ? 'fk-text-green' : 'fk-text-danger'
		: current < compare ? 'fk-text-green' : 'fk-text-danger';
};

/**
 * Format value based on type
 * @param {number|string} value - Value to format
 * @param {boolean} isCurrency - Whether to format as currency
 * @returns {string|number} Formatted value
 */
const formatValue = (value, isCurrency = false) => 
	isCurrency ? currencyFactory.formatAmount(value || 0) : (value || 0);

/**
 * Renders a simple metric row for tooltip
 */
const MetricRow = ({ label, value }) => (
	<span className="fk-flex fk-space-between fk-g8 fk-w-full">
		<span>{label}</span>
		<span>{value}</span>
	</span>
);

/**
 * Renders a comparison metric row (simple value)
 */
const ComparisonMetricRow = ({ label, item, currentPath, comparePath, higherIsBetter, isCurrency }) => {
	const currentValue = get(item, currentPath) || 0;
	const compareValue = get(item, comparePath) || 0;
	return (
		<span className="fk-flex fk-space-between fk-g8 fk-w-full">
			<span>{label}</span>
			<span className="fk-text-right">
				<span className={classNames('fk-font-medium', getComparisonClass(compareValue, currentValue, higherIsBetter))}>
					{formatValue(currentValue, isCurrency)}
				</span>
				<br />
				<span className="fk-text-light fk-text-7">
					{__('Prev: ', 'sublium-subscriptions-for-woocommerce')}
					{formatValue(compareValue, isCurrency)}
				</span>
			</span>
		</span>
	);
};

/**
 * Renders a comparison metric row with count and revenue/MRR
 */
const ComparisonCountRevenueRow = ({ label, item, countPath, revenuePath, higherIsBetter }) => {
	const currentCount = get(item, `subtotals.${countPath}`) || 0;
	const compareCount = get(item, `compare.subtotals.${countPath}`) || 0;
	const currentRevenue = get(item, `subtotals.${revenuePath}`) || 0;
	const compareRevenue = get(item, `compare.subtotals.${revenuePath}`) || 0;

	return (
		<span className="fk-flex fk-space-between fk-g8 fk-w-full">
			<span>{label}</span>
			<span className="fk-text-right">
				<span className={classNames('fk-font-medium', getComparisonClass(compareCount, currentCount, higherIsBetter))}>
					{currentCount}({formatValue(currentRevenue, true)})
				</span>
				<br />
				<span className="fk-text-light fk-text-7">
					{__('Prev: ', 'sublium-subscriptions-for-woocommerce')}
					{compareCount}({formatValue(compareRevenue, true)})
				</span>
			</span>
		</span>
	);
};

/**
 * Renders the basic tooltip content without comparison
 * @param {Object} item - Data item
 * @param {Array} basicMetrics - Array of basic metric configurations (top section with border)
 * @param {Array} countRevenueMetrics - Array of count/revenue metric configurations
 * @param {Array} secondaryMetrics - Array of secondary simple metric configurations (bottom section)
 * @returns {JSX.Element} Tooltip body
 */
const renderBasicTooltip = (item, basicMetrics = [], countRevenueMetrics = [], secondaryMetrics = []) => (
	<div className="fk-chart-tooltip-body">
		{basicMetrics.length > 0 && (
			<span className="fk-flex fk-column fk-g8 fk-align-start fk-text-7 fk-pb-8 fk-border-bottom-1">
				{basicMetrics.map(({ label, path, isCurrency }) => (
					<MetricRow
						key={path}
						label={label}
						value={formatValue(get(item, `subtotals.${path}`), isCurrency)}
					/>
				))}
			</span>
		)}
		{(countRevenueMetrics.length > 0 || secondaryMetrics.length > 0) && (
			<span className="fk-flex fk-column fk-g8 fk-align-start fk-text-7 fk-pt-8">
				{secondaryMetrics.map(({ label, path, isCurrency }) => (
					<MetricRow
						key={path}
						label={label}
						value={formatValue(get(item, `subtotals.${path}`), isCurrency)}
					/>
				))}
				{countRevenueMetrics.map(({ label, countPath, revenuePath }) => {
					const count = get(item, `subtotals.${countPath}`) || 0;
					const revenue = get(item, `subtotals.${revenuePath}`) || 0;
					return (
						<MetricRow
							key={countPath}
							label={label}
							value={`${count}(${formatValue(revenue, true)})`}
						/>
					);
				})}
			</span>
		)}
	</div>
);

/**
 * Renders the comparison tooltip content
 * @param {Object} item - Data item
 * @param {Array} basicMetrics - Array of basic metric configurations (top section with border)
 * @param {Array} countRevenueMetrics - Array of count/revenue metric configurations
 * @param {Array} secondaryMetrics - Array of secondary simple metric configurations (bottom section)
 * @returns {JSX.Element} Tooltip body
 */
const renderComparisonTooltip = (item, basicMetrics = [], countRevenueMetrics = [], secondaryMetrics = []) => (
	<div className="fk-chart-tooltip-body">
		{basicMetrics.length > 0 && (
			<span className="fk-flex fk-column fk-g8 fk-align-start fk-text-7 fk-pb-8 fk-border-bottom-1">
				{basicMetrics.map(({ label, path, isCurrency, higherIsBetter = true }) => (
					<ComparisonMetricRow
						key={path}
						label={label}
						item={item}
						currentPath={`subtotals.${path}`}
						comparePath={`compare.subtotals.${path}`}
						higherIsBetter={higherIsBetter}
						isCurrency={isCurrency}
					/>
				))}
			</span>
		)}
		{(countRevenueMetrics.length > 0 || secondaryMetrics.length > 0) && (
			<span className="fk-flex fk-column fk-g8 fk-align-start fk-text-7 fk-pt-8">
				{secondaryMetrics.map(({ label, path, isCurrency, higherIsBetter = true }) => (
					<ComparisonMetricRow
						key={path}
						label={label}
						item={item}
						currentPath={`subtotals.${path}`}
						comparePath={`compare.subtotals.${path}`}
						higherIsBetter={higherIsBetter}
						isCurrency={isCurrency}
					/>
				))}
				{countRevenueMetrics.map(({ label, countPath, revenuePath, higherIsBetter }) => (
					<ComparisonCountRevenueRow
						key={countPath}
						label={label}
						item={item}
						countPath={countPath}
						revenuePath={revenuePath}
						higherIsBetter={higherIsBetter}
					/>
				))}
			</span>
		)}
	</div>
);

/**
 * Generate chart data with tooltips based on configuration
 * 
 * @param {Array} data - Raw data from API
 * @param {Object} config - Configuration object
 * @param {string} config.primaryKey - Primary key for chart data (e.g., 'active_count')
 * @param {string} config.primaryLabel - Label for primary key
 * @param {string} config.primaryPath - Path to primary value in subtotals
 * @param {Array} config.basicMetrics - Array of basic metric configurations (top section with border)
 *   Each object: { label: string, path: string, isCurrency: boolean, higherIsBetter?: boolean }
 * @param {Array} config.secondaryMetrics - Array of secondary simple metric configurations (bottom section)
 *   Each object: { label: string, path: string, isCurrency: boolean, higherIsBetter?: boolean }
 * @param {Array} config.countRevenueMetrics - Array of count/revenue metric configurations
 *   Each object: { label: string, countPath: string, revenuePath: string, higherIsBetter: boolean }
 * @param {string} config.datePath - Path to date field (default: 'start_date')
 * @param {string} config.compareDatePath - Path to compare date field (default: 'compare.start_date')
 * 
 * @returns {Array} Transformed chart data with tooltips
 * 
 * @example
 * const chartData = generateChartDataWithTooltips(apiData, {
 *   primaryKey: 'active_count',
 *   primaryLabel: __('Active', 'sublium-subscriptions-for-woocommerce'),
 *   primaryPath: 'subtotals.active_count',
 *   basicMetrics: [
 *     { label: __('Active', 'sublium-subscriptions-for-woocommerce'), path: 'active_count', isCurrency: false }
 *   ],
 *   secondaryMetrics: [
 *     { label: __('New', 'sublium-subscriptions-for-woocommerce'), path: 'new_count', isCurrency: false, higherIsBetter: true }
 *   ],
 *   countRevenueMetrics: [
 *     { label: __('Cancelled', 'sublium-subscriptions-for-woocommerce'), countPath: 'cancelled_count', revenuePath: 'cancelled_mrr', higherIsBetter: false }
 *   ]
 * });
 */
export const generateChartDataWithTooltips = (data, config) => {
	const {
		primaryKey,
		primaryLabel,
		primaryPath,
		basicMetrics = [],
		secondaryMetrics = [],
		countRevenueMetrics = [],
		datePath = 'start_date',
		compareDatePath = 'compare.start_date',
	} = config;

	return data.map((item) => {
		const hasCompare = !isEmpty(item.compare);

		return {
			date: get(item, datePath),
			[primaryKey]: {
				label: primaryLabel,
				value: get(item, primaryPath) || 0,
				html: renderToString(
					<div class="fk-chart-tooltip-wrap fk-chart-tooltip-generated">
						{renderBasicTooltip(item, basicMetrics, countRevenueMetrics, secondaryMetrics)}
						<div class="fk-chart-tooltip-footer">
							<div></div>
							<div>{getFormattedDate(get(item, datePath))}</div>
						</div>
					</div>
				),
			},
			...(hasCompare && {
				compare: {
					date: get(item, compareDatePath),
					[primaryKey]: {
						label: primaryLabel,
						value: get(item, `compare.${primaryPath.replace('subtotals.', 'subtotals.')}`) || 0,
						html: renderToString(
							<div class="fk-chart-tooltip-wrap fk-chart-tooltip-generated">
								{renderComparisonTooltip(item, basicMetrics, countRevenueMetrics, secondaryMetrics)}
								<div class="fk-chart-tooltip-footer">
									<div></div>
									<div>
										{getFormattedDate(get(item, datePath))}{' '}
										{__('vs', 'sublium-subscriptions-for-woocommerce')}{' '}
										{getFormattedDate(get(item, compareDatePath))}
									</div>
								</div>
							</div>
						),
					},
				},
			}),
		};
	});
};

export default generateChartDataWithTooltips;

