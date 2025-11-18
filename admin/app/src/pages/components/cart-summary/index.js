/**
 * External dependencies
 */
import classNames from 'classnames';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import { currencyFactory, PRODUCT_PLACEHOLDER_IMAGE } from 'SUBLIUM/utils';
import { CART_ITEM_TYPES } from './utils';
import { get } from 'lodash';

const CartSummary = ({ items = [], products = {} }) => {
	// Filter items by type
	const productItems = items.filter(
		(item) => parseInt(item.item_type) === CART_ITEM_TYPES.PRODUCT
	);
	const discountItems = items.filter(
		(item) => parseInt(item.item_type) === CART_ITEM_TYPES.DISCOUNT
	);
	const taxItems = items.filter(
		(item) => parseInt(item.item_type) === CART_ITEM_TYPES.TAX
	);
	const shippingItems = items.filter(
		(item) => parseInt(item.item_type) === CART_ITEM_TYPES.SHIPPING
	);
	const feeItems = items.filter(
		(item) => parseInt(item.item_type) === CART_ITEM_TYPES.FEE
	);

	// Calculate subtotal for product items
	const subtotal = productItems.reduce(
		(acc, item) => acc + parseFloat(item?.item_data?.subtotal || 0),
		0
	);

	// Calculate total discount amount across all discount items
	const discountTotal = discountItems.reduce(
		(acc, item) => acc + parseFloat(item?.item_data?.discount || 0),
		0
	);

	// Calculate total taxes for tax items using tax_total directly
	const taxes = taxItems.reduce(
		(acc, item) => acc + parseFloat(item?.item_data?.amount || 0),
		0
	);

	// Calculate total shipping cost for shipping items
	const shippingCost = shippingItems.reduce(
		(acc, item) => acc + parseFloat(item?.item_data?.total || 0),
		0
	);

	// Calculate total fees for fee items
	const fees = feeItems.reduce(
		(acc, item) => acc + parseFloat(item?.item_data?.total || 0),
		0
	);

	// Calculate final total
	const total = subtotal + shippingCost + taxes + fees - discountTotal;

	return (
		<table className="fk-cart-summary fk-text-2">
			<tbody>
				{/* Product Items */}
				{productItems.map((item, index) => {
					const productImage =
						get(
							products,
							`${get(item, `item_data.variation_id`)}.image`
						) ||
						get(
							products,
							`${get(item, `item_data.product_id`)}.image`
						);
					return (
						<tr key={index} className="product-items">
							<td>
								<div className="fk-flex fk-g8">
									<img
										src={
											productImage ||
											PRODUCT_PLACEHOLDER_IMAGE
										}
										alt=""
										height="36"
										width="36"
										className={classNames('fk-br-4', {
											'fk-border-1': productImage,
										})}
									/>
									{item?.item_data?.name || ''}
								</div>
							</td>
							<td className="fk-text-light">
								{__('Qty', 'sublium-subscriptions-for-woocommerce')}{' '}
								{item?.item_data?.quantity || 0}
							</td>
							<td className="fk-text-right">
								{currencyFactory.formatAmount(
									parseFloat(item?.item_data?.subtotal || 0)
								)}
							</td>
						</tr>
					);
				})}

				{/* Subtotal */}
				{productItems.length > 0 && (
					<tr className="summary subtotal">
						<td colSpan="2">Sub Total</td>
						<td className="fk-text-right">
							{currencyFactory.formatAmount(subtotal)}
						</td>
					</tr>
				)}

				{/* Shipping Cost */}
				{shippingItems.map((item, index) => (
					<tr className="summary" key={index}>
						<td colSpan="2">
							{__('Shipping', 'sublium-subscriptions-for-woocommerce')} (
							{item?.item_data?.method_title || ''})
						</td>
						<td className="fk-text-right">
							{currencyFactory.formatAmount(
								parseFloat(item?.item_data?.total || 0)
							)}
						</td>
					</tr>
				))}

				{/* Taxes */}
				{taxItems.map((item, index) => (
					<tr className="summary" key={index}>
						<td colSpan="2">
							{__('Tax', 'sublium-subscriptions-for-woocommerce')} (
							{item?.item_data?.label || ''})
						</td>
						<td className="fk-text-right">
							{currencyFactory.formatAmount(
								parseFloat(item?.item_data?.amount || 0)
							)}
						</td>
					</tr>
				))}

				{/* Fees */}
				{feeItems.map((item, index) => (
					<tr className="summary" key={index}>
						<td colSpan="2">
							{__('Fee', 'sublium-subscriptions-for-woocommerce')} (
							{item?.item_data?.name || ''})
						</td>
						<td className="fk-text-right">
							{currencyFactory.formatAmount(
								parseFloat(item?.item_data?.total || 0)
							)}
						</td>
					</tr>
				))}

				{/* Discounts */}
				{discountItems.map((item, index) => (
					<tr className="summary" key={index}>
						<td colSpan="2">
							{__('Discount', 'sublium-subscriptions-for-woocommerce')} (
							{item?.item_data?.code || ''})
						</td>
						<td className="fk-text-right fk-text-green">
							-{' '}
							{currencyFactory.formatAmount(
								parseFloat(item?.item_data?.discount || 0)
							)}
						</td>
					</tr>
				))}
			</tbody>

			{/* Total */}
			<tfoot>
				<tr className="fk-heading-3">
					<td colSpan="2">{__('Total', 'sublium-subscriptions-for-woocommerce')}</td>
					<td className="fk-text-right">
						{currencyFactory.formatAmount(total)}
					</td>
				</tr>
			</tfoot>
		</table>
	);
};

export default CartSummary;
