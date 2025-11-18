export const apiCallRequest = (feature, key) => ({
	type: `${feature}/${key}_REQUEST`,
});
export const apiCallSuccess = (feature, key, data) => ({
	type: `${feature}/${key}_SUCCESS`,
	payload: data,
});
export const apiCallFailure = (feature, key, error) => ({
	type: `${feature}/${key}_FAILURE`,
	error,
});
export const apiCallLoading = (feature, key, isLoading) => ({
	type: `${feature}/${key}_SET_LOADING`,
	payload: isLoading,
});
export const setStateProp = (feature, key, value) => ({
	type: `${feature}/${key}_SET_STATE_PROP`,
	key,
	value,
});
export const reset = (feature, key, value) => ({
	type: `${feature}/${key}_RESET`,
	key,
	value,
});
