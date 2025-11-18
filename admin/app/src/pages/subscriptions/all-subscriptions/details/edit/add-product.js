/**
 * External dependencies
 */
import { get, isArray, isEmpty } from 'lodash';
/**
 * Wordpress dependencies
 */
import { useState, useMemo } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import ProductModal from 'SUBLIUM/pages/components/product-modal';
import ChoosePlanModal from './choose-plan';
import { Button, Modal, useSnackbar } from 'SUBLIUM/components';
import { apiService } from 'SUBLIUM/api/apiServices';
import Link from 'SUBLIUM/packages/navigation/link';
import { getLinkHref } from 'SUBLIUM/utils';
import { SubscriptionsSelectors } from 'SUBLIUM/store/features/subscriptions';

const CART_ITEM_TYPES = {
	PRODUCT: 1,
	SHIPPING: 2,
	FEE: 3,
	DISCOUNT: 4,
	TAX: 5,
};

const AddProductModal = ({
	onRequestClose,
	handleAddProduct,
	isLoading,
	frequency,
	interval,
	period,
	id,
	onUpdate,
}) => {
	const { cart } = SubscriptionsSelectors();
	const planType = get(cart, 'data.item.plan_type');
	const [newProducts, setNewProducts] = useState([]);
	const [showChoosePlan, setShowChoosePlan] = useState(false);
	const [showConfirm, setShowConfirm] = useState(false);
	const { showSnackbar } = useSnackbar();
	const [isCreatingNew, setCreatingNew] = useState(false);
	const [newSubscriptionData, setNewSubscriptionData] = useState([]);
	const [newSubscription, setNewSubscription] = useState([]);
	const [existingUpdated, setExistingUpdated] = useState(false);
	const [productError, setProductError] = useState('');

	// Get existing product IDs from subscription
	const existingProductIds = useMemo(() => {
		const subscriptionItems = get(cart, 'data.item.subscription_items', []);
		const productItems = subscriptionItems.filter(
			(item) => parseInt(item.item_type) === CART_ITEM_TYPES.PRODUCT
		);
		return productItems.map((item) => 
			parseInt(get(item, 'item_data.product_id') || get(item, 'item_data.variation_id'))
		).filter(Boolean);
	}, [cart]);

	const createNewSubscription = async () => {
		const data = [];
		if (
			newSubscriptionData.hasOwnProperty('update') &&
			!isEmpty(newSubscriptionData.update)
		) {
			newSubscriptionData.update.map(({ parent, id, qty, plan }) => {
				data.push({
					id: parent || id,
					variation_id: parent ? id : '',
					qty,
					plan,
				});
			});
		}
		if (
			newSubscriptionData.hasOwnProperty('create') &&
			!isEmpty(newSubscriptionData.create)
		) {
			newSubscriptionData.create.map(({ parent, id, qty, plan }) => {
				data.push({
					id: parent || id,
					variation_id: parent ? id : '',
					qty,
					plan,
				});
			});
		}
		try {
			setCreatingNew(true);
			const args = ['POST', { products: data }];
			args[5] = 'wc/v3/sublium-subscriptions';
			await apiService(`/${id}/add_products`, ...args).then((res) => {
				if (
					res.hasOwnProperty('new_subscriptions') &&
					!isEmpty(res.new_subscriptions)
				) {
					setNewSubscription(res.new_subscriptions);
					setCreatingNew(false);
					if (
						res.hasOwnProperty('existing_subscription') &&
						!isEmpty(res.existing_subscription) &&
						res.existing_subscription.hasOwnProperty(
							'added_products'
						) &&
						!!res.existing_subscription.added_products
					) {
						setExistingUpdated(true);
					}
				} else {
					if (
						res.hasOwnProperty('existing_subscription') &&
						!isEmpty(res.existing_subscription) &&
						res.existing_subscription.hasOwnProperty(
							'added_products'
						) &&
						!!res.existing_subscription.added_products
					) {
						setExistingUpdated(true);
					}
					showSnackbar(__('Subscription Updated', 'sublium-subscriptions-for-woocommerce'));
					setCreatingNew(false);
					onRequestClose();
				}
			});
		} catch (error) {
			showSnackbar(
				error.hasOwnProperty('message')
					? error.message
					: __('Unable to add product', 'sublium-subscriptions-for-woocommerce')
			);
			setCreatingNew(false);
			onRequestClose();
		}
	};

	// Check if any selected product already exists in subscription
	const checkDuplicateProducts = (selectedProducts) => {
		if (!selectedProducts || selectedProducts.length === 0) {
			setProductError('');
			return false;
		}

		const selectedIds = selectedProducts.map((product) => parseInt(product.id));
		const hasDuplicate = selectedIds.some((selectedId) => 
			existingProductIds.includes(selectedId)
		);

		if (hasDuplicate) {
			setProductError(__('Error: Same product cannot be added to the subscription', 'sublium-subscriptions-for-woocommerce'));
			return true;
		}
		
		setProductError('');
		return false;
	};

	const handleProductSelection = (data) => {
		const hasDuplicate = checkDuplicateProducts(data);
		if (!hasDuplicate) {
			setNewProducts(data ? data : newProducts);
			setShowChoosePlan(true);
		}
	};

	return (
		<>
			{!showChoosePlan ? (
				<ProductModal
					onRequestClose={onRequestClose}
					onAdd={handleProductSelection}
					preselected={newProducts?.map(({ id }) => id)}
					returnobject={true}
					allowVariants={true}
					variantRequired={true}
					confirmBtnText={__('Next', 'sublium-subscriptions-for-woocommerce')}
					planType={planType}
					description={__(
						'If your product is not listed here, please verify its product type.',
						'sublium-subscriptions-for-woocommerce'
					)}
					error={productError}
				/>
			) : (
				<ChoosePlanModal
					onRequestClose={onRequestClose}
					onBack={() => setShowChoosePlan(false)}
					products={newProducts}
					onAdd={(data, createNew = []) => {
						if (!isEmpty(createNew)) {
							setNewSubscriptionData({
								update: data,
								create: createNew,
							});
							setShowConfirm(true);
							return;
						}
						handleAddProduct(data);
					}}
					isAdding={isLoading}
					frequency={frequency}
					interval={interval}
					period={period}
				/>
			)}
			{showConfirm && (
				<Confimration
					onRequestClose={() => {
						// if existing subscription updated reload by getcart API
						if (existingUpdated) {
							onUpdate({});
						}
						setExistingUpdated(false);
						setNewSubscriptionData([]);
						setNewSubscription([]);
						setShowConfirm(false);
						onRequestClose();
					}}
					onConfirm={() => createNewSubscription()}
					isLoading={isCreatingNew}
					createdSubData={newSubscription}
				/>
			)}
		</>
	);
};

const Confimration = ({
	onRequestClose,
	onConfirm,
	isLoading,
	createdSubData = [],
}) => {
	const afterCreate = !isLoading && !isEmpty(createdSubData);

	const getConfirmModalData = () => {
		if (isEmpty(createdSubData)) {
			return __(
				'The product can’t be added to the current subscription due to the current billing cycle. Would you like to create a new subscription for this product?',
				'sublium-subscriptions-for-woocommerce'
			);
		}

		const subscriptionCount = Object.keys(createdSubData).length;
		const isMultiple = subscriptionCount > 1;

		const message = isMultiple
			? __(
					'Based on the added products, new subscriptions have been created for the products:',
					'sublium-subscriptions-for-woocommerce'
			  )
			: __(
					'Based on the added product, a new subscription has been created for the product:',
					'sublium-subscriptions-for-woocommerce'
			  );

		return (
			<>
				{message}
				<div>
					<ul className="fk-list-ul">
						{Object.keys(createdSubData).map((newSub) => {
							const productData = createdSubData[newSub];
							const name = isArray(productData)
								? productData
										.map((product) => product.name)
										.join(', ')
								: '-';
							return (
								<li key={newSub} className={'fk-list-li'}>
									<span
										className={'fk-bold'}
									>{`'${name}'`}</span>
									{` with Subscription `}
									<Link
										className="fk-link fk-bold"
										href={getLinkHref(
											`/subscriptions/${newSub}/edit`
										)}
									>
										{`#${newSub}`}
									</Link>
								</li>
							);
						})}
					</ul>
				</div>
			</>
		);
	};

	return (
		<Modal
			size="480"
			title={ afterCreate ? __('Subscription Created', 'sublium-subscriptions-for-woocommerce') : __('Confirmation', 'sublium-subscriptions-for-woocommerce')}
			onRequestClose={onRequestClose}
			footer={
				afterCreate ? (
					<Button
						type="primary"
						onClick={onRequestClose}
						label={__('Close', 'sublium-subscriptions-for-woocommerce')}
					/>
				) : (
					<>
						<Button
							className={'fk-cancel-btn'}
							onClick={onRequestClose}
							label={__('Cancel', 'sublium-subscriptions-for-woocommerce')}
							type="tertiary"
						/>
						<Button
							type="primary"
							onClick={onConfirm}
							disabled={isLoading}
							isLoading={isLoading}
						>
							{__('Proceed', 'sublium-subscriptions-for-woocommerce')}
						</Button>
					</>
				)
			}
		>
			{getConfirmModalData()}
		</Modal>
	);
};

export default AddProductModal;
