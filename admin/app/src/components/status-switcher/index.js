import './style.scss';
import ActionMenu from '../action-menu';
import { __ } from '@wordpress/i18n';
import Dot from '../dot';

const StatusSwitcher = ({ onClick, isPublished }) => {
	return (
		<ActionMenu
			label={
				<span className="fk-text-2 fk-font-normal fk-flex fk-g8">
					<span className="fk-text-light">
						{__('Status: ', 'sublium-subscriptions-for-woocommerce')}
					</span>
					{isPublished ? (
						<div className="fk-flex fk-g8">
							<Dot color="#008000" size="8" />
							{__('Active', 'sublium-subscriptions-for-woocommerce')}
						</div>
					) : (
						<div className="fk-flex fk-g8">
							<Dot color="#FBA810" size="8" />
							{__('Draft', 'sublium-subscriptions-for-woocommerce')}
						</div>
					)}
				</span>
			}
			className="fk-status-switcher"
			items={[
				{
					label: (
						<div className="fk-flex fk-g8">
							<Dot color="#008000" size="8" />
							{__('Active', 'sublium-subscriptions-for-woocommerce')}
						</div>
					),
					onClick: () => {
						if (isPublished) {
							return;
						}
						onClick('activate');
					},
				},
				{
					label: (
						<div className="fk-flex fk-g8">
							<Dot color="#FBA810" size="8" />
							{__('Draft', 'sublium-subscriptions-for-woocommerce')}
						</div>
					),
					onClick: () => {
						if (!isPublished) {
							return;
						}
						onClick('draft');
					},
				},
			]}
		/>
	);
};

export default StatusSwitcher;
