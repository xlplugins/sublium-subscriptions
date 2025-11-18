/**
 * External dependencies
 */
import { size } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
// import apiFetch from '@wordpress/api-fetch';

/**
 * Internal dependencies
 */

import { TechErrorIcon } from './icon';
import './style.scss';
import Button from '../button';
import { getSupportLink } from 'SUBLIUM/utils';
// import useSnackbar from '../snackbar';
// import { getApiPath } from 'SUBLIUM/utils';

const TechError = ({ errorMessage }) => {
	const [isRefresh, setIsRefresh] = useState(false);
	// const { showSnackbar } = useSnackbar();

	const handleVerifyAndRefresh = async () => {
		setIsRefresh(true);
		window.location.reload();
		// const response = await apiFetch({
		// 	path: getApiPath(`/funnels/tools`),
		// 	method: 'POST',
		// 	data: { woofunnels_verify: 'yes' },
		// });
		// if (response.status) {
		// 	window.location.reload();
		// 	showSnackbar('Reloading the page');
		// } else {
		// 	window.location.reload();
		// 	showSnackbar('Reloading the page');
		// }
	};
	return (
		<div className={'fk-flex fk-center fk-tech-error-component'}>
			<div className={'fk-text-center fk-container'}>
				<TechErrorIcon />
				<div className={'fk-heading-2'}>
					{__(
						'Oops! Something went wrong. Try Refreshing.',
						'sublium-subscriptions-for-woocommerce'
					)}
				</div>
				<div className={'fk-tech-error-btn fk-flex fk-center'}>
					<Button
						type="primary"
						onClick={handleVerifyAndRefresh}
						isLoading={isRefresh}
						disabled={isRefresh}
					>
						{__('Refresh Page', 'sublium-subscriptions-for-woocommerce')}
					</Button>
				</div>
				<div className={'fk-description'}>
					<div className={'fk-heading-4'}>
						{__('Still facing issues?', 'sublium-subscriptions-for-woocommerce')}
					</div>
					{size(errorMessage) ? <span>{errorMessage}</span> : null}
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
							href={getSupportLink(['Tech', 'Error'])}
							target={'__blank'}
						>
							{__('Contact Support', 'sublium-subscriptions-for-woocommerce')}
						</a>
					</span>
				</div>
			</div>
		</div>
	);
};

export default TechError;
