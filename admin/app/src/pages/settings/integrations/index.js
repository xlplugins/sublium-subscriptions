/**
 * External dependencies
 */
import { isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import { MenuDispatchers } from 'SUBLIUM/store/features/menu';
import PageHeader from 'SUBLIUM/pages/components/header';
import {
	integrationsDispatchers,
	integrationsSelectors,
} from 'SUBLIUM/store/features/integrations';
import { fkSetSiteTitle, getImgPath, getProLink } from 'SUBLIUM/utils';
import {
	Placeholder,
	SVGIcon,
	Tag,
	ToggleControl,
	useSnackbar,
} from 'SUBLIUM/components';
import IntegrationSettings from './settings';
import { apiService } from 'SUBLIUM/api/apiServices';
import { ProTag } from 'SUBLIUM/components/tag';
import { UpgradeProOverlay } from 'SUBLIUM/components/upgrade-pro';
const title = __('Integrations', 'sublium-subscriptions-for-woocommerce');

const Integrations = () => {
	const isProFeature = false;
	const { setActive } = MenuDispatchers();
	const { integrationList, isLoading } = integrationsSelectors();
	const { fetchIntegrations, setintegrationList } = integrationsDispatchers();
	const [modalData, setModalData] = useState({});
	const { showSnackbar } = useSnackbar();

	useEffect(() => {
		setActive('integrations');
		fkSetSiteTitle(title);
		// In lite mode, don't fetch integrations (pro feature only)
	}, []);

	// Helper functions
	const requirementsStatus = (reqs) => reqs.every((req) => req.status);

	const updateStatus = async (status, key) => {
		const prevList = integrationList;
		try {
			setintegrationList(
				integrationList.map((integ) =>
					integ.key === key ? { ...integ, status } : integ
				)
			);
			await apiService('/v1/integrations/status', 'POST', {
				status,
				key,
			});
			showSnackbar(
				__(
					'Integration Activated',
					'sublium-subscriptions-for-woocommerce'
				)
			);
		} catch (error) {
			showSnackbar(error.message);
			setintegrationList(prevList);
		}
	};

	const requiredPluginsStatusText = (requirements) => {
		const pluginNames = requirements
			.filter((req) => !req.status)
			.map((req) => req.label);

		if (pluginNames.length > 1) {
			return sprintf(
				__(
					'%1$s plugins are not installed.',
					'sublium-subscriptions-for-woocommerce'
				),
				`${pluginNames.slice(0, -1).join(', ')} and ${_.last(pluginNames)}`
			);
		} else if (pluginNames.length === 1) {
			return sprintf(
				__(
					'%1$s plugin is not installed.',
					'sublium-subscriptions-for-woocommerce'
				),
				pluginNames[0]
			);
		}
		return '';
	};

	// Render functions
	const renderLoadingState = () => (
		<div className="fk-integrations-list">
			{[...Array(6)].map((_, i) => (
				<div
					key={`integration-${i}`}
					className="fk-integrations-list-item fk-border-1 fk-br-8  fk-flex fk-column fk-align-start fk-space-between fk-h-full"
				>
					<div className="fk-flex fk-g16 fk-align-start item-body fk-p-16 fk-w-full">
						<Placeholder h={72} w={72} br={8} />
						<div className="fk-flex-1">
							<Placeholder h={20} w={120} />
							<Placeholder h={16} w={'100%'} mt={4} />
							<Placeholder h={16} w={'100%'} mt={4} />
							<Placeholder h={16} w={150} mt={4} />
							<Placeholder h={16} w={'100%'} mt={12} />
						</div>
					</div>
					<div className="item-footer fk-flex fk-space-between fk-g16 fk-w-full">
						<Placeholder h={20} w={120} />
						<Placeholder h={20} w={120} />
					</div>
				</div>
			))}
		</div>
	);

	const renderIntegrationItem = (item) => (
		<div
			key={`integration-${item.key}`}
			className="fk-integrations-list-item fk-border-1 fk-br-8  fk-flex fk-column fk-align-start fk-space-between fk-h-full"
		>
			<div className="fk-flex fk-g16 fk-align-start item-body fk-p-16">
				<div className="img-wrap fk-flex fk-center fk-p-8 fk-border-1 fk-br-8">
					<img
						src={getImgPath(`/integrations/${item.key}.png`)}
						alt={item.key}
					/>
				</div>
				<div>
					<div className="fk-heading-3">{item.title}</div>
					<div>{item.description}</div>
					{!isEmpty(item.requirements) && (
						<div className="fk-flex fk-g8 fk-mt-12 fk-wrap">
							{__(
								'Requirements: ',
								'sublium-subscriptions-for-woocommerce'
							)}
							{item.requirements.map((req, i) => (
								<Tag content={req.label} key={`req-${i}`} />
							))}
						</div>
					)}
				</div>
			</div>
			<div className="item-footer fk-flex fk-space-between fk-g16 fk-w-full">
				{!item.is_installed ? (
					<div className="fk-flex fk-g4 fk-text-danger">
						<SVGIcon icon="info" size="16" color="#E15334" />
						{__('Plugin not Activated', 'sublium-subscriptions-for-woocommerce')}
					</div>
				) : !requirementsStatus(item.requirements) ? (
					<div className="fk-flex fk-g4 fk-text-danger">
						<SVGIcon icon="info" size="16" color="#E15334" />
						{requiredPluginsStatusText(item.requirements)}
					</div>
				) : !isEmpty(item.settings) ? (
					<div
						className="fk-flex fk-g4 fk-cursor-pointer"
						onClick={() => {
							setModalData(item);
						}}
					>
						<SVGIcon icon="settings" size="16" />
						{__(
							'Settings',
							'sublium-subscriptions-for-woocommerce'
						)}
					</div>
				) : (
					<div></div>
				)}
				<ToggleControl
					label={
						item.status
							? __(
									'Active',
									'sublium-subscriptions-for-woocommerce'
								)
							: __(
									'Inactive',
									'sublium-subscriptions-for-woocommerce'
								)
					}
					checked={
						item.is_installed &&
						requirementsStatus(item.requirements)
							? item.status
							: false
					}
					disabled={
						!item.is_installed ||
						!requirementsStatus(item.requirements)
					}
					onChange={(val) => {
						if (
							item.is_installed &&
							requirementsStatus(item.requirements)
						) {
							updateStatus(val, item.key);
						}
					}}
				/>
			</div>
		</div>
	);

	const renderIntegrationList = () => (
		<div className="fk-integrations-list">
			{integrationList.map(renderIntegrationItem)}
		</div>
	);

	const renderButtonIcon = () => <ProTag />;

	return (
		<div className="fk-integrations-page">
			<PageHeader
				title={
					<>
						{title}
						{renderButtonIcon(null, { type: 'tag' })}
					</>
				}
			/>
			<div className="fk-relative">
				{!isProFeature ? (
					<UpgradeProOverlay
						feature={title}
						proLink={getProLink([
							'Integrations',
							'Upgrade',
							'Modal',
						])}
						onPage={true}
					/>
				) : (
					<>
						{isLoading
							? renderLoadingState()
							: renderIntegrationList()}
						{!isEmpty(modalData) && (
							<IntegrationSettings
								{...modalData}
								onRequestClose={() => setModalData({})}
							/>
						)}
					</>
				)}
			</div>
		</div>
	);
};

export default Integrations;
