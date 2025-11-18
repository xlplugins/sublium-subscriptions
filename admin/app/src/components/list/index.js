/* eslint-disable no-nested-ternary */
/* eslint-disable jsx-a11y/no-static-element-interactions */
/* eslint-disable jsx-a11y/click-events-have-key-events */
/**
 * External dependencies
 */
import classnames from 'classnames';
import { isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useRef, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import Item from './item';
import MultiSelect from './multi-list';
import SearchFilter from './search-filter';
import Checklist from './checklist';
import usePositionToPlacement from '../select/utils/usePosition';

const List = (props) => {
	const {
		options,
		listboxId,
		label,
		bottomFixed,
		onSelect,
		multiple,
		selected,
		isSearchable,
		filterData,
		isLoading = false,
		isExpanded,
		setIsExpanded,
		containerRef,
		isOnlyList = false,
		popoverRef,
		selectedIcon,
		isInsidePopover = false,
		checklist = false,
		checklistShowSelectAll = true,
		checklistShowFooter = true,
		checklistFooterButtonLabel,
		searchValue = '',
	} = props;
	const listbox = useRef();
	const [filterList, setFilterList] = useState(options);

	const listStyle = usePositionToPlacement(
		containerRef,
		listbox,
		isExpanded,
		selected,
		popoverRef,
		isInsidePopover
	);

	const select = (option, optionList) => {
		// const selectedData = useSelect( selected, option );
		if (option?.isDisabled) {
			return;
		}

		onSelect(option, optionList);
	};

	const listboxClasses = classnames('fk-select-control__listbox', {
		'has-only-list': isOnlyList,
		'has-label': !isEmpty(label),
		'is-bottom-fixed': bottomFixed,
	});

	useEffect(() => {
		setFilterList(options);
	}, [options]);

	const hasChild = Object.prototype.hasOwnProperty.call(
		options[0] || {},
		'children'
	);

	return (
		<div
			ref={listbox}
			id={listboxId}
			data-value="listBox"
			className={listboxClasses}
			style={isOnlyList ? {} : listStyle}
		>
			{checklist ? (
				<Checklist
					options={filterList}
					selected={selected}
					onSelect={(selectedObjects) => {
						onSelect(selectedObjects);
					}}
					isLoading={isLoading}
					searchValue={searchValue}
					showSelectAll={checklistShowSelectAll}
					showFooter={checklistShowFooter}
					footerButtonLabel={checklistFooterButtonLabel}
					setIsExpanded={setIsExpanded}
				/>
			) : hasChild ? (
				<MultiSelect options={options} select={select} />
			) : (
				<>
					{isSearchable && !multiple ? (
						<SearchFilter
							filterData={filterData}
							isLoading={false}
						/>
					) : null}
					<Item
						options={filterList}
						select={select}
						multiple={multiple}
						selected={selected}
						isLoading={isLoading}
						selectedIcon={selectedIcon}
					/>
				</>
			)}
		</div>
	);
};

export default List;
