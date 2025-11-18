/**
 * External dependencies
 */
import { get, isEmpty, trim } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { Button, Modal, Form } from 'SUBLIUM/components';
import { currencySymbol } from 'SUBLIUM/utils';

const formFields = [
	{
		type: 'text',
		key: 'name',
		label: __('Name', 'sublium-subscriptions-for-woocommerce'),
		required: true,
	},
	{
		type: 'number',
		key: 'amount',
		label: __('Amount', 'sublium-subscriptions-for-woocommerce'),
		prefix: currencySymbol,
		required: true,
		min: 0,
	},
];

const AddFeeModal = ({
	onRequestClose,
	onConfirm,
	initialValue,
	isLoading,
	isEdit = false,
	existingFees = [],
}) => {
	const [values, setValues] = useState({ name: '', amount: '' });
	const formRef = useRef(null);

	useEffect(() => {
		if (!isEmpty(initialValue)) {
			// Handle both direct initialValue and nested item_data
			const valueData = initialValue.item_data || initialValue;
			setValues({
				name: valueData.name || '',
				amount: valueData.amount || valueData.total || '',
			});
		}
	}, [initialValue]);

	const validationRules = {
		name: (value) => {
			if (!value || !trim(value)) {
				return __('Please enter name', 'sublium-subscriptions-for-woocommerce');
			}
			
			// Check for duplicate fee names
			const trimmedValue = value.trim();
			const originalName = get(initialValue, 'name') || get(initialValue, 'originalName', '');
			
			// When editing, allow the same name as the original
			if (isEdit && trimmedValue.toLowerCase() === originalName.toLowerCase()) {
				return null;
			}
			
			// Check if fee name already exists
			const isDuplicate = existingFees.some(
				(fee) => get(fee, 'item_data.name', '').toLowerCase() === trimmedValue.toLowerCase()
			);
			
			if (isDuplicate) {
				return __('A fee with this name already exists', 'sublium-subscriptions-for-woocommerce');
			}
			
			return null;
		},
		amount: (value) => {
			if (!value || !trim(value)) {
				return __('Please enter amount', 'sublium-subscriptions-for-woocommerce');
			}
			return null;
		},
	};

	return (
		<Modal
			size="480"
			title={isEdit ? __('Edit Fee', 'sublium-subscriptions-for-woocommerce') : __('Add Fee', 'sublium-subscriptions-for-woocommerce')}
			className="fk-subscription-edit__add-shipping"
			onRequestClose={onRequestClose}
			footer={
				<>
					<Button
						className={'fk-cancel-btn'}
						onClick={onRequestClose}
						label={__('Cancel', 'sublium-subscriptions-for-woocommerce')}
						type="tertiary"
					/>
					<Button
						type="primary"
						onClick={() => formRef.current?.click()}
						disabled={isLoading}
						isLoading={isLoading}
					>
						{isEdit
							? __('Update', 'sublium-subscriptions-for-woocommerce')
							: __('Add', 'sublium-subscriptions-for-woocommerce')}
					</Button>
				</>
			}
		>
			<Form
				initialValues={values}
				onChange={(val) => setValues(val)}
				onSubmit={(val) => {
					// Include originalName when editing
					const submitData = isEdit && initialValue
						? { ...val, originalName: initialValue.originalName || initialValue.name }
						: val;
					onConfirm(submitData);
				}}
				fields={formFields}
				validationRules={validationRules}
				// isLoading={isLoading}
				ref={formRef}
			></Form>
		</Modal>
	);
};

export default AddFeeModal;
