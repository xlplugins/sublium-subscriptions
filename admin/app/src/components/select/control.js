/* eslint-disable jsx-a11y/no-static-element-interactions */
/* eslint-disable jsx-a11y/click-events-have-key-events */
/**
 * External dependencies
 */
import classnames from 'classnames';
import { debounce, size } from 'lodash';

/**
 * Wordpress dependencies
 */
import {
	useState,
	useRef,
	useEffect,
	isValidElement,
} from '@wordpress/element';

/**
 * Internal dependencies
 */
import SVGIcon from '../svg-icon';
import Tags from './tags';
import { __ } from '@wordpress/i18n';
import { decodeEntities } from '../utils';

const Control = (props) => {
	const {
		className,
		help,
		isSearchable,
		label,
		isExpanded,
		setIsExpanded,
		searchInputType = 'text',
		selected,
		multiple,
		onSelect,
		filterData,
		disabled,
		showClearButton = false,
		containerRef,
		suffix = '',
		hint = '',
		isTagsOutside = false,
		placeholder,
		checklist = false,
		autocompleter = false,
	} = props;
	const [searchValue, setSearchValue] = useState('');

	const inputRef = useRef();

	const getInputValue = () => {
		const selectedValue =
			selected?.length && selected[0]?.key
				? decodeEntities(selected[0].label)
				: placeholder;

		// Show the search value for checklist (always searchable) or searchable multiple selects
		if (checklist || (multiple && isSearchable)) {
			return searchValue;
		}

		// For multiple select with tags inside, show empty value when tags are present
		if (multiple && !isTagsOutside && selected?.length > 0) {
			return '';
		}

		// For multiple selects with tags outside or no selection, show selected value or placeholder
		if (multiple) {
			return selectedValue;
		}

		// For single select, always show the selected value
		if (!multiple) {
			return selectedValue;
		}

		return '';
	};

	const handleInputChange = debounce((val) => {
		filterData(val);
		setSearchValue(val);
	}, 10);

	// Clear search value when dropdown closes for searchable multi-select and checklist
	const prevIsExpandedRef = useRef(isExpanded);

	useEffect(() => {
		// Only run when dropdown actually closes (transition from true to false)
		const wasExpanded = prevIsExpandedRef.current;
		prevIsExpandedRef.current = isExpanded;

		if (
			wasExpanded &&
			!isExpanded &&
			(checklist || (multiple && isSearchable))
		) {
			setSearchValue('');
			// Only call filterData on close for non-autocompleter (to reset static options)
			// For autocompleters, don't trigger API calls on close
			if (!autocompleter) {
				filterData('');
			}
		}
	}, [
		isExpanded,
		multiple,
		isSearchable,
		checklist,
		filterData,
		autocompleter,
	]);

	const renderTags = () => {
		return <Tags {...props} onSelect={onSelect} />;
	};

	return (
		<>
			<div
				className={classnames(
					'components-base-control',
					'fk-select-control__control',
					className,
					{
						'with-value':
							getInputValue() && getInputValue() !== placeholder,
						'has-error': !!help,
						'has-search': (isSearchable && multiple) || checklist,
						disabled,
					}
				)}
				onClick={() => setIsExpanded(!isExpanded)}
				ref={containerRef}
			>
				<div className="components-base-control__field">
					{!!label && (
						<label
							htmlFor={`fk-select-control__control-input`}
							className="fk-select-controls-label"
						>
							{label}
						</label>
					)}
					<div
						className={classnames('fk-control-container', {
							'has-inline-tags':
								multiple &&
								!isTagsOutside &&
								size(selected) > 0,
						})}
					>
						{multiple &&
							!isTagsOutside &&
							size(selected) > 0 &&
							renderTags()}
						{checklist ||
						(multiple && size(selected) === 0) ||
						isSearchable ||
						(multiple && isTagsOutside) ||
						(multiple && !isTagsOutside && size(selected) > 0) ||
						!multiple ? (
							<div className="fk-input-wrapper">
								{isValidElement(getInputValue()) ? (
									getInputValue()
								) : (
									<input
										autoComplete="off"
										className={classnames(
											'fk-select-control__control-input',
											{
												'has-multi-search':
													(isSearchable &&
														multiple) ||
													checklist,
												'has-inline-tags':
													multiple &&
													!isTagsOutside &&
													size(selected) > 0,
												disabled,
											}
										)}
										ref={inputRef}
										type={
											checklist ||
											((isSearchable ||
												isTagsOutside ||
												(multiple && !isTagsOutside)) &&
												multiple)
												? searchInputType
												: 'button'
										}
										value={getInputValue()}
										placeholder={__(
											'Search…',
											'sublium-subscriptions-for-woocommerce'
										)}
										onChange={(e) =>
											handleInputChange(e.target.value)
										}
										onClick={() =>
											setIsExpanded(!isExpanded)
										}
									/>
								)}
								{((isSearchable && multiple) || checklist) && (
									<span className="fk-search-icon">
										<SVGIcon icon={'search'} size={18} />
									</span>
								)}
							</div>
						) : null}
						{selected && selected[0]?.hint && (
							<div className="fk-select-hint">
								{selected[0]?.hint}
							</div>
						)}
					</div>
					{!showClearButton ? (
						<div
							className="fk-select-arrow-icon"
							onClick={() => setIsExpanded(!isExpanded)}
						>
							<SVGIcon
								icon={isExpanded ? 'angle-up' : 'angle-down'}
								size={14}
							/>
						</div>
					) : null}
					{!!help && (
						<p className="components-base-control__help">{help}</p>
					)}
				</div>
				{suffix && (
					<span className="fk-select-control-suffix">{suffix}</span>
				)}
			</div>
			{hint && <div className="hint">{hint}</div>}
			{multiple && isTagsOutside && renderTags()}
		</>
	);
};

export default Control;
