// /* eslint-disable @wordpress/i18n-no-variables */
// import ConfirmationModal from './index';
// import {
// 	ConfirmationSelectors,
// 	ConfirmationDispatchers,
// } from 'SUBLIUM/store/features/confirmation';
// import { __, _n } from '@wordpress/i18n';
// import { size } from 'lodash';

// const FkConfirmationModal = ({
// 	taskCount = 1,
// 	onConfirm = () => {},
// 	onclose = () => {},
// }) => {
// 	const { confirmationData = {} } = ConfirmationSelectors();
// 	const { setConfirmationData } = ConfirmationDispatchers();

// 	return (
// 		<ConfirmationModal
// 			modalTitle={
// 				confirmationData.hasOwnProperty('title')
// 					? _n(
// 							confirmationData.title.name,
// 							confirmationData.title.groupName,
// 							size(confirmationData?.ID),
// 							'sublium-subscriptions-for-woocommerce'
// 						)
// 					: _n(
// 							'Delete Item',
// 							'Delete Items',
// 							size(confirmationData?.ID),
// 							'sublium-subscriptions-for-woocommerce'
// 						)
// 			}
// 			deleteDescriptionText={
// 				confirmationData.hasOwnProperty('description')
// 					? confirmationData.description
// 					: ''
// 			}
// 			confirmButtonText={
// 				confirmationData.hasOwnProperty('confirmBtn')
// 					? confirmationData.confirmBtn
// 					: __('Confirm', 'sublium-subscriptions-for-woocommerce')
// 			}
// 			cancelButtonText={
// 				confirmationData.hasOwnProperty('cancelBtn')
// 					? confirmationData.cancelBtn
// 					: __('Cancel', 'sublium-subscriptions-for-woocommerce')
// 			}
// 			onConfirm={() => {
// 				confirmationData?.onConfirm();
// 				onConfirm(confirmationData.ID, confirmationData.actionId);
// 			}}
// 			onRequestClose={() => {
// 				setConfirmationData({});
// 				onclose();
// 			}}
// 			isOpen={size(confirmationData)}
// 			confirmDescription={
// 				confirmationData.hasOwnProperty('confirmDescription')
// 					? confirmationData.confirmDescription
// 					: ''
// 			}
// 			isLoading={
// 				confirmationData.hasOwnProperty('isLoading')
// 					? confirmationData.isLoading
// 					: false
// 			}
// 			isDelete={true}
// 		/>
// 	);
// };

// export default FkConfirmationModal;
