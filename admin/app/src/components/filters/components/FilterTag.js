/* eslint-disable jsx-a11y/no-static-element-interactions */
/* eslint-disable jsx-a11y/click-events-have-key-events */
/**
 * External dependencies
 */
import classNames from 'classnames';

/**
 * Internal dependencies
 */
import SVGIcon from '../../svg-icon';
import { NOTICE_YELLOW, TEXT_COLOR_2 } from '../../utils/colors';

/**
 * FilterTag Component
 *
 * Displays a filter tag with optional icon, active state, and clear button
 *
 * @param {Object} props Component props
 * @return {JSX.Element} Filter tag element
 */
const FilterTag = ({
	label,
	icon,
	isPrimary = false,
	onClick = () => {},
	onClear,
	isActive,
	rule,
	isProOnly,
	isPro,
	iconColor,
}) => {
	return (
		<div
			className={classNames('fk-filter__tag', {
				'is-primary': isPrimary,
				'is-active': isActive,
				'is-pro': isPro,
				'is-pro-only': rule?.is_pro && isProOnly,
			})}
			onClick={
				isPro || (isProOnly && rule?.is_pro)
					? () => {}
					: onClick
			}
		>
		{!isActive && (
			<SVGIcon
				icon={
					isPro
						? 'lock'
						: isProOnly && rule?.is_pro
							? 'king'
							: icon
				}
				height="16"
				width="16"
				color={
					iconColor
						? iconColor
						: isProOnly && rule?.is_pro
							? NOTICE_YELLOW
							: TEXT_COLOR_2
				}
			/>
		)}
			<span>{label}</span>
			{isActive && (
				<>
					<SVGIcon
						icon={'angle-down'}
						height="12"
						width="12"
						color="#212121"
					/>
					<span className="fk-filter__tag__remove" onClick={onClear}>
						<SVGIcon
							icon={'dismiss-circle'}
							height="16"
							width="16"
							color="#353030"
						/>
					</span>
				</>
			)}
		</div>
	);
};

export default FilterTag;

