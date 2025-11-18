/**
 * External dependencies
 */
import { get, isEmpty } from 'lodash';

/**
 * Internal dependencies
 */
import { createApiReducer } from '../redux/reducerFactory';
import GetDispatchers from '../redux/dispatchers';
import GetSelectors from '../redux/selectors';
import { apiService } from 'SUBLIUM/api/apiServices';

const feature = 'rules';

const rulesReducer = createApiReducer(feature, [], {
	// Store rules data by context (subscriptions, automations, etc.)
	contexts: {},
});

export default rulesReducer;

export const RulesSelectors = () => {
	const { getStateProp } = GetSelectors(feature);
	return {
		getAllContexts: getStateProp('contexts') || {},
		getContextData: (context) =>
			getStateProp(`contexts.${context}`) || {
				data: null,
				loading: false,
				error: null,
				rules: {},
				getReadableTexts: () => [],
			},
		isContextLoading: (context) =>
			getStateProp(`contexts.${context}.loading`) || false,
		getContextError: (context) =>
			getStateProp(`contexts.${context}.error`) || null,
		getContextRules: (context) =>
			getStateProp(`contexts.${context}.rules`) || {},
		getContextRawData: (context) =>
			getStateProp(`contexts.${context}.data`) || [],
		getReadableTexts: (context) => {
			const readableTextsFn = getStateProp(
				`contexts.${context}.getReadableTexts`
			);
			return readableTextsFn || (() => []);
		},
	};
};

export const RulesDispatchers = () => {
	const { setStateProp, state } = GetDispatchers(feature);

	const setContextLoading = (context, loading) => {
		const contextData = get(state, `contexts.${context}`, {
			data: null,
			loading: false,
			error: null,
			rules: {},
			getReadableTexts: () => [],
		});
		setStateProp(`contexts.${context}`, {
			...contextData,
			loading,
		});
	};

	const setContextError = (context, error) => {
		const contextData = get(state, `contexts.${context}`, {
			data: null,
			loading: false,
			error: null,
			rules: {},
			getReadableTexts: () => [],
		});
		setStateProp(`contexts.${context}`, {
			...contextData,
			error,
			loading: false,
		});
	};

	const setContextData = (context, data, rules, getReadableTexts) => {
		setStateProp(`contexts.${context}`, {
			data,
			rules,
			getReadableTexts,
			loading: false,
			error: null,
		});
	};

	const fetchRulesForContext = async (context, params = {}) => {
		setContextLoading(context, true);

		try {
			// Determine API endpoints based on context
			let api = '';
			let suggestionApi = '';

			switch (context) {
				case 'subscriptions':
				default:
					api = '/v1/rules';
					suggestionApi = '/v1/rules';
					break;
			}

			const response = await apiService(api, 'GET');

			if (!response || !response.items) {
				throw new Error(response?.message || 'Unable to load rules');
			}

			const rulesData = response.items;

			// Process rules data (this will be done in the hook)
			setContextData(context, rulesData, {}, () => []);

			return rulesData;
		} catch (error) {
			setContextError(context, error);
			throw error;
		}
	};

	const setSampleDataForContext = (
		context,
		data,
		rules,
		getReadableTexts
	) => {
		setContextData(context, data, rules, getReadableTexts);
	};

	const clearContext = (context) => {
		const contexts = { ...get(state, 'contexts', {}) };
		delete contexts[context];
		setStateProp('contexts', contexts);
	};

	const clearAllContexts = () => {
		setStateProp('contexts', {});
	};

	return {
		fetchRulesForContext,
		setSampleDataForContext,
		setContextLoading,
		setContextError,
		setContextData,
		clearContext,
		clearAllContexts,
	};
};
