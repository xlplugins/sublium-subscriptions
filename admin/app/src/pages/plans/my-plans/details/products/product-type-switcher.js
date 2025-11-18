/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { RadioControl } from 'SUBLIUM/components';

const ProductTypeSwitcher = ({ className, onUpdate, productType }) => {
	const handleChange = (val) => {
		onUpdate({ product_type: parseInt(val) });
	};

	return (
		<RadioControl
			options={[
				{
					key: 1,
					label: __(
						'Apply Selling Plan to Specific Products',
						'sublium-subscriptions-for-woocommerce'
					),
				},
				{
					key: 2,
					label: __(
						'Apply Selling Plan to Categories, Tags and Brands ',
						'sublium-subscriptions-for-woocommerce'
					),
				},
			]}
			inline
			className={className}
			value={parseInt(productType || 1)}
			onChange={handleChange}
		/>
	);
};

export default ProductTypeSwitcher;
