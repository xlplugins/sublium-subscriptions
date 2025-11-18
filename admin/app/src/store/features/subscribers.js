import { createApiReducer } from '../redux/reducerFactory';
import GetDispatchers from '../redux/dispatchers';
import GetSelectors from '../redux/selectors';
import { apiService } from '../../api/apiServices';
import { get, size } from 'lodash';

const feature = 'subscribers';

const subscribersReducer = createApiReducer(
	feature,
	['subscribers', 'currentSubscriber'],
	{
		isFirstLoading: true,
	}
);

export default subscribersReducer;

export const subscribersSelectors = () => {
	const { getStateProp } = GetSelectors(feature);
	return {
		subscribersList: getStateProp('subscribers.data.items') || [],
		isLoading: getStateProp(`subscribers.loading`),
		limit: getStateProp(`subscribers.data.limit`) || 25,
		offset: getStateProp(`subscribers.data.offset`) || 0,
		search: getStateProp(`subscribers.search`) || '',
		total: getStateProp(`subscribers.data.total`),
		filters: getStateProp(`subscribers.filters`) || [],
		filterList: getStateProp(`subscribers.filterList`) || [],
		isFirstLoading: getStateProp(`isFirstLoading`),
		exportData: getStateProp('exportData'),
		currentSubscriber: getStateProp(
			'currentSubscriber.data.subscriber_data'
		),
		currentSubscriberLoading: getStateProp('currentSubscriber.loading'),
		subscriptions: getStateProp('currentSubscriber.data.items') || {},
		totalSubscriptions: size(getStateProp('currentSubscriber.data.items')) || 0,
		products: getStateProp('currentSubscriber.data.products') || {},
	};
};

export const subscribersDispatchers = () => {
	const { fetchApi, setStateProp, reset, state } = GetDispatchers(feature);

	const fetchSubscribersApi =
		() =>
		async (...args) => {
			const data = apiService(`/v1/subscribers`, ...args);
			data.then((res) => {
				if (res.filterList) {
					setStateProp('subscribers.filterList', res.filterList);
				}
				if (get(state, 'isFirstLoading')) {
					setStateProp('isFirstLoading', false);
				}
			});
			return data;
		};

	const fetchCurrentSubscriberApi =
		(id) =>
		async (...args) => {
			const data = apiService(
				`/v1/subscribers/${id}/subscriptions`,
				...args
			);
			return data;
		};

	return {
		fetchSubscribers: (params) => {
			setStateProp(`subscribers.search`, params.search || '');
			fetchApi({
				key: 'subscribers',
				apiFunc: fetchSubscribersApi(),
				args: ['GET', null, params],
			});
		},
		fetchCurrentSubscriber: (id, params) => {
			fetchApi({
				key: 'currentSubscriber',
				apiFunc: fetchCurrentSubscriberApi(id),
				args: ['GET', null, params],
			});
		},
		setFilters: (filters) => setStateProp('subscribers.filters', filters),
		setExportData: (data) => setStateProp('exportData', data),
		reset,
	};
};
