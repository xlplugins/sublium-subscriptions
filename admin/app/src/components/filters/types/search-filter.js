/**
 * Internal dependencies
 */
import SelectControl from '../../select';
import listCompleter from '../../autoCompleter/list';

const SearchFilter = ({
	api: apiBase,
	setData,
	value,
	popoverRef,
	multiple = true,
	...props
}) => {
	return (
		<SelectControl
			autocompleter={listCompleter}
			selected={value}
			multiple={multiple}
			isSearchable={true}
			onChange={(val) => {
				setData(val);
			}}
			api={apiBase}
			showClearButton={false}
			bottomFixed={true}
			popoverRef={popoverRef}
		/>
	);
};

export default SearchFilter;
