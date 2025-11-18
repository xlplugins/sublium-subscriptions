import { createApiReducer } from '../redux/reducerFactory';
import GetDispatchers from '../redux/dispatchers';
import GetSelectors from '../redux/selectors';
import { apiService } from 'SUBLIUM/api/apiServices';
import { get } from 'lodash';

const feature = 'subscriptions';

const subscriptionsReducer = createApiReducer(
	feature,
	['subscriptions', 'currentSubscription', 'taxes', 'cart'],
	{ isFirstLoading: true }
);

export default subscriptionsReducer;

export const SubscriptionsSelectors = () => {
	const { getStateProp } = GetSelectors(feature);
	return {
		subscriptionList: getStateProp(`subscriptions.data.items`) || [],
		isLoading: getStateProp(`subscriptions.loading`),
		limit: getStateProp(`subscriptions.data.limit`),
		offset: getStateProp(`subscriptions.data.offset`),
		search: getStateProp(`subscriptions.search`),
		total: getStateProp(`subscriptions.data.total`),
		filters: getStateProp(`subscriptions.filters`) || [],
		filterList: getStateProp(`subscriptions.filterList`) || [],
		currentSubscription:
			getStateProp(`currentSubscription.data.item`) || {},
		currentSubscriptionLoading: getStateProp(`currentSubscription.loading`),
		currentSubscriptionError: getStateProp(`currentSubscription.error`),
		isFirstLoading: getStateProp(`isFirstLoading`),
		exportData: getStateProp('exportData'),
		cart: getStateProp('cart'),
	};
};

export const SubscriptionsDispatchers = () => {
	const { fetchApi, setStateProp, state, reset } = GetDispatchers(feature);

	const fetchSubscriptions =
		() =>
		(...args) => {
			const data = apiService(`/v1/subscriptions`, ...args);
			data.then((res) => {
				if (res.filterList) {
					setStateProp('subscriptions.filterList', res.filterList);
				}
				if (get(state, 'isFirstLoading')) {
					setStateProp('isFirstLoading', false);
				}
			});
			return data;
		};

	const fetchCurrentSubscription =
		(id) =>
		(...args) => {
			const data = apiService(`/v1/subscriptions/${id}`, ...args);
			return data;
		};

	const fetchCart =
		(id) =>
		(...args) => {
			args[5] = 'wc/v3/sublium-subscriptions';
			const data = apiService(`/${id}/getcart`, ...args);
			return data;
		};
	return {
		fetchSubscriptions: (params) => {
			setStateProp(`subscriptions.search`, params.search || '');
			fetchApi({
				key: 'subscriptions',
				apiFunc: fetchSubscriptions(),
				args: ['GET', null, params],
			});
		},
		updateSubscriptions: (data) => {
			setStateProp('subscriptions', { ...state.subscriptions, ...data });
		},
		setSubscriptionsFilters: (data) => {
			setStateProp('subscriptions.filters', data);
		},
		fetchCurrentSubscription: (id) => {
			fetchApi({
				key: 'currentSubscription',
				apiFunc: fetchCurrentSubscription(id),
				args: ['GET', null],
			});
		},
		setCurrentSubscription: (data) => {
			setStateProp('currentSubscription.data.item', {
				...get(state, 'currentSubscription.data.item'),
				...data,
			});
		},
		resetCurrentSubscription: () => {
			setStateProp('currentSubscription.data.item', {});
		},
		fetchCart: (id, data) => {
			fetchApi({
				key: 'cart',
				apiFunc: fetchCart(id),
				args: ['POST', data],
			});
		},

		setCartData: (data) => {
			setStateProp('cart.data.item', data);
		},
		resetCart: () => setStateProp('cart', {}),
		setExportData: (data) => setStateProp('exportData', data),
		reset,
	};
};
