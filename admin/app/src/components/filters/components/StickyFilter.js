/**
 * External dependencies
 */
import { find, includes, isEmpty, isArray, size } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useEffect, useRef, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { Popover } from 'react-tiny-popover';
import FilterTag from './FilterTag';
import FilterOperator from './FilterOperator';
import FilterComponent from './FilterComponent';
import Button from '../../button';
import { getReadableText } from '../utils';
import useFilterState from '../hooks/useFilterState';
import useFilterActions from '../hooks/useFilterActions';

/**
 * StickyFilter Component
 *
 * Displays a filter that is always visible in the filter bar
 *
 * @param {Object} props Component props
 * @return {JSX.Element} Sticky filter element
 */
const StickyFilter = ({ rule, filter }) => {
	const {
		filterData,
		tempFilters,
		isProOnly,
		isPro,
		propsToPass,
	} = useFilterState();
	const { setFilter, remove, updateTempRule } = useFilterActions();

	const [isOpen, setIsOpen] = useState(false);
	const contentRef = useRef();
	const popoverRef = useRef(null);

	const isBtnDisabled = (rule, val) => {
		if (rule?.required?.includes('data')) {
			return (
				isEmpty(val?.data) ||
				(rule.hasOwnProperty('operators') ? isEmpty(val?.rule) : false)
			);
		} else if (rule?.required?.includes('rule')) {
			return isEmpty(val?.rule);
		} else {
			return (
				isEmpty(val?.data) &&
				(rule.hasOwnProperty('operators') ? isEmpty(val?.rule) : false)
			);
		}
	};

	const fl = tempFilters?.find((f) => f?.filter === rule?.slug);
	const isActive = find(filterData, (f) => {
		const requiredField = includes(rule?.required, 'data')
			? size(f?.data)
			: includes(rule?.required, 'rule')
				? size(f?.rule)
				: size(f?.data) || size(f?.rule);

		return requiredField && f?.filter === rule?.slug;
	});

	const showTitle = true;
	const showApplyBtn = true;

	const setData = (val, options, ruleVal) => {
		if (!isEmpty(options)) {
			setFilter(fl, options, fl?.filter);
		}
		updateTempRule({
			...fl,
			data: val,
			...(ruleVal && { rule: ruleVal }),
		});
		if (!showApplyBtn) {
			fl.data = val;
			setFilter(fl);
		}
	};

	const showFilterComponent = () => {
		if (rule?.data_toggler && fl?.rule) {
			const togglerValue = rule?.data_toggler?.value;
			const togglerOperator = rule?.data_toggler?.operator;
			if (isArray(togglerValue)) {
				const isMatch = togglerValue.includes(fl?.rule);
				if (togglerOperator === '===' && isMatch) {
					return true;
				}
				return false;
			}
			return eval(`${fl?.rule} ${togglerOperator} ${togglerValue}`);
		}
		return true;
	};

	const showFilter = showFilterComponent();

	useEffect(() => {
		if (!showFilter) {
			setData('');
		}
	}, [showFilter]);

	const actionContent = () => {
		return (
			<div ref={popoverRef}>
				{showTitle && (
					<div className="fk-filter-heading">
						{rule?.title || rule?.op_label}
					</div>
				)}
				<FilterOperator
					{...rule}
					filter={filter}
					value={fl?.rule}
					popoverRef={popoverRef}
					setRule={(val) => {
						if (rule?.rule_dependent) {
							setData([], [], val);
						}
						updateTempRule({
							...fl,
							rule: val,
						});
					}}
				/>
				{showFilter && (
					<div
						className={`${
							!isEmpty(rule.operators) && isEmpty(fl?.rule)
								? 'fk-no-operator'
								: ''
						}`}
					>
						<FilterComponent
							{...rule}
							{...propsToPass}
							value={fl?.data}
							rule={fl?.rule}
							default_options={fl?.options}
							setData={(val, options) => setData(val, options)}
							popoverRef={popoverRef}
							remove={() => remove(fl)}
						/>
					</div>
				)}
				{showApplyBtn && (
					<Button
						className="fk-filter-apply-btn fk-no-ripple fk-mt-16 fk_w_full"
						onClick={() => {
							setFilter(fl);
							setIsOpen(false);
						}}
						type="primary"
						disabled={isBtnDisabled(rule, fl)}
						label={__('Apply', 'sublium-subscriptions-for-woocommerce')}
					></Button>
				)}
			</div>
		);
	};

	return (
		<div className="fk-filter__sticky">
			<Popover
				positions={['bottom']}
				focusOnMount={false}
				align={'start'}
				onClickOutside={(e) => {
					if (
						!['listBox', 'updateBtn'].includes(
							e?.target?.dataset?.value
						) &&
						!['svg', 'path'].includes(
							e.target.tagName.toLowerCase()
						)
					) {
						// Reset to initial state if closing without apply
						if (isActive) {
							updateTempRule(isActive);
						} else {
							// Reset to empty state if filter was not active
							updateTempRule({
								filter: rule?.slug,
								rule: rule.hasOwnProperty('operators') &&
									(rule?.required?.includes('data') ||
										rule?.required?.includes('rule'))
									? Object.keys(rule?.operators)[0]
									: '',
								data: '',
							});
						}
						setIsOpen(false);
					}
				}}
				containerClassName={'fk-filter-dropdown' + ' ' + rule?.type}
				isOpen={isOpen}
				reposition={true}
				content={actionContent}
			>
				<div
					style={{ position: 'relative' }}
					key="sticky-filter-popover"
				>
					<FilterTag
						icon="add-circle"
						onClick={() => {
							if (isOpen && isActive) {
								updateTempRule(isActive);
							}
							setIsOpen(true);
						}}
						label={
							isActive
								? getReadableText(rule, isActive)
								: rule?.title || rule?.op_label
						}
						isActive={isActive}
						rule={rule}
						onClear={(e) => {
							e.stopPropagation();
							remove(fl);
							if (isOpen) {
								setIsOpen(false);
					}
				}}
				isProOnly={isProOnly}
				isPro={isPro}
					/>
				</div>
			</Popover>
		</div>
	);
};

export default StickyFilter;

