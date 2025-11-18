import { get, includes } from 'lodash';

import { createApiReducer } from '../redux/reducerFactory';
import GetDispatchers from '../redux/dispatchers';
import GetSelectors from '../redux/selectors';

const feature = 'preferences';

const preferencesReducer = createApiReducer(feature, [], {
	table_data: get(sublium_app_data, `table_data`, {}),
	closed_notifications: get(sublium_app_data, `closed_notifications`, []),
	setup_data: get(sublium_app_data, `setup_data`, {}),
});

export default preferencesReducer;

export const preferencesSelectors = () => {
	const { getStateProp } = GetSelectors(feature);
	return {
		getTableData: (tableName, defaultOrderBy = 'created_at') =>
			getStateProp(`table_data.${tableName}`) || {
				sort_data: {
					order: 'desc',
					orderby: defaultOrderBy,
				},
				column_data: [],
			},
		getClosedNotifications: () => getStateProp(`closed_notifications`),
		showNotification: (notificationKey) =>
			!includes(getStateProp(`closed_notifications`), notificationKey),
		setupData: getStateProp(`setup_data`),
	};
};

export const preferencesDispatchers = () => {
	const { state, fetchApi, setStateProp, reset } = GetDispatchers(feature);
	return {
		setTableData: (tableName, data) => {
			setStateProp(`table_data.${tableName}`, {
				...get(state, `table_data.${tableName}`, {}),
				...data,
			});
		},
		setPreferences: (key, data) => {
			setStateProp(key, data);
		},
		closeNotification: (data) => {
			setStateProp(`closed_notifications`, [
				...get(state, `closed_notifications`, []),
				data,
			]);
		},
		updateSetupData: (key, value) => {
			setStateProp(`setup_data`, {
				...get(state, `setup_data`, {}),
				[key]: value,
			});
		},
	};
};
