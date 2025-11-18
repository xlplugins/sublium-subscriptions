/**
 * External dependencies
 */
import { stringify } from 'qs';
import apiFetch from '@wordpress/api-fetch';

/**
 * Wordpress dependencies
 */
import { addQueryArgs } from '@wordpress/url';
import { __ } from '@wordpress/i18n';
import { getAclUser, getAPINameSpace, getAjaxUrl, getAjaxNonce } from 'SUBLIUM/utils';
import { isArray, isEmpty } from 'lodash';

/**
 * Internal dependencies
 */

export const apiService = async (
	path,
	method = 'GET',
	body = null,
	queryParam,
	headers = {},
	signal,
	slug = ''
) => {
	if (slug === '') {
		slug = getAPINameSpace();
	}

	// if (queryParam && queryParam.acl) {
	// 	queryParam.acl.users = getAclUser();
	// }
	// if (body !== null && body.acl) {
	// 	body.acl.users = getAclUser();
	// }
	// if (body !== null) {
	// 	body.users = '';
	// }
	try {
		const response = await apiFetch({
			path: addQueryArgs(slug + path, queryParam),
			method,
			data: body ? removeEmptyKeys(body) : undefined,
			signal,
			headers: {
				...headers,
			},
		});
		if (response.code !== 200) {
			throw new Error(
				response.message || __('Something went wrong', 'sublium-subscriptions-for-woocommerce')
			);
		}
		return response.data;
	} catch (error) {
		throw new Error(error.message || 'Something went wrong');
	}
};

const removeEmptyKeys = (obj) => {
	const newObj = {};
	Object.keys(obj).forEach((key) => {
		if (
			obj[key] !== '' &&
			obj[key] !== null &&
			!(isArray(obj[key]) && isEmpty(obj[key]))
		) {
			newObj[key] = obj[key];
		}
	});
	return newObj;
};

export const getApiParams = (params) =>
	stringify(params, { addQueryPrefix: true });

/**
 * WordPress AJAX service for plugin management
 *
 * @param {string} action - AJAX action name
 * @param {Object} data - Data to send
 * @returns {Promise} Promise that resolves with response data
 */
export const ajaxService = async (action, data = {}) => {
	const formData = new FormData();
	formData.append('action', action);
	formData.append('nonce', getAjaxNonce());

	// Add all data fields to FormData
	Object.keys(data).forEach((key) => {
		if (data[key] !== null && data[key] !== undefined) {
			formData.append(key, data[key]);
		}
	});

	try {
		const response = await fetch(getAjaxUrl(), {
			method: 'POST',
			body: formData,
			credentials: 'same-origin',
		});

		const result = await response.json();

		if (!result.success) {
			throw new Error(
				result.data?.message || __('Something went wrong', 'sublium-subscriptions-for-woocommerce')
			);
		}

		return result.data;
	} catch (error) {
		throw new Error(error.message || 'Something went wrong');
	}
};
