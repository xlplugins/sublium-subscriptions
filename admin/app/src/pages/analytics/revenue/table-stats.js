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
import { TableCard, Tag, ToolTip } from 'SUBLIUM/components';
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
		limit,
		offset,
		total,
	} = getData('revenue.table_stats') || {};
	const currentPage = parseInt(offset) / parseInt(limit) + 1;

	const periodFilter = get(
		find(filters, ({ filter }) => filter === 'period'),
		'data',
		{}
	);
	const { before, after } = periodFilter || {};

	const fetchData = (params = {}) => {
		// Always show sample data in lite mode
		setData('revenue.table_stats', {
			data: getSampleData(),
			limit: 25,
			total: 25,
			offset: 0,
		});
	};

	useEffect(() => {
		fetchData();
	}, [before, after]);

	const headers = [
		{ key: 'date', label: __('Date', 'sublium-subscriptions-for-woocommerce') },
		{ key: 'trials', label: __('Trials', 'sublium-subscriptions-for-woocommerce') },
		{ key: 'new_orders', label: __('New Orders', 'sublium-subscriptions-for-woocommerce') },
		{ key: 'renewals', label: __('Renewals', 'sublium-subscriptions-for-woocommerce') },
		{ key: 'upgrades', label: __('Upgrades', 'sublium-subscriptions-for-woocommerce') },
		{ key: 'resubscribed', label: __('Resubscribed', 'sublium-subscriptions-for-woocommerce') },
		{
			key: 'refunds',
			label: __('Refunds', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'disputes',
			label: __('Disputes', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'net_change',
			label: (
				<div className="fk-flex fk-g8 fk-relative">
					{__('Net Change', 'sublium-subscriptions-for-woocommerce')}{' '}
					<ToolTip
						icon="info"
						toolTipText={__(
							'New Order + Upgrades + Renewal - Refund - Disputes',
							'sublium-subscriptions-for-woocommerce'
						)}
						size="180"
						positionAlign="end"
					/>
				</div>
			),
			cellClassName: 'fk-table-col-sticky fk-sticky-right',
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
				case 'net_change':
					return {
						display: (
							<Tag
								type={
									parseInt(get(item, key)) < 0
										? 'danger'
										: 'success'
								}
								content={currencyFactory.formatAmount(
									get(item, key)
								)}
							/>
						),
						value: get(item, key),
					};
				default:
					return {
						display: (
							<>
								{currencyFactory.formatAmount(
									get(item, `${key}.amount`)
								)}
								&nbsp;
								<span className="fk-text-light">
									({get(item, `${key}.count`)})
								</span>
							</>
						),
						value: get(item, `${key}.count`),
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
				{__('Revenue Growth', 'sublium-subscriptions-for-woocommerce')}
				<span className="fk-text-2 fk-text-light">
					{__(' (Revenue & Count)', 'sublium-subscriptions-for-woocommerce')}
				</span>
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
