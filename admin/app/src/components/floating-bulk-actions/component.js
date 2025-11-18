/* eslint-disable jsx-a11y/click-events-have-key-events */
/* eslint-disable jsx-a11y/no-static-element-interactions */
/* eslint-disable @wordpress/i18n-translator-comments */
/**
 * External dependencies
 */
import { size } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __, sprintf } from '@wordpress/i18n';
import { useEffect, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import SVGIcon from '../svg-icon';
import { ConfirmationDispatchers } from 'SUBLIUM/store/features/confirmation';
import Button from '../button';
import ConfirmationModal from '../confirmation-modal';

const FloatingActionsBar = ({
	selected = {},
	items = {},
	actions = [],
	onAction,
	reset,
	onConfirm = () => {},
}) => {
	const [taskCount, setTaskCount] = useState(0);
	const { setConfirmationData } = ConfirmationDispatchers();
	const selectedItemsCount = Object.keys(selected).reduce(
		(carry, itemKey) => (!!selected[itemKey] ? carry + 1 : carry),
		0
	);
	const [isOpen, setOpen] = useState(selectedItemsCount > 0);

	useEffect(() => {
		setOpen(selectedItemsCount > 0);
	}, [selectedItemsCount]);

	const selectedItems = Object.keys(items)
		.filter((itemKey) => selected[itemKey])
		.map((itemKey) => items[itemKey]);

	const getContent = () => {
		return (
			<div className={'fk-inline-action-wrap'}>
				<div className={'fk-inline-action-text'}>
					<span>
						{sprintf(
							__('%d items ', 'sublium-subscriptions-for-woocommerce'),
							selectedItemsCount
						)}
					</span>
					{__('selected in the list', 'sublium-subscriptions-for-woocommerce')}
				</div>
				<div
					className={'fk-inline-action-clear'}
					onClick={() => {
						reset();
						setOpen(false);
					}}
				>
					<SVGIcon icon={'cross'} size={12} color={'#0073AA'} />
					<span className={'fk-clear-text'}>
						{__('Clear All', 'sublium-subscriptions-for-woocommerce')}
					</span>
					<span className={'fk-inline-hr'} />
				</div>
				<div className={'fk-inline-action-options'}>
					{actions?.map((action = {}, index) => (
						<Button
							key={index}
							size="sm"
							type="light"
							className="fk-btn-small is-light"
							title={!!action.hint ? action.hint : ''}
							onClick={() => {
								if (action.id !== 'restore') {
									setTaskCount(size(selectedItems));
								}
								setConfirmationData({
									...action,
									ID: selectedItems.map((c) => c.id),
									actionId: action.id,
									key: `bulk_${action.id}`,
								});
								if (!!onAction) {
									onAction(
										action.id,
										selectedItems.map((c) => c.id)
									);
								}
							}}
							label={
								<>
									<SVGIcon
										icon={action.icon}
										size={16}
										color={'#353030'}
									/>
									<span>
										{!!action.hint ? action.hint : ''}
									</span>
								</>
							}
						></Button>
					))}
				</div>
			</div>
		);
	};

	return (
		<>
			{isOpen && getContent()}
			{taskCount ? (
				<ConfirmationModal
					onConfirm={(value, actionId) => onConfirm(value, actionId)}
					onclose={() => setTaskCount(0)}
				/>
			) : null}
		</>
	);
};

export default FloatingActionsBar;
