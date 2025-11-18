/**
 * External dependencies
 */
import classNames from 'classnames';
import { get, find, isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useState } from '@wordpress/element';
import { sprintf, __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { Filters } from 'SUBLIUM/components';
import {
	getDateFilterText,
	getDateFilterTextForFuture,
	getPrevDateFilterText,
	getPrevDateFilterTextForFuture,
	periodCompares,
} from 'SUBLIUM/utils';
import FkToggler from 'SUBLIUM/components/toggler';

const useFilters = ({
	showDataType = false,
	isFuture,
	showCompare = true,
} = {}) => {
	const [filters, setFilters] = useState([]);
	const [dataType, setDataType] = useState('amount');

	const periodFilter = {
		...get(
			find(filters, ({ filter }) => filter === 'period'),
			'data',
			{}
		),
		period: get(
			find(filters, ({ filter }) => filter === 'period'),
			'rule',
			''
		),
	};

	const compare = get(
		find(filters, ({ filter }) => filter === 'compare'),
		'data',
		'none'
	);

	const filterList = [
		{
			type: 'sticky',
			rules: [
				{
					slug: 'period',
					title: __('Time Period', 'sublium-subscriptions-for-woocommerce'),
					type: 'date-range',
					op_label: __('Time Period', 'sublium-subscriptions-for-woocommerce'),
					required: ['rule', 'data'],
					readable_text: '{{value /}}',
					isFuture,
				},
				...(!isFuture && !isEmpty(periodFilter.after) && showCompare
					? [
							{
								type: 'select',
								slug: 'compare',
								title: __('Compare', 'sublium-subscriptions-for-woocommerce'),
								required: ['data'],
								readable_text: '{{value /}}',
								options: {
									previous_period: __(
										'Previous period',
										'sublium-subscriptions-for-woocommerce'
									),
									previous_year: __(
										'Previous year',
										'sublium-subscriptions-for-woocommerce'
									),
								},
							},
						]
					: []),
			],
		},
	];

	const renderFilters = ({ className, children } = {}) => (
		<div className={classNames('fk-analytics-filters-wrap', className)}>
			{children}
			<div
				className={
					'fk-flex fk-g16 fk-space-between fk-analytics-filters'
				}
			>
				<div className="fk-flex fk-g16">
					<Filters
						filterList={filterList}
						isLoading={false}
						filterData={filters}
						propsToPass={{}}
						setFilterData={(data, options) => {
							// Remove compare filter if period is removed or empty
							const periodFilterData = find(
								options,
								({ filter }) => filter === 'period'
							);
							const hasPeriod = !isEmpty(
								get(periodFilterData, 'data.after')
							);

							const filteredOptions = hasPeriod
								? options
								: options.filter(
										({ filter }) => filter !== 'compare'
									);

							setFilters(filteredOptions);
						}}
						key="analytics-filter"
					/>

					{periodFilter.period && (
						<div className="fk-analytics__date-filter-text fk-no-wrap">
							{isFuture
								? getDateFilterTextForFuture(periodFilter)
								: getDateFilterText(periodFilter)}{' '}
							{!isFuture && compare !== 'none' && showCompare && (
								<>
									{__('v/s', 'sublium-subscriptions-for-woocommerce')}{' '}
									{getPrevDateFilterText(
										periodFilter,
										compare,
										false,
										false
									)}
								</>
							)}
							{!isFuture && compare !== 'none' && showCompare && (
								<>
									<br />
									<span className="fk-text-light fk-text-7">
										{sprintf(
											__('Compared to %s', 'sublium-subscriptions-for-woocommerce'),
											periodCompares[compare]
										)}
									</span>
								</>
							)}
						</div>
					)}
				</div>
				{showDataType && (
					<FkToggler
						items={[
							{
								value: 'amount',
								label: __('Amount', 'sublium-subscriptions-for-woocommerce'),
							},
							{
								value: 'percentage',
								label: __('Percentage', 'sublium-subscriptions-for-woocommerce'),
							},
						]}
						selected={dataType}
						onChange={(val) => setDataType(val)}
					/>
				)}
			</div>
		</div>
	);
	return {
		filters,
		renderFilters,
		dataType,
	};
};

export default useFilters;
