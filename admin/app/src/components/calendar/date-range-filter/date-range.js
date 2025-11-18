/**
 * External dependencies
 */
import moment from 'moment';
import { DayPickerRangeController } from 'react-dates';
import { isEmpty, partial } from 'lodash';
import classnames from 'classnames';

/**
 * Wordpress dependencies
 */
import { useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import DateInput from '../input';
import SVGIcon from '../../svg-icon';
import { phrases } from '../utils';
import Button from '../../button';
import { validateDateInputForRange } from '../../utils';

// Blur event sources
const CONTAINER_DIV = 'container';

const DateRange = ({
	after,
	before,
	focusedInput,
	afterText,
	beforeText,
	afterError,
	beforeError,
	shortDateFormat,
	isViewportMobile,
	isInvalidDate,
	onUpdate,
	value,
	onClose,
	isFuture = false,
}) => {
	const [lastCurrentMonth, setLastCurrentMonth] = useState(moment());
	const nodeRef = useRef();

	const onDatesChange = ({ startDate, endDate }) => {
		onUpdate({
			after: startDate,
			before: endDate,
			afterText: startDate ? startDate.format('MM/DD/YYYY') : '',
			beforeText: endDate ? endDate.format('MM/DD/YYYY') : '',
			afterError: null,
			beforeError: null,
		});
	};

	const onFocusChange = (newFocusedInput) => {
		onUpdate({
			focusedInput: !newFocusedInput ? 'startDate' : newFocusedInput,
		});
	};

	const onInputChange = (input, event) => {
		const targetValue = event.target.value;
		const { date, error } = validateDateInputForRange(
			input,
			targetValue,
			before,
			after,
			'MM/DD/YYYY'
		);
		onUpdate({
			[input]: date,
			[input + 'Text']: targetValue,
			[input + 'Error']: targetValue.length > 0 ? error : null,
		});
	};

	const setInitialVisibleMonth = (isDoubleCalendar, beforeVal) => () => {
		const visibleDate = beforeVal || moment();
		if (isDoubleCalendar) {
			return visibleDate.clone().subtract(1, 'month');
		}
		return visibleDate;
	};

	const keepFocusInside = () => {
		const focusRegion = nodeRef.current.querySelector(
			'.DayPicker_focusRegion'
		);
		focusRegion.focus();
	};

	const handlePrevMonthClick = (newCurrentMonth) => {
		setLastCurrentMonth(moment(newCurrentMonth).add(1, 'month'));
	};

	const handleNextMonthClick = (newCurrentMonth) => {
		setLastCurrentMonth(moment(newCurrentMonth).add(1, 'month'));
	};

	const isDoubleCalendar = true;
	const lastDateOfMonth = moment().format('MM');

	return (
		<div
			className={classnames('fk-calendar fk-date-range-calender', {
				'is-mobile': isViewportMobile,
			})}
		>
			<div className="fk-calendar-inputs">
				<DateInput
					value={afterText}
					onChange={partial(onInputChange, 'after')}
					dateFormat={'MM/DD/YYYY'}
					inputLabel={'Start Date'}
					error={afterError}
					describedBy={`Date input describing a selected date range's start date in format ${shortDateFormat}`}
					onFocus={() => onFocusChange('startDate')}
				/>
				<div className="fk-calendar-inputs-to">{'to'}</div>
				<DateInput
					value={beforeText}
					onChange={partial(onInputChange, 'before')}
					dateFormat={'MM/DD/YYYY'}
					inputLabel={'End Date'}
					error={beforeError}
					describedBy={`Date input describing a selected date range's end date in format ${shortDateFormat}`}
					onFocus={() => onFocusChange('endDate')}
				/>
			</div>
			<div
				className="fk-date-picker-container fk-calendar-react-dates"
				ref={nodeRef}
				onBlur={partial(keepFocusInside, CONTAINER_DIV)}
				tabIndex={-1}
			>
				<DayPickerRangeController
					onPrevMonthClick={handlePrevMonthClick}
					onNextMonthClick={handleNextMonthClick}
					navNext={
						lastCurrentMonth.format('MM') === lastDateOfMonth ? (
							<span className="fk-cursor-text">
								<SVGIcon
									height={16}
									width={16}
									icon={'angle-right'}
									color={'#9A9898'}
								/>
							</span>
						) : (
							<SVGIcon
								height={16}
								width={16}
								icon={'angle-right'}
								color={'#323232'}
							/>
						)
					}
					navPrev={
						<SVGIcon
							height={16}
							width={16}
							icon={'angle-left'}
							color={'#323232'}
						/>
					}
					onDatesChange={onDatesChange}
					onFocusChange={onFocusChange}
					focusedInput={focusedInput}
					startDate={after}
					endDate={before}
					orientation={'horizontal'}
					numberOfMonths={isDoubleCalendar ? 2 : 1}
					isOutsideRange={(date) => {
						return isInvalidDate && isInvalidDate(date.toDate());
					}}
					maxDate={isFuture ? undefined : moment().endOf('month')}
					minimumNights={0}
					hideKeyboardShortcutsPanel
					noBorder
					initialVisibleMonth={setInitialVisibleMonth(
						isDoubleCalendar,
						before
					)}
					phrases={phrases}
				/>
			</div>
			<div className="fk-date-picker-actions">
				<Button
					disabled={isEmpty(afterText) || isEmpty(beforeText)}
					className={
						isEmpty(afterText) || isEmpty(beforeText)
							? 'fk-no-ripple'
							: ''
					}
					dataValue="updateBtn"
					onClick={() => {
						const data = {
							after: afterText,
							before: beforeText,
						};
						value(data);
						onClose();
					}}
					type="primary"
					label={__('Done', 'sublium-subscriptions-for-woocommerce')}
				></Button>
			</div>
		</div>
	);
};

export default DateRange;
