/* eslint-disable jsx-a11y/label-has-associated-control */
/* eslint-disable @wordpress/i18n-translator-comments */
/**
 * External dependencies
 */
// import 'core-js/features/object/assign';
// import 'core-js/features/array/from';
import { __, sprintf } from '@wordpress/i18n';
import { useEffect, useRef, useState } from '@wordpress/element';
import moment from 'moment';
import classNames from 'classnames';
import { isEmpty } from 'lodash';

/**
 * Internal dependencies
 */
import DateInput from '../input';
import { default as SingleDatePicker } from './date';
import '../style.scss';
import { dateValidationMessages, toMoment } from '../../utils';
import { useOnClickOutside } from 'SUBLIUM/utils';

const DatePicker = (props) => {
	const {
		text,
		dateFormat,
		error,
		isInvalidDate = () => false,
		placeHolder = __('Select Date', 'sublium-subscriptions-for-woocommerce'),
		hasValue = false,
		hideLabelFromVision = false,
		label = '',
		required = false,
		handleBlur = () => {},
		isBottom = false,
		disabled,
	} = props;
	const [isOpen, setIsOpen] = useState(false);

	const onDateChange = (dateString) => {
		const { onUpdate } = props;
		const date = moment(dateString);
		onUpdate({
			date,
			text: dateString ? date.format(dateFormat) : '',
			error: null,
		});
		setIsOpen(false);
		if (isEmpty(dateString)) {
			handleBlur();
		}
	};

	const onInputChange = (event) => {
		const value = event.target.value;
		const date = toMoment(dateFormat, value);
		const error = date ? null : dateValidationMessages.invalid;

		props.onUpdate({
			date,
			text: value,
			error: value.length > 0 ? error : null,
		});
	};

	const nodeRef = useRef(null);
	const containerRef = useRef(null);
	useOnClickOutside(nodeRef, () => {
		setIsOpen(false);
		if (isOpen) {
			handleBlur();
		}
	});

	useEffect(() => {
		window.addEventListener(
			'scroll',
			(event) => {
				if (event?.target?.dataset?.value === 'modal') {
					setIsOpen(false);
					if (isOpen) {
						handleBlur();
					}
				}
			},
			true
		);
	}, []);

	return (
		<div
			className={classNames('fk-specific-date', {
				'fk-has-value': hasValue,
			})}
		>
			{label && hideLabelFromVision !== true && (
				<span className={'fk-display-flex fk-flex-start fk-g4'}>
					<label>{label}</label>
				</span>
			)}
			<div className="fk_w_full" ref={nodeRef}>
				<SingleDatePicker
					containerRef={containerRef}
					isBottom={isBottom}
					isOpen={isOpen}
					currentDate={text === null ? null : text}
					onChange={(value) => onDateChange(value)}
					isInvalidDate={isInvalidDate}
					setIsOpen={setIsOpen}
					dateFormat={dateFormat}
					toggler={({ isOpen, onToggle }) => (
						<DateInput
							value={text || ''}
							onChange={onInputChange}
							dateFormat={dateFormat}
							label={__('Choose a date', 'sublium-subscriptions-for-woocommerce')}
							error={error}
							describedBy={sprintf(
								__(
									'Date input describing a selected date in format %s',
									'sublium-subscriptions-for-woocommerce'
								),
								dateFormat
							)}
							containerRef={containerRef}
							focusOnMount={true}
							setIsOpen={() => onToggle()}
							isOpen={isOpen}
							errorPosition="top center"
							placeHolder={placeHolder}
							disabled={disabled}
						/>
					)}
				/>
			</div>
		</div>
	);
};

export default DatePicker;
