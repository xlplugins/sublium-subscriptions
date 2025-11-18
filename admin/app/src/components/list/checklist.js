/* eslint-disable jsx-a11y/no-static-element-interactions */
/* eslint-disable jsx-a11y/click-events-have-key-events */
/**
 * External dependencies
 */
import classNames from 'classnames';
import { isEmpty, uniq, isEqual, isArray } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useState, useEffect, useMemo, useRef } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import SVGIcon from '../svg-icon';
import FkLoader from '../loader';
import Checkbox from '../checkbox';
import Button from '../button';
import Tag from '../tag';

/**
 * Normalize option to ensure it has a key property
 */
const normalizeOption = (option) => {
	const key = option.key || option.id;
	const normalized = {
		...option,
		key,
		children: option.children ? option.children.map(normalizeOption) : undefined,
	};

	
	return normalized;
};

/**
 * Recursively flatten nested options to a flat array
 */
const flattenOptions = (options, parentKey = null) => {
	let flat = [];
	options.forEach((option) => {
		const normalized = normalizeOption(option);
		flat.push({ ...normalized, parentKey });
		if (normalized.children && normalized.children.length > 0) {
			flat = [...flat, ...flattenOptions(normalized.children, normalized.key)];
		}
	});
	return flat;
};

/**
 * Get all descendant keys for a given parent key
 */
const getAllDescendantKeys = (options, parentKey) => {
	const descendants = [];
	const findDescendants = (opts) => {
		opts.forEach((option) => {
			if (option.parentKey === parentKey) {
				descendants.push(option.key);
				findDescendants(
					options.filter((o) => o.parentKey === option.key)
				);
			}
		});
	};
	findDescendants(options);
	return descendants;
};

/**
 * Get all ancestor keys for a given key
 */
const getAllAncestorKeys = (flatOptions, key) => {
	const ancestors = [];
	let current = flatOptions.find((o) => o.key === key);
	while (current && current.parentKey) {
		ancestors.push(current.parentKey);
		current = flatOptions.find((o) => o.key === current.parentKey);
	}
	return ancestors;
};

/**
 * ChecklistItem component for rendering individual items with nesting
 */
const ChecklistItem = ({
	option,
	level = 0,
	selected = [],
	onToggle,
	flatOptions,
}) => {
	const [isExpanded, setIsExpanded] = useState(true);
	const hasChildren = option.children && option.children.length > 0;

	const isChecked = selected.includes(option.key);
	const descendants = useMemo(
		() => getAllDescendantKeys(flatOptions, option.key),
		[flatOptions, option.key]
	);

	const handleToggle = (e) => {
		onToggle(option.key, option, descendants);
	};

	return (
		<div className="fk-checklist-item">
			<div
				className={classNames('fk-checklist-item__content', {
					'is-selected': isChecked,
				})}
				style={{ paddingLeft: `${12 + level * 20 + (level >= 2 ? 8 : 0)}px` }}
			>
				<div className="fk-checklist-item__checkbox">
					<Checkbox
						checked={isChecked}
						onChange={handleToggle}
					/>
				</div>
				<div
					className="fk-checklist-item__label"
					onClick={handleToggle}
				>
					{option.label}
				</div>
				{hasChildren && (
					<button
						className="fk-checklist-item__toggle"
						onClick={(e) => {
							e.stopPropagation();
							setIsExpanded(!isExpanded);
						}}
						type="button"
					>
						<SVGIcon
							icon={isExpanded ? 'angle-up' : 'angle-down'}
							size={14}
						/>
					</button>
				)}
			</div>
			{hasChildren && isExpanded && (
				<div className="fk-checklist-item__children">
					{option.children.map((child) => (
						<ChecklistItem
							key={child.key}
							option={child}
							level={level + 1}
							selected={selected}
							onToggle={onToggle}
							flatOptions={flatOptions}
						/>
					))}
				</div>
			)}
		</div>
	);
};

/**
 * Main Checklist component
 */
const Checklist = ({
	options = [],
	selected = [],
	onSelect,
	isLoading = false,
	searchValue = '',
	showSelectAll = true,
	showFooter = true,
	footerButtonLabel = __('Add', 'sublium-subscriptions-for-woocommerce'),
	setIsExpanded,
}) => {
	const [internalSelected, setInternalSelected] = useState([]);
	// Store original selected objects to preserve them when options change
	const [originalSelectedObjects, setOriginalSelectedObjects] = useState([]);

	// Normalize options to ensure they have key property
	const normalizedOptions = useMemo(
		() => options.map(normalizeOption),
		[options]
	);

	// Flatten options for easier manipulation
	const flatOptions = useMemo(() => flattenOptions(normalizedOptions), [normalizedOptions]);

	// Filter options based on search
	const filteredOptions = useMemo(() => {
		if (!searchValue || searchValue.trim() === '') {
			return normalizedOptions;
		}
		const searchLower = searchValue.toLowerCase();

		// Find all matching items
		const matchingKeys = flatOptions
			.filter((opt) => opt.label?.toLowerCase().includes(searchLower))
			.map((opt) => opt.key);

		// Include all ancestors of matching items
		const keysToInclude = new Set();
		matchingKeys.forEach((key) => {
			keysToInclude.add(key);
			const ancestors = getAllAncestorKeys(flatOptions, key);
			ancestors.forEach((ancestor) => keysToInclude.add(ancestor));
		});

		// Filter and reconstruct tree
		const filterTree = (opts) => {
			return opts
				.filter((opt) => keysToInclude.has(opt.key))
				.map((opt) => ({
					...opt,
					children: opt.children
						? filterTree(opt.children)
						: undefined,
				}));
		};

		return filterTree(normalizedOptions);
	}, [normalizedOptions, searchValue, flatOptions]);

	// Track previous selected to avoid infinite loops
	const prevSelectedRef = useRef();

	useEffect(() => {
		const selectedKeys =
			(isArray(selected) &&
				selected?.map((item) =>
					typeof item === 'object' ? item.key : item
				)) ||
			[];

		// Store original selected objects for later use
		const selectedObjects =
			(isArray(selected) &&
				selected?.filter((item) => typeof item === 'object')) ||
			[];

		// Only update if the keys have actually changed (compare sorted arrays)
		const sortedNewKeys = [...selectedKeys].sort();
		const sortedPrevKeys = prevSelectedRef.current || [];

		if (!isEqual(sortedNewKeys, sortedPrevKeys)) {
			prevSelectedRef.current = sortedNewKeys;
			setInternalSelected(selectedKeys);
			setOriginalSelectedObjects(selectedObjects);
		}
	}, [selected]);

	const handleToggle = (key, option, descendants = []) => {
		let newSelected;
		
		if (internalSelected.includes(key)) {
			// Deselect item only (not descendants)
			newSelected = internalSelected.filter(
				(k) => k !== key
			);
		} else {
			// Select item only (not descendants)
			newSelected = [...internalSelected, key];
		}

		setInternalSelected(newSelected);
	};

	const handleSelectAll = () => {
		const allKeys = flatOptions.map((opt) => opt.key);
		const isAllSelected = allKeys.every((key) =>
			internalSelected.includes(key)
		);

		const newSelected = isAllSelected ? [] : allKeys;
		setInternalSelected(newSelected);
	};

	const handleFooterButtonClick = () => {
		// Convert internal selected keys to objects format from current options
		const newlySelectedObjects = flatOptions
			.filter((opt) => internalSelected.includes(opt.key))
			.map((opt) => ({
				key: opt.key,
				label: opt.title || opt.label,  // use title as label
				title: opt.label,                // use label as title
			}));
		
		// Get keys of newly selected objects
		const newlySelectedKeys = newlySelectedObjects.map((opt) => opt.key);
		
		// Preserve original selected objects that are still selected but not in current options
		const preservedObjects = originalSelectedObjects.filter(
			(opt) => internalSelected.includes(opt.key) && !newlySelectedKeys.includes(opt.key)
		);
		
		// Merge preserved and newly selected objects
		const selectedObjects = [...preservedObjects, ...newlySelectedObjects];
    
		// Apply the selection to parent component (pass array of objects like multi-select)
		onSelect(selectedObjects);
		
		// Close the dropdown
		if (setIsExpanded) {
			setIsExpanded(false);
		}
	};

	if (isLoading) {
		return (
			<div className="fk-display-flex fk-center">
				<FkLoader
					size={'lg'}
					color={'#0073aa'}
					className="loading-container"
				/>
			</div>
		);
	}

	const allKeys = flatOptions.map((opt) => opt.key);
	const isAllSelected = allKeys.every((key) =>
		internalSelected.includes(key)
	);
	const isSomeSelected = allKeys.some((key) =>
		internalSelected.includes(key)
	);

	// Check if there are no options to display
	const hasNoResults =
		isEmpty(filteredOptions) || filteredOptions[0]?.key === 'no-result';

	return (
		<div className="fk-checklist">
			<div className="fk-checklist__content">
				{hasNoResults ? (
					<div className="fk-select-control__option fk-no-result">
						{__(
							'No result found',
							'sublium-subscriptions-for-woocommerce'
						)}
					</div>
				) : (
					<>
						{showSelectAll && (
							<div className="fk-checklist-item">
								<div
									className="fk-checklist-item__content fk-checklist-item__select-all"
									onClick={handleSelectAll}
								>
									<div className="fk-checklist-item__checkbox">
										<Checkbox
											checked={isAllSelected}
											onChange={handleSelectAll}
										/>
									</div>
									<div className="fk-checklist-item__label">
										{__(
											'Select All',
											'sublium-subscriptions-for-woocommerce'
										)}
									</div>
								</div>
							</div>
						)}
						{filteredOptions.map((option) => (
							<ChecklistItem
								key={option.key}
								option={option}
								level={0}
								selected={internalSelected}
								onToggle={handleToggle}
								flatOptions={flatOptions}
							/>
						))}
					</>
				)}
			</div>
			{showFooter && !hasNoResults && (
				<div className="fk-checklist__footer">
					<div className="fk-checklist__footer-count">
						<Tag content={internalSelected.length} type="black" />
						{internalSelected.length === 1
							? __(
									'item',
									'sublium-subscriptions-for-woocommerce'
								)
							: __(
									'items',
									'sublium-subscriptions-for-woocommerce'
								)}{' '}
						{__(
							'Selected',
							'sublium-subscriptions-for-woocommerce'
						)}
					</div>
					<Button
						type="primary"
						onClick={handleFooterButtonClick}
					>
						{footerButtonLabel}
					</Button>
				</div>
			)}
		</div>
	);
};

export default Checklist;
