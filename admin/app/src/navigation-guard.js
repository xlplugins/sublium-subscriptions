/**
 * External dependencies
 */
import { isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import {
	useEffect,
	useCallback,
	useRef,
	useState,
	createContext,
} from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { getHistory, updateQueryString } from './packages/navigation';
import {
	ConfirmationDispatchers,
	ConfirmationSelectors,
} from './store/features/confirmation';
import FkConfirmationModal from 'SUBLIUM/pages/components/confirmation-modal';

const NavigationGuard = ({ children }) => {
	const location = window.location;
	const history = getHistory();
	const { setConfirmationData } = ConfirmationDispatchers();
	const { confirmationData } = ConfirmationSelectors();

	const [pendingNavigation, setPendingNavigation] = useState(null);
	const [hasUnsavedChanges, setHasUnsavedChanges] = useState(false);
	const [guardedComponentId, setGuardedComponentId] = useState(null);
	const clearPendingNavigation = () => {
		setPendingNavigation(null);
		setHasUnsavedChanges(false);
		setGuardedComponentId(null);
	};
	const unblockRef = useRef(null);
	const lastLocationKey = useRef(location.key);
	const saveActionRef = useRef(null);
	const isPopState = useRef(false);

	const handleNavigation = useCallback(
		(nextLocation) => {
			const nextSearchParams = new URLSearchParams(
				nextLocation.location.search
			);

			const currentSearchParams = new URLSearchParams(location.search);

			const nextPathname = nextSearchParams.get('path');
			const currentPathname = currentSearchParams.get('path');

			if (hasUnsavedChanges && nextPathname !== currentPathname) {
				setPendingNavigation({
					href: nextPathname,
					isExternal: false,
					isPop: isPopState.current,
				});
				isPopState.current = false;
				return false;
			}
			return true;
		},
		[hasUnsavedChanges, location.href]
	);

	const handleLinkClick = useCallback(
		(event) => {
			if (!hasUnsavedChanges) return;

			if (
				guardedComponentId &&
				event.target.closest(`#${guardedComponentId}`)
			) {
				return;
			}

			const target = event.target.closest('a');
			if (!target) return;

			const href = target.getAttribute('href');
			const isExternalLink =
				href && !href.startsWith('/') && !href.startsWith('#');
			const targetAttr = target.getAttribute('target');

			if (isExternalLink && targetAttr === '_blank') return;

			if (isExternalLink || (href && href !== location.pathname)) {
				event.preventDefault();
				setPendingNavigation({
					href,
					isExternal: isExternalLink,
					isPop: false,
				});
			}
		},
		[hasUnsavedChanges, location.pathname, guardedComponentId]
	);
	useEffect(() => {
		const handlePopState = () => {
			isPopState.current = true;
		};

		window.addEventListener('popstate', handlePopState);
		document.body.addEventListener('click', handleLinkClick, true);

		return () => {
			window.removeEventListener('popstate', handlePopState);
			document.body.removeEventListener('click', handleLinkClick, true);
		};
	}, [handleLinkClick]);

	useEffect(() => {
		if (unblockRef.current) {
			unblockRef.current();
		}

		if (hasUnsavedChanges) {
			unblockRef.current = history.block(handleNavigation);
		} else {
			unblockRef.current = null;
		}

		return () => {
			if (unblockRef.current) {
				unblockRef.current();
			}
		};
	}, [history, handleNavigation, hasUnsavedChanges]);

	useEffect(() => {
		if (location.key !== lastLocationKey.current) {
			lastLocationKey.current = location.key;
			clearPendingNavigation();
		}
	}, [location]);

	useEffect(() => {
		if (pendingNavigation && hasUnsavedChanges) {
			setConfirmationData({
				title: {
					name: __('Save Changes', 'sublium-subscriptions-for-woocommerce'),
				},
				description: __(
					'Looks like you have made changes. Do you want to save these changes before you leave?',
					'sublium-subscriptions-for-woocommerce'
				),
				confirmBtn: __('Save', 'sublium-subscriptions-for-woocommerce'),
				cancelBtn: __('Cancel', 'sublium-subscriptions-for-woocommerce'),
				isDelete: false,
				key: 'navigation_guard',
			});
		} else if (
			!isEmpty(confirmationData) ||
			confirmationData?.key === 'navigation_guard'
		) {
			setConfirmationData({});
		}
	}, [pendingNavigation]);

	const handleCancel = () => {
		clearPendingNavigation();
		setTimeout(() => {
			unblockRef.current?.();
			if (pendingNavigation.isExternal) {
				window.location.href = pendingNavigation.href;
			} else if (pendingNavigation.isPop) {
				history.goBack();
			} else {
				updateQueryString({}, pendingNavigation.href, {});
			}
		});
	};

	const setIsSaving = (value) => {
		setConfirmationData({ ...confirmationData, isLoading: value });
	};

	const handleConfirm = async () => {
		if (saveActionRef.current) {
			setIsSaving(true);
			try {
				await saveActionRef.current();
				setIsSaving(false);
				clearPendingNavigation();
				setTimeout(() => {
					unblockRef.current?.();
					if (pendingNavigation) {
						if (pendingNavigation.isExternal) {
							window.location.href = pendingNavigation.href;
						} else if (pendingNavigation.isPop) {
							history.goBack();
						} else {
							updateQueryString({}, pendingNavigation.href, {});
						}
					}
				});
			} catch (error) {
				console.log('Save failed:', error);
				setConfirmationData({});
				// Handle save error here
			}
		}
	};
	const registerSaveAction = (saveAction) => {
		saveActionRef.current = saveAction;
	};

	const contextValue = {
		pendingNavigation,
		setPendingNavigation,
		hasUnsavedChanges,
		setHasUnsavedChanges,
		guardedComponentId,
		setGuardedComponentId,
		clearPendingNavigation,
		onSave: handleConfirm,
		registerSaveAction,
	};

	return (
		<NavigationGuardContext.Provider value={contextValue}>
			{children}
			{confirmationData?.key === 'navigation_guard' && (
				<FkConfirmationModal
					onClose={handleCancel}
					onConfirm={handleConfirm}
				/>
			)}
		</NavigationGuardContext.Provider>
	);
};

export const NavigationGuardContext = createContext({});

export default NavigationGuard;
