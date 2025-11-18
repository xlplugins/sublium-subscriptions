/**
 * External dependencies
 */
import { useParams, Route } from 'react-router-dom';
import { get, isEmpty } from 'lodash';
import classNames from 'classnames';

/**
 * Wordpress dependencies
 */
import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import CartSummary from 'SUBLIUM/pages/components/cart-summary';
import {
	ActionMenu,
	Button,
	Notice,
	Placeholder,
	SVGIcon,
	TabSection,
	Tag,
} from 'SUBLIUM/components';
import EditSubscription from './edit';
import FkTimeline, { useTimeline } from 'SUBLIUM/pages/components/timeline';
import {
	getQuery,
	Link,
	updateQueryString,
	goBack,
} from 'SUBLIUM/packages/navigation';
import useActions from '../actions';
import ConfirmationModal from 'SUBLIUM/pages/components/confirmation-modal';
import {
	SubscriptionsDispatchers,
	SubscriptionsSelectors,
} from 'SUBLIUM/store/features/subscriptions';
import { getFormattedDateTime } from 'SUBLIUM/components/utils';
import Orders, { useOrders } from './orders';
import SubscriptionPlaceholder from './placeholder';
import { ConfirmationSelectors } from 'SUBLIUM/store/features/confirmation';
import { getLinkHref, getPostLink, SUBSCRIPTION_STATUS } from 'SUBLIUM/utils';
import Reschedule from '../reschedule';
import { SubscriptionStatusTag } from 'SUBLIUM/pages/components/tags';

const details = [
	{
		key: 'billing_address.first_name',
		label: __('First Name', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'billing_address.last_name',
		label: __('Last Name', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'billing_address.email',
		label: __('Email', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'billing_address.phone',
		label: __('Phone', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'billing_address',
		label: __('Billing Address', 'sublium-subscriptions-for-woocommerce'),
		className: 'is-full',
	},
];

const payment = [
	{
		key: 'payment_data.payment_method_string',
		label: __('Payment Method', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'card_expiry',
		label: __('Card Expiry', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'order_id',
		label: __('Parent Order', 'sublium-subscriptions-for-woocommerce'),
	},
];

const SubscriptionDetails = () => {
	const query = getQuery();
	const { id } = useParams();
	const type = 'recurring';
	const { onClick, onConfirm, isUpdating } = useActions({
		id,
		type,
		page: 'details',
	});
	const [currentTab, setCurrentTab] = useState('subscriptions');
	const [showReschedule, setShowReschedule] = useState(false);

	const { fetchCurrentSubscription, resetCurrentSubscription } =
		SubscriptionsDispatchers();
	const {
		currentSubscription,
		currentSubscriptionLoading: isLoading,
		currentSubscriptionError: error,
	} = SubscriptionsSelectors();
	const {
		status,
		plan_label,
		plan_data: planDetails = [],
		cancelled_at = '',
		plan_type = '',
	} = currentSubscription;
	const orders = useOrders({ id, currentTab });
	const {
		timeline,
		deleteActivity,
		createActivity,
		creating,
		fetchTimeline,
	} = useTimeline({
		id,
		isLoaded: !isEmpty(currentSubscription),
		slug: `/v1/subscription-activity/${id}`,
	});
	const { confirmationData } = ConfirmationSelectors();

	useEffect(() => {
		fetchCurrentSubscription(id);
		return () => {
			resetCurrentSubscription();
		};
	}, []);

	const showEdit = ![
		SUBSCRIPTION_STATUS.ONHOLD,
		SUBSCRIPTION_STATUS.COMPLETED,
		SUBSCRIPTION_STATUS.DISPUTED,
		SUBSCRIPTION_STATUS.CANCELLED,
	].includes(parseInt(status));

	const renderHeader = () => {
		if (isLoading) {
			return (
				<div className="fk-components-modal__header fk-subscriptions-preview__header fk-flex fk-space-between">
					<Placeholder h={28} w={300} mb={16} />
				</div>
			);
		}
		return (
			<div className="fk-components-modal__header fk-subscriptions-preview__header fk-flex fk-space-between">
				<div className="fk-flex fk-g12 fk-heading-1">
					<Button
						type="no-style"
						onClick={() => goBack('/subscriptions')}
					>
						<SVGIcon icon="arrow-left" size="24" />
					</Button>
					{__('Subscription #', 'sublium-subscriptions-for-woocommerce')}
					{id}
					<Tag content={plan_label} />
					<SubscriptionStatusTag status={status} />
				</div>
				<div className="fk-flex fk-g8">
					{showEdit && (
						<Link
							className="fk-button fk-light-button fk-left-icon"
							href={getLinkHref(`/subscriptions/${id}/edit`)}
						>
							<span>
								<SVGIcon icon="edit" />
								{__('Edit', 'sublium-subscriptions-for-woocommerce')}
							</span>
						</Link>
					)}
					<ActionMenu items={renderActionMenuItems()} />
				</div>
			</div>
		);
	};

	const renderActionMenuItems = () => {
		const menuItems = [];
		if (
			sublium_app_data.forceAllActions ||
			![
				SUBSCRIPTION_STATUS.PENDING,
				SUBSCRIPTION_STATUS.ONHOLD,
				SUBSCRIPTION_STATUS.COMPLETED,
				SUBSCRIPTION_STATUS.CANCELLED,
				SUBSCRIPTION_STATUS.PENDING_CANCEL,
				SUBSCRIPTION_STATUS.DISPUTED,
			].includes(status)
		) {
			menuItems.push({
				label: __('Reschedule Order', 'sublium-subscriptions-for-woocommerce'),
				onClick: () => setShowReschedule(true),
			});
		}

		if (
			sublium_app_data.forceAllActions ||
			[
				SUBSCRIPTION_STATUS.ACTIVE,
				SUBSCRIPTION_STATUS.OVERDUE,
				SUBSCRIPTION_STATUS.UNPAID,
				SUBSCRIPTION_STATUS.PENDING_CANCEL,
			].includes(parseInt(status))
		) {
			menuItems.push({
				label: __('Pause', 'sublium-subscriptions-for-woocommerce'),
				onClick: () => onClick('pause'),
			});
		}

		if (
			sublium_app_data.forceAllActions ||
			parseInt(status) === SUBSCRIPTION_STATUS.PAUSED
		) {
			menuItems.push({
				label: __('Resume', 'sublium-subscriptions-for-woocommerce'),
				onClick: () => onClick('resume'),
			});
		}

		if (
			sublium_app_data.forceAllActions ||
			[
				SUBSCRIPTION_STATUS.ACTIVE,
				SUBSCRIPTION_STATUS.TRIALING,
				SUBSCRIPTION_STATUS.OVERDUE,
				SUBSCRIPTION_STATUS.UNPAID,
				SUBSCRIPTION_STATUS.PAUSED,
				SUBSCRIPTION_STATUS.PENDING_CANCEL,
			].includes(parseInt(status))
		) {
			menuItems.push({
				label: __('Cancel', 'sublium-subscriptions-for-woocommerce'),
				onClick: () => onClick('cancel'),
			});
		}

		if (
			parseInt(plan_type) !== 3 &&
			(sublium_app_data.forceAllActions ||
				[
					SUBSCRIPTION_STATUS.ACTIVE,
					SUBSCRIPTION_STATUS.TRIALING,
					SUBSCRIPTION_STATUS.OVERDUE,
				].includes(parseInt(status)))
		) {
			menuItems.push({
				label: __('Renew', 'sublium-subscriptions-for-woocommerce'),
				onClick: () => onClick('renew_now'),
			});
		}

		menuItems.push({
			label: __('Delete', 'sublium-subscriptions-for-woocommerce'),
			className: 'is-delete',
			onClick: () => onClick('delete'),
		});

		return menuItems;
	};

	const renderContactDetails = () => (
		<div>
			<div className="fk-border-bottom-1 fk-flex fk-g8 fk-pb-8 fk-mb-16 fk-heading-3 fk-lh-24">
				<span className="fk-flex fk-center fk-p-4 fk-w-28 fk-h-28 fk-br-round fk-bg-grey">
					<SVGIcon icon="contact" size="24" />
				</span>
				{__('Subscriber Details', 'sublium-subscriptions-for-woocommerce')}
			</div>
			<div className="fk-subscriptions-preview__details-section">
				{[
					...details,
					...(get(currentSubscription, 'shipping_address', false)
						? [
								{
									key: 'shipping_address',
									label: __('Shipping Address', 'sublium-subscriptions-for-woocommerce'),
									className: 'is-full',
								},
							]
						: []),
				].map(renderDetail)}
			</div>
		</div>
	);

	const renderPaymentDetails = () => (
		<div>
			<div className="fk-border-bottom-1 fk-flex fk-g8 fk-pb-8 fk-mb-16 fk-mt-36 fk-lh-24 fk-heading-3">
				<span className="fk-flex fk-center fk-p-4 fk-w-28 fk-h-28 fk-br-round fk-bg-grey">
					<SVGIcon icon="revenue" size="20" />
				</span>
				{__('Payment Details', 'sublium-subscriptions-for-woocommerce')}
			</div>
			<div className="fk-subscriptions-preview__details-section">
				{payment.map(renderDetail)}
			</div>
		</div>
	);

	const renderDetail = (detail) => {
		let value = '';

		switch (detail.key) {
			case 'order_id':
				value = (
					<a
						target="_blank"
						href={getPostLink(get(currentSubscription, detail.key))}
						rel="noreferrer"
					>
						#{get(currentSubscription, detail.key, '-')}
					</a>
				);
				break;
			case 'billing_address':
			case 'shipping_address':
				value = (
					<span
						dangerouslySetInnerHTML={{
							__html: get(
								currentSubscription,
								`formatted_${detail.key}`
							),
						}}
					></span>
				);
				break;
			case 'card_expiry':
				if (
					get(currentSubscription, 'payment_data.meta.expiry_month')
				) {
					value = `${get(
						currentSubscription,
						'payment_data.meta.expiry_month'
					)} / ${get(
						currentSubscription,
						'payment_data.meta.expiry_year'
					)}`;
				} else {
					value = '-';
				}
				break;

			default:
				value = get(currentSubscription, detail.key, '-') || '-';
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

	const renderTabSection = () => (
		<TabSection
			tabs={[
				{
					key: 'subscriptions',
					name: __('Subscription', 'sublium-subscriptions-for-woocommerce'),
				},
				{ key: 'orders', name: __('Orders', 'sublium-subscriptions-for-woocommerce') },
			]}
			count={{
				orders:
					parseInt(get(currentSubscription, 'renewal_count') || 0) +
					1,
			}}
			onChange={(tabKey) => setCurrentTab(tabKey)}
			activeTab={currentTab}
			content={renderTabContent()}
			direction="horizontal"
			isLoading={false}
			disableUrlUpdate={true}
			className="fk-subscriptions-preview"
		/>
	);

	const renderTabContent = () => {
		if (currentTab === 'orders') {
			return <Orders orders={orders} />;
		}
		return (
			<div>
				<div className="fk-subscriptions-preview__plan-details-container fk-br-8 fk-p-16">
					<div className="fk-heading-2 fk-mb-12">
						{__('Plan Details', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className="fk-subscriptions-preview__plan-details">
						{planDetails.map((detail, indx) => (
							<div
								key={`preview-plan-detail-${indx}`}
								className="fk-text-2"
							>
								<div className="fk-text-light">
									{detail.key}
								</div>
								<div
									className="fk-mt-4"
									dangerouslySetInnerHTML={{
										__html: detail.value ?? '-',
									}}
								/>
							</div>
						))}
					</div>
				</div>
				<div className="fk-flex fk-g8 fk-pb-8 fk-border-bottom-1 fk-mb-16 fk-mt-36 fk-text-3 fk-lh-24">
					<span className="fk-flex fk-center fk-p-4 fk-w-28 fk-h-28 fk-br-round fk-bg-grey">
						<SVGIcon icon="product" size="20" />
					</span>
					<span className="fk-bold">
						{[
							SUBSCRIPTION_STATUS.COMPLETED,
							SUBSCRIPTION_STATUS.CANCELLED,
						].includes(parseInt(status))
							? __('Order Details', 'sublium-subscriptions-for-woocommerce')
							: __('Items', 'sublium-subscriptions-for-woocommerce')}
					</span>
				</div>
				<CartSummary
					items={get(currentSubscription, 'subscription_items', [])}
					products={get(currentSubscription, 'products', {})}
				/>
				{/* <FkTimeline
					timeline={timeline}
					createActivity={createActivity}
					creating={creating}
				/> */}
			</div>
		);
	};

	const renderNotice = () => (
		<>
			{parseInt(plan_type) !== 3 &&
				[
					SUBSCRIPTION_STATUS.PENDING_CANCEL,
					SUBSCRIPTION_STATUS.CANCELLED,
				].includes(parseInt(status)) && (
					<Notice
						text={sprintf(
							/* translators: %s: cancelled by */
							__(
								"The subscription has been canceled on %1$s. Click on 'Resubscribe' to restart the subscription.",
								'sublium-subscriptions-for-woocommerce'
							),
							getFormattedDateTime(cancelled_at, true)
						)}
						status="warning"
						action={
							<Button
								type="warning"
								size="sm"
								isLoading={isUpdating}
								disabled={isUpdating}
								onClick={() => onClick('resubscribe', id)}
							>
								{__('Resubscribe', 'sublium-subscriptions-for-woocommerce')}
							</Button>
						}
						isdismissable={false}
						className="fk-mt-16"
					/>
				)}
		</>
	);

	return (
		<div className="fk-subscriptions-preview">
			{renderHeader()}
			{isLoading ? (
				<SubscriptionPlaceholder />
			) : error ? (
				<Notice
					status="error"
					text={error}
					className="fk-mt-16"
					isdismissable={false}
				/>
			) : (
				<>
					{renderNotice()}
					<div className="fk-subscriptions-preview__body fk-mt-24">
						<div>
							{renderContactDetails()}
							{renderPaymentDetails()}
							<Link
								href={getLinkHref(
									`/subscriptions/subscribers/${get(currentSubscription, 'subscriber_id')}`
								)}
								className="fk-button fk-secondary-button fk-mt-24 fk-w-max-content"
							>
								{__('View Detailed Profile', 'sublium-subscriptions-for-woocommerce')}
							</Link>
						</div>
						{renderTabSection()}
					</div>
					{!query.path?.endsWith('edit') && (
						<ConfirmationModal
							onConfirm={(ids) => {
								if (
									confirmationData.key === 'delete_activity'
								) {
									deleteActivity(ids[0]);
								} else {
									onConfirm();
								}
							}}
						/>
					)}
					{showReschedule && (
						<Reschedule
							onRequestClose={() => setShowReschedule(false)}
							data={currentSubscription}
							fetchData={() => fetchCurrentSubscription(id)}
						/>
					)}
				</>
			)}
			<Route
				path="/subscriptions/:id/edit"
				render={() => (
					<EditSubscription
						onRequestClose={(hasUpdated) => {
							updateQueryString({}, `/subscriptions/${id}`, {});
							if (hasUpdated) {
								fetchCurrentSubscription(id);
								fetchTimeline();
							}
						}}
						id={id}
						fetchTimeline={fetchTimeline}
					/>
				)}
			/>
		</div>
	);
};

export default SubscriptionDetails;
