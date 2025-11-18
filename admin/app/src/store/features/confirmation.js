import { createApiReducer } from '../redux/reducerFactory';
import GetDispatchers from '../redux/dispatchers';
import GetSelectors from '../redux/selectors';

const feature = 'confirmation';

const confirmationReducer = createApiReducer(feature, [], {
	confirmationData: {},
});

export default confirmationReducer;

export const ConfirmationSelectors = () => {
	const { getStateProp } = GetSelectors(feature);
	return {
		confirmationData: getStateProp('confirmationData'),
	};
};

export const ConfirmationDispatchers = () => {
	const { state, setStateProp, reset } = GetDispatchers(feature);
	return {
		setConfirmationData: (value) => setStateProp('confirmationData', value),
	};
};
