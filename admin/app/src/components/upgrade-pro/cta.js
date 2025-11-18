/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import SVGIcon from '../svg-icon';
import './style.scss';
import classNames from 'classnames';
import { ProTag } from '../tag';

const UpgradeProCTA = ({
	proLink,
	showBeforeText = true,
	showAfterText = false,
	className,
	onRequestClose = () => {},
	iconType = 'tag',
}) => {
	return (
		<>
			{showBeforeText && (
				<div className="fk-text-3 fk-bold fk-text-center fk-mb-16 fk-mt-36">
					{__(
						"Don't miss out on atleast 10-15% additional revenue",
						'sublium-subscriptions-for-woocommerce'
					)}
				</div>
			)}
			<a
				href={proLink}
				target="_blank"
				className={classNames(
					'fk-button fk-upgrade-pro-cta',
					className
				)}
				rel="noreferrer"
				onClick={onRequestClose}
			>
				<span>
					{iconType === 'tag' ? (
						<ProTag className="bg-dark" />
					) : (
						<SVGIcon icon="king" color="#353030" />
					)}
					{__('Upgrade to Pro', 'sublium-subscriptions-for-woocommerce')}
				</span>
			</a>
			{showAfterText && (
				<span className="fk-mt-12 fk-flex fk-g4 fk-center fk-text-7">
					<SVGIcon
						icon={'checkmark-circle'}
						height="16px"
						width="16px"
						color={'#09B29C'}
					/>
					{__('Top Checkout & Funnel Builder:', 'sublium-subscriptions-for-woocommerce')}
					<strong>
						{__(
							' 21,000+ Users, 600+ Five-Star Reviews!',
							'sublium-subscriptions-for-woocommerce'
						)}
					</strong>
				</span>
			)}
		</>
	);
};

export default UpgradeProCTA;
