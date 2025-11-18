/**
 * External dependencies
 */
import { Switch, Route, useParams } from 'react-router-dom';
import { useEffect } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import RevenueAnalytics from './revenue';
import AnalyticsSidebar from './sidebar';
import ChurnAnalytics from './churn';
import SubscribersAnalytics from './subscribers';
import UpcomingRevenueAnalytics from './upcoming-revenue';
import { MenuDispatchers } from 'SUBLIUM/store/features/menu';
import Mrr from './mrr';
import Arr from './arr';

const Analytics = () => {
	const { tab } = useParams();
	const { setActive } = MenuDispatchers();

	useEffect(() => {
		setActive('analytics');
	}, []);

	return (
		<div className="fk-analytics">
			<AnalyticsSidebar
				tab={tab}
				content={
					<Switch>
						<Route
							path={['/analytics', '/analytics/subscriptions']}
							exact
							render={() => <RevenueAnalytics />}
						/>
						<Route
							path={['/analytics/mrr']}
							exact
							render={() => <Mrr />}
						/>
						<Route
							path={['/analytics/arr']}
							exact
							render={() => <Arr />}
						/>
						<Route
							path={['/analytics/upcoming-revenue']}
							exact
							render={() => <UpcomingRevenueAnalytics />}
						/>
						<Route
							path={['/analytics/churn', '/analytics/churn/:tab']}
							exact
							render={() => <ChurnAnalytics />}
						/>
						<Route
							path={['/analytics/subscribers']}
							exact
							render={() => <SubscribersAnalytics />}
						/>
					</Switch>
				}
			/>
		</div>
	);
};

export default Analytics;
