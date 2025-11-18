/**
 * External dependencies
 */

/**
 * Wordpress dependencies
 */
import { useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import PageHeader from 'SUBLIUM/pages/components/header';
import { getChartData, metrics } from './utils';
import AnalyticsTiles from '../../components/analytics/tiles';
import { fkSetSiteTitle, getProLink } from 'SUBLIUM/utils';
import useFilters from '../../components/analytics/useFilters';
import Chart from '../../components/analytics/chart';
import TableStats from './table-stats';
import {
	getSampleChartData,
	getSampleMetrics,
	getSampleTableStats,
} from './sample-data';
import { SampleDataNotice } from 'SUBLIUM/components';
const UpcomingRevenueAnalytics = () => {
	const title = __('Upcoming Revenue', 'sublium-subscriptions-for-woocommerce');
	const { filters, renderFilters } = useFilters({ isFuture: true });
	const showSampleData = true;

	useEffect(() => {
		fkSetSiteTitle(title);
	}, []);

	return (
		<div>
			<PageHeader title={title} isLoading={false} />
			<SampleDataNotice
				title={__('Viewing Sample Data', 'sublium-subscriptions-for-woocommerce')}
				content={__(
					'The analytics shown below are sample data for demonstration purposes. Upgrade to Pro to view your actual Upcoming Revenue analytics.',
					'sublium-subscriptions-for-woocommerce'
				)}
				proLink={getProLink(['Analytics', 'Upcoming', 'Sample', 'Notice'])}
			/>
			<div className="fk-relative">
				{renderFilters()}
				<AnalyticsTiles
					metrics={metrics}
					filters={filters}
					page="upcoming"
					section="overview"
					getSampleData={getSampleMetrics}
					showSampleData={showSampleData}
					tooltip={__(
						'View how much revenue is scheduled to come in.',
						'sublium-subscriptions-for-woocommerce'
					)}
				/>
				<Chart
					filters={filters}
					title={__('Upcoming Performance', 'sublium-subscriptions-for-woocommerce')}
					page="upcoming"
					section="performance"
					getChartData={getChartData}
					getSampleData={getSampleChartData}
					showSampleData={showSampleData}
					tooltip={__(
						'Check your expected revenue and subscription movement ahead.',
						'sublium-subscriptions-for-woocommerce'
					)}
				/>
				<TableStats
					filters={filters}
					getSampleData={getSampleTableStats}
					showSampleData={showSampleData}
					tooltip={__(
						'Track expected revenue and subscription movement ahead.',
						'sublium-subscriptions-for-woocommerce'
					)}
				/>
			</div>
		</div>
	);
};

export default UpcomingRevenueAnalytics;
