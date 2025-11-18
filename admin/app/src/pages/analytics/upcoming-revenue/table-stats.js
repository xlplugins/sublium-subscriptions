/**
 * External dependencies
 */
import { get, find } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { TableCard, ToolTip } from 'SUBLIUM/components';
import { loadTableStats } from '../../components/analytics/utils';
import {
	analyticsDispatchers,
	analyticsSelectors,
} from 'SUBLIUM/store/features/analytics';
import { currencyFactory, getFormattedDate } from 'SUBLIUM/utils';

const TableStats = (props) => {
	const { filters, getSampleData, showSampleData, tooltip } = props;
	const { setData } = analyticsDispatchers();
	const { getData } = analyticsSelectors();
	const {
		loading = false,
		data = [],
		total = 100,
		limit = 25,
		offset = 0,
	} = getData('upcoming.table_stats') || {};
	const currentPage = parseInt(offset) / parseInt(limit) + 1;

	const periodFilter = get(
		find(filters, ({ filter }) => filter === 'period'),
		'data',
		{}
	);
	const { before, after } = periodFilter || {};

	const fetchData = (params = {}) => {
		// Always show sample data in lite mode
		setData('upcoming.table_stats', {
			data: getSampleData(),
			limit: 25,
			offset: 0,
			total: 25,
		});
	};

	useEffect(() => {
		fetchData();
	}, [before, after]);

	const headers = [
		{ key: 'date', label: __('Date', 'sublium-subscriptions-for-woocommerce') },
		{ key: 'orders', label: __('Upcoming Orders', 'sublium-subscriptions-for-woocommerce') },
		{ key: 'revenue', label: __('Upcoming Revenue', 'sublium-subscriptions-for-woocommerce') },
		{
			key: 'dunning',
			label: __('Undergoing Dunning', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'dunning_revenue',
			label: __('Potential Dunning Revenue', 'sublium-subscriptions-for-woocommerce'),
		},
	];

	const rows = data.map((item) => {
		return headers.map(({ key }) => {
			switch (key) {
				case 'date':
					return {
						display: getFormattedDate(get(item, key)),
						value: get(item, key),
					};
				case 'revenue':
				case 'dunning_revenue':
					return {
						display: currencyFactory.formatAmount(get(item, key)),
						value: get(item, key),
					};
				default:
					return {
						display: get(item, key),
						value: get(item, key),
					};
			}
		});
	});

	const onPageChange = (page) => {
		const newOffset = (page - 1) * limit;
		fetchData({ offset: newOffset });
	};

	const onQueryChange = (action) => {
		if (action !== 'per_page') {
			return () => {};
		}

		return onPerPageChange;
	};
	const onPerPageChange = (perPage) => {
		if (perPage !== limit) {
			fetchData({ limit: perPage, offset: 0 });
		}
	};

	return (
		<div className="fk-analytics__table-stats fk-mt-24 fk-border-1 fk-p-24 fk-br-12">
			<span className="fk-heading-2 fk-flex fk-g8">
				{__('Upcoming Revenue', 'sublium-subscriptions-for-woocommerce')}
				{tooltip ? (
					<ToolTip icon="info" toolTipText={tooltip} size="180" />
				) : null}
			</span>
			<TableCard
				rows={rows}
				headers={headers}
				query={{
					paged: currentPage,
				}}
				rowsPerPage={limit}
				totalRows={total}
				isLoading={loading}
				onPageChange={onPageChange}
				onQueryChange={onQueryChange}
				rowHeader={true}
			/>
		</div>
	);
};

export default TableStats;
