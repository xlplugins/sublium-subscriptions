/**
 * External dependencies
 */
import { get, isEmpty, noop } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */

import { apiService } from 'SUBLIUM/api/apiServices';
import { useSnackbar } from 'SUBLIUM/components';
import useDelete from 'SUBLIUM/hooks/useDelete';
import { updateQueryString } from 'SUBLIUM/packages/navigation';
import {
	ConfirmationDispatchers,
	ConfirmationSelectors,
} from 'SUBLIUM/store/features/confirmation';
import { SubscriptionsDispatchers } from 'SUBLIUM/store/features/subscriptions';
import { getFilterObject } from 'SUBLIUM/utils';

const useActions = ({
	id,
	type,
	page = 'listing',
	fetchData = noop,
	filters,
	search,
	tableData,
} = {}) => {
	const [currentId, setCurrentId] = useState(id);
	const deleteAction = useDelete(() => {
		if (id) {
			updateQueryString({}, `/subscriptions`);
		} else {
			fetchData({ offset: 0, limit: 25 });
		}
	});
	const { setExportData, fetchCurrentSubscription } = SubscriptionsDispatchers();
	const exportAction = () => {}
	const { showSnackbar } = useSnackbar();
	const { setCurrentSubscription } = SubscriptionsDispatchers();
	const { confirmationData } = ConfirmationSelectors();
	const { setConfirmationData } = ConfirmationDispatchers();

	const [isUpdating, setUpdating] = useState(false);

	const onClick = (action, dataId) => {
		let itemId = id;
		if (dataId) {
			itemId = dataId;
			setCurrentId(dataId);
		}
		switch (action) {
			case 'delete':
				setConfirmationData({
					ID: [itemId],
					title: {
						name: __('Delete Subscription', 'sublium-subscriptions-for-woocommerce'),
					},
					description: __(
						'You are about to delete this subscription. Once deleted, it will no longer be available.',
						'sublium-subscriptions-for-woocommerce'
					),
					key: action,
				});
				break;
			case 'pause':
				setConfirmationData({
					ID: [itemId],
					title: {
						name: __('Pause Subscription', 'sublium-subscriptions-for-woocommerce'),
					},
					description: __(
						"You’re pausing this subscription. No charges or renewals will happen until you resume.",
						'sublium-subscriptions-for-woocommerce'
					),
					confirmBtn: __('Pause', 'sublium-subscriptions-for-woocommerce'),
					key: action,
				});
				break;
			case 'resume':
				setConfirmationData({
					ID: [itemId],
					title: {
						name: __('Resume Subscription', 'sublium-subscriptions-for-woocommerce'),
					},
					description: __(
						'You’re about to resume this subscription. Future payments will continue on their billing cycle.',
						'sublium-subscriptions-for-woocommerce'
					),
					isDelete: false,
					key: action,
				});
				break;
			case 'cancel':
				setConfirmationData({
					ID: [itemId],
					title: {
						name: __('Cancel Subscription', 'sublium-subscriptions-for-woocommerce'),
					},
					description: __(
						"You’re about to cancel this subscription. It’ll be deactivated and no future payments will occur.",
						'sublium-subscriptions-for-woocommerce'
					),
					isDelete: false,
					cancelBtn: __('Yes, I want to Cancel', 'sublium-subscriptions-for-woocommerce'),
					confirmBtn: __('Keep Subscription', 'sublium-subscriptions-for-woocommerce'),
					key: action,
					hasReverseActions: true,
				});
				break;
			case 'resubscribe':
				setConfirmationData({
					ID: [itemId],
					title: {
						name: __('Resubscribe Subscription', 'sublium-subscriptions-for-woocommerce'),
					},
					description: __(
						"You're about to resubscribe subscription. This will reactivate subscription. Click 'Not Now' to keep it, or 'Confirm' to proceed.",
						'sublium-subscriptions-for-woocommerce'
					),
					isDelete: false,
					confirmBtn: __('Confirm', 'sublium-subscriptions-for-woocommerce'),
					cancelBtn: __('Not Now', 'sublium-subscriptions-for-woocommerce'),
					key: action,
				});
				break;
			case 'renew_now':
				setConfirmationData({
					ID: [itemId],
					title: {
						name: __('Renew Subscription', 'sublium-subscriptions-for-woocommerce'),
					},
					description: __(
						"You're about to renew the subscription now. Click 'Not Now' to keep it, or 'Confirm' to proceed.",
						'sublium-subscriptions-for-woocommerce'
					),
					isDelete: false,
					confirmBtn: __('Confirm', 'sublium-subscriptions-for-woocommerce'),
					cancelBtn: __('Not Now', 'sublium-subscriptions-for-woocommerce'),
					key: action,
				});
				break;
			default:
				break;
		}
	};

	const updateStatus = async (data = {}, isFromNotice = false) => {
		if (!isEmpty(confirmationData)) {
			setConfirmationData({ ...confirmationData, isLoading: true });
		}
		if (isFromNotice) {
			setUpdating(true);
		}
		try {
			const res = await apiService(
				`/v1/subscriptions/${currentId}/status`,
				'POST',
				data
			);
			setConfirmationData({});
			if (id) {
				setCurrentSubscription({ status: res.status });
			}
			if (page === 'listing') {
				fetchData();
			}
			if( page === 'details' ) {
				fetchCurrentSubscription(currentId);
			}

			let message = '';
			if (res.message) {
				message = res.message;
			}
			if (isEmpty(message)) {
				message =
					data.action === 'reschedule'
						? __('Subscription Rescheduled', 'sublium-subscriptions-for-woocommerce')
						: __('Status Updated', 'sublium-subscriptions-for-woocommerce');
			}

			showSnackbar(message);
			if (isFromNotice) {
				setUpdating(false);
			}
		} catch (e) {
			showSnackbar(e.message);
			if (isFromNotice) {
				setUpdating(false);
			}
			setConfirmationData({});
			throw e;
		}
	};

	const onConfirm = () => {
		const action = get(confirmationData, 'key');
		switch (action) {
			case 'delete':
				deleteAction(
					`/v1/subscriptions/${currentId}`,
					__('Subscription Deleted', 'sublium-subscriptions-for-woocommerce')
				);
				break;
			case 'bulk_delete':
				deleteAction(
					`/v1/subscriptions/bulk-delete`,
					__('Subscriptions Deleted', 'sublium-subscriptions-for-woocommerce'),
					{
						ids: get(confirmationData, 'ID'),
					}
				);
				break;
			case 'export':
				exportAction(`subscriptions`, {
					filters: !isEmpty(filters)
						? JSON.stringify(getFilterObject(filters))
						: [],
					search,
					...tableData.sort_data,
					column_data: tableData.column_data,
				});
				break;
			case 'resume':
			case 'pause':
			case 'cancel':
			case 'restart':
			case 'resubscribe':
			case 'renew_now':
				updateStatus({ action });
				break;
			default:
				break;
		}
	};

	return {
		onClick,
		onConfirm,
		updateStatus,
		isUpdating,
	};
};

export default useActions;
