/**
 * External dependencies
 */
import { range } from 'lodash';
import classNames from 'classnames';

/**
 * Internal dependencies
 */
import Table from './table';

const TablePlaceholder = ( props ) => {
	const { numberOfRows = 5, headers, className } = props;
	const rows = range( numberOfRows ).map( () =>
		headers.map( () => ( {
			display: <span className="is-placeholder" />,
		} ) )
	);

	return (
		<Table
			ariaHidden={ true }
			classNames={ classNames( 'is-loading', className ) }
			rows={ rows }
			isPlaceholder={ true }
			{ ...props }
		/>
	);
};

export default TablePlaceholder;
