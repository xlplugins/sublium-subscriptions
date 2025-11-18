/**
 * External dependencies
 */
import moment from 'moment';
import { after, isEmpty, size } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useRef } from '@wordpress/element';

/**
 * Internal dependencies
 */
import DatePicker from '../../calendar/date/date-picker';
import DateRangeFilterPicker from '../../calendar/date-range-filter';
import { getQuery } from '../../utils/packages/navigation';
import { DATE_TIME_FORMAT, getSiteDateFormat } from '../../utils';
import { getCurrentDates } from '../../utils/dates';
import { getFutureDateRanges } from '../../utils/dates/future-dates';

const DateFilter = (props) => {
	const { value, rule, setData, isFuture = false } = props;
	const mountRef = useRef(true);

	const query = getQuery();

	const getDateQuery = (queryVal) => {
		queryVal.compare = isFuture ? 'next_year' : 'previous_year';
		const { primary } = isFuture
			? getFutureDateRanges(queryVal)
			: getCurrentDates(queryVal);
		return {
			primary,
		};
	};

	useEffect(() => {
		if (!isEmpty(rule) && rule !== 'specificDate' && rule !== 'custom') {
			query.period = rule;
			const { primary } = getDateQuery(query);
			setData({
				before: primary.before.format(DATE_TIME_FORMAT),
				after: primary.after.format(DATE_TIME_FORMAT),
			});
		} else if (!mountRef.current) {
			setData('');
		}
		if (mountRef.current) {
			mountRef.current = false;
		}
	}, [rule]);

	const invalidDate = isFuture ? 'isBefore' : 'isAfter';
	return (
		<>
			{rule !== 'specificDate' && rule !== 'custom' && <div></div>}
			{rule === 'specificDate' && (
				<DatePicker
					onUpdate={(val) => {
						setData({
							before: moment(val.text)
								.endOf('day')
								.format(DATE_TIME_FORMAT),
							after: moment(val.text)
								.startOf('day')
								.format(DATE_TIME_FORMAT),
						});
					}}
					text={
						value && value.before
							? moment(value.before).format('MM/DD/YYYY')
							: null
					}
					hasValue={false}
					showIcon={true}
					hideCompare={true}
					placeHolder={'Select Date'}
					isBottom={true}
					isInvalidDate={(date) =>
						moment(date)[invalidDate](moment(), 'day')
					}
				/>
			)}
			{rule === 'custom' && (
				<DateRangeFilterPicker
					key={JSON.stringify(query)}
					dateRange={
						size(value)
							? {
									after: moment(value.after).format(
										'YYYY-MM-DD hh:mm:ss'
									),
									before: moment(value.before).format(
										'YYYY-MM-DD hh:mm:ss'
									),
								}
							: {
									...(isFuture
										? {
												after: moment().format(
													'YYYY-MM-DD 00:00:00'
												),
											}
										: {
												before: moment().format(
													'YYYY-MM-DD 23:59:59'
												),
											}),
								}
					}
					hasValue={!isEmpty(value)}
					onRangeSelect={(val) => {
						setData({
							after: moment(val.after).format(
								'YYYY-MM-DD 00:00:00'
							),
							before: moment(val.before).format(
								'YYYY-MM-DD 23:59:59'
							),
						});
					}}
					isoDateFormat={getSiteDateFormat()}
					hideCompare={true}
					showIcon={true}
					isInvalidDate={(date) =>
						moment(date)[invalidDate](moment(), 'day')
					}
					isFuture={isFuture}
				/>
			)}
		</>
	);
};

export default DateFilter;
