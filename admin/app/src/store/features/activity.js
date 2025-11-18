import { createApiReducer } from '../redux/reducerFactory';
import GetDispatchers from '../redux/dispatchers';
import GetSelectors from '../redux/selectors';
import { apiService } from '../../api/apiServices';
import { get } from 'lodash';

const feature = 'activity';

const activityReducer = createApiReducer(feature, ['activity'], {
	isFirstLoading: true,
});

export default activityReducer;

export const activitySelectors = () => {
	const { getStateProp } = GetSelectors(feature);
	return {
		activityList: getStateProp('activity.data.items') || [],
		isLoading: getStateProp(`activity.loading`),
		limit: getStateProp(`activity.data.limit`) || 25,
		offset: getStateProp(`activity.data.offset`) || 0,
		search: getStateProp(`activity.search`) || '',
		total: getStateProp(`activity.data.total`),
		filters: getStateProp(`activity.filters`) || [],
		filterList: getStateProp(`activity.filterList`) || [],
		isFirstLoading: getStateProp(`isFirstLoading`),
		exportData: getStateProp('exportData'),
	};
};

export const activityDispatchers = () => {
	const { fetchApi, setStateProp, reset, state } = GetDispatchers(feature);

	const fetchActivityApi =
		() =>
		async (...args) => {
			const data = apiService(`/v1/subscription-activity`, ...args);
			data.then((res) => {
				if (res.filterList) {
					setStateProp('activity.filterList', res.filterList);
				}
				if (get(state, 'isFirstLoading')) {
					setStateProp('isFirstLoading', false);
				}
			});
			return data;
		};

	return {
		fetchActivity: (params) => {
			setStateProp(`activity.search`, params.search || '');
			fetchApi({
				key: 'activity',
				apiFunc: fetchActivityApi(),
				args: ['GET', null, params],
			});
		},
		setFilters: (filters) => setStateProp('activity.filters', filters),
		setExportData: (data) => setStateProp('exportData', data),
		setActivity: (data) => setStateProp('activity', data),
		reset,
	};
};
