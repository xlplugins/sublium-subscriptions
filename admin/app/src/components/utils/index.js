/**
 * External dependencies
 */
import { get, isEmpty, join } from 'lodash';
import moment from 'moment-timezone';
import momentLib from 'moment';

/**
 * Wordpress dependencies
 */
import {
	useEffect,
	createContext,
	useCallback,
	useRef,
	useLayoutEffect,
} from '@wordpress/element';
import { __ } from '@wordpress/i18n';

export const numberKFormatter = (num, digits = 1) => {
	const lookup = [
		{ value: 1, symbol: '' },
		{ value: 1e3, symbol: 'k' },
		{ value: 1e6, symbol: 'M' },
	];
	const rx = /\.0+$|(\.[0-9]*[1-9])0+$/;
	num = Math.abs(num); // Work with the absolute value of the number

	// Handle numbers less than 1 but greater than 0 explicitly
	if (num > 0 && num < 1) {
		return num.toFixed(digits).replace(rx, '$1');
	}

	const item = lookup
		.slice()
		.reverse()
		.find(function (itm) {
			return num >= itm.value;
		});

	// Return the formatted number, including the negative sign if needed
	return item
		? (num / item.value).toFixed(digits).replace(rx, '$1') + item.symbol
		: '0';
};

export const getStoreCurrency = () =>
	sublium_app_data && sublium_app_data.currency
		? sublium_app_data.currency
		: 'USD';

export const getDateByTimeZone = (date) => {
	let newDate = date;
	if (
		sublium_app_data &&
		sublium_app_data.hasOwnProperty('timezone') &&
		!isEmpty(sublium_app_data?.timezone)
	) {
		newDate = moment?.utc(date)?.tz(sublium_app_data?.timezone);
	} else if (
		sublium_app_data &&
		sublium_app_data.hasOwnProperty('gmt_offset')
	) {
		newDate = moment
			.utc(date)
			.utcOffset(parseFloat(sublium_app_data.gmt_offset));
	}

	return newDate;
};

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

export const DATE_TIME_FORMAT = 'YYYY-MM-DD HH:mm:ss';

export const getSiteDateFormat = () => {
	return sublium_app_data && sublium_app_data.hasOwnProperty('date_format')
		? phpToMoment(sublium_app_data.date_format)
		: DATE_TIME_FORMAT;
};

export function phpToMoment(str) {
	const replacements = {
		d: 'DD',
		D: 'ddd',
		j: 'D',
		l: 'dddd',
		N: 'E',
		S: 'o',
		w: 'e',
		z: 'DDD',
		W: 'W',
		F: 'MMMM',
		m: 'MM',
		M: 'MMM',
		n: 'M',
		t: '', // no equivalent
		L: '', // no equivalent
		o: 'YYYY',
		Y: 'YYYY',
		y: 'YY',
		a: 'a',
		A: 'A',
		B: '', // no equivalent
		g: 'h',
		G: 'H',
		h: 'hh',
		H: 'HH',
		i: 'mm',
		s: 'ss',
		u: 'SSS',
		e: 'zz', // deprecated since Moment.js 1.6.0
		I: '', // no equivalent
		O: '', // no equivalent
		P: '', // no equivalent
		T: '', // no equivalent
		Z: '', // no equivalent
		c: '', // no equivalent
		r: '', // no equivalent
		U: 'X',
	};

	return str
		.split('')
		.map((chr) => (chr in replacements ? replacements[chr] : chr))
		.join('');
}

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
		formatDate(dateFormat, dateStrings)
	);
};

export const getFormattedDateTime = (
	dateStrings,
	getString = false,
	modifyTimeByStoreTime = false,
	format = true
) => {
	const dateFormat = sublium_app_data.date_format;
	const timeFormat = sublium_app_data.time_format;
	const dateString = modifyTimeByStoreTime
		? getDateByTimeZone(dateStrings)
		: dateStrings;

	const formattedDate = dateString;
	if (format) {
		formatDate(dateFormat + ' ' + timeFormat, dateString);
	}
	if (formattedDate === 'Invalid date') {
		return null;
	}
	return !getString ? (
		<DateComponent
			date={dateString}
			visibleFormat={dateFormat + ' ' + timeFormat}
		/>
	) : (
		formatDate(dateFormat + ' ' + timeFormat, dateStrings)
	);
};

export function useOnClickOutside(ref, handler) {
	useEffect(() => {
		const listener = (event) => {
			// Do nothing if clicking ref's element or descendent elements
			if (!ref.current || ref.current.contains(event.target)) {
				return;
			}
			handler(event);
		};

		const scrollListener = (event) => {
			// Only trigger if scroll is not inside the ref container
			if (!ref.current || !ref.current.contains(event.target)) {
				handler(event);
			}
		};

		document.addEventListener('mousedown', listener);
		document.addEventListener('touchstart', listener);
		document.addEventListener('scroll', scrollListener, true);
		return () => {
			document.removeEventListener('mousedown', listener);
			document.removeEventListener('touchstart', listener);
			document.removeEventListener('scroll', scrollListener, true);
		};
	}, [ref, handler]);
}

let _decodeTextArea;

export function decodeEntities(html) {
	// Not a string, or no entities to decode.
	if ('string' !== typeof html || -1 === html.indexOf('&')) {
		return html;
	}

	// Create a textarea for decoding entities, that we can reuse.
	if (undefined === _decodeTextArea) {
		if (
			document.implementation &&
			document.implementation.createHTMLDocument
		) {
			_decodeTextArea = document.implementation
				.createHTMLDocument('')
				.createElement('textarea');
		} else {
			_decodeTextArea = document.createElement('textarea');
		}
	}

	_decodeTextArea.innerHTML = html;
	const decoded = _decodeTextArea.textContent;
	_decodeTextArea.innerHTML = '';

	return /** @type {string} */ (decoded);
}

export const filterOption = (options, searchValue) => {
	let updatedList = [];
	updatedList = options?.filter(
		(val) =>
			typeof val?.label !== 'object' &&
			val?.label?.toLowerCase()?.includes(searchValue?.toLowerCase())
	);
	if (isEmpty(updatedList)) {
		updatedList = [
			{
				key: 'no-result',
				label: `No result found ${searchValue}`,
			},
		];
	}
	return updatedList;
};

export const SnackBarContext = createContext(null);

export function validateDateInputForRange(type, value, before, after, format) {
	const date = toMoment(format, value);

	if (!date) {
		return {
			date: null,
			error: dateValidationMessages.invalid,
		};
	}

	if (momentLib().isBefore(date, 'day')) {
		return {
			date: null,
			error: dateValidationMessages.future,
		};
	}

	if (type === 'after' && before && date.isAfter(before, 'day')) {
		return {
			date: null,
			error: dateValidationMessages.startAfterEnd,
		};
	}

	if (type === 'before' && after && date.isBefore(after, 'day')) {
		return {
			date: null,
			error: dateValidationMessages.endBeforeStart,
		};
	}

	return {
		date,
	};
}

export const isoDateFormat = 'YYYY-MM-DD';

export function toMoment(format, str) {
	if (moment.isMoment(str)) {
		return str.isValid() ? str : null;
	}

	if (typeof str === 'string') {
		const date = momentLib(str, [isoDateFormat, format], true);
		return date.isValid() ? date : null;
	}

	throw new Error('toMoment requires a string to be passed as an argument');
}

export const dateValidationMessages = {
	invalid: __('Invalid date', 'sublium-subscriptions-for-woocommerce'),
	future: __('Select a date in the past', 'sublium-subscriptions-for-woocommerce'),
	startAfterEnd: __(
		'Start date must be before end date',
		'woocommerce-admin'
	),
	endBeforeStart: __(
		'Start date must be before end date',
		'woocommerce-admin'
	),
};

export function useFocusOnMount(focusOnMount = 'firstElement') {
	const focusOnMountRef = useRef(focusOnMount);

	/**
	 * Sets focus on a DOM element.
	 *
	 * @param {HTMLElement} target The DOM element to set focus to.
	 * @return {void}
	 */
	const setFocus = (target) => {
		target.focus({
			// When focusing newly mounted dialogs,
			// the position of the popover is often not right on the first render
			// This prevents the layout shifts when focusing the dialogs.
			preventScroll: true,
		});
	};

	/** @type {import('react').MutableRefObject<ReturnType<setTimeout> | undefined>} */
	const timerId = useRef();

	useEffect(() => {
		focusOnMountRef.current = focusOnMount;
	}, [focusOnMount]);

	useEffect(() => {
		return () => {
			if (timerId.current) {
				clearTimeout(timerId.current);
			}
		};
	}, []);

	return useCallback((node) => {
		if (!node || focusOnMountRef.current === false) {
			return;
		}

		if (node.contains(node.ownerDocument?.activeElement ?? null)) {
			return;
		}

		if (focusOnMountRef.current === 'firstElement') {
			timerId.current = setTimeout(() => {
				const firstTabbable = focus?.tabbable?.find(node)[0];

				if (firstTabbable) {
					setFocus(/** @type {HTMLElement} */ (firstTabbable));
				}
			}, 0);

			return;
		}

		setFocus(node);
	}, []);
}

function assignRef(ref, value) {
	if (typeof ref === 'function') {
		ref(value);
	} else if (ref && ref.hasOwnProperty('current')) {
		/* eslint-disable jsdoc/no-undefined-types */
		/** @type {import('react').MutableRefObject<T>} */ (ref).current =
			value;
		/* eslint-enable jsdoc/no-undefined-types */
	}
}

export function useMergeRefs(refs) {
	const element = useRef();
	const isAttached = useRef(false);
	const didElementChange = useRef(false);
	/* eslint-disable jsdoc/no-undefined-types */
	/* eslint-enable jsdoc/no-undefined-types */
	const previousRefs = useRef([]);
	const currentRefs = useRef(refs);

	// Update on render before the ref callback is called, so the ref callback
	// always has access to the current refs.
	currentRefs.current = refs;

	// If any of the refs change, call the previous ref with `null` and the new
	// ref with the node, except when the element changes in the same cycle, in
	// which case the ref callbacks will already have been called.
	useLayoutEffect(() => {
		if (didElementChange.current === false && isAttached.current === true) {
			refs.forEach((ref, index) => {
				const previousRef = previousRefs.current[index];
				if (ref !== previousRef) {
					assignRef(previousRef, null);
					assignRef(ref, element.current);
				}
			});
		}

		previousRefs.current = refs;
	}, refs);

	// No dependencies, must be reset after every render so ref callbacks are
	// correctly called after a ref change.
	useLayoutEffect(() => {
		didElementChange.current = false;
	});

	// There should be no dependencies so that `callback` is only called when
	// the node changes.
	return useCallback((value) => {
		// Update the element so it can be used when calling ref callbacks on a
		// dependency change.
		assignRef(element, value);

		didElementChange.current = true;
		isAttached.current = value !== null;

		// When an element changes, the current ref callback should be called
		// with the new element and the previous one with `null`.
		const refsToAssign = value ? currentRefs.current : previousRefs.current;

		// Update the latest refs.
		for (const ref of refsToAssign) {
			assignRef(ref, value);
		}
	}, []);
}

function isDev() {
	return (
		typeof process !== 'undefined' &&
		process.env &&
		process.env.NODE_ENV !== 'production'
	);
}

export function warning(message) {
	if (!isDev()) {
		return;
	}

	// eslint-disable-next-line no-console
	console.warn(message);

	try {
		throw Error(message);
	} catch (x) {
		// do nothing
	}
}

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

export const joinIgnoreEmpty = (array, separator) =>
	join(
		array.filter((val) => !isEmpty(val)),
		separator
	);

export const getNameInitials = (fName, lName) => {
	fName = !!fName ? fName : '';
	lName = !!lName ? lName : '';
	const name = joinIgnoreEmpty(
		[fName.split(' ')[0], lName.split(' ')[0]],
		' '
	);
	return name
		.split(' ')
		.map((part) => (part.length > 0 ? part[0].toUpperCase() : ''))
		.join('');
};

export const isValidEmail = (email) => {
	const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
	return emailRegex.test(email);
};

export const showSubliumWizard = () => {
	return parseInt(get(sublium_app_data, 'sublium_wcs_menu_status', 0)) === 0;
};
