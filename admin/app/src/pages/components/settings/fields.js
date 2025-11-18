/**
 * External dependencies
 */
import { size, isArray, map, get, isEmpty, isEqual } from 'lodash';

/**
 * WordPress dependencies
 */
// import apiFetch from '@wordpress/api-fetch';
import { __ } from '@wordpress/i18n';
import {
	useState,
	useEffect,
	useMemo,
	useContext,
	useRef,
} from '@wordpress/element';

/**
 * Store
 */
import Form from 'SUBLIUM/components/form';
import { apiService } from 'SUBLIUM/api/apiServices';
import {
	SettingsSelectors,
	SettingsDispatchers,
} from 'SUBLIUM/store/features/settings';
import useSnackbar from 'SUBLIUM/components/snackbar';
import { NavigationGuardContext } from 'SUBLIUM/navigation-guard';

const SettingFields = ({ tabID, fields, showSaveButton = true, disabled, children }) => {
	const { defaults, isLoading: isSettingLoading } = SettingsSelectors();
	const { setSettings } = SettingsDispatchers();
	const [isLoading, setIsLoading] = useState(false);
	const { showSnackbar } = useSnackbar();
	const initialValues = useRef(null);
	const [hasFieldData, setFieldData] = useState([]);
	const [values, setValues] = useState(defaults);

	// Extract field data based on tabID
	const DATA = get(fields, tabID, {});
	const fieldData = useMemo(() => DATA?.fields || [], [DATA]);

	const { setHasUnsavedChanges, registerSaveAction } = useContext(
		NavigationGuardContext
	);

	useEffect(() => {
		if (
			isEmpty(initialValues.current) ||
			isEmpty(values) ||
			Object.keys(values).length !==
				Object.keys(initialValues.current).length
		) {
			initialValues.current = values;
			return;
		}

		if (!isEqual(values, initialValues.current)) {
			initialValues.current = values;
			setHasUnsavedChanges(true);
		} else {
			setHasUnsavedChanges(false);
		}
		registerSaveAction(async () => {
			await saveSettings(values);
		});
	}, [values]);

	// Sync field data to re-render the form
	useEffect(() => {
		setFieldData(fieldData);
	}, [fieldData]);

	// Helper function to create POST data by merging existing values with new values
	const createPostDATA = (val) => {
		const { [tabID]: skipOldValues, ...remainTabValues } = fields || {};
		map(remainTabValues, (rtv) => {
			val = { ...rtv.values, ...val };
		});
		return val;
	};

	// Handle form submission and save settings
	const saveSettings = async (newValues) => {
		const allValues = createPostDATA(newValues);
		setIsLoading(true);

		try {
			await apiService(`/v1/settings`, 'POST', {
				settings: allValues,
			});
			initialValues.current = allValues;
			setHasUnsavedChanges(false);
			setSettings(allValues);
			sublium_app_data.sublium_global_settings = allValues;
			showSnackbar(__('Settings Saved', 'sublium-subscriptions-for-woocommerce'), true);
		} catch (e) {
			showSnackbar(
				__(
					'There are some technical difficulties while updating settings. Contact Support',
					'sublium-subscriptions-for-woocommerce'
				)
			);
		} finally {
			setIsLoading(false);
		}
	};

	// Render the form with initial values and fields if data is available
	if (!isSettingLoading && size(values)) {
		return (
			<>
				{isArray(hasFieldData) && hasFieldData.length > 0 ? (
					<Form
						initialValues={values}
						onSubmit={saveSettings}
						fields={fieldData}
						submitLabel={showSaveButton && __('Save', 'sublium-subscriptions-for-woocommerce')}
						isLoading={isLoading}
						onChange={(vals) => setValues(vals)}
						disabled={disabled}
					>
						{children}
					</Form>
				) : null}
			</>
		);
	}

	return null;
};

export default SettingFields;
