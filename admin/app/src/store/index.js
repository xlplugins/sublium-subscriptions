import { createStore, applyMiddleware, compose, combineReducers } from 'redux';
import createSagaMiddleware from 'redux-saga';
import rootSaga from './rootApiSaga';
import menuReducer from './features/menu';
import plansReducer from './features/plans';
import subscriptionsReducer from './features/subscriptions';
import confirmationReducer from './features/confirmation';
import emailNotifsReducer from './features/email-notifications';
import settingsReducer from './features/settings';
import utilsReducer from './features/utils';
import preferencesReducer from './features/preferences';
import upgradeProReducer from './features/upgradepro';
import analyticsReducer from './features/analytics';
import activityReducer from './features/activity';
import subscribersReducer from './features/subscribers';
import wizardReducer from './features/wizard';
import toastMessagesReducer from './features/toast-messages';
import notificationsReducer from './features/notifications';
import gatewaysReducer from './features/gateways';
import rulesReducer from './features/rules';
import logsReducer from './features/logs';

const sagaMiddleware = createSagaMiddleware();
const composeEnhancers = window.__REDUX_DEVTOOLS_EXTENSION_COMPOSE__ || compose;

const rootReducer = combineReducers({
	plans: plansReducer,
	subscriptions: subscriptionsReducer,
	menu: menuReducer,
	confirmation: confirmationReducer,
	emailNotifs: emailNotifsReducer,
	settings: settingsReducer,
	utils: utilsReducer,
	preferences: preferencesReducer,
	upgradepro: upgradeProReducer,
	analytics: analyticsReducer,
	activity: activityReducer,
	subscribers: subscribersReducer,
	wizard: wizardReducer,
	gateways: gatewaysReducer,
	toastMessages: toastMessagesReducer,
	notifications: notificationsReducer,
	rules: rulesReducer,
	logs: logsReducer,
});

const store = createStore(
	rootReducer,
	composeEnhancers(applyMiddleware(sagaMiddleware))
);

sagaMiddleware.run(rootSaga);

export default store;
