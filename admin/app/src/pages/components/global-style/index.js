/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { Button, SVGIcon, useSnackbar } from 'SUBLIUM/components';
import {
	FK_PRO_TAG,
	getGlobalEditorSettings,
	errorResponse,
} from 'SUBLIUM/utils';
import GlobalStyleEditor from './editor';
import { apiService } from 'SUBLIUM/api/apiServices';

const GlobalStyle = ({ onClose, onSaveComplete }) => {
	const isProFeature = false;
	const { showSnackbar } = useSnackbar();
	const [globalEditorSettings, setGlobalEditorSettings] = useState(
		getGlobalEditorSettings()
	);
	const [isLoading, setIsLoading] = useState(false);

	const updateGlobalEditorSetting = async (
		settings = globalEditorSettings,
		showLoading = true
	) => {
		// Cannot update in lite mode (pro feature only)
		return;
		if (
			JSON.stringify(settings) ===
			JSON.stringify(sublium_app_data.sublium_global_block_editor_setting)
		) {
			showSnackbar(__('No changes to save.', 'sublium-subscriptions-for-woocommerce'));
			return;
		}

		try {
			if (showLoading) {
				setIsLoading(true);
			}
			const data = {
				option_key: 'sublium_global_block_editor_setting',
				option_value: settings,
			};
			await apiService(`/v1/user-preferences/update-option`, 'POST', data)
				.then((res) => {
					showSnackbar(
						__('Global Setting Updated.', 'sublium-subscriptions-for-woocommerce')
					);
					setIsLoading(false);
					sublium_app_data.sublium_global_block_editor_setting = settings;
					if (showLoading) {
						if (onSaveComplete) {
							onSaveComplete(settings);
						}
						if (onClose) {
							onClose();
						}
					}
				})
				.catch((res) => {
					throw Error(errorResponse(res?.message));
				});
		} catch (e) {
			showSnackbar(
				e.message
					? e.message
					: __('Error in updating Data', 'sublium-subscriptions-for-woocommerce')
			);
			setIsLoading(false);
		}
	};

	return (
		<>
			<div className={'fk-content-header'}>
				<div className={'fk-content-header-left'}>
					<div className={'fk-content-header-title'}>
						<span className="fk-heading-1">
						{__('Global Styles', 'sublium-subscriptions-for-woocommerce')}{' '}
						{!isProFeature && FK_PRO_TAG}
						</span>
						<div className="fk-content-header-hint fk-text-light">
							{__(
								'These style settings are applicable on New Visual Builder',
								'sublium-subscriptions-for-woocommerce'
							)}
						</div>
					</div>
			</div>
			{isProFeature && (
				<div className={'fk-content-header-right fk-flex fk-g8'}>
						<Button
							type="primary"
							className={'fk-display-flex fk-no-ripple'}
							onClick={() => updateGlobalEditorSetting()}
							isLoading={isLoading}
							disabled={isLoading}
						>
							{__('Save', 'sublium-subscriptions-for-woocommerce')}
						</Button>
						{onClose && (
							<Button
								onClick={onClose}
								style={{ background: 'none' }}
							>
								<SVGIcon icon="cross" />
							</Button>
						)}
					</div>
				)}
			</div>
			<GlobalStyleEditor
				settings={globalEditorSettings}
				setSettings={setGlobalEditorSettings}
				updateSettings={updateGlobalEditorSetting}
			/>
		</>
	);
};

export default GlobalStyle;
