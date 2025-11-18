/**
 * External dependencies
 */
import classNames from 'classnames';
import { cloneDeep, isEmpty, noop, startCase } from 'lodash';
import { Route, Switch, useParams } from 'react-router-dom';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import { useEffect, useMemo, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import {
	Button,
	Placeholder,
	TabSection,
	ToggleControl,
} from 'SUBLIUM/components';
import SVGIcon from 'SUBLIUM/components/svg-icon';
// import UpgradeProModal from 'SUBLIUM/components/upgradeProModal';
import Link from 'SUBLIUM/packages/navigation/link';
import {
	errorResponse,
	getApiPath,
	getLinkHref,
	getLanguageOptions,
	getDefaultLanguage,
} from 'SUBLIUM/utils';
import FKPlaceholder from 'SUBLIUM/components/placeholder';
import {
	EmailNotifsDispatchers,
	EmailNotifsSelectors,
} from 'SUBLIUM/store/features/email-notifications';
import Tooltip from 'SUBLIUM/components/tool-tip';
import TransactionalPreview from './transactional-preview';
import useSnackbar from 'SUBLIUM/components/snackbar';
import EditNotificationTemplate from './edit-template';
import PageHeader from '../header';
import EmailNotificationPlaceholder from './placeholder';
import { ProTag } from 'SUBLIUM/components/tag';

const Languages = getLanguageOptions();

export const EmailListing = ({
	upgradeProOverlay,
	parentPath,
	showHeader,
	group,
}) => {
	// Advanced notifications are a pro feature in lite
	const { group: paramsGroup = 'subscription' } = useParams();
	const [activeTab, setActiveTab] = useState(group || 'subscription');
	const { showSnackbar } = useSnackbar();
	const defaultLanguage = getDefaultLanguage();
	const [language, setLanguage] = useState(defaultLanguage);
	const [processingSlug, setProcessingSlug] = useState(null);
	const [previewMail, setPreviewMail] = useState('');
	const {
		isLoading,
		getTransactionalMails: notificationData,
		notificationTabs,
	} = EmailNotifsSelectors();
	const { fetchMails, setStateValue } = EmailNotifsDispatchers();

	useEffect(() => {
		fetchMails();
	}, []);

	useEffect(() => {
		if (paramsGroup) {
			setActiveTab(paramsGroup);
		}
	}, [paramsGroup]);

	const getLoadingHeader = () => {
		if (isEmpty(Languages)) {
			return null;
		}
		return (
			<div className="fk-email-notifs-header">
				<div className="fk-email-notifs__lang-tabs">
					{[...Array(5)].map((lang, i) => (
						<FKPlaceholder
							h={30}
							w={80}
							br={8}
							key={`header-place-${i}`}
						/>
					))}
				</div>
			</div>
		);
	};

	const transactionalMailAction = async (type = 'all', value = false) => {
		setProcessingSlug(type);
		try {
			await apiFetch({
				path: getApiPath(`/v1/mails/${type}/status`),
				method: 'POST',
				data: {
					status: value,
				},
			})
				.then((response) => {
					if (response.code === 200) {
						showSnackbar(response.message);
						// Update the list on success
						setStateValue(
							'emails.data.items',
							cloneDeep(notificationData).map((notif) => {
								if (type === 'all' || notif.slug === type) {
									notif.enabled = value;
								}
								return notif;
							})
						);
						setProcessingSlug(null);
					} else {
						throw Error(errorResponse(response?.message));
					}
				})
				.catch((e) => {
					throw Error(errorResponse(e?.message));
				});
		} catch (e) {
			console.log(e);
			showSnackbar(e.message);
			setProcessingSlug(null);
		}
	};

	const getHeader = () => {
		if (isEmpty(Languages)) {
			return null;
		}
		return (
			<div className="fk-email-notifs-header">
				<div className="fk-email-notifs__lang-tabs">
					{Object.keys(Languages).map((key) => (
						<Button
							className={classNames('is-light', {
								'is-selected': key === language,
							})}
							key={`email-notif-head-${key}`}
							onClick={() => setLanguage(key)}
						>
							{Languages[key] ?? key}
						</Button>
					))}
				</div>
			</div>
		);
	};

	const handleAction = (action, data) => {
		if (isAdvanceNotification(data)) {
			return null;
		}
		return action;
	};

	const getActions = (data) => {
		return (
			<>
				<Button
					onClick={handleAction(() => {
						setPreviewMail(data.slug);
					}, data)}
					type="light"
					size="sm"
					label={
						<span className={'fk-display-flex fk-g4'}>
							<SVGIcon icon={'view'} size={16} />
							{__('Preview', 'sublium-subscriptions-for-woocommerce')}
						</span>
					}
				></Button>
				{isAdvanceNotification(data) ? (
					<div
						className="fk-button fk-light-button fk-sm-btn"
						onClick={handleAction(noop, data)}
					>
						{__('Edit', 'sublium-subscriptions-for-woocommerce')}
					</div>
				) : (
					<Link
						className="fk-button fk-light-button fk-sm-btn"
						href={getLinkHref(
							`${parentPath}${!group ? `/${paramsGroup}` : ''}/${data.slug}${
								defaultLanguage !== language
									? `/${language}`
									: ''
							}&editor=block`
						)}
					>
						{__('Edit', 'sublium-subscriptions-for-woocommerce')}
					</Link>
				)}
				<ToggleControl
					className={'fk-tooglecontrol-advance'}
					onChange={handleAction(() => {
						transactionalMailAction(data.slug, !data.enabled);
					}, data)}
					disabled={processingSlug === data.slug}
					checked={data.enabled || false}
				/>
			</>
		);
	};

	const isAdvanceNotification = (notif) => {
		return notif.lvl > 0;
	};
	const renderButtonIcon = () => <ProTag />;

	const renderTitle = (notif) => {
		return (
			<div className={'fk-display-flex fk-g8 fk-flex-start'}>
				<span className={'fk-normal-a-t fk-notif-title'}>
					{notif.name}
				</span>
				{notif.hasOwnProperty('description') &&
					!isEmpty(notif.description) && (
						<Tooltip
							icon={'info'}
							iconSize={16}
							size={240}
							toolTipText={notif.description}
							positionAlign='center'
						></Tooltip>
					)}
				{isAdvanceNotification(notif) && renderButtonIcon()}
			</div>
		);
	};

	const filteredNotification = useMemo(() => {
		return (
			notificationData?.filter((notif) => {
				return notif.mail_group.includes(group || activeTab);
			}) || []
		);
	}, [notificationData, activeTab]);

	const getList = () => {
		return (
			<div className="fk-email-notifs-list">
				{filteredNotification?.map((notif) => (
					<div className="fk-email-notifs-list-item" key={notif.slug}>
						<div className="fk-email-notifs-list-item-l">
							{isAdvanceNotification(notif) ? (
								<div
									className="fk-link"
								>
									{renderTitle(notif)}
								</div>
							) : (
								<Link
									href={getLinkHref(
										`${parentPath}${!group ? `/${paramsGroup}` : ''}/${notif.slug}${
											defaultLanguage !== language
												? `/${language}`
												: ''
										}`
									)}
								>
									{renderTitle(notif)}
								</Link>
							)}
							<span className={'fk-t-capitalize'}>
								{__('Recipients', 'sublium-subscriptions-for-woocommerce')}
								{': '}
								{notif.recipient === 'admin' &&
								notif.recipients !== ''
									? notif.recipients
									: startCase(notif.recipient)}
							</span>
						</div>
						<div className="fk-email-notifs-list-item-r">
							{getActions(notif)}
						</div>
					</div>
				))}
			</div>
		);
	};

	const renderPlaceholder = () => {
		return (
			<>
				{!group && (
					<div className="fk-border-bottom-1 fk-w-full fk-mb-16 fk-flex fk-g24 fk-pb-8 fk-mt-4">
						<Placeholder h={20} w={80} />
						<Placeholder h={20} w={80} />
						<Placeholder h={20} w={80} />
					</div>
				)}
				{getLoadingHeader()}
				<EmailNotificationPlaceholder />
			</>
		);
	};

	const renderContent = () => {
		return (
			<>
				{upgradeProOverlay}
				{getHeader()}
				{getList()}
			</>
		);
	};

	return (
		<div className={`fk-email-notifs`}>
			{showHeader && (
				<PageHeader title={__('Notifications', 'sublium-subscriptions-for-woocommerce')} />
			)}
			{isLoading ? (
				renderPlaceholder()
			) : group ? (
				renderContent()
			) : (
				<TabSection
					activeClass="active-tab"
					navigate={true}
					tabs={notificationTabs.map((item) => ({
						name: item.label,
						key: item.id,
						path: `${parentPath}/${item.id}`,
						href: `${parentPath}/${item.id}`,
					}))}
					activeTab={activeTab}
					className="sublium-slider-tab"
					onChange={(val) => setActiveTab(val)}
					content={renderContent()}
				/>
			)}
			{previewMail && (
				<TransactionalPreview
					mailType={previewMail}
					language={language !== defaultLanguage ? language : ''}
					onClose={() => setPreviewMail('')}
				/>
			)}
		</div>
	);
};

const EmailNotifications = ({
	parentPath = '/notifications',
	showHeader = true,
	group,
}) => {
	return (
		<Switch>
			<Route
				render={() => (
					<EmailListing
						showHeader={showHeader}
						parentPath={parentPath}
						group={group}
					/>
				)}
				path={[parentPath, `${parentPath}${!group ? '/:group' : ''}/`]}
				exact
			/>
			<Route
				exact
				path={[`${parentPath}${!group ? '/:group' : ''}/:id`]}
				render={() => (
					<EditNotificationTemplate parentPath={parentPath} />
				)}
			/>
		</Switch>
	);
};

export default EmailNotifications;
