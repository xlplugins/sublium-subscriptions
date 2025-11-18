/**
 * External dependendecies
 */
import classNames from 'classnames';

/**
 * Internal dependencies
 */
import './style.scss';

const RangeBar = ({ backgroundColor, color, completed = 10, className }) => {
	return (
		<div
			className={classNames('fk-range-bar', className)}
			style={{
				'--fk-range-bar-color': color,
				'--fk-range-bar-background-color': backgroundColor,
				'--fk-range-bar-completed': completed + '%',
			}}
		></div>
	);
};

export default RangeBar;
