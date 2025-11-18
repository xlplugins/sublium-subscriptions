/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { getProLink } from 'SUBLIUM/utils';
import { Notice } from 'SUBLIUM/components';

const TransactionFeeNotice = ({ className, placement }) => {
	return (
		<Notice
			status="warning"
			text={
				<span className="fk-text-7">
					<strong>
						{__('Pay-as-you-go Subscription Pricing', 'sublium-subscriptions-for-woocommerce')}
					</strong>
					<br />
					{__(
						'1.9% fee per-subscription transaction + standard gateway fees.',
						'sublium-subscriptions-for-woocommerce'
					)}
					<a
						href={getProLink([
							placement,
							'Transaction',
							'Fee',
							'Noticebar',
						])}
						target="_blank"
						rel="noreferrer"
						className="fk-link fk-underline"
					>
						{__('Upgrade to Pro', 'sublium-subscriptions-for-woocommerce')}
					</a>
					{__(
						' to remove subscription transaction fees and unlock powerful features.',
						'sublium-subscriptions-for-woocommerce'
					)}
				</span>
			}
			className={className}
			isdismissable={false}
		/>
	);
};

export default TransactionFeeNotice;
