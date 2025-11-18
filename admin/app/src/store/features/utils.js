import { createApiReducer } from '../redux/reducerFactory';
import GetDispatchers from '../redux/dispatchers';
import GetSelectors from '../redux/selectors';
import { apiService } from 'SUBLIUM/api/apiServices';

const feature = 'utils';

const utilsReducer = createApiReducer(feature, ['categories', 'countries'], {
	plugin_status: {},
	storeHasProducts: true,
	storeHasVirtualProducts: true,
	storeHasPhysicalProducts: true,
	fetchedProductStatus: {
		1: false,
		2: false,
		3: false,
	},
	fetchingProductStatus: false,
});

export default utilsReducer;

export const utilsSelectors = () => {
	const { getStateProp } = GetSelectors(feature);
	return {
		categories: getStateProp(`categories`) || {},
		countries: getStateProp(`countries`) || {},
		getPluginStatus: (name) => getStateProp(`plugin_status.${name}`),
		storeHasProducts: (planType) => {
			const type = parseInt(planType);
			if (type === 1) {
				return getStateProp(`storeHasVirtualProducts`);
			} else if (type === 2) {
				return getStateProp(`storeHasPhysicalProducts`);
			} else {
				return getStateProp(`storeHasProducts`);
			}
		},
		isProductStatusFetching: getStateProp(`fetchingProductStatus`),
		isProductStatusFetched: (planType) => {
			if (planType) {
				return getStateProp(`fetchedProductStatus.${planType}`);
			}
			// Check if all are fetched
			return (
				getStateProp(`fetchedProductStatus.1`) &&
				getStateProp(`fetchedProductStatus.2`) &&
				getStateProp(`fetchedProductStatus.3`)
			);
		},
	};
};

export const utilsDispatchers = () => {
	const { fetchApi, setStateProp, state } = GetDispatchers(feature);

	const fetchCategories =
		() =>
		(...args) => {
			const data = apiService(`/v1/fk-wc/categories`, ...args);
			return data;
		};

	const fetchCountries =
		() =>
		(...args) => {
			const data = apiService(`/v1/fk-wc/country`, ...args);
			return data;
		};

	const fetchProductStatus = async (planType) => {
		try {
			const fetchedProductStatus = state.fetchedProductStatus;

			// Check if already fetched for specific planType
			if (planType) {
				if (fetchedProductStatus[planType]) {
					return;
				}

				setStateProp(`fetchingProductStatus`, true);
				const data = await apiService(
					`/v1/fk-wc/products`,
					'GET',
					null,
					{
						limit: 1,
						plan_type: planType,
					}
				);
				if (planType === 1) {
					setStateProp(`storeHasVirtualProducts`, data.total > 0);
				} else if (planType === 2) {
					setStateProp(`storeHasPhysicalProducts`, data.total > 0);
				} else {
					setStateProp(`storeHasProducts`, data.total > 0);
				}
				setStateProp(`fetchedProductStatus.${planType}`, true);
				setStateProp(`fetchingProductStatus`, false);
				return data;
			}

			// Check if all types have been fetched
			if (
				fetchedProductStatus[1] &&
				fetchedProductStatus[2] &&
				fetchedProductStatus[3]
			) {
				return;
			}

			setStateProp(`fetchingProductStatus`, true);

			// Fetch only the statuses that haven't been fetched yet
			const promises = [];
			const promiseMap = {};

			if (!fetchedProductStatus[3]) {
				promiseMap.storeHasProducts = promises.length;
				promises.push(
					apiService(`/v1/fk-wc/products`, 'GET', null, {
						limit: 1,
					})
				);
			}

			if (!fetchedProductStatus[1]) {
				promiseMap.storeHasVirtualProducts = promises.length;
				promises.push(
					apiService(`/v1/fk-wc/products`, 'GET', null, {
						limit: 1,
						plan_type: 1,
					})
				);
			}

			if (!fetchedProductStatus[2]) {
				promiseMap.storeHasPhysicalProducts = promises.length;
				promises.push(
					apiService(`/v1/fk-wc/products`, 'GET', null, {
						limit: 1,
						plan_type: 2,
					})
				);
			}

			const results = await Promise.all(promises);

			if (promiseMap.storeHasProducts !== undefined) {
				setStateProp(
					`storeHasProducts`,
					results[promiseMap.storeHasProducts].total > 0
				);
				setStateProp(`fetchedProductStatus.3`, true);
			}

			if (promiseMap.storeHasVirtualProducts !== undefined) {
				setStateProp(
					`storeHasVirtualProducts`,
					results[promiseMap.storeHasVirtualProducts].total > 0
				);
				setStateProp(`fetchedProductStatus.1`, true);
			}

			if (promiseMap.storeHasPhysicalProducts !== undefined) {
				setStateProp(
					`storeHasPhysicalProducts`,
					results[promiseMap.storeHasPhysicalProducts].total > 0
				);
				setStateProp(`fetchedProductStatus.2`, true);
			}

			setStateProp(`fetchingProductStatus`, false);
		} catch (e) {
			console.log(e);
		}
	};

	return {
		fetchCategories: () =>
			fetchApi({
				key: 'categories',
				apiFunc: fetchCategories(),
				args: ['GET', null],
			}),
		setPluginStatus: (name, value) =>
			setStateProp(`plugin_status.${name}`, value),
		fetchCountries: () =>
			fetchApi({
				key: 'countries',
				apiFunc: fetchCountries(),
				args: ['GET', null],
			}),
		fetchProductStatus,
		setProductStatus: (planType, status) => {
			if (parseInt(planType) === 1) {
				setStateProp(`storeHasVirtualProducts`, status);
			} else if (parseInt(planType) === 2) {
				setStateProp(`storeHasPhysicalProducts`, status);
			} else {
				setStateProp(`storeHasProducts`, status);
			}
		},
	};
};
