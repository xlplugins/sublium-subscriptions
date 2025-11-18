import './style.scss'

const FkStatus = (props) =>{
	const {
	status = '',
	isdanger = false,
	text = '',
	}
	= props;
	
	const getColor = {
		success: '#09B29C',
		pause:'#B68F40',
		failed: '#E15334',
	}

	let textColor = getColor.hasOwnProperty( status ) ? getColor[ status ] : '';

	const getSVG = {
		default: <svg width="8" height="8" viewBox="0 0 8 8" fill="none" xmlns="http://www.w3.org/2000/svg">
					<circle cx="4" cy="4" r="4" fill={textColor}/>
					<circle cx="4" cy="4" r="4" fill={textColor}/>
					<circle cx="4" cy="4" r="4" fill={textColor}/>
				</svg>,
		alert: <svg width="12" height="10" viewBox="0 0 12 10" fill="none" xmlns="http://www.w3.org/2000/svg">
					<path d="M10.9006 8.32609L6.66798 0.891304C6.52729 0.643508 6.28436 0.5 6.00306 0.5C5.72176 0.5 5.47874 0.643508 5.33813 0.891304L1.10552 8.32609C0.964827 8.57388 0.964827 8.8609 1.10552 9.1087C1.24621 9.35649 1.48915 9.5 1.77044 9.5H10.223C10.5043 9.5 10.7473 9.35649 10.8879 9.1087C11.0286 8.8609 11.0413 8.57388 10.9006 8.32609H10.9006ZM10.4658 8.8478C10.4402 8.88693 10.3764 8.9782 10.2484 8.9782L1.7832 8.97829C1.65536 8.97829 1.57863 8.88701 1.56578 8.84788C1.54018 8.80875 1.50182 8.70438 1.56578 8.58698L5.7984 1.1522C5.86237 1.03481 5.97745 1.0218 6.01582 1.0218C6.05418 1.0218 6.16927 1.03481 6.23324 1.1522L10.4658 8.58698C10.5298 8.70438 10.4915 8.80867 10.4658 8.84779V8.8478Z" fill="#E15334" stroke="#E15334" stroke-width="0.3"/>
					<path d="M6.01555 4.26074C5.87485 4.26074 5.75977 4.37813 5.75977 4.52164V7.52172C5.75977 7.66522 5.87485 7.78262 6.01555 7.78262C6.15624 7.78262 6.27133 7.66522 6.27133 7.52172V4.52164C6.27133 4.37813 6.15624 4.26074 6.01555 4.26074Z" fill="#E15334" stroke="#E15334" stroke-width="0.3"/>
					<path d="M6.27182 3.4781C6.27182 3.62221 6.15724 3.73899 6.01603 3.73899C5.87483 3.73899 5.76025 3.62221 5.76025 3.4781C5.76025 3.33406 5.87483 3.21729 6.01603 3.21729C6.15724 3.21729 6.27182 3.33407 6.27182 3.4781Z" fill="#E15334" stroke="#E15334" stroke-width="0.5"/>
				</svg>
	}

	return(
		<div className={`fk-status-tag ${status}`} style={{color:textColor}}>
			{isdanger ? getSVG.alert : getSVG.default}
			{text}
		</div>
	)
}

export default FkStatus;