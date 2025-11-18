/**
 * External dependencies
 */
import { noop, isEmpty } from 'lodash';
import classNames from 'classnames';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useEffect, useRef, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import SortableContainer from '../sortable/sortableContainer';
import SortableElement from '../sortable/sortableElement';
import SortableHandle from '../sortable/sortableHandle';
import Button from '../button';
import ToggleControl from '../toggle';
import SVGIcon from '../svg-icon';
import { arrayMove } from 'SUBLIUM/utils';
import Dropdown from '../dropdown';
import { useSnackbar } from 'SUBLIUM/components';

const ColumnPreferences = ({
	heading = __('Table Columns', 'sublium-subscriptions-for-woocommerce'),
	items = [],
	value = [],
	className,
	onUpdate = noop,
}) => {
	const [currentValue, setCurretValue] = useState([...value]);
	const popoverRef = useRef(null);
	const { showSnackbar } = useSnackbar();

	useEffect(() => {
		if (isEmpty(value)) {
			setCurretValue(
				items.map((item) => ({
					key: item.key,
					status: item.hasOwnProperty('status') ? item.status : true,
				}))
			);
		}
	}, []);

	const updateStatus = (key, status) => {
		setCurretValue((prev) => {
			return prev.map((item) =>
				item.key === key ? { ...item, status } : item
			);
		});
	};

	const getSortedItems = () => {
		return items.sort((a, b) => {
			if (currentValue.length === 0) return 0;
			const indexA = currentValue.findIndex((item) => item.key === a.key);
			const indexB = currentValue.findIndex((item) => item.key === b.key);
			return indexA - indexB;
		});
	};

	return (
		<Dropdown
			className={classNames(`fk-table-column-preferences`, className)}
			popoverProps={{ align: 'end' }}
			reposition={true}
			position={['bottom', 'left']}
			renderToggle={({ onToggle }) => {
				return (
					<span
						className="fk-button fk-light-button fk-sm-btn"
						onClick={onToggle}
					>
						<SVGIcon icon="preference" size="16" />
					</span>
				);
			}}
			renderContent={({ onToggle }) => (
				<div ref={popoverRef}>
					<div className="fk-heading-3 fk-table-column-preferences__header">
						{heading}
					</div>
					<List
						items={getSortedItems()}
						onSortEnd={({ oldIndex, newIndex }) => {
							setCurretValue([
								...arrayMove(currentValue, oldIndex, newIndex),
							]);
						}}
						updateStatus={updateStatus}
						currentValue={currentValue}
						popoverRef={popoverRef}
					/>
					<div className="fk-table-column-preferences__footer">
						<Button
							type="primary"
							className="fk-w-full"
							onClick={() => {
								setCurretValue(currentValue);
								onUpdate(currentValue);
								showSnackbar(__('Columns Updated', 'sublium-subscriptions-for-woocommerce'));
								onToggle();
							}}
						>
							{__('Update', 'sublium-subscriptions-for-woocommerce')}
						</Button>
					</div>
				</div>
			)}
			ref={popoverRef}
		/>
	);
};

const List = SortableContainer(
	({ items, provided, updateStatus, popoverRef, currentValue }) => {
		return (
			<div
				className="fk-flex fk-column fk-align-start"
				ref={provided.innerRef}
				{...provided.droppableProps}
			>
				{items.map((item, index) => (
					<Item
						key={item.key}
						index={index}
						id={item.key}
						item={item}
						updateStatus={updateStatus}
						popoverRef={popoverRef}
						currentValue={currentValue}
					/>
				))}
			</div>
		);
	}
);

const Item = SortableElement(
	({
		provided,
		item,
		isDragging,
		updateStatus,
		popoverRef,
		currentValue,
	}) => {
		if (isDragging) {
			const offset =
				popoverRef.current
					?.querySelector('.components-dropdown__content')
					?.getBoundingClientRect().top ?? 0;
			provided.draggableProps.style.left = 'auto !important';
			provided.draggableProps.style.top = isDragging
				? provided.draggableProps.style.top - offset
				: 'auto !important';
		}
		return (
			<div
				className={classNames(
					'fk-flex fk-space-between fk-border-1 fk-br-12 fk-mb-12 fk-p-8 fk-bg-white',
					{
						'fk-w-full': !isDragging,
						'is-dragging': isDragging,
					}
				)}
				ref={provided.innerRef}
				{...provided.draggableProps}
			>
				<span className="fk-flex fk-g8 fk-text-2 fk-no-wrap">
					<DragHandle provided={provided} />
					<span>{item.label}</span>
				</span>
				<ToggleControl
					checked={
						isEmpty(currentValue)
							? true
							: currentValue.find((i) => i.key === item.key)
									?.status
					}
					onChange={(val) => updateStatus(item.key, val)}
				/>
			</div>
		);
	}
);

const DragHandle = SortableHandle(() => {
	return (
		<div style={{ cursor: 'move', height: 20 }}>
			<SVGIcon icon="menu" size="20" />
		</div>
	);
});

export default ColumnPreferences;
