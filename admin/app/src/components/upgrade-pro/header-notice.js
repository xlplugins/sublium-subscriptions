/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { Notice } from 'SUBLIUM/components';
import { getProLink } from 'SUBLIUM/utils';
import SVGIcon from '../svg-icon';

const UpgradeProHeaderNotice = ({ onDismiss }) => {
	return (
		<Notice
			status="warning"
			showIcon={false}
			className="fk-upgrade-pro-header-notice is-lite"
			text={
				<>
					<span className="fk-flex">
						<span className="fk-flex fk-g8">
							<SVGIcon icon="king" size="20" />
							{__(
								"You're using Sublium Lite. To unlock more features consider ",
								'sublium-subscriptions-for-woocommerce'
							)}
						</span>
						<a
							href={getProLink(['header', 'lite', 'noticebar'])}
							target="_blank"
							rel="noreferrer"
							className="fk-underline"
						>
							{__('Upgrading to PRO', 'sublium-subscriptions-for-woocommerce')}
						</a>
					</span>
				</>
			}
			onDismiss={onDismiss}
		/>
	);
};

export default UpgradeProHeaderNotice;
