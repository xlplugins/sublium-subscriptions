import { lazy } from '@wordpress/element';

const GatewaysPage = lazy(
	() => import(/* webpackChunkName: "Gateways" */ './index')
);

const GatewaysRoutes = [
	{
		path: ['/payment-gateways'],
		render: () => <GatewaysPage />,
	},
];

export default GatewaysRoutes;
