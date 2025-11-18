/**
 * External dependencies
 */
import { cloneDeep, forEach, reject } from 'lodash';

/**
 * Recursively processes form fields to remove specific fields and enable sliding cart fields
 * @param {Object} fields - The fields object to process
 * @param {string} fieldKeyToRemove - The key of the field to remove (e.g., 'sliding_cart_notice')
 * @param {string} fieldPrefixToEnable - The prefix of fields to enable (e.g., 'sliding_cart')
 * @returns {Object|null} - The processed fields object or null if input is invalid
 */
export const processFormFields = (
	fields,
	fieldKeyToRemove = 'sliding_cart_notice',
	fieldPrefixToEnable = 'sliding_cart'
) => {
	try {
		// Safety check: ensure fields exists and is not null/undefined
		if (!fields || typeof fields !== 'object') {
			console.log(
				'Fields object is not valid, skipping form field processing'
			);
			return null;
		}

		const newFields = cloneDeep(fields);

		// Recursive function to process all fields in the nested structure
		const processFields = (obj) => {
			try {
				// Safety check: ensure obj is not null/undefined
				if (!obj) {
					return;
				}

				if (Array.isArray(obj)) {
					// If it's an array, process each item safely
					obj.forEach((item) => {
						if (item) {
							processFields(item);
						}
					});
				} else if (obj && typeof obj === 'object') {
					// If it's an object, check for fields array
					if (obj.fields && Array.isArray(obj.fields)) {
						try {
							// Remove the specified field
							if (fieldKeyToRemove) {
								obj.fields = reject(obj.fields, {
									key: fieldKeyToRemove,
								});
							}

							// Enable fields with the specified prefix
							if (fieldPrefixToEnable) {
								forEach(obj.fields, (field) => {
									if (
										field &&
										typeof field === 'object' &&
										field.key &&
										typeof field.key === 'string' &&
										field.key.startsWith(
											fieldPrefixToEnable
										)
									) {
										field.disabled = false;
									}
								});
							}
						} catch (fieldError) {
							console.log(
								'Error processing fields array:',
								fieldError
							);
						}
					}

					// Recursively process all object properties safely
					try {
						Object.values(obj).forEach((value) => {
							if (value !== null && value !== undefined) {
								processFields(value);
							}
						});
					} catch (recursionError) {
						console.log(
							'Error during recursive processing:',
							recursionError
						);
					}
				}
			} catch (processError) {
				console.log('Error in processFields function:', processError);
			}
		};

		// Process the entire fields structure
		processFields(newFields);

		return newFields;
	} catch (error) {
		console.log('Error processing form fields:', error);
		return null;
	}
};

/**
 * Specifically processes sliding cart fields after FunnelKit Cart plugin activation
 * @param {Object} fields - The fields object to process
 * @returns {Object|null} - The processed fields object or null if input is invalid
 */
export const processSlidingCartFields = (fields) => {
	return processFormFields(fields, 'sliding_cart_notice', 'sliding_cart');
};

/**
 * Generic function to remove a specific field from form fields structure
 * @param {Object} fields - The fields object to process
 * @param {string} fieldKey - The key of the field to remove
 * @returns {Object|null} - The processed fields object or null if input is invalid
 */
export const removeFieldFromFormFields = (fields, fieldKey) => {
	return processFormFields(fields, fieldKey, null);
};

/**
 * Generic function to enable fields with a specific prefix
 * @param {Object} fields - The fields object to process
 * @param {string} fieldPrefix - The prefix of fields to enable
 * @returns {Object|null} - The processed fields object or null if input is invalid
 */
export const enableFieldsByPrefix = (fields, fieldPrefix) => {
	return processFormFields(fields, null, fieldPrefix);
};
