/**
 * Internal dependencies
 */
import { errorStateData } from './utils';
import './style.scss';
import TechError from './tech-error';

const Error = ( { type = 'noIntenet', errorMessage = 'Custom error' } ) => {
	const {
		icon,
		heading,
		desc = '',
		headingClass = '',
	} = errorStateData[ type ];
	return (
		<div className="fk-display-flex-column set-center">
			<div className="fk-error-container">
				<span>{ icon }</span>
				<div className={ `fk-heading ${ headingClass }` }>
					{ heading }
				</div>
				{ desc ? <div className={ 'fk-desc' }>{ desc }</div> : null }
				{ type === 'techError' ? (
					<TechError errorMessage={ errorMessage } />
				) : null }
			</div>
		</div>
	);
};

export default Error;
