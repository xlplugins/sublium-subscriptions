/**
 * External dependencies
 */
import { isEmpty, get } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Wordpress dependencies
 */

import {
	Button,
	ColumnPreferences,
	ExportInfo,
	Filters,
	FloatingActionsBar,
	Placeholder,
	Search,
	SVGIcon,
	TableSorting,
} from 'SUBLIUM/components';
import useUpdatePreferences from 'SUBLIUM/hooks/use-update-preferences';
import useDelete from 'SUBLIUM/hooks/useDelete';
import { preferencesSelectors } from 'SUBLIUM/store/features/preferences';
import {
	subscribersDispatchers,
	subscribersSelectors,
} from 'SUBLIUM/store/features/subscribers';
import {
	actionList,
	getFilterObject,
	scrollToTop,
} from 'SUBLIUM/utils';
import { columns, sortableColumns } from './utils';
import { ConfirmationDispatchers } from 'SUBLIUM/store/features/confirmation';
import { ProTag } from 'SUBLIUM/components/tag';
import { upgradeProDispatchers } from 'SUBLIUM/store/features/upgradepro';
import { getProLink } from 'SUBLIUM/utils';

export const ActionItem = ({
	bulkActionCount,
	floatingBarProps,
	resetSelection,
	fetchData,
}) => {
	const { setUpgradeProData } = upgradeProDispatchers();
	// Export is a pro feature
	const showUpgradeModal = () => {
		setUpgradeProData({
			feature: __('Subscribers Export', 'sublium-subscriptions-for-woocommerce'),
			proLink: getProLink(['Subscribers', 'Export', 'Upgrade', 'Modal']),
			appState: 0,
		});
	};
	const { fetchSubscribers, setFilters, setExportData } =
		subscribersDispatchers();
	const { isLoading, filters, filterList, isFirstLoading, exportData } =
		subscribersSelectors();
	const deleteSubscribers = useDelete(() => fetchSubscribers(''));
	const { update } = useUpdatePreferences();
	const { setConfirmationData } = ConfirmationDispatchers();

	const { getTableData } = preferencesSelectors();
	const tableData = getTableData('subscribers', 'joined_date');

	const reset = () => {
		if (resetSelection) {
			resetSelection();
		}
	};

	const renderBulkAction = () => {
		return [
			<FloatingActionsBar
				key={'company-bulk-action'}
				actions={actionList(
					__('Subscribers', 'sublium-subscriptions-for-woocommerce'),
					__('Subscribers', 'sublium-subscriptions-for-woocommerce'),
					false,
					false,
					bulkActionCount
				)}
				onAction={() => {}}
				inLine={true}
				reset={reset}
				onConfirm={(id) => deleteSubscribers(id)}
				{...floatingBarProps}
			/>,
		];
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

	if (isFirstLoading) {
		return [getLoadingState()];
	}

	return [
		<div key="table-actions" className="fk-flex fk-space-between fk-w-full">
			{bulkActionCount > 0 ? (
				renderBulkAction()
			) : (
				<Search
					key="subscribers-search"
					isLoading={isLoading}
					setSearchData={(val) => {
						fetchData({ search: val, offset: 0 });
						scrollToTop();
					}}
				/>
			)}
			<div className="fk-flex fk-g8" key="subscribers-export">
				<Button
					disabled={true}
					onClick={showUpgradeModal}
					size="sm"
					type="light"
				>
					<ProTag />
					{__('Export', 'sublium-subscriptions-for-woocommerce')}
				</Button>
				<TableSorting
					orderHeading={__('Subscribers Order ', 'sublium-subscriptions-for-woocommerce')}
					items={sortableColumns}
					value={get(tableData, `sort_data`, {
						order: 'desc',
						orderby: 'joined_date',
					})}
					onUpdate={(value) => {
						update({
							subscribers: { ...tableData, sort_data: value },
						});
						fetchData({ ...value });
					}}
				/>
				<ColumnPreferences
					value={get(tableData, `column_data`, [])}
					items={columns}
					onUpdate={(value) =>
						update({
							subscribers: { ...tableData, column_data: value },
						})
					}
				/>
			</div>
		</div>,
		<Filters
			filterList={filterList}
			isLoading={isLoading}
			filterData={filters}
			setFilterData={(data, options) => {
				setFilters(options);
				if (!isEmpty(data)) {
					const queryFilter = JSON.stringify(getFilterObject(data));
					fetchData({ filters: queryFilter, offset: 0 });
				}
				if (isEmpty(data) && isEmpty(options)) {
					fetchData({ offset: 0, filters: [] });
					setFilters([]);
				}
				scrollToTop();
		}}
		key="subscribers-filters"
		isPro={false}
		isProOnly={true}
	/>,
	];
};
