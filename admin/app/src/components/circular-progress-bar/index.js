/**
 * External dependencies
 */
import classNames from 'classnames';

/**
 * Internal dependencies
 */
import './style.scss';
import SVGIcon from '../svg-icon';

const FkCircularProgressBar = ({
	value = 0,
	content = '',
	isLoading,
	error,
	progressColor = '#0073aa',
}) => {
	return (
		<div className="fk-circular-progress-bar">
			<div
				className={classNames('fk-circular-progress-bar__circle', {
					'is-loading': isLoading,
					'is-complete': !isLoading && !error,
					'is-danger': error,
				})}
				role="progressbar"
				aria-valuenow={value}
				aria-valuemin="0"
				aria-valuemax="100"
				style={{
					'--value': value,
					'--pg-bar-color': error ? '#E15334' : progressColor,
				}}
			></div>
			<div className="fk-circular-progress-bar__content">
				{error ? (
					<SVGIcon icon="cross" size="72" color="#ffffff" />
				) : null}
				{!isLoading && !error ? (
					<SVGIcon icon="tick" size="72" color="#ffffff" />
				) : null}
				{isLoading && !error ? content : null}
			</div>
		</div>
	);
};

export default FkCircularProgressBar;
