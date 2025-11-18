/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useEffect, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import WizardHeadline from '../components/headline';
import { getImgPath } from 'SUBLIUM/utils';
import { WizardDispatchers } from 'SUBLIUM/store/features/wizard';
import { gatewaysSelectors } from 'SUBLIUM/store/features/gateways';
import GatewayIcon from 'SUBLIUM/pages/components/gateways/icons';
import WizardPrimaryButton from '../components/primary-button';

const Congratulations = () => {
	const { dismiss } = WizardDispatchers();
	const { getInstalledGateways, getConnectedGateways, isGatewayConnected } =
		gatewaysSelectors();
	const installedGateways = getInstalledGateways();
	const connectedGateways = getConnectedGateways();
	const [isLoading, setLoading] = useState(false);

	useEffect(() => {
		dismiss(false);
	}, []);

	const handleAction = () => {
		dismiss();
	};

	const gateways = installedGateways.map((gateway) => {
		return {
			key: gateway.key,
			label: <GatewayIcon icon={gateway.key} />,
		};
	});

	const isAllGatewaysConnected =
		connectedGateways.length === installedGateways.length;
	return (
		<div className="fk-wizard__content">
			<img
				src={getImgPath('onboarding/complete.png')}
				alt={__(
					'Congratulations',
					'sublium-subscriptions-for-woocommerce'
				)}
				width={360}
			/>
			<WizardHeadline
				title={__(
					'🎉 Congratulations! Sublium has been activated.',
					'sublium-subscriptions-for-woocommerce'
				)}
				description={__(
					'You’re all set up and ready to start creating subscriptions.',
					'sublium-subscriptions-for-woocommerce'
				)}
			/>
			<WizardPrimaryButton
				onClick={() => {
					setLoading(true);
					handleAction();
				}}
				isLoading={isLoading}
			>
				{__('Go to Dashboard', 'sublium-subscriptions-for-woocommerce')}
			</WizardPrimaryButton>
		</div>
	);
};

export default Congratulations;
