import { createApiReducer } from '../redux/reducerFactory';
import GetDispatchers from '../redux/dispatchers';
import GetSelectors from '../redux/selectors';

const feature = 'analytics';

const analyticsReducer = createApiReducer(feature, [], {
	revenue: { overview: {}, chart: {}, totals: {} },
	dashboard: { recent_subscriptions: {} },
});

export default analyticsReducer;

export const analyticsSelectors = () => {
	const { getStateProp } = GetSelectors(feature);
	return {
		getData: (key) => getStateProp(key),
	};
};

export const analyticsDispatchers = () => {
	const { fetchApi, setStateProp, state } = GetDispatchers(feature);
	return {
		setData: (key, data) => {
			setStateProp(key, data);
		},
	};
};
