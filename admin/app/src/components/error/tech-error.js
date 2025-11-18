/**
 * Wordpress dependencies
 */
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { size } from 'lodash';
import Button from '../button';
import { getSupportLink } from 'SUBLIUM/utils';

const TechError = ({ errorMessage }) => {
	const [isRefresh, setIsRefresh] = useState(false);

	return (
		<>
			<Button
				type="secondary"
				className="fk-btn-medium"
				onClick={() => {
					window.location.reload();
					setIsRefresh(true);
				}}
				isLoading={isRefresh}
				disabled={isRefresh}
				label={__('Refresh Page', 'sublium-subscriptions-for-woocommerce')}
			></Button>
			<div className={'fk-description'}>
				<div className={'fk-heading-2'}>
					{__('Still facing issues?', 'sublium-subscriptions-for-woocommerce')}
				</div>
				{size(errorMessage) ? (
					<div
						dangerouslySetInnerHTML={{ __html: errorMessage }}
					></div>
				) : null}
				<span>
					<strong>{__('Press F12 ', 'sublium-subscriptions-for-woocommerce')}</strong>
					{__('for console details. ', 'sublium-subscriptions-for-woocommerce')}
				</span>
				<span>
					{__(
						'Send screenshot to our support team for help ',
						'sublium-subscriptions-for-woocommerce'
					)}
					<a
						href={getSupportLink(['Support', 'Footer'])}
						target={'__blank'}
					>
						{__('Contact Support', 'sublium-subscriptions-for-woocommerce')}
					</a>
				</span>
			</div>
		</>
	);
};

export default TechError;
