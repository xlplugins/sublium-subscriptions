/**
 * External dependencies
 */
import { find, get } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { Chart as FKChart } from 'SUBLIUM/components';
import {
	analyticsDispatchers,
	analyticsSelectors,
} from 'SUBLIUM/store/features/analytics';
import { getAllowedIntervals, getCurrentDatesCustom } from 'SUBLIUM/utils';
import { DATE_TIME_FORMAT, loadChartData } from './utils';

const Chart = (props) => {
	const {
		filters,
		page,
		section,
		getChartData,
		title,
		isCurrency = true,
		getSampleData,
		showSampleData,
		tooltip,
		customColors,
		showIntervals = true,
	} = props;
	const { setData } = analyticsDispatchers();
	const { getData } = analyticsSelectors();
	const storeKey = `${page}.${section}`;
	const { loading = false, data = [] } = getData(storeKey) || {};
	const [interval, setInterval] = useState('day');

	const last_30_days = get(
		getCurrentDatesCustom({ period: 'last_30_days' }),
		'primary'
	);
	const periodFilter = get(
		find(filters, ({ filter }) => filter === 'period'),
		'data',
		{
			after: last_30_days.after.format(DATE_TIME_FORMAT),
			before: last_30_days.before.format(DATE_TIME_FORMAT),
		}
	);

	const compare = get(
		find(filters, ({ filter }) => filter === 'compare'),
		'data',
		'none'
	);

	useEffect(() => {
		if (showSampleData) {
			// Show sample data (for analytics pages in lite mode)
			setData(storeKey, { data: getSampleData() });
		} else {
			// Fetch real data (for dashboard)
			loadChartData({
				filters,
				interval,
				setData: (value) => setData(storeKey, value),
				page,
				section,
			});
		}
	}, [periodFilter.before, periodFilter.after, interval, compare, showSampleData]);

	return (
		<div className="fk-mt-24">
			<FKChart
				isRequesting={loading}
				data={getChartData(data)}
				title={title}
				interval={interval}
				layout="item-comparison"
				chartType={'curve-line'}
				hideTypeSelect={true}
				legendPosition={'top'}
				interactiveLegend={true}
				showCurrency={false}
				height={440}
				allowedIntervals={
					showIntervals ? getAllowedIntervals(periodFilter) : []
				}
				setInterval={(newInterval) => setInterval(newInterval)}
				chartMeta={{ isCurrency }}
				tooltip={tooltip}
				customColors={customColors}
			/>
		</div>
	);
};

export default Chart;
