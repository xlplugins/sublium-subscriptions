/**
 * Wordpress dependencies
 */
import { useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { apiService } from 'SUBLIUM/api/apiServices';

/**
 * Internal dependencies
 */
import { Button, Modal, useSnackbar } from 'SUBLIUM/components';
import Form from 'SUBLIUM/components/form';

const IntegrationSettings = ({ title, onRequestClose, settings = {} }) => {
	const { fields, values: initialValues } = settings;
	const [isSaving, setSaving] = useState(false);
	const formRef = useRef();
	const [values, setValues] = useState(initialValues);
	const { showSnackbar } = useSnackbar()

	const onSubmit = async (val) => {
		try {
			setSaving(true);
			await apiService('/v1/integrations/save-settings', 'POST', val);
			setSaving(false);
			onRequestClose();
			showSnackbar(__('Settings Saved', 'sublium-subscriptions-for-woocommerce'));
		} catch (error) {
			setSaving(false);
			onRequestClose();
			showSnackbar(error.message);
		}
	};

	return (
		<Modal
			title={__('Settings - ', 'sublium-subscriptions-for-woocommerce') + title}
			onRequestClose={onRequestClose}
			className="fk-integrations-settings"
			size="640"
			footer={
				<>
					<Button
						type="tertiary"
						onClick={onRequestClose}
						label={__('Cancel', 'sublium-subscriptions-for-woocommerce')}
					/>
					<Button
						type="primary"
						onClick={() => formRef?.current?.click()}
						label={__('Save', 'sublium-subscriptions-for-woocommerce')}
						isLoading={isSaving}
						disabled={isSaving}
					/>
				</>
			}
		>
			<Form
				initialValues={values}
				onChange={(val) => setValues(val)}
				onSubmit={onSubmit}
				fields={fields}
				// validationRules={validationRules}
				// isLoading={isLoading}
				ref={formRef}
			></Form>
		</Modal>
	);
};

export default IntegrationSettings;
