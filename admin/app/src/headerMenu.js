/**
 * External dependencies
 */
import classNames from 'classnames';

/**
 * Internal dependencies
 */

import Link from 'SUBLIUM/packages/navigation/link';
import SVGIcon from './components/svg-icon';
import { MenuSelectors } from './store/features/menu';
import { getDocsLink, getLinkHref, getProLink, isSandboxMode, logo } from './utils';
import { __ } from '@wordpress/i18n';
import useWPMenu from 'SUBLIUM/hooks/use-wp-menu';
import GatewayConnectFailedNotice from './pages/components/gateways/connect-failed-notice';
import { HeaderPopover } from './components';
import { UpgradeProHeaderNotice } from './components/upgrade-pro';
import UpgradeProCTA from './components/upgrade-pro/cta';
import useUpdatePreferences from './hooks/use-update-preferences';

const noticeKey = 'upgrade-pro-header-notice';

const AppHeaderMenu = () => {
	const { activeMenu } = MenuSelectors();
	useWPMenu();
	const { update } = useUpdatePreferences();

	const header = getHeader();

	return (
		<>
			<UpgradeProHeaderNotice
				onDismiss={() => update(noticeKey, 'notification')}
			/>
			<div
				className={classNames('fk-header-menu', {
					'is-sandbox-mode': isSandboxMode(),
				})}
			>
				<div className="fk-header-menu-l">
					<Link href={getLinkHref('/')} className="is-logo">
						<img src={logo} alt="Sublium" height={28} />
					</Link>
					{Object.keys(header).map((key, i) => {
						const { name, link, items } = header[key];
						if (items) {
							return (
								<HeaderPopover
									itemKey={key}
									{...header[key]}
									key={`h-item-${i}`}
									isSelected={Object.keys(items).includes(
										activeMenu
									)}
								/>
							);
						}
						return (
							<Link
								href={link}
								className={classNames('fk-text-1', {
									'is-selected': key === activeMenu,
								})}
								key={`h-item-${i}`}
							>
								{name}
							</Link>
						);
					})}
				</div>
				<div className="fk-header-menu-r fk-flex fk-g24">
					<UpgradeProCTA
						proLink={getProLink(['header', 'upgrade', 'cta'])}
						className="is-small"
						showBeforeText={false}
						showAfterText={false}
					/>
					<Link
						href={getLinkHref('/settings')}
						className={classNames({
							'is-selected': 'settings' === activeMenu,
						})}
					>
						<SVGIcon icon="settings" size="24" />
					</Link>
				</div>
				{isSandboxMode() && (
					<div className="fk-header-menu__sandbox-mode-notice">
						<div className="fk-header-menu__sandbox-mode-notice-content">
							<strong>
								{__(
									'Sandbox Mode Enabled',
									'sublium-subscriptions-for-woocommerce'
								)}
							</strong>
							{__(
								' - In sandbox mode, you can create test orders & do subscriptions transactions. ',
								'sublium-subscriptions-for-woocommerce'
							)}
							<a
								href={getDocsLink('sandbox-mode')}
								target="_blank"
								rel="noopener noreferrer"
							>
								{__(
									'Learn More',
									'sublium-subscriptions-for-woocommerce'
								)}
							</a>
						</div>
					</div>
				)}
			</div>
			<GatewayConnectFailedNotice />
		</>
	);
};

const getHeader = () => {
	const header = {
		dashboard: {
			name: __('Dashboard', 'sublium-subscriptions-for-woocommerce'),
			link: 'admin.php?page=sublium&path=/dashboard',
		},
		plans: {
			name: __('Plans', 'sublium-subscriptions-for-woocommerce'),
			link: 'admin.php?page=sublium&path=/plans',
		},
		subscriptions: {
			name: __('Subscriptions', 'sublium-subscriptions-for-woocommerce'),
			link: 'admin.php?page=sublium&path=/subscriptions',
		},
		'payment-gateways': {
			name: __(
				'Payment Gateways',
				'sublium-subscriptions-for-woocommerce'
			),
			link: 'admin.php?page=sublium&path=/payment-gateways',
		},
		// subscribers: {
		// 	name: __('Subscribers', 'sublium-subscriptions-for-woocommerce'),
		// 	link: 'admin.php?page=sublium&path=/subscribers',
		// },
		grow: {
			name: __('Grow', 'sublium-subscriptions-for-woocommerce'),
			items: {
				upgrades: {
					name: __(
						'Upgrade Groups',
						'sublium-subscriptions-for-woocommerce'
					),
					link: 'admin.php?page=sublium&path=/upgrades',
				},
			},
		},
		retain: {
			name: __('Retain', 'sublium-subscriptions-for-woocommerce'),
			items: {
				'payment-recovery': {
					name: __(
						'Payment Recovery',
						'sublium-subscriptions-for-woocommerce'
					),
					link: 'admin.php?page=sublium&path=/payment-recovery',
				},
			},
		},
		analytics: {
			name: __('Analytics', 'sublium-subscriptions-for-woocommerce'),
			link: 'admin.php?page=sublium&path=/analytics',
		},
	};

	return header;
};

export default AppHeaderMenu;
