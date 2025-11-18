/**
 * External dependencies
 */
import classnames from 'classnames';

/**
 * Import styles
 */
import './style.scss';
import Dropdown from '../dropdown';
import SVGIcon from '../svg-icon';
import Button from '../button';

const EllipsisMenu = ({
	label = '',
	renderContent,
	classes,
	buttonIcon,
	buttonLabel,
	dropdownClasses,
	menuPosition = ['bottom', 'top'],
	wrapperClasses,
	isButton = false,
	disabled,
	popoverProps = {},
	size = 20,
}) => {
	if (!renderContent) {
		return null;
	}

	const renderEllipsis = ({ onToggle, isOpen }) => {
		const className = classnames('fk-ellipsis-menu__toggle', classes, {
			'is-opened': isOpen,
		});

		if (isButton) {
			return (
				<span onClick={onToggle}>
					<Button
						className="fk-ellipsis"
						label={<SVGIcon icon="ellipsis" size="24" />}
						type="light"
					/>
				</span>
			);
		}

		return (
			<span onClick={onToggle} className={className}>
				{typeof buttonLabel === 'function'
					? buttonLabel(isOpen)
					: buttonLabel
						? buttonLabel
						: !buttonIcon && <SVGIcon icon={'ellipsis'} size={size} />}
			</span>
		);
	};

	const renderMenu = (renderContentArgs) => (
		<div className="fk-ellipsis-menu__content">
			{renderContent(renderContentArgs)}
		</div>
	);

	return (
		<div className={classnames('fk-ellipsis-menu', wrapperClasses)}>
			<Dropdown
				contentClassName={classnames(
					'fk-ellipsis-menu__popover',
					dropdownClasses
				)}
				popoverProps={popoverProps}
				position={menuPosition}
				renderToggle={renderEllipsis}
				renderContent={renderMenu}
			/>
		</div>
	);
};

export default EllipsisMenu;
