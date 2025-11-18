/* eslint-disable jsx-a11y/no-static-element-interactions */
/* eslint-disable jsx-a11y/click-events-have-key-events */
/**
 * External dependencies
 */
import { isArray, isEmpty } from 'lodash';

/**
 * Internal dependencies
 */
import SVGIcon from '../../svg-icon';

const FilterChecklist = ( props ) => {
	const { options, value, setData, multiple = false } = props;

	return (
		<div className="fk-filter-checklist">
			{ Object.keys( options ).map( ( key, i ) => (
				<div
					key={ `fk-filter-check-item-${ i } ` }
					className={ (
						( ( multiple &&
								isArray( value ) &&
								value.includes( key ) ) ||
							value === key ) ? 'checklist-active' : ''
					) }
					onClick={ () => {
						if ( multiple ) {
							if ( isEmpty( value ) ) {
								setData( [ key ] );
							} else if ( value.includes( key ) ) {
								setData( value.filter( ( v ) => v !== key ) );
							} else {
								setData( [ ...value, key ] );
							}
						} else {
							setData( key );
						}
					} }
				>
					<span>{ options[ key ] }</span>{ ' ' }
					{ ( ( multiple &&
						isArray( value ) &&
						value.includes( key ) ) ||
						value === key ) && (
						<SVGIcon icon="tick" height="16" width="16" />
					) }
				</div>
			) ) }
		</div>
	);
};

export default FilterChecklist;
