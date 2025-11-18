import { apiService } from 'SUBLIUM/api/apiServices';
import {
	analyticsDispatchers,
	analyticsSelectors,
} from 'SUBLIUM/store/features/analytics';
import { useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { NameInitials, Placeholder, SVGIcon, Tag } from 'SUBLIUM/components';
import {
	activityActions,
	activityTypes,
	currencyFactory,
	getLinkHref,
	getPostLink,
} from 'SUBLIUM/utils';
import { getFormattedDateTime } from 'SUBLIUM/components/utils';
import { Link } from 'SUBLIUM/packages/navigation';
import { BLUE_BASE } from 'SUBLIUM/components/utils/colors';
import { isEmpty, toLower } from 'lodash';

const ConversionActivity = () => {
	const { setData } = analyticsDispatchers();
	const { getData } = analyticsSelectors();
	const { loading = false, data = [] } =
		getData('dashboard.conversion-activity') || {};

	const fetchData = async () => {
		setData('dashboard.conversion-activity', {
			loading: true,
			data: [],
		});
		try {
			const response = await apiService(
				'/v1/dashboard/conversion-activity',
				'GET',
				null,
				{
					limit: 10,
					offset: 0,
				}
			);
			setData('dashboard.conversion-activity', {
				loading: false,
				data: response.items,
			});
		} catch (error) {
			console.log(error);
			setData('dashboard.conversion-activity', {
				loading: false,
				data: [],
				error: error.message,
			});
		}
	};

	useEffect(() => {
		fetchData();
	}, []);

	const renderPlaceholder = () => {
		return [...Array(10)].map((_, i) => (
			<div
				className="fk-conversion-activity__item fk-border-bottom-1 fk-pb-16 fk-mt-16"
				key={i}
			>
				<div className="fk-flex-1">
					<Placeholder h={20} w={'100%'} />
					<Placeholder h={16} w={60} mt={8} />
				</div>
				<Placeholder h={16} w={30} br={12} />
			</div>
		));
	};

	const renderSubscriptionInfo = (item) => {
		const { subscriber = '', subscription_id } = item;
		let sname = '';
		if (
			!isEmpty(subscriber) &&
			subscriber.hasOwnProperty('name') &&
			subscriber.name !== ''
		) {
			sname += __(' for ', 'sublium-subscriptions-for-woocommerce');
			sname += ' ' + subscriber.name ?? __('No Name', 'sublium-subscriptions-for-woocommerce');
		}

		return (
			<Link href={getLinkHref(`/subscriptions/${subscription_id}`)}>
				{' '}
				#{subscription_id}
				{sname}
			</Link>
		);
	};

	const renderUserInfo = (item) => {
		const { user = {}, user_type = '', user_type_label = '' } = item;
		if (![1, 2].includes(parseInt(user_type))) {
			return '';
		}
		let uName;
		if (!isEmpty(user) && user.hasOwnProperty('name') && user.name !== '') {
			uName = user.name;
		} else {
			uName = user_type_label;
		}
		return __(' by ', 'sublium-subscriptions-for-woocommerce') + ' ' + uName;
	};

	const renderValueChanges = (item) => {
		if (!item.old_value_label || !item.new_value_label) {
			return null;
		}
		return (
			<>
				{__('from', 'sublium-subscriptions-for-woocommerce')} {toLower(item.old_value_label)}{' '}
				{__('to', 'sublium-subscriptions-for-woocommerce')} {toLower(item.new_value_label)}
			</>
		);
	};

	const renderMessage = (item) => {
		const objectType = parseInt(item.object_type);
		const action = parseInt(item.action);
		const newValue = item.new_value_label || '';
		const oldValue = item.old_value_label || '';

		// Create a lookup map for better performance and maintainability
		const messageMap = {
			[`${activityTypes.SUBSCRIPTION}_${activityActions.CREATED}`]:
				() => (
					<div>
						{__('Subscription created', 'sublium-subscriptions-for-woocommerce')}
						{renderSubscriptionInfo(item)}
					</div>
				),
			[`${activityTypes.RENEWAL_PAYMENT}_${activityActions.FAILED}`]:
				() => (
					<div>
						{__(
							'Renewal payment failed for subscription',
							'sublium-subscriptions-for-woocommerce'
						)}
						{renderSubscriptionInfo(item)}
					</div>
				),
			[`${activityTypes.STATUS}_${activityActions.MODIFIED}_Cancelled`]:
				() => (
					<div>
						{__('Subscription', 'sublium-subscriptions-for-woocommerce')}
						{renderSubscriptionInfo(item)}{' '}
						{__('status updated', 'sublium-subscriptions-for-woocommerce')}{' '}
						{renderValueChanges(item)}
						{renderUserInfo(item)}
					</div>
				),
			[`${activityTypes.UPGRADE}_${activityActions.COMPLETED}`]: () => (
				<div>
					{__('Subscription', 'sublium-subscriptions-for-woocommerce')}
					{renderSubscriptionInfo(item)} {__('upgraded', 'sublium-subscriptions-for-woocommerce')}
				</div>
			),
			[`${activityTypes.STATUS}_${activityActions.MODIFIED}_Disputed`]:
				() => (
					<div>
						{__('Subscription', 'sublium-subscriptions-for-woocommerce')}
						{renderSubscriptionInfo(item)}{' '}
						{__('status updated', 'sublium-subscriptions-for-woocommerce')}{' '}
						{renderValueChanges(item)}
						{renderUserInfo(item)}
					</div>
				),
			[`${activityTypes.STATUS}_${activityActions.MODIFIED}_Cancelled_Active`]:
				() => (
					<div>
						{__('Subscription', 'sublium-subscriptions-for-woocommerce')}
						{renderSubscriptionInfo(item)}{' '}
						{__('resubscribed', 'sublium-subscriptions-for-woocommerce')}
						{renderUserInfo(item)}
					</div>
				),
			[`${activityTypes.STATUS}_${activityActions.MODIFIED}_default`]:
				() => (
					<div>
						{__('Subscription', 'sublium-subscriptions-for-woocommerce')}
						{renderSubscriptionInfo(item)}{' '}
						{__('status updated', 'sublium-subscriptions-for-woocommerce')}{' '}
						{renderValueChanges(item)}
						{renderUserInfo(item)}
					</div>
				),
		};

		// Helper function to generate message key
		const getMessageKey = () => {
			const baseKey = `${objectType}_${action}`;

			// Special cases with value-based keys
			if (
				objectType === parseInt(activityTypes.STATUS) &&
				action === parseInt(activityActions.MODIFIED)
			) {
				if (oldValue === 'Cancelled' && newValue === 'Active') {
					return `${baseKey}_Cancelled_Active`;
				}
				if (newValue === 'Cancelled') {
					return `${baseKey}_Cancelled`;
				}
				if (newValue === 'Disputed') {
					return `${baseKey}_Disputed`;
				}
				return `${baseKey}_default`;
			}

			return baseKey;
		};

		// Get the appropriate message renderer
		const messageRenderer = messageMap[getMessageKey()];

		// Return the rendered message or fallback
		if (messageRenderer) {
			return messageRenderer();
		}

		// Default fallback - should not be reached due to backend filtering
		return (
			<div>
				{__('Subscription', 'sublium-subscriptions-for-woocommerce')}
				{renderSubscriptionInfo(item)}
				<span> {toLower(item.action_text)}</span>
				{renderUserInfo(item)}
			</div>
		);
	};

	const renderConversionItem = (item, i) => (
		<div
			key={i}
			className="fk-mt-16 fk-conversion-activity__item fk-g12 fk-border-bottom-1 fk-pb-16"
		>
			<div>
				{renderMessage(item)}
				<div className="fk-text-light fk-mt-8 fk-text-7">
					{getFormattedDateTime(item.date)}
				</div>
			</div>
			{item.amount && (
				<Tag
					type="success"
					content={currencyFactory.formatAmount(item.amount)}
				/>
			)}
		</div>
	);

	const renderEmptyState = () => {
		return (
			<div className="fk-flex fk-column fk-g16 fk-conversion-activity__empty-state">
				<SVGIcon icon="no-search" height="82" width="112" />
				<div className="fk-text-light fk-text-7 fk-bold">
					{__(
						'Activity will began to show once a conversion is recorded.',
						'sublium-subscriptions-for-woocommerce'
					)}
				</div>
			</div>
		);
	};

	return (
		<div className="fk-conversion-activity">
			<div className="fk-heading-2 fk-mb-16">
				{__('Activities', 'sublium-subscriptions-for-woocommerce')}
			</div>
			{!loading && isEmpty(data) ? (
				renderEmptyState()
			) : (
				<>
					<div className="fk-conversin-activity__items">
						{loading
							? renderPlaceholder()
							: (data || []).map(renderConversionItem)}
					</div>
					<div className="fk-flex fk-flex-end fk-mt-16">
						{loading ? (
							<Placeholder h={20} w={140} />
						) : (
							<Link
								href={getLinkHref('/subscriptions/activity')}
								className="fk-flex fk-g4"
							>
								{__('View All Activity', 'sublium-subscriptions-for-woocommerce')}
								<SVGIcon
									icon="arrow-right"
									size="16"
									color={BLUE_BASE}
								/>
							</Link>
						)}
					</div>
				</>
			)}
		</div>
	);
};

export default ConversionActivity;
