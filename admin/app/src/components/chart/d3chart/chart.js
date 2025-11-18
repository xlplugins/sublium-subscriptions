/* eslint-disable no-unused-expressions */
/**
 * External dependencies
 */
import classNames from 'classnames';
import { timeFormat as d3TimeFormat } from 'd3-time-format';
import { select } from 'd3-selection';

/**
 * Wordpress dependencies
 */
import { useRef, useEffect } from '@wordpress/element';

/**
 * Internal dependencies
 */
import D3Base from './d3base';
import {
	getOrderedKeys,
	getUniqueDates,
	getFormatter,
	isDataEmpty,
} from './utils/index';
import {
	getXScale,
	getXGroupScale,
	getXLineScale,
	getYScale,
	getYScaleLimits,
	getXScaleForBars,
} from './utils/scales';
import { drawAxis } from './utils/axis';
import { drawBars } from './utils/bar-chart';
import { drawLines } from './utils/line-chart';
import { getColor } from './utils/color';
import ChartTooltip from './utils/tooltip';
import { selectionLimit } from '../constants';
import { drawLinesWithCurve } from './utils/line-chart-curve';
import { drawDonut } from './utils/donut-chart';
import { drawBarsLabel } from './utils/bar-chart-label';
import withDefaultProps from 'SUBLIUM/components/with-default-props';

const isRTL = () => document.documentElement.dir === 'rtl';

const D3Chart = (props) => {
	const tooltipRef = useRef(null);
	const tooltip = useRef(null);

	const getFormatParams = () => {
		const {
			screenReaderFormat,
			xFormat,
			x2Format,
			yFormat,
			yBelow1Format,
		} = props;
		return {
			screenReaderFormat: getFormatter(screenReaderFormat, d3TimeFormat),
			xFormat: getFormatter(xFormat, d3TimeFormat),
			x2Format: getFormatter(x2Format, d3TimeFormat),
			yBelow1Format: getFormatter(yBelow1Format),
			yFormat: getFormatter(yFormat),
		};
	};

	const getScaleParams = (uniqueDates) => {
		const {
			data,
			height,
			orderedKeys,
			chartType,
			hasRadius = false,
		} = props;
		const margin = getMargin();

		const adjHeight = height - margin.top - margin.bottom;
		const adjWidth = getWidth() - margin.left - margin.right;
		const {
			upper: yMax,
			lower: yMin,
			step,
		} = getYScaleLimits(data, chartType);
		const yScale = getYScale(adjHeight, yMin, yMax);

		if (chartType === 'line' || chartType === 'curve-line') {
			return {
				step,
				xScale: getXLineScale(uniqueDates, adjWidth),
				yMax,
				yMin,
				yScale,
			};
		}

		const compact = shouldBeCompact();
		const xScale = getXScale(
			chartType === 'label-bar' ? data : uniqueDates,
			adjWidth,
			compact,
			chartType
		);

		return {
			step,
			xGroupScale: getXGroupScale(orderedKeys, xScale, compact),
			xScale,
			yMax,
			yMin,
			yScale,
			xBarScale: getXLineScale(uniqueDates, adjWidth),
			XScaleForBars: getXScaleForBars(data, adjWidth),
			xRadius: hasRadius ? '8' : '0',
			yRadius: hasRadius ? '8' : '0',
		};
	};

	const getParams = (uniqueDates) => {
		const {
			chartType,
			colorScheme,
			data,
			interval,
			mode,
			orderedKeys,
			customColors,
			getChartColor,
		} = props;
		const newOrderedKeys = orderedKeys || getOrderedKeys(data);
		const visibleKeys = newOrderedKeys.filter(
			(key) => key.visible && key.key !== 'compare'
		);

		const colorKeys =
			newOrderedKeys.length > selectionLimit
				? visibleKeys
				: newOrderedKeys;

		return {
			getColor: getColor(colorKeys, colorScheme),
			interval,
			mode,
			chartType,
			uniqueDates,
			visibleKeys,
			customColors,
			getChartColor,
		};
	};

	const createTooltip = (chart, getColorFunction, visibleKeys, data, getChartColor) => {
		const {
			tooltipLabelFormat,
			tooltipPosition,
			tooltipTitle,
			tooltipValueFormat,
			interval,
			chartMeta,
		} = props;

		const newTooltip = new ChartTooltip();
		newTooltip.ref = tooltipRef.current;
		newTooltip.type = chartMeta ? 'old' : 'new';
		newTooltip.chart = chart;
		newTooltip.position = tooltipPosition;
		newTooltip.title = tooltipTitle;
		newTooltip.labelFormat = getFormatter(tooltipLabelFormat, d3TimeFormat);
		newTooltip.valueFormat = getFormatter(tooltipValueFormat);
		newTooltip.visibleKeys = visibleKeys;
		newTooltip.getColor = getColorFunction;
		newTooltip.interval = interval;
		newTooltip.data = data;
		newTooltip.chartMeta = chartMeta;
		newTooltip.isProOnly = props.isProOnly;
		newTooltip.getChartColor = getChartColor;
		tooltip.current = newTooltip;
	};

	const drawChart = (node) => {
		const {
			data,
			dateParser,
			chartType,
			emptyText,
			chartMeta,
			chartId,
			height = 280,
			width = 280,
		} = props;
		const margin = getMargin();
		const g = node
			.attr('id', 'chart')
			.append('g')
			.attr('transform', `translate(${margin.left}, ${margin.top})`);

		if (chartType === 'donut') {
			select(`#${chartId} .d3-donut-tip`).node()?.remove();
			const donutTip = select('#' + chartId)
				.append('div')
				.style('opacity', 0)
				.attr('class', 'd3-donut-tip');
			drawDonut(g, data, {
				height,
				width,
				emptyText,
				chartId,
				donutTip,
			});
			return;
		}
		const uniqueDates = getUniqueDates(data, dateParser);
		const formats = getFormatParams();
		const params = getParams(uniqueDates);
		const scales = getScaleParams(uniqueDates);

		createTooltip(
			g.node(),
			params.getColor,
			params.visibleKeys,
			orderedKeys,
			params.getChartColor
		);
		drawAxis(g, params, scales, formats, margin, isRTL(), chartMeta, data);

		if (chartType === 'label-bar') {
			select(`#${chartId} .d3-label-bar-tip`).node()?.remove();
			const donutTip = select('#' + chartId)
				.append('div')
				.style('opacity', 0)
				.attr('class', 'd3-label-bar-tip');
			drawBarsLabel(g, data, params, scales, formats, donutTip);
		}

		if (chartType === 'curve-line') {
			drawLinesWithCurve(
				g,
				data,
				params,
				scales,
				formats,
				tooltip?.current,
				orderedKeys
			);
			return;
		}

		chartType === 'line' &&
			drawLines(g, data, params, scales, formats, tooltip?.current);
		chartType === 'bar' &&
			drawBars(g, data, params, scales, formats, tooltip?.current);
	};

	const shouldBeCompact = () => {
		const { data, chartType, width } = props;

		if (chartType !== 'bar') {
			return false;
		}
		const margin = getMargin();
		const widthWithoutMargins = width - margin.left - margin.right;
		const columnsPerDate =
			data && data.length ? Object.keys(data[0]).length - 1 : 0;
		const minimumWideWidth = data.length * (columnsPerDate + 1);

		return widthWithoutMargins < minimumWideWidth;
	};

	const getMargin = () => {
		const { margin } = props;

		if (isRTL()) {
			return {
				bottom: margin.bottom,
				left: -30,
				right: margin.left,
				top: margin.top,
			};
		}

		return margin;
	};

	const getWidth = () => {
		const { data, chartType, width } = props;
		if (chartType !== 'bar') {
			return width;
		}
		const margin = getMargin();
		const columnsPerDate =
			data && data.length ? Object.keys(data[0]).length - 1 : 0;
		const minimumWidth = shouldBeCompact()
			? data.length * columnsPerDate
			: data.length * (columnsPerDate + 1);

		return Math.max(width, minimumWidth + margin.left + margin.right);
	};

	const getEmptyMessage = () => {
		const { baseValue, data, emptyMessage } = props;

		if (emptyMessage && isDataEmpty(data, baseValue)) {
			return (
				<div className="d3-chart__empty-message">{emptyMessage}</div>
			);
		}
	};

	useEffect(() => {
		return () => {
			if (
				tooltip?.current &&
				tooltip?.current.hasOwnProperty('dispose')
			) {
				tooltip?.current?.dispose();
			}
		};
	}, []);

	const { className, data, height, orderedKeys, chartType, chartMeta } =
		props;
	const computedWidth = getWidth();
	return (
		<div className={classNames('d3-chart__container', className)}>
			{getEmptyMessage()}
			<div className="d3-chart__tooltip" ref={tooltipRef} />
			<D3Base
				className={classNames(className)}
				data={data}
				drawChart={drawChart}
				chartMeta={chartMeta}
				height={height}
				orderedKeys={orderedKeys}
				tooltip={tooltip.current}
				chartType={chartType}
				width={computedWidth}
			/>
		</div>
	);
};

const defaultProps = {
	baseValue: 0,
	data: [],
	dateParser: '%Y-%m-%dT%H:%M:%S',
	height: 200,
	margin: {
		bottom: 30,
		left: 40,
		right: 0,
		top: 20,
	},
	mode: 'time-comparison',
	screenReaderFormat: '%B %-d, %Y',
	tooltipPosition: 'over',
	tooltipLabelFormat: '%B %-d, %Y',
	tooltipValueFormat: ',',
	chartType: 'line',
	width: 600,
	xFormat: '%Y-%m-%d',
	x2Format: '',
	yBelow1Format: '.3~f',
	yFormat: '.3~s',
};

export default withDefaultProps(D3Chart, defaultProps);
