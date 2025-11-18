/**
 * External dependencies
 */
import { isNull } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import 'SUBLIUM/pages/components/settings/style.scss';
import { PlansSelectors, PlansDispatchers } from 'SUBLIUM/store/features/plans';
import Form from 'SUBLIUM/components/form';
import { SettingsPlaceholder } from 'SUBLIUM/pages/components/settings';
import { useSnackbar } from 'SUBLIUM/components';
import { apiService } from 'SUBLIUM/api/apiServices';

const PlanCategories = ({ id }) => {
	const { pgDetailsCategories } = PlansSelectors();
	const { setPgDetailsCategories } = PlansDispatchers();
	const { data, loading: isLoading } = pgDetailsCategories;
	const { schema, values: initialValues } = data || {};

	const [values, setValues] = useState(null);
	const [isSaving, setSaving] = useState(false);

	useEffect(() => {
		if (!isNull(initialValues)) {
			setValues(initialValues);
		}
	}, [initialValues]);

	const { showSnackbar } = useSnackbar();

	const handleSave = async (newValues) => {
		try {
			setSaving(true);
			await apiService(`/v1/plans-group/${id}/taxonomy-mapping`, 'POST', {
				values: newValues,
			});
			showSnackbar(
				__('Settings Saved', 'sublium-subscriptions-for-woocommerce')
			);
			setPgDetailsCategories({ values: newValues });
		} catch (error) {
			console.log(error);
			showSnackbar(
				error.message ||
					__(
						'Failed to save settings',
						'sublium-subscriptions-for-woocommerce'
					)
			);
		} finally {
			setSaving(false);
		}
	};

	return (
		<div className="fk-plan-categories fk-settings-wrap">
			{isLoading || isNull(values) ? (
				<SettingsPlaceholder
					heading={false}
					count={4}
					className="fk-mt-24"
				/>
			) : (
				<>
					<Form
						initialValues={values}
						onChange={(val) => setValues(val)}
						onSubmit={(val) => handleSave(val)}
						fields={schema}
						isLoading={isSaving}
						submitLabel={__(
							'Save',
							'sublium-subscriptions-for-woocommerce'
						)}
						className="fk-mt-24"
					></Form>
				</>
			)}
		</div>
	);
};

export default PlanCategories;
