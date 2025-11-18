import { isEmpty, get, merge } from 'lodash';

import { createApiReducer } from '../redux/reducerFactory';
import GetDispatchers from '../redux/dispatchers';
import GetSelectors from '../redux/selectors';
import { apiService } from 'SUBLIUM/api/apiServices';
import { defaultUTMParams } from 'SUBLIUM/utils';

// const templateType = {
// 	1: 'rich',
// 	2: 'block',
// };
const feature = 'emailNotifs';

const emailNotifsReducer = createApiReducer(feature, [
	'emails',
	'currentEmail',
]);

export default emailNotifsReducer;

export const EmailNotifsSelectors = () => {
	const { getStateProp } = GetSelectors(feature);
	const defaultUTM = defaultUTMParams();
	return {
		getTransactionalMails: getStateProp('emails.data.items') || [],
		isLoading: getStateProp('emails.loading'),
		getTemplateData: () => getStateProp('currentEmail.data.items') || {},
		getListData: () => getStateProp('listData'),
		getFormattedTemplateData: (storeData = {}) => {
			if (isEmpty(storeData)) {
				return {};
			}

			const defaultData = {
				body: '',
				preheader: '',
				subject: '',
				type: '1',
				utm: defaultUTM,
				utmEnabled: false,
				last_updated: '',
			};

			const type = parseInt(get(storeData, 'type', 1));

			const formattedData = merge({}, defaultData, {
				body: get(storeData, 'template', ''),
				subject: get(storeData, 'subject', ''),
				type: parseInt(get(storeData, 'type', '1')),
				last_updated: get(storeData, 'updated_at', ''),
			});

			if (!isEmpty(storeData.data)) {
				merge(formattedData, {
					preheader: get(storeData, 'data.preheader', ''),
					utmEnabled: get(storeData, 'data.utmEnabled', false),
					utm: get(storeData, 'data.utm', defaultUTM),
				});

				if (type == 2) {
					formattedData.block = get(storeData, 'data.block', {});
				}
			}

			return formattedData;
		},
		getLoading: () => getStateProp('emails.loading'),
		notificationTabs: getStateProp('emails.data.tabs') || [],
		getCurrentEmailLoading: () => getStateProp('currentEmail.loading'),
	};
};

export const EmailNotifsDispatchers = () => {
	const { state, fetchApi, setStateProp, reset } = GetDispatchers(feature);
	const fetchMails =
		() =>
		(...args) => {
			const data = apiService(`/v1/mails`, ...args);
			return data;
		};
	const fetchCurrentMail =
		(slug, lang) =>
		(...args) => {
			const data = apiService(
				`/v1/mails/${slug}` + (lang !== '' ? `?lang=${lang}` : ''),
				...args
			);
			return data;
		};

	return {
		fetchMails: (params) =>
			fetchApi({
				key: 'emails',
				apiFunc: fetchMails(),
				args: ['GET', null, params],
			}),
		setStateValue: (key, val) => setStateProp(key, val),
		fetchCurrentMail: (slug, lang = '') =>
			fetchApi({
				key: 'currentEmail',
				apiFunc: fetchCurrentMail(slug, lang),
				args: ['GET', null],
			}),
		setTemplateData: (tdata) => {
			setStateProp('currentEmail.data.items', tdata);
		},
		setTemplateDataByKey: (key, value) => {
			setStateProp('currentEmail.data.items', {
				...get(state, 'currentEmail.data.items'),
				[key]: value,
			});
		},
		setTemplateListData: (ldata) => {
			setStateProp('listData', ldata);
		},
		resetData: () => {
			setStateProp('currentEmail', []);
			setStateProp('listData', []);
			setStateProp('isLoading', true);
		},
	};
};
