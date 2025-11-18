/**
 * External dependencies
 */
import { get, isEmpty, pick, flow, flatMap, includes } from 'lodash';

/**
 * Wordpress dependencies
 */
import { createContext, useEffect } from '@wordpress/element';
import { decodeEntities } from 'SUBLIUM/components/utils';
import moment from 'moment';
import FkCurrencyFactory from 'SUBLIUM/components/utils/currency-factory';

export const fkSetSiteTitle = (active) => {
	const sitetitle = 'Sublium';
	document.title = active + ' ‹ ' + sitetitle;
};
export const isLite = false;
export const logo = get(sublium_app_data, 'logo');
export const getImgPath = (img) => {
	return get(sublium_app_data, 'admin_img_path') + img;
};
export const SnackBarContext = createContext(null);

export const getLinkHref = (path = '') => {
	return `admin.php?page=sublium${!isEmpty(path) ? `&path=${path}` : ''}`;
};

export const getAPINameSpace = () => {
	return get(sublium_app_data, 'api_namespace', 'sublium-admin');
};
export function useOnClickOutside(ref, handler) {
	useEffect(() => {
		const listener = (event) => {
			// Do nothing if clicking ref's element or descendent elements
			if (!ref.current || ref.current.contains(event.target)) {
				return;
			}
			handler(event);
		};
		document.addEventListener('mousedown', listener);
		document.addEventListener('touchstart', listener);
		return () => {
			document.removeEventListener('mousedown', listener);
			document.removeEventListener('touchstart', listener);
		};
	}, [ref, handler]);
}

export const getApiPath = (path) =>
	get(sublium_app_data, 'api_namespace', 'sublium-admin') + `${path}`;

export const getAclUser = () => {
	return '1';
};

export const userHasPermission = (entity = '', opertaion = '') => {
	return true;
};

export function computeSuggestionMatch(suggestion, query) {
	if (!query || isEmpty(query)) {
		return null;
	}
	const indexOfMatch = suggestion
		.toLocaleLowerCase()
		.indexOf(query.toLocaleLowerCase());

	return {
		suggestionBeforeMatch: decodeEntities(
			suggestion.substring(0, indexOfMatch)
		),
		suggestionMatch: decodeEntities(
			suggestion.substring(indexOfMatch, indexOfMatch + query.length)
		),
		suggestionAfterMatch: decodeEntities(
			suggestion.substring(indexOfMatch + query.length)
		),
	};
}

export const arrayMove = (arr, oldIndex, newIndex) => {
	// Check if indices are within bounds
	if (
		oldIndex < 0 ||
		oldIndex >= arr.length ||
		newIndex < 0 ||
		newIndex >= arr.length
	) {
		throw new Error('Indices out of range.');
	}

	// Remove the element from the old index
	const element = arr.splice(oldIndex, 1)[0];

	// Insert the element at the new index
	arr.splice(newIndex, 0, element);

	return arr;
};

export const getMoment = (datetime) => {
	return moment(
		(-1 !== datetime.indexOf('Z') ? datetime.split('Z')[0] : datetime) +
			(sublium_app_data.timezone_offset || '')
	);
};

export const planTypes = get(sublium_app_data, 'plan_type_data', {});
export const getPlanLabel = (planId) => {
	const plan = planTypes.find(
		(plan) => parseInt(plan.type) === parseInt(planId)
	);
	return get(plan, 'name', '');
};
export const subscriptionsStatuses = get(
	sublium_app_data,
	'subscription_status_data',
	{}
);

export const activityTypes = get(sublium_app_data, 'activity_types', {});
export const activityActions = get(sublium_app_data, 'activity_actions', {});

export const currentUserId = get(sublium_app_data, 'current_logged_user');

// Function to generate a random key
export const generateRandomKey = () => {
	// Generate a random string of alphabetic letters only
	const letters = Array.from({ length: 7 }, () =>
		String.fromCharCode(97 + Math.floor(Math.random() * 26))
	).join('');

	// Return the first 7 characters to ensure max length is 7
	return letters;
};

export function sortArrayByElementPosition(array, element, direction) {
	// Find the index of the specified element
	const index = array.indexOf(element);
	// If element is not in array or if index is out of range for move, return original array
	if (index === -1) {
		return array;
	}
	if (
		(direction === 'up' && index === 0) ||
		(direction === 'down' && index === array.length - 1)
	) {
		return array;
	}

	// Move element up or down
	const newArray = [...array];
	const swapIndex = direction === 'up' ? index - 1 : index + 1;

	// Swap elements
	[newArray[index], newArray[swapIndex]] = [
		newArray[swapIndex],
		newArray[index],
	];

	return newArray;
}
export const getCurrentUserName = () => {
	return get(sublium_app_data, 'user_display_name', '-');
};
export const currencyFactory = FkCurrencyFactory(sublium_app_data.currency);
export const currencySymbol = get(sublium_app_data, 'currency_symbol');

export const getFilterObject = (objArray, filterList = []) => {
	// Extract all rules from the filterList
	const rules = flatMap(filterList, 'rules');

	return flow([
		// Map to pick specific fields
		(array) => array.map((obj) => pick(obj, ['filter', 'rule', 'data'])),

		// Filter out objects based on the new criteria
		(array) =>
			array.filter((filterObj) => {
				// Find the current filter's rule based on the slug
				const currentFilter = find(rules, { slug: filterObj.filter });

				// Determine if data is required for this filter
				const isDataRequired = includes(
					currentFilter?.required,
					'data'
				);
				// Determine if data is required for this filter
				const isRuleRequired = includes(
					currentFilter?.required,
					'data'
				);

				// Apply the filtering logic
				return (
					// If data is required, ensure it's not empty; otherwise, include the object
					isDataRequired
						? !isEmpty(filterObj.data) && !isEmpty(filterObj.rule)
						: isRuleRequired
							? !isEmpty(filterObj.rule)
							: !isEmpty(filterObj.data) ||
								!isEmpty(filterObj.rule)
				);
			}),
	])(objArray);
};

export const APP_ENV = process.env.NODE_ENV;

export const calculateDelta = (primaryValue, secondaryValue) => {
	if (!Number.isFinite(primaryValue) || !Number.isFinite(secondaryValue)) {
		return 0;
	}

	if (secondaryValue === 0) {
		return Math.round(primaryValue);
	}

	return Math.round(((primaryValue - secondaryValue) / secondaryValue) * 100);
};

export const getColorScheme = (index = 0, customColors = null) => {
	// If custom colors are provided, use them
	if (customColors && Array.isArray(customColors) && customColors[index]) {
		return customColors[index];
	}

	// Default color scheme
	if (index === 0) {
		return '#09B29C';
	} else if (index === 1) {
		return '#E15334';
	} else if (index === 2) {
		return '#F5C452';
	} else if (index === 3) {
		return 'red';
	} else if (index === 4) {
		return 'brown';
	}

	// Fallback to first color if index exceeds available colors
	return customColors && customColors[0] ? customColors[0] : '#09B29C';
};

export const getStripeSettingUrl = () => {
	return get(sublium_app_data, 'stripe_setting_url', '');
};

export const downloadObjectAsJson = (exportObj, exportName) => {
	const dataStr =
		'data:text/json;charset=utf-8,' + encodeURIComponent(exportObj);
	const downloadAnchorNode = document.createElement('a');
	downloadAnchorNode.setAttribute('href', dataStr);
	downloadAnchorNode.setAttribute('download', exportName + '.json');
	document.body.appendChild(downloadAnchorNode);
	downloadAnchorNode.click();
	downloadAnchorNode.remove();
};

export const subliumNonce = () => {
	return get(sublium_app_data, 'sublium_nonce', '');
};

export const getAjaxUrl = () => {
	return get(sublium_app_data, 'ajax_url', '');
};

export const getAjaxNonce = () => {
	return get(sublium_app_data, 'ajax_nonce', '');
};

export const getUpdatesNonce = () => {
	return get(sublium_app_data, 'updates_nonce', '');
};

export const SUBSCRIPTION_STATUS = get(
	sublium_app_data,
	'subscription_statuses',
	{}
);

export const PRODUCT_PLACEHOLDER_IMAGE = getImgPath(
	'/product-image-placeholder.png'
);

export const attachEnterEvent = (callback) => {
	return callback
		? {
				onKeyDown: (e) => {
					if (e.key === 'Enter') {
						callback();
					}
				},
			}
		: null;
};

export function scrollToElement(elementSelector, wrapperSelector, margin = 0) {
	const wrapper = wrapperSelector
		? document.querySelector(wrapperSelector)
		: document.body;

	const targetElement = document.querySelector(elementSelector);

	if (wrapper && targetElement) {
		// For body scrolling
		if (wrapper === document.body) {
			window.scrollTo({
				top:
					targetElement.getBoundingClientRect().top +
					window.pageYOffset -
					margin,
				behavior: 'smooth',
			});
		} else {
			// For other container scrolling
			wrapper.scrollTo({
				top: targetElement.offsetTop - wrapper.offsetTop,
				behavior: 'smooth',
			});
		}
	}
}

export const getOrderStatus = (status = '') => {
	return get(sublium_app_data, `order_statuses.wc-${status}`);
};

export function scrollToTop(margin = 0) {
	window.scrollTo({
		top: margin,
		behavior: 'smooth',
	});
}

export * from './action-list';
export * from './date';
export * from './links';
export * from './constants';
export * from './email-editor';
export * from './csv-export';

export const isSettingEnabled = (settingKey) => {
    return !! get(sublium_app_data, `sublium_global_settings.${settingKey}`, false);
};

export const isValidEmail = (value) => {
	const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
	return emailRegex.test(value.trim());
};

export const isSandboxMode = () => {
	return get(sublium_app_data, 'is_sandbox_mode') || isSettingEnabled('is_sandbox_enabled');
};

export const supportedTaxonomies = get(sublium_app_data, 'supported_taxonomies', {});
