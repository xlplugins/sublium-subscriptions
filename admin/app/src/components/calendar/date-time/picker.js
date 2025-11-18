/* eslint-disable jsx-a11y/label-has-associated-control */
/* eslint-disable @wordpress/i18n-translator-comments */
/**
 * External dependencies
 */
import { __, sprintf } from '@wordpress/i18n';
import { useRef } from '@wordpress/element';
import classNames from 'classnames';

/**
 * Internal dependencies
 */
import DateInput from '../input';
import '../style.scss';
import DateTime from './date-time';
import { Dropdown } from 'SUBLIUM/components';
import moment from 'moment';
import { isEmpty } from 'lodash';

const DateTimePicker = (props) => {
	const {
		currentDate,
		disabled,
		dateFormat,
		error,
		isInvalidDate = () => false,
		hasValue = false,
		is12Hour,
		onChange,
		events,
		hideLabelFromVision = false,
		label = '',
		handleBlur = () => {},
		isBottom = false,
		isPopover = true,
		showActions = false,
	} = props;

	const containerRef = useRef(null);

	const getDateTimePicker = ({ onToggle }) => (
		<DateTime
			currentDate={currentDate}
			is12Hour={is12Hour}
			isInvalidDate={isInvalidDate}
			onClose={() => onToggle()}
			onChange={(val) => {
				onChange(val);
				onToggle();
			}}
			containerRef={containerRef}
			events={events}
			type={'picker'}
			isBottom={isBottom}
			isPopover={isPopover}
			showActions={showActions}
		/>
	);

	return (
		<div
			className={classNames('fk-specific-date', {
				'fk-has-value': hasValue,
			})}
			tabIndex={0}
			onBlur={() => handleBlur()}
		>
			<div className="fk_w_full fk-date-time-container">
				{label && hideLabelFromVision !== true ? (
					<span className={'fk-display-flex fk-flex-start fk-g4'}>
						<label>{label}</label>
					</span>
				) : (
					''
				)}
				<Dropdown
					position={
						isBottom
							? ['top', 'bottom', 'left', 'right']
							: ['bottom', 'left', 'right', 'top']
					}
					popoverProps={{ align: 'start', reposition: true }}
					renderToggle={({ isOpen, onToggle }) => (
						<DateInput
							disabled={disabled}
							value={
								isEmpty(currentDate)
									? ''
									: moment(currentDate).format(
											'YYYY-MM-DD HH:mm:ss'
										)
							}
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
							aria-expanded={isOpen}
							focusOnMount={false}
							errorPosition="top center"
							placeHolder={__('Select date time', 'sublium-subscriptions-for-woocommerce')}
							setIsOpen={onToggle}
							containerRef={containerRef}
							isOpen={isOpen}
						/>
					)}
					renderContent={getDateTimePicker}
				/>
			</div>
		</div>
	);
};

export default DateTimePicker;
