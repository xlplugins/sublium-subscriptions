import { createApiReducer } from '../redux/reducerFactory';
import GetDispatchers from '../redux/dispatchers';
import GetSelectors from '../redux/selectors';

const feature = 'upgradepro';

const upgradeProReducer = createApiReducer(feature, [], {
	upgradeProData: {},
});

export default upgradeProReducer;

export const upgradeProSelectors = () => {
	const { getStateProp } = GetSelectors(feature);
	return {
		upgradeProData: getStateProp('upgradeProData'),
	};
};

export const upgradeProDispatchers = () => {
	const { state, setStateProp, reset } = GetDispatchers(feature);
	return {
		setUpgradeProData: (value) => setStateProp('upgradeProData', value),
	};
};
