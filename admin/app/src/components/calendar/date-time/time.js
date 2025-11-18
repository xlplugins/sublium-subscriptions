/**
 * External dependencies
 */
import classnames from 'classnames';
import { isInteger } from 'lodash';
import moment from 'moment';

/**
 * WordPress dependencies
 */
import {
	createElement,
	useState,
	useMemo,
	useEffect,
} from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import Button from '../../button';

/**
 * Module Constants
 */
const TIMEZONELESS_FORMAT = 'YYYY-MM-DDTHH:mm:ss';

const from12hTo24h = (hours, isPm) => {
	return isPm ? ((hours % 12) + 12) % 24 : hours % 12;
};

const UpdateOnBlurAsIntegerField = ({
	as,
	value,
	onUpdate,
	className,
	...props
}) => {
	function handleBlur(event) {
		const { target } = event;

		if (value === target.value) {
			return;
		}

		const parsedValue = parseInt(target.value, 10);

		// Run basic number validation on the input.
		if (
			!isInteger(parsedValue) ||
			(typeof props.max !== 'undefined' && parsedValue > props.max) ||
			(typeof props.min !== 'undefined' && parsedValue < props.min)
		) {
			// If validation failed, reset the value to the previous valid value.
			target.value = value;
		} else {
			// Otherwise, it's valid, call onUpdate.
			onUpdate(target.name, parsedValue);
		}
	}

	return createElement(as || 'input', {
		// Re-mount the input value to accept the latest value as the defaultValue.
		key: value,
		defaultValue: value,
		onBlur: handleBlur,
		className: classnames(
			'components-datetime__time-field-integer-field',
			className
		),
		...props,
	});
};

export const TimePicker = ({ is12Hour, currentTime, onChange }) => {
	const [date, setDate] = useState(() =>
		// Truncate the date at the minutes, see: #15495.
		moment(currentTime).startOf('minutes')
	);

	// Reset the state when currentTime changed.
	useEffect(() => {
		setDate(
			currentTime ? moment(currentTime).startOf('minutes') : moment()
		);
	}, [currentTime]);

	const { day, month, year, minutes, hours, am } = useMemo(
		() => ({
			day: date.format('DD'),
			month: date.format('MM'),
			year: date.format('YYYY'),
			minutes: date.format('mm'),
			hours: date.format(is12Hour ? 'hh' : 'HH'),
			am: date.format('H') <= 11 ? 'AM' : 'PM',
		}),
		[date, is12Hour]
	);

	function changeDate(newDate) {
		setDate(newDate);
		onChange(newDate.format(TIMEZONELESS_FORMAT));
	}

	const update = (name, value) => {
		let adjustedValue = value;
		if (name === 'hours' && is12Hour) {
			adjustedValue = from12hTo24h(value, am === 'PM');
		}

		// Clone the date and call the specific setter function according to `name`.
		const newDate = date.clone()[name](adjustedValue);
		changeDate(newDate);
	};

	const updateAmPm = (value) => {
		return () => {
			if (am === value) {
				return;
			}

			const parsedHours = parseInt(hours, 10);

			const newDate = date
				.clone()
				.hours(from12hTo24h(parsedHours, value === 'PM'));

			changeDate(newDate);
		};
	};

	const dayFormat = (
		<div className="components-datetime__time-field components-datetime__time-field-day">
			<UpdateOnBlurAsIntegerField
				aria-label={__('Day', 'sublium-subscriptions-for-woocommerce')}
				className="components-datetime__time-field-day-input"
				type="number"
				// The correct function to call in moment.js is "date" not "day".
				name="date"
				value={day}
				step={1}
				min={1}
				max={31}
				onUpdate={update}
			/>
		</div>
	);

	const monthFormat = (
		<div className="components-datetime__time-field components-datetime__time-field-month">
			<UpdateOnBlurAsIntegerField
				as="select"
				aria-label={__('Month', 'sublium-subscriptions-for-woocommerce')}
				className="components-datetime__time-field-month-select"
				name="month"
				value={month}
				// The value starts from 0, so we have to -1 when setting month.
				onUpdate={(key, value) => update(key, value - 1)}
			>
				<option value="01">
					{__('January', 'sublium-subscriptions-for-woocommerce')}
				</option>
				<option value="02">
					{__('February', 'sublium-subscriptions-for-woocommerce')}
				</option>
				<option value="03">{__('March', 'sublium-subscriptions-for-woocommerce')}</option>
				<option value="04">{__('April', 'sublium-subscriptions-for-woocommerce')}</option>
				<option value="05">{__('May', 'sublium-subscriptions-for-woocommerce')}</option>
				<option value="06">{__('June', 'sublium-subscriptions-for-woocommerce')}</option>
				<option value="07">{__('July', 'sublium-subscriptions-for-woocommerce')}</option>
				<option value="08">
					{__('August', 'sublium-subscriptions-for-woocommerce')}
				</option>
				<option value="09">
					{__('September', 'sublium-subscriptions-for-woocommerce')}
				</option>
				<option value="10">
					{__('October', 'sublium-subscriptions-for-woocommerce')}
				</option>
				<option value="11">
					{__('November', 'sublium-subscriptions-for-woocommerce')}
				</option>
				<option value="12">
					{__('December', 'sublium-subscriptions-for-woocommerce')}
				</option>
			</UpdateOnBlurAsIntegerField>
		</div>
	);

	const dayMonthFormat = is12Hour ? (
		<>
			{monthFormat}
			{dayFormat}
		</>
	) : (
		<>
			{dayFormat}
			{monthFormat}
		</>
	);

	return (
		<div className={classnames('fk-components-datetime__time')}>
			<fieldset>
				<legend className="components-datetime__time-legend invisible">
					{__('Date', 'sublium-subscriptions-for-woocommerce')}
				</legend>
				<div className="components-datetime__time-wrapper">
					{dayMonthFormat}

					<div className="components-datetime__time-field components-datetime__time-field-year">
						<UpdateOnBlurAsIntegerField
							aria-label={__('Year', 'sublium-subscriptions-for-woocommerce')}
							className="components-datetime__time-field-year-input"
							type="number"
							name="year"
							step={1}
							min={0}
							max={9999}
							value={year}
							onUpdate={update}
						/>
					</div>
				</div>
			</fieldset>

			<fieldset>
				<legend className="components-datetime__time-legend invisible">
					{__('Time', 'sublium-subscriptions-for-woocommerce')}
				</legend>
				<div className="components-datetime__time-wrapper">
					<div className="components-datetime__time-field components-datetime__time-field-time">
						<UpdateOnBlurAsIntegerField
							aria-label={__('Hours', 'sublium-subscriptions-for-woocommerce')}
							className="components-datetime__time-field-hours-input"
							type="number"
							name="hours"
							step={1}
							min={is12Hour ? 1 : 0}
							max={is12Hour ? 12 : 23}
							value={hours}
							onUpdate={update}
						/>
						<span
							className="components-datetime__time-separator"
							aria-hidden="true"
						>
							:
						</span>
						<UpdateOnBlurAsIntegerField
							aria-label={__('Minutes', 'sublium-subscriptions-for-woocommerce')}
							className="components-datetime__time-field-minutes-input"
							type="number"
							name="minutes"
							step={1}
							min={0}
							max={59}
							value={minutes}
							onUpdate={update}
						/>
					</div>
					{is12Hour && (
						<div className="components-datetime__time-field components-datetime__time-field-am-pm">
							<Button
								type={am === 'AM' ? 'primary' : 'secondary'}
								onClick={updateAmPm('AM')}
								className="components-datetime__time-am-button"
								label={__('AM', 'sublium-subscriptions-for-woocommerce')}
							></Button>
							<Button
								type={am === 'PM' ? 'primary' : 'secondary'}
								onClick={updateAmPm('PM')}
								className="components-datetime__time-pm-button"
								label={__('PM', 'sublium-subscriptions-for-woocommerce')}
							></Button>
						</div>
					)}
				</div>
			</fieldset>
		</div>
	);
};

export default TimePicker;
