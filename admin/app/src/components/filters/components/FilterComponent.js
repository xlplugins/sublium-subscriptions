/**
 * External dependencies
 */
import classNames from 'classnames';
import { isArray } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import SelectControl from '../../select';
import SearchFilter from '../types/search-filter';
import DateFilter from '../types/date-range-filter';
import ProductFilter from '../types/product';
import FilterChecklist from '../types/checklist';
import ChecklistDropdown from '../../checkllist-dropdown';
import TextControl from '../../text-control';

/**
 * FilterComponent
 *
 * Renders the appropriate filter input based on type
 *
 * @param {Object} props Component props
 * @return {JSX.Element} Filter input component
 */
const FilterComponent = (props) => {
	const {
		type,
		options,
		value,
		setData,
		val_label,
		operators,
		op_label,
		default_options,
		rule_dependent,
		popoverRef,
		rule,
		required,
	} = props;

	const getClassName = (...args) =>
		classNames(args, {
			'no-operator': !operators,
		});

	if (type === 'select' && options) {
		const renderOptions =
			(rule_dependent ? options?.[rule] : options) || {};
		const selectOptions = Object.keys(renderOptions).map((option) => {
			return { key: option, label: renderOptions[option] };
		});
		if (!required?.includes('data')) {
			selectOptions.unshift({
				key: '',
				label: __('Select', 'sublium-subscriptions-for-woocommerce'),
			});
		}
		return (
			<div className={getClassName('fk-filter-select-wrap')}>
				{val_label && <label>{val_label}</label>}
				<SelectControl
					options={selectOptions}
					selected={value}
					onChange={(val) => setData(val)}
					popoverRef={popoverRef}
				/>
			</div>
		);
	}

	if (type === 'search') {
		return (
			<SearchFilter
				popoverRef={popoverRef}
				{...props}
				className={getClassName()}
			/>
		);
	}

	if (type === 'number') {
		return (
			<>
				{val_label && <label>{val_label}</label>}
				<input
					type="number"
					value={value}
					placeholder={__('Enter value', 'sublium-subscriptions-for-woocommerce')}
					onChange={(e) => setData(e.target.value)}
					className={getClassName('fk-number-control')}
				/>
			</>
		);
	}

	if (type === 'text') {
		return (
			<TextControl
				value={value}
				label={op_label}
				onChange={(val) => setData(val)}
				className={getClassName()}
			/>
		);
	}

	if (type === 'date-range') {
		return (
			<DateFilter
				{...props}
				popoverRef={popoverRef}
				className={getClassName()}
			/>
		);
	}

	if (type === 'product') {
		return <ProductFilter {...props} />;
	}

	if (type === 'checklist') {
		return <FilterChecklist {...props} className={getClassName()} />;
	}

	if (type === 'search-select') {
		return (
			<div className={getClassName('fk-filter-checklist-dropdown-wrap')}>
				{val_label && <label>{val_label}</label>}
				<ChecklistDropdown
					options={options}
					label={
						<span
							className="fk-t-overflow-ellipsis"
							title={value?.label ?? __('Select', 'sublium-subscriptions-for-woocommerce')}
						>
							{value?.label ?? __('Select', 'sublium-subscriptions-for-woocommerce')}
						</span>
					}
					selected={value?.value}
					onSelect={(val) => {
						setData(val);
					}}
					className={getClassName()}
				/>
			</div>
		);
	}
};

export default FilterComponent;

