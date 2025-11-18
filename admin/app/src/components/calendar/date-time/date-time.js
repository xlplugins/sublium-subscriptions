/**
 * External dependencies
 */
import 'react-dates/initialize';
import { noop } from 'lodash';

/**
 * WordPress dependencies
 */
import { useRef, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { default as DatePicker } from '../date/date';
import { default as TimePicker } from './time';

export { DatePicker, TimePicker };
import '../style.scss';
import { __ } from '@wordpress/i18n';
import Button from '../../button';
import usePositionToPlacement from 'SUBLIUM/components/select/utils/usePosition';
import classNames from 'classnames';
import moment from 'moment';

const DateTime = ({
	currentDate,
	is12Hour,
	isInvalidDate,
	onMonthPreviewed = noop,
	onChange,
	events,
	type,
	onClose = () => {},
	containerRef,
	isOpen,
	isBottom = false,
	isPopover = true,
	showActions = true,
}) => {
	const nodeRef = useRef();
	const momentDate = currentDate ? moment(currentDate) : moment();

	const [activeDate, setActiveDate] = useState(
		momentDate.format('YYYY-MM-DDTHH:mm:ss')
	);

	const onChangeFunc = (data) => {
		setActiveDate(data);
		onChange(data);
	};

	const listStyle = usePositionToPlacement(containerRef, nodeRef, isOpen);

	return (
		<div
			className={classNames('fk-components-datetime', {
				isBottom,
				'is-popover': isPopover,
			})}
			style={isBottom || isPopover ? null : listStyle}
			ref={nodeRef}
		>
			<TimePicker
				currentTime={activeDate}
				onChange={onChangeFunc}
				is12Hour={is12Hour}
			/>
			<DatePicker
				currentDate={activeDate}
				onChange={onChangeFunc}
				isInvalidDate={isInvalidDate}
				events={events}
				onMonthPreviewed={onMonthPreviewed}
				hastimePicker={true}
			/>
			{showActions && (
				<div
					className={
						'fk_text_right fk-display-flex fk-flex-end gap-16'
					}
				>
					<Button
						type="tertiary"
						className="fk-modal-cancel-btn"
						onClick={(e) => {
							e.stopPropagation();
							onClose();
						}}
						label={__('Cancel', 'sublium-subscriptions-for-woocommerce')}
					></Button>
					<Button
						className="fk-pop-button fk-no-rippple"
						onClick={(e) => {
							e.stopPropagation();
							onClose();
							onChange(activeDate);
						}}
						type="primary"
						label={__('Update', 'sublium-subscriptions-for-woocommerce')}
					></Button>
				</div>
			)}
		</div>
	);
};

export default DateTime;
