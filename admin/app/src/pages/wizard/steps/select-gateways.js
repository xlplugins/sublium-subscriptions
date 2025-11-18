/**
 * External dependencies
 */
import { isEmpty, map } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useEffect, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import WizardHeadline from '../components/headline';
import WizardPrimaryButton from '../components/primary-button';
import { FkCheckList, Placeholder } from 'SUBLIUM/components';
import { WizardDispatchers } from 'SUBLIUM/store/features/wizard';
import useActivatePlugin from 'SUBLIUM/hooks/use-activate-plugin';
import {
	gatewaysDispatchers,
	gatewaysSelectors,
} from 'SUBLIUM/store/features/gateways';

const SelectGateways = () => {
	const [selectedGateways, setSelectedGateways] = useState(['fkwcs_stripe']);
	const { nextStep } = WizardDispatchers();
	const { installPlugin, isLoading } = useActivatePlugin();
	const {
		gatewayList = {},
		getInstalledGateways,
		isLoading: isGatewaysLoading,
	} = gatewaysSelectors();
	const { fetchGateways } = gatewaysDispatchers();
	const installedGateways = getInstalledGateways();

	useEffect(() => {
		if (!isGatewaysLoading) {
			const installedKeys = map(installedGateways, 'key');
			setSelectedGateways(installedKeys);
		}
	}, [isGatewaysLoading]);

	const handleAction = () => {
		if(isEmpty(selectedGateways)) {
			nextStep();
			return;
		}
		// Filter out already installed gateways
		const installedKeys = map(installedGateways, 'key');
		const notInstalledGateways = selectedGateways.filter(
			(gateway) => !installedKeys.includes(gateway)
		);
		
		// If no gateways need installation, just proceed to next step
		if (isEmpty(notInstalledGateways)) {
			nextStep();
			return;
		}
		
		// Wizard: Don't redirect, just install and continue
		installPlugin(notInstalledGateways, () => {
			fetchGateways();
			nextStep();
		}, '', false); // shouldRedirect = false for wizard
	};
	
	const availableGateways = gatewayList
		.filter((gateway) => !gateway.is_pro)
		.map((gateway) => {
			return {
				key: gateway.key,
				disabled: false,
				label: (
					<div className="fk-flex fk-g16 fk-align-start">
						<div className={'fk-br-8 fk-flex'}>
							<img
								src={gateway.icon}
								alt={gateway.title}
								height={48}
								width={48}
							/>
						</div>
						<div>
							<div className="fk-flex fk-g8">
								<div className="fk-heading-3">{gateway.title}</div>
							</div>
							<div className="fk-mt-2">{gateway.description}</div>
							{gateway.banner_link && (
								<img
									className="fk-mt-10"
									src={gateway.banner_link}
									alt={gateway.title}
									height={24}
								/>
							)}
						</div>
					</div>
				),
			};
		});
		
	const renderGateways = () => {
		return (
			<FkCheckList
				className="fk-wizard__gateways-checklist fk-mt-36"
				orientation="horizontal"
				value={selectedGateways}
				options={availableGateways}
				onChange={(value) => {
					setSelectedGateways(value);
				}}
				style="circle"
			/>
		);
	};
	
	const renderPlaceholder = () => {
		return (
			<div className="fk-flex fk-g16 fk-center">
				{[...Array(3)].map((_, index) => (
					<Placeholder key={index} h={48} w={150} br={8} />
				))}
			</div>
		);
	};
	
	return (
		<div className="fk-wizard__content">
			<WizardHeadline
				title={__(
					'Select Your Payment Gateway for Subscription Transactions',
					'sublium-subscriptions-for-woocommerce'
				)}
				description={__(
					'Choose the payment method to handle recurring payments for your subscriptions.',
					'sublium-subscriptions-for-woocommerce'
				)}
			/>
			{isGatewaysLoading ? renderPlaceholder() : renderGateways()}
			<WizardPrimaryButton
				onClick={handleAction}
				isLoading={isLoading}
				disabled={isLoading}
			>
				{__('Continue', 'sublium-subscriptions-for-woocommerce')}
			</WizardPrimaryButton>
		</div>
	);
};

export default SelectGateways;
