/**
 * Wordpress dependencies
 */
import { useEffect } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { utilsSelectors, utilsDispatchers } from 'SUBLIUM/store/features/utils';

/**
 * Custom hook to get product status with auto-fetching
 * 
 * @param {number|null} planType - Optional plan type (1: virtual, 2: physical, 3: all)
 * @param {boolean} skipFetch - Whether to skip auto-fetching
 * @returns {Object} { hasProducts, isLoading, isFetched }
 */
const useProductStatus = (planType = null, skipFetch = false) => {
	const { storeHasProducts, isProductStatusFetching, isProductStatusFetched } = utilsSelectors();
	const { fetchProductStatus } = utilsDispatchers();

	const isFetched = isProductStatusFetched(planType);
	const hasProducts = storeHasProducts(planType);
	const isLoading = isProductStatusFetching;

	useEffect(() => {
		// Skip fetch if explicitly disabled
		if (skipFetch) {
			return;
		}

		// Auto-fetch if not already fetched
		if (!isNaN(planType) && !isFetched && !isLoading) {
			fetchProductStatus(planType);
		}
	}, [planType, isFetched, isLoading, skipFetch]);

	return {
		hasProducts,
		isLoading,
		isFetched,
	};
};

export default useProductStatus;

