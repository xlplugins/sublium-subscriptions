/**
 * External dependencies
 */
import { get, isEmpty } from 'lodash';
import { useParams } from 'react-router-dom';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { FloatingActionsBar } from 'SUBLIUM/components/floating-bulk-actions';
import Search from 'SUBLIUM/components/search';
import useDelete from 'SUBLIUM/hooks/useDelete';
import {
	SubscriptionsSelectors,
	SubscriptionsDispatchers,
} from 'SUBLIUM/store/features/subscriptions';
import { actionList, getFilterObject, scrollToTop } from 'SUBLIUM/utils';
import {
	Button,
	ColumnPreferences,
	ExportInfo,
	Filters,
	Placeholder,
	SVGIcon,
	TableSorting,
} from 'SUBLIUM/components';
import { preferencesSelectors } from 'SUBLIUM/store/features/preferences';
import { getColumns, getSortableColumns } from '../utils';
import useUpdatePreferences from 'SUBLIUM/hooks/use-update-preferences';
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
			feature: __('Subscription Export', 'sublium-subscriptions-for-woocommerce'),
			proLink: getProLink(['Subscription', 'Export', 'Upgrade', 'Modal']),
			appState: 0,
		});
	};
	const { status = 'all' } = useParams();
	const { fetchSubscriptions, setSubscriptionsFilters, setExportData } =
		SubscriptionsDispatchers();
	const { isLoading, filters, filterList, isFirstLoading, exportData } =
		SubscriptionsSelectors();
	const deleteSubscription = useDelete(() => fetchSubscriptions(''));
	const { update } = useUpdatePreferences();
	const { setConfirmationData } = ConfirmationDispatchers();

	const { getTableData } = preferencesSelectors();
	const tableData = getTableData('subscriptions');

	const reset = () => {
		if (!!resetSelection) {
			resetSelection();
		}
	};

	const renderLeftItems = () => {
		if (bulkActionCount > 0) {
			return (
				<FloatingActionsBar
					key={'subscription-bulk-action'}
					actions={actionList(
						__('Subscription', 'sublium-subscriptions-for-woocommerce'),
						__('Subscriptions', 'sublium-subscriptions-for-woocommerce'),
						false,
						false,
						bulkActionCount
					)}
					onAction={() => {}}
					inLine={true}
					reset={reset}
					onConfirm={() => {}}
					{...floatingBarProps}
				/>
			);
		}
		return (
			<Search
				key="search"
				isLoading={isLoading}
				setSearchData={(val) => {
					fetchData({ search: val, offset: 0 });
					scrollToTop();
				}}
			/>
		);
	};

	const getFilters = () => {
		return (
			<Filters
				filterList={filterList}
				isLoading={false}
				filterData={filters}
				setFilterData={(data, options) => {
					setSubscriptionsFilters(options);
					if (!isEmpty(data)) {
						const queryFilter = JSON.stringify(
							getFilterObject(data, filterList)
						);
						fetchData({ filters: queryFilter, offset: 0 });
					}
					if (isEmpty(data) && isEmpty(options)) {
						fetchData({ offset: 0, filters: [] });
						setSubscriptionsFilters([]);
					}
					scrollToTop();
			}}
			key="subscription-filters"
			isPro={false}
			isProOnly={true}
		/>
		);
	};

	const columns = getColumns(status);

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
			{renderLeftItems()}
			<div className="fk-flex fk-g8">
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
					orderHeading={__('Subscription Order ', 'sublium-subscriptions-for-woocommerce')}
					items={getSortableColumns()}
					value={get(tableData, `sort_data`, {
						order: 'desc',
						orderby: 'created_at',
					})}
					onUpdate={(value) => {
						update({
							subscriptions: { ...tableData, sort_data: value },
						});
						fetchData({ ...value });
					}}
				/>
				<ColumnPreferences
					value={get(tableData, `column_data`, [])}
					items={columns}
					onUpdate={(value) =>
						update({
							subscriptions: { ...tableData, column_data: value },
						})
					}
				/>
			</div>
		</div>,
		getFilters(),
	];
};
