/**
 * External dependencies
 */
import { get, isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useMemo, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */

import {
	getFilterObject,
	getLinkHref,
	SUBSCRIPTION_STATUS,
} from 'SUBLIUM/utils';
import PageHeader from '../../../components/header';
import {
	TableCard,
	FkCheckboxControl,
	EllipsisMenu,
	MenuItem,
	useFloatingActionsBar,
	ViewMoreList,
	Tag,
} from 'SUBLIUM/components';
import {
	SubscriptionsDispatchers,
	SubscriptionsSelectors,
} from 'SUBLIUM/store/features/subscriptions';
import './style.scss';
import Link from 'SUBLIUM/packages/navigation/link';
import { ActionItem } from './table-actions';
import { getColumns } from '../utils';
import ConfirmationModal from 'SUBLIUM/pages/components/confirmation-modal';
import { preferencesSelectors } from 'SUBLIUM/store/features/preferences';
import Reschedule from '../reschedule';
import useActions from '../actions';
import { updateQueryString } from 'SUBLIUM/packages/navigation';
import { getFormattedDateTime } from 'SUBLIUM/components/utils';
import { SubscriptionStatusTag } from 'SUBLIUM/pages/components/tags';

const SubscriptionsListing = ({ setHeader }) => {
	const title = __('Subscriptions', 'sublium-subscriptions-for-woocommerce');
	const {
		limit = 25,
		offset = 0,
		total = 0,
		search,
		subscriptionList = [],
		isLoading,
		filters,
		filterList,
	} = SubscriptionsSelectors();
	const currentPage = parseInt(offset) / parseInt(limit) + 1;

	const { fetchSubscriptions } = SubscriptionsDispatchers();
	const { getTableData } = preferencesSelectors();
	const tableData = getTableData('subscriptions');
	const [showReschedule, setShowReschedule] = useState(false);

	const fetchData = (params) => {
		fetchSubscriptions({
			limit,
			search,
			offset,
			filters: JSON.stringify(getFilterObject(filters)),
			...(isEmpty(filterList) && { filter_list: true }),
			...tableData.sort_data,
			...params,
		});
	};

	const { onConfirm, onClick } = useActions({
		fetchData,
		filters,
		search,
		tableData,
	});

	const subscriptionIds = useMemo(() => {
		const tempSc = {};
		if (Array.isArray(subscriptionList)) {
			for (const data of subscriptionList) {
				tempSc[data?.id] = data;
			}
		}
		return tempSc;
	}, [subscriptionList]);

	const {
		singleSelectProps,
		selectAllProps,
		floatingBarProps,
		resetSelection,
		selected: subscriptionsSelected,
	} = useFloatingActionsBar(subscriptionIds);

	// Returns the number of selected items in the list.
	const bulkActionCount = Object.keys(subscriptionsSelected).filter(
		(itemKey) => subscriptionsSelected[itemKey]
	).length;

	useEffect(() => {
		fetchData();
	}, []);

	useEffect(() => {
		if (setHeader) {
			setHeader(
				<PageHeader
					title={title}
					isLoading={false}
					count={total}
					countLoading={isLoading}
				/>
			);
		}
	}, [total, isLoading]);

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
			fetchData({ limit: perPage });
		}
	};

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
				label: __('Edit', 'sublium-subscriptions-for-woocommerce'),
				action: () =>
					updateQueryString({}, `/subscriptions/${item.id}/edit`),
			},
		];

		const status = parseInt(get(item, 'status', 0));
		if (
			![
				SUBSCRIPTION_STATUS.PENDING,
				SUBSCRIPTION_STATUS.ONHOLD,
				SUBSCRIPTION_STATUS.COMPLETED,
				SUBSCRIPTION_STATUS.CANCELLED,
				SUBSCRIPTION_STATUS.PENDING_CANCEL,
				SUBSCRIPTION_STATUS.DISPUTED,
			].includes(status)
		) {
			menuItems.push({
				label: __('Reschedule Order', 'sublium-subscriptions-for-woocommerce'),
				action: () => setShowReschedule(item),
			});
		}

		if (
			[
				SUBSCRIPTION_STATUS.CANCELLED,
				SUBSCRIPTION_STATUS.PENDING_CANCEL,
			].includes(status)
		) {
			menuItems.push({
				label: __('Resubscribe', 'sublium-subscriptions-for-woocommerce'),
				action: () => onClick('resubscribe', item.id),
			});
		}

		if (status === SUBSCRIPTION_STATUS.PAUSED) {
			menuItems.push({
				label: __('Resume', 'sublium-subscriptions-for-woocommerce'),
				action: () => onClick('resume', item.id),
			});
		}

		if (
			[
				SUBSCRIPTION_STATUS.ACTIVE,
				SUBSCRIPTION_STATUS.TRIALING,
				SUBSCRIPTION_STATUS.OVERDUE,
				SUBSCRIPTION_STATUS.UNPAID,
				SUBSCRIPTION_STATUS.PAUSED,
				SUBSCRIPTION_STATUS.PENDING_CANCEL,
			].includes(status)
		) {
			menuItems.push({
				label: __('Cancel', 'sublium-subscriptions-for-woocommerce'),
				action: () => onClick('cancel', item.id),
			});
		}

		if (
			[
				SUBSCRIPTION_STATUS.ACTIVE,
				SUBSCRIPTION_STATUS.OVERDUE,
				SUBSCRIPTION_STATUS.UNPAID,
				SUBSCRIPTION_STATUS.PENDING_CANCEL,
			].includes(status)
		) {
			menuItems.push({
				label: __('Pause', 'sublium-subscriptions-for-woocommerce'),
				action: () => onClick('pause', item.id),
			});
		}

		menuItems.push({
			label: __('Delete', 'sublium-subscriptions-for-woocommerce'),
			className: 'is-delete',
			action: () => onClick('delete', item.id),
		});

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

	const columnData = get(tableData, 'column_data', []);
	const columnsList = !isEmpty(columnData) ? columnData : getColumns();

	// Build headers using the same order as columnsList
	const allColumns = getColumns();
	const orderedColumns = columnsList
		.filter(({ status = true }) => status)
		.map(({ key }) => allColumns.find((col) => col.key === key))
		.filter(Boolean);

	const headers = [
		{
			key: 'menu',
			label: columnHeaderSticky(selectAllProps),
			cellClassName: 'fk-col-action fk-table-col-sticky fk-sticky-left',
		},
		{
			key: 'id',
			label: __('ID', 'sublium-subscriptions-for-woocommerce'),
			required: true,
			cellClassName:
				'fk-table-col-sticky fk-sticky-left is-subscription-id',
		},
		...orderedColumns,
	];

	const getSubscriptionInfo = (item) => {
		const username = get(item, 'contact.name', '');
		return (
			<div>
				<Link href={getLinkHref(`/subscriptions/${get(item, 'id')}`)}>
					{'#' + get(item, 'id') + ' '}
					{__('for', 'sublium-subscriptions-for-woocommerce') + ' '}
					{username}
				</Link>
			</div>
		);
	};

	const getRowData = (item) => {
		return {
			menu: {
				display: columnActions(item),
				value: '',
			},
			id: {
				display: getSubscriptionInfo(item),
				value: item.id,
			},
			contact: {
				display: get(item, 'contact.name', '-') || '-',
				value: item.contact,
			},
			frequency: {
				display: get(item, 'frequency', '-'),
				value: item.frequency,
			},
			created_at: {
				display: get(item, 'created_on')
					? getFormattedDateTime(get(item, 'created_on'))
					: '-',
				value: item.created_on,
			},
			next_payment_date: {
				display: get(item, 'next_payment')
					? getFormattedDateTime(get(item, 'next_payment'))
					: '-',
				value: item.next_payment,
			},
			last_payment_date: {
				display: get(item, 'last_order')
					? getFormattedDateTime(get(item, 'last_order'))
					: '-',
				value: item.last_order,
			},
			end_on: {
				display: get(item, 'end_on')
					? getFormattedDateTime(get(item, 'end_on'))
					: '-',
				value: item.end_on,
			},
			products: {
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
			totals: {
				display: (
					<span
						dangerouslySetInnerHTML={{
							__html: item.amount,
						}}
					/>
				),
				value: item.totals,
			},
			status: {
				display: <SubscriptionStatusTag status={item.status} />,
				value: item.status,
			},
			plan_type: {
				display: get(item, 'plan_label') ? (
					<Tag content={get(item, 'plan_label')} />
				) : (
					''
				),
				value: get(item, 'plan_label', '-'),
			},
			orders: {
				display: get(item, 'orders', '-'),
				value: '-',
			},
		};
	};

	const rows = subscriptionList.map((item) => {
		const rowData = getRowData(item);

		const columnValues = columnsList
			.filter(({ key, status = true }) => status)
			.map(({ key }) => rowData[key] || '-');

		return [rowData.menu, rowData.id, ...columnValues];
	});

	const getTable = () => {
		return (
			<TableCard
				headers={headers}
				rows={rows}
				isLoading={isLoading}
				rowsPerPage={limit}
				totalRows={total}
				onPageChange={onPageChange}
				onQueryChange={onQueryChange}
				query={{ paged: currentPage }}
				showMenu={false}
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
				className="fk-subscriptions-table"
			/>
		);
	};

	return (
		<div>
			{getTable()}
			{showReschedule && (
				<Reschedule
					onRequestClose={() => setShowReschedule(false)}
					data={showReschedule}
					fetchData={fetchData}
				/>
			)}
			<ConfirmationModal onConfirm={onConfirm} />
		</div>
	);
};

export default SubscriptionsListing;
