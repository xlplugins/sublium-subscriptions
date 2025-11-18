/**
 * External dependencies
 */
import { isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import PageHeader from '../../components/header';
import { Search } from 'SUBLIUM/components';
import { PlansDispatchers, PlansSelectors } from 'SUBLIUM/store/features/plans';
import Create from './create';
import PlanListing from './listing';
import { getQuery } from 'SUBLIUM/packages/navigation';
import FkConfirmationModal from 'SUBLIUM/pages/components/confirmation-modal';
import EmptyState from './empty';
import useActions from './actions';


const PlanList = ({ setHeader }) => {
	const { showCreateModal } = PlansSelectors();
	const { setShowCreateModal } = PlansDispatchers();
	const {
		limit = 10,
		offset = 0,
		total = 0,
		search,
		planList = [],
		isLoading,
		isFirstLoading,
	} = PlansSelectors();
	const currentPage = parseInt(offset) / parseInt(limit) + 1;
	const { create = 'false' } = getQuery();

	const { fetchPlans, reset } = PlansDispatchers();

	const fetchData = (params) => {
		fetchPlans({ limit, search, offset, ...params });
	};

	const { onClick, onConfirm, renderDuplicateModal } = useActions({
		page: 'listing',
		fetchData,
	});

	const showEmptyState = !isLoading && isEmpty(planList) && isEmpty(search);

	useEffect(() => {
		if (create === 'true') {
			setShowCreateModal(true);
		}
	}, [create]);

	useEffect(() => {
		if (setHeader) {
			setHeader(
				<PageHeader
					title={__('Plans', 'sublium-subscriptions-for-woocommerce')}
					count={!showEmptyState && total}
					countLoading={isLoading}
					isLoading={false}
					buttonLabel={
						!showEmptyState && __('Create Plan', 'sublium-subscriptions-for-woocommerce')
					}
					handleBtnClick={() => setShowCreateModal(true)}
				/>
			);
		}
	}, [isFirstLoading, isLoading, setHeader, showEmptyState, total]);

	useEffect(() => {
		fetchData();

		return () => {
			reset();
		};
	}, []);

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

	const getRows = () => {
		return (
			<PlanListing
				items={planList}
				isLoading={isLoading}
				isFirstLoading={isFirstLoading}
				rowsPerPage={limit}
				totalRows={total}
				onPageChange={onPageChange}
				onQueryChange={onQueryChange}
				onAction={onClick}
				search={search}
				query={{
					paged: currentPage,
				}}
				actions={
					<Search
						searchTerm={search}
						showResultCount={false}
						key="search"
						isLoading={!isEmpty(search) && isLoading}
						setSearchData={(val) => fetchData({ search: val })}
					/>
				}
			/>
		);
	};

	return (
		<>
			{showEmptyState ? <EmptyState /> : getRows()}
			{showCreateModal && (
				<Create onRequestClose={() => setShowCreateModal(false)} />
			)}
			<FkConfirmationModal onConfirm={onConfirm} />
			{renderDuplicateModal()}
		</>
	);
};

export default PlanList;
