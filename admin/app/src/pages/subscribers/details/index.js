/**
 * External dependencies
 */
import classNames from 'classnames';
import { get } from 'lodash';
import { useParams } from 'react-router-dom';

/**
 * Wordpress dependencies
 */

import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { SVGIcon, TabSection, Tag } from 'SUBLIUM/components';
import PageHeader from 'SUBLIUM/pages/components/header';
import {
	subscribersDispatchers,
	subscribersSelectors,
} from 'SUBLIUM/store/features/subscribers';
import { currencyFactory, getPostLink } from 'SUBLIUM/utils';
import './style.scss';
import Orders, { useOrders } from './orders';
import SubscriberSubscriptions from './subscriptions';
import SubscriberPlaceholder from './placeholder';
import { getFormattedDateTime } from 'SUBLIUM/components/utils';
import ActivityLogsTable from 'SUBLIUM/pages/components/activity-logs-table';
import { activityDispatchers } from 'SUBLIUM/store/features/activity';

const details = [
	{
		key: 'contact_details.first_name',
		label: __('First Name', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'contact_details.last_name',
		label: __('Last Name', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'contact_details.email',
		label: __('Email', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'contact_details.phone',
		label: __('Phone', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'joined_date',
		label: __('Customer Since', 'sublium-subscriptions-for-woocommerce'),
		className: 'is-full',
	},
	{
		key: 'shipping_address',
		label: __('Shipping Address', 'sublium-subscriptions-for-woocommerce'),
		className: 'is-full',
	},
	{
		key: 'billing_address',
		label: __('Billing Address', 'sublium-subscriptions-for-woocommerce'),
		className: 'is-full',
	},
];

const SubscribersDetails = () => {
	const { id } = useParams();
	const [currentTab, setCurrentTab] = useState('subscriptions');
	const [fetchedTabs, setFetchedTabs] = useState({ subscriptions: true }); // Track which tabs have been fetched
	const orders = useOrders({ id, currentTab, fetchedTabs, setFetchedTabs });

	const { fetchCurrentSubscriber } = subscribersDispatchers();
	const { reset: resetActivity } = activityDispatchers();

	useEffect(() => {
		fetchCurrentSubscriber(id);
		return () => {
			resetActivity();
		};
	}, []);

	const { currentSubscriber, currentSubscriberLoading: isLoading, totalSubscriptions } =
		subscribersSelectors();

	const renderContactDetails = () => (
		<div>
			<div className="fk-border-bottom-1 fk-flex fk-g8 fk-pb-8 fk-mb-16 fk-heading-3 fk-lh-24">
				<span className="fk-flex fk-center fk-p-4 fk-w-28 fk-h-28 fk-br-round fk-bg-grey">
					<SVGIcon icon="contact" size="24" />
				</span>
				{__('Contact Details', 'sublium-subscriptions-for-woocommerce')}
			</div>
			<div className="fk-subscribers-preview__details-section">
				{details.map(renderDetail)}
			</div>
		</div>
	);

	const renderDetail = (detail) => {
		let value = '';

		switch (detail.key) {
			case 'joined_date':
				value = getFormattedDateTime(
					get(currentSubscriber, detail.key)
				);
				break;
			case 'billing_address':
			case 'shipping_address':
				value = get(
					currentSubscriber,
					`contact_details.${detail.key}`
				) ? (
					<span
						dangerouslySetInnerHTML={{
							__html: get(
								currentSubscriber,
								`contact_details.${detail.key}`
							),
						}}
					></span>
				) : (
					'-'
				);
				break;
			default:
				value = detail.isCurrency
					? currencyFactory.formatAmount(
							get(currentSubscriber, detail.key)
						) || '-'
					: get(currentSubscriber, detail.key) || '-';
				break;
		}
		return (
			<div
				key={`detail-${detail.key}`}
				className={classNames(
					'fk-flex fk-column fk-align-start fk-text-2',
					detail.className
				)}
			>
				<span className="fk-text-light">{detail.label}</span>
				<span className="fk-mt-4 fk-word-break">{value}</span>
			</div>
		);
	};
	const isActive = parseInt(get(currentSubscriber, 'status')) === 1;

	const renderHeader = () => {
		const firstName = get(
			currentSubscriber,
			'contact_details.first_name',
			''
		);
		const lastName = get(
			currentSubscriber,
			'contact_details.last_name',
			''
		);
		const title = firstName ? `${firstName} ${lastName}` : '-';
		return (
			<PageHeader
				title={
					<>
						{title}
						<Tag
							content={
								isActive
									? __('Active', 'sublium-subscriptions-for-woocommerce')
									: __('Inactive', 'sublium-subscriptions-for-woocommerce')
							}
							type={isActive ? 'success' : 'default'}
						/>
					</>
				}
				hasBackButton
				showBackButton={'/subscribers'}
				isLoading={isLoading}
			/>
		);
	};

	const renderTabSection = () => (
		<div className="fk-mt-10">
			<TabSection
				tabs={[
					{
						key: 'subscriptions',
						name: __('Subscriptions', 'sublium-subscriptions-for-woocommerce'),
					},
					{
						key: 'orders',
						name: __('Orders', 'sublium-subscriptions-for-woocommerce'),
					},
					{
						key: 'activity-logs',
						name: __('Activity Logs', 'sublium-subscriptions-for-woocommerce'),
					}
				]}
				onChange={(tabKey) => setCurrentTab(tabKey)}
				count={{
					orders: get(currentSubscriber, 'total_orders', 0),
					subscriptions: totalSubscriptions,
					'activity-logs': get(currentSubscriber, 'total_activity', 0),
				}}
				activeTab={currentTab}
				content={renderTabContent()}
				direction="horizontal"
				isLoading={false}
				disableUrlUpdate={true}
				className="fk-subscribers-preview__tabs"
			/>
		</div>
	);

	const renderTabContent = () => {
		switch (currentTab) {
			case 'orders':
				return <Orders {...orders} />;
			case 'activity-logs':
				return (
					<ActivityLogsTable 
						type="subscriber" 
						id={get(currentSubscriber, 'user_id')} 
						showHeader={false}
						shouldFetch={!fetchedTabs['activity-logs']}
						onFetched={() => setFetchedTabs(prev => ({ ...prev, 'activity-logs': true }))}
					/>
				);
			default:
				return <SubscriberSubscriptions id={id} />;
		}
	};

	if (isLoading) {
		return <SubscriberPlaceholder />;
	}

	return (
		<div className="fk-subscribers-preview">
			{renderHeader()}

			<div className="fk-subscribers-preview__body">
				<div>{renderContactDetails()}</div>
				{renderTabSection()}
			</div>
		</div>
	);
};

export default SubscribersDetails;
