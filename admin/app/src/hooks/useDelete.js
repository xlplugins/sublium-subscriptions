/**
 * External dependencies
 */
import { noop } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import {
	ConfirmationDispatchers,
	ConfirmationSelectors,
} from 'SUBLIUM/store/features/confirmation';
import { apiService } from 'SUBLIUM/api/apiServices';
import useSnackbar from 'SUBLIUM/components/snackbar';

const useDelete = (action = noop) => {
	const { confirmationData } = ConfirmationSelectors();
	const { setConfirmationData } = ConfirmationDispatchers();
	const { showSnackbar } = useSnackbar();

	const deleteList = async (path, message, data) => {
		setConfirmationData({ ...confirmationData, isLoading: true });
		try {
			await apiService(`${path}`, 'DELETE', data);
			action();
			setConfirmationData({});
			showSnackbar(message);
		} catch (e) {
			showSnackbar(e.msg || e.message);
			setConfirmationData({ ...confirmationData, isLoading: false });
		}
	};

	return deleteList;
};

export default useDelete;
