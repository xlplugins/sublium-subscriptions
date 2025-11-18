/**
 * External dependencies
 */
import classNames from 'classnames';

/**
 * WordPress dependencies
 */
import { useState, useRef, useMemo } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import SVGIcon from '../svg-icon';
import usePositionToPlacement from '../select/utils/usePosition';
import { useOnClickOutside } from '../utils';

const NestedSelectControl = ({
	label,
	placeholder = __('Select option', 'sublium-subscriptions-for-woocommerce'),
	options = [],
	selected,
	onChange,
	className,
	popoverRef,
	isInsidePopover = false,
}) => {
	const [isOpen, setIsOpen] = useState(false);
	const [selectedGroup, setSelectedGroup] = useState(() => {
		if (selected) {
			return options.find((group) =>
				group.options?.some((option) => option.key === selected)
			);
		}
		return null;
	});

	const containerRef = useRef(null);
	const listRef = useRef(null);

	// Use positioning hook for dynamic placement
	const listStyle = usePositionToPlacement(
		containerRef,
		listRef,
		isOpen,
		selected,
		popoverRef,
		isInsidePopover
	);

	// Find selected option details and set initial group
	const selectedOption = useMemo(() => {
		if (!selected) return null;

		for (const group of options) {
			if (group.options) {
				const foundOption = group.options.find(
					(opt) => opt.key === selected
				);
				if (foundOption) {
					return {
						...foundOption,
						group: group.label,
					};
				}
			}
		}
		return null;
	}, [selected, options]);

	// Close dropdown when clicking outside
	useOnClickOutside(containerRef, () => {
		setIsOpen(false);
		setSelectedGroup(null);
	});

	const handleControlClick = () => {
		setIsOpen(!isOpen);
		if (!isOpen) {
			// If there's a selected value, open directly to its child options
			if (selected && selectedOption) {
				const foundGroup = options.find((group) =>
					group.options?.some((option) => option.key === selected)
				);
				if (foundGroup) {
					setSelectedGroup(foundGroup);
				} else {
					setSelectedGroup(null);
				}
			} else {
				setSelectedGroup(null); // Reset to groups view when opening
			}
		}
	};

	const handleGroupClick = (group) => {
		setSelectedGroup(group);
	};

	const handleOptionClick = (optionKey) => {
		onChange(optionKey);
		setIsOpen(false);
		setSelectedGroup(null);
	};

	const handleBackClick = () => {
		setSelectedGroup(null);
	};

	const renderGroups = () => {
		return options.map((group, groupIndex) => (
			<div
				key={groupIndex}
				className={classNames('fk-nested-select-control__option', {
					'is-selected': selectedOption?.group === group.label,
				})}
				onClick={() => handleGroupClick(group)}
			>
				<span>{group.label}</span>
				<SVGIcon icon="angle-right" size="14" />
			</div>
		));
	};

	const renderOptions = () => {
		if (!selectedGroup) return null;

		return (
			<>
				<div
					className="fk-nested-select-control__option is-back"
					onClick={handleBackClick}
				>
					<SVGIcon icon="angle-left" size="14" />
					<span>{__('Back', 'sublium-subscriptions-for-woocommerce')}</span>
				</div>
				{selectedGroup.options?.map((option) => (
					<div
						key={option.key}
						className={classNames(
							'fk-nested-select-control__option',
							{
								'is-selected': selected === option.key,
							}
						)}
						onClick={() => handleOptionClick(option.key)}
					>
						{option.label}
					</div>
				))}
			</>
		);
	};

	return (
		<div
			className={classNames('fk-nested-select-control', className, {
				'is-open': isOpen,
				'has-selection': selectedOption,
			})}
			ref={containerRef}
		>
			{label && (
				<div className="fk-nested-select-control__label">{label}</div>
			)}

			<div
				className="fk-nested-select-control__control"
				onClick={handleControlClick}
			>
				<span className="fk-nested-select-control__value">
					{selectedOption ? selectedOption.label : placeholder}
				</span>
				<SVGIcon icon={isOpen ? 'angle-up' : 'angle-down'} size="12" />
			</div>

			{isOpen && (
				<div
					className="fk-nested-select-control__dropdown"
					ref={listRef}
					style={listStyle}
				>
					{selectedGroup ? renderOptions() : renderGroups()}
				</div>
			)}
		</div>
	);
};

export default NestedSelectControl;
