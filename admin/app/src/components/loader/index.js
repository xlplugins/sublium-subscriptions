import './style.scss';

const FkLoader = (props) => {
	const { size = '', color = '#0073aa', className } = props;

	return (
		<div
			className={`fk-loading-ring fk-${size}-loader ${className}`}
			style={{ borderColor: color }}
		></div>
	);
};

export default FkLoader;
