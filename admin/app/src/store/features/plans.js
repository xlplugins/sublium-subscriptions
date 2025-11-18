import { get, find, set, isEmpty } from 'lodash';
import { createApiReducer } from '../redux/reducerFactory';
import GetDispatchers from '../redux/dispatchers';
import GetSelectors from '../redux/selectors';
import { apiService } from 'SUBLIUM/api/apiServices';
import { preferencesDispatchers } from './preferences';

const feature = 'plans';

const plansReducer = createApiReducer(
	feature,
	['plans', 'pgDetails', 'pgDetailsProducts', 'pgDetailsCategories'],
	{
		isFirstLoading: true,
		showCreateModal: false,
		storeHasProducts: false,
		isFirstLoadingProducts: true,
		isFirstLoadingCategories: true,
	}
);

export default plansReducer;

export const PlansSelectors = () => {
	const { getStateProp } = GetSelectors(feature);
	return {
		planList: getStateProp(`plans.data.items`),
		isLoading: getStateProp(`plans.loading`),
		limit: getStateProp(`plans.data.limit`),
		offset: getStateProp(`plans.data.offset`),
		search: getStateProp(`plans.search`),
		total: getStateProp(`plans.data.total`),
		pgDetails: getStateProp(`pgDetails.data.items`) || {},
		pgDetailsLoading: getStateProp(`pgDetails.loading`),
		pgDetailsError: getStateProp(`pgDetails.error`),
		productType: getStateProp(`pgDetails.data.items.productType`) || 'all',
		isFirstLoading: getStateProp(`isFirstLoading`),
		showCreateModal: getStateProp(`showCreateModal`),
		storeHasProducts: getStateProp(`storeHasProducts`),
		pgDetailsProducts: getStateProp(`pgDetailsProducts`) || {},
		pgDetailsCategories: getStateProp(`pgDetailsCategories`) || {},
		isFirstLoadingProducts: getStateProp(`isFirstLoadingProducts`),
		isFirstLoadingCategories: getStateProp(`isFirstLoadingCategories`),
	};
};

export const PlansDispatchers = () => {
	const { fetchApi, setStateProp, state, reset } = GetDispatchers(feature);
	const { updateSetupData } = preferencesDispatchers();

	const fetchPlans =
		() =>
		(...args) => {
			const data = apiService(`/v1/plans-group`, ...args);
			data.then((res) => {
				if (get(state, 'isFirstLoading')) {
					setStateProp('isFirstLoading', false);
				}
				if (isEmpty(get(res, 'items', []))) {
					updateSetupData('plan_created', false);
				} else {
					updateSetupData('plan_created', true);
				}
			});
			return data;
		};

	const fetchPlanGroupDetails =
		(id) =>
		(...args) => {
			const data = apiService(`/v1/plans-group/${id}`, ...args);
			data.then((res) => {
				if (isEmpty(get(res, 'items', []))) {
					updateSetupData('plan_created', false);
				} else {
					updateSetupData('plan_created', true);
				}
			});
			return data;
		};

	const fetchPlanGroupProducts =
		(id) =>
		(...args) => {
			const data = apiService(`/v1/plans-group/${id}/products`, ...args);
			data.then(() => {
				if (get(state, 'isFirstLoadingProducts')) {
					setStateProp('isFirstLoadingProducts', false);
				}
			});
			return data;
		};

	const fetchPlanGroupCategories =
		(id) =>
		(...args) => {
			const data =  apiService(
				`/v1/plans-group/${id}/taxonomy-mapping`,
				...args
			);
			data.then(() => {
				if (get(state, 'isFirstLoadingCategories')) {
					setStateProp('isFirstLoadingCategories', false);
				}
			});
			return data;
		};
	const resetPgDetailsProducts = () => {
		setStateProp('pgDetailsProducts', { loading: true });
		setStateProp('pgDetailsCategories', { loading: true });
		setStateProp('isFirstLoadingProducts', true);
		setStateProp('isFirstLoadingCategories', true);
	};

	return {
		fetchPlans: (params) => {
			setStateProp(`plans.search`, params.search || '');
			return fetchApi({
				key: 'plans',
				apiFunc: fetchPlans(),
				args: ['GET', null, params],
			});
		},
		updatePlanGroups: (data) => {
			setStateProp('plans', { ...state.plans, ...data });
		},
		updatePlan: (id, key, value) => {
			const plans = get(state, 'plans.data.items', []);
			const currentPlan = find(plans, { id });
			set(currentPlan, key, value);
			setStateProp('plans.data.items', plans);
		},
		fetchPlanGroupDetails: (id) => {
			return fetchApi({
				key: 'pgDetails',
				apiFunc: fetchPlanGroupDetails(id),
				args: ['GET'],
			});
		},
		fetchPgDetailsProducts: (id, params) => {
			return fetchApi({
				key: 'pgDetailsProducts',
				apiFunc: fetchPlanGroupProducts(id),
				args: ['GET', null, params],
			});
		},
		fetchPgDetailsCategories: (id) => {
			return fetchApi({
				key: 'pgDetailsCategories',
				apiFunc: fetchPlanGroupCategories(id),
				args: ['GET'],
			});
		},
		setPgDetailsCategories: (data) => {
			setStateProp('pgDetailsCategories.data', {
				...get(state, 'pgDetailsCategories.data', {}),
				...data,
			});
		},
		resetPgDetails: () => {
			setStateProp('pgDetails', {});
			resetPgDetailsProducts();
		},
		resetPgDetailsProducts,
		setPgDetailsProducts: (data) => {
			setStateProp('pgDetailsProducts.data', {
				...get(state, 'pgDetailsProducts.data', {}),
				...data,
			});
		},
		addPlan: (plan) => {
			const plans = get(state, 'pgDetails.data.items.plans', []);
			plans.unshift(plan);
			setStateProp('pgDetails.data.items.plans', plans);
		},
		updatePlans: (plans) => {
			setStateProp('pgDetails.data.items.plans', plans);
		},
		setProductType: (plans) => {
			setStateProp('pgDetails.data.items.productType', plans);
		},
		setPgDetails: (data) => {
			setStateProp('pgDetails.data.items', {
				...get(state, 'pgDetails.data.items', {}),
				...data,
			});
		},
		updatePgStaus: (id, status) => {
			const plans = get(state, 'plans.data.items', []);
			const currentPg = find(plans, { id });
			set(currentPg, 'status', status);
			setStateProp('plans.data.items', plans);
		},
		updatePlanStatus: (id, status, subId) => {
			const plans = get(state, 'plans.data.items', []);
			const currentPg = get(find(plans, { id }), 'subItems', []);
			const currentPlan = find(currentPg, { id: subId }, []);
			set(currentPlan, 'status', status);
			setStateProp('plans.data.items', plans);
		},
		setShowCreateModal: (show) => {
			setStateProp('showCreateModal', show);
		},
		setStoreHasProducts: (hasProducts) => {
			setStateProp('storeHasProducts', hasProducts);
		},
		reset,
	};
};
