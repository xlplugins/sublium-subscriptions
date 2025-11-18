import { lazy } from '@wordpress/element';

const IntegrationsPage = lazy(
	() => import(/* webpackChunkName: "Integrations" */ './index')
);

const IntegrationsRoutes = [
	{
		path: ['/integrations'],
		render: () => <IntegrationsPage />,
	},
];

export default IntegrationsRoutes;
