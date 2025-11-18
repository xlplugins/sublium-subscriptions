/**
 * External dependencies
 */
import { isEqual } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useRef, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { apiService } from 'SUBLIUM/api/apiServices';
import isEmpty from 'lodash/isEmpty';
import { utilsDispatchers } from 'SUBLIUM/store/features/utils';

const usePaginatedProducts = (
	limit = 12,
	ids = [],
	exclude_ids = [],
	isEditable,
	planType
) => {
	const [products, setProducts] = useState([]);
	const [isLoading, setLoading] = useState(false);
	const [firstLoad, setFirstLoad] = useState(true);
	const [error, setError] = useState(null);
	const [pageNo, setPageNo] = useState(1);
	const [totalCount, setTotalCount] = useState(0);
	const abortControllerRef = useRef(null);
	const { setProductStatus } = utilsDispatchers(  )

	// Cache to store individual products by their ID
	const productsCache = useRef(new Map());
	// Store previous ids and exclude_ids for comparison
	const previousState = useRef({ ids: [], exclude_ids: [] });

	const totalPages = Math.ceil(totalCount / limit);

	// Function to update products based on current ids and exclude_ids using cache
	const updateProductsFromCache = () => {
		const cachedProducts = [];
		let allProductsCached = true;
		const excludeSet = new Set(exclude_ids);

		// If we have specific ids to include
		if (ids.length > 0) {
			for (const id of ids) {
				// Skip if id is in exclude list
				if (excludeSet.has(id)) continue;

				const cachedProduct = productsCache.current.get(id);
				if (cachedProduct) {
					cachedProducts.push(cachedProduct);
				} else {
					allProductsCached = false;
					break;
				}
			}
		} else {
			// If we only have exclude_ids, we can't use cache as we don't know all possible products
			allProductsCached = false;
		}

		return { cachedProducts, allProductsCached };
	};

	const loadProducts = async () => {
		if (isEditable && isEmpty(ids)) {
			setProducts([]);
			setTotalCount(0);
			return;
		}
		const { cachedProducts, allProductsCached } = updateProductsFromCache();

		// Only use cache if we have all products and we're using include_ids
		if (allProductsCached && cachedProducts.length > 0 && ids.length > 0) {
			const offset = (pageNo - 1) * limit;
			const paginatedProducts = cachedProducts.slice(
				offset,
				offset + limit
			);
			setProducts(paginatedProducts);
			setTotalCount(cachedProducts.length);
			return;
		}

		setLoading(true);

		try {
			// Abort previous request if it exists
			if (abortControllerRef.current) {
				abortControllerRef.current.abort();
			}

			// Create a new AbortController
			const controller = new AbortController();
			abortControllerRef.current = controller;
			const { items: newProducts, total } = await apiService(
				'/v1/fk-wc/products',
				'GET',
				null,
				{
					limit,
					page: pageNo,
					ids: ids.length > 0 ? ids.join(',') : undefined,
					exclude_ids:
						exclude_ids.length > 0
							? exclude_ids.join(',')
							: undefined,
					plan_type: isEditable ? undefined : planType,
				},
				null,
				controller.signal
			);

			if(!isEditable){
				setProductStatus(planType, total > 0)
			}

			// Cache individual products
			newProducts.forEach((product) => {
				productsCache.current.set(product.id, product);
			});

			setProducts(newProducts);
			setTotalCount(total);
			previousState.current = {
				ids: [...ids],
				exclude_ids: [...exclude_ids],
			};
		} catch (err) {
			setError(err);
		} finally {
			if (firstLoad) {
				setFirstLoad(false);
			}
			setLoading(false);
		}
	};

	// Clean up removed ids from cache
	const cleanupRemovedIds = () => {
		const currentIdsSet = new Set(ids);
		const excludeSet = new Set(exclude_ids);

		for (const [id] of productsCache.current) {
			// Remove from cache if:
			// 1. It's not in the include list (when we have an include list)
			// 2. It's in the exclude list
			if (
				(ids.length > 0 && !currentIdsSet.has(id)) ||
				excludeSet.has(id)
			) {
				productsCache.current.delete(id);
			}
		}
	};

	// Check if we need to reset pagination
	const shouldResetPagination = () => {
		const idsChanged = !isEqual(previousState.current.ids, ids);
		const excludeIdsChanged = !isEqual(
			previousState.current.exclude_ids,
			exclude_ids
		);

		if (!idsChanged && !excludeIdsChanged) return false;

		// If we're using specific ids, check for significant changes
		if (ids.length > 0) {
			const { cachedProducts, allProductsCached } =
				updateProductsFromCache();
			const currentTotal = allProductsCached
				? cachedProducts.length
				: totalCount;
			const newTotal = ids.filter(
				(id) => !exclude_ids.includes(id)
			).length;
			return Math.abs(currentTotal - newTotal) > limit;
		}

		// If we're only using exclude_ids, reset on any change to exclude_ids
		return excludeIdsChanged;
	};

	useEffect(() => {
		if (shouldResetPagination()) {
			setPageNo(1);
		}
		cleanupRemovedIds();
	}, [ids, exclude_ids]);

	useEffect(() => {
		loadProducts();
	}, [pageNo, ids.length, exclude_ids.length, isEditable]);

	useEffect(() => {
		if (products.length === 0 && pageNo > 1) {
			setPageNo(pageNo - 1);
		}
	}, [products]);

	const nextPage = () => {
		if (pageNo < totalPages) setPageNo((prevPage) => prevPage + 1);
	};

	const prevPage = () => {
		if (pageNo > 1) setPageNo((prevPage) => prevPage - 1);
	};

	return {
		products,
		isLoading,
		error,
		nextPage,
		prevPage,
		isFirstPage: pageNo === 1,
		isLastPage: pageNo === totalPages || totalCount === 0,
		pageNo,
		totalPages,
		totalCount,
		firstLoad,
	};
};

export default usePaginatedProducts;
