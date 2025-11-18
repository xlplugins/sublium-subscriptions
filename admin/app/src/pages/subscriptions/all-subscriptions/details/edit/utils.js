import { apiService } from 'SUBLIUM/api/apiServices';
import { has } from 'lodash';

export const couponsCompleter = () => {
	const getLabel = (res) => {
		const { code } = res;
		return code;
	};

	return {
		name: 'coupons',
		options: async (query) => {
			// const data = {
			// 	search: name,
			// 	limit: 5,
			// 	offset: 0,
			// };

			try {
				const result = await apiService(
					`/v1/fk-wc/coupons`,
					'GET',
					'',
					{
						...query,
					}
				);

				const finalRes = has(result, 'items')
					? result.items.map((res) => {
							return {
								...res,
								key: res.id,
								label: getLabel(res),
							};
						})
					: [];

				return finalRes;
			} catch (e) {
				return [
					{
						key: '',
						label: 'Unable to fetch coupons',
					},
				];
			}
		},
	};
};
