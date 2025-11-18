/**
 * External dependencies
 */
import { Provider } from 'react-redux';
import { Router } from 'react-router-dom';

/**
 * Wordpress dependencies
 */
import { createRoot, render, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import '@wordpress/block-library';
/**
 * Internal dependencies
 */

import './style.scss';
import store from './store/index';
import { getHistory } from 'SUBLIUM/packages/navigation';
import AppRoutes from 'SUBLIUM/routes';
import AppHeaderMenu from './headerMenu';
import { Snackbar } from './components/snackbar';
import { SnackBarContext } from './components/utils';
import NavigationGuard from './navigation-guard';
import ErrorBoundary from './error-boundary';
import ToastMessages from './components/toast-messages';
import { useNotifications, useToastMessages } from './hooks';
import useUpgradeProModal from 'SUBLIUM/hooks/use-upgrade-pro-modal';

const RenderToastMessages = () => {
	const { renderingProps } = useToastMessages();
	return <ToastMessages {...renderingProps} />;
};

const RenderUpgradeProModal = () => {
	const { renderUpgradeProModal } = useUpgradeProModal();
	return renderUpgradeProModal();
};

const RenderNotifications = () => {
	const { renderNotification } = useNotifications();
	return renderNotification();
};

export const App = () => {
	const [snackbarData, setSnackbarData] = useState({});

	return (
		<ErrorBoundary>
			<Provider store={store}>
				<NavigationGuard>
					<SnackBarContext.Provider
						value={{ snackbarData, setSnackbarData }}
					>
						<AppHeaderMenu />
						<RenderNotifications />
						<div className="sublium-container">
							<AppRoutes />
						</div>
					</SnackBarContext.Provider>
					<Snackbar data={snackbarData} />
					<RenderUpgradeProModal />
					<RenderToastMessages />
				</NavigationGuard>
			</Provider>
		</ErrorBoundary>
	);
};

// Custom middleware to add headers for cache control
const cacheControlMiddleware = (options, next) => {
	const { headers = {} } = options;
	options.headers = {
		...headers,
		'Cache-Control': 'no-cache, must-revalidate, max-age=0',
	};
	return next(options);
};

// Middleware to convert 'PATCH', 'PUT', 'DELETE' requests to POST with a custom query parameter
const overrideMethodMiddleware = (options, next) => {
	if (
		options.method &&
		['PATCH', 'PUT', 'DELETE'].includes(options.method.toUpperCase())
	) {
		// Modify requests to use POST with a _method=${options.method} query parameter
		const urlParams = new URLSearchParams(options.path.split('?')[1] || '');
		urlParams.append('_method', options.method);

		const path = options.path.split('?')[0] + '?' + urlParams.toString();

		return next({
			...options,
			method: 'POST',
			path,
		});
	}

	// For all other requests, proceed as normal
	return next(options);
};

// Apply the middlewares in sequence
apiFetch.use(cacheControlMiddleware);
apiFetch.use(overrideMethodMiddleware);
if (createRoot) {
	const root = createRoot(document.getElementById('sublium'));
	root.render(
		<Router history={getHistory()}>
			<App />
		</Router>
	);
	window.__SUBLIUM_WCS_ROOT = root;
	window.__SUBLIUM_WCS_RELOAD_APP = () => {
		try {
			window.__SUBLIUM_WCS_ROOT.unmount();
		} catch (e) {}
		const container = document.getElementById('sublium');
		const newRoot = createRoot(container);
		window.__SUBLIUM_WCS_ROOT = newRoot;
		newRoot.render(
			<Router history={getHistory()}>
				<App />
			</Router>
		);
	};
} else {
	render(
		<Router history={getHistory()}>
			<App />
		</Router>,
		document.getElementById('sublium')
	);
	window.__SUBLIUM_WCS_RELOAD_APP = () => {
		render(
			<Router history={getHistory()}>
				<App />
			</Router>,
			document.getElementById('sublium')
		);
	};
}

/**
 * Decode and clean URL on page load
 */
(() => {
	const encodedURL = window.location.href;
	const decodedURL = decodeURIComponent(encodedURL);
	window.history.replaceState('', '', decodedURL);
})();
