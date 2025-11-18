/**
 * External dependencies
 */
import { Switch, Route, Redirect } from 'react-router-dom';

/**
 * Wordpress dependencies
 */
import { Suspense } from '@wordpress/element';

/**
 * Internal dependencies
 */
import PlansRoutes from 'SUBLIUM/pages/plans/routes';
import SubscriptionsRoutes from 'SUBLIUM/pages/subscriptions/routes';
import SettingsRoutes from 'SUBLIUM/pages/settings/routes';
import AnalyticsRoutes from 'SUBLIUM/pages/analytics/routes';
import GatewaysRoutes from 'SUBLIUM/pages/gateways/routes';
import WizardRoutes from 'SUBLIUM/pages/wizard/routes';
import { showSubliumWizard } from 'SUBLIUM/components/utils';
import { getLinkHref } from 'SUBLIUM/utils';
import DashboardRoutes from 'SUBLIUM/pages/dashboard/routes';

const ERROR404 = () => '';

const showWizard = showSubliumWizard();
const AppRoutes = () => {
	const allRouteList = [
		...DashboardRoutes,
		...PlansRoutes,
		...SettingsRoutes,
		...AnalyticsRoutes,
		...SubscriptionsRoutes,
		...GatewaysRoutes,
	];

	const renderRoutes = () => {
		const routes = showWizard ? WizardRoutes : allRouteList;
		return (
			<>
				{routes.map((route, indexKey) => (
					<Route
						key={indexKey}
						exact
						path={route.path}
						render={route.render}
					/>
				))}
				{showWizard ? (
					<Route
						render={() => (
							<Redirect to={getLinkHref('/user-setup')} />
						)}
					/>
				) : (
					<Route
						path={'/user-setup'}
						render={() => <Redirect to={getLinkHref('/plans')} />}
					/>
				)}
			</>
		);
	};

	return (
		<Suspense fallback={<ERROR404 />}>
			<Switch>
				{renderRoutes()}
				<Route component={() => '404'} />
			</Switch>
		</Suspense>
	);
};

export default AppRoutes;
