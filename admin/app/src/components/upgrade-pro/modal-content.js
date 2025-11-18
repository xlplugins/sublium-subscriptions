import { __ } from '@wordpress/i18n';
import SVGIcon from '../svg-icon';
import UpgradeProCTA from './cta';

const benefits = [
	__('Remove 2.9% extra fee you pay', 'sublium-subscriptions-for-woocommerce'),
	__('Easy Subscription Plan Upgrade', 'sublium-subscriptions-for-woocommerce'),
	__('Renewal Reminder Emails', 'sublium-subscriptions-for-woocommerce'),
	__('Dunning: Automate Payment Recovery', 'sublium-subscriptions-for-woocommerce'),
	__(
		'Deep Analytics: ARR, MRR, Subscriber, Revenue, growth and more',
		'sublium-subscriptions-for-woocommerce'
	),
	__('Advanced Filters for Subscriptions & Subscribers', 'sublium-subscriptions-for-woocommerce'),
	__(
		'Churn Prevention: Allow Customers to Swap Products, Pause Subscriptions & more.',
		'sublium-subscriptions-for-woocommerce'
	),
	__('Manage Shipments & Deliveries with ease', 'sublium-subscriptions-for-woocommerce'),
];

const UpgradeProModalContent = ({
	feature,
	proLink,
	onRequestClose,
}) => {
	return (
		<div className="fk-upgrade-pro-content">
			<div className="fk-heading-1">
				{feature + __(' is PRO feature', 'sublium-subscriptions-for-woocommerce')}
			</div>
			<div className="fk-text-3 fk-mt-8">
				{__(
					"We're sorry, this feature is not available on your plan. Please upgrade to the premium plan to unlock all these awesome features.",
					'sublium-subscriptions-for-woocommerce'
				)}
			</div>
			<div className="benefits fk-mt-24">
				{benefits.map((benefit, i) => (
					<div
						className="fk-flex fk-g4 fk-align-start"
						key={`benefits-item-${i}`}
					>
						<div className="fk-w-20">
							<SVGIcon icon="check-circle" size="20" color="#09B29C" />
						</div>
						{benefit}
					</div>
				))}
			</div>
			<UpgradeProCTA
				proLink={proLink}
				onRequestClose={onRequestClose}
				iconType="icon"
			/>
		</div>
	);
};

export default UpgradeProModalContent;
