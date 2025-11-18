/**
 * External dependencies
 */
import classNames from 'classnames';

/**
 * Wordpress dependencies
 */

/**
 * Internal dependencies
 */
import './style.scss';
import SVGIcon from '../svg-icon';
import Button from '../button';

const FkToggler = (props) => {
	const {
		items = [],
		selected = '',
		isCustom = false,
		iconSize = 20,
		onChange,
		minWidth,
		type,
	} = props;
	return (
		<div
			className={classNames('fk-toggler', {
				'is-custom': isCustom,
				[`fk-${type}-toggler`]: !!type,
			})}
		>
			{isCustom
				? items
				: items.map(({ key, label, icon }, index) => (
						<Button
							key={`toggler-${index}`}
							className={classNames(`fk-w-1/${items.length}`, {
								'is-selected': selected === key,
							})}
							onClick={() => onChange(key)}
							style={{
								minWidth,
							}}
						>
							{icon && <SVGIcon icon={icon} size={iconSize} />}
							{label}
						</Button>
					))}
		</div>
	);
};

export default FkToggler;
