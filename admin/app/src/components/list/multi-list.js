/* eslint-disable jsx-a11y/no-static-element-interactions */
/* eslint-disable jsx-a11y/click-events-have-key-events */
/**
 * External dependencies
 */
import classNames from 'classnames';
import { isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import Item from './item';
import SVGIcon from '../svg-icon';

const MultiSelect = ( { options, select } ) => {
	const [ selectedParent, setSelectedParent ] = useState();

	const handleParentClick = ( parentId ) => {
		setSelectedParent( parentId );
	};

	const handleLeftIconClick = () => {
		setSelectedParent( null );
	};

	return options.map( ( parent ) => (
		<div
			key={ parent.key }
			className={ classNames( {
				'fk-select-control__option': isEmpty( selectedParent ),
			} ) }
		>
			{ isEmpty( selectedParent ) && selectedParent !== parent.key && (
				<div
					onClick={ () => handleParentClick( parent.key ) }
					className="fk-display-flex fk-flex-start fk-space-between"
				>
					{ parent.label }
					<SVGIcon icon="angle-right" size="14" color="#353030" />
				</div>
			) }
			{ selectedParent === parent.key && (
				<>
					<div
						onClick={ handleLeftIconClick }
						className="left-section"
					>
						<SVGIcon icon="angle-left" size="14" color="#353030" />
						{ parent.label }
					</div>
					<Item options={ parent.children } select={ select } />
				</>
			) }
		</div>
	) );
};

export default MultiSelect;
