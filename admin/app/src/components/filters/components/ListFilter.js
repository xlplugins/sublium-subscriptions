/**
 * External dependencies
 */
import { isEmpty, size } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useRef, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { Popover } from 'react-tiny-popover';
import FilterTag from './FilterTag';
import ListFilterItem from './ListFilterItem';
import FilterOperator from './FilterOperator';
import FilterComponent from './FilterComponent';
import Button from '../../button';
import SVGIcon from '../../svg-icon';
import { BLUE_BASE } from '../../utils/colors';
import useFilterState from '../hooks/useFilterState';
import useFilterActions from '../hooks/useFilterActions';

/**
 * ListFilter Component
 *
 * Displays a dropdown with a list of available filters to choose from
 *
 * @param {Object} props Component props
 * @return {JSX.Element} List filter element
 */
const ListFilter = ({ rules }) => {
	const {
		filterData,
		tempFilters,
		isProOnly,
		isPro,
		propsToPass,
	} = useFilterState();
	const { setFilter, updateTempRule } = useFilterActions();

	const [currentFilter, setCurrentFilter] = useState({});
	const [isOpen, setIsOpen] = useState(false);

	const fl = tempFilters.find((f) => f.filter === currentFilter.slug);

	const isBtnDisabled = (rule, val) => {
		if (rule.required.includes('data') && isEmpty(val.data)) {
			return true;
		} else if (
			!rule.hasOwnProperty('operators') &&
			rule.required.includes('data') &&
			isEmpty(val.data)
		) {
			return true;
		}
		return false;
	};

	const isActive = (rule) =>
		filterData.find((f) => size(f.data) && f.filter === rule.slug);

	const actionContent = () => {
		return (
			<div>
				<div className="fk-filter-heading">
					{__('Filter By', 'sublium-subscriptions-for-woocommerce')}
				</div>
				{isEmpty(currentFilter) ? (
					<div className={`fk-filter-list-item-wrap`}>
						{rules.map((rule, i) => (
							<ListFilterItem
								{...rule}
								key={`list-filter-item-${i}`}
								onClick={() => setCurrentFilter(rule)}
								isSelected={
									filterData.findIndex(
										(f) =>
											size(f.data) &&
											f.filter === rule.slug
								) > -1
							}
							isProOnly={isProOnly}
							isPro={isPro}
						/>
						))}
					</div>
				) : (
					<div className={`fk-filter-list-item__inner-wrap`}>
						<div className={`fk-filter-list-item__inner-header`}>
							<span
								onClick={() => {
									if (isOpen && isActive(currentFilter)) {
										updateTempRule(isActive(currentFilter));
									}
									setCurrentFilter({});
								}}
							>
								<SVGIcon icon="arrow-left" size="16" />
							</span>
							<span>{currentFilter.title}</span>
						</div>
						<FilterOperator
							{...currentFilter}
							value={fl.rule}
							setRule={(val) => {
								updateTempRule({
									...fl,
									rule: val,
								});
							}}
						/>
						<div
							className={`${
								!isEmpty(currentFilter.operators) &&
								isEmpty(fl.rule)
									? 'fk-no-operator'
									: ''
							}`}
						>
							<FilterComponent
								{...currentFilter}
								value={fl.data}
								rule={fl.rule}
								default_options={fl?.options}
								setData={(val, options) => {
									if (!isEmpty(options)) {
										setFilter(fl, options, fl.filter);
									}
									updateTempRule({
										...fl,
										data: val,
									});
								}}
								{...propsToPass}
							/>
						</div>
						<Button
							className="fk-filter-apply-btn fk-no-ripple fk-mt-16 fk_w_full "
							disabled={isBtnDisabled(currentFilter, fl)}
							onClick={() => {
								setFilter(fl);
								setCurrentFilter({});
								setIsOpen(false);
							}}
							label={__('Apply', 'sublium-subscriptions-for-woocommerce')}
						></Button>
					</div>
				)}
			</div>
		);
	};

	return (
		<div className="fk-filter__list">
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
						if (!isEmpty(currentFilter)) {
							const activeFilter = isActive(currentFilter);
							if (activeFilter) {
								updateTempRule(activeFilter);
							} else {
								// Reset to empty state if filter was not active
								const operatorRule = currentFilter.hasOwnProperty('operators') &&
									currentFilter?.required?.includes('data')
									? Object.keys(currentFilter?.operators)[0]
									: '';
								updateTempRule({
									filter: currentFilter?.slug,
									rule: operatorRule,
									data: '',
								});
							}
						}
						setCurrentFilter({});
						setIsOpen(false);
					}
				}}
				containerClassName={'fk-filter-dropdown'}
				isOpen={isOpen}
				reposition={true}
				content={actionContent}
			>
				<div style={{ position: 'relative' }} key="list-filter-popover">
					<FilterTag
						label={__('Add Filter', 'sublium-subscriptions-for-woocommerce')}
						icon={'filter'}
						onClick={() => {
							setIsOpen(true);
						}}
					isPrimary
					isProOnly={isProOnly}
					iconColor={BLUE_BASE}
					/>
				</div>
			</Popover>
		</div>
	);
};

export default ListFilter;

