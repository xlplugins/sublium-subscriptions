/**
 * External dependencies
 */
import { isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { Button, Modal } from 'SUBLIUM/components';
import { couponsCompleter } from './utils';
import Form from 'SUBLIUM/components/form';

const formFields = [
	{
		key: 'coupons',
		type: 'select',
		autocompleter: couponsCompleter(),
		label: __('Coupon', 'sublium-subscriptions-for-woocommerce'),
		required: true,
		multiple: true,
		isSearchable: true,
		isTagsOutside: true,
		class: 'fk-w-full',
	},
];

const validationRules = {
	coupons: (value) => {
		if (isEmpty(value)) {
			return __('Please select a coupon', 'sublium-subscriptions-for-woocommerce');
		}
		return null;
	},
};

const AddCouponModal = ({ onRequestClose, onConfirm, isLoading, isEdit = false, initialCoupons }) => {
	const [values, setValues] = useState({});
	const formRef = useRef(null);

	useEffect(() => {
		if (isEdit && !isEmpty(initialCoupons)) {
			setValues({
				coupons: initialCoupons,
			});
		}
	}, []);

	const onSubmit = () => {
		onConfirm(values.coupons);
	};
	return (
		<Modal
			size="480"
			title={isEdit ? __('Edit Coupon', 'sublium-subscriptions-for-woocommerce') : __('Add Coupon', 'sublium-subscriptions-for-woocommerce')}
			className="fk-subscription-edit__add-coupon"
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
						onClick={() => formRef?.current?.click()}
						isLoading={isLoading}
						disabled={isLoading}
					>
						{isEdit ? __('Update', 'sublium-subscriptions-for-woocommerce') : __('Add', 'sublium-subscriptions-for-woocommerce')}
					</Button>
				</>
			}
		>
			<Form
				initialValues={values}
				onChange={(val) => setValues(val)}
				onSubmit={onSubmit}
				validationRules={validationRules}
				fields={formFields}
				// isLoading={isLoading}
				ref={formRef}
			></Form>
		</Modal>
	);
};

export default AddCouponModal;
