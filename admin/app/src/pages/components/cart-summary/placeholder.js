/**
 * Internal dependencies
 */
import { Placeholder } from 'SUBLIUM/components';
import './style.scss';

const CartSummaryPlaceholder = () => {
	return (
		<table className="fk-cart-summary fk-text-2">
			<tbody>
				{/* Product Items Placeholder */}
				{[...Array(2)].map((_, index) => (
					<tr key={`product-${index}`} className="product-items">
						<td>
							<div className="fk-flex fk-g8">
								<Placeholder h={36} w={36} br={4} />
								<Placeholder h={20} w={150} />
							</div>
						</td>
						<td className="fk-text-light">
							<Placeholder h={20} w={40} />
						</td>
						<td className="fk-text-right">
							<Placeholder h={20} w={60} ml="auto" />
						</td>
					</tr>
				))}

				{/* Subtotal Placeholder */}
				<tr className="summary subtotal">
					<td colSpan="2">
						<Placeholder h={20} w={80} />
					</td>
					<td className="fk-text-right">
						<Placeholder h={20} w={60} ml="auto" />
					</td>
				</tr>

				{/* Shipping Placeholder */}
				<tr className="summary">
					<td colSpan="2">
						<Placeholder h={20} w={120} />
					</td>
					<td className="fk-text-right">
						<Placeholder h={20} w={60} ml="auto" />
					</td>
				</tr>

				{/* Tax Placeholder */}
				<tr className="summary">
					<td colSpan="2">
						<Placeholder h={20} w={100} />
					</td>
					<td className="fk-text-right">
						<Placeholder h={20} w={60} ml="auto" />
					</td>
				</tr>
			</tbody>

			{/* Total Placeholder */}
			<tfoot>
				<tr className="fk-heading-3">
					<td colSpan="2">
						<Placeholder h={24} w={60} />
					</td>
					<td className="fk-text-right">
						<Placeholder h={24} w={80}  ml="auto" />
					</td>
				</tr>
			</tfoot>
		</table>
	);
};

export default CartSummaryPlaceholder;

