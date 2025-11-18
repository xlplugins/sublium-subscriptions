/* eslint-disable no-nested-ternary */
/**
 * External dependencies
 */
import classNames from 'classnames';
import { size } from 'lodash';

/**
 * Internal dependencies
 */
import './style.scss';
import FilterPlaceholder from './placeholder';
import { FilterProvider } from './context/FilterContext';
import useFilterState from './hooks/useFilterState';
import StickyFilter from './components/StickyFilter';
import ListFilter from './components/ListFilter';

/**
 * FilterContent Component
 *
 * Internal component that consumes filter context
 */
const FilterContent = () => {
	const { filterList, tempSticky } = useFilterState();

	const sticky = filterList.find((fl) => fl.type === 'sticky');
	const list = filterList.find((fl) => fl.type === 'list');

	return (
		<>
			{sticky &&
				[...sticky?.rules, ...tempSticky].map((rule, i) => (
					<StickyFilter
						rule={rule}
						filter={sticky}
						key={`sticky-filter-wrap-${i}`}
					/>
				))}
			{list && <ListFilter rules={list.rules} />}
		</>
	);
};

/**
 * FkFilters Component
 *
 * Main filter component that provides filter functionality
 *
 * @param {Object} props Component props
 * @return {JSX.Element} Filters wrapper element
 */
const FkFilters = (props) => {
	const {
		filterList = [],
		filterData,
		setFilterData,
		propsToPass,
		isLoading,
		isPro,
		className,
		isProOnly = false,
	} = props;

	if (!size(filterList) || isLoading) {
		return <FilterPlaceholder count={3} />;
	}

	return (
		<FilterProvider
			filterList={filterList}
		filterData={filterData}
		setFilterData={setFilterData}
		isProOnly={isProOnly}
			isPro={isPro}
			propsToPass={propsToPass}
		>
			<div className={classNames('fk-filter-wrap', className)}>
				<FilterContent />
			</div>
		</FilterProvider>
	);
};

export default FkFilters;
