/**
 * External dependencies
 */
import classNames from 'classnames';
import { get, isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useEffect, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { Button, SVGIcon } from 'SUBLIUM/components';
import ConfigureShippingModal from './shipping-method';
import AddFeeModal from './fee';
import AddCoupon from './coupon';
import EditProductModal from './product';
import AddProductModal from './add-product';
import { currencyFactory, PRODUCT_PLACEHOLDER_IMAGE } from 'SUBLIUM/utils';
import ConfirmationModal from 'SUBLIUM/pages/components/confirmation-modal';
import {
	ConfirmationDispatchers,
	ConfirmationSelectors,
} from 'SUBLIUM/store/features/confirmation';
import { CART_ITEM_TYPES } from 'SUBLIUM/pages/components/cart-summary/utils';
import { SubscriptionsSelectors } from 'SUBLIUM/store/features/subscriptions';

const Cart = ({
	data: currentSubscription,
	onUpdate,
	isRefreshing,
	values,
}) => {
	const { cart } = SubscriptionsSelectors();
	const planType = parseInt(get(cart, 'data.item.plan_type'));
	const [modal, setModal] = useState({ type: '', data: {} });

	const { confirmationData } = ConfirmationSelectors();
	const { setConfirmationData } = ConfirmationDispatchers();

	const items = get(currentSubscription, 'subscription_items', []);

	const products = get(currentSubscription, 'products', {});

	// Group items by type for easier rendering and calculations
	const productItems = items.filter(
		(item) => parseInt(item.item_type) === CART_ITEM_TYPES.PRODUCT
	);

	const shippingItems = items.filter(
		(item) => parseInt(item.item_type) === CART_ITEM_TYPES.SHIPPING
	);
	const taxItems = items.filter(
		(item) => parseInt(item.item_type) === CART_ITEM_TYPES.TAX
	);
	const feeItems = items.filter(
		(item) => parseInt(item.item_type) === CART_ITEM_TYPES.FEE
	);
	const discountItems = items.filter(
		(item) => parseInt(item.item_type) === CART_ITEM_TYPES.DISCOUNT
	);

	// Calculation functions used by both Cart and CartSummary
	const calculateSubtotal = () =>
		productItems.reduce(
			(acc, item) => acc + get(item, 'item_data.subtotal', 0),
			0
		);

	const calculateDiscounts = () =>
		discountItems.reduce(
			(acc, item) => acc + parseFloat(get(item, 'item_data.discount', 0)),
			0
		);

	const calculateTaxes = () =>
		taxItems.reduce(
			(acc, item) => acc + parseFloat(get(item, 'item_data.amount', 0)),
			0
		);

	const calculateShipping = () =>
		shippingItems.reduce(
			(acc, item) => acc + parseFloat(get(item, 'item_data.total', 0)),
			0
		);

	const calculateFees = () =>
		feeItems.reduce(
			(acc, item) => acc + parseFloat(get(item, 'item_data.total', 0)),
			0
		);

	// Calculate all totals
	const subtotal = calculateSubtotal();
	const discountTotal = calculateDiscounts();
	const taxes = calculateTaxes();
	const shippingCost = calculateShipping();
	const fees = calculateFees();
	const total = subtotal + shippingCost + taxes + fees - discountTotal;

	const chosenMethod = get(currentSubscription, 'shipping.chosen_methods[0]');

	const needShipping = get(currentSubscription, 'need_shipping', false);

	useEffect(() => {
		if (needShipping && isEmpty(chosenMethod)) {
			setModal({ type: 'configure_shipping' });
		}
	}, [chosenMethod, needShipping]);

	// Event handlers
	const handleEdit = (action, data) => {
		if (action === 'edit_product') {
			setModal({ type: 'edit_product', data });
		}
	};

	const onClickRemoveProduct = (item) => {
		setConfirmationData({
			ID: [get(item, 'item_data.product_id')],
			title: {
				name: __('Remove Product', 'sublium-subscriptions-for-woocommerce'),
			},
			description: __(
				'You are about to remove this product. Once removed, it will no longer be available.',
				'sublium-subscriptions-for-woocommerce'
			),
			item,
			key: 'remove_product',
		});
	};

	const handleRemoveProduct = async () => {
		setConfirmationData({ ...confirmationData, isLoading: true });
		const item = get(confirmationData, 'item');
		const newData = {
			[get(item, 'item_data.product_id')]: {
				variant_id: get(item, 'item_data.variat_id'),
				plan: get(item, 'item_data.plan'),
			},
		};
		await onUpdate({ remove_items: newData });
		setConfirmationData({});
	};

	const onClickEditFee = (item) => {
		setModal({
			type: 'edit_fee',
			data: {
				name: get(item, 'item_data.name', ''),
				amount:
					get(item, 'item_data.total') ||
					get(item, 'item_data.amount', 0),
				originalName: get(item, 'item_data.name', ''),
			},
		});
	};

	const onClickRemoveFee = (item) => {
		setConfirmationData({
			ID: [item.item_id],
			title: {
				name: __('Remove Fee', 'sublium-subscriptions-for-woocommerce'),
			},
			description: __(
				'You are about to remove this fee. Once removed, it will no longer be available.',
				'sublium-subscriptions-for-woocommerce'
			),
			item,
			key: 'remove_fee',
		});
	};

	const handleRemoveFee = async () => {
		setConfirmationData({ ...confirmationData, isLoading: true });
		const item = get(confirmationData, 'item');
		await onUpdate({
			remove_fee: [get(item, 'item_data.name', '')],
		});
		setConfirmationData({});
	};

	const onClickEditDiscount = (item) => {
		setModal({
			type: 'edit_coupon',
			data: discountItems.map((item) => ({
				key: get(item, 'item_data.code', ''),
				label: get(item, 'item_data.code', ''),
				code: get(item, 'item_data.code', ''),
				id: get(item, 'item_data.code', ''),
			})),
		});
	};

	const onClickRemoveDiscount = (item) => {
		setConfirmationData({
			ID: [item.item_id],
			title: {
				name: __('Remove Coupon', 'sublium-subscriptions-for-woocommerce'),
			},
			description: __(
				'You are about to remove this coupon. Once removed, it will no longer be available.',
				'sublium-subscriptions-for-woocommerce'
			),
			item,
			key: 'remove_discount',
		});
	};

	const handleRemoveDiscount = async () => {
		setConfirmationData({ ...confirmationData, isLoading: true });
		const item = get(confirmationData, 'item');
		await onUpdate({
			remove_coupon: [get(item, 'item_data.code', '')],
		});
		setConfirmationData({});
	};

	// Reusable row renderer for both Cart and CartSummary
	const renderCartRow = (item, index, showActions = true) => {
		const productId = get(item, 'item_data.product_id', '');
		const name = get(item, 'item_data.name', '');
		const quantity = get(item, 'item_data.quantity', 0);
		const itemTotal = get(item, 'item_data.subtotal', 0);

		return (
			<tr
				key={`cart-row-${index}`}
				className={classNames({
					'is-last': productItems.length - 1 === index,
				})}
			>
				<td className="fk-flex fk-g8">
					<img
						src={
							get(
								products,
								`${get(item, `item_data.variation_id`)}.image`
							) ||
							get(products, `${productId}.image`) ||
							PRODUCT_PLACEHOLDER_IMAGE
						}
						height={36}
						width={36}
						alt=""
						className={classNames('fk-br-4', {
							'fk-border-1': get(products, `${productId}.image`),
						})}
					/>
					<div>{name}</div>
				</td>
				<td className="fk-text-light fk-text-center">{quantity}</td>
				<td className="fk-text-right">
					{currencyFactory.formatAmount(itemTotal)}
				</td>
				{planType !== 3 && showActions && (
					<td>
						<div className="fk-flex fk-space-between fk-g8">
							<Button
								type="no-style"
								disabled={true}
								tooltip={__('Edit (Pro feature)', 'sublium-subscriptions-for-woocommerce')}
								tooltipAlign="center"
							>
								<SVGIcon icon="edit" size="16" />
							</Button>
							<Button
								type="no-style"
								disabled={true}
								tooltip={__('Remove (Pro feature)', 'sublium-subscriptions-for-woocommerce')}
								tooltipAlign="center"
							>
								<SVGIcon icon="trash" size="16" />
							</Button>
						</div>
					</td>
				)}
			</tr>
		);
	};

	// Reusable summary row renderer for both Cart and CartSummary
	const renderSummaryRow = (
		id,
		label,
		amount,
		editAction = null,
		deleteAction = null
	) => {
		const isDiscount = id.includes('discount');
		return (
			<tr
				key={id}
				className={classNames(`summary`, {
					subtotal: id === 'subtotal',
				})}
			>
				<td colSpan="2" className={`fk-text-light`}>
					{label}
				</td>
				<td
					className={classNames(`fk-text-right`, {
						'fk-text-green': isDiscount,
					})}
				>
					{isDiscount && '-'}
					{currencyFactory.formatAmount(amount)}
				</td>
				{planType !== 3 && (
					<td>
						{(editAction || deleteAction) && (
							<div className="fk-flex fk-space-between">
								<Button
									type="no-style"
									disabled={true}
									tooltip={__('Edit (Pro feature)', 'sublium-subscriptions-for-woocommerce')}
								>
									<SVGIcon icon="edit" size="16" />
								</Button>
								<Button
									type="no-style"
									disabled={true}
									className="fk-ml-auto"
									tooltip={__('Delete (Pro feature)', 'sublium-subscriptions-for-woocommerce')}
								>
									<SVGIcon icon="trash" size="16" />
								</Button>
							</div>
						)}
					</td>
				)}
			</tr>
		);
	};

	// All cart editing actions are pro features - not available in lite
	const actions = [];

	const handleAddProduct = async (data) => {
		const newData = data.map(({ parent, id, qty, plan }) => ({
			id: parent || id,
			variation_id: parent ? id : undefined,
			qty,
			plan,
		}));
		await onUpdate({ products: newData });
		setModal({ type: false });
	};

	const handleEditProduct = async (data) => {
		const newData = {
			[get(data, 'item_data.product_id')]: {
				qty: get(data, 'item_data.quantity', 1),
				amount: get(data, 'item_data.subtotal'),
				variation_id: get(data, 'item_data.variation_id'),
				plan: get(data, 'item_data.plan'),
			},
		};
		await onUpdate({ update_items: newData });
		setModal({ type: false });
	};

	const handleAddShipping = async (data) => {
		await onUpdate({ shipping: data });
		setModal({ type: false });
	};

	const handleAddFee = async (data) => {
		await onUpdate({ fee: [{ name: data.name, cost: data.amount }] });
		setModal({ type: false });
	};

	const handleEditFee = async (data) => {
		const updateData = {
			fee: [{ name: data.name, cost: data.amount }],
		};

		// If the fee name changed, remove the old fee first
		if (data.originalName && data.originalName !== data.name) {
			updateData.remove_fee = [data.originalName];
		}

		await onUpdate(updateData);
		setModal({ type: false });
	};

	const handleAddCoupon = async (data) => {
		await onUpdate({
			coupon: data.map(({ code, id }) => ({
				code,
				id,
			})),
		});
		setModal({ type: false });
	};

	const handleEditCoupon = async (data) => {
		const existingCoupons = discountItems.map(({ item_data }) => ({
			code: item_data.code,
			id: item_data.id,
		}));

		const newCoupons = data.map(({ code, id }) => ({ code, id }));

		// Find unique codes in each array
		const existingCodes = existingCoupons.map((c) => c.code);
		const newCodes = newCoupons.map((c) => c.code);

		// Find coupons to add (in new but not in existing)
		const couponsToAdd = newCoupons.filter(
			(c) => !existingCodes.includes(c.code)
		);

		// Find coupons to remove (in existing but not in new)
		const couponsToRemove = existingCoupons
			.filter((c) => !newCodes.includes(c.code))
			.map((c) => c.code);

		// If no changes, just close modal
		if (couponsToAdd.length === 0 && couponsToRemove.length === 0) {
			setModal({ type: false });
			return;
		}

		// Prepare update data
		const updateData = {};
		if (couponsToAdd.length > 0) {
			updateData.coupon = couponsToAdd;
		}
		if (couponsToRemove.length > 0) {
			updateData.remove_coupon = couponsToRemove;
		}

		await onUpdate(updateData);
		setModal({ type: false });
	};

	const closeModal = () => setModal({ type: false });

	const renderModals = () => (
		<>
			{modal.type === 'add_product' && (
				<AddProductModal
					onRequestClose={closeModal}
					handleAddProduct={handleAddProduct}
					isLoading={isRefreshing}
					onUpdate={onUpdate}
					id={currentSubscription.id}
					frequency={get(values, 'billing_frequency')}
					interval={get(values, 'billing_interval')}
					period={get(values, 'billing_length')}
				/>
			)}

			{modal.type === 'configure_shipping' && (
				<ConfigureShippingModal
					onRequestClose={closeModal}
					onConfirm={handleAddShipping}
					data={currentSubscription.shipping}
					isLoading={isRefreshing}
				/>
			)}

			{modal.type === 'add_fee' && (
				<AddFeeModal
					onRequestClose={closeModal}
					id={currentSubscription.id}
					onConfirm={handleAddFee}
					initialValue={modal.data}
					isLoading={isRefreshing}
					existingFees={feeItems}
				/>
			)}

			{modal.type === 'edit_fee' && (
				<AddFeeModal
					onRequestClose={closeModal}
					id={currentSubscription.id}
					onConfirm={handleEditFee}
					initialValue={modal.data}
					isLoading={isRefreshing}
					isEdit={true}
					existingFees={feeItems}
				/>
			)}

			{modal.type === 'add_coupon' && (
				<AddCoupon
					onRequestClose={closeModal}
					id={currentSubscription.id}
					onConfirm={handleAddCoupon}
					isLoading={isRefreshing}
				/>
			)}

			{modal.type === 'edit_coupon' && (
				<AddCoupon
					onRequestClose={closeModal}
					id={currentSubscription.id}
					onConfirm={handleEditCoupon}
					isLoading={isRefreshing}
					isEdit={true}
					initialCoupons={modal.data}
				/>
			)}

			{modal.type === 'edit_product' && (
				<EditProductModal
					onRequestClose={closeModal}
					product={modal.data}
					products={products}
					onConfirm={handleEditProduct}
					isLoading={isRefreshing}
				/>
			)}
			<ConfirmationModal
				onConfirm={() => {
					switch (confirmationData.key) {
						case 'remove_product':
							handleRemoveProduct();
							break;
						case 'remove_fee':
							handleRemoveFee();
							break;
						case 'remove_discount':
							handleRemoveDiscount();
							break;
						default:
							break;
					}
				}}
			/>
		</>
	);

	return (
		<div className="fk-subscription-edit__pricing fk-mt-36">
			{/* Header */}
			<div className="fk-flex fk-g8 fk-pb-8 fk-border-bottom-1 fk-w-full fk-heading-3 fk-mb-16">
				<span className="fk-flex fk-center fk-p-4 fk-w-28 fk-h-28 fk-br-round fk-bg-grey">
					<SVGIcon icon="revenue" size="20" />
				</span>
				{__('Pricing', 'sublium-subscriptions-for-woocommerce')}
			</div>

			{/* Cart Table */}
			<div className="fk-subscription-edit__cart">
				<table className="fk-text-2">
					<thead>
						<tr>
							<th>{__('Items', 'sublium-subscriptions-for-woocommerce')}</th>
							<th>{__('QTY', 'sublium-subscriptions-for-woocommerce')}</th>
							<th className="fk-text-right">
								{__('Cost', 'sublium-subscriptions-for-woocommerce')}
							</th>
							{planType !== 3 && <th></th>}
						</tr>
					</thead>
					<tbody>
						{/* Product Items */}
						{productItems.map((item, index) =>
							renderCartRow(item, index)
						)}

						{/* Summary Rows */}
						{renderSummaryRow(
							'subtotal',
							__('Sub Total', 'sublium-subscriptions-for-woocommerce'),
							subtotal
						)}

						{/* Tax Items */}
						{taxItems.map((tax, index) =>
							renderSummaryRow(
								`tax_${index}`,
								__('Tax', 'sublium-subscriptions-for-woocommerce') +
									(get(tax, 'item_data.label', '')
										? ` (${get(tax, 'item_data.label', '')})`
										: ''),
								get(tax, 'item_data.amount', 0),
								false,
								false
							)
						)}

						{/* Shipping Items */}
						{needShipping &&
							shippingItems.map((shipping, index) =>
								renderSummaryRow(
									`shipping_${index}`,
									__('Shipping', 'sublium-subscriptions-for-woocommerce') +
										(get(
											shipping,
											'item_data.method_title',
											''
										)
											? ` (${get(shipping, 'item_data.method_title', '')})`
											: ''),
									get(shipping, 'item_data.total', 0),
									false,
									false
								)
							)}

						{/* Fee Items */}
						{feeItems.map((fee, index) =>
							renderSummaryRow(
								`fee_${index}`,
								__('Fee', 'sublium-subscriptions-for-woocommerce') +
									(get(fee, 'item_data.name', '')
										? ` (${get(fee, 'item_data.name', '')})`
										: ''),
								get(fee, 'item_data.total') ||
									get(fee, 'item_data.amount', 0),
								() => onClickEditFee(fee),
								() => onClickRemoveFee(fee)
							)
						)}

						{/* Discount Items */}
						{discountItems.map((discount, index) =>
							renderSummaryRow(
								`discount_${index}`,
								__('Discount', 'sublium-subscriptions-for-woocommerce') +
									(get(discount, 'item_data.code', '')
										? ` (${get(discount, 'item_data.code', '')})`
										: ''),
								get(discount, 'item_data.discount', 0),
								() => onClickEditDiscount(discount),
								() => onClickRemoveDiscount(discount)
							)
						)}

						{/* Total Row */}
						<tr className="fk-border-top-1">
							<td colSpan="2" className="fk-heading-3">
								{__('Total', 'sublium-subscriptions-for-woocommerce')}
							</td>
							<td className="fk-heading-3 fk-text-right">
								{currencyFactory.formatAmount(total)}
							</td>
							{planType !== 3 && <td></td>}
						</tr>
					</tbody>
				</table>
			</div>

			{/* Action Buttons - Pro features only, none available in lite */}
			{actions.length > 0 && (
				<div className="fk-flex fk-g8 fk-mt-16">
					{actions.map(({ label, action }) => (
						<Button
							key={label}
							type="secondary"
							size="sm"
							onClick={action}
						>
							{label}
						</Button>
					))}
				</div>
			)}

			{/* Modals */}
			{renderModals()}
		</div>
	);
};

export default Cart;
