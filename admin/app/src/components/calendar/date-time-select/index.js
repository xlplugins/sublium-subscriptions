/**
 * External dependencies
 */
import moment from 'moment';
import classNames from 'classnames';
import { noop } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import DatePicker from '../date/date-picker';
import SelectControl from '../../select';
import { hours, minutes, TimePeriods } from 'SUBLIUM/components/utils/dates';

const DateTimeSelect = ({
	value,
	label = __('Date', 'sublium-subscriptions-for-woocommerce'),
	onChange = noop,
	className,
	disabled,
	format = 'YYYY-MM-DD HH:mm:ss',
	invalidDate = 'isAfter',
}) => {
	// Initialize the state with a single dateTime object
	const [dateTime, setDateTime] = useState({
		date: null,
		hour: '12',
		minute: '00',
		period: 'AM',
	});

	// Effect to initialize state from the `value` prop if provided
	useEffect(() => {
		if (value) {
			const parsedDateTime = moment(value, format);
			setDateTime({
				date: parsedDateTime.toDate(),
				hour: parsedDateTime.format('hh'),
				minute: parsedDateTime.format('mm'),
				period: parsedDateTime.format('A'),
			});
		}
	}, [value]);

	// Handler to update the dateTime state and trigger onChange
	const handleDateTimeChange = (field, newValue) => {
		if (disabled) {
			return;
		}
		const updatedDateTime = { ...dateTime, [field]: newValue };
		setDateTime(updatedDateTime);
		updateCombinedDateTime(updatedDateTime);
	};

	// Update combined date-time in the specified format and trigger onChange
	const updateCombinedDateTime = (updatedDateTime) => {
		const { date, hour, minute, period } = updatedDateTime;
		if (date && hour && minute) {
			const formattedDateTime = moment(date, 'DD/MM/YYYY')
				.hour(period === 'PM' ? +hour + 12 : +hour)
				.minute(minute)
				.second(0)
				.format(format);
			onChange(formattedDateTime);
		}
	};

	return (
		<div
			className={classNames(
				'fk-date-time-select fk-flex fk-g16',
				className,
				{
					'is-disabled': disabled,
				}
			)}
		>
			<DatePicker
				label={label}
				onUpdate={(date) => handleDateTimeChange('date', date.text)}
				text={
					dateTime.date && moment(dateTime.date).format('MM/DD/YYYY')
				}
				hasValue={false}
				showIcon={true}
				hideCompare={true}
				placeHolder={__('Select Date', 'sublium-subscriptions-for-woocommerce')}
				isBottom={true}
				dateFormat="DD/MM/YYYY"
				disabled={disabled}
				isInvalidDate={
					typeof invalidDate === 'function'
						? invalidDate
						: invalidDate
						? (date) => moment(date)[invalidDate](moment(), 'day')
						: () => false
				}
			/>

			<div className="fk-date-time-select__time-selectors fk-flex fk-g8 fk-align-end">
				<SelectControl
					label={__('Time', 'sublium-subscriptions-for-woocommerce')}
					selected={dateTime.hour}
					options={hours}
					onChange={(val) => handleDateTimeChange('hour', val)}
				/>
				<SelectControl
					selected={dateTime.minute}
					options={minutes}
					onChange={(val) => handleDateTimeChange('minute', val)}
				/>
				<SelectControl
					selected={dateTime.period}
					options={TimePeriods}
					onChange={(val) => handleDateTimeChange('period', val)}
				/>
			</div>
		</div>
	);
};

export default DateTimeSelect;
