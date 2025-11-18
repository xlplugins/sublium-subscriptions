/**
 * External dependencies
 */
import { event as d3Event } from 'd3-selection';
import { first } from 'lodash';
import moment from 'moment';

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
	return uniqueDates.map( ( d, i ) => {
		const datapoints = first( data.filter( ( item ) => item.date === d ) );
		const xNow = xScale( moment( d ).toDate() );
		const xPrev =
			i >= 1
				? xScale( moment( uniqueDates[ i - 1 ] ).toDate() )
				: xScale( moment( uniqueDates[ 0 ] ).toDate() );
		const xNext =
			i < uniqueDates.length - 1
				? xScale( moment( uniqueDates[ i + 1 ] ).toDate() )
				: xScale(
						moment( uniqueDates[ uniqueDates.length - 1 ] ).toDate()
				  );
		let xWidth = i === 0 ? xNext - xNow : xNow - xPrev;
		const xStart = i === 0 ? 0 : xNow - xWidth / 2;
		xWidth = i === 0 || i === uniqueDates.length - 1 ? xWidth / 2 : xWidth;
		return {
			date: d,
			start: uniqueDates.length > 1 ? xStart : 0,
			width: uniqueDates.length > 1 ? xWidth : width,
			values: reversedKeys
				.map( ( { key } ) => {
					const datapoint = datapoints[ key ];
					if ( ! datapoint ) {
						return null;
					}
					return {
						key,
						value: datapoint.value,
						date: d,
					};
				} )
				.filter( Boolean ),
		};
	} );
};

export const drawBars = ( node, data, params, scales, formats, tooltip ) => {
	const height = scales.yScale.range()[ 0 ];
	const width = scales.xScale.range()[ 1 ];

	const dateSpaces = getDateSpaces(
		data,
		params.uniqueDates,
		params.visibleKeys,
		width,
		scales.xScale
	);
	const barGroup = node
		.append( 'g' )
		.attr( 'class', 'bars' )
		.selectAll( 'g' )
		.data( data )
		.enter()
		.append( 'g' )
		.attr(
			'transform',
			( d ) => `translate(${ scales.xScale( d.date ) }, 0)`
		)
		.attr( 'class', 'bargroup' )
		.attr( 'role', 'region' )
		.attr( 'aria-label', ( d ) =>
			params.mode === 'item-comparison'
				? formats.screenReaderFormat(
						d.date instanceof Date
							? d.date
							: moment( d.date ).toDate()
				  )
				: null
		);

	barGroup
		.append( 'rect' )
		.attr( 'class', 'barfocus' )
		.attr( 'x', 0 )
		.attr( 'y', 0 )
		.attr( 'width', scales.xGroupScale.range()[ 1 ] )
		.attr( 'height', height )
		.attr( 'opacity', '0' )
		.on( 'mouseover', ( d, i, nodes ) => {
			const isTooltipLeftAligned =
				( i === 0 || i === dateSpaces.length - 1 ) &&
				params.uniqueDates.length > 1;
			const elementWidthRatio = isTooltipLeftAligned ? 0 : 0.5;
			const pvalue = d?.primary?.value ?? 0;

			tooltip.show(
				data.find( ( e ) => e.date === d.date ),
				d3Event.target,
				nodes[ i ].parentNode,
				elementWidthRatio,
				scales.xBarScale( moment( d.date ).toDate() ),
				scales.yScale( pvalue )
			);
		} )
		.on( 'mouseout', () => tooltip.hide() );

	const basePosition = scales.yScale( 0 );
	barGroup
		.selectAll( '.bar' )
		.data( ( d ) =>
			params.visibleKeys.map( ( row ) => ( {
				key: row.key,
				focus: row.focus,
				//value: get( d, [ row.key, 'value' ], 0 ),
				value:
					d.hasOwnProperty( row.key ) &&
					d[ row.key ].hasOwnProperty( 'value' )
						? d[ row.key ].value
						: 0,
				label: row.label,
				visible: row.visible,
				date: d.date,
			} ) )
		)
		.enter()
		.append( 'rect' )
		.attr( 'class', 'bar' )
		.attr( 'x', ( d ) => scales.xGroupScale( d.key ) )
		.attr( 'y', ( d ) =>
			Math.min( basePosition, scales.yScale( d.value ) )
		)
		.attr( 'width', scales.xGroupScale.bandwidth() )
		.attr( 'height', ( d ) =>
			Math.abs( basePosition - scales.yScale( d.value ) )
		)
		.attr( 'fill', ( d ) => params.getColor( d.key ) )
		.attr( 'pointer-events', 'none' )
		.attr( 'tabindex', '0' )
		.attr( 'aria-label', ( d ) => {
			let label = d.label || d.key;
			if ( params.mode === 'time-comparison' ) {
				const dayData = data.find( ( e ) => e.date === d.date );
				label = formats.screenReaderFormat(
					moment( dayData[ d.key ].labelDate ).toDate()
				);
			}
			return `${ label } ${ tooltip.valueFormat( d.value ) }`;
		} )
		.style( 'opacity', ( d ) => {
			const opacity = d.focus ? 1 : 0.1;
			return d.visible ? opacity : 0;
		} )
		.on( 'focus', ( d, i, nodes ) => {
			const targetNode =
				d.value > 0 ? d3Event.target : d3Event.target.parentNode;
			tooltip.show(
				data.find( ( e ) => e.date === d.date ),
				targetNode,
				nodes[ i ].parentNode
			);
		} )
		.on( 'blur', () => tooltip.hide() );
};
