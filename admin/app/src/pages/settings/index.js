/**
 * External dependencies
 */
import { useParams } from 'react-router-dom';

/**
 * WordPress dependencies
 */
import { useEffect } from '@wordpress/element';
import { isArray, isEmpty, size } from 'lodash';

/**
 * Internal dependencies
 */
import { MenuDispatchers } from 'SUBLIUM/store/features/menu';
import './style.scss';
import {
	SettingsDispatchers,
	SettingsSelectors,
} from 'SUBLIUM/store/features/settings';
import SettingTabslist from './settings-tab-list';
import { Placeholder } from 'SUBLIUM/components';
import { SettingsPlaceholder } from 'SUBLIUM/pages/components/settings';

const Settings = () => {
	const { fetchSettings } = SettingsDispatchers();
	const { isLoading, fields, menuItems } = SettingsSelectors();

	const { setActive } = MenuDispatchers();

	useEffect(() => {
		setActive('settings');
	}, []);

	const { section = Object.keys(menuItems)[0] } = useParams(); //Router variables

	useEffect(() => {
		if (isEmpty(fields)) {
			fetchSettings();
		}
	}, []);

	if (isLoading && section !== 'email') {
		return (
			<div className="fk-flex fk-g24 fk-align-start">
				<div className="fk-flex fk-column fk-g16">
					{[...Array(10)].map((_, i) => (
						<Placeholder w={148} h={20} key={`sidebar-${i}`} />
					))}
				</div>
				<SettingsPlaceholder />
			</div>
		);
	}

	if (!isLoading) {
		var settingsTab = [];
		const menuTabsList = fields[section]; //Settings menu tabs
		if (isArray(menuTabsList)) {
			menuTabsList.map((data) => {
				if (size(data.tabs) >= 1) {
					for (const key in data.tabs) {
						const tempData = {
							key,
							name: data.tabs[key].title,
							heading: data.tabs[key].heading,
							priority: data.tabs[key].priority,
						};
						settingsTab.push(tempData);
					}
				}
			});
		} else {
			for (const key in menuTabsList) {
				const tempData = {
					key,
					name: menuTabsList[key].title,
					heading: menuTabsList[key].heading,
					priority: menuTabsList[key].priority,
				};
				settingsTab.push(tempData);
			}
		}
		/** Sort settings menu tab according to priority */
		settingsTab.length &&
			settingsTab.sort((a, b) => a.priority - b.priority);
	}

	return (
		<SettingTabslist
			sectionID={section}
			tabs={settingsTab}
			menuItems={menuItems}
		/>
	);
};
export default Settings;
