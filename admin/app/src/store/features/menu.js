import { createApiReducer } from '../redux/reducerFactory';
import GetDispatchers from '../redux/dispatchers';
import GetSelectors from '../redux/selectors';

const feature = 'menu';

const menuReducer = createApiReducer(feature, [], {
	activeMenu: 'dashboard',
});

export default menuReducer;

export const MenuSelectors = () => {
	const { getStateProp } = GetSelectors(feature);
	return {
		activeMenu: getStateProp('activeMenu'),
	};
};

export const MenuDispatchers = () => {
	const { state, fetchApi, setStateProp, reset } = GetDispatchers(feature);
	return {
		setActive: (value) => setStateProp('activeMenu', value),
	};
};
