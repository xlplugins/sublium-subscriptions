/**
 * Wordpress dependencies
 */
import { useContext } from '@wordpress/element';

/**
 * Internal dependencies
 */
import FilterContext from '../context/FilterContext';

/**
 * Hook to access filter state from context
 *
 * @return {Object} Filter state including filterData, tempFilters, tempSticky, etc.
 */
const useFilterState = () => {
	const context = useContext(FilterContext);

	if (context === undefined) {
		throw new Error(
			'useFilterState must be used within a FilterProvider'
		);
	}

	return {
		filterList: context.filterList,
		filterData: context.filterData,
		tempFilters: context.tempFilters,
		tempSticky: context.tempSticky,
		isProOnly: context.isProOnly,
		isPro: context.isPro,
		propsToPass: context.propsToPass,
	};
};

export default useFilterState;

