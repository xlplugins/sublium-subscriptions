/**
 * External dependencies
 */
import { select as d3Select } from 'd3-selection';
import classNames from 'classnames';
import { throttle } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useRef } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';

const D3Base = ( props ) => {
	const chartRef = useRef( null );

	useEffect( () => {
		drawUpdatedChart();
		return () => deleteChart();
	}, [] );

	useEffect( () => {
		drawUpdatedChart();
	}, [
		props.data,
		props.orderedKeys,
		props.drawChart,
		props.height,
		props.chartType,
		props.width,
		props.chartMeta,
	] );

	const delayedScroll = () => {
		const { tooltip } = props;
		return throttle( () => {
			// eslint-disable-next-line no-unused-expressions
			tooltip && tooltip.hide();
		}, 300 );
	};

	const deleteChart = () => {
		d3Select( chartRef.current ).selectAll( 'svg' ).remove();
	};

	const drawUpdatedChart = () => {
		const { drawChart } = props;
		const svg = getContainer();
		drawChart( svg );
	};

	const getContainer = () => {
		const { className, height, width } = props;

		deleteChart();

		const svg = d3Select( chartRef.current )
			.append( 'svg' )
			.attr( 'viewBox', `0 0 ${ width } ${ height }` )
			.attr( 'height', height )
			.attr( 'width', width )
			.attr( 'preserveAspectRatio', 'xMidYMid meet' );

		if ( className ) {
			svg.attr( 'class', `${ className }__viewbox` );
		}

		return svg.append( 'g' );
	};

	const { className } = props;
	return (
		<div
			className={ classNames( 'd3-base', className ) }
			ref={ chartRef }
			onScroll={ delayedScroll() }
		/>
	);
};

export default D3Base;
