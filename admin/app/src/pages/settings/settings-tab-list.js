/**
 * External dependencies
 */
import { useParams } from 'react-router-dom';
import { isEmpty, isArray, size, map, get, first, keys } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useState, useEffect, useMemo, useCallback } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { SettingsSelectors } from 'SUBLIUM/store/features/settings';
import {
	getPathWithQuery,
	updateQueryString,
} from 'SUBLIUM/packages/navigation';
import TabSection from 'SUBLIUM/components/tab-section';
import EmailNotificationsPage from 'SUBLIUM/pages/settings/email-notifications';
// import IntegrationsPage from 'SUBLIUM/pages/settings/integrations';
import PageHeader from '../components/header';
import SettingFields from '../components/settings/fields';
import Logs from './logs';
import { Notice } from 'SUBLIUM/components';

// Special sections that don't follow the standard settings pattern
const SPECIAL_SECTIONS = ['notifications', 'integrations', 'logs'];

const SettingTabslist = (props) => {
	const { tabs = [], sectionID = 'email', menuItems } = props;
	const { id: tabID = first(tabs)?.key || 0 } = useParams();
	
	// State management
	const [activeTab, setActiveTab] = useState(tabID);
	const [leftNav, setLeftNav] = useState([]);
	const [activeTitle, setActiveTitle] = useState('');
	
	// Selectors and hooks
	const { isLoading, fields } = SettingsSelectors();

	// Memoized computed values
	const sectionData = useMemo(() => {
		const data = get(fields, `${sectionID}[0]`, {});
		return {
			title: get(data, `tabs.${sectionID}.heading`),
			description: get(data, `tabs.${sectionID}.subheading`),
			tabs: get(data, 'tabs', {}),
			notice: get(data, `tabs.${sectionID}.notice`),
		};
	}, [fields, sectionID]);

	const isSpecialSection = useMemo(
		() => SPECIAL_SECTIONS.includes(sectionID),
		[sectionID]
	);


	const hasMultipleTabs = useMemo(
		() => Object.keys(sectionData.tabs).length > 1,
		[sectionData.tabs]
	);

	/**
	 * Effects
	 */
	
	// Sync active tab with URL parameter
	useEffect(() => {
		setActiveTab(tabID);
	}, [tabID]);

	// Build left navigation menu from menu items (memoized)
	const navigationList = useMemo(() => {
		if (!menuItems) return [];

		return Object.keys(menuItems)
			.map((key) => {
				const item = menuItems[key];
				return {
					key,
					href: getPathWithQuery({}, `/settings/${key}`, {}),
					path: `/settings/${key}`,
					name: item?.label,
					isRecommended: item?.is_recommended,
					isProTab: item?.pro_tab,
				};
			})
			.sort(
				(a, b) =>
					(menuItems[a.key]?.priority || 0) -
					(menuItems[b.key]?.priority || 0)
			);
	}, [menuItems]);

	// Update left nav when navigation list changes
	useEffect(() => {
		setLeftNav(navigationList);
	}, [navigationList]);

	// Update active title when section changes
	useEffect(() => {
		const selectedItem = leftNav.find((item) => sectionID === item.key);
		if (selectedItem) {
			setActiveTitle(selectedItem.name);
		}
	}, [leftNav, sectionID]);

	/**
	 * Event Handlers
	 */
	
	const handleTabChange = useCallback(
		(tab) => {
			updateQueryString({}, `/settings/${sectionID}/${tab}`);
			setActiveTab(tab);
		},
		[sectionID]
	);

	/**
	 * Render Functions
	 */
	
	// Build tabs configuration for horizontal navigation (memoized)
	const horizontalTabsConfig = useMemo(() => {
		if (!isArray(tabs)) return [];
		
		return tabs.map((item) => ({
			key: item.key,
			name: item.heading,
			href: getPathWithQuery({}, `/settings/${sectionID}/${item.key}`, {}),
			path: `/settings/${sectionID}/${item.key}`,
		}));
	}, [tabs, sectionID]);

	// Render a single setting field group
	const renderSettingFields = useCallback(
		(tabId, fieldsData, index) => {
			if (!fieldsData) return null;

			return (
				<div key={`settings-content-${tabId}`}>
					<SettingFields
						sectionID={sectionID}
						tabID={tabId}
						fields={fieldsData}
					/>
				</div>
			);
		},
		[sectionID]
	);

	// Render horizontal tab navigation with content
	const renderHorizontalTabs = useCallback(
		(content) => {
			if (isEmpty(tabs)) return null;

			return (
				<TabSection
					activeClass="active-tab"
					navigate={true}
					tabs={horizontalTabsConfig}
					activeTab={activeTab}
					className="sublium-slider-tab"
					onChange={handleTabChange}
					content={content}
				/>
			);
		},
		[tabs, horizontalTabsConfig, activeTab, handleTabChange]
	);

	// Render content for sections with multiple tabs
	const renderMultiTabContent = useCallback(() => {
		// Handle special case: logs section with routing

		const tabContent = renderSettingFields(activeTab, sectionData.tabs);

		return renderHorizontalTabs(tabContent);
	}, [sectionID, activeTab, sectionData.tabs, renderSettingFields, renderHorizontalTabs]);

	// Render content for special sections or sections with single tab
	const renderSingleTabContent = useCallback(() => {
		// Handle special sections with custom components
		if (sectionID === 'notifications') {
			return <EmailNotificationsPage />;
		}
		
		if (sectionID === 'logs') {
			return <Logs />;
		}
		
		if (sectionID === 'integrations') {
			return <IntegrationsPage />;
		}

		// Render standard settings fields
		return map(fields[sectionID], (section, index) => {
			const tabCount = size(keys(section.tabs));
			const singleTabKey = keys(section.tabs).toString();
			const currentTab = tabCount > 1 ? activeTab : singleTabKey;
			
			return (
				<div key={index}>
					<div
						dangerouslySetInnerHTML={{ __html: section.heading }}
						className="fk-heading"
					/>
					{renderSettingFields(currentTab, section.tabs, index)}
				</div>
			);
		});
	}, [sectionID, fields, activeTab, renderSettingFields]);

	// Render page header with title and description
	const renderPageHeader = useCallback(() => {
		if (isSpecialSection) return null;

		return (
			<>
				<PageHeader
					title={sectionData.title}
					key={activeTitle}
					description={sectionData.description}
				/>
				{sectionData.notice && <Notice
					status={sectionData.notice.type}
					text={sectionData.notice.text}
					isdismissable={false}
					isHtml={true}
					className="fk-mb-24"
				/>}
			</>
		);
	}, [isSpecialSection, sectionData.title, sectionData.notice, sectionData.description, activeTitle]);

	// Render main content area with appropriate content type
	const renderMainContent = useCallback(() => {
		return hasMultipleTabs 
			? renderMultiTabContent() 
			: renderSingleTabContent();
	}, [hasMultipleTabs, renderMultiTabContent, renderSingleTabContent]);

	// Main render
	return (
		<div className={`fk-settings-wrap sublium-${sectionID}`}>
			<TabSection
				activeTab={sectionID}
				tabs={leftNav}
				direction="vertical"
				heading={__('Settings', 'sublium-subscriptions-for-woocommerce')}
				content={
					<>
						{renderPageHeader()}
						<div className="fk-relative">
							{renderMainContent()}
						</div>
					</>
				}
				className={`fk-settings-left-nav`}
			/>
		</div>
	);
};

export default SettingTabslist;
