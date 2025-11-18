/**
 * External dependencies
 */
import moment from 'moment';
import 'react-dates/initialize';

/**
 * Wordpress dependencies
 */
import { useRef, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import DateRange from './date-range';
import { getFormattedDate, getSiteDateFormat } from '../../utils';

const DatePickerContent = ({
	period,
	compare,
	before,
	after,
	onClose,
	value,
	isInvalidDate,
	isFuture = false,
}) => {
	const [state, setState] = useState(() => {
		return {
			period,
			compare,
			before,
			after,
			focusedInput: 'startDate',
			afterText: formatDate(after, getSiteDateFormat()),
			beforeText: formatDate(before, getSiteDateFormat()),
			afterError: null,
			beforeError: null,
		};
	});

	const controlsRef = useRef();

	function formatDate(date, format) {
		if (
			date &&
			date._isAMomentObject &&
			typeof date.format === 'function'
		) {
			return date.format(format);
		}
		return '';
	}

	const onUpdate = (update) => {
		setState((prevState) => ({ ...prevState, ...update }));
	};

	const isFutureDate = (dateString) => {
		return moment().isBefore(moment(dateString), 'day');
	};

	return (
		<DateRange
			after={state.after}
			before={state.before}
			onUpdate={onUpdate}
			isInvalidDate={isInvalidDate ? isInvalidDate : isFutureDate}
			focusedInput={state.focusedInput}
			afterText={state.afterText}
			beforeText={state.beforeText}
			afterError={state.afterError}
			beforeError={state.beforeError}
			shortDateFormat={getFormattedDate()}
			losesFocusTo={controlsRef.current}
			onClose={() => onClose()}
			value={(data) => value(data)}
			isFuture={isFuture}
		/>
	);
};

export default DatePickerContent;
