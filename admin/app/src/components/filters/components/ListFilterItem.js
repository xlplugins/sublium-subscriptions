/**
 * Internal dependencies
 */
import SVGIcon from '../../svg-icon';
import { addCircle, checkmarkCircleFilled } from '../utils';
import { TEXT_COLOR_2, BLUE_BASE } from '../../utils/colors';
import { ProTag } from '../../tag';

/**
 * ListFilterItem Component
 *
 * Displays an individual filter option in the list filter dropdown
 *
 * @param {Object} props Component props
 * @return {JSX.Element} List filter item element
 */
const ListFilterItem = ({
	title,
	isSelected,
	onClick,
	is_pro,
	isProOnly,
	isPro,
}) => {
	return (
		<div
			className={`fk-filter-list-item`}
			onClick={(e) => {
				if (isPro || (is_pro && isProOnly)) {
					return;
				}
				onClick(e);
			}}
			data-value="updateBtn"
		>
			{isPro ? (
				<SVGIcon icon="lock" size="16" color={TEXT_COLOR_2} />
			) : is_pro && isProOnly ? (
				<ProTag />
			) : isSelected ? (
				checkmarkCircleFilled(isSelected ? BLUE_BASE : TEXT_COLOR_2)
			) : (
				addCircle
			)}
			<span data-value="updateBtn">{title}</span>
		</div>
	);
};

export default ListFilterItem;

