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
const SubscribersAnalytics = () => {
	const title = __('Subscribers', 'sublium-subscriptions-for-woocommerce');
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
					'The analytics shown below are sample data for demonstration purposes. Upgrade to Pro to view your actual Subscriber analytics.',
					'sublium-subscriptions-for-woocommerce'
				)}
				proLink={getProLink(['Analytics', 'Subscribers', 'Sample', 'Notice'])}
			/>
			<div className="fk-relative">
				{renderFilters()}
				<AnalyticsTiles
					filters={filters}
					page="subscribers"
					section="overview"
					getSampleData={generateSampleMetrics}
					showSampleData={showSampleData}
					tooltip={__(
						'See your total subscribers and their activity at a glance.',
						'sublium-subscriptions-for-woocommerce'
					)}
				/>
				<Chart
					filters={filters}
					title={__('Performance', 'sublium-subscriptions-for-woocommerce')}
					page="subscribers"
					section="performance"
					getChartData={getChartData}
					getSampleData={getSampleChartData}
					isCurrency={false}
					showSampleData={showSampleData}
					tooltip={__(
						'Check how your subscribers perform across active, new, paused, resumed, and churned states.',
						'sublium-subscriptions-for-woocommerce'
					)}
				/>
				{/*<TableStats*/}
				{/*	filters={filters}*/}
				{/*	getSampleData={getSampleTableData}*/}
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

export default SubscribersAnalytics;
