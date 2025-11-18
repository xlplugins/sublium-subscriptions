/**
 * External dependencies
 */
import classNames from 'classnames';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';

/**
 * internal dependencies
 */
import './style.scss';
import { Button, Tag } from 'SUBLIUM/components';
import ToolTip from 'SUBLIUM/components/tool-tip';
import EditSkin from './edit-skin';
import { planSkins, planSkinsCss } from '../skins';

const PlanSkins = () => {
	const [activeSkin, setActiveSkin] = useState(0);
	const [showEditSkin, setShowEditSkin] = useState(false);
	return (
		<>
			<div className="fk-plan-skins">
				<div className="fk-plan-skins-grid">
					{planSkins.map((skin, i) => (
						<div
							className="fk-plan-skin-item-wrap fk-flex fk-column"
							key={i}
						>
							<div
								className={classNames(
									'fk-plan-skin-item fk-flex-1',
									{
										'is-active': i === activeSkin,
									}
								)}
								onClick={() => setActiveSkin(i)}
							>
								<div
									dangerouslySetInnerHTML={{
										__html: skin.html,
									}}
								></div>
								<style
									dangerouslySetInnerHTML={{
										__html: planSkinsCss,
									}}
								></style>
								{i === activeSkin && (
									<Tag
										type="primary-filled"
										className="fk-skin-active-badge"
										content={__(
											'Active',
											'sublium-subscriptions-for-woocommerce'
										)}
									/>
								)}
							</div>
							<Button
								type="secondary"
								className="fk-mt-24 fk-align-self-start"
								onClick={() => setShowEditSkin(true)}
							>
								{__('Customize', 'sublium-subscriptions-for-woocommerce')}
							</Button>
						</div>
					))}
				</div>
			</div>
			{showEditSkin && (
				<EditSkin onRequestClose={() => setShowEditSkin(false)} />
			)}
		</>
	);
};

export default PlanSkins;
