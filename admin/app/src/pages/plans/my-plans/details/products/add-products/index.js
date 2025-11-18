/**
 * External dependencies
 */
import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { PlansSelectors } from 'SUBLIUM/store/features/plans';
import { Button } from 'SUBLIUM/components';
import ProductModal from 'SUBLIUM/pages/components/product-modal';
import { utilsSelectors } from 'SUBLIUM/store/features/utils';

const modalTitle = {
	1: __('Select Physical Products', 'sublium-subscriptions-for-woocommerce'),
	2: __('Select Virtual Products', 'sublium-subscriptions-for-woocommerce'),
	3: __('Select Products', 'sublium-subscriptions-for-woocommerce'),
};

const AddProducts = ({
	selectedProducts = [],
	onUpdate,
	className,
	planType,
	size
}) => {
	const [showProductModal, setShowProductModal] = useState(false);
	const { storeHasProducts } = utilsSelectors();
	const onAddProduct = async (products) => {
		await onUpdate(products);
		setShowProductModal(false);
	};

	return (
		<>
			<Button
				type="secondary"
				size={size}
				onClick={() => setShowProductModal(true)}
				className={className}
				disabled={!storeHasProducts(planType)}
			>
				{__('Add Product', 'sublium-subscriptions-for-woocommerce')}
			</Button>
			{showProductModal && (
				<ProductModal
					onRequestClose={() => setShowProductModal(false)}
					onAdd={onAddProduct}
					isSaving={false}
					planType={planType}
					title={modalTitle[planType]}
					description={__(
						'If your product is not listed here, please verify its product type.',
						'sublium-subscriptions-for-woocommerce'
					)}
					excludeIds={selectedProducts}
				/>
			)}
		</>
	);
};

export default AddProducts;
