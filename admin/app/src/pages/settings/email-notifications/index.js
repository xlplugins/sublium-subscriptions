/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { useEffect } from '@wordpress/element';
import { fkSetSiteTitle } from 'SUBLIUM/utils';
import EmailNotifications from 'SUBLIUM/pages/components/email-notifications';

const EmailNotificationsPage = () => {
	useEffect(() => {
		fkSetSiteTitle(__('Notifications', 'sublium-subscriptions-for-woocommerce'));
	}, []);

	return <EmailNotifications parentPath={'/settings/notifications'} />;
};

export default EmailNotificationsPage;
