import { lazy } from '@wordpress/element';

const SubscriptionsPage = lazy(
	() => import(/* webpackChunkName: "Subscriptions" */ './index')
);

const SubscriptionsRoutes = [
	{
		path: [
			'/subscriptions',
			'/subscriptions/:tab',
			'/subscriptions/:tab/:id',
			'/subscriptions/:tab/:id/:action',
		],
		render: () => <SubscriptionsPage />,
	},
];

export default SubscriptionsRoutes;
