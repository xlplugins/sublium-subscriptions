/**
 * External dependencies
 */
import { useEffect, useState } from '@wordpress/element';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { FkNotificationBanner } from 'SUBLIUM/components';
import NotificationBannerPlaceholder from 'SUBLIUM/components/notification-banner/placeholder';
import GatewayInstallButton from 'SUBLIUM/pages/components/gateways/install-button';
import { preferencesSelectors } from 'SUBLIUM/store/features/preferences';
import useUpdatePreferences from 'SUBLIUM/hooks/use-update-preferences';
import { gatewaysSelectors } from 'SUBLIUM/store/features/gateways';
import {
	notificationsSelectors,
	notificationsDispatchers,
} from 'SUBLIUM/store/features/notifications';

const stripeNotification = {
	key: 'stripe_install',
	type: 'default',
	title: __('Connect Stripe Gateway with Sublium', 'sublium-subscriptions-for-woocommerce'),
	content: __(
		'Easily integrate Stripe to process payments and manage subscriptions without the need for additional plugins.',
		'sublium-subscriptions-for-woocommerce'
	),
	actions: [
		{
			content: (
				<GatewayInstallButton
					slug="fkwcs_stripe"
					showBrandColor={true}
					key="fkwcs_stripe"
				/>
			),
			isReact: true,
		},
		{
			label: __('Learn More', 'sublium-subscriptions-for-woocommerce'),
			className: 'fk-learn-more-button',
			href: '#',
			target: '_blank',
			icon: 'external-link',
		},
	],
	icon: 'stripe',
};

const hasNotificationsEnabled =
		window.sublium_app_data?.has_notifications || false;

const useNotifications = () => {
	const { showNotification } = preferencesSelectors();
	const { update } = useUpdatePreferences();
	const { isGatewayConnected } = gatewaysSelectors();
	const { notificationsList, isLoading, hasFetched } =
		notificationsSelectors();
	const { fetchNotifications, setnotificationsList, setLoading } =
		notificationsDispatchers();

	const [currentIndex, setCurrentIndex] = useState(0);


	// Fetch notifications only once per page load if enabled
	useEffect(() => {
		if (hasNotificationsEnabled && !hasFetched) {
			fetchNotifications();
		}else{
			setLoading(false);
		}
	}, [hasFetched]);

	const handleRemove = (notificationKey) => {
		// Remove notification from list
		const updatedList = notificationsList.filter(
			(n) => n.key !== notificationKey
		);
		setnotificationsList(updatedList);

		// Save preference
		update(notificationKey, 'notification');

		// Adjust current index if needed
		if (currentIndex >= updatedList.length && updatedList.length > 0) {
			setCurrentIndex(updatedList.length - 1);
		} else if (updatedList.length === 0) {
			setCurrentIndex(0);
		}
	};

	const renderNotifications = () => {
		// Show placeholder while loading
		if (isLoading) {
			return <NotificationBannerPlaceholder />;
		}

		const allNotifications = [];

		// Stripe notification (existing)
		if (
			showNotification(stripeNotification.key) &&
			!isGatewayConnected('fkwcs_stripe')
		) {
			allNotifications.push(stripeNotification);
		}

		// API-based notifications
		if (notificationsList.length > 0) {
			notificationsList.forEach((notification) => {
				if (showNotification(notification.key)) {
					allNotifications.push(notification);
				}
			});
		}

		if (allNotifications.length === 0) {
			return null;
		}

		// Reset index if out of bounds
		if (currentIndex >= allNotifications.length) {
			setCurrentIndex(0);
		}

		const currentNotification = allNotifications[currentIndex];
		const totalCount = allNotifications.length;
		const hasMultiple = totalCount > 1;

		const handleNext = () => {
			setCurrentIndex((prev) =>
				prev < totalCount - 1 ? prev + 1 : prev
			);
		};

		const handlePrev = () => {
			setCurrentIndex((prev) => (prev > 0 ? prev - 1 : prev));
		};

		return (
			<FkNotificationBanner
				key={currentNotification.key}
				title={currentNotification.title}
				content={currentNotification.content}
				actions={currentNotification.actions || []}
				type={currentNotification.type || 'default'}
				onRemove={() => handleRemove(currentNotification.key)}
				showNavigation={hasMultiple}
				currentIndex={currentIndex}
				totalCount={totalCount}
				onNext={handleNext}
				onPrev={handlePrev}
				icon={currentNotification.icon}
			/>
		);
	};

	return { renderNotification: renderNotifications };
};

export default useNotifications;
