/**
 * Wordpress dependencies
 */
import { useState } from '@wordpress/element';

/**
 * External dependencies
 */
import { debounce } from 'lodash';

/**
 * Internal dependencies
 */
import Search from '../search';

const SearchFilter = ({ filterData, isLoading }) => {
	const [searchValue, setSearchValue] = useState('');

	const handleInputChange = debounce((val) => {
		filterData(val);
		setSearchValue(val);
	}, 10);

	return (
		<Search
			searchTerm={searchValue}
			setSearchData={(val) => handleInputChange(val)}
			showRemoveIcon={true}
			showResultCount={false}
			className="search-list"
			isLoading={isLoading}
		/>
	);
};

export default SearchFilter;
