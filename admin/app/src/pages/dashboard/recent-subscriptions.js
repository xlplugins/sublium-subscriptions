/**
 * External dependencies
 */
import { get, isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { Placeholder, SVGIcon, TableCard } from 'SUBLIUM/components';
import { loadTableStats } from '../components/analytics/utils';
import {
	analyticsDispatchers,
	analyticsSelectors,
} from 'SUBLIUM/store/features/analytics';
import { currencyFactory, getLinkHref } from 'SUBLIUM/utils';
import { Link } from 'SUBLIUM/packages/navigation';
import { getFormattedDateTime } from 'SUBLIUM/components/utils';
import { BLUE_BASE } from 'SUBLIUM/components/utils/colors';
import { SubscriptionStatusTag } from '../components/tags';

const RecentSubscriptions = () => {
	const { setData } = analyticsDispatchers();
	const { getData } = analyticsSelectors();
	const { loading = false, data = [] } =
		getData('dashboard.recent_subscriptions') || {};

	const fetchData = () =>
		loadTableStats({
			filters: [],
			setData: (value) =>
				setData('dashboard.recent_subscriptions', value),
			page: 'dashboard',
			section: 'recent-subscriptions',
			limit: 5,
			offset: 0,
		});

	useEffect(() => {
		fetchData();
	}, []);

	const headers = [
		{ key: 'subscription_id', label: __('ID', 'sublium-subscriptions-for-woocommerce') },
		{ key: 'date', label: __('Date', 'sublium-subscriptions-for-woocommerce') },
		{ key: 'status', label: __('Status', 'sublium-subscriptions-for-woocommerce') },
		{ key: 'amount', label: __('Amount', 'sublium-subscriptions-for-woocommerce') },
	];

	const rows = data.map((item) => {
		return headers.map(({ key }) => {
			switch (key) {
				case 'subscription_id':
					return {
						display: (
							<Link
								href={getLinkHref(
									`/subscriptions/${get(item, 'id')}`
								)}
							>
								{'#' + get(item, 'id') + ' '}
								{get(item, 'contact_name', '') ? (
									<>
										{__('for', 'sublium-subscriptions-for-woocommerce') + ' '}
										{get(item, 'contact_name', '')}
									</>
								) : (
									''
								)}
							</Link>
						),
						value: get(item, key),
					};
				case 'status':
					return {
						display: (
							<SubscriptionStatusTag status={get(item, key)} />
						),
						value: get(item, key),
					};
				case 'date':
					return {
						display: get(item, key)
							? getFormattedDateTime(get(item, key))
							: '-',
						value: get(item, key),
					};
				case 'amount':
					return {
						display: get(item, key) ? <span dangerouslySetInnerHTML={{ __html: get(item, key) }} /> : '-',
						value: get(item, key),
					};
				default:
					return {
						display: get(item, key) || '-',
						value: get(item, key),
					};
			}
		});
	});

	return (
		<div className="fk-dashboard__table-stats fk-p-24 fk-br-8">
			<span className="fk-heading-2 fk-mb-16">
				{__('Recent Subscriptions', 'sublium-subscriptions-for-woocommerce')}
			</span>
			<TableCard
				rows={rows}
				headers={headers}
				isLoading={loading}
				showPagination={false}
				rowHeader={true}
				onQueryChange={() => {}}
				onPageChange={() => {}}
				query={{}}
			/>
			{!isEmpty(data) && <div className="fk-flex fk-flex-end">
				{loading ? (
					<Placeholder h={20} w={140} />
				) : (
					<Link
						href={getLinkHref('/subscriptions')}
						className="fk-flex fk-g4"
					>
						{__('View Subscriptions', 'sublium-subscriptions-for-woocommerce')}
						<SVGIcon
							icon="arrow-right"
							size="16"
							color={BLUE_BASE}
						/>
					</Link>
				)}
			</div>}
		</div>
	);
};

export default RecentSubscriptions;
