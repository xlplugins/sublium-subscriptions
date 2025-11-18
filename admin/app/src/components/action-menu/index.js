/**
 * External dependencies
 */
import classNames from 'classnames';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import EllipsisMenu from '../ellipsis-menu';
import MenuItem from '../ellipsis-menu/menu-item';
import SVGIcon from '../svg-icon';
import './style.scss';

const ActionMenu = ({
	items = [],
	label = __('Actions', 'sublium-subscriptions-for-woocommerce'),
	className,
}) => {
	return (
		<EllipsisMenu
			wrapperClasses={classNames('fk-action-menu', className)}
			popoverProps={{ align: 'end' }}
			buttonLabel={(isOpen) => (
				<>
					<span>{label}</span>
					<SVGIcon
						icon={isOpen ? 'angle-up' : 'angle-down'}
						size={12}
					/>
				</>
			)}
			dropdownClasses="fk-action-menu__dropdown"
			renderContent={({ onToggle }) => (
				<>
					{items.map((item, i) => (
						<MenuItem
							key={`action-menu-item-${i}`}
							isClickable
							onInvoke={() => {
								onToggle();
								item.onClick();
							}}
							className={item.className}
						>
							{item.label}
						</MenuItem>
					))}
				</>
			)}
		/>
	);
};

export default ActionMenu;
