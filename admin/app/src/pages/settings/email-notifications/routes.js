import { lazy } from '@wordpress/element';

const NotificationsPage = lazy(
	() => import(/* webpackChunkName: "Notifications" */ './index')
);

const NotificationsRoutes = [
	{
		path: ['/notifications', '/notifications/:id/'],
		render: () => <NotificationsPage />,
	},
];

export default NotificationsRoutes;
