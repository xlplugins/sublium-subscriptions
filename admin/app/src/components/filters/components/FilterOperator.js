/**
 * External dependencies
 */
import { cloneDeep, isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import SelectControl from '../../select';
import { dateRangeOperators, futureDateRangeOperator } from '../utils';

/**
 * FilterOperator Component
 *
 * Displays operator selection dropdown for filters
 *
 * @param {Object} props Component props
 * @return {JSX.Element|null} Filter operator element or null if no operators
 */
const FilterOperator = ({
	setRule,
	op_label,
	value = '',
	operators = {},
	op_default,
	type,
	hideFilters,
	popoverRef,
	rule_dependent,
	required,
	isFuture,
}) => {
	let finalOperators = operators;

	if (type === 'date-range') {
		const newOps = cloneDeep(
			isFuture ? futureDateRangeOperator : dateRangeOperators
		);
		if (hideFilters) {
			Object.keys(
				isFuture ? futureDateRangeOperator : dateRangeOperators
			).forEach((key) => {
				if (hideFilters.includes(key)) {
					delete newOps[key];
				}
			});
		}
		finalOperators = newOps;
	}

	if (isEmpty(finalOperators)) {
		return null;
	}

	const selectOptions = Object.keys(finalOperators).map((option) => {
		return { key: option, label: finalOperators[option] };
	});

	if (!required?.includes('rule')) {
		selectOptions.unshift({
			key: '',
			label: __('Select', 'sublium-subscriptions-for-woocommerce'),
		});
	}

	return (
		<div className="fk-filter-operator-wrap">
			<label>{op_label}</label>
			<SelectControl
				className="fk-filter-operator"
				popoverRef={popoverRef}
				options={selectOptions}
				onChange={(val) => {
					setRule(val);
				}}
				selected={value}
			/>
		</div>
	);
};

export default FilterOperator;

