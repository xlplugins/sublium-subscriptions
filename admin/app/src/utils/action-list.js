/**
 * External dependencies
 */
import { isArray, size } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __, sprintf } from '@wordpress/i18n';

const getTaskCountDisplay = (taskCount) => {
	return isArray(taskCount)
		? size(taskCount) || ''
		: taskCount > 0
			? taskCount
			: '';
};

const getDisplayName = (taskCount, name, groupName) => {
	return isArray(taskCount) && size(taskCount) > 1
		? groupName
		: taskCount > 1
			? groupName
			: name;
};

const createAction = (
	id,
	icon,
	hint,
	description,
	titleName,
	titleGroupName
) => ({
	id,
	icon,
	hint,
	description,
	title: {
		name: titleName,
		groupName: titleGroupName,
	},
});

export const actionList = (
	name = 'Entity',
	groupName = 'Entities',
	hasRestore = false,
	hasExport = false,
	taskCount = 1
) => {
	const taskCountDisplay = getTaskCountDisplay(taskCount);
	const displayName = getDisplayName(taskCount, name, groupName);

	const exportAction = hasExport
		? createAction(
				'export',
				'export',
				__('Export', 'sublium-subscriptions-for-woocommerce'),
				sprintf(
					/* translators: %1$d: number of items, %2$s: display name */
					__(
						'You are about to export %1$s %2$s. This action cannot be undone. Cancel to stop, Export to proceed.',
						'sublium-subscriptions-for-woocommerce'
					),
					taskCountDisplay,
					displayName
				),
				sprintf(
					/* translators: %1$d: number of items, %2$s: display name */ __(
						'Export %s',
						'sublium-subscriptions-for-woocommerce'
					),
					name
				),
				sprintf(
					/* translators: %1$d: number of items, %2$s: display name */ __(
						'Export %s',
						'sublium-subscriptions-for-woocommerce'
					),
					groupName
				)
			)
		: null;

	const deleteAction = createAction(
		'delete',
		'trash',
		__('Delete', 'sublium-subscriptions-for-woocommerce'),
		sprintf(
			/* translators: %1$d: number of items, %2$s: display name */
			__(
				'You are about to delete %1$s %2$s. This action cannot be undone. Cancel to stop, Delete to proceed.',
				'sublium-subscriptions-for-woocommerce'
			),
			taskCountDisplay,
			displayName
		),
		sprintf(
			/* translators: %1$d: number of items, %2$s: display name */ __(
				'Delete %s',
				'sublium-subscriptions-for-woocommerce'
			),
			name
		),
		sprintf(
			/* translators: %1$d: number of items, %2$s: display name */ __(
				'Delete %s',
				'sublium-subscriptions-for-woocommerce'
			),
			groupName
		)
	);

	const restoreAction = hasRestore
		? createAction(
				'restore',
				'restore',
				__('Restore', 'sublium-subscriptions-for-woocommerce'),
				sprintf(
					/* translators: %1$d: number of items, %2$s: display name */
					__(
						'You are about to restore %1$s %2$s. This action cannot be undone. Cancel to stop, Restore to proceed.',
						'sublium-subscriptions-for-woocommerce'
					),
					taskCountDisplay,
					displayName
				),
				sprintf(
					/* translators: %1$d: number of items, %2$s: display name */ __(
						'Restore %s',
						'sublium-subscriptions-for-woocommerce'
					),
					name
				),
				sprintf(
					/* translators: %1$d: number of items, %2$s: display name */ __(
						'Restore %s',
						'sublium-subscriptions-for-woocommerce'
					),
					groupName
				)
			)
		: null;

	return _.compact([exportAction, deleteAction, restoreAction]);
};
