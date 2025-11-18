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

const Orders = ({ orders }) => {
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

	const rows = orders.data.map((item) => [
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
			display: get(item, 'transaction_id') || '-',
			value: get(item, 'transaction_id') || '-',
		},
		{
			display: get(item, 'created_on')
				? getFormattedDateTime(get(item, 'created_on'))
				: '-',
			value: get(item, 'created_on') || '-',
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

	return (
		<TableCard
			rows={rows}
			headers={headers}
			query={{ paged: 1 }}
			isLoading={orders.loading}
			pagination={false}
			onQueryChange={() => {}}
			hideHeader
		/>
	);
};

export const useOrders = ({ id, currentTab }) => {
	const [orders, setOrders] = useState({
		data: [],
		loading: true,
		error: false,
	});
	const updateOrders = (data) => {
		setOrders((prev) => ({ ...prev, ...data }));
	};

	const fetchOrders = async () => {
		try {
			updateOrders({ loading: true });
			const data = await apiService(`/v1/subscriptions/${id}/orders`);
			updateOrders({ loading: false, data: data.items || [] });
		} catch (error) {
			updateOrders({ loading: false, error });
		}
	};

	useEffect(() => {
		if (currentTab === 'orders' && isEmpty(orders.data)) {
			fetchOrders();
		}
	}, [currentTab]);

	return orders;
};

export default Orders;
