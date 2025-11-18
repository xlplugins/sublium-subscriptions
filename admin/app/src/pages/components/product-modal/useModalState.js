import { useState } from '@wordpress/element';
import { isEmpty } from 'lodash';
import { apiService } from 'SUBLIUM/api/apiServices';

const useProductModalState = ({
	preselected,
	allowVariants = false,
	planType,
	excludeIds = [],
}) => {
	const [state, setState] = useState({
		products: { data: [], loading: false, error: null },
		selectedCategory: 'all',
		selectedProducts: preselected,
		searchText: '',
		isLoading: false,
	});

	const updateState = (key, value) => {
		setState((prev) => ({ ...prev, [key]: value }));
	};

	const fetchProducts = (s) => {
		updateState('products', { ...state.products, loading: true });
		apiService(`/v1/fk-wc/products`, 'GET', null, {
			search: s,
			...(state.selectedCategory !== 'all' && {
				category_ids: state.selectedCategory,
			}),
			...(allowVariants && {
				variant: true,
			}),
			plan_type: planType ? parseInt(planType) : undefined,
			...(!isEmpty(excludeIds) && {
				exclude_ids: excludeIds.join(','),
			}),
		})
			.then((res) => {
				updateState('products', {
					loading: false,
					data: res.items,
					error: null,
				});
			})
			.catch((e) => {
				updateState('products', {
					loading: false,
					data: [],
					error: e.message || e,
				});
			});
	};

	return {
		state,
		updateState,
		fetchProducts,
	};
};

export default useProductModalState;
