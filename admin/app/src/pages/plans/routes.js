import { lazy } from '@wordpress/element';

const PlansPage = lazy(() => import(/* webpackChunkName: "Plans" */ './index'));

const PlansRoutes = [
	{
		path: ['/plans', '/plans/:id', '/plans/:id/:tab'],
		render: () => <PlansPage />,
	},
];

export default PlansRoutes;
