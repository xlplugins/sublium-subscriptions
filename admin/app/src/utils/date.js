/* eslint-disable @wordpress/no-unused-vars-before-return */
import { __ } from '@wordpress/i18n';
import { getSiteDateFormat } from 'SUBLIUM/components/utils';
import { getCurrentDates, getRangeLabel } from 'SUBLIUM/components/utils/dates';
import { getFutureDateRanges } from 'SUBLIUM/components/utils/dates/future-dates';
import { isEmpty, isObject } from 'lodash';
import momentLib from 'moment';

// Date constants.
/**
 * Number of seconds in one minute.
 *
 * @type {number}
 */
const MINUTE_IN_SECONDS = 60;
/**
 * Number of minutes in one hour.
 *
 * @type {number}
 */
const HOUR_IN_MINUTES = 60;
/**
 * Number of seconds in one hour.
 *
 * @type {number}
 */
const HOUR_IN_SECONDS = 60 * MINUTE_IN_SECONDS;

const formatMap = {
	// Day
	d: 'DD',
	D: 'ddd',
	j: 'D',
	l: 'dddd',
	N: 'E',

	/**
	 * Gets the ordinal suffix.
	 *
	 * @param {Moment} momentDate Moment instance.
	 *
	 * @return {string} Formatted date.
	 */
	S(momentDate) {
		// Do - D
		const num = momentDate.format('D');
		const withOrdinal = momentDate.format('Do');
		return withOrdinal.replace(num, '');
	},

	w: 'd',
	/**
	 * Gets the day of the year (zero-indexed).
	 *
	 * @param {Moment} momentDate Moment instance.
	 *
	 * @return {string} Formatted date.
	 */
	z(momentDate) {
		// DDD - 1
		return (parseInt(momentDate.format('DDD'), 10) - 1).toString();
	},

	// Week
	W: 'W',

	// Month
	F: 'MMMM',
	m: 'MM',
	M: 'MMM',
	n: 'M',
	/**
	 * Gets the days in the month.
	 *
	 * @param {Moment} momentDate Moment instance.
	 *
	 * @return {number} Formatted date.
	 */
	t(momentDate) {
		return momentDate.daysInMonth();
	},

	// Year
	/**
	 * Gets whether the current year is a leap year.
	 *
	 * @param {Moment} momentDate Moment instance.
	 *
	 * @return {string} Formatted date.
	 */
	L(momentDate) {
		return momentDate.isLeapYear() ? '1' : '0';
	},
	o: 'GGGG',
	Y: 'YYYY',
	y: 'YY',

	// Time
	a: 'a',
	A: 'A',
	/**
	 * Gets the current time in Swatch Internet Time (.beats).
	 *
	 * @param {Moment} momentDate Moment instance.
	 *
	 * @return {number} Formatted date.
	 */
	B(momentDate) {
		const timezoned = momentLib(momentDate).utcOffset(60);
		const seconds = parseInt(timezoned.format('s'), 10),
			minutes = parseInt(timezoned.format('m'), 10),
			hours = parseInt(timezoned.format('H'), 10);
		return parseInt(
			(
				(seconds +
					minutes * MINUTE_IN_SECONDS +
					hours * HOUR_IN_SECONDS) /
				86.4
			).toString(),
			10
		);
	},
	g: 'h',
	G: 'H',
	h: 'hh',
	H: 'HH',
	i: 'mm',
	s: 'ss',
	u: 'SSSSSS',
	v: 'SSS',
	// Timezone
	e: 'zz',
	/**
	 * Gets whether the timezone is in DST currently.
	 *
	 * @param {Moment} momentDate Moment instance.
	 *
	 * @return {string} Formatted date.
	 */
	I(momentDate) {
		return momentDate.isDST() ? '1' : '0';
	},
	O: 'ZZ',
	P: 'Z',
	T: 'z',
	/**
	 * Gets the timezone offset in seconds.
	 *
	 * @param {Moment} momentDate Moment instance.
	 *
	 * @return {number} Formatted date.
	 */
	Z(momentDate) {
		// Timezone offset in seconds.
		const offset = momentDate.format('Z');
		const sign = offset[0] === '-' ? -1 : 1;
		const parts = offset
			.substring(1)
			.split(':')
			.map((n) => parseInt(n, 10));
		return (
			sign * (parts[0] * HOUR_IN_MINUTES + parts[1]) * MINUTE_IN_SECONDS
		);
	},
	// Full date/time
	c: 'YYYY-MM-DDTHH:mm:ssZ', // .toISOString
	r: 'ddd, D MMM YYYY HH:mm:ss ZZ',
	U: 'X',
};

export function formatDate(dateFormat, dateValue = new Date()) {
	let i, char;
	const newFormat = [];
	const momentDate = momentLib(dateValue);
	for (i = 0; i < dateFormat.length; i++) {
		char = dateFormat[i];
		// Is this an escape?
		if ('\\' === char) {
			// Add next character, then move on.
			i++;
			newFormat.push('[' + dateFormat[i] + ']');
			continue;
		}
		if (char in formatMap) {
			const formatter = formatMap[/** @type {keyof formatMap} */ (char)];
			if (typeof formatter !== 'string') {
				// If the format is a function, call it.
				newFormat.push('[' + formatter(momentDate) + ']');
			} else {
				// Otherwise, add as a formatting string.
				newFormat.push(formatter);
			}
		} else {
			newFormat.push('[' + char + ']');
		}
	}
	// Join with [] between to separate characters, and replace
	// unneeded separators with static text.
	return momentDate.format(newFormat.join('[]'));
}

export const DateComponent = ({
	date,
	machineFormat = 'Y-m-d H:i:s',
	screenReaderFormat = 'F j, Y',
	visibleFormat = 'Y-m-d',
}) => {
	return (
		<time dateTime={formatDate(machineFormat, date)}>
			<span aria-hidden="true">{formatDate(visibleFormat, date)}</span>
			<span className="screen-reader-text">
				{formatDate(screenReaderFormat, date)}
			</span>
		</time>
	);
};

export const getDateByTimeZone = (date) => {
	let newDate = date;
	if (
		sublium_app_data &&
		sublium_app_data.hasOwnProperty('timezone') &&
		!isEmpty(sublium_app_data?.timezone)
	) {
		newDate = momentLib.utc(date).tz(sublium_app_data?.timezone);
	} else if (sublium_app_data && sublium_app_data.hasOwnProperty('gmt_offset')) {
		newDate = momentLib
			.utc(date)
			.utcOffset(parseFloat(sublium_app_data.gmt_offset));
	}

	return newDate;
};

export const getFormattedDate = (
	dateStrings = '',
	getString = false,
	modifyTimeByStoreTime = true
) => {
	const dateFormat = sublium_app_data.date_format;
	const dateString = modifyTimeByStoreTime
		? getDateByTimeZone(dateStrings)
		: dateStrings;
	const formattedDate = formatDate(dateFormat, dateString);
	if (formattedDate === 'Invalid date') {
		return null;
	}
	return !getString ? (
		<DateComponent date={dateString} visibleFormat={dateFormat} />
	) : (
		formattedDate
	);
};

export const periodCompares = {
	previous_period: __('Previous Period', 'sublium-subscriptions-for-woocommerce'),
	previous_year: __('Previous Year', 'sublium-subscriptions-for-woocommerce'),
	none: __('No Compare', 'sublium-subscriptions-for-woocommerce'),
	next_period: __('Next Period', 'sublium-subscriptions-for-woocommerce'),
	Next_year: __('Next Year', 'sublium-subscriptions-for-woocommerce'),
};

export const dateRangeOperators = {
	overall: __('All Time', 'sublium-subscriptions-for-woocommerce'),
	today: __('Today', 'sublium-subscriptions-for-woocommerce'),
	week: __('Week to Date', 'sublium-subscriptions-for-woocommerce'),
	last_7_days: __('Last 7 Days', 'sublium-subscriptions-for-woocommerce'),
	last_30_days: __('Last 30 Days', 'sublium-subscriptions-for-woocommerce'),
	month: __('Month to Date', 'sublium-subscriptions-for-woocommerce'),
	last_quarter: __('Last Quarter', 'sublium-subscriptions-for-woocommerce'),
	year: __('Year to Date', 'sublium-subscriptions-for-woocommerce'),
	last_year: __('Last Year', 'sublium-subscriptions-for-woocommerce'),
	specificDate: __('On Specific Date', 'sublium-subscriptions-for-woocommerce'),
	custom: __('Custom Date Range', 'sublium-subscriptions-for-woocommerce'),
	tomorrow: __('Tomorrow', 'sublium-subscriptions-for-woocommerce'),
	next_week: __('Next Week', 'sublium-subscriptions-for-woocommerce'),
	next_month: __('Next Month', 'sublium-subscriptions-for-woocommerce'),
	next_quarter: __('Next Quarter', 'sublium-subscriptions-for-woocommerce'),
	next_year: __('Next Year', 'sublium-subscriptions-for-woocommerce'),
};

export const getQueryForDate = ({
	period,
	before,
	after,
	compare = 'previous_period',
}) => {
	return {
		page: 'fkcrm',
		...(period === 'overall' ? { period: 'last_7_days' } : { period }),
		compare,
		...((period === 'custom' || period === 'specificDate') && {
			before: momentLib(before),
			after: momentLib(after),
		}),
	};
};

export const getCurrentDatesCustom = (query) => {
	if (
		isObject(query) &&
		(query.period === 'last_7_days' ||
			query.period === 'last_30_days' ||
			query.period === 'specificDate')
	) {
		let primaryStart;
		let primaryEnd;
		let secondaryStart;
		let secondaryEnd;
		if (query.period === 'specificDate') {
			primaryStart = query.after.startOf('day');
			primaryEnd = query.before.endOf('day');
			secondaryStart = primaryStart
				.clone()
				.subtract(1, 'days')
				.startOf('day');
			secondaryEnd = primaryEnd.clone().subtract(1, 'days').endOf('day');
		} else {
			let days = 0;
			switch (query.period) {
				case 'last_7_days':
					days = 6;
					break;
				case 'last_30_days':
					days = 29;
					break;
			}
			const { compare } = query;
			primaryStart = momentLib().startOf('day').subtract(days, 'days');
			primaryEnd = momentLib().endOf('day');

			if (compare === 'previous_period') {
				const daysDiff = primaryEnd.diff(primaryStart, 'days');
				secondaryEnd = primaryStart.clone().subtract(1, 'days');
				secondaryStart = secondaryEnd
					.clone()
					.subtract(daysDiff, 'days');
			} else {
				secondaryStart = primaryStart.clone().subtract(1, 'years');
				secondaryEnd = primaryEnd.clone().subtract(1, 'years');
			}
		}
		return {
			primary: {
				label: dateRangeOperators[query.period],
				range: getRangeLabel(primaryStart, primaryEnd),
				after: primaryStart,
				before: primaryEnd,
			},
			secondary: {
				label: periodCompares[query.compare],
				range: getRangeLabel(secondaryStart, secondaryEnd),
				after: secondaryStart,
				before: secondaryEnd,
			},
		};
	}
	return getCurrentDates(query);
};

export const getDateFilterText = (
	{ period = '', before = '', after = '' },
	showLabel
) => {
	if (showLabel) {
		return dateRangeOperators[period];
	}
	const res = getCurrentDatesCustom(
		getQueryForDate({
			period,
			before,
			after,
		})
	);
	const { primary } = res;
	switch (period) {
		case 'overall':
			return __('All Time', 'sublium-subscriptions-for-woocommerce');
		case 'today':
			return `${momentLib(Date.now()).format('MMM D, YYYY')}`;
		case 'specificDate':
			return `${momentLib(before).format('MMM D, YYYY')}`;
		case 'custom':
			return `${primary.range}`;
		default:
			return `${primary.range}`;
	}
};

export const getPrevDateFilterText = (
	{ period = '', before = '', after = '' },
	compare,
	showLabel,
	showBrackets = true
) => {
	const { secondary } = getCurrentDatesCustom(
		getQueryForDate({
			period,
			before,
			after,
			compare,
		})
	);

	if (showLabel) {
		switch (period) {
			case 'overall':
			case 'week':
				if (compare === 'previous_period') {
					return __('Previous Week', 'sublium-subscriptions-for-woocommerce');
				}
				break;
			case 'today':
				if (compare === 'previous_period') {
					return __('Yesterday', 'sublium-subscriptions-for-woocommerce');
				}
				break;
			default:
				return periodCompares[compare];
		}
	}

	return showBrackets ? `(${secondary.range})` : secondary.range;
};

export const getQueryForFutureDate = ({
	period,
	before,
	after,
	compare = 'next_period',
}) => {
	return {
		page: 'fkcrm',
		...(period === 'overall' ? { period: 'next_7_days' } : { period }),
		compare,
		...((period === 'custom' || period === 'specificDate') && {
			before: momentLib(before),
			after: momentLib(after),
		}),
	};
};

export const getFutureDatesCustom = (query) => {
	if (
		isObject(query) &&
		(query.period === 'next_7_days' ||
			query.period === 'next_30_days' ||
			query.period === 'specificDate')
	) {
		let primaryStart;
		let primaryEnd;
		let secondaryStart;
		let secondaryEnd;

		if (query.period === 'specificDate') {
			primaryStart = query.after.startOf('day');
			primaryEnd = query.before.endOf('day');
			secondaryStart = primaryStart.clone().add(1, 'days').startOf('day');
			secondaryEnd = primaryEnd.clone().add(1, 'days').endOf('day');
		} else {
			let days = 0;
			switch (query.period) {
				case 'next_7_days':
					days = 6;
					break;
				case 'next_30_days':
					days = 29;
					break;
			}
			const { compare } = query;
			primaryStart = momentLib().startOf('day').add(days, 'days');
			primaryEnd = momentLib().endOf('day');

			if (compare === 'next_period') {
				const daysDiff = primaryEnd.diff(primaryStart, 'days');
				secondaryEnd = primaryStart.clone().add(1, 'days');
				secondaryStart = secondaryEnd.clone().add(daysDiff, 'days');
			} else {
				secondaryStart = primaryStart.clone().add(1, 'years');
				secondaryEnd = primaryEnd.clone().add(1, 'years');
			}
		}
		return {
			primary: {
				label: dateRangeOperators[query.period],
				range: getRangeLabel(primaryStart, primaryEnd),
				after: primaryStart,
				before: primaryEnd,
			},
			secondary: {
				label: periodCompares[query.compare],
				range: getRangeLabel(secondaryStart, secondaryEnd),
				after: secondaryStart,
				before: secondaryEnd,
			},
		};
	}
	return getFutureDateRanges(query);
};

export const getDateFilterTextForFuture = (
	{ period = '', before = '', after = '' },
	showLabel
) => {
	if (showLabel) {
		return dateRangeOperators[period];
	}
	const res = getFutureDatesCustom(
		getQueryForFutureDate({
			period,
			before,
			after,
		})
	);
	const { primary } = res;
	switch (period) {
		case 'overall':
			return __('All Time', 'sublium-subscriptions-for-woocommerce');
		case 'today':
			return `${momentLib(Date.now()).format('MMM D, YYYY')}`;
		case 'specificDate':
			return `${momentLib(before).format('MMM D, YYYY')}`;
		case 'custom':
			return `${primary.range}`;
		default:
			return `${primary.range}`;
	}
};

export const getPrevDateFilterTextForFuture = (
	{ period = '', before = '', after = '' },
	compare,
	showLabel,
	showBrackets = true
) => {
	const { secondary } = getFutureDatesCustom(
		getQueryForFutureDate({
			period,
			before,
			after,
			compare,
		})
	);
	switch (period) {
		case 'overall':
		case 'week':
			if (compare === 'next_period') {
				return __('Next Week', 'sublium-subscriptions-for-woocommerce');
			}
			break;
		case 'today':
			if (compare === 'next_period') {
				return __('Tomorrow', 'sublium-subscriptions-for-woocommerce');
			}
			break;
		default:
			if (showLabel) {
				return periodCompares[compare];
			}
			return showBrackets ? `(${secondary.range})` : secondary.range;
	}
};

export const getInterval = ({ period, before, after }) => {
	switch (period) {
		case 'last_quarter':
		case 'last_year':
		case 'year':
			return 'month';
		case 'custom':
			const diff = momentLib(before).diff(momentLib(after), 'days');
			return diff < 45 ? 'day' : diff < 380 ? 'month' : 'year';
		default:
			return 'day';
	}
};

export function getAllowedIntervals(date) {
	const { before, after } = date;

	const startDate = new Date(after);
	const endDate = new Date(before);

	const diffTime = endDate - startDate;
	const diffDays = diffTime / (1000 * 60 * 60 * 24);

	const intervals = [];
	if (diffDays >= 1) intervals.push('day');
	if (diffDays >= 7) intervals.push('week');
	if (diffDays >= 30) intervals.push('month');
	if (diffDays >= 365) intervals.push('year');

	return !isEmpty(intervals) ? intervals : ['day'];
}
