/**
 * External dependencies
 */
import { get, isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __, sprintf, _n } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { FloatingActionsBar } from 'SUBLIUM/components/floating-bulk-actions';
import Search from 'SUBLIUM/components/search';
import { logsSelectors, logsDispatchers } from 'SUBLIUM/store/features/logs';
import { actionList, scrollToTop } from 'SUBLIUM/utils';
import { Button, Placeholder, SVGIcon } from 'SUBLIUM/components';
import { ConfirmationDispatchers } from 'SUBLIUM/store/features/confirmation';

export const ActionItem = ({
	bulkActionCount,
	floatingBarProps,
	resetSelection,
	fetchData,
}) => {
	const { isLoading, isFirstLoading, logsList, total } = logsSelectors();
	const { setConfirmationData } = ConfirmationDispatchers();

	const reset = () => {
		if (resetSelection) {
			resetSelection();
		}
	};

	const handleExportAll = () => {
		setConfirmationData({
			ID: ['all'],
			title: {
				name: __('Export All Log Files', 'sublium-subscriptions-for-woocommerce'),
			},
			description: sprintf(
				/* translators: %d: number of log files */
				_n(
					'You are about to export %d log file.',
					'You are about to export all %d log files.',
					total,
					'sublium-subscriptions-for-woocommerce'
				),
				total
			),
			isDelete: false,
			key: 'export_all',
		});
	};

	const handleDeleteAll = () => {
		setConfirmationData({
			ID: ['all'],
			title: {
				name: __('Delete All Log Files', 'sublium-subscriptions-for-woocommerce'),
			},
			description: sprintf(
				/* translators: %d: number of log files */
				_n(
					'You are about to delete %d log file. Once deleted, it cannot be recovered.',
					'You are about to delete all %d log files. Once deleted, they cannot be recovered.',
					total,
					'sublium-subscriptions-for-woocommerce'
				),
				total
			),
			key: 'delete_all',
		});
	};

	const renderBulkAction = () => {
		// Add export action to the action list
		const actions = [
			{
				id: 'export',
				icon: 'export',
				hint: __('Export', 'sublium-subscriptions-for-woocommerce'),
				title: {
					name: __('Export Log File', 'sublium-subscriptions-for-woocommerce'),
					groupName: __('Export Log Files', 'sublium-subscriptions-for-woocommerce'),
				},
				description: sprintf(
					/* translators: %d: number of selected log files */
					_n(
						'You are about to export %d selected log file.',
						'You are about to export %d selected log files.',
						bulkActionCount,
						'sublium-subscriptions-for-woocommerce'
					),
					bulkActionCount
				),
				isDelete: false,
			},
			...actionList(
				__('Log File', 'sublium-subscriptions-for-woocommerce'),
				__('Log Files', 'sublium-subscriptions-for-woocommerce'),
				false,
				false,
				bulkActionCount
			),
		];

		return (
			<FloatingActionsBar
				key={'logs-bulk-action'}
				actions={actions}
				onAction={() => {}}
				inLine={true}
				reset={reset}
				{...floatingBarProps}
			/>
		);
	};

	if (isFirstLoading) {
		return [
			<div
				className="table-action-loading fk-w-full"
				key="table-action-placeholder"
			>
				<div className="fk-flex fk-space-between">
					<Placeholder h={36} w={200} br={8} />
					<Placeholder h={36} w={200} br={8} />
				</div>
			</div>,
		];
	}

	return [
		bulkActionCount > 0 ? (
			renderBulkAction()
		) : (
			<div key="table-actions" className="fk-flex fk-space-between fk-w-full">
				<Search
					key="logs-search"
					isLoading={isLoading}
					setSearchData={(val) => {
						fetchData({ search: val, offset: 0 });
						scrollToTop();
					}}
				/>
				<div className="fk-flex fk-g8">
					<Button
						type="light"
						size="sm"
						onClick={handleExportAll}
						disabled={total === 0}
					>
						<SVGIcon icon="export" size="16" />
						{__('Export All', 'sublium-subscriptions-for-woocommerce')}
					</Button>
					<Button
						type="light"
						size="sm"
						onClick={handleDeleteAll}
						disabled={total === 0}
					>
						<SVGIcon icon="trash" size="16" />
						{__('Delete All Logs', 'sublium-subscriptions-for-woocommerce')}
					</Button>
				</div>
			</div>
		),
	];
};

