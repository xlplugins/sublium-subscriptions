/* eslint-disable no-nested-ternary */
import classNames from 'classnames';
import Gridicon from 'gridicons';
import { formatDefaultLocale as d3FormatDefaultLocale } from 'd3-format';
import { interpolateViridis as d3InterpolateViridis } from 'd3-scale-chromatic';
import memoize from 'memoize-one';
import { isEqual, without, isEmpty, partial, noop } from 'lodash';

import { getIdsFromQuery, updateQueryString } from '../../packages/navigation';
import ChartPlaceholder from './placeholder';
import { Section } from '../section';
import { D3Chart, D3Legend } from './d3chart';
import { getUniqueKeys } from './d3chart/utils/index';
import { selectionLimit } from './constants';
import { getColorScheme } from 'SUBLIUM/utils';

import './style.scss';
import { useState, useEffect, useRef, Fragment } from '@wordpress/element';
import Select from '../select';
import Button from '../button';
import { __ } from '@wordpress/i18n';
import withDefaultProps from '../with-default-props';
import ToolTip from '../tool-tip';

function getD3CurrencyFormat(symbol, position) {
	switch (position) {
		case 'left_space':
			return [symbol + ' ', ''];
		case 'right':
			return ['', symbol];
		case 'right_space':
			return ['', ' ' + symbol];
		case 'left':
		default:
			return [symbol, ''];
	}
}

const Chart = (props) => {
	const chartBodyRef = useRef(null);
	const [focusedKeys, setFocusedKeys] = useState([]);
	const [visibleKeys, setVisibleKeys] = useState([]);
	const [previouskeys, setPrevDataKeys] = useState([]);
	const [width, setWidth] = useState(0);

	const {
		data,
		filterParam,
		mode,
		query,
		chartType,
		currency,
		legendTotals,
		onChartChange = noop,
		updateQuery = true,
		isViewportLarge,
		customColors,
	} = props;

	const handleTypeToggle = (chartType) => {
		if (props.chartType !== chartType) {
			const { path, query } = props;
			if (updateQuery) {
				updateQueryString({ chartType }, path, query);
			}
			onChartChange(chartType);
		}
	};

	const handleLegendToggle = (event) => {
		const { interactiveLegend } = props;
		if (!interactiveLegend) {
			return;
		}
		const key = event.currentTarget.dataset.key;

		if (visibleKeys.includes(key)) {
			setFocusedKeys(without(focusedKeys, key));
			setVisibleKeys(without(visibleKeys, key));
		} else {
			setFocusedKeys([...focusedKeys, key]);
			setVisibleKeys([...visibleKeys, key]);
		}
	};

	const handleLegendHover = (event) => {
		if (event.type === 'mouseleave' || event.type === 'blur') {
			setFocusedKeys([]);
		} else if (event.type === 'mouseenter' || event.type === 'focus') {
			const key = event.currentTarget.id.split('__').pop();
			setFocusedKeys([key]);
		}
	};

	const updateDimensions = () => {
		setWidth(props.width ? props.width : chartBodyRef.current.offsetWidth);
	};

	// Common color function that uses custom colors if provided
	const getChartColor = (index) => {
		return getColorScheme(index, customColors);
	};

	const getVisibleData = memoize((data, orderedKeys) => {
		const visibleKeys = orderedKeys.filter((d) => d.visible);
		return !isEmpty(visibleKeys)
			? data.map((d) => {
					const newRow = { date: d.date };
					visibleKeys.forEach((row) => {
						newRow[row.key] = d[row.key];
					});
					return newRow;
				})
			: [];
	});

	const getOrderedKeys = memoize(
		(focusedKeys, visibleKeys, selectedIds = []) => {
			if (!data || data.length === 0) {
				return [];
			}

			const uniqueKeys = data.reduce((accum, curr) => {
				Object.entries(curr).forEach(([key, value]) => {
					if (key !== 'date' && !accum[key]) {
						accum[key] = value.label;
					}
				});
				return accum;
			}, {});

			const updatedKeys = Object.entries(uniqueKeys).map(
				([key, label]) => {
					return {
						focus:
							focusedKeys.length === 0 ||
							focusedKeys.includes(key),
						key,
						label,
						total:
							legendTotals &&
							typeof legendTotals[key] !== 'undefined'
								? legendTotals[key]
								: 'conversion_rate' !== key
									? data.reduce((a, c) => a + c[key].value, 0)
									: 0 !==
										  data.reduce(
												(a, c) =>
													a + c.conversion.value,
												0
										  )
										? (data.reduce(
												(a, c) =>
													a + c.conversion.value,
												0
											) /
												data.reduce(
													(a, c) => a + c.view.value,
													0
												)) *
											100
										: 0,
						visible: visibleKeys.includes(key),
					};
				}
			);

			if (mode === 'item-comparison') {
				return updatedKeys
					.sort((a, b) => b.total - a.total)
					.filter(
						(key) =>
							key.total > 0 ||
							selectedIds.includes(parseInt(key.key, 10))
					);
			}

			return updatedKeys;
		}
	);

	useEffect(() => {
		updateDimensions();
		setD3DefaultFormat();
		window.addEventListener('resize', updateDimensions);
		return () => {
			window.removeEventListener('resize', updateDimensions);
		};
	}, []);

	useEffect(() => {
		if (!data || !data.length) {
			return;
		}
		const uniqueKeys = getUniqueKeys(data).sort();

		if (!isEqual(uniqueKeys, prevDataKeys)) {
			const dataKeys = getDataKeys();
			setPrevDataKeys(uniqueKeys);
			setVisibleKeys(dataKeys.slice(0, selectionLimit));
		}
	}, [data]);

	const getDataKeys = () => {
		if (mode === 'item-comparison') {
			const selectedIds = filterParam
				? getIdsFromQuery(query[filterParam])
				: [];
			return getOrderedKeys([], [], selectedIds).map(
				(orderedItem) => orderedItem.key
			);
		}
		return getUniqueKeys(data);
	};

	const setD3DefaultFormat = () => {
		const {
			symbol: currencySymbol,
			symbolPosition,
			decimalSeparator: decimal,
			thousandSeparator: thousands,
		} = currency;
		d3FormatDefaultLocale({
			decimal,
			thousands,
			grouping: [3],
			currency: getD3CurrencyFormat(currencySymbol, symbolPosition),
		});
	};

	const prevDataKeys = useRef([]);

	const renderIntervalSelector = () => {
		const { interval, allowedIntervals, setInterval } = props;
		if (!allowedIntervals || allowedIntervals.length < 1) {
			return null;
		}
		if (true === allowedIntervals.includes('quarter')) {
			allowedIntervals.splice(allowedIntervals.indexOf('quarter'), 1);
		}

		const intervalLabels = {
			hour: __('Hour', 'sublium-subscriptions-for-woocommerce'),
			day: __('Day', 'sublium-subscriptions-for-woocommerce'),
			week: __('Week', 'sublium-subscriptions-for-woocommerce'),
			month: __('Month', 'sublium-subscriptions-for-woocommerce'),
			quarter: __('Quarter', 'sublium-subscriptions-for-woocommerce'),
			year: __('Year', 'sublium-subscriptions-for-woocommerce'),
		};

		return (
			<Select
				selected={interval}
				options={allowedIntervals.map((allowedInterval) => ({
					key: allowedInterval,
					label: intervalLabels[allowedInterval],
				}))}
				onChange={(value) => setInterval(value)}
				className="fk-chart-interval-selector"
			/>
		);
	};

	const getChartHeight = () => {
		const { isViewportLarge, isViewportMobile } = props;

		if (isViewportMobile) {
			return 180;
		}

		if (isViewportLarge) {
			return 300;
		}

		return 220;
	};

	const getLegendPosition = () => {
		const { legendPosition, mode, isViewportWide } = props;
		if (legendPosition) {
			return legendPosition;
		}
		if (isViewportWide && mode === 'time-comparison') {
			return 'top';
		}
		if (isViewportWide && mode === 'item-comparison') {
			return 'side';
		}
		return 'bottom';
	};

	const getDonutLegends = () => {
		return (
			<div className="fk-chart__donut-legends">
				{props.data.map((item, i) => (
					<div
						className="fk-chart__donut-legend"
						key={`fk-chart__donut-legend-${i}`}
					>
						<div
							className="fk-chart__donut-legend-color"
							style={{ backgroundColor: item.color[0] }}
						></div>
						{item.title}
					</div>
				))}
			</div>
		);
	};

	const selectedIds = filterParam ? getIdsFromQuery(query[filterParam]) : [];
	const orderedKeys = getOrderedKeys(focusedKeys, visibleKeys, selectedIds);
	const visibleData =
		props.isRequesting || isEmpty(data)
			? null
			: getVisibleData(data, orderedKeys);

	const legendPosition = getLegendPosition();
	const legendDirection = legendPosition === 'top' ? 'row' : 'column';
	const chartDirection = legendPosition === 'side' ? 'row' : 'column';

	const chartHeight = props.height ? props.height : getChartHeight();
	const legend =
		!props.isRequesting && !props.showLegend ? null : chartType ===
		  'donut' ? (
			isEmpty(data) ? null : (
				getDonutLegends()
			)
		) : (
			<D3Legend
				colorScheme={d3InterpolateViridis}
				data={orderedKeys}
				handleLegendHover={handleLegendHover}
				handleLegendToggle={handleLegendToggle}
				interactive={props.interactiveLegend}
				legendDirection={legendDirection}
				legendValueFormat={props.tooltipValueFormat}
				totalLabel={`Total: ${visibleKeys.length}`}
				getChartColor={getChartColor}
			/>
		);

	return (
		<div
			className={classNames(
				'fk-chart',
				`fk-chart-${chartType}`,
				props.className
			)}
			{...(props.chartId && { id: props.chartId })}
		>
			{props.showHeaderControls && (
				<div className="fk-chart-header">
					<div className="fk-chart-title">
						{props.title}
						{props.tooltip ? (
							<ToolTip
								icon="info"
								toolTipText={props.tooltip}
								size="180"
							/>
						) : null}
					</div>
					<div className="fk-flex fk-g24">
						{legendPosition === 'top' && legend}
						{props.customHeaderItem}
						{renderIntervalSelector()}
						{!props.hideTypeSelect && (
							<div
								className="fk-chart-types"
								orientation="horizontal"
								role="menubar"
							>
								<Button
									className={classNames(
										'fk-chart-type-button',
										{
											'fk-chart-type-button-selected':
												chartType === 'line',
										}
									)}
									title={'Line chart'}
									aria-checked={chartType === 'line'}
									role="menuitemradio"
									tabIndex={chartType === 'line' ? 0 : -1}
									onClick={partial(handleTypeToggle, 'line')}
									type={<Gridicon icon="line-graph" />}
								></Button>
								<Button
									className={classNames(
										'fk-chart-type-button',
										{
											'fk-chart-type-button-selected':
												chartType === 'bar',
										}
									)}
									title={'Bar chart'}
									aria-checked={chartType === 'bar'}
									role="menuitemradio"
									tabIndex={chartType === 'bar' ? 0 : -1}
									onClick={partial(handleTypeToggle, 'bar')}
									type={<Gridicon icon="stats-alt" />}
								></Button>
							</div>
						)}
					</div>
				</div>
			)}
			<Section component={false}>
				<div
					className={classNames(
						'fk-chart-body',
						`fk-chart-body-${chartDirection}`
					)}
					ref={chartBodyRef}
				>
					{legendPosition === 'side' && legend}
					{props.isRequesting && (
						<Fragment>
							<span className="screen-reader-text">
								{'Your requested data is loading'}
							</span>
							<ChartPlaceholder height={chartHeight} />
						</Fragment>
					)}
					{!props.isRequesting &&
						((chartType === 'donut' && isEmpty(data)) ||
							!isEmpty(visibleData)) &&
						width > 0 && (
							<D3Chart
								baseValue={props.baseValue}
								chartType={chartType}
								colorScheme={d3InterpolateViridis}
								customColors={customColors}
								getChartColor={getChartColor}
								data={
									chartType === 'donut' ? data : visibleData
								}
								dateParser={props.dateParser}
								height={chartHeight}
								emptyMessage={props.emptyMessage}
								interval={props.interval}
								margin={{
									bottom: 50,
									left: 50,
									right: 30,
									top: 0,
								}}
								mode={props.mode}
								orderedKeys={orderedKeys}
								screenReaderFormat={props.screenReaderFormat}
								tooltipLabelFormat={props.tooltipLabelFormat}
								tooltipValueFormat={props.tooltipValueFormat}
								tooltipPosition={
									props.isViewportLarge ? 'over' : 'below'
								}
								tooltipTitle={props.tooltipTitle}
								valueType={props.valueType}
								width={
									chartDirection === 'row'
										? width - 320
										: width
								}
								xFormat={props.xFormat}
								x2Format={props.x2Format}
								yBelow1Format={props.yBelow1Format}
								yFormat={props.yFormat}
								emptyText={props.emptyText}
								chartMeta={props.chartMeta}
								chartId={props.chartId}
								isProOnly={props.isProOnly}
								hasRadius={props.hasRadius}
							/>
						)}
				</div>
				{legendPosition === 'bottom' && (
					<div
						className={`fk-display-flex fk-chart-${chartType}-footer`}
					>
						<div className="fk-chart-footer">{legend}</div>
						{props.customFooter}
					</div>
				)}
			</Section>
			{/* { props.customFooter } */}
		</div>
	);
};

const defaultProps = {
	baseValue: 0,
	chartType: 'line',
	data: [],
	dateParser: '%Y-%m-%dT%H:%M:%S',
	interactiveLegend: true,
	interval: 'day',
	isRequesting: false,
	mode: 'time-comparison',
	screenReaderFormat: '%B %-d, %Y',
	showHeaderControls: true,
	tooltipLabelFormat: '%B %-d, %Y',
	tooltipValueFormat: ',',
	xFormat: '%d',
	x2Format: '%b %Y',
	currency: {
		symbol: '$',
		symbolPosition: 'left',
		decimalSeparator: '.',
		thousandSeparator: ',',
	},
	className: '',
	showLegend: true,
};

export default withDefaultProps(Chart, defaultProps);
