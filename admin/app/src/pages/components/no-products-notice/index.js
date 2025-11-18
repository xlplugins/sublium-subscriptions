/**
 * External dependencies
 */
import classNames from 'classnames';

/**
 * Wordpress dependencies
 */
import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { Button, Notice } from 'SUBLIUM/components';
import { getCreateProductLink } from 'SUBLIUM/utils';
import { utilsSelectors } from 'SUBLIUM/store/features/utils';

const productLabels = {
	1: __(' physical', 'sublium-subscriptions-for-woocommerce'),
	2: __(' virtual', 'sublium-subscriptions-for-woocommerce'),
	3: __('', 'sublium-subscriptions-for-woocommerce'),
};

export const useNoProductsNotice = (planType) => {
	const { storeHasProducts } = utilsSelectors();

	const showNotice = !storeHasProducts(planType);
	return { showNotice };
};

const NoProductsNotice = ({ planType, className }) => {
	const { showNotice } = useNoProductsNotice(planType);
	const [showLoading, setShowLoading] = useState(false);

	if (!showNotice) {
		return null;
	}
	return (
		<Notice
			status="warning"
			text={
				<span>
					<strong>
						{__('Information: ', 'sublium-subscriptions-for-woocommerce')}
					</strong>
					{sprintf(
						__(
							'No%s products are available on your WooCommerce store.',
							'sublium-subscriptions-for-woocommerce'
						),
						productLabels[parseInt(planType)]
					)}
				</span>
			}
			isdismissable={false}
			className={classNames('fk-mt-24', className)}
			action={
				<Button
					onClick={() => {
						setShowLoading(true);
						window.location.href = getCreateProductLink();
					}}
					type="black"
					size="sm"
					isLoading={showLoading}
					disabled={showLoading}
				>
					{__('Add New Product', 'sublium-subscriptions-for-woocommerce')}
				</Button>
			}
		/>
	);
};

export default NoProductsNotice;
