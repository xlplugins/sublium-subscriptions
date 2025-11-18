/**
 * External dependencies
 */
import { get, set } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { Button, Modal } from 'SUBLIUM/components';
import Form from 'SUBLIUM/components/form';
import { currencySymbol, PRODUCT_PLACEHOLDER_IMAGE } from 'SUBLIUM/utils';
import classNames from 'classnames';

const formFields = [
	{
		type: 'number',
		key: 'amount',
		label: __('Amount', 'sublium-subscriptions-for-woocommerce'),
		prefix: currencySymbol,
		required: true,
	},
	{
		type: 'number',
		key: 'quantity',
		label: __('Qty', 'sublium-subscriptions-for-woocommerce'),
		required: true,
	},
];

const EditProductModal = ({
	onRequestClose,
	onConfirm,
	product,
	products,
	isLoading,
}) => {
	const formRef = useRef(null);
	const [values, setValues] = useState({
		amount: parseFloat(product.item_data.subtotal),
		quantity: product.item_data.quantity,
	});

	const onSubmit = (vals) => {
		const newProduct = product;
		set(newProduct, 'item_data.subtotal', parseFloat(vals.amount));
		set(newProduct, 'item_data.quantity', vals.quantity);
		onConfirm(newProduct);
	};

	const productImage = get(
		products,
		`${get(product, 'item_data.product_id', '')}.image`,
		''
	);

	return (
		<Modal
			size="480"
			title={__('Edit Product', 'sublium-subscriptions-for-woocommerce')}
			className="fk-subscription-edit__edit-product"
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
						disabled={isLoading}
						isLoading={isLoading}
					>
						{__('Update', 'sublium-subscriptions-for-woocommerce')}
					</Button>
				</>
			}
		>
			<div className="fk-flex fk-g12 fk-mb-24">
				<img
					src={productImage || PRODUCT_PLACEHOLDER_IMAGE}
					height={36}
					width={36}
					className={classNames('fk-br-4', {
						'fk-border-1': productImage,
					})}
					alt=""
				/>
				<div className="fk-text-3">{product.item_data.name}</div>
			</div>
			<Form
				initialValues={values}
				onChange={(val) => setValues(val)}
				onSubmit={onSubmit}
				fields={formFields}
				// isLoading={isLoading}
				ref={formRef}
			></Form>
		</Modal>
	);
};

export default EditProductModal;
