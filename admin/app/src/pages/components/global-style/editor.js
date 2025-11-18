/**
 * Internal dependencies
 */
import GlobalStyleSetting from './settings';
import GlobalStylePreview from './preview';
import './style.scss';

const GlobalStyle = ({ settings, setSettings, updateSettings }) => {
	return (
		<div className={'fk-global-editor-wrapper'}>
			<div className={'fk-global-editor-settings'}>
				<GlobalStyleSetting
					settings={settings}
					setSettings={setSettings}
					updateSettings={updateSettings}
				/>
			</div>
			<div className={'fk-global-editor-preview-wrapper'}>
				<div className={'fk-global-editor-preview'}>
					<GlobalStylePreview settings={settings} />
				</div>
			</div>
		</div>
	);
};

export default GlobalStyle;
