/**
 * External dependencies
 */
import { pie as d3Pie, arc as d3arc } from 'd3-shape';
import { scaleOrdinal } from 'd3-scale';
import { select, event as d3Event } from 'd3-selection';
import { isArray } from 'lodash';

/**
 * Internal dependencies
 */
import { TEXT_COLOR_3 } from '../../../utils/colors';

export const drawDonut = (
	node,
	chartData,
	{
		width = 640, // outer width, in pixels
		height = 400, // outer height, in pixels
		margin = 0,
		emptyText = '',
		chartId,
		donutTip,
	}
) => {
	const radius = Math.min( width, height ) / 2 + 35;
	const total = chartData.reduce( ( a, c ) => {
		return a + ( c.value || 0 );
	}, 0 );

	const data = ! total
		? [ { key: 'dummy', value: 100, color: [ '#DEDFEA', '#DEDFEA' ] } ]
		: chartData;
	// // Create dummy data
	// const data = { a: 9, b: 20, c: 30, d: 8, e: 12, f: 3, g: 7, h: 14 };

	// set the color scale
	const color = scaleOrdinal()
		.domain( data.map( ( d ) => d.key ) )
		.range(
			data.map( ( d ) => {
				return !! d.color && isArray( d.color )
					? d.color[ 0 ]
					: TEXT_COLOR_3;
			} )
		);
	//.range( schemeDark2 );

	// Compute the position of each group on the pie:
	const pie = d3Pie()
		.sort( null ) // Do not sort group by size
		.value( function ( d ) {
			return d.value;
		} );

	const data_ready = pie( data );

	// The arc generator
	const arc = d3arc()
		.innerRadius( radius * 0.52 ) // This is the size of the donut hole
		.outerRadius( radius * 0.8 );

	const arcHover = d3arc()
		.innerRadius( ( radius + 2 ) * 0.52 ) // This is the size of the donut hole
		.outerRadius( ( radius + 8 ) * 0.8 );
	// Another arc that won't be drawn. Just for labels positioning
	const outerArc = d3arc()
		.innerRadius( radius * 0.9 )
		.outerRadius( radius * 0.9 );

	node.attr( 'transform', 'translate(' + width / 2 + ',' + height / 2 + ')' );

	const defs = node.append( 'defs' );
	const filter = defs
		.append( 'filter' )
		.attr( 'id', 'drop-shadow' )
		.attr( 'height', '130%' );

	filter
		.append( 'feGaussianBlur' )
		.attr( 'in', 'SourceAlpha' )
		.attr( 'stdDeviation', 2 )
		.attr( 'result', 'blur' );

	filter
		.append( 'feFlood' )
		.attr( 'flood-color', '#323247' )
		.attr( 'flood-opacity', '0.5' )
		.attr( 'result', 'offsetColor' );

	filter
		.append( 'feOffset' )
		.attr( 'in', 'blur' )
		.attr( 'dx', 1 )
		.attr( 'dy', 1 )
		.attr( 'result', 'offsetBlur' );

	filter
		.append( 'feComposite' )
		.attr( 'in', 'offsetColor' )
		.attr( 'in2', 'offsetBlur' )
		.attr( 'result', 'offsetBlur' )
		.attr( 'operator', 'in' );

	const feMerge = filter.append( 'feMerge' );
	feMerge.append( 'feMergeNode' ).attr( 'in', 'offsetBlur' );
	feMerge.append( 'feMergeNode' ).attr( 'in', 'SourceGraphic' );

	const mousemove = ( d ) => {
		if ( total ) {
			select( '#slice-' + d.data.key )
				.attr( 'd', arcHover )
				.attr( 'filter', 'url(#drop-shadow' );
			// select( '#tooltip-' + d.data.key ).style(
			// 	'visibility',
			// 	'visible'
			// );
			// select( '#line-' + d.data.key ).style(
			// 	'visibility',
			// 	'visible'
			// );
			const htmlTooltip = d.data.tooltip;
			donutTip
				.html( htmlTooltip )
				.style( 'opacity', 1 )
				.style( 'left', d3Event.layerX - 50 + 'px' )
				.style( 'top', d3Event.layerY + 35 + 'px' );
		}
	};

	const mouseleave = ( d ) => {
		select( '#slice-' + d.data.key )
			.attr( 'd', arc )
			.attr( 'filter', '' );
		donutTip.style( 'opacity', 0 );
		// select( '#tooltip-' + d.data.key ).style( 'visibility', 'hidden' );
		// select( '#line-' + d.data.key ).style( 'visibility', 'hidden' );
	};

	// Build the pie chart: Basically, each part of the pie is a path that we build using the arc function.
	node.selectAll( 'allSlices' )
		.data( data_ready )
		.enter()
		.append( 'path' )
		.attr( 'id', ( d ) => 'slice-' + d.data.key )
		.attr( 'd', arc )
		.attr( 'fill', function ( d ) {
			return color( d.data.key );
		} )
		.style( 'stroke-width', '0' )
		.on( 'mousemove', mousemove )
		.on( 'mouseleave', mouseleave );
	// .append( 'text' )
	// .text( function ( d ) {
	// 	return d.data.value + '% ';
	// } )
	// .attr( 'transform', function ( d ) {
	// 	return 'translate(' + outerArc.centroid( d ) + ')';
	// } )
	// .style( 'text-anchor', 'middle' )
	// .style( 'font-size', 17 );

	//.style( 'opacity', 0.7 );

	//Add the polylines between chart and labels:
	// node.selectAll( 'allPolylines' )
	// 	.data( data_ready )
	// 	.enter()
	// 	.append( 'polyline' )
	// 	.attr( 'stroke', 'black' )
	// 	.style( 'fill', 'none' )
	// 	.attr( 'stroke-width', 1 )
	// 	.attr( 'id', function ( d ) {
	// 		return 'line-' + d.data.key;
	// 	} )
	// 	.attr( 'points', function ( d ) {
	// 		if(!d.data.value){
	// 			return;
	// 		}
	// 		const posA = arc.centroid( d ); // line insertion in the slice
	// 		const posB = outerArc.centroid( d ); // line break: we use the other arc generator that has been built only for that
	// 		const posC = outerArc.centroid( d ); // Label position = almost the same as posB
	// 		const midangle = d.startAngle + ( d.endAngle - d.startAngle ) / 2; // we need the angle to see if the X position will be at the extreme right or extreme left
	// 		posC[ 0 ] = radius * 0.95 * ( midangle < Math.PI ? 1 : -1 ); // multiply by 1 or -1 to put it on the right or on the left
	// 		console.log(midangle < Math.PI)
	// 		return [ posA, [ midangle < Math.PI ? -10 : 10, midangle < Math.PI ? -15 : 15 ] ];
	// 	} )
	// 	.style( 'visibility', 'hidden' );

	//Add the polylines between chart and labels:
	// node.selectAll( 'allLabels' )
	// 	.data( data_ready )
	// 	.enter()
	// 	.append( 'text' )
	// 	.text( function ( d ) {
	// 		return d.data.label;
	// 	} )
	// 	.attr( 'id', function ( d ) {
	// 		return 'tooltip-' + d.data.key;
	// 	} )
	// 	.attr( 'transform', function ( d ) {
	// 		const pos = outerArc.centroid( d );
	// 		const midangle = d.startAngle + ( d.endAngle - d.startAngle ) / 2;
	// 		// pos[ 0 ] = pos[0] +8
	// 		const newPos = [ 0, 0 ];
	// 		return 'translate(' + newPos + ')';
	// 	} )
	// 	.style( 'text-anchor', 'middle' )
	// 	.style( 'visibility', 'hidden' );

	node.selectAll( 'allValues' )
		.data( data_ready )
		.enter()
		.append( 'text' )
		.text( function ( d ) {
			const value =
				d.data.value > 4
					? d.data.value < 10 && d.data.value % 1
						? Math.floor( d.data.value ) + '%'
						: d.data.value + '%'
					: '';
			return value;
		} )
		.attr( 'id', function ( d ) {
			return 'value-' + d.data.key;
		} )
		.attr( 'class', 'slice-value' )
		.attr( 'transform', function ( d ) {
			const pos = arc.centroid( d );
			// const midangle = d.startAngle + ( d.endAngle - d.startAngle ) / 2;
			// pos[ 0 ] = pos[0] +8
			return 'translate(' + pos + ')';
		} )
		.style( 'text-anchor', 'middle' )
		.style( 'fill', ( d ) => {
			return !! d.data.color && isArray( d.data.color )
				? d.data.color[ 1 ]
				: '#ffffff';
		} )
		.on( 'mousemove', mousemove )
		.on( 'mouseleave', mouseleave );

	function wrap( text ) {
		text.each( function () {
			const text = select( this );
			const words = text.text().split( /\s+/ ).reverse();
			const lineHeight = 20;
			const width = parseFloat( text.attr( 'width' ) );
			const y = parseFloat( text.attr( 'y' ) );
			const x = text.attr( 'x' );
			const anchor = text.attr( 'text-anchor' );

			let tspan = text
				.text( null )
				.append( 'tspan' )
				.attr( 'x', x )
				.attr( 'y', y )
				.attr( 'text-anchor', anchor );
			let lineNumber = 0;
			let line = [];
			let word = words.pop();

			while ( word ) {
				line.push( word );
				tspan.text( line.join( ' ' ) );
				if ( tspan.node().getComputedTextLength() > width ) {
					lineNumber += 1;
					line.pop();
					tspan.text( line.join( ' ' ) );
					line = [ word ];
					tspan = text
						.append( 'tspan' )
						.attr( 'x', x )
						.attr( 'y', y + lineNumber * lineHeight )
						.attr( 'anchor', anchor )
						.text( word );
				}
				word = words.pop();
			}
		} );
	}

	if ( ! total ) {
		node.append( 'text' )
			.attr( 'class', 'name-text' )
			.text( emptyText )
			.attr( 'text-anchor', 'middle' )
			.attr( 'x', '0' )
			.attr( 'y', '0' )
			.attr( 'width', '100' )
			.style( 'fill', TEXT_COLOR_3 )
			.call( wrap );
	}
};
