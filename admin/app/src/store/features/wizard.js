import { createApiReducer } from '../redux/reducerFactory';
import GetDispatchers from '../redux/dispatchers';
import GetSelectors from '../redux/selectors';
import { errorResponse, getLinkHref } from 'SUBLIUM/utils';
import { get } from 'lodash';
import { apiService } from 'SUBLIUM/api/apiServices';

const feature = 'wizard';

const wizardReducer = createApiReducer(feature, [], {
	step: 1,
	values: {},
	admin_email: get(sublium_app_data, 'admin_email', ''),
	subscription: {
		title: '',
		type: '',
		billing_frequency: 1,
		billing_length: 2,
		billing_interval: 3,
		product_type: '1',
	},
	gateways: ['stripe'],
	isCompleted: false,
});
export default wizardReducer;

export const WizardSelectors = () => {
	const { getStateProp } = GetSelectors(feature);
	return {
		step: getStateProp('step'),
		adminEmail: getStateProp('admin_email'),
		getState: (key) => getStateProp(key),
		isCompleted: getStateProp('isCompleted'),
	};
};

export const WizardDispatchers = () => {
	const { state, setStateProp, reset } = GetDispatchers(feature);
	const isCompleted = state.isCompleted || false;
	return {
		setStep: (value) => setStateProp('step', value),
		setState: (key, value) => setStateProp(key, value),
		nextStep: () => setStateProp('step', state.step + 1),
		prevStep: () => setStateProp('step', state.step - 1),
		dismiss: async (redirect = true) => {
			if (isCompleted) {
				window.location.href = getLinkHref('');
				return;
			}
			try {
				// setIsLoading(true);
				const data = {
					option_key: 'sublium_wcs_menu_status',
					option_value: 2,
				};
				apiService('/v1/user-preferences/update-option', 'POST', data)
					.then((res) => {
						setStateProp('isCompleted', true);
						if (redirect) {
							window.location.href = getLinkHref('');
						}
					})
					.catch((res) => {
						throw Error(errorResponse(res?.message));
					});
			} catch (e) {
				console.log(e);
			}
		},
		redirectToDashboard: () => {
			window.location.href = getLinkHref('');
		},
	};
};
