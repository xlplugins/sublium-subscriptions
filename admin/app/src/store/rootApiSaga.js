import { all } from 'redux-saga/effects';
import { watchApiCall } from './redux/handleApiSaga';

export default function* rootSaga() {
	yield all([watchApiCall()]);
}
