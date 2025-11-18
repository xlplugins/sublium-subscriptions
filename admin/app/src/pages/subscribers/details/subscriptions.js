/**
 * External dependencies
 */
import { get } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { Tag, Accordion, SVGIcon } from 'SUBLIUM/components';
import { subscribersSelectors } from 'SUBLIUM/store/features/subscribers';
import { currencyFactory, getLinkHref } from 'SUBLIUM/utils';
import { Link } from 'SUBLIUM/packages/navigation';
import { getFormattedDateTime } from 'SUBLIUM/components/utils';
import { SubscriptionStatusTag } from 'SUBLIUM/pages/components/tags';
import CartSummary from 'SUBLIUM/pages/components/cart-summary';

const overviewItems = [
	{
		label: __('Total Spending'),
		key: 'total_revenue',
		isCurrency: true,
	},
	{
		label: __('Total Orders'),
		key: 'total_orders',
	},
	{
		label: __('Active Subscription(s)'),
		key: 'active',
	},
];

const SubscriberSubscriptions = () => {
	const { currentSubscriber, subscriptions, products } =
		subscribersSelectors();

	const renderOverview = () => {
		return (
			<div className="fk-border-1 fk-p-16 fk-br-12 fk-overflow-hidden">
				<div className="fk-heading-6">
					{__('Overview', 'sublium-subscriptions-for-woocommerce')}
				</div>
				<div className="fk-mt-10 fk-subscribers-preview__subscriptions-overview-content">
					{overviewItems.map((item) => {
						const value = get(currentSubscriber, item.key, '-');
						return (
							<div key={item.key}>
								<div className="fk-text-light">{item.label}</div>
								<div className="fk-mt-4">
									{item.isCurrency
										? currencyFactory.formatAmount(value)
										: value}
								</div>
							</div>
						);
					})}
				</div>
			</div>
		);
	};

	const renderSubscriptions = () => {
		// Transform subscriptions into accordion items
		const accordionItems = subscriptions.map((subscription) => ({
			key: subscription.id.toString(),
			label: (
				<div className="fk-flex fk-space-between fk-g16 fk-w-full">
					<div className="fk-flex fk-g8 fk-align-center">
						{__('Subscription ID : #', 'sublium-subscriptions-for-woocommerce')}
						{subscription.id}
						<SubscriptionStatusTag status={subscription.status} />
					</div>
					<Link
						className="fk-button fk-white-button fk-sm-btn"
						href={getLinkHref(`/subscriptions/${subscription.id}`)}
						onClick={(e) => e.stopPropagation()}
					>
						<span>
							{__('View', 'sublium-subscriptions-for-woocommerce')}
							<SVGIcon icon="external-link" size="16" />
						</span>
					</Link>
				</div>
			),
			display: (
				<CartSummary
					items={get(subscription, 'subscription_items', [])}
					products={products}
				/>
			),
		}));

		return (
			<Accordion
				items={accordionItems}
				className="fk-mt-24"
			/>
		);
	};
	return (
		<div className="fk-subscribers-preview__subscriptions">
			{renderOverview()}
			{renderSubscriptions()}
		</div>
	);
};

export default SubscriberSubscriptions;
