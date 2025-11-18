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
import useFilters from '../../components/analytics/useFilters';
import {
	generateSampleMetrics,
	getSampleChartData,
} from './sample-data';
import { SampleDataNotice } from 'SUBLIUM/components';
const ChurnAnalytics = () => {
	const title = __('Churn', 'sublium-subscriptions-for-woocommerce');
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
					'The analytics shown below are sample data for demonstration purposes. Upgrade to Pro to view your actual Churn analytics.',
					'sublium-subscriptions-for-woocommerce'
				)}
				proLink={getProLink(['Analytics', 'Churn', 'Sample', 'Notice'])}
			/>
			<div className="fk-relative">
				{renderFilters()}
				<AnalyticsTiles
					filters={filters}
					page="churn"
					section="overview"
					getSampleData={generateSampleMetrics}
					showSampleData={showSampleData}
					placeholderCount={15}
					tooltip={__(
						'Get a quick view of your total churn rate and lost subscribers.',
						'sublium-subscriptions-for-woocommerce'
					)}
				/>
				<Chart
					filters={filters}
					title={__('Churn Performance', 'sublium-subscriptions-for-woocommerce')}
					page="churn"
					section="performance"
					getChartData={getChartData}
					getSampleData={getSampleChartData}
					showSampleData={showSampleData}
					tooltip={__(
						'Track how your churn rate changes over time.',
						'sublium-subscriptions-for-woocommerce'
					)}
					isCurrency={false}
				/>
			</div>
		</div>
	);
};

export default ChurnAnalytics;
