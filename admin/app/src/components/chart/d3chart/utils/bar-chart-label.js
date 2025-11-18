/**
 * External dependencies
 */
import { event as d3Event, select } from 'd3-selection';
import { findIndex, first } from 'lodash';
import moment from 'moment';
import { getBarColor } from './color';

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

export const drawBarsLabel = (node, data, params, scales, formats, tooltip) => {
	const height = scales.yScale.range()[0];
	const width = scales.xScale.range()[1];

	const dateSpaces = getDateSpaces(
		data,
		params.uniqueDates,
		params.visibleKeys,
		width,
		scales.xScale
	);

	const barGroup = node
		.append('g')
		.attr('class', 'bars')
		.selectAll('g')
		.data(data)
		.enter()
		.append('g')
		// .attr(
		// 	'transform',
		// 	( d ) => `translate(${ scales.xScale( d.label ) }, 0)`
		// )
		.attr('class', 'bargroup')
		.attr('role', 'region')
		.attr('aria-label', (d) =>
			params.mode === 'item-comparison'
				? formats.screenReaderFormat(
						d.date instanceof Date
							? d.date
							: moment(d.date).toDate()
					)
				: null
		);

	// Bar focus
	// barGroup
	// 	.append( 'rect' )
	// 	.attr( 'class', 'barfocus' )
	// 	.attr( 'x', 0 )
	// 	.attr( 'y', 0 )
	// 	.attr( 'width', scales.xGroupScale.range()[ 1 ] )
	// 	.attr( 'height', height )
	// 	.attr( 'opacity', '0' )
	// 	.on( 'mouseover', ( d, i, nodes ) => {
	// 		const isTooltipLeftAligned =
	// 			( i === 0 || i === dateSpaces.length - 1 ) &&
	// 			params.uniqueDates.length > 1;
	// 		const elementWidthRatio = isTooltipLeftAligned ? 0 : 0.5;
	// 		const pvalue = d?.value ?? 0;

	// 		tooltip.show(
	// 			data.find( ( e ) => e.label === d.label ),
	// 			d3Event.target,
	// 			nodes[ i ].parentNode,
	// 			elementWidthRatio,
	// 			scales.xBarScale( moment( d.date ).toDate() ),
	// 			scales.yScale( pvalue )
	// 		);
	// 	} )
	// 	.on( 'mouseout', () => tooltip.hide() );

	const basePosition = scales.yScale(0);
	barGroup
		.selectAll('.bar')
		.data(data)
		.enter()
		.append('rect')
		.attr('class', 'bar')
		.attr('x', (d, i) => scales.xScale(i))
		.attr('y', (d) => scales.yScale(d.value))
		.attr('rx', scales.xRadius)
		.attr('ry', scales.yRadius)
		.attr('width', scales.xScale.bandwidth())
		.attr('height', (d) => Math.abs(basePosition - scales.yScale(d.value)))
		.attr('fill', (d, idx) => getBarColor(idx))
		.on('mouseover', (d, i, nodes) => {
			const htmlTooltip = d.tooltip;
			select('.d3-label-bar-tip').style('opacity', 1);
			const pvalue = d?.value - 8 ?? 0;
			tooltip
				.html(htmlTooltip)
				.style('opacity', 1)
				.style('position', 'absolute')
				.style('left', scales.XScaleForBars(d.key) + 120 + 'px')
				.style('top', scales.yScale(pvalue) + 'px');

			// const pvalue = d?.value ?? 0;
			// // const targetNode =
			// // 	d.value > 0 ? d3Event.target : d3Event.target.parentNode;
			// const isTooltipLeftAligned =
			// 	( i === 0 || i === dateSpaces.length - 1 ) &&
			// 	params.uniqueDates.length > 1;
			// const elementWidthRatio = isTooltipLeftAligned ? 0 : 0.5;

			// tooltip.show(
			// 	data.find( ( e ) => e.key === d.key ),
			// 	d3Event.target,
			// 	nodes[ i ].parentNode,
			// 	elementWidthRatio,
			// 	scales.XScaleForBars( d.key ),
			// 	scales.yScale( pvalue ),
			// 	'label-bar'
			// );
		})
		.on('mouseleave', () => {
			select('.d3-label-bar-tip').style('opacity', 0);
		})
		.on('blur', () => tooltip.hide());
};
