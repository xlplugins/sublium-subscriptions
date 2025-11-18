import { call, put, takeEvery } from 'redux-saga/effects';
import {
	apiCallFailure,
	apiCallSuccess,
	apiCallLoading,
} from './genericActions';

function* handleApiCall(action) {
	const { feature, key, apiFunc, args = [] } = action.payload;
	try {
		yield put(apiCallLoading(feature, key, true));

		const data = yield call(apiFunc, ...args);
		yield put(apiCallSuccess(feature, key, data));
	} catch (error) {
		yield put(apiCallFailure(feature, key, error.message));
	}
}

export function* watchApiCall() {
	yield takeEvery('API_CALL', handleApiCall);
}
