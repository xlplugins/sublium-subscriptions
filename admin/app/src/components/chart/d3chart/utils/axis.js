/**
 * Internal dependencies
 */
import { drawXAxis } from './axis-x';
import { drawYAxis } from './axis-y';

export const drawAxis = (
	node,
	params,
	scales,
	formats,
	margin,
	isRTL,
	chartMeta,
	data
) => {
	drawXAxis( node, params, scales, formats, data );
	drawYAxis( node, scales, formats, margin, isRTL, chartMeta );

	node.selectAll( '.domain' ).remove();
	node.selectAll( '.axis .tick line' ).remove();
};
