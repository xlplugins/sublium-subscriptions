import { lazy } from '@wordpress/element';

const DashboardPage = lazy(
	() => import(/* webpackChunkName: "Dashboard" */ '.')
);

const DashboardRoutes = [
	{
		path: ['/', '/dashboard'],
		render: () => <DashboardPage />,
	},
];

export default DashboardRoutes;
