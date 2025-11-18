const Dot = ({ size = 8, color = '#dedfea' }) => {
	return (
		<div
			className="fk-dot"
			style={{
				height: parseInt(size),
				width: parseInt(size),
				borderRadius: '50%',
				background: color,
			}}
		/>
	);
};

export default Dot;
