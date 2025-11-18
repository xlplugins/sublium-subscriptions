import { createApiReducer } from '../redux/reducerFactory';
import GetDispatchers from '../redux/dispatchers';
import GetSelectors from '../redux/selectors';
import { apiService } from '../../api/apiServices';
import { get } from 'lodash';

const feature = 'logs';

const logsReducer = createApiReducer(
	feature,
	['logs', 'currentLog'],
	{
		isFirstLoading: true,
	}
);

export default logsReducer;

export const logsSelectors = () => {
	const { getStateProp } = GetSelectors(feature);
	return {
		logsList: getStateProp('logs.data.items') || [],
		isLoading: getStateProp('logs.loading'),
		limit: getStateProp('logs.data.limit') || 25,
		offset: getStateProp('logs.data.offset') || 0,
		search: getStateProp('logs.search') || '',
		total: getStateProp('logs.data.total') || 0,
		isFirstLoading: getStateProp('isFirstLoading'),
		exportData: getStateProp('exportData'),
		currentLog: getStateProp('currentLog.data'),
		currentLogLoading: getStateProp('currentLog.loading'),
		currentLogError: getStateProp('currentLog.error'),
	};
};

export const logsDispatchers = () => {
	const { fetchApi, setStateProp, reset, state } = GetDispatchers(feature);

	const fetchLogsApi =
		() =>
		async (...args) => {
			const data = apiService('/v1/logger', ...args);
			data.then((res) => {
				if (get(state, 'isFirstLoading')) {
					setStateProp('isFirstLoading', false);
				}
			});
			return data;
		};

	const fetchCurrentLogApi =
		(filename) =>
		async (...args) => {
			const data = apiService(`/v1/logger/file/${filename}`, ...args);
			return data;
		};

	return {
		fetchLogs: (params) => {
			setStateProp('logs.search', params?.search || '');
			fetchApi({
				key: 'logs',
				apiFunc: fetchLogsApi(),
				args: ['GET', null, params],
			});
		},
		fetchCurrentLog: (filename, params) => {
			fetchApi({
				key: 'currentLog',
				apiFunc: fetchCurrentLogApi(filename),
				args: ['GET', null, params],
			});
		},
		resetCurrentLog: () => reset('currentLog'),
		setExportData: (data) => setStateProp('exportData', data),
		reset,
	};
};

