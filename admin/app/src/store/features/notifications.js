import { createApiReducer } from '../redux/reducerFactory';
import GetDispatchers from '../redux/dispatchers';
import GetSelectors from '../redux/selectors';
import { apiService } from '../../api/apiServices';

const feature = 'notifications';

const notificationsReducer = createApiReducer(feature, ['notifications'], {});

export default notificationsReducer;

export const notificationsSelectors = () => {
	const { getStateProp } = GetSelectors(feature);
	const notificationsList = getStateProp('notifications.data.items') || [];
	const isLoading = getStateProp('notifications.loading');
	const hasData = getStateProp('notifications.data') !== null;
	
	return {
		notificationsList,
		isLoading,
		hasData,
		hasFetched: hasData || isLoading === false,
	};
};

export const notificationsDispatchers = () => {
	const { fetchApi, setStateProp, reset } = GetDispatchers(feature);

	const fetchNotificationsApi =
		() =>
		async (...args) => {
			const data = apiService(`/v1/notifications`, ...args);
			return data;
		};

	return {
		fetchNotifications: (params) => {
			fetchApi({
				key: 'notifications',
				apiFunc: fetchNotificationsApi(),
				args: ['GET', null, params],
			});
		},
		setnotificationsList: (data) =>
			setStateProp('notifications.data.items', data),
		setLoading: (data) => setStateProp('notifications.loading', data),
		reset,
	};
};
