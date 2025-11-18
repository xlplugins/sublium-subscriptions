/**
 * External dependencies
 */
import { capitalize, get, isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { TableCard, Tag } from 'SUBLIUM/components';
import { useEffect, useState } from '@wordpress/element';
import { apiService } from 'SUBLIUM/api/apiServices';
import { getFormattedDateTime } from 'SUBLIUM/components/utils';
import { OrderStatusTag } from 'SUBLIUM/pages/components/tags';
import { Link } from 'SUBLIUM/packages/navigation';
import { getLinkHref } from 'SUBLIUM/utils';

const Orders = ({
	orders,
	limit,
	total,
	offset,
	onPageChange,
	onQueryChange,
}) => {
	const headers = [
		{
			key: 'order_id',
			label: __('Order ID', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'order_type',
			label: __('Order Type', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'subscription_id',
			label: __('Subscription ID', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'transaction_id',
			label: __('Transaction ID', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'delivered_on',
			label: __('Created On', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'amount',
			label: __('Amount', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'payment_status',
			label: __('Order Status', 'sublium-subscriptions-for-woocommerce'),
		},
	];

	const rows = orders.items.map((item) => [
		{
			display: (
				<a
					target="_blank"
					href={get(item, 'order_link')}
					rel="noreferrer"
				>
					#{get(item, 'order_id', '-')}
				</a>
			),
			value: get(item, 'order_id', '-'),
		},
		{
			display: get(item, 'order_type')
				? capitalize(get(item, 'order_type'))
				: '-',
			value: get(item, 'order_type', '-'),
		},
		{
			display: get(item, 'subscription_id') ? (
				<Link
					href={getLinkHref(
						`/subscriptions/${get(item, 'subscription_id')}`
					)}
				>
					#{get(item, 'subscription_id')}
				</Link>
			) : (
				'-'
			),
			value: get(item, 'subscription_id', '-'),
		},
		{
			display: get(item, 'transaction_id') || '-',
			value: get(item, 'transaction_id', '-'),
		},
		{
			display: get(item, 'created_on')
				? getFormattedDateTime(get(item, 'created_on'))
				: '-',
			value: get(item, 'created_on', '-'),
		},
		{
			display: (
				<Tag
					content={get(item, 'amount', '-')}
					isHtml={true}
					type="success"
				/>
			),
			value: get(item, 'amount', '-'),
		},
		{
			display: <OrderStatusTag status={get(item, 'status')} />,
			value: get(item, 'status') || false,
		},
	]);
	const currentPage = parseInt(offset) / parseInt(limit) + 1;

	return (
		<TableCard
			rows={rows}
			headers={headers}
			query={{ paged: currentPage }}
			isLoading={orders.loading}
			onQueryChange={onQueryChange}
			onPageChange={onPageChange}
			rowsPerPage={limit}
			totalRows={total}
			hideHeader
		/>
	);
};

export const useOrders = ({ id, currentTab, fetchedTabs, setFetchedTabs }) => {
	const [orders, setOrders] = useState({
		items: [],
		loading: true,
		error: false,
	});
	const limit = get(orders, 'limit') || 25;
	const total = get(orders, 'total') || 0;
	const offset = get(orders, 'offset') || 0;
	const updateOrders = (data) => {
		setOrders((prev) => ({ ...prev, ...data }));
	};

	const fetchOrders = async (params = {}) => {
		try {
			updateOrders({ loading: true });
			const data = await apiService(
				`/v1/subscribers/${id}/orders`,
				'GET',
				null,
				params
			);
			updateOrders({
				loading: false,
				...data,
			});
		} catch (error) {
			updateOrders({ loading: false, error });
		}
	};

	const fetchData = (params = {}) => {
		fetchOrders({ limit, offset, ...params, contact_info: false });
	};

	const onPageChange = (page) => {
		const newOffset = (page - 1) * limit;
		fetchData({ offset: newOffset });
	};

	const onQueryChange = (action) => {
		if (action !== 'per_page') {
			return () => {};
		}

		return onPerPageChange;
	};

	const onPerPageChange = (perPage) => {
		if (perPage !== limit) {
			fetchData({ limit: perPage });
		}
	};

	useEffect(() => {
		if (currentTab === 'orders' && !fetchedTabs.orders) {
			fetchData();
			setFetchedTabs((prev) => ({ ...prev, orders: true }));
		}
	}, [currentTab]);

	return {
		orders,
		onPageChange,
		onQueryChange,
		limit,
		total,
		offset,
	};
};

export default Orders;
