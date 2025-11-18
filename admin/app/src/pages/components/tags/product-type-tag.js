/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { Tag } from 'SUBLIUM/components';

const ProductTypeTag = ({ isVirtual }) => {
	return (
		<Tag
			content={
				isVirtual ? __('Virtual', 'sublium-subscriptions-for-woocommerce') : __('Physical', 'sublium-subscriptions-for-woocommerce')
			}
		/>
	);
};
export default ProductTypeTag;
