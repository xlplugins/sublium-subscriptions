import { __ } from '@wordpress/i18n';
import { useSnackbar } from 'SUBLIUM/components';
import {
	ConfirmationDispatchers,
	ConfirmationSelectors,
} from 'SUBLIUM/store/features/confirmation';

const useActions = ({ id }) => {
	const { showSnackbar } = useSnackbar();
	const { confirmationData } = ConfirmationSelectors();
	const { setConfirmationData } = ConfirmationDispatchers();
	const onClick = (action) => {
		switch (action) {
			case 'update':
				setConfirmationData({
					ID: [id],
					title: {
						name: __('Updating Subscription', 'sublium-subscriptions-for-woocommerce'),
					},
					description: __(
						'Once you update the subscription, the changes will apply to the new order.',
						'sublium-subscriptions-for-woocommerce'
					),
					key: action,
				});
				break;
			case 'add_product':
				break;

			default:
				break;
		}
	};
	const onAction = () => {};
	return {
		onClick,
		onAction,
	};
};

export default useActions;
