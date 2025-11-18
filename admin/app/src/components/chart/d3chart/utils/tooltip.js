// /* eslint-disable no-nested-ternary */
// /**
//  * External dependencies
//  */
// import { select as d3Select } from 'd3-selection';
// import moment from 'moment';

// /**
//  * Internal dependencies
//  */
// import FkCurrencyFactory from '../../../utils/fk-currency-factory';
// import { getFormattedDate, getStoreCurrency } from '../../../utils';

/* eslint-disable no-nested-ternary */
/**
 * External dependencies
 */
import { select as d3Select } from 'd3-selection';
import moment from 'moment';

/**
 * WordPress dependencies
 */
import { getColorScheme } from '../../../../utils';
import { findIndex } from 'lodash';
import { getFormattedDate } from 'SUBLIUM/components/utils';
import FkCurrencyFactory from 'SUBLIUM/components/utils/currency-factory';
import { renderToString } from '@wordpress/element';

class ChartTooltip {
	constructor() {
		this.ref = null;
		this.chart = null;
		this.position = '';
		this.title = '';
		this.labelFormat = '';
		this.valueFormat = '';
		this.visibleKeys = '';
		this.getColor = null;
		this.interval = '';
		this.margin = 24;
		this.chartMeta = {};
		this.type = 'old';
		this.data = [];
		this.showCurrency = false;
		this.isProOnly = false;
		this.currencyFactory = FkCurrencyFactory();
		this.getChartColor = null;
	}

	calculateXPosition(elementCoords, chartCoords, elementWidthRatio) {
		const tooltipSize = this.ref.getBoundingClientRect();
		const d3BaseCoords = this.ref.parentNode
			.querySelector('.d3-base')
			.getBoundingClientRect();
		const leftMargin = Math.max(d3BaseCoords.left, chartCoords.left);

		if (this.position === 'below') {
			return Math.max(
				this.margin,
				Math.min(
					elementCoords.left +
						elementCoords.width * 0.5 -
						tooltipSize.width / 2 -
						leftMargin,
					d3BaseCoords.width - tooltipSize.width - this.margin
				)
			);
		}

		const xPosition =
			elementCoords.left +
			elementCoords.width * elementWidthRatio +
			this.margin -
			leftMargin;
		if (xPosition + tooltipSize.width + this.margin > d3BaseCoords.width) {
			return Math.max(
				this.margin,
				elementCoords.left +
					elementCoords.width * (1 - elementWidthRatio) -
					tooltipSize.width -
					this.margin -
					leftMargin
			);
		}
		return xPosition;
	}

	calculateYPosition(elementCoords, chartCoords) {
		if (this.position === 'below') {
			return chartCoords.height;
		}

		const tooltipSize = this.ref.getBoundingClientRect();
		const yPosition = elementCoords.top + this.margin - chartCoords.top;
		if (yPosition + tooltipSize.height + this.margin > chartCoords.height) {
			return Math.max(
				0,
				elementCoords.top -
					tooltipSize.height -
					this.margin -
					chartCoords.top
			);
		}

		return yPosition;
	}

	calculatePosition(element, elementWidthRatio = 1, x, y) {
		const elementCoords = element.getBoundingClientRect();
		const chartCoords = this.chart.getBoundingClientRect();
		const tooltipSize = this.ref.getBoundingClientRect();

		if (this.position === 'below') {
			elementWidthRatio = 0;
		}

		return {
			x:
				x < 50 || x > chartCoords.width - 220
					? this.calculateXPosition(
							elementCoords,
							chartCoords,
							elementWidthRatio
						)
					: x - tooltipSize.width / 4,
			y: y - tooltipSize.height,
		};
	}

	hide() {
		d3Select(this.chart)
			.selectAll('.barfocus, .focus-grid')
			.attr('opacity', '0');
		d3Select(this.ref).style('visibility', 'hidden');
	}

	getTooltipRowLabel(d, row) {
		if (d[row.key].labelDate) {
			return this.labelFormat(moment(d[row.key].labelDate).toDate());
		}
		return row.label || row.key;
	}

	show(d, triggerElement, parentNode, elementWidthRatio = 1, x, y) {
		if (!this.visibleKeys.length) {
			return;
		}
		d3Select(parentNode)
			.select('.focus-grid, .barfocus')
			.attr('opacity', '1');
		const position = this.calculatePosition(
			triggerElement,
			elementWidthRatio,
			x,
			y
		);

		const keys = this.visibleKeys.map(
			(row) => `
					<li class="key-row">
						<div class="key-container">
							<span
								class="key-color"
								style="background-color: ${this.getColor(row.key)}">
							</span>
							<span class="key-key">${this.getTooltipRowLabel(d, row)}</span>
						</div>
						<span class="key-value">${this.valueFormat(d[row.key].value)}</span>
					</li>
				`
		);

		const tooltipTitle = this.title
			? this.title
			: this.labelFormat(moment(d.date).toDate());
		const getDate = (date) => {
			if (this.interval === 'year') {
				return moment(date).year();
			} else if (this.interval === 'month') {
				return moment(date).format('MMM YYYY');
			}
			return getFormattedDate(date, true, false);
		};

		const getValue = (elem, isCompare = false) => {
			const elemVal = isCompare ? d?.compare?.[elem] : d[elem];
			if (!elemVal) {
				return '';
			}

			// Check if this specific data element has currency flag
			if (elemVal.hasOwnProperty('isCurrency')) {
				// Use individual element currency setting
				if (elemVal.isCurrency) {
					return this.currencyFactory.formatAmount(elemVal.value);
				} else {
					return elemVal.value;
				}
			}
			if (elemVal.display_value) {
				return renderToString(elemVal.display_value);
			}

			// Fallback to global chart currency settings for backward compatibility
			if (this.chartMeta && !this.chartMeta.isCurrency) {
				return elemVal.value;
			} else if (this.chartMeta && this.chartMeta.isCurrency) {
				return this.currencyFactory.formatAmount(elemVal.value);
			} else if (this.showCurrency) {
				return this.currencyFactory.formatAmount(elemVal.value);
			}
			return elemVal.value;
		};

		const renterMultiData = (elem, ind, isCompare = false) => {
			const index = findIndex(this.data, (val) => val.key === elem);
			const color = this.getChartColor
				? this.getChartColor(index)
				: getColorScheme(index);
			if (elem !== 'date' && d[elem]) {
				return `<div
					class="fk-chart-tooltip-multi-val ${ind ? 'fk-pt-8' : ''}"
				>
					<div>
						<div
							class="color"
							style="background: ${color}"
						></div>
						<div class="label">
							${d[elem]?.label}
						</div>
					</div>
					<div class="value">
					${getValue(elem, isCompare)}
					</div>
				</div>`;
			}
		};

		const renderCompare = () => {
			const compare = Object.keys(d?.compare || {});
			if (compare.length < 1) {
				return '';
			}

			return `
			<div class="fk-text-light"> ${getDate(d?.compare?.date)} </div>
			${Object.keys(d?.compare || {})
				.map((elem, ind) => renterMultiData(elem, ind, true))
				.join('')}
			<div class="fk-text-light fk-mt-8 fk-mb-8"> ${getDate(d.date)} </div>
			`;
		};

		const newMultiData = (d) => {
			return `<div class="fk-chart-tooltip-wrap">
					<div class="fk-chart-tooltip-body">
						${renderCompare(d)}
							${Object.keys(d)
								.filter(
									(data) =>
										data !== 'date' && data !== 'compare'
								)
								.map((elem, ind) => renterMultiData(elem, ind))
								.join('')}
					</div>
					<div class="fk-chart-tooltip-footer">
						<div></div>
						<div>
							${getDate(d.date)}
						</div>
					</div>
				</div>`;
		};

		const getContent = () => {
			const type = 'old';
			const singleKey = this.visibleKeys[0].key;
			if(d[singleKey].html) {
				if(Object.keys(d?.compare || {}).length > 1) {
					return d.compare[singleKey].html;
				}
				return d[singleKey].html;
			}
			switch (type) {
				case 'old':
					return this.visibleKeys.length === 1 &&
						Object.keys(d?.compare || {}).length < 1
						? `<div class="fk-chart-tooltip-wrap">
						<div class="fk-chart-tooltip-body">
							<div class="fk-chart-tooltip-value">
								${getValue(singleKey)}
							</div>
						</div>
						<div class="fk-chart-tooltip-footer">
							<div>${d[singleKey].label}</div>
							<div>${getDate(d.date)}</div>
						</div>
					</div>`
						: newMultiData(d);
			}
		};

		d3Select(this.ref)
			.style('left', position.x + 'px')
			.style('top', position.y + 'px')
			.style('visibility', 'visible')
			.html(getContent(this.type));
	}
}

export default ChartTooltip;
