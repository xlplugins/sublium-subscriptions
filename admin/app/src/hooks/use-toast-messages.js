import {
	toastMessagesSelectors,
	toastMessagesDispatchers,
} from '../store/features/toast-messages';

const useToastMessages = () => {
	const { toastMessages } = toastMessagesSelectors();
	const { addErrorToastMessage, removeToastMessage, resetToastMessages } =
		toastMessagesDispatchers();

	const renderingProps = {
		toastMessages,
		onRemove: (id) => {
			removeToastMessage(id);
		},
	};

	return {
		toastMessages,
		addErrorToastMessage,
		renderingProps,
		resetToastMessages,
		removeToastMessage,
	};
};

export default useToastMessages;
