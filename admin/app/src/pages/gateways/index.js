/**
 * External dependencies
 */
import { isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useEffect } from '@wordpress/element';

/**
 * Internal dependencies
 */
import PageHeader from '../components/header';
import { MenuDispatchers } from 'SUBLIUM/store/features/menu';
import { gatewaysSelectors } from 'SUBLIUM/store/features/gateways';
import GatewayInstallButton from '../components/gateways/install-button';
import { Notice, Placeholder, Tag, ToolTip } from 'SUBLIUM/components';
import { fkSetSiteTitle, getProLink, getSupportLink } from 'SUBLIUM/utils';
import { DANGER_COLOR, TEXT_COLOR_2 } from 'SUBLIUM/components/utils/colors';
import { UpgradeProLink } from 'SUBLIUM/components/upgrade-pro';

const title = __('Payment Gateways', 'sublium-subscriptions-for-woocommerce');

const GatewaysPage = () => {
	const { setActive } = MenuDispatchers();
	const {
		gatewayList = [],
		isLoading,
		isGatewayConnected,
	} = gatewaysSelectors();

	useEffect(() => {
		fkSetSiteTitle(title);
		setActive('payment-gateways');
	}, []);

	const renderPlaceholder = () => {
		return (
			<div className="fk-flex fk-column fk-g24 fk-align-start">
				{[...Array(3)].map((_, i) => (
					<div
						key={i}
						className="fk-p-16 fk-border-1 fk-br-8 fk-w-full fk-flex fk-space-between fk-g24"
					>
						<div className="fk-flex fk-g16">
							<Placeholder h={50} w={50} br={8} />
							<div>
								<Placeholder h={16} w={140} br={8} />
								<Placeholder h={16} w={360} br={8} mt={4} />
							</div>
						</div>
						<Placeholder h={36} w={100} br={8} />
					</div>
				))}
			</div>
		);
	};

	const renderTags = (tags) => {
		if (isEmpty(tags)) {
			return;
		}
		return tags.map((tag, index) => (
			<Tag
				key={index}
				type={tag.type}
				content={
					tag.tooltip ? (
						<div className="fk-flex fk-g8">
							{tag.text}
							<ToolTip
								icon="info"
								iconSize={16}
								iconColor={
									tag.type === 'danger'
										? DANGER_COLOR
										: TEXT_COLOR_2
								}
								size={238}
								toolTipText={tag.tooltip}
								isHtml
								positionAlign="center"
							></ToolTip>
						</div>
					) : (
						tag.text
					)
				}
			/>
		));
	};

	const renderGatewayNotice = (notice) => {
		if(isEmpty(notice)) {
			return null;
		}
		return (
			<Notice
				status={notice.type}
				text={notice.text}
				isdismissable={false}
				isHtml={true}
				className="fk-br-0 fk-border-top-1 has-black-link"
			/>
		);
	};

	const renderGateways = () => {
		return (
			<div className="fk-flex fk-column fk-g24 fk-align-start">
				{gatewayList
					.filter((gateway) => !gateway.is_pro)
					.map((gateway) => (
						<div
							key={gateway.key}
							className="fk-border-1 fk-br-8 fk-w-full fk-overflow-hidden"
						>
							<div className="fk-p-16 fk-flex fk-space-between fk-g24">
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
											<div className="fk-heading-3">
												{gateway.title}
											</div>
											{isGatewayConnected(gateway.key) && (
												<>
													<Tag
														type="success"
														content={__(
															'Connected',
															'sublium-subscriptions-for-woocommerce'
														)}
													/>
													{renderTags(gateway.tags)}
												</>
											)}
											{!isGatewayConnected(gateway.key) && (
												<Tag
													type="danger"
													content={__(
														'Not Connected',
														'sublium-subscriptions-for-woocommerce'
													)}
												/>
											)}
										</div>
										<div className="fk-mt-2">
											{gateway.description}
										</div>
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
								<GatewayInstallButton
									slug={gateway.key}
									connectedState="manage"
								/>
							</div>
							{gateway.notice && renderGatewayNotice(gateway.notice)}
						</div>
					))}
			</div>
		);
	};

	const renderHeaderNotice = () => {
		return (
			<Notice
				status="warning"
				isdismissable={false}
				className="fk-mb-24"
				text={(
					<span>
						<strong>
							{__('Information:', 'sublium-subscriptions-for-woocommerce')}
						</strong>
						&nbsp;
						{__('Launch subscription for FREE with a standard gateway fee +2.9% additional transaction fee on renewal payments. We partner in your success!', 'sublium-subscriptions-for-woocommerce')}
						<UpgradeProLink
							link={getProLink(['Gateways', 'Upgrade', 'Pro', 'Button'])}
							label={__('Upgrade to Premium Version', 'sublium-subscriptions-for-woocommerce')}
						/>
						&nbsp;
						{__('to keep 100% of your revenue & unlock more powerful features.', 'sublium-subscriptions-for-woocommerce')}
					</span>
				)}
			/>
		);
	};

	const renderFooterMessage = () => {
		return (
			<div className="fk-mt-16">
				{__('Payment Gateway Plugin installs from WordPress.org', 'sublium-subscriptions-for-woocommerce')}
			</div>
		);
	};

	return (
		<div className="fk-gateways-page">
			<PageHeader
				title={title}
			/>
			{isLoading && isEmpty(gatewayList)
				? renderPlaceholder()
				: (
					<>
						{renderHeaderNotice()}
						{renderGateways()}
						{renderFooterMessage()}
					</>
				)
			}
		</div>
	);
};

export default GatewaysPage;
