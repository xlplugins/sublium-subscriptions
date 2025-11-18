import { useEffect } from '@wordpress/element';
import Chart from 'SUBLIUM/components/chart';
import {
	analyticsDispatchers,
	analyticsSelectors,
} from 'SUBLIUM/store/features/analytics';
import { loadPieChartData } from './utils';

const PieChart = ({
	emptyText,
	title,
	page,
	section,
	filters,
	getSampleData,
	showSampleData,
	tooltip,
}) => {
	const { setData } = analyticsDispatchers();
	const { getData } = analyticsSelectors();
	const storeKey = `${page}.${section}`;
	const { loading = false, data = [] } = getData(storeKey) || {};

	useEffect(() => {
		if (showSampleData) {
			// Show sample data (for analytics pages in lite mode)
			setData(storeKey, { data: getSampleData() });
		} else {
			// Fetch real data (for dashboard or other pages)
			loadPieChartData({
				filters,
				setData: (value) => setData(storeKey, value),
				page,
				section,
			});
		}
	}, [filters, showSampleData]);

	return (
		<Chart
			interval={'day'}
			isRequesting={loading}
			data={data}
			chartType={'donut'}
			title={title}
			layout="item-comparison"
			hideTypeSelect={true}
			legendPosition="bottom"
			className="fk-dashboard-campaign-chart"
			height={420}
			width={420}
			emptyText={emptyText}
			chartId={'dashboard-source-chart'}
			tooltip={tooltip}
		/>
	);
};

export default PieChart;
