/**
 * Wordpress dependencies
 */
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { Button, Notice } from 'SUBLIUM/components';
import { getQuery } from 'SUBLIUM/packages/navigation';
import { getSupportLink } from 'SUBLIUM/utils';
import './style.scss';
import { gatewaysSelectors } from 'SUBLIUM/store/features/gateways';

const GatewayConnectFailedNotice = () => {
	const [isLoading, setIsLoading] = useState(false);
	const query = getQuery();
	const { gateway_connect_failed } = query;
	const {
		getConnectLink,
		getGatewayTitle,
		isGatewayAvailable,
		isAnyGatewayConnected,
	} = gatewaysSelectors();

	if (
		!gateway_connect_failed ||
		!isGatewayAvailable(gateway_connect_failed) ||
		isAnyGatewayConnected(gateway_connect_failed)
	) {
		return null;
	}

	const handleRetry = () => {
		setIsLoading(true);
		window.location.href = getConnectLink(gateway_connect_failed);
	};
	return (
		<Notice
			text={
				<>
					<strong>{__('Error:', 'sublium-subscriptions-for-woocommerce')}</strong>&nbsp;
					{sprintf(
						/* translators: %s: Gateway title */
						__(
							'We couldn’t connect to %s. Please try again or contact support for help.',
							'sublium-subscriptions-for-woocommerce'
						),
						getGatewayTitle(gateway_connect_failed)
					)}
				</>
			}
			status="error"
			action={
				<div className="fk-flex fk-g12">
					<a
						className="fk-button fk-sm-btn fk-danger-secondary-button"
						href={getSupportLink(['Stripe', 'Connect', 'Failed'])}
						target="_blank"
						rel="noreferrer nofollow"
					>
						{__('Contact Support', 'sublium-subscriptions-for-woocommerce')}
					</a>
					<Button
						type="danger"
						size="sm"
						isLoading={isLoading}
						disabled={isLoading}
						onClick={handleRetry}
					>
						{__('Retry', 'sublium-subscriptions-for-woocommerce')}
					</Button>
				</div>
			}
			isdismissable={false}
			className="fk-gateway-connect-failed-notice"
		/>
	);
};

export default GatewayConnectFailedNotice;
