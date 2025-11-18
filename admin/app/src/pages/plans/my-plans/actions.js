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
import { PlansDispatchers } from 'SUBLIUM/store/features/plans';
import useDuplicate from 'SUBLIUM/hooks/use-duplicate';
import { getPlanPath, sortArrayByElementPosition, TOAST_MESSAGE } from 'SUBLIUM/utils';
import { createStatusConfirmation, validatePlanPublish } from './utils';

const useActions = ({
	id,
	page = 'listing',
	fetchData = noop,
	planDetails = {},
	storeHasProducts = true,z
} = {}) => {
	const [currentId, setCurrentId] = useState(id);
	const deleteAction = useDelete(() => {
		if (id) {
			updateQueryString({}, `/plans`);
		} else {
			fetchData({ offset: 0 });
		}
	});
	const { showSnackbar } = useSnackbar();
	const { confirmationData } = ConfirmationSelectors();
	const { setConfirmationData } = ConfirmationDispatchers();
	const { updatePgStaus, updatePlanStatus, updatePlan, fetchPlanGroupDetails } = PlansDispatchers();

	const { renderDuplicateModal, startDuplicate } = useDuplicate({
		feature: 'plan',
		action: (data) =>
			apiService(`/v1/plans-group/${data.id}/duplicate`, 'POST'),
		onSuccess: () => fetchData(),
	});

	const onClick = (action, data) => {
		let itemId = id;
		if (data?.id) {
			itemId = data.id;
			setCurrentId(data.id);
		}

		switch (action) {
			case 'edit':
				updateQueryString({}, getPlanPath(data.id, false));
				break;
			case 'delete':
				setConfirmationData({
					ID: [itemId],
					title: {
						name: __('Delete Plan', 'sublium-subscriptions-for-woocommerce'),
					},
					description: __(
						'You’re about to delete this plan. Once deleted, it won’t appear on your product page.',
						'sublium-subscriptions-for-woocommerce'
					),
					key: action,
				});
				break;
			case 'confirm_status':
			case 'confirm_subItem_status':
			case 'status_switcher':
				// Show confirmation modal for status change
				const isDraft = action === 'status_switcher' 
					? data.status === 'draft'
					: !data.status;
				const isSubItem = action === 'confirm_subItem_status';
				
				// Validate before showing confirmation if publishing (only for main items)
				if (!isSubItem && !isDraft) {
					const validationData = page === 'details' ? planDetails : data;
					const isListingPage = page === 'listing';
					
					if (!validatePlanPublish(
						validationData,
						setConfirmationData,
						isListingPage,
						storeHasProducts
					)) {
						return;
					}
				}
				
				setConfirmationData({
					...createStatusConfirmation(isDraft, data),
					key: 'update_status',
					status: data.status, // For status switcher compatibility
					statusData: {
						...data,
						isSubItem,
					},
				});
				break;
			case 'status':
				return updateStatus(data, true);
			case 'subItem_status':
				return updateStatus(data, false);
			case 'subitem_up':
				updatePlanOrder(data, 'up');
				break;
			case 'subitem_down':
				updatePlanOrder(data, 'down');
				break;
			case 'duplicate':
				startDuplicate(data);
				break;
			default:
				break;
		}
	};

	const updateStatus = async (data, isGroup) => {
		if (
			isGroup &&
			data.status &&
			!validatePlanPublish(data, setConfirmationData, true)
		) {
			return;
		}

		// Clear confirmation data if it exists
		if (!isEmpty(confirmationData)) {
			setConfirmationData({ ...confirmationData, isLoading: true });
		}

		try {
			await apiService(
				`/v1/plans${isGroup ? `-group/${data.id}` : `/${data.subId}`}/status`,
				'POST',
				{
					status: data.status ? 1 : 0,
				}
			);

            const update = isGroup ? updatePgStaus : updatePlanStatus;
            update(data.id, data.status, data.subId);

			if (!isEmpty(confirmationData)) {
				setConfirmationData({});
			}

			showSnackbar(
				data.status
					? TOAST_MESSAGE.PUBLISH_PLAN
					: TOAST_MESSAGE.DRAFT_PLAN
			);

			// Refresh data on details page
			if (page === 'details' && id) {
				fetchPlanGroupDetails(id);
			}
		} catch (e) {
			showSnackbar(e.message);
			update(data.id, !data.status, data.subId);
			if (!isEmpty(confirmationData)) {
				setConfirmationData({});
			}
		}
	};

	const updatePlanOrder = async (data, position) => {
		const newOrder = sortArrayByElementPosition(
			data.order,
			data.subId,
			position
		);
		try {
			updatePlan(data.id, 'plan_order', newOrder);
			await apiService(`/v1/plans-group/${data.id}/sort-order`, 'POST', {
				plan_order: newOrder,
			});
		} catch (e) {
			showSnackbar(e.message);
			updatePlan(data.id, 'plan_order', data.order);
		}
	};

	const onConfirm = () => {
		const action = get(confirmationData, 'key');
		switch (action) {
			case 'delete':
			case 'delete_plan':
				deleteAction(
					`/v1/plans-group/${currentId}`,
					TOAST_MESSAGE.DELETE_PLAN
				);
				break;
			case 'update_status':
				const statusData = get(confirmationData, 'statusData');
				const status = get(confirmationData, 'status');
				
				if (statusData) {
					updateStatus(statusData, !statusData.isSubItem);
				} else if (status) {
					// Handle status switcher from details page
					updateStatus(
						{ id: currentId, status: status === 'draft' ? 0 : 1 },
						true
					);
				}
				break;
			case 'publish_plan_validation':
				setConfirmationData({});
				break;
			default:
				break;
		}
	};

	return {
		onClick,
		onConfirm,
		updateStatus,
		renderDuplicateModal,
	};
};

export default useActions;

