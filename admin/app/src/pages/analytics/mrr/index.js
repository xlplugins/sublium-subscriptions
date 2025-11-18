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
import useFilters from '../../components/analytics/useFilters';
import { fkSetSiteTitle, getProLink } from 'SUBLIUM/utils';
import AnalyticsTiles from '../../components/analytics/tiles';
import Chart from '../../components/analytics/chart';
import { getChartData } from './utils';
import TableStats from './table-stats';
import {
	getMrrSampleMetrics,
	getSampleChartData,
	getSampleTableStats,
} from './sample-data';
import PageHeader from 'SUBLIUM/pages/components/header';
import { SampleDataNotice } from 'SUBLIUM/components';

const Mrr = () => {
	const title = __('Monthly Recurring Revenue', 'sublium-subscriptions-for-woocommerce');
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
					'The analytics shown below are sample data for demonstration purposes. Upgrade to Pro to view your actual Monthly Recurring Revenue analytics.',
					'sublium-subscriptions-for-woocommerce'
				)}
				proLink={getProLink(['Analytics', 'MRR', 'Sample', 'Notice'])}
			/>
			<div className="fk-relative">
				{renderFilters()}
				<AnalyticsTiles
					filters={filters}
					page="mrr"
					section="overview"
					getSampleData={getMrrSampleMetrics}
					showSampleData={showSampleData}
					placeholderCount={6}
					tooltip={__(
						'View how much revenue is scheduled to come in.',
						'sublium-subscriptions-for-woocommerce'
					)}
				/>
				<Chart
					filters={filters}
					title={__('MRR Performance', 'sublium-subscriptions-for-woocommerce')}
					page="mrr"
					section="performance"
					getChartData={getChartData}
					getSampleData={getSampleChartData}
					showSampleData={showSampleData}
					tooltip={__(
						'Track changes in your monthly recurring revenue over time.',
						'sublium-subscriptions-for-woocommerce'
					)}
				/>
				{/*<TableStats*/}
				{/*	filters={filters}*/}
				{/*	getSampleData={getSampleTableStats}*/}
				{/*	showSampleData={showSampleData}*/}
				{/*	tooltip={__(*/}
				{/*		'Lorem Ipsum is simply dummy text of the printing and typesetting industry.',*/}
				{/*		'sublium-subscriptions-for-woocommerce'*/}
				{/*	)}*/}
				{/*/>*/}
			</div>
		</div>
	);
};

export default Mrr;
