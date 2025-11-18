/* eslint-disable jsx-a11y/label-has-associated-control */
/**
 * External dependencies
 */
import classNames from 'classnames';
import moment from 'moment';
import { isEmpty } from 'lodash';

/**
 * Internal dependencies
 */
import DatePickerContent from './content';
import DropdownButton from '../../dropdown-button';
import Dropdown from '../../dropdown';
import './style.scss';
import {
	getFormattedDate,
	getSiteDateFormat,
	useOnClickOutside,
} from '../../utils';
import DateInput from '../input';
import { useRef, useState } from '@wordpress/element';

const DateRangeFilterPicker = ({
	disablePresets = false,
	hasValue,
	showIcon,
	onRangeSelect,
	dateQuery,
	dateRange,
	hideCompare,
	hideLabelFromVision = false,
	label = '',
	required = false,
	handleBlur = () => {},
	isBottom = false,
	error = '',
	isInvalidDate,
	isFuture,
}) => {
	const isValidSelection = (selectedTab) => {
		const { compare, after, before } = dateRange;
		if (selectedTab === 'custom') {
			return compare && after && before;
		}
		return true;
	};
	const [isOpen, setIsOpen] = useState(false);
	const nodeRef = useRef(null);
	const containerRef = useRef(null);

	// useOnClickOutside(nodeRef, () => {
	// 	setIsOpen(false);
	// 	if (isOpen) {
	// 		handleBlur();
	// 	}
	// });

	return (
		<div className="fk-range-filter">
			<div
				className={classNames('fk-range-filters-container', {
					'fk-presets-disable': disablePresets,
				})}
			>
				{label && hideLabelFromVision !== true ? (
					<span className={'fk-display-flex fk-flex-start fk-g4'}>
						<label>{label}</label>
					</span>
				) : (
					''
				)}
				<Dropdown
					popoverProps={{ align: 'start' }}
					reposition={true}
					position={['bottom', 'right', 'left', 'top']}
					className="fk-w-full"
					contentClassName="fk-date-range-filter-content"
					renderToggle={({ onToggle, isOpen }) => {
						return (
							<DateInput
								// value={text}
								// onChange={onInputChange}
								onChange={() => {}}
								// dateFormat={dateFormat}
								// inputLabel={
								// 	!isEmpty(dateRange) &&
								// 	dateRange.hasOwnProperty('after')
								// 		? [
								// 				`${getFormattedDate(moment(dateRange.after))} - ${getFormattedDate(
								// 					moment(dateRange.before)
								// 				)}`,
								// 			]
								// 		: ['Start Date ~ End Date']
								// }
								inputLabel={
									!isEmpty(dateRange) &&
									dateRange.hasOwnProperty('after')
										? [
												`${moment(
													dateRange.after
												).format(
													getSiteDateFormat()
												)} - ${moment(
													dateRange.before
												).format(getSiteDateFormat())}`,
											]
										: ['Start Date ~ End Date']
								}
								className="fk-date-range-value"
								error={error}
								containerRef={containerRef}
								focusOnMount={true}
								setIsOpen={onToggle}
								isOpen={isOpen}
								errorPosition="top center"
							/>
						);
					}}
					renderContent={({ onToggle }) => (
						<DatePickerContent
							hideCompare={hideCompare}
							// containerRef={containerRef}
							// isBottom={isBottom}
							onClose={() => onToggle()}
							after={
								dateRange.hasOwnProperty('after')
									? moment(dateRange.after)
									: null
							}
							before={moment(dateRange.before).endOf('day')}
							isValidSelection={isValidSelection}
							disablePresets={disablePresets}
							value={(data) => onRangeSelect(data)}
							dateQuery={dateQuery}
							isInvalidDate={isInvalidDate}
							isFuture={isFuture}
						/>
					)}
					// ref={popoverRef}
				/>
				{/* <Dropdown
					contentClassName="fk-filters-date-content is-from-bottom-only"
					expandOnMobile
					renderToggle={({ isOpen, onToggle }) => (
						<DropdownButton
							onClick={onToggle}
							isOpen={isOpen}
							labels={
								!isEmpty(dateRange) &&
								dateRange.hasOwnProperty('after')
									? [
											`${moment(dateRange.after).format(
												getFormattedDate()
											)} - ${moment(
												dateRange.before
											).format(getFormattedDate())}`,
										]
									: ['Start Date ~ End Date']
							}
							showIcon={showIcon}
							hasValue={hasValue}
						/>
					)}
					renderContent={({ onClose }) => (
						<DatePickerContent
							hideCompare={hideCompare}
							onClose={onClose}
							after={
								dateRange.hasOwnProperty('after')
									? moment(dateRange.after)
									: null
							}
							before={moment(dateRange.before).endOf('day')}
							isValidSelection={isValidSelection}
							disablePresets={disablePresets}
							value={(data) => onRangeSelect(data)}
							dateQuery={dateQuery}
						/>
					)}
				/> */}
			</div>
		</div>
	);
};

export default DateRangeFilterPicker;
