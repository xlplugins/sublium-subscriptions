/**
 * External dependencies
 */
import { get, isEmpty, uniqBy } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import {
	activityDispatchers,
	activitySelectors,
} from 'SUBLIUM/store/features/activity';
import {
	Button,
	ExportInfo,
	Filters,
	Placeholder,
	Search,
	SVGIcon,
	TableCard,
	TableSorting,
} from 'SUBLIUM/components';
import { Link } from 'SUBLIUM/packages/navigation';
import {
	fkSetSiteTitle,
	getFilterObject,
	getLinkHref,
	scrollToTop,
} from 'SUBLIUM/utils';
import PageHeader from 'SUBLIUM/pages/components/header';
import { getSortableColumns } from './utils';
import useUpdatePreferences from 'SUBLIUM/hooks/use-update-preferences';
import { preferencesSelectors } from 'SUBLIUM/store/features/preferences';
import { getFormattedDateTime } from 'SUBLIUM/components/utils';
import {
	ConfirmationDispatchers,
	ConfirmationSelectors,
} from 'SUBLIUM/store/features/confirmation';
import ConfirmationModal from 'SUBLIUM/pages/components/confirmation-modal';
import getActivitySampleData from './sample-data';
import { UpgradeProOverlay } from 'SUBLIUM/components/upgrade-pro';
import { getProLink } from 'SUBLIUM/utils';

const title = __('Activity Logs', 'sublium-subscriptions-for-woocommerce');

/**
 * Reusable Activity Logs Table component
 *
 * @param {Object} props - Component props
 * @param {string} props.type - Type of activity logs: 'subscription' | 'subscriber' | 'all'
 * @param {number|string} props.id - ID of the subscription or subscriber (required when type is not 'all')
 * @param {boolean} props.showHeader - Whether to show the page header
 * @param {Function} props.setHeader - Function to set header in parent component
 * @param {boolean} props.hideSubscriptionColumn - Whether to hide the subscription column
 * @param {boolean} props.shouldFetch - Whether to fetch data (default: true)
 * @param {Function} props.onFetched - Callback when data is fetched
 * @param {Array} props.extraFilters - Extra filters to add to the query
 */
const ActivityLogsTable = ({
	type = 'all',
	id = null,
	showHeader = true,
	setHeader = null,
	hideSubscriptionColumn = false,
	shouldFetch = true,
	onFetched = null,
	extraFilters = [],
}) => {
	const showSampleData = true;
	const {
		activityList,
		total,
		limit,
		offset,
		filters,
		search,
		isLoading,
		filterList,
		exportData,
		isFirstLoading,
	} = activitySelectors();
	const { fetchActivity, setFilters, setExportData, setActivity } =
		activityDispatchers();
	const { update } = useUpdatePreferences();

	const { confirmationData } = ConfirmationSelectors();
	const { setConfirmationData } = ConfirmationDispatchers();

	const { getTableData } = preferencesSelectors();
	const tableData = getTableData('activity');
	const exportAction = () => {}

	const currentPage = parseInt(offset) / parseInt(limit) + 1;

	const fetchData = (params = {}) => {
		// Always show sample data in lite mode
		const sampleData = getActivitySampleData(25);
		setActivity({
			data: sampleData,
			loading: false,
			filterList: sampleData.filterList,
			filters:
				typeof params?.filters === 'string'
					? JSON.parse(params?.filters || '[]')
					: params?.filters,
		});
	};

	useEffect(() => {
		if (showHeader && !setHeader) {
			fkSetSiteTitle(title);
		}
		if (shouldFetch) {
			fetchData();
			if (onFetched) {
				onFetched();
			}
		}
	}, []);

	useEffect(() => {
		if (setHeader) {
			setHeader(
				<PageHeader
					title={title}
					count={total}
					countLoading={isLoading}
					isLoading={false}
				/>
			);
		}
	}, [total, isLoading, setHeader]);

	// Build headers based on configuration
	const headerDefinitions = {
		action_text: {
			key: 'action_text',
			label: __('Activity', 'sublium-subscriptions-for-woocommerce'),
			cellClassName: 'is-activity',
		},
		activity_by: {
			key: 'activity_by',
			label: __('Activity By', 'sublium-subscriptions-for-woocommerce'),
		},
		subscription_id: {
			key: 'subscription_id',
			label: __('Subscription', 'sublium-subscriptions-for-woocommerce'),
			cellClassName: 'is-subscription-id',
			hidden: hideSubscriptionColumn || type === 'subscription',
		},
		created_at: {
			key: 'created_at',
			label: __('Date', 'sublium-subscriptions-for-woocommerce'),
			cellClassName: 'is-date',
		},
		msg: {
			key: 'msg',
			label: __('Message', 'sublium-subscriptions-for-woocommerce'),
			cellClassName: 'is-sub-msg',
		},
	};

	// Define column order based on page type
	const columnOrder =
		type === 'subscriber'
			? ['action_text', 'activity_by', 'subscription_id', 'created_at', 'msg']
			: ['action_text', 'subscription_id', 'created_at', 'activity_by', 'msg'];

	const allHeaders = columnOrder.map((key) => headerDefinitions[key]);

	// Filter out hidden headers
	const headers = allHeaders.filter((header) => !header.hidden);

	const getSubscriptionInfo = (item) => {
		const username = get(item, 'subscriber.name', '');
		// Always show sample data in lite mode (no links)
		return (
			<div className="fk-link">
				{'#' + get(item, 'subscription_id') + ' '}
				{type !== 'subscriber' && username !== '' && __('for', 'sublium-subscriptions-for-woocommerce') + ' ' + username}
			</div>
		);
	};

	const rows = activityList.map((item) => {
		return headers.map(({ key }) => {
			switch (key) {
				case 'created_at':
					return {
						display: getFormattedDateTime(get(item, key)) || '-',
						value: get(item, key),
					};
				case 'id':
				case 'subscription_id':
					return {
						display: get(item, key)
							? getSubscriptionInfo(item)
							: '-',
						value: get(item, key),
					};
				case 'msg':
					let message = get(item, 'activity_text', '-');
					const userName = get(item, 'contact.name', '');
					const userType = get(item, 'user_type', '');
					if (message && parseInt(userType) === 2 && userName) {
						message = `${message} ${__('by', 'sublium-subscriptions-for-woocommerce')} <a href="/wp-admin/user-edit.php?user_id=${item.user_id}" target="_blank" rel="noopener noreferrer">${userName}</a>`;
					}
					return {
						display: (
							<div
								dangerouslySetInnerHTML={{
									__html: message || '-',
								}}
							/>
						),
						value: message || '-',
					};
				case 'activity_by':
					let actBy = get(item, 'user_type_label', '');
					return {
						display: actBy,
						value: get(item, 'user_id', '-') || '-',
					};
				default:
					return {
						display: get(item, key) || '-',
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
	const onConfirm = () => {
		if (confirmationData.key === 'export') {
			exportAction('activity', {
				filters: !isEmpty(getFilterObject(filters))
					? JSON.stringify(
							getFilterObject(
								uniqBy([...filters, ...extraFilters], 'filter')
							)
						)
					: JSON.stringify(
							getFilterObject(uniqBy([...extraFilters], 'filter'))
						),
				search,
				...tableData.sort_data,
				column_data: tableData.column_data,
			});
		}
	};

	const getLoadingState = () => (
		<div
			className="table-action-loading fk-w-full"
			key="table-action-palceholder"
		>
			<div className="fk-flex fk-space-between">
				<Placeholder h={36} w={200} br={8} />
				<Placeholder h={36} w={200} br={8} />
			</div>
			<div className="fk-flex fk-g8 fk-mt-16">
				{[...Array(4)].map((_, i) => (
					<Placeholder h={24} w={80} br={20} key={`filter-${i}`} />
				))}
			</div>
		</div>
	);

	const actions =
		isFirstLoading && !showSampleData
			? [getLoadingState({ key: 'activity-loading' })]
			: [
					<Search
						key="activity-search"
						placeholder={__('Search…', 'sublium-subscriptions-for-woocommerce')}
						isLoading={isLoading}
						setSearchData={(val) => {
							fetchData({ search: val, offset: 0 });
							scrollToTop();
						}}
					/>,
					<div className="fk-flex fk-g8" key="activity-export">
						<ExportInfo
							type="activity"
							exportData={exportData}
							setExportData={setExportData}
							localData={get(
								sublium_app_data,
								'export_info.activity'
							)}
						/>
						<Button
							disabled={true}
							tooltip={__('Export (Pro feature)', 'sublium-subscriptions-for-woocommerce')}
							onClick={() => {
								// Disabled in lite
								return;
							}}
							size="sm"
							type="light"
						>
							<SVGIcon icon="export" />
							{__('Export', 'sublium-subscriptions-for-woocommerce')}
						</Button>
						<TableSorting
							orderHeading={__('Activity Order ', 'sublium-subscriptions-for-woocommerce')}
							items={getSortableColumns()}
							value={get(tableData, `sort_data`, {
								order: 'desc',
								orderby: 'created_at',
							})}
						onUpdate={(value) => {
							// Cannot update in lite mode (sample data only)
							return;
								update({
									activity: {
										...tableData,
										sort_data: value,
									},
								});
								fetchData({ ...value });
							}}
						/>
					</div>,
					<Filters
						filterList={filterList}
						isLoading={false}
						filterData={filters}
						setFilterData={(data, options) => {
							setFilters(options);
							if (!isEmpty(data)) {
								const queryFilter = JSON.stringify(
									getFilterObject(
										uniqBy(
											[...data, ...extraFilters],
											'filter'
										)
									)
								);
								fetchData({ filters: queryFilter, offset: 0 });
							}
							if (isEmpty(data) && isEmpty(options)) {
								fetchData({ offset: 0, filters: [] });
								setFilters([]);
							}
							scrollToTop();
				}}
				key="activity-filters"
				isPro={false}
					/>,
				];

	const renderContent = () => (
		<div className={'fk-activity-page fk-relative'}>
			<UpgradeProOverlay
				feature={title}
				proLink={getProLink(['Activity', 'Logs', 'Upgrade', 'Modal'])}
			/>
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
				actions={actions}
			/>
			<ConfirmationModal onConfirm={onConfirm} />
		</div>
	);

	// If showHeader is true and no setHeader provided, wrap with header
	if (showHeader && !setHeader) {
		return (
			<>
				<PageHeader
					title={title}
					count={total}
					countLoading={isLoading}
					isLoading={false}
				/>
				{renderContent()}
			</>
		);
	}

	return renderContent();
};

export default ActivityLogsTable;
