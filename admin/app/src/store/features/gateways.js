import { get, has } from 'lodash';
import { createApiReducer } from '../redux/reducerFactory';
import GetDispatchers from '../redux/dispatchers';
import GetSelectors from '../redux/selectors';
import { apiService } from '../../api/apiServices';

const feature = 'gateways';

const gatewaysReducer = createApiReducer(feature, ['gateways'], {
	gateways: {
		data: {
			items: get(sublium_app_data, 'gateways', {}),
		},
	},
});

export default gatewaysReducer;

export const gatewaysSelectors = () => {
	const { getStateProp } = GetSelectors(feature);

	const gatewayList = Object.keys(
		getStateProp('gateways.data.items') || {}
	)
		.map((key) => {
			return {
				key,
				...getStateProp(`gateways.data.items.${key}`),
			};
		})
		.sort((a, b) => {
			const priorityA = a.priority || 999;
			const priorityB = b.priority || 999;
			return priorityA - priorityB;
		});

	return {
		gatewayList,
		isLoading: getStateProp('gateways.loading'),
		getInstalledGateways: () => {
			return gatewayList.filter(
				(gateway) => gateway.status !== 'not_installed'
			);
		},
		getConnectedGateways: () => {
			return gatewayList.filter(
				(gateway) => gateway.status === 'connected'
			);
		},
		getGatewayStatus: (slug) => {
			return getStateProp(`gateways.data.items.${slug}.status`);
		},
		getSettingsLink: (slug) => {
			return getStateProp(`gateways.data.items.${slug}.settings_url`);
		},
		getConnectLink: (slug) => {
			return getStateProp(`gateways.data.items.${slug}.connect_url`);
		},
		getInstallLink: (slug) => {
			return getStateProp(`gateways.data.items.${slug}.install_link`);
		},
		isExternalGateway: (slug) => {
			return getStateProp(`gateways.data.items.${slug}.is_external`);
		},
		isGatewayConnected: (slug) => {
			return (
				getStateProp(`gateways.data.items.${slug}.status`) ===
				'connected'
			);
		},
		isAnyGatewayConnected: () => {
			return gatewayList.some(
				(gateway) => gateway.status === 'connected'
			);
		},
		getGatewayTitle: (slug) => {
			return getStateProp(`gateways.data.items.${slug}.title`);
		},
		isGatewayAvailable: (slug) => {
			return has(getStateProp('gateways.data.items'), slug);
		},
		isProGateway: (slug) => {
			return getStateProp(`gateways.data.items.${slug}.is_pro`);
		},
	};
};

export const gatewaysDispatchers = () => {
	const { fetchApi, setStateProp, reset, state } = GetDispatchers(feature);

	const fetchGatewaysApi =
		() =>
		async (...args) => {
			const data = apiService(`/v1/gateways`, ...args);
			return data;
		};

	return {
		fetchGateways: (params) => {
			fetchApi({
				key: 'gateways',
				apiFunc: fetchGatewaysApi(),
				args: ['GET', null, params],
			});
		},
		setFilters: (filters) => setStateProp('gateways.filters', filters),
		setGatewayList: (data) => setStateProp('gateways.data.items', data),
		reset,
	};
};
