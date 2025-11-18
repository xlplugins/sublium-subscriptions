/**
 * External dependencies
 */
import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import { Button, Tag } from 'SUBLIUM/components';
import {
	gatewaysDispatchers,
	gatewaysSelectors,
} from 'SUBLIUM/store/features/gateways';
import useActivatePlugin from 'SUBLIUM/hooks/use-activate-plugin';
import { noop } from 'lodash';

const GatewayInstallButton = ({
	slug = 'stripe',
	connectedState = 'tag',
	showBrandColor = false,
	onConnect = noop,
}) => {
	const [isActivating, setIsActivating] = useState(false);
	const {
		getGatewayStatus,
		getSettingsLink,
		getConnectLink,
		isLoading: isGatewaysLoading,
		isExternalGateway,
		getInstallLink,
	} = gatewaysSelectors();
	const status = getGatewayStatus(slug);
	const { installPlugin, activatePlugin } = useActivatePlugin();
	const { fetchGateways } = gatewaysDispatchers();
	const isExternal = isExternalGateway(slug);
	const installLink = getInstallLink(slug);
	
	const handleConnect = () => {
		setIsActivating(true);
		window.location.href = getConnectLink(slug);
		onConnect();
	};

	const handleInstall = () => {
		setIsActivating(true);
		installPlugin(slug, () => {
			fetchGateways();
			setIsActivating(false);
		}, '', false); // Don't redirect after installation
	};

	const handleActivate = () => {
		setIsActivating(true);
		activatePlugin(slug, () => {
			fetchGateways();
			setIsActivating(false);
		});
	};

	const renderManageButton = () => {
		return (
			<a
				className="fk-button fk-secondary-button fk-sm-btn"
				href={getSettingsLink(slug)}
			>
				{__('Manage', 'sublium-subscriptions-for-woocommerce')}
			</a>
		);
	};
	
	const className = `fk-gateway-install-button is-${slug} ${
		showBrandColor ? 'show-brand-color' : ''
	}`;

	if (status === 'not_connected') {
		return (
			<Button
				type="primary"
				onClick={handleConnect}
				isLoading={isActivating}
				disabled={isActivating || isGatewaysLoading}
				size="sm"
				className={className}
			>
				{__('Connect', 'sublium-subscriptions-for-woocommerce')}
			</Button>
		);
	}

	if (status === 'connected') {
		if (connectedState === 'manage') {
			return renderManageButton();
		}
		return <Tag type="success" content={__('Connected', 'sublium-subscriptions-for-woocommerce')} />;
	}

	if (isExternal) {
		return (
			<a
				className="fk-button fk-primary-button fk-sm-btn"
				href={installLink}
				target="_blank"
				rel="noreferrer noopener"
			>
				{__('Activate', 'sublium-subscriptions-for-woocommerce')}
			</a>
		);
	}

	// Show "Install" button if plugin is not installed, "Activate" if installed but not activated
	if (status === 'not_installed') {
		return (
			<Button
				type="primary"
				onClick={handleInstall}
				isLoading={isActivating}
				disabled={isActivating || isGatewaysLoading}
				size="sm"
				className={className}
			>
				{__('Install', 'sublium-subscriptions-for-woocommerce')}
			</Button>
		);
	}

	// Plugin is installed but not activated
	return (
		<Button
			type="primary"
			onClick={handleActivate}
			isLoading={isActivating}
			disabled={isActivating || isGatewaysLoading}
			size="sm"
			className={className}
		>
			{__('Activate', 'sublium-subscriptions-for-woocommerce')}
		</Button>
	);
};

export default GatewayInstallButton;
