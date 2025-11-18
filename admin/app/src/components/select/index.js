/* eslint-disable jsx-a11y/label-has-associated-control */
/**
 * External dependencies
 */
import {
	findIndex,
	isArray,
	isEmpty,
	isEqual,
	size,
	uniqWith,
	debounce,
} from 'lodash';
import classnames from 'classnames';

/**
 * Wordpress dependencies
 */
import { useState, useRef, useEffect, useCallback } from '@wordpress/element';

/**
 * Internal dependencies
 */
import List from '../list';
import Control from './control';
import './style.scss';
import { filterOption, useOnClickOutside } from '../utils';
import { __ } from '@wordpress/i18n';

const SelectControl = ({
	className = '',
	controlClassName = '',
	isSearchable = false,
	options = [],
	multiple = false,
	disabled = false,
	label = '',
	selected = '',
	onChange = () => {},
	showClearButton = false,
	autocompleter = false,
	api = '',
	bottomFixed = false,
	hideLabelFromVision = false,
	inline = false,
	addList,
	isOnlyList = false,
	error = '',
	isTagsOutside = false,
	allowFreeText = false,
	suffix = '',
	hint = '',
	type = '',
	handleBlur = () => {},
	popoverRef,
	selectedIcon = '',
	placeholder = __('Select', 'sublium-subscriptions-for-woocommerce'),
	isInsidePopover = false,
	checklist = false,
	checklistShowSelectAll = true,
	checklistShowFooter = true,
	checklistFooterButtonLabel = __('Add', 'sublium-subscriptions-for-woocommerce'),
}) => {
	const nodeRef = useRef(null);
	const containerRef = useRef(null);
	const [isExpanded, setIsExpanded] = useState('');
	const [filterList, setFilterList] = useState(options);
	const [tempSelected, setTempSelected] = useState(options);
	const [isLoading, setIsLoading] = useState(false);
	const [hasInitialData, setHasInitialData] = useState(false);
	const lastSearchRef = useRef('');
	const [searchValue, setSearchValue] = useState('');
	const isFetchingRef = useRef(false);

	useOnClickOutside(nodeRef, () => {
		setIsExpanded(false);
		if (isExpanded) {
			handleBlur();
		}
	});

	useEffect(() => {
		if (!isExpanded) {
			if (!autocompleter) {
				// Only reset filterList for non-autocompleter selects
				setFilterList(options);
			}
			// Clear search value when dropdown closes
			setSearchValue('');
		}
	}, [isExpanded, autocompleter, options]);

	useEffect(() => {
		if (size(options) && !autocompleter) {
			setFilterList(options);
		}
	}, [options, autocompleter]);

	// Reset cached data when API endpoint or autocompleter changes
	useEffect(() => {
		if (autocompleter) {
			setHasInitialData(false);
			lastSearchRef.current = '';
			isFetchingRef.current = false;
		}
	}, [api, autocompleter]);

	useEffect(() => {
		if (
			isEmpty(options) &&
			!autocompleter &&
			!isEmpty(filterList[0]?.key) &&
			filterList[0]?.key !== 'no-result'
		) {
			const list = [
				{
					key: 'no-result',
					label: `No result found`,
				},
			];
			setFilterList(list);
		}
	}, [options, autocompleter, filterList]);

	const modifyList = (list) => {
		return (
			Array.isArray(list) &&
			list?.map((data) => {
				return {
					key: data?.key || data?.id,
					label: data?.label,
				};
			})
		);
	};

	const getSelected = () => {
		if (isSearchable || checklist) {
			if (multiple) {
				return selected;
			} else if (
				selected &&
				typeof selected === 'object' &&
				selected.key &&
				selected.label
			) {
				return [selected];
			}
		}

		// Multi List
		if (multiple && Array.isArray(selected)) {
			const newOptions = [
				...(autocompleter
					? uniqWith(
							[
								...modifyList(filterList),
								...modifyList(tempSelected),
							],
							isEqual
						)
					: options),
			]?.filter((option) => selected?.includes(option.key));
			return newOptions;
		}

		// Return the passed value if an array is provided.
		if (multiple || Array.isArray(selected)) {
			return selected;
		}

		const selectedOption = [
			...(autocompleter ? filterList : options),
		]?.find((option) => option.key == selected);
		return selectedOption ? [selectedOption] : [];
	};

	useEffect(() => {
		if (isEmpty(filterList)) {
			const list = [
				{
					key: 'no-result',
					label: `No result found`,
				},
			];
			setFilterList(list);
		}
	}, [filterList]);

	const selectOption = (option, optionList) => {
		if (option == 'no-result') {
			setIsExpanded(false);
			return;
		}
		
		// Handle checklist selection (receives array of objects)
		if (checklist && isArray(option)) {
			onChange(option, optionList);
			return;
		}
		
		let keyList = [];
		if (isArray(selected) && selected[0]?.hasOwnProperty('key')) {
			keyList = selected.map((data) => data.key);
		}
		let multiSelectList = [];
		if (multiple) {
			if (isArray(option)) {
				multiSelectList = [];
			} else if (isSearchable) {
				if (
					option == 'freeText' &&
					(optionList?.value?.key == '0' ||
						!keyList?.includes(optionList?.value?.key))
				) {
					const updatedList = [
						{
							key: optionList.value.key,
							label: optionList.value.label,
						},
					];
					multiSelectList = [...selected, ...updatedList];
				} else if (keyList.includes(option)) {
					// Item is being removed - filter it out from selected
					multiSelectList = selected.filter(
						(val) => val.key !== option
					);
					// Add the removed item back to filterList
					const removedItem = selected.find((val) => val.key === option);
					if (removedItem) {
						const uniqueData = uniqWith(
							[...filterList, removedItem],
							isEqual
						);
						setFilterList(uniqueData);
					}
				} else {
					// Item is being added - add it to selected and remove from filterList
					const updatedList = filterList.filter(
						(val) => val.key == option
					);
					if (isEmpty(selected)) {
						multiSelectList = [...updatedList];
					} else {
						multiSelectList = [...selected, ...updatedList];
					}
					const newList = filterList.filter((val) => val.key !== option);
					setFilterList(newList);
				}
				setIsExpanded(false);
			} else if (selected.includes(option)) {
				multiSelectList = selected.filter((val) => val !== option);
			} else {
				multiSelectList = [...selected, option];
				if (autocompleter) {
					const tempOptions = filterList?.filter((list) =>
						multiSelectList?.includes(list.key)
					);
					setTempSelected([...tempSelected, ...tempOptions]);
				}
			}
		}
		const newSelected = multiple ? multiSelectList : [option];

		if (addList && option === 'freeText') {
			addList(optionList.value.label);
		} else if (multiple && Array.isArray(newSelected)) {
			const isSelected = findIndex(newSelected, { key: option.key });
			if (isSelected === -1) {
				onChange(newSelected, optionList);
			}
		} else {
			onChange(option, optionList);
			setIsExpanded(false);
		}
	};

	const getOptionsFn = useCallback(async (searchVal) => {
		setSearchValue(searchVal);
		setIsExpanded(true);
		
		if (autocompleter) {
			// Prevent duplicate concurrent API calls
			if (isFetchingRef.current) {
				return;
			}
			
			isFetchingRef.current = true;
			setIsLoading(true);
			
			try {
				let dynamicList = '';
				dynamicList = await autocompleter?.options(
					isEmpty(searchVal)
						? ''
						: {
								search: searchVal,
							},
					api
				);
				setIsLoading(false);
				setHasInitialData(true);
				lastSearchRef.current = searchVal || '';
				
				if (size(dynamicList) && isEmpty(searchVal) && !allowFreeText) {
					setFilterList(dynamicList);
				} else if (
					isEmpty(dynamicList) &&
					!isEmpty(searchVal) &&
					allowFreeText
				) {
					const freeText = autocompleter.getFreeTextOptions(
						searchVal,
						[]
					);
					setFilterList(freeText);
				} else {
					if (Array.isArray(selected) && size(selected)) {
						const selectedKey = selected.map((data) => data.key);
						dynamicList = dynamicList.filter(
							(val) => !selectedKey.includes(val.key)
						);
					} else if (selected && typeof selected === 'object') {
						dynamicList = dynamicList.filter(
							(val) => val.key !== selected.key
						);
					}
					setFilterList(dynamicList);
				}
			} finally {
				isFetchingRef.current = false;
			}
		} else {
			// For checklist, don't filter the options here - let checklist handle it
			if (checklist) {
				setFilterList(options);
			} else {
				const updatedList = filterOption(options, searchVal);
				setFilterList(updatedList);
			}
			setIsLoading(false);
		}
	}, [autocompleter, api, allowFreeText, selected, checklist, options]);

	const getOptionsRef = useRef();
	
	useEffect(() => {
		getOptionsRef.current = debounce(getOptionsFn, 500);
		
		return () => {
			getOptionsRef.current?.cancel();
		};
	}, [getOptionsFn]);
	
	const getOptions = useCallback((searchVal) => {
		getOptionsRef.current?.(searchVal);
	}, []);

	useEffect(() => {
		// Only fetch initial data when dropdown opens for autocompleters
		if (isExpanded && autocompleter && !hasInitialData) {
			getOptionsFn('');
		}
	}, [isExpanded, autocompleter, hasInitialData, getOptionsFn]);

	useEffect(() => {
		// eslint-disable-next-line @wordpress/no-global-event-listener
		window.addEventListener(
			'scroll',
			(event) => {
				if (
					event?.target?.dataset?.value === 'modal' ||
					type === 'pagination'
				) {
					setIsExpanded(false);
					if (isExpanded) {
						handleBlur();
					}
				}
			},
			true
		);
	}, []);

	return (
		<div
			className={classnames('fk-select-control', className, {
				'is-searchable': isSearchable,
				'is-disabled': disabled,
				'no-label': !label,
				'fk-inline-wrap': inline,
				'fk-input-error': error,
				'fk-with-suffix': !!suffix,
				'fk-single-select': !multiple,
				'fk-checklist-mode': checklist,
			})}
			// tabIndex={0}
			// onBlur={() => handleBlur()}
		>
			{label && hideLabelFromVision !== true ? (
				<span
					className={
						'fk-display-flex fk-label-wrapper fk-flex-start fk-g4'
					}
				>
					<label>{label}</label>
				</span>
			) : (
				''
			)}
			<div
				className="fk_w_full fk-input-wrapper fk-relative"
				ref={nodeRef}
			>
				{!isOnlyList && (
					<Control
						className={controlClassName}
						isExpanded={isExpanded}
						selected={getSelected()}
						setIsExpanded={setIsExpanded}
						disabled={disabled}
						multiple={multiple}
						onSelect={selectOption}
						isSearchable={isSearchable || checklist}
						filterData={(data) => getOptions(data)}
						showClearButton={showClearButton}
						containerRef={containerRef}
						isTagsOutside={isTagsOutside}
						suffix={suffix}
						hint={hint}
						handleBlur={handleBlur}
						placeholder={placeholder}
						checklist={checklist}
						autocompleter={!!autocompleter}
					/>
				)}
				{error && error.trim() && (
					<p className="fk-input-error">{error}</p>
				)}
				{(isExpanded || isOnlyList) && (
					<List
						selected={getSelected()}
						onSelect={selectOption}
						options={filterList}
						multiple={multiple}
						isSearchable={isSearchable || checklist}
						filterData={(data) => {
							setIsLoading(true);
							getOptions(data);
						}}
						isLoading={isLoading}
						isExpanded={isExpanded}
						setIsExpanded={setIsExpanded}
						containerRef={containerRef}
						bottomFixed={bottomFixed}
						isOnlyList={isOnlyList}
						selectedIcon={selectedIcon}
						popoverRef={popoverRef}
						isInsidePopover={isInsidePopover}
						checklist={checklist}
						checklistShowSelectAll={checklistShowSelectAll}
						checklistShowFooter={checklistShowFooter}
						checklistFooterButtonLabel={checklistFooterButtonLabel}
						searchValue={searchValue}
					/>
				)}
			</div>
		</div>
	);
};

export default SelectControl;
