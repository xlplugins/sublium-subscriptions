import { createApiReducer } from '../redux/reducerFactory';
import GetDispatchers from '../redux/dispatchers';
import GetSelectors from '../redux/selectors';
import { apiService } from '../../api/apiServices';

const feature = 'settings';

const settingsReducer = createApiReducer(feature, ['settings'], {});

export default settingsReducer;

export const SettingsSelectors = () => {
	const { getStateProp } = GetSelectors(feature);
	return {
		fields: getStateProp('settings.data.schema') || {},
		defaults: getStateProp('settings.data.settings') || {},
		isLoading: getStateProp('settings.loading'),
		menuItems: getStateProp('settings.data.settings_tab') || {},
	};
};

export const SettingsDispatchers = () => {
	const { fetchApi, setStateProp } = GetDispatchers(feature);

	const fetchSettingsApi =
		() =>
		async (...args) => {
			const data = await apiService(`/v1/settings/`, ...args);
			return data;
		};

	return {
		fetchSettings: () => {
			fetchApi({
				key: 'settings',
				apiFunc: fetchSettingsApi(),
				args: ['GET'],
			});
		},
		setFields: (data) => setStateProp('settings.data.schema', data),
		setSettings: (data) => setStateProp('settings.data.settings', data),
	};
};
