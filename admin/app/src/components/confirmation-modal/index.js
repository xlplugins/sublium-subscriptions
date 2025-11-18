/* eslint-disable jsx-a11y/click-events-have-key-events */
/* eslint-disable jsx-a11y/no-static-element-interactions */
/* eslint-disable @wordpress/i18n-no-collapsible-whitespace */
/* eslint-disable @wordpress/i18n-no-variables */

/**
 * External dependencies
 */
import { isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useState, useContext } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { SnackBarContext } from '../utils';
import Button from '../button';
import Modal from '../modal';

const ConfirmationModal = (props) => {
	const showSnackBar = useContext(SnackBarContext);
	const {
		confirmText = '',
		confirmButtonText = 'Confirm',
		cancelButtonText = 'Cancel',
		onConfirm = () => {},
		onCancel = () => {},
		isLoading = false,
		disabled = false,
		successMessage = '',
		errorMessage = '',
		onRequestClose,
		isOpen = false,
		isDelete = false,
		autoHide = 2000,
		description = '',
		deleteEntityName = '',
		modalTitle = '',
		content = '',
		showSuccessMsg = false,
		showErrorMsg = false,
		closeIcon = false,
		l2Content = '',
		modalClass = 'fk-admin-modal-480',
		showCancel = true,
		hasReverseActions = false,
	} = props;
	const [loading, setLoading] = useState(false);

	useEffect(() => {
		if (!!successMessage) {
			if (showSuccessMsg) {
				showSnackBar(successMessage);
				// hideSnackBar(showSnackBar, autoHide);
			}
			onSecondaryClick();
		} else if (!!errorMessage) {
			if (showErrorMsg) {
				showSnackBar(errorMessage);
				// hideSnackBar(showSnackBar, autoHide);
			}
		}
	}, [successMessage, errorMessage]);

	const onSecondaryClick = () => {
		if (!!onRequestClose) {
			onRequestClose();
		} else if (!!onCancel) {
			onCancel();
		}
	};

	const onPrimaryClick = async () => {
		setLoading(true);
		if (!!onConfirm) {
			onConfirm();
			setLoading(false);
		}
	};

	const getModalContent = () => {
		// if ( !! errorMessage ) {
		// 	return (
		// 		<div
		// 			className="fk-h4 fk-h4-grey"
		// 			style={ { marginBottom: 0 } }
		// 		>
		// 			{ errorMessage }
		// 		</div>
		// 	);
		// }
		return (
			<>
				{isDelete ? (
					<div className="fk-h4" style={{ marginBottom: 0 }}>
						{deleteEntityName ? (
							<>
								{__(
									`You are about to ${confirmButtonText.toLowerCase()}`,
									'sublium-subscriptions-for-woocommerce'
								)}
								<strong> {deleteEntityName}. </strong>
								{__(
									`This action cannot be undone. Cancel to stop, ${confirmButtonText} to proceed.`,
									'sublium-subscriptions-for-woocommerce'
								)}
							</>
						) : (
							<>
								{!isEmpty(description)
									? description
									: __(
											'Once you delete this item. It will no longer available.',
											'sublium-subscriptions-for-woocommerce'
										)}
							</>
						)}
					</div>
				) : (
					<>
						<div className="fk-h1">{confirmText}</div>
						{(description || content) && (
							<div>{description ? description : content}</div>
						)}
					</>
				)}
			</>
		);
	};

	return isOpen ? (
		<Modal
			title={modalTitle}
			onRequestClose={() => onRequestClose()}
			className={'fk-admin-modal ' + modalClass}
			footer={
				<>
					{errorMessage ? (
						<div className={'fk_text_right fk-pb-24 fk-mt-24'}>
							<Button type="primary" onClick={onSecondaryClick}>
								{__(
									'OK',
									'sublium-subscriptions-for-woocommerce'
								)}
							</Button>
						</div>
					) : (
						<div
							className={
								'fk-pb-24 fk-display-flex fk-flex-end fk-mt-24'
							}
						>
							{!closeIcon && (
								<>
									{showCancel && (
										<Button
											className={'fk-cancel-btn'}
											onClick={
												hasReverseActions
													? onPrimaryClick
													: onSecondaryClick
											}
											disabled={loading || isLoading || disabled}
											isLoading={
												hasReverseActions
													? loading || isLoading
													: false
											}
											label={cancelButtonText}
											type="tertiary"
										/>
									)}
									<Button
										type={isDelete ? 'danger' : 'primary'}
										disabled={loading || isLoading || disabled}
										isLoading={
											hasReverseActions
												? false
												: loading || isLoading
										}
										onClick={
											hasReverseActions
												? onSecondaryClick
												: onPrimaryClick
										}
										className={
											isDelete ? 'fk-delete-btn' : ''
										}
										label={confirmButtonText}
									/>
								</>
							)}
						</div>
					)}
				</>
			}
		>
			<div className="fk-form">
				{getModalContent()}

				{l2Content ? <div className="fk-mt-16">{l2Content}</div> : null}
			</div>
		</Modal>
	) : null;
};

export default ConfirmationModal;
