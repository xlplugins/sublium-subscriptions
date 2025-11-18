/**
 * External dependencies
 */
import { get, isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */

import useDelete from 'SUBLIUM/hooks/useDelete';
import {
	ConfirmationDispatchers,
	ConfirmationSelectors,
} from 'SUBLIUM/store/features/confirmation';
import { subscribersDispatchers } from 'SUBLIUM/store/features/subscribers';
import { getFilterObject } from 'SUBLIUM/utils';

const useActions = ({ fetchData, tableData, search, filters }) => {
	const { confirmationData } = ConfirmationSelectors();
	const { setConfirmationData } = ConfirmationDispatchers();
	const { setExportData } = subscribersDispatchers();
	const exportAction = () => {};

	const deleteAction = useDelete(() => {
		fetchData({ offset: 0, limit: 25 });
	});

	const onClick = (action, id) => {
		switch (action) {
			case 'delete':
				setConfirmationData({
					ID: [id],
					title: {
						name: __('Delete Subscriber', 'sublium-subscriptions-for-woocommerce'),
					},
					description: __(
						'You are about to delete this subscriber. Once deleted, it will no longer be available.',
						'sublium-subscriptions-for-woocommerce'
					),
					key: action,
				});
				break;
		}
	};

	const onConfirm = () => {
		const action = get(confirmationData, 'key');
		switch (action) {
			case 'delete':
				deleteAction(
					`/v1/subscribers/${get(confirmationData, 'ID.0')}`,
					__('Subscriber Deleted', 'sublium-subscriptions-for-woocommerce')
				);
				break;
			case 'bulk_delete':
				deleteAction(
					`/v1/subscribers/bulk-delete`,
					__('Subscribers Deleted', 'sublium-subscriptions-for-woocommerce'),
					{
						ids: get(confirmationData, 'ID'),
					}
				);
				break;
			case 'export':
				exportAction(`subscribers`, {
					filters: !isEmpty(filters)
						? JSON.stringify(getFilterObject(filters))
						: [],
					search,
					...tableData.sort_data,
					column_data: tableData.column_data,
				});
				break;
		}
	};

	return {
		onClick,
		onConfirm,
	};
};

export default useActions;
