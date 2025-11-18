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

const tabs = [
	{
		key: 'subscriptions',
		name: __('Subscriptions', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'subscribers',
		name: __('Subscribers', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'upcoming-revenue',
		name: __('Upcoming Revenue', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'mrr',
		name: __('MRR', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'arr',
		name: __('ARR', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'churn',
		name: __('Churn', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'upgrades',
		name: __('Upgrade Groups', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'payment-recovery',
		name: __('Payment Recovery', 'sublium-subscriptions-for-woocommerce'),
	},
];
const AnalyticsSidebar = (props) => {
	const {
		tab = 'subscriptions',
		subtab = '',
		query,
		isLoading = true,
		content,
	} = props;
	const [activeTab, setActiveTab] = useState(tab);

	useEffect(() => {
		setActiveTab(tab);
	}, [tab]);

	return (
		<TabSection
			tabs={tabs}
			onChange={(tabKey) => {
				setActiveTab(tabKey);
				updateQueryString({ path: `/analytics/${tabKey}` }, '/', query);
			}}
			activeTab={activeTab}
			content={content}
			direction="vertical"
			isLoading={isLoading}
			heading={__('Analytics', 'sublium-subscriptions-for-woocommerce')}
			disableUrlUpdate={true}
			className="fk-analytics-sidebar"
		/>
	);
};

export default AnalyticsSidebar;
