import classNames from 'classnames';
import './style.scss';

const LiveStatus = ({ fill = '#09B29C' }) => {
	return (
		<span className="fk-relative">
			<span
				className={classNames('dot', {
					transition: fill === '#09B29C',
					'fk-mr-16': fill !== undefined,
				})}
				style={{ '--ripple-var': fill }}
			></span>
		</span>
	);
};

export default LiveStatus;
