import { createApiReducer } from '../redux/reducerFactory';
import GetDispatchers from '../redux/dispatchers';
import GetSelectors from '../redux/selectors';
import { uniqBy, uniqueId } from 'lodash';

const feature = 'toastMessages';

const toastMessagesReducer = createApiReducer(feature, [], {
	toastMessages: [],
});

export default toastMessagesReducer;

export const toastMessagesSelectors = () => {
	const { getStateProp } = GetSelectors(feature);
	return {
		toastMessages: getStateProp(`toastMessages`) || [],
	};
};

export const toastMessagesDispatchers = () => {
	const { setStateProp, state } = GetDispatchers(feature);
	const addToastMessage = (toastMessage, replace = false) => {
		const id = uniqueId();
		const newToastMessage = { id, createdAt: Date.now(), ...toastMessage };
		const updatedToastMessages = uniqBy(
			[...state.toastMessages, newToastMessage],
			'id'
		);
		setStateProp(
			'toastMessages',
			replace ? [newToastMessage] : updatedToastMessages
		);
	};

	const removeToastMessage = (id) => {
		setStateProp(
			'toastMessages',
			state.toastMessages.filter((a) => a.id !== id)
		);
	};

	const addErrorToastMessage = (error, replace = false) => {
		addToastMessage(
			{
				...error,
				type: 'error',
				dismissable: true,
			},
			replace
		);
	};

	return {
		addToastMessage,
		removeToastMessage,
		addErrorToastMessage,
		resetToastMessages: () => setStateProp('toastMessages', []),
	};
};
