import './style.scss';
import SVGIcon from '../svg-icon';

const Banner = (props) => {
	const {
		type = '', //default or expired
		icon = '',
		text = '',
		action = '',
		className = '',
		heading = '',
		isdismissable = false,
		handleClick = () => {},
	} = props;

	return (
		<div className={`fk-banner ${type} ${className}`}>
			{icon ? icon : <SVGIcon icon={'alert'} width={14} height={14} />}
			<div className="fk-display-flex-column">
				<div className="fk-banner-heading">{heading}</div>
				<div className="fk-banner-text">{text}</div>
			</div>
			{action}
			{isdismissable && (
				<a className="fk-banner-dissmissable" onClick={handleClick}>
					<SVGIcon icon={'dismiss'} />
				</a>
			)}
		</div>
	);
};

export default Banner;
