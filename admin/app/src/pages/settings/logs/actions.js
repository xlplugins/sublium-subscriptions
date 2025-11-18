/**
 * External dependencies
 */
import { get } from 'lodash';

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
import { logsSelectors } from 'SUBLIUM/store/features/logs';
import { apiService } from 'SUBLIUM/api/apiServices';
import { useSnackbar } from 'SUBLIUM/components';
import { updateQueryString } from 'SUBLIUM/packages/navigation';
import { getApiPath, getCurrentUserLoggedIn, getSiteURL, subliumNonce } from 'SUBLIUM/utils';

const useActions = ({ fetchData, onDeleteSuccess, mode = 'listing' }) => {
	const { confirmationData } = ConfirmationSelectors();
	const { setConfirmationData } = ConfirmationDispatchers();
	const { showSnackbar } = useSnackbar();
	const { logsList } = logsSelectors();

	const deleteAction = useDelete(() => {
		if (onDeleteSuccess) {
			onDeleteSuccess();
		} else if (fetchData) {
			fetchData({ offset: 0, limit: 25 });
		}
	});

	const exportLog = async (filename) => {
		window.open(
			getSiteURL() +
				'/wp-json/' +
				getApiPath(
					`/v1/logger/download/${filename}?sublium-nonce=${subliumNonce()}&user_id=${getCurrentUserLoggedIn()}`
				),
			'_blank'
		);
		setConfirmationData({});
	};

	const bulkExportLogs = async (fileIds) => {
		window.open(
			getSiteURL() +
				'/wp-json/' +
				getApiPath(
					`/v1/logger/bulk-export?ids=${fileIds.join(',')}&sublium-nonce=${subliumNonce()}&user_id=${getCurrentUserLoggedIn()}`
				),
			'_blank'
		);
		setConfirmationData({});
	};

	const exportAllLogs = async () => {
		window.open(
			getSiteURL() +
				'/wp-json/' +
				getApiPath(
					`/v1/logger/export-all?sublium-nonce=${subliumNonce()}&user_id=${getCurrentUserLoggedIn()}`
				),
			'_blank'
		);
		setConfirmationData({});
	};

	const deleteAllLogs = async () => {
		setConfirmationData({ ...confirmationData, isLoading: true });
		try {
			await apiService(`/v1/logger/delete-all`, 'DELETE');
			showSnackbar(__('All log files deleted successfully', 'sublium-subscriptions-for-woocommerce'));
			fetchData({ offset: 0, limit: 25 });
			setConfirmationData({});
		} catch (e) {
			showSnackbar(e.msg || e.message, 'error');
			setConfirmationData({});
		}
	};

	const onClick = (action, id, item = null) => {
		// Get the log name (remove .log extension for display)
		const logName = item?.name || id?.replace('.log', '') || '';

		switch (action) {
			case 'view':
				// This will be handled by routing
				updateQueryString({}, `/settings/logs/${id}`);
				break;
			case 'export':
				setConfirmationData({
					ID: [id],
					title: {
						name: __('Export Log File', 'sublium-subscriptions-for-woocommerce'),
					},
					description: (
						<>
							{__('You are about to export ', 'sublium-subscriptions-for-woocommerce')}
							<strong>{logName}</strong>.
						</>
					),
					isDelete: false,
					key: action,
				});
				break;
			case 'delete':
				setConfirmationData({
					ID: [id],
					title: {
						name: __('Delete Log File', 'sublium-subscriptions-for-woocommerce'),
					},
					description: (
						<>
							{__('You are about to delete ', 'sublium-subscriptions-for-woocommerce')}
							<strong>{logName}</strong>.{' '}
							{__(
								'Once deleted, it cannot be recovered.',
								'sublium-subscriptions-for-woocommerce'
							)}
						</>
					),
					key: action,
				});
				break;
		}
	};

	const onConfirm = () => {
		const action = get(confirmationData, 'key');
		switch (action) {
			case 'export':
				exportLog(get(confirmationData, 'ID.0'));
				// Modal will be closed inside exportLog after completion
				break;
			case 'bulk_export':
				// Handle bulk export (selected items on current page) - single API call
				bulkExportLogs(get(confirmationData, 'ID', []));
				// Modal will be closed inside bulkExportLogs after completion
				break;
			case 'export_all':
				// Export all log files (all files in directory) - single API call
				exportAllLogs();
				// Modal will be closed inside exportAllLogs after completion
				break;
			case 'delete':
				deleteAction(
					`/v1/logger/file/${get(confirmationData, 'ID.0')}`,
					__('Log file Deleted', 'sublium-subscriptions-for-woocommerce')
				);
				break;
			case 'bulk_delete':
				// Bulk delete (selected items on current page) - single API call
				deleteAction(
					`/v1/logger/bulk-delete`,
					__('Log files Deleted', 'sublium-subscriptions-for-woocommerce'),
					{
						ids: get(confirmationData, 'ID'),
					}
				);
				break;
			case 'delete_all':
				// Delete all log files (all files in directory) - single API call
				deleteAllLogs();
				break;
		}
	};

	// Exposed handlers for direct use (e.g., from buttons in details page)
	const handleExport = (filename, logName = '') => {
		onClick('export', filename, { name: logName || filename.replace('.log', '') });
	};

	const handleDelete = (filename, logName = '') => {
		onClick('delete', filename, { name: logName || filename.replace('.log', '') });
	};

	return {
		onClick,
		onConfirm,
		handleExport,
		handleDelete,
		exportLog,
		bulkExportLogs,
		exportAllLogs,
		deleteAllLogs,
	};
};

export default useActions;
