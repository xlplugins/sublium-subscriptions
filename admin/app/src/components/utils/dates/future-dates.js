/**
 * External dependencies
 */
import moment from 'moment';
import { find } from 'lodash';
import { __ } from '@wordpress/i18n';
import { parse } from 'qs';
import { getRangeLabel } from '.';
export const isoDateFormat = 'YYYY-MM-DD';

/**
 * DateParams Object
 *
 * @typedef {Object} DateParams - date parameters derived from query parameters.
 * @property {string}             period  - period value, ie `next_week`
 * @property {string}             compare - compare value, ie next_year
 * @param    {moment.Moment|null} after   - If the period supplied is "custom", this is the after date
 * @param    {moment.Moment|null} before  - If the period supplied is "custom", this is the before date
 */

export const futurePresetValues = [
	{
		value: 'today',
		label: __('Today', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		value: 'tomorrow',
		label: __('Tomorrow', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		value: 'next_week',
		label: __('Next Week', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		value: 'next_month',
		label: __('Next Month', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		value: 'next_quarter',
		label: __('Next Quarter', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		value: 'next_year',
		label: __('Next Year', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		value: 'custom',
		label: __('Custom', 'sublium-subscriptions-for-woocommerce'),
	},
];

export const futurePeriods = [
	{
		value: 'next_period',
		label: __('Next Period', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		value: 'next_year',
		label: __('Next Year', 'sublium-subscriptions-for-woocommerce'),
	},
];

/**
 * Convert a string to Moment object
 *
 * @param {string} format - localized date string format
 * @param {string} str    - date string
 * @return {Moment|null} - Moment object representing given string
 */

export function toFutureMoment(format, str) {
	if (moment.isMoment(str)) {
		return str.isValid() ? str : null;
	}

	if (typeof str === 'string') {
		const date = moment(str, [isoDateFormat, format], true);
		return date.isValid() ? date : null;
	}

	throw new Error('toMoment requires a string to be passed as an argument');
}

/**
 * Get a DateValue object for a future period
 *
 * @param {string} period  - the chosen period
 * @param {string} compare - `next_period` or `next_year`
 * @return {DateValue} - DateValue data about the selected period
 */

export function getFuturePeriodDates(period, compare) {
	const futureStart = moment().startOf(period).add(1, period);
	const futureEnd = futureStart.clone().endOf(period);
	let secondaryStart;
	let secondaryEnd;

	if (compare === 'next_period') {
		if (period === 'year') {
			// Add two entire periods for years to take into account leap year
			secondaryStart = moment().startOf(period).add(2, period);
			secondaryEnd = secondaryStart.clone().endOf(period);
		} else {
			// Otherwise, use days in primary period to figure out how far to go forward
			const daysDiff = futureEnd.diff(futureStart, 'days');
			secondaryEnd = futureStart.clone().add(1, 'days');
			secondaryStart = secondaryEnd.clone().add(daysDiff, 'days');
		}
	} else {
		secondaryStart = futureStart.clone().add(1, 'years');
		secondaryEnd = futureEnd.clone().add(1, 'years');
	}

	return {
		futureStart,
		futureEnd,
		secondaryStart,
		secondaryEnd,
	};
}

/**
 * Get a DateValue object for a future period based on the custom dates.
 *
 * @param {string} period   - the chosen period
 * @param {string} compare  - `next_period` or `next_year`
 * @param {Moment} [after]  - after date if custom period
 * @param {Moment} [before] - before date if custom period
 * @return {DateValue} - DateValue data about the selected period
 */

function getCustomFutureDateValue(period, compare, after, before) {
	switch (period) {
		case 'today':
			return getFuturePeriodDates('day', compare);

		case 'tomorrow':
			return getFuturePeriodDates('day', compare);

		case 'next_week':
			return getFuturePeriodDates('week', compare);

		case 'next_month':
			return getFuturePeriodDates('month', compare);

		case 'next_quarter':
			return getFuturePeriodDates('quarter', compare);

		case 'next_year':
			return getFuturePeriodDates('year', compare);

		case 'custom':
			const difference = before.diff(after, 'days');

			if (compare === 'next_period') {
				const secondaryEnd = after.clone().add(1, 'days');
				const secondaryStart = secondaryEnd
					.clone()
					.add(difference, 'days');
				return {
					futureStart: after,
					futureEnd: before,
					secondaryStart,
					secondaryEnd,
				};
			}

			return {
				futureStart: after,
				futureEnd: before,
				secondaryStart: after.clone().add(1, 'years'),
				secondaryEnd: before.clone().add(1, 'years'),
			};
	}
}

/**
 * Add default future-related date parameters to a query object
 *
 * @param    {Object} query            - query object
 * @property {string} query.period     - period value, ie `next_week`
 * @property {string} query.compare    - compare value, ie `next_year`
 * @property {string} query.after      - date in iso date format, ie `2023-12-01`
 * @property {string} query.before     - date in iso date format, ie `2023-12-03`
 * @param    {string} defaultDateRange - the store's default date range
 * @return {DateParams} - date parameters derived from query parameters with added defaults
 */

export const getFutureDateParamsFromQuery =
	function getFutureDateParamsFromQuery(query) {
		const defaultDateRange =
			arguments.length > 1 && arguments[1] !== undefined
				? arguments[1]
				: 'period=month&compare=next_year';
		const period = query.period,
			compare = query.compare,
			after = query.after,
			before = query.before;

		if (period && compare) {
			return {
				period,
				compare,
				after: after ? moment(after) : null,
				before: before ? moment(before) : null,
			};
		}

		const queryDefaults = parse(defaultDateRange.replace(/&amp;/g, '&'));
		return {
			period: queryDefaults.period,
			compare: queryDefaults.compare,
			after: queryDefaults.after ? moment(queryDefaults.after) : null,
			before: queryDefaults.before ? moment(queryDefaults.before) : null,
		};
	};

/**
 * Get Date Value Objects for a primary and secondary future date range
 *
 * @param    {Object} query            - query object
 * @property {string} query.period     - period value, ie `next_week`
 * @property {string} query.compare    - compare value, ie `next_year`
 * @property {string} query.after      - date in iso date format, ie `2023-12-01`
 * @property {string} query.before     - date in iso date format, ie `2023-12-03`
 * @param    {string} defaultDateRange - the store's default date range
 * @return {{primary: DateValue, secondary: DateValue}} - Primary and secondary DateValue objects
 */

export const getFutureDateRanges = function getFutureDateRanges(query) {
	const defaultDateRange =
		arguments.length > 1 && arguments[1] !== undefined
			? arguments[1]
			: 'period=month&compare=next_year';

	// Get date params from query
	const _getDateParamsFromQuery = getFutureDateParamsFromQuery(
			query,
			defaultDateRange
		),
		period = _getDateParamsFromQuery.period,
		compare = _getDateParamsFromQuery.compare,
		after = _getDateParamsFromQuery.after,
		before = _getDateParamsFromQuery.before;

	// Get custom future date values
	const _getDateValue = getCustomFutureDateValue(
			period,
			compare,
			after,
			before
		),
		futureStart = _getDateValue.futureStart,
		futureEnd = _getDateValue.futureEnd,
		secondaryStart = _getDateValue.secondaryStart,
		secondaryEnd = _getDateValue.secondaryEnd;

	// Create range labels for the primary and secondary date ranges
	const primaryRange = getRangeLabel(futureStart, futureEnd); // Label for primary range
	const secondaryRange = getRangeLabel(secondaryStart, secondaryEnd); // Label for secondary range

	return {
		primary: {
			after: futureStart,
			before: futureEnd,
			label: primaryRange, // Add label
			range: primaryRange, // Add range
		},
		secondary: {
			after: secondaryStart,
			before: secondaryEnd,
			label: secondaryRange, // Add label
			range: secondaryRange, // Add range
		},
	};
};

export const getAllowedFutureIntervals = function getAllowedFutureIntervals(
	query
) {
	if (query.period === 'next_week') {
		return ['day', 'week'];
	}
	return ['day', 'week', 'month', 'quarter', 'year'];
};

export const getDateFormatsForFutureInterval =
	function getDateFormatsForFutureInterval(interval) {
		if (interval === 'hour') {
			return 'HH:mm:ss';
		}
		if (interval === 'day') {
			return 'YYYY-MM-DD';
		}
		if (interval === 'week') {
			return 'YYYY-MM-DD';
		}
		if (interval === 'month') {
			return 'YYYY-MM';
		}
		if (interval === 'quarter') {
			return 'YYYY-QQ';
		}
		if (interval === 'year') {
			return 'YYYY';
		}
	};

export const validateFutureDateInputForRange =
	function validateFutureDateInputForRange(
		type,
		value,
		before,
		after,
		format
	) {
		const custom = ['custom'];

		if (type === 'after') {
			if (moment(value).isBefore(before)) {
				return __(
					'Please enter a date after the start date.',
					'sublium-subscriptions-for-woocommerce'
				);
			}

			if (custom.includes(type)) {
				if (value < after) {
					return __(
						'Please select a future date.',
						'sublium-subscriptions-for-woocommerce'
					);
				}
			}
		}
	};
