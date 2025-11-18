/**
 * External dependencies
 */
import { get } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencie
 */
import { TabSection } from 'SUBLIUM/components/';
import { updateQueryString } from 'SUBLIUM/packages/navigation';
import { tabs } from './utils';

const SubscriptionsSidebar = (props) => {
	const { tab = '', subtab = '', query, isLoading = true, content } = props;
	const [activeTab, setActiveTab] = useState(tab);

	useEffect(() => {
		setActiveTab(tab);
	}, [tab]);

	return (
		<TabSection
			tabs={tabs}
			onChange={(tabKey) => {
				setActiveTab(tabKey);
				updateQueryString(
					{ path: `/subscriptions/${tabKey}` },
					'/',
					query
				);
			}}
			activeTab={activeTab}
			content={content}
			direction="horizontal"
			isLoading={isLoading}
			// heading={__('Plans', 'sublium-subscriptions-for-woocommerce')}
			disableUrlUpdate={true}
			className="fk-subscriptions-sidebar"
		/>
	);
};

export default SubscriptionsSidebar;
