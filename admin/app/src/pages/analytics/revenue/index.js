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
import { fkSetSiteTitle, getProLink } from 'SUBLIUM/utils';
import PageHeader from '../../components/header';
import { getChartData } from './utils';
import AnalyticsTiles from '../../components/analytics/tiles';
import Chart from '../../components/analytics/chart';
import TableStats from './table-stats';
import useFilters from '../../components/analytics/useFilters';
import {
	generateSampleMetrics,
	getSampleChartData,
	getSampleTableData,
} from './sample-data';
import { SampleDataNotice } from 'SUBLIUM/components';
const RevenueAnalytics = () => {
	const title = __('Subscriptions', 'sublium-subscriptions-for-woocommerce');
	const { filters, renderFilters } = useFilters();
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
					'The analytics shown below are sample data for demonstration purposes. Upgrade to Pro to view your actual Subscription analytics.',
					'sublium-subscriptions-for-woocommerce'
				)}
				proLink={getProLink(['Analytics', 'Revenue', 'Sample', 'Notice'])}
			/>
			<div className="fk-relative">
				{renderFilters()}
				<AnalyticsTiles
					filters={filters}
					page="revenue"
					section="overview"
					getSampleData={generateSampleMetrics}
					showSampleData={showSampleData}
					placeholderCount={11}
					tooltip={__(
						'Get a clear view of your subscription activity.',
						'sublium-subscriptions-for-woocommerce'
					)}
				/>
				<Chart
					filters={filters}
					title={__('Subscription Trend', 'sublium-subscriptions-for-woocommerce')}
					page="revenue"
					section="performance"
					getChartData={getChartData}
					getSampleData={getSampleChartData}
					showSampleData={showSampleData}
					tooltip={__(
						'Track how your subscriptions grow over time.',
						'sublium-subscriptions-for-woocommerce'
					)}
					isCurrency={false}
				/>
				<TableStats
					filters={filters}
					getSampleData={getSampleTableData}
					showSampleData={showSampleData}
					tooltip={__(
						'View total earnings and subscriptions in one place.',
						'sublium-subscriptions-for-woocommerce'
					)}
				/>
			</div>
		</div>
	);
};

export default RevenueAnalytics;
