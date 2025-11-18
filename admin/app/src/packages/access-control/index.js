/**
 * Wordpress dependencies
 */
import { createContext, useMemo } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { APP_STATE } from './constants';

/**
 * Exports
 */
export * from './constants';
export { default as useHeaderNotice } from './use-header-notice';
export { default as useAccessControl } from './use-access-control';

export const AccessControlContext = createContext(null);

export const AccessControlProvider = ({ children }) => {
	const accessControl = useMemo(() => {
		// Lite version only - simplified access control
		return {
			appState: APP_STATE.LITE,
			isProFeature: false,
			isLite: true,
			isExpired: false,
			activationDate: '',
			expiryDate: null,
			isPro: false,
			extendedExpiryDate: null,
		};
	}, []);

	return (
		<AccessControlContext.Provider value={accessControl}>
			{children}
		</AccessControlContext.Provider>
	);
};
