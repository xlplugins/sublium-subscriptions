/**
 * Wordpress dependencies
 */
import { useContext } from '@wordpress/element';

/**
 * Internal dependencies
 */
import FilterContext from '../context/FilterContext';

/**
 * Hook to access filter actions from context
 *
 * @return {Object} Filter actions including setFilter, updateTempRule, remove
 */
const useFilterActions = () => {
	const context = useContext(FilterContext);

	if (context === undefined) {
		throw new Error(
			'useFilterActions must be used within a FilterProvider'
		);
	}

	return {
		setFilter: context.setFilter,
		updateTempRule: context.updateTempRule,
		remove: context.remove,
	};
};

export default useFilterActions;

