import { lazy } from '@wordpress/element';

const AnalyticsPage = lazy(
	() => import(/* webpackChunkName: "Analytics" */ './index')
);

const AnalyticsRoutes = [
	{
		path: ['/analytics', '/analytics/:tab', '/analytics/:tab/:subTab'],
		render: () => <AnalyticsPage />,
	},
];

export default AnalyticsRoutes;
