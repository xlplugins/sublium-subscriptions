/**
 * External dependencies
 */
import { isEmpty, get } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useCallback, useMemo } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import {
	TableCard,
	FkCheckboxControl,
	EllipsisMenu,
	MenuItem,
	useFloatingActionsBar,
} from 'SUBLIUM/components';
import { logsSelectors, logsDispatchers } from 'SUBLIUM/store/features/logs';
import ConfirmationModal from 'SUBLIUM/pages/components/confirmation-modal';
import { getColumns } from './utils';
import { ActionItem } from './table-actions';
import useActions from '../actions';
import { getLinkHref } from 'SUBLIUM/utils';
import './style.scss';
import { Link } from 'SUBLIUM/packages/navigation';
import { getFormattedDateTime } from 'SUBLIUM/components/utils';

const LogsListing = ({ setHeader }) => {
	const title = __('Activity Logs', 'sublium-subscriptions-for-woocommerce');
	const { fetchLogs } = logsDispatchers();
	const { logsList, isLoading, limit, offset, total, search } = logsSelectors();

	const currentPage = Math.floor(offset / limit) + 1;

	const fetchData = useCallback(
		(params = {}) => {
			const queryParams = {
				limit: params.limit || limit,
				offset: params.offset !== undefined ? params.offset : offset,
				search: params.search !== undefined ? params.search : search,
			};
			fetchLogs(queryParams);
		},
		[limit, offset, search]
	);

	useEffect(() => {
		fetchData();
	}, []);

	const { onClick, onConfirm } = useActions({ fetchData });

	const logIds = useMemo(() => {
		const tempLogs = {};
		if (Array.isArray(logsList)) {
			for (const data of logsList) {
				tempLogs[data?.filename] = data;
			}
		}
		return tempLogs;
	}, [logsList]);

	const {
		singleSelectProps,
		selectAllProps,
		floatingBarProps,
		resetSelection,
		selected: logsSelected,
	} = useFloatingActionsBar(logIds);

	// Returns the number of selected items in the list.
	const bulkActionCount = Object.keys(logsSelected).filter(
		(itemKey) => logsSelected[itemKey]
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
				label: __('View', 'sublium-subscriptions-for-woocommerce'),
				action: () => onClick('view', item.filename, item),
			},
			{
				label: __('Export', 'sublium-subscriptions-for-woocommerce'),
				action: () => onClick('export', item.filename, item),
			},
			{
				label: __('Delete', 'sublium-subscriptions-for-woocommerce'),
				className: 'is-delete',
				action: () => onClick('delete', item.filename, item),
			},
		];

		return (
			<div className="fk-flex fk-g16">
				<FkCheckboxControl
					type="checkbox"
					checked={false}
					{...singleSelectProps[item.filename]}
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

	const headers = [
		{
			key: 'menu',
			label: columnHeaderSticky(selectAllProps),
			cellClassName: 'fk-col-action fk-table-col-sticky fk-sticky-left',
		},
		{
			key: 'name',
			label: __('Log Name', 'sublium-subscriptions-for-woocommerce'),
			required: true,
			cellClassName: 'fk-table-col-sticky fk-sticky-left is-log-name',
		},
		...getColumns().filter(({ key }) => key !== 'name'),
	];

	const getLogInfo = (item) => {
		return (
			<div>
				<Link href={getLinkHref(`/settings/logs/${item.filename}`)}>
					{item.name}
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
			name: {
				display: getLogInfo(item),
				value: item.name,
			},
			size: {
				display: item.size || '-',
				value: item.size,
			},
            created: {
				display: item.created ? getFormattedDateTime(item.created) : '-',
				value: item.created,
			},
			modified: {
				display: item.modified ? getFormattedDateTime(item.modified) : '-',
				value: item.modified,
			},
		};
	};

	const columnsList = getColumns();

	const rows = logsList.map((item) => {
		const rowData = getRowData(item);

		const columnValues = columnsList
			.filter(({ key }) => key !== 'name')
			.map(({ key }) => rowData[key] || '-');

		return [rowData.menu, rowData.name, ...columnValues];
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
		<div className="fk-logs-listing">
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
				className="fk-logs-table"
			/>
			<ConfirmationModal onConfirm={onConfirm} />
		</div>
	);
};

export default LogsListing;

