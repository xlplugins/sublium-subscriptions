/**
 * External dependencies
 */
import { event as d3Event, select } from 'd3-selection';
import { area, curveMonotoneX, line as d3Line } from 'd3-shape';
import moment from 'moment';
import { findIndex, first } from 'lodash';

/**
 * Internal dependencies
 */
import { smallBreak, wideBreak } from './breakpoints';
import { getColorScheme } from 'SUBLIUM/utils';

/**
 * Describes getDateSpaces
 *
 * @param {Array} data - The chart component's `data` prop.
 * @param {Array} uniqueDates - from `getUniqueDates`
 * @param {Array} visibleKeys - visible keys from the input data for the chart
 * @param {number} width - calculated width of the charting space
 * @param {Function} xScale - from `getXLineScale`
 * @return {Array} that includes the date, start (x position) and width to mode the mouseover rectangles
 */
export const getDateSpaces = (
	data,
	uniqueDates,
	visibleKeys,
	width,
	xScale
) => {
	const reversedKeys = visibleKeys.slice().reverse();
	return uniqueDates.map((d, i) => {
		const datapoints = first(data.filter((item) => item.date === d));
		const xNow = xScale(moment(d).toDate());
		const xPrev =
			i >= 1
				? xScale(moment(uniqueDates[i - 1]).toDate())
				: xScale(moment(uniqueDates[0]).toDate());
		const xNext =
			i < uniqueDates.length - 1
				? xScale(moment(uniqueDates[i + 1]).toDate())
				: xScale(moment(uniqueDates[uniqueDates.length - 1]).toDate());
		let xWidth = i === 0 ? xNext - xNow : xNow - xPrev;
		const xStart = i === 0 ? 0 : xNow - xWidth / 2;
		xWidth = i === 0 || i === uniqueDates.length - 1 ? xWidth / 2 : xWidth;
		return {
			date: d,
			start: uniqueDates.length > 1 ? xStart : 0,
			width: uniqueDates.length > 1 ? xWidth : width,
			values: reversedKeys
				.map(({ key }) => {
					const datapoint = datapoints[key];
					if (!datapoint) {
						return null;
					}
					return {
						key,
						value: datapoint.value,
						date: d,
					};
				})
				.filter(Boolean),
		};
	});
};

/**
 * Describes getLine
 *
 * @param {Function} xScale - from `getXLineScale`.
 * @param {Function} yScale - from `getYScale`.
 * @return {Function} the D3 line function for plotting all category values
 */
export const getLine = (xScale, yScale) =>
	d3Line()
		.curve(curveMonotoneX)
		.x((d) => {
			return xScale(moment(d.date).toDate());
		})
		.y((d) => yScale(d.value));

/**
 * Describes `getLineData`
 *
 * @param {Array} data - The chart component's `data` prop.
 * @param {Array} orderedKeys - from `getOrderedKeys`.
 * @return {Array} an array objects with a category `key` and an array of `values` with `date` and `value` properties
 */
export const getLineData = (data, orderedKeys) =>
	orderedKeys.map((row) => ({
		key: row.key,
		focus: row.focus,
		visible: row.visible,
		label: row.label,
		values: data.map((d) => ({
			date: d.date,
			focus: row.focus,
			//value: get( d, [ row.key, 'value' ], 0 ),
			value:
				d.hasOwnProperty(row.key) && d[row.key].hasOwnProperty('value')
					? d[row.key].value
					: 0,
			visible: row.visible,
		})),
	}));

export const drawLinesWithCurve = (
	node,
	data,
	params,
	scales,
	formats,
	tooltip,
	orderedKeys
) => {
	const height = scales.yScale.range()[0];
	const width = scales.xScale.range()[1];
	const line = getLine(scales.xScale, scales.yScale);
	const lineData = getLineData(data, params.visibleKeys);

	const series = node
		.append('g')
		.attr('class', 'lines')
		.selectAll('.line-g')
		.data(lineData.filter((d) => d.visible).reverse())
		.enter()
		.append('g')
		.attr('class', 'line-g')
		.attr('role', 'region')
		.attr('aria-label', (d) => d.label || d.key);
	const dateSpaces = getDateSpaces(
		data,
		params.uniqueDates,
		params.visibleKeys,
		width,
		scales.xScale
	);

	// Define gradients for fill
	const defs = series.append('defs');
	// First create groups for each line that will contain both the gradient and the line
	const lineGroups = series.append('g').attr('class', 'line-group');

	// Add the gradient areas first (they will be rendered behind everything)
	lineGroups.each(function (d, i) {
		const group = select(this);

		// Create gradient for this specific line
		const index = findIndex(orderedKeys, (val) => val.key === d.key);
		const color = params.getChartColor ? params.getChartColor(index) : getColorScheme(index, params.customColors);

		// Convert hex to rgb
		const getRgb = (hex) => {
			const result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(
				hex
			);
			return result
				? {
						r: parseInt(result[1], 16),
						g: parseInt(result[2], 16),
						b: parseInt(result[3], 16),
					}
				: null;
		};

		const rgb = getRgb(color);
		const gradientId = `grad-${d.key}-${i}`;

		// Create gradient definition
		const gradient = defs
			.append('linearGradient')
			.attr('id', gradientId)
			.attr('x1', '0%')
			.attr('x2', '0%')
			.attr('y1', '0%')
			.attr('y2', '100%');

		// Add gradient stops
		[
			{ offset: '0%', opacity: 0.02 },
			{ offset: '20%', opacity: 0.03 },
			{ offset: '50%', opacity: 0.04 },
			{ offset: '80%', opacity: 0.02 },
			{ offset: '100%', opacity: 0 },
		].forEach((stop) => {
			gradient
				.append('stop')
				.attr('offset', stop.offset)
				.style(
					'stop-color',
					`rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, ${stop.opacity})`
				);
		});

		// Add area with gradient
		const areaGenerator = area()
			.curve(curveMonotoneX)
			.x((d) => scales.xScale(moment(d.date).toDate()))
			.y0(height) // Add some pixels below the line
			.y1((d) => scales.yScale(d.value));

		// Add the gradient area
		group
			.append('path')
			.attr('class', 'area')
			.attr('d', areaGenerator(d.values))
			.attr('fill', `url(#${gradientId})`)
			.style('opacity', 1);

		// Add the line on top of its own gradient
		group
			.append('path')
			.attr('fill', 'none')
			.attr('stroke-width', width <= smallBreak ? 2 : 2)
			.attr('stroke-linejoin', 'round')
			.attr('stroke-linecap', 'round')
			.attr('stroke', color)
			.style('opacity', (d) => {
				const opacity = d.focus ? 1 : 0.1;
				return d.visible ? opacity : 0;
			})
			.attr('d', line(d.values));
	});

	let lineStroke = 2;
	lineStroke = width <= smallBreak ? 2 : lineStroke;
	const dotRadius = width <= wideBreak ? 4 : 6;

	const minDataPointSpacing = 36;

	// eslint-disable-next-line no-unused-expressions
	width / params.uniqueDates.length > minDataPointSpacing &&
		series
			.selectAll('circle')
			.data((d, i) =>
				d.values.map((row) => ({
					...row,
					i,
					visible: d.visible,
					key: d.key,
				}))
			)
			.enter()
			.append('circle')
			.attr('r', dotRadius)
			.attr('fill', (d) => '#0073aa')
			.attr('stroke', '#fff')
			.attr('stroke-width', '4px')
			.style('opacity', (d) => {
				const opacity = d.focus ? 1 : 0.1;
				return 0;
			})
			.attr('cx', (d) => scales.xScale(moment(d.date).toDate()))
			.attr('cy', (d) => scales.yScale(d.value))
			.attr('tabindex', '0')
			.attr('aria-label', (d) => {
				const label = formats.screenReaderFormat(
					d.date instanceof Date ? d.date : moment(d.date).toDate()
				);
				return `${label} ${tooltip.valueFormat(d.value)}`;
			})
			.on('focus', (d, i, nodes) => {
				// tooltip.show(
				// 	data.find( ( e ) => e.date === d.date ),
				// 	nodes[ i ].parentNode,
				// 	d3Event.target,
				// 	1,
				// 	scales.xScale( moment( d.date ).toDate()),
				// 	scales.yScale( d.value )
				// );
			})
			.on('blur', () => tooltip.hide());

	const focus = node
		.append('g')
		.attr('class', 'focusspaces')
		.selectAll('.focus')
		.data(dateSpaces)
		.enter()
		.append('g')
		.attr('class', 'focus');

	const focusGrid = focus
		.append('g')
		.attr('class', 'focus-grid')
		.attr('opacity', '0');

	focusGrid
		.selectAll(null)
		.data((d) => d.values)
		.enter()
		.append('line')
		.attr('x1', (d) => scales.xScale(moment(d.date).toDate()))
		.attr('y1', (d) => {
			return scales.yScale(d.value);
		})
		.attr('x2', (d) => scales.xScale(moment(d.date).toDate()))
		.attr('y2', height);

	focusGrid
		.selectAll('circle')
		.data((d) => d.values)
		.enter()
		.append('circle')
		.attr('r', dotRadius + 2)
		.attr('fill', (d) => {
			const index = findIndex(orderedKeys, (val) => val.key === d.key);
			return params.getChartColor ? params.getChartColor(index) : getColorScheme(index, params.customColors);
		})
		.attr('stroke', '#fff')
		.style('filter', 'url(#glow)')
		.attr('stroke-width', lineStroke)
		.attr('cx', (d) => scales.xScale(moment(d.date).toDate()))
		.attr('cy', (d) => scales.yScale(d.value));

	focus
		.append('rect')
		.attr('class', 'focus-g')
		.attr('x', (d) => d.start)
		.attr('y', 0)
		.attr('width', (d) => d.width)
		.attr('height', height)
		.attr('opacity', 0)
		.on('mouseover', (d, i, nodes) => {
			const isTooltipLeftAligned =
				(i === 0 || i === dateSpaces.length - 1) &&
				params.uniqueDates.length > 1;
			const elementWidthRatio = isTooltipLeftAligned ? 0 : 0.5;
			const sortedData = d.values.sort((a, b) => {
				const indexA = orderedKeys?.findIndex(
					(item) => item?.key === a?.key
				);
				const indexB = orderedKeys?.findIndex(
					(item) => item?.key === b?.key
				);
				return indexA - indexB;
			});
			const pvalue = sortedData[0]?.value ?? 0;
			const svalue = sortedData[1]?.value ?? 0;
			const tvalue = sortedData[2]?.value ?? 0;
			tooltip.show(
				data.find((e) => e.date === d.date),
				d3Event.target,
				nodes[i].parentNode,
				elementWidthRatio,
				scales.xScale(moment(d.date).toDate()),
				scales.yScale(Math.max(pvalue, svalue, tvalue))
			);
		})
		.on('mouseout', () => tooltip.hide());
};
