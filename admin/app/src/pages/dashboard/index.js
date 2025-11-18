/**
 * Wordpress dependencies
 */
import { useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import { MenuDispatchers } from 'SUBLIUM/store/features/menu';
import { fkSetSiteTitle } from 'SUBLIUM/utils';
import AnalyticsTiles from '../components/analytics/tiles';
import Chart from '../components/analytics/chart';
import { getChartData } from './utils';
import RecentSubscriptions from './recent-subscriptions';
import ConversionActivity from './conversion-activity';
import { useOnboardingBanner } from 'SUBLIUM/hooks';
import { FKOnboardingBanner } from 'SUBLIUM/components';
const title = __('Dashboard', 'sublium-subscriptions-for-woocommerce');
const staticFilters = [];
const Dashboard = () => {
	const { setActive } = MenuDispatchers();

	const bannerData = useOnboardingBanner();

	useEffect(() => {
		fkSetSiteTitle(title);
		setActive('dashboard');
	}, []);

	const renderOnboardingBanner = () => {
		return <FKOnboardingBanner {...bannerData} />;
	};

	return (
		<div className="fk-dashboard">
			{renderOnboardingBanner()}
			<AnalyticsTiles
				filters={staticFilters}
				page="dashboard"
				section="overview"
				title={__('Overview', 'sublium-subscriptions-for-woocommerce')}
				showSampleData={false}
			/>
			<AnalyticsTiles
				filters={staticFilters}
				page="dashboard"
				section="today"
				title={__("Today's", 'sublium-subscriptions-for-woocommerce')}
				showSampleData={false}
			/>
			<div className="fk-dashboard__bottom-section">
				<div>
					<Chart
						filters={staticFilters}
						title={__('Subscriptions', 'sublium-subscriptions-for-woocommerce')}
						page="dashboard"
						section="performance"
						getChartData={getChartData}
						showIntervals={false}
						isCurrency={false}
						customColors={['#09B29C', '#B68F40', '#E15334']}
						showSampleData={false}
					/>
					<RecentSubscriptions />
				</div>
				<ConversionActivity />
			</div>
		</div>
	);
};

export default Dashboard;
