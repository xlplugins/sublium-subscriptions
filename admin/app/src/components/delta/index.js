import SVGIcon from '../svg-icon';
import classNames from 'classnames';
import './style.scss';

const FkDelta = (props) => {
	const { value = -1, className = '', isReverse = false } = props;

	return (
		<div
			className={classNames('fk-delta', className, {
				'is-reverse': isReverse,
				'is-success': 0 < Number(value),
				'is-danger': 0 > Number(value),
			})}
		>
			<SVGIcon icon={'growth'} height="16" width="16" />
			{value}%
		</div>
	);
};

export default FkDelta;
