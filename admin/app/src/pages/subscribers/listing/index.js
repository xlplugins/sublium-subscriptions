/**
 * External dependencies
 */
import { get, isEmpty, size } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useMemo } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Wordpress dependencies
 */
import './style.scss';
import {
	subscribersDispatchers,
	subscribersSelectors,
} from '../../../store/features/subscribers';
import {
	EllipsisMenu,
	FkCheckboxControl,
	MenuItem,
	TableCard,
	Tag,
	useFloatingActionsBar,
	ViewMoreList,
} from 'SUBLIUM/components';
import { Link } from 'SUBLIUM/packages/navigation';
import { currencyFactory, getFilterObject, getLinkHref } from 'SUBLIUM/utils';
import { MenuDispatchers } from 'SUBLIUM/store/features/menu';
import PageHeader from '../../components/header';
import { getFormattedDateTime } from 'SUBLIUM/components/utils';
import { ActionItem } from './table-actions';
import { columns } from './utils';
import { preferencesSelectors } from 'SUBLIUM/store/features/preferences';
import useActions from './actions';
import ConfirmationModal from '../../components/confirmation-modal';

const title = __('Subscribers', 'sublium-subscriptions-for-woocommerce');
const SubscribersListing = ({ setHeader }) => {
	const { setActive } = MenuDispatchers();
	const {
		subscribersList,
		total,
		limit,
		offset,
		filters,
		search,
		isLoading,
		filterList,
	} = subscribersSelectors();
	const { fetchSubscribers, reset } = subscribersDispatchers();
	const { getTableData } = preferencesSelectors();

	const tableData = getTableData('subscribers', 'joined_date');
	const columnData = get(tableData, 'column_data', []);
	const columnsList = !isEmpty(columnData) ? columnData : columns;

	const currentPage = parseInt(offset) / parseInt(limit) + 1;

	const fetchData = (params) => {
		fetchSubscribers({
			limit,
			offset,
			filters: JSON.stringify(getFilterObject(filters)),
			...(isEmpty(filterList) && { filter_list: true }),
			search,
			...tableData.sort_data,
			...params,
		});
	};

	const { onClick, onConfirm } = useActions({
		fetchData,
		tableData,
		search,
		filters,
	});

	useEffect(() => {
		setActive('subscribers');
		fetchData();

		return () => {
			reset();
		};
	}, []);

	useEffect(() => {
		if (setHeader) {
			setHeader(
				<PageHeader
					title={title}
					count={total}
					countLoading={isLoading}
				/>
			);
		}
	}, [total, isLoading]);

	const subscriberIds = useMemo(() => {
		const tempSc = {};
		if (Array.isArray(subscribersList)) {
			for (const data of subscribersList) {
				tempSc[data?.id] = data;
			}
		}
		return tempSc;
	}, [subscribersList]);

	const {
		singleSelectProps,
		selectAllProps,
		floatingBarProps,
		resetSelection,
		selected: subscribersSelected,
	} = useFloatingActionsBar(subscriberIds);

	const bulkActionCount = Object.keys(subscribersSelected).filter(
		(itemKey) => subscribersSelected[itemKey]
	).length;

	const columnHeaderSticky = (selectProps) => {
		return (
			<div className="fk-flex fk-g16">
				<FkCheckboxControl
					type="checkbox"
					checked={false}
					onChange={() => {}}
					{...selectProps}
				/>
				<span className="fk-visibility-hidden">
					{__('Dot', 'sublium-subscriptions-for-woocommerce')}
				</span>
			</div>
		);
	};

	const columnActions = (item) => {
		const menuItems = [
			{
				label: __('Delete', 'sublium-subscriptions-for-woocommerce'),
				className: 'is-delete',
				action: () => onClick('delete', item.id),
			},
		];
		return (
			<div className="fk-flex fk-g16">
				<FkCheckboxControl
					type="checkbox"
					checked={false}
					{...singleSelectProps[item.id]}
				/>
				<EllipsisMenu
					popoverProps={{ align: 'start' }}
					renderContent={({ onToggle }) => (
						<>
							{menuItems.map((menuItem, index) => (
								<MenuItem
									key={index}
									isClickable
									onInvoke={() => {
										menuItem.action();
										onToggle();
									}}
									className={menuItem.className}
								>
									{menuItem.label}
								</MenuItem>
							))}
						</>
					)}
				/>
			</div>
		);
	};

	// Build headers using the same order as columnsList
	const orderedColumns = columnsList
		.filter(({ status = true }) => status)
		.map(({ key }) => columns.find((col) => col.key === key))
		.filter(Boolean);

	const headers = [
		{
			key: 'menu',
			label: columnHeaderSticky(selectAllProps),
			cellClassName: 'fk-col-action fk-table-col-sticky fk-sticky-left',
		},
		...orderedColumns,
	];

	const getRowData = (item) => {
		return {
			menu: {
				display: columnActions(item),
				value: '',
			},
			name: {
				display: (
					<Link
						href={getLinkHref(
							`/subscriptions/subscribers/${item.id}`
						)}
					>
						{get(item, 'name', '-')}
					</Link>
				),
				value: item.id,
			},
			subscriptions: {
				display: !isEmpty(get(item, 'subscription_id'))
					? size(get(item, 'subscription_id'))
					: '-',
				value: get(item, 'subscription_id'),
			},
			email: {
				display: get(item, 'email', '-'),
				value: item.email,
			},
			joined_date: {
				display: get(item, 'joined_date')
					? getFormattedDateTime(get(item, 'joined_date'))
					: '-',
				value: item.joined_date,
			},
			last_order_date: {
				display: get(item, 'last_order_date')
					? getFormattedDateTime(get(item, 'last_order_date'))
					: '-',
				value: item.last_order_date,
			},
			next_renewal_date: {
				display: get(item, 'next_renewal_date')
					? getFormattedDateTime(get(item, 'next_renewal_date'))
					: '-',
				value: item.next_renewal_date,
			},
			status: {
				display: (
					<Tag
						content={
							parseInt(get(item, 'status')) === 1
								? __('Active', 'sublium-subscriptions-for-woocommerce')
								: __('Inactive', 'sublium-subscriptions-for-woocommerce')
						}
						type={
							parseInt(get(item, 'status')) === 1
								? 'success'
								: 'default'
						}
					/>
				),
				value: get(item, 'status'),
			},
			revenue: {
				display: get(item, 'revenue')
					? currencyFactory.formatAmount(get(item, 'revenue'))
					: '-',
				value: get(item, 'revenue', '-') || '-',
			},
			renewals_count: {
				display: get(item, 'renewals_count') || '-',
				value: item.renewals_count,
			},
			items: {
				display: !isEmpty(item.products) ? (
					<ViewMoreList
						items={item.products.map((data) => ({
							key: data.id,
							label: data.name,
						}))}
					/>
				) : (
					'-'
				),
				value: item.products,
			},
		};
	};

	const rows = subscribersList.map((item) => {
		const rowData = getRowData(item);

		const columnValues = columnsList
			.filter(({ key, status = true }) => status)
			.map(({ key }) => rowData[key] || '-');

		return [rowData.menu, ...columnValues];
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
		<div className={'fk-subscribers-page'}>
			<TableCard
				rows={rows}
				headers={headers}
				query={{
					paged: currentPage,
				}}
				rowsPerPage={limit}
				totalRows={total}
				isLoading={isLoading}
				onPageChange={onPageChange}
				onQueryChange={onQueryChange}
				rowHeader={true}
				// actions={actions}
				actions={
					<ActionItem
						{...{
							bulkActionCount,
							floatingBarProps,
							resetSelection,
							fetchData,
						}}
					/>
				}
			/>
			<ConfirmationModal onConfirm={onConfirm} />
		</div>
	);
};

export default SubscribersListing;
