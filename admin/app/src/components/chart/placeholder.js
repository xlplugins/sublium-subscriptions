/**
 * Internal dependencies
 */
import LoadingRing from '../loader';

const ChartPlaceholder = ( { height = 0 } ) => {
	return (
		<div
			aria-hidden="true"
			className="fk-chart-placeholder"
			style={ { height } }
		>
			<LoadingRing size={ 'xl' } />
		</div>
	);
};

export default ChartPlaceholder;
