/**
 * External dependencies
 */
import {
	cloneDeep,
	find,
	flatMap,
	includes,
	isEmpty,
	map,
	omit,
	size,
	filter,
} from 'lodash';

/**
 * Wordpress dependencies
 */
import { createContext, useEffect, useState } from '@wordpress/element';

/**
 * Create Filter Context
 */
const FilterContext = createContext(undefined);

/**
 * Filter Provider Component
 *
 * Manages all filter state and provides actions to child components
 */
export const FilterProvider = ({
	children,
	filterList,
	filterData,
	setFilterData,
	isProOnly,
	isPro,
	propsToPass,
}) => {
	const [tempSticky, setTempSticky] = useState([]);
	const [tempFilters, setTempFilters] = useState([]);

	// Initialize temp filters based on filterList and filterData
	useEffect(() => {
		if (!isEmpty(filterList)) {
			const rules = [];
			filterList.forEach((fl) => {
				rules.push(...fl?.rules);
			});
			setTempFilters(
				rules.map((rule) => {
					let operatorRule = '';
					if (
						rule.hasOwnProperty('operators') &&
						(rule?.required?.includes('data') ||
							rule?.required?.includes('rule'))
					) {
						operatorRule = Object.keys(rule?.operators)[0];
					}
					const current = filterData.find(
						(f) => f.filter === rule.slug
					);
					if (current) {
						return current;
					}
					return {
						filter: rule.slug,
						rule: operatorRule,
						data: '',
					};
				})
			);
		}
	}, [filterList, filterData]);

	// Update tempSticky based on active filters
	useEffect(() => {
		if (!isEmpty(filterData)) {
			const selected = [];
			const listRules = filterList.find(
				(fl) => fl.type === 'list'
			)?.rules;
			filterData.forEach((fl) => {
				if (
					listRules &&
					listRules.findIndex((lr) => lr.slug === fl.filter) > -1 &&
					size(fl?.data)
				) {
					const rules = filterList.find(
						(fl) => fl.type === 'list'
					)?.rules;
					const data = rules.find((rule) => rule.slug === fl.filter);
					selected.push(data);
				}
			});
			setTempSticky(selected);
		}
	}, [filterData, filterList]);

	/**
	 * Update a specific filter
	 */
	const setFilter = (val, options, argFilter) => {
		// Find the current filter in filterData
		const current = find(filterData, { filter: val.filter });

		// Update the filter data
		const prev = isEmpty(filterData)
			? [val]
			: current
				? map(filterData, (f) =>
						f.filter === current.filter ? val : f
					)
				: [...filterData, val];

		// Update data with options if it matches the filter
		const updatedData = map(prev, (data) =>
			data.filter === argFilter ? { ...data, options } : data
		);

		// Prepare previous data by removing options and applying filters
		const updatedPrev = filter(
			map(prev, (item) => omit(item, ['options'])),
			(elem) => {
				const rules = flatMap(filterList, 'rules');
				const currentFilter = find(rules, { slug: elem.filter });
				return includes(currentFilter?.required, 'data')
					? !isEmpty(elem.data)
					: true;
			}
		);

		// Retrieve rules and find the current filter
		const rules = flatMap(filterList, 'rules');
		const currentFilter = find(rules, { slug: val.filter });

		// Update filterData
		setFilterData(
			includes(currentFilter?.required, 'data') && isEmpty(val?.data)
				? []
				: updatedPrev,
			updatedData
		);
	};

	/**
	 * Update temporary rule state
	 */
	const updateTempRule = (val) => {
		setTempFilters((prev) => {
			return prev.map((f) => {
				if (f.filter === val.filter) {
					return val;
				}
				return f;
			});
		});
	};

	/**
	 * Remove a filter
	 */
	const remove = (val) => {
		// Reset rule and data for the given filter value
		val.rule = '';
		val.data = '';
		updateTempRule(val);

		// Update temporary sticky state
		setTempSticky((prev) => prev.filter((fl) => fl.slug !== val.filter));

		// Helper function to determine if a filter should be kept
		const shouldKeepFilter = (filter) => {
			const rules = flatMap(filterList, 'rules');
			const currentFilter = find(rules, { slug: filter.filter });
			return (
				filter.filter !== val.filter &&
				(includes(currentFilter?.required, 'data')
					? !isEmpty(filter.data)
					: true)
			);
		};

		// Generate updated filter data
		const updatedPrev = filterData
			.map(({ options, ...rest }) => rest)
			.filter(shouldKeepFilter);
		const updatedData = filterData.filter(shouldKeepFilter);

		// Update the filter data state
		setFilterData(updatedPrev, updatedData);
	};

	const value = {
		// State
		filterList,
		filterData,
		tempFilters,
		tempSticky,
		isProOnly,
		isPro,
		propsToPass,
		// Actions
		setFilter,
		updateTempRule,
		remove,
	};

	return (
		<FilterContext.Provider value={value}>
			{children}
		</FilterContext.Provider>
	);
};

export default FilterContext;

