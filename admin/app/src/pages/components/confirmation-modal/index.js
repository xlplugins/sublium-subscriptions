/**
 * External dependencies
 */
import { size, get, isEmpty, isFunction } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { memo, useCallback, useMemo } from '@wordpress/element';

/**
 * Internal dependencies
 */
import ConfirmationModal from 'SUBLIUM/components/confirmation-modal';
import {
	ConfirmationSelectors,
	ConfirmationDispatchers,
} from 'SUBLIUM/store/features/confirmation';

const FKConfirmationModal = ({
	confirmationData: propsConfirmationData,
	setConfirmationData: propsSetConfirmationData,
	onConfirm,
	onClose,
}) => {
	const selectors = ConfirmationSelectors();
	const dispatchers = ConfirmationDispatchers();
	const { confirmationData, setConfirmationData } = useMemo(() => {
		if (propsConfirmationData && propsSetConfirmationData) {
			return {
				confirmationData: propsConfirmationData,
				setConfirmationData: propsSetConfirmationData,
			};
		}

		return {
			confirmationData: selectors.confirmationData,
			setConfirmationData: dispatchers.setConfirmationData,
		};
	}, [propsConfirmationData, propsSetConfirmationData, selectors]);

	const modalTitle = useMemo(() => {
		const titleData = get(confirmationData, 'title', {});
		const idCount = size(get(confirmationData, 'ID', [0]));
		if (!isEmpty(titleData)) {
			return idCount > 1 ? titleData.groupName : titleData.name;
		}

		return idCount > 1
			? __('Delete Items', 'sublium-subscriptions-for-woocommerce')
			: __('Delete Item', 'sublium-subscriptions-for-woocommerce');
	}, [confirmationData]);

	const handleConfirm = useCallback(() => {
		if (get(confirmationData, 'confirmLink')) {
			window.open(get(confirmationData, 'confirmLink'), '_blank');
			setConfirmationData({});
		} else if (isFunction(onConfirm)) {
			onConfirm(
				get(confirmationData, 'ID'),
				get(confirmationData, 'actionId')
			);
		} else {
			setConfirmationData({});
		}
	}, [confirmationData]);

	const handleClose = useCallback(() => {
		if (isFunction(onClose)) {
			onClose();
		}
		setConfirmationData({});
	}, [setConfirmationData]);

	const modalProps = useMemo(
		() => ({
			modalTitle,
			description: get(confirmationData, 'description', ''),
			confirmButtonText: get(
				confirmationData,
				'confirmBtn',
				__('Confirm', 'sublium-subscriptions-for-woocommerce')
			),
			cancelButtonText: get(
				confirmationData,
				'cancelBtn',
				__('Cancel', 'sublium-subscriptions-for-woocommerce')
			),
			onConfirm: handleConfirm,
			onRequestClose: handleClose,
			isOpen: !isEmpty(confirmationData),
			isLoading: get(confirmationData, 'isLoading', false),
			showCancel: get(confirmationData, 'showCancel', true),
			isDelete: get(confirmationData, 'isDelete', true),
			hasReverseActions: get(confirmationData, 'hasReverseActions', false),
			disabled: get(confirmationData, 'disabled', false),
		}),
		[confirmationData, modalTitle, handleConfirm, handleClose]
	);

	return <ConfirmationModal {...modalProps} />;
};

export default memo(FKConfirmationModal);
