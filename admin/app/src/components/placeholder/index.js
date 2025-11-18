import classNames from 'classnames';
import './style.scss';

const Placeholder = ({
	className,
	h: height = 10,
	w: width = 10,
	mt: marginTop,
	mr: marginRight,
	mb: marginBottom,
	ml: marginLeft,
	br: borderRadius = 4,
	m: margin,
	isInline,
}) => {
	return (
		<div
			style={{
				height,
				width,
				margin,
				marginTop,
				marginRight,
				marginBottom,
				marginLeft,
				borderRadius,
			}}
			className={classNames('fk-placeholder-item', className, {
				'is-inline': isInline,
			})}
		></div>
	);
};

export default Placeholder;
