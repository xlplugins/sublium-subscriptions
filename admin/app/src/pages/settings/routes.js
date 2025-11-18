import { lazy } from '@wordpress/element';

const SettingsPage = lazy(
	() => import(/* webpackChunkName: "Settings" */ './index')
);

const SettingsRoutes = [
	{
		path: [
			'/settings',
			'/settings/:section/',
			'/settings/:section/:id/',
			'/settings/:section/:id/:subTab/',
		],
		render: () => <SettingsPage />,
	},
];

export default SettingsRoutes;
