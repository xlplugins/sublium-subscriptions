/**
 * External dependencies
 */
import { find, get } from 'lodash';
import moment from 'moment';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { apiService } from 'SUBLIUM/api/apiServices';
import { getCurrentDatesCustom, getQueryForDate } from 'SUBLIUM/utils';

export const DATE_TIME_FORMAT = 'YYYY-MM-DD HH:mm:ss';
export const DATE_FORMAT = 'YYYY-MM-DD';

const fetchData = async ({ section, signal, params, page }) => {
	try {
		return await apiService(
			`/v1/${page}/${section}`,
			'GET',
			null,
			params,
			// null,
			signal
		);
	} catch (e) {
		console.log(e);
		throw e;
	}
};

const getFilters = ({ filters }) => {
	const periodFilter = get(
		find(filters, ({ filter }) => filter === 'period'),
		'data',
		{}
	);
	const compare = get(
		find(filters, ({ filter }) => filter === 'compare'),
		'data',
		'none'
	);

	const { period, before, after } = periodFilter;
	const { secondary: secondaryDate } = getCurrentDatesCustom(
		getQueryForDate({ period, before, after, compare })
	);

	const secondaryParams = filters.map((filter) => {
		if (filter.filter === 'period') {
			return {
				...filter,
				data: {
					after:
						period === 'overall'
							? moment(new Date(0)).format(DATE_TIME_FORMAT)
							: secondaryDate.after.format(DATE_TIME_FORMAT),
					before: secondaryDate.before
						.endOf('day')
						.format(DATE_TIME_FORMAT),
				},
			};
		}
		return filter;
	});
	return {
		primaryFilters: JSON.stringify(filters),
		secondaryFilters: JSON.stringify(secondaryParams),
	};
};

let overviewAbortControl = new AbortController();
export const loadOverviewData = async ({ filters, setData, page, section }) => {
	try {
		setData({ loading: true });
		overviewAbortControl.abort();
		overviewAbortControl = new AbortController();

		const { primaryFilters, secondaryParams } = getFilters({
			filters,
		});
		const data = await fetchData({
			signal: overviewAbortControl.signal,
			params: { filters: primaryFilters, secondaryParams },
			section,
			page,
		});
		setData({
			loading: false,
			data: data.items,
		});
	} catch (error) {
		setData({ loading: false, error });
	}
};

let chartAbortController = new AbortController();
export const loadChartData = async ({
	filters,
	setData,
	interval,
	page,
	section,
}) => {
	try {
		setData({ loading: true });
		chartAbortController.abort();
		chartAbortController = new AbortController();
		const data = await fetchData({
			signal: chartAbortController.signal,
			params: { filters: JSON.stringify(filters), interval },
			page,
			section,
		});
		setData({ loading: false, data: data.items });
	} catch (error) {
		setData({ loading: false, error });
	}
};

let tableStatsAbortController = new AbortController();
export const loadTableStats = async ({
	filters,
	setData,
	page,
	section,
	limit,
	offset,
	...params
}) => {
	try {
		setData({ loading: true });
		tableStatsAbortController.abort();
		tableStatsAbortController = new AbortController();
		const { items, total, ...rest } = await fetchData({
			signal: tableStatsAbortController.signal,
			params: {
				filters: JSON.stringify(filters),
				limit,
				offset,
				...params,
			},
			section,
			page,
		});
		setData({
			loading: false,
			data: items,
			total,
			limit: rest.limit,
			offset: rest.offset,
		});
	} catch (error) {
		setData({ loading: false, error });
	}
};

let pieChartAbortController = new AbortController();
export const loadPieChartData = async ({ filters, setData, page, section }) => {
	try {
		setData({ loading: true });
		pieChartAbortController.abort();
		pieChartAbortController = new AbortController();
		const data = await fetchData({
			signal: pieChartAbortController.signal,
			params: { filters: JSON.stringify(filters) },
			page,
			section,
		});
		setData({ loading: false, data: data.items });
	} catch (error) {
		setData({ loading: false, error });
	}
};
