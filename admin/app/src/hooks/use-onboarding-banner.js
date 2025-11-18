/**
 * External dependencies
 */
import { get } from 'lodash';
import classNames from 'classnames';

/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import {
	getDocsLink,
	getImgPath,
	getLinkHref,
	getProLink,
	getSupportLink,
} from 'SUBLIUM/utils';
import { Link } from 'SUBLIUM/packages/navigation';
import useUpdatePreferences from './use-update-preferences';
import { preferencesSelectors } from 'SUBLIUM/store/features/preferences';
import { gatewaysSelectors } from 'SUBLIUM/store/features/gateways';

const createSellingPlanTodo = (setupData) => ({
	label: __('Create your first selling plan', 'sublium-subscriptions-for-woocommerce'),
	action: (
		<Link
			href={getLinkHref('/plans&create=true')}
			className="fk-button fk-secondary-button fk-sm-btn"
		>
			{__('Create', 'sublium-subscriptions-for-woocommerce')}
		</Link>
	),
	completed: get(setupData, 'plan_created', false),
	tooltip: __(
		'Define the plan type and billing frequency for your subscription products.',
		'sublium-subscriptions-for-woocommerce'
	),
});

const createPaymentGatewayTodo = (isAnyGatewayConnected) => ({
	label: __('Connect your payment gateway', 'sublium-subscriptions-for-woocommerce'),
	action: (
		<Link
			href={getLinkHref('/payment-gateways')}
			className="fk-button fk-secondary-button fk-sm-btn"
		>
			{__('Connect', 'sublium-subscriptions-for-woocommerce')}
		</Link>
	),
	completed: isAnyGatewayConnected(),
	tooltip: __(
		'Connect your payment gateway to safely process subscription payments.',
		'sublium-subscriptions-for-woocommerce'
	),
});

const createTestSubscriptionTodo = (setupData, isAnyGatewayConnected) => {
	const isPlanCreated = get(setupData, 'plan_created', false);
	const isGatewayConnected = isAnyGatewayConnected();
	const isDisabled = !isPlanCreated || !isGatewayConnected;

	// Determine disabled tooltip message
	let disabledTooltip = '';
	if (!isPlanCreated && !isGatewayConnected) {
		disabledTooltip = __(
			'Create a selling plan and connect your payment gateway to run a test subscription order.',
			'sublium-subscriptions-for-woocommerce'
		);
	} else if (!isGatewayConnected) {
		disabledTooltip = __(
			'Connect your payment gateway to run a test subscription order.',
			'sublium-subscriptions-for-woocommerce'
		);
	} else if (!isPlanCreated) {
		disabledTooltip = __(
			'Create a selling plan to test a subscription order.',
			'sublium-subscriptions-for-woocommerce'
		);
	}

	return {
		label: __('Run a test subscription order', 'sublium-subscriptions-for-woocommerce'),
		tooltip: __(
			'Create a test subscription to make sure everything works properly.',
			'sublium-subscriptions-for-woocommerce'
		),
		disabledTooltip,
		disabled: isDisabled,
		action: (
			<a
				href={get(setupData, 'subscription_test_url', '')}
				className={classNames(
					'fk-button fk-secondary-button fk-sm-btn',
					{
						'fk-disabled-btn': isDisabled,
					}
				)}
				target="_blank"
				rel="noreferrer"
			>
				{__('Create', 'sublium-subscriptions-for-woocommerce')}
			</a>
		),
		completed: get(setupData, 'subscription_created', false),
	};
};

const createUpgradeGroupTodo = (setupData, isUpgradesProOnly) => {
	const isPlanCreated = get(setupData, 'plan_created', false);

	const proAction = (
		<a
			href={getProLink([
				'Create',
				'Upgrade',
				'Group',
				'Onboarding',
				'Banner',
			])}
			className="fk-button fk-secondary-button fk-sm-btn"
			target="_blank"
			rel="noreferrer"
		>
			{__('Upgrade to PRO', 'sublium-subscriptions-for-woocommerce')}
		</a>
	);

	const regularAction = (
		<Link
			href={getLinkHref('/upgrades&create=true')}
			className={classNames('fk-button fk-secondary-button fk-sm-btn', {
				'fk-disabled-btn': !isPlanCreated,
			})}
		>
			{__('Create', 'sublium-subscriptions-for-woocommerce')}
		</Link>
	);

	return {
		label: __('Set up an upgrade group', 'sublium-subscriptions-for-woocommerce'),
		action: proAction,
		completed: get(setupData, 'upgrade_group_created', false),
		tooltip: __(
			'Enable upgrade options so customers can easily move to higher plans.',
			'sublium-subscriptions-for-woocommerce'
		),
		isPro: true,
		disabled: !isPlanCreated,
		disabledTooltip: __(
			'Create a selling plan to create an upgrade group.',
			'sublium-subscriptions-for-woocommerce'
		),
	};
};

const useOnboardingBanner = () => {
	const { showNotification, setupData } = preferencesSelectors();
	const { isAnyGatewayConnected } = gatewaysSelectors();
	const { update } = useUpdatePreferences();
	const isUpgradesProOnly = true;

	const title = __('Welcome to Sublium 👋', 'sublium-subscriptions-for-woocommerce');
	const description = __(
		'Sublium is a modern WooCommerce subscription plugin that transforms your store into a recurring revenue powerhouse. Offer Subscribe & Save, Recurring, and Installment plans to turn one-time buyers into loyal subscribers.',
		'sublium-subscriptions-for-woocommerce'
	);
	const documentationLink = getDocsLink('', ['Onboarding', 'Banner']);
	const supportLink = getSupportLink(['Onboarding', 'Banner']);
	const videoThumbnail = getImgPath('onboarding-video-thumbnail.png');

	// Create todo list using helper functions for better readability
	const todoList = [
		createSellingPlanTodo(setupData),
		createPaymentGatewayTodo(isAnyGatewayConnected),
		createTestSubscriptionTodo(setupData, isAnyGatewayConnected),
		createUpgradeGroupTodo(setupData, isUpgradesProOnly),
	];

	const videoUrl = `https://www.youtube.com/embed/yN2F9o2hUSw?rel=0`;

	const show = showNotification('onboarding_banner');

	const onDismiss = () => {
		update('onboarding_banner', 'notification');
	};

	return {
		title,
		description,
		documentationLink,
		supportLink,
		videoThumbnail,
		todoList,
		videoUrl,
		onDismiss,
		show,
	};
};

export default useOnboardingBanner;
