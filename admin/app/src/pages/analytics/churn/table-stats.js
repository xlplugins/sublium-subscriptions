/**
 * External dependencies
 */
import { get, find } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { SelectControl, TableCard, ToolTip } from 'SUBLIUM/components';
import { loadTableStats } from '../../components/analytics/utils';
import {
	analyticsDispatchers,
	analyticsSelectors,
} from 'SUBLIUM/store/features/analytics';
import { currencyFactory } from 'SUBLIUM/utils';

const TableStats = (props) => {
	const { filters, page, section, getSampleData, showSampleData, tooltip } =
		props;
	const { setData } = analyticsDispatchers();
	const { getData } = analyticsSelectors();
	const [months, setMonths] = useState(12);
	const storeKey = `${page}.${section}`;
	const {
		loading = false,
		data = [],
		limit,
		offset,
		total,
	} = getData(storeKey) || {};
	const currentPage = parseInt(offset) / parseInt(limit) + 1;

	const periodFilter = get(
		find(filters, ({ filter }) => filter === 'period'),
		'data',
		{}
	);
	const { before, after } = periodFilter || {};

	const fetchData = (params = {}) => {
		// Always show sample data in lite mode
		setData(storeKey, {
			data: getSampleData(),
			limit: 25,
			offset: 0,
			total: 25,
		});
	};

	useEffect(() => {
		fetchData();
	}, [months, before, after]);

	const headers = [
		{ key: 'date', label: __('Subscription', 'sublium-subscriptions-for-woocommerce') },
		{ key: 'subscription', label: '' },
		...[...Array(parseInt(months))].map((_, index) => ({
			key: index,
			label: index,
		})),
	];

	const getAlpha = (value) => {
		const alpha = (parseFloat(value) / 100).toFixed(1);
		return Math.min(alpha, 1);
	};

	const rows = data.map((item) => {
		return headers.map(({ key }) => {
			switch (key) {
				case 'subscription':
					return {
						display: currencyFactory.formatAmount(get(item, key)),
						value: get(item, key),
					};
				case 'date':
					return {
						display: get(item, key),
						value: get(item, key),
					};
				default:
					return {
						display: (
							<span data-alpha={getAlpha(get(item, key) || 1)}>
								{get(item, key)}%
							</span>
						),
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
		<div className="fk-mt-24 fk-border-1 fk-p-24 fk-br-12 fk-analytics__cohort-table">
			<div className="fk-flex fk-space-between">
				<span className="fk-heading-2 fk-flex fk-g8">
					{__('Revenue Retention', 'sublium-subscriptions-for-woocommerce')}
					<span className="fk-text-2 fk-text-light">
						{__(
							' (Month Wise - Since Account Creation)',
							'sublium-subscriptions-for-woocommerce'
						)}
					</span>
					{tooltip ? (
						<ToolTip icon="info" toolTipText={tooltip} size="180" />
					) : null}
				</span>
				<SelectControl
					selected={months}
					options={[
						{
							key: '12',
							label: __('12 Months', 'sublium-subscriptions-for-woocommerce'),
						},
						{
							key: '24',
							label: __('24 Months', 'sublium-subscriptions-for-woocommerce'),
						},
						{
							key: '36',
							label: __('36 Months', 'sublium-subscriptions-for-woocommerce'),
						},
						{
							key: '48',
							label: __('48 Months', 'sublium-subscriptions-for-woocommerce'),
						},
						{
							key: '60',
							label: __('60 Months', 'sublium-subscriptions-for-woocommerce'),
						},
					]}
					className="fk-w-120"
					onChange={(val) => setMonths(val)}
				/>
			</div>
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
				key={`month-${months}`}
			/>
		</div>
	);
};

export default TableStats;
