/**
 * External dependencies
 */
import classNames from 'classnames';
import { noop } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import Button from '../button';
import SVGIcon from '../svg-icon';
import RadioControl from '../radio';
import Dropdown from '../dropdown';
import { useSnackbar } from 'SUBLIUM/components';

const orders = [
	{ key: 'asc', label: __('Ascending', 'sublium-subscriptions-for-woocommerce') },
	{ key: 'desc', label: __('Descending', 'sublium-subscriptions-for-woocommerce') },
];

const TableSorting = ({
	heading = __('Sorting', 'sublium-subscriptions-for-woocommerce'),
	orderHeading = __('Order ', 'sublium-subscriptions-for-woocommerce'),
	items = [],
	className,
	value,
	onUpdate = noop,
}) => {
	const [currentValue, setCurrentValue] = useState(value);
	const { showSnackbar } = useSnackbar();
	const updateCurrentValue = (key, value) => {
		setCurrentValue((prev) => ({ ...prev, [key]: value }));
	};
	return (
		<Dropdown
			className={classNames(`fk-table-sorting`, className)}
			popoverProps={{ align: 'end' }}
			reposition={false}
			position={['bottom', 'center']}
			renderToggle={({ onToggle, isOpen }) => {
				return (
					<span
						className="fk-button fk-light-button fk-sm-btn"
						onClick={onToggle}
					>
						<SVGIcon icon="sort" size="16" />
					</span>
				);
			}}
			renderContent={({ onToggle }) => (
				<div>
					<div className="fk-heading-3 fk-mb-16"> {heading}</div>
					<div className="fk-heading-4"> {orderHeading}</div>
					<div className="fk-flex fk-g8 fk-mt-2">
						{orders.map(({ key, label }) => (
							<Button
								key={`sorting-order-${key}`}
								onClick={() => updateCurrentValue('order', key)}
								type={
									currentValue.order === key
										? 'secondary'
										: 'light'
								}
								size="sm"
							>
								{label}
							</Button>
						))}
					</div>
					<RadioControl
						className="fk-mt-16"
						value={currentValue.orderby}
						options={items}
						onChange={(val) => {
							updateCurrentValue('orderby', val);
						}}
					/>
					<Button
						type="primary"
						className="fk-w-full fk-mt-16"
						onClick={() => {
							onUpdate(currentValue);
							showSnackbar(__('Sorting Updated', 'sublium-subscriptions-for-woocommerce'));
							onToggle();
						}}
					>
						{__('Update', 'sublium-subscriptions-for-woocommerce')}
					</Button>
				</div>
			)}
		/>
	);
};

export default TableSorting;
