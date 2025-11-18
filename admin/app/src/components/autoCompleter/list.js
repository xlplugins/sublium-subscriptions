/**
 * External dependencies
 */
import { isEmpty, has } from 'lodash';

/**
 * Internal dependencies
 */
import { stringify } from 'qs';
import { apiService } from 'SUBLIUM/api/apiServices';

/**
 * Recursively normalize items to handle multi-level nesting
 */
const normalizeItem = (item) => {
	const normalized = {
		key: item.id || item.key,
		label: item.label || item.title,
		title: item.title,
	};

	// Recursively normalize children
	if (item.children && item.children.length > 0) {
		normalized.children = item.children.map(normalizeItem);
	}

	return normalized;
};

export default {
	name: 'list',
	options: (name, api) =>
		(async (name) => {
			try {
				const data = {
					...name,
					limit: 10,
					offset: 0,
				};

				const result = await apiService(
					api + stringify(data, { addQueryPrefix: true })
				);

				const finalRes = has(result, 'items')
					? result.items.map(normalizeItem)
					: [];

				return finalRes;
			} catch (e) {
				return [];
			}
		})(name),
};
