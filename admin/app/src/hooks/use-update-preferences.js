/**
 * Wordpress dependencies
 */
import { useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { apiService } from 'SUBLIUM/api/apiServices';
import { useSnackbar } from 'SUBLIUM/components';
import { preferencesDispatchers } from 'SUBLIUM/store/features/preferences';
import { currentUserId } from 'SUBLIUM/utils';

const useUpdatePreferences = () => {
	const [isLoading, setLoading] = useState(false);
	const [error, setError] = useState(false);
	const { setPreferences, closeNotification } = preferencesDispatchers();
	const { showSnackbar } = useSnackbar();

	const update = async (data, data_type = 'table_data') => {
		setLoading(true);
		setPreferences(data_type, data);
		if (data_type === 'notification') {
			closeNotification(data);
		}
		try {
			await apiService(`/v1/user-preferences/${currentUserId}`, 'POST', {
				data_type,
				data,
			});
			setLoading(false);
		} catch (e) {
			console.log(e.message);
			setError(e.message);
			showSnackbar(e.message);
			setLoading(false);
		}
	};
	return {
		isLoading,
		update,
		error,
	};
};

export default useUpdatePreferences;
