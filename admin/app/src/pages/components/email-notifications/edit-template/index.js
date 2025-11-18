/* eslint-disable jsx-a11y/no-static-element-interactions */
/**
 * External dependencies
 */
import { get, has, isEmpty, isObject, set } from 'lodash';
import { useParams } from 'react-router-dom';
/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { Fragment, useEffect, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';

/**
 * Internal dependencies
 */
import useSnackbar from 'SUBLIUM/components/snackbar';
import {
	TextControl,
	Button,
	ToggleControl,
	SVGIcon,
	Placeholder,
} from 'SUBLIUM/components';
import { goBack } from 'SUBLIUM/packages/navigation';
import Notice from 'SUBLIUM/components/notice';
import Card from 'SUBLIUM/components/card';
import apiMethods from '../api-methods';
import {
	errorResponse,
	getApiPath,
	getDefaultEmailSettings,
} from 'SUBLIUM/utils';
import './style.scss';
import {
	EmailNotifsDispatchers,
	EmailNotifsSelectors,
} from 'SUBLIUM/store/features/email-notifications';
import { apiService } from 'SUBLIUM/api/apiServices';
const mailFormat = /\S+@\S+\.\S+/;
const isValidateEmail = (inputText) => {
	return !!inputText.match(mailFormat);
};
const EditNotificationTemplate = ({ parentPath = '/notifications' }) => {
	const isProFeature = false;
	const { id: slug = '', language = '', group = '' } = useParams();
	const { showSnackbar } = useSnackbar();
	const [error, setError] = useState([]);
	const [saving, setSaving] = useState(false);
	const [savingStatus, setSavingStatus] = useState(false);
	const {
		getTemplateData,
		getFormattedTemplateData,
		getCurrentEmailLoading: getLoading,
	} = EmailNotifsSelectors();
	const templateData = getTemplateData();
	const isLoading = getLoading();
	const { type } = templateData;

	// Block editor should wait until block-data API populates both template and data.block
	const isBlockDataReady =
		parseInt(type) === 2 &&
		!isEmpty(get(templateData, 'data.block')) &&
		!isEmpty(get(templateData, 'template'));

	const getBlockData = async () => {
		try {
			const data = await apiService(`/v1/mails/${slug}/block-data`);
			setTemplateData({
				...templateData,
				data: { ...templateData.data, block: data.block },
				template: data.template,
			});
		} catch (error) {
			console.log(error);
			showSnackbar(error);
		}
	};
	useEffect(() => {
		if (
			isProFeature &&
			type == '2' &&
			(isEmpty(get(templateData, 'data.block')) ||
				isEmpty(get(templateData, 'template')))
		) {
			getBlockData();
		}
	}, [type]);

	const {
		name = '',
		status = false,
		recipient = '',
		day_field_enabled = false,
		data: metaData = {},
		supported_block: supportedBlocks = [],
	} = templateData || {};

	const { other_recipients = '', day_field_input = 1 } = isObject(metaData)
		? metaData
		: {};

	const {
		setTemplateData,
		resetData,
		fetchCurrentMail,
		setTemplateDataByKey,
	} = EmailNotifsDispatchers();

	useEffect(() => {
		if (slug !== '') {
			fetchCurrentMail(slug, language);
		}
		return () => {
			resetData();
		};
	}, []);

	const updateTransactionalMailStatus = async (value = false) => {
		setSavingStatus(true);
		setTemplateDataByKey('status', value);
		try {
			await apiFetch({
				path: getApiPath(`/v1/mails/${slug}/status`),
				method: 'POST',
				data: {
					status: value,
				},
			}).then((response) => {
				if (response.code === 200) {
					showSnackbar(response.message);
					setTemplateDataByKey('status', value);
					setSavingStatus(false);
				} else {
					throw Error(errorResponse(response?.message));
				}
			});
		} catch (e) {
			console.log(e);
			setTemplateDataByKey('status', !value);
			showSnackbar(e.message);
			setSavingStatus(false);
		}
	};

	const getDynamicContent = (data = '') => {
		const regex = /\{\{(\S+)\}\}/;
		const matches = data.match(regex);
		if (matches) {
			return matches[1];
		}
		return false;
	};

	const getHeaderName = () => {
		const headerName = name ? name : __('Email', 'sublium-subscriptions-for-woocommerce');
		if (!day_field_enabled) {
			return headerName;
		}
		const replaceVal = getDynamicContent(headerName);
		if (!replaceVal) {
			return headerName;
		}
		return headerName.replace(`{{${replaceVal}}}`, day_field_input);
	};

	const getHeader = () => {
		if (isLoading) {
			return (
				<div
					className={
						'fk-flex fk-space-between fk-edit-notification-template__header'
					}
				>
					<Placeholder h={36} w={200} />
					<Placeholder h={36} w={100} />
				</div>
			);
		}

		return (
			<div
				className={
					'fk-flex fk-space-between fk-edit-notification-template__header'
				}
			>
				<div className={'fk-flex fk-g8'}>
					<span
						className={'fk-svg-wrap fk-cursor-pointer fk-h-24'}
						onClick={() => {
							const backPath = group ? `${parentPath}/${group}` : parentPath;
							goBack(backPath);
						}}
					>
						<SVGIcon icon={'arrow-left'} width={24} height={24} />
					</span>
					{isLoading ? (
						<span
							className={'fk-placeholder-temp fk-h-30 fk-w-210'}
						/>
					) : (
						<span className={'fk-section-title fk-heading-1'}>
							{getHeaderName()}
						</span>
					)}
				</div>
				<div className="fk-section-right">
					{isLoading ? (
						<span
							className={'fk-placeholder-temp fk-h-30 fk-w-120'}
						/>
					) : (
						<ToggleControl
							label={__('Enable/Disable', 'sublium-subscriptions-for-woocommerce')}
							className={'fk-tooglecontrol-advance'}
							disabled={saving || savingStatus}
							onChange={updateTransactionalMailStatus}
							checked={status}
						/>
					)}
				</div>
			</div>
		);
	};

	const ApiMethods = apiMethods(slug, templateData, true, language);

	const getLoadingTemplate = (
		<>
			<Card className={'fk-template-card fk-template-placeholder'}>
				<div className="fk-template-card-header fk-h4">
					<Placeholder h={16} w={150} />
				</div>
				<div className={'fk-p-24'}>
					{[...Array(5)].map((_, i) => (
						<Placeholder
							key={`placeholder-${i}`}
							h={36}
							w={'100%'}
							mb={24}
							br={8}
						/>
					))}
					<Placeholder h={200} w={'100%'} mb={24} br={8} />
					<Placeholder h={36} w={200} mb={16} br={8} />
					<Placeholder h={20} w={320} mb={16} />
					<Placeholder h={36} w={100} br={8} />
				</div>
			</Card>
		</>
	);
	const updateStoreData = (data, name = '', email = '', mailReplyTo = '') => {
		const storeData = { ...templateData };
		const newData = data[1];

		const updateField = (field, path) => {
			if (has(newData, field)) {
				set(storeData, path, get(newData, field));
			}
		};

		updateField('subject', 'subject');
		updateField('preheader', 'data.preheader');
		updateField('utmEnabled', 'data.utmEnabled');
		updateField('utm', 'data.utm');
		updateField('type', 'type');

		set(storeData, 'data.from_name', name);
		set(storeData, 'data.from_email', email);
		set(storeData, 'data.reply_to_email', mailReplyTo);

		const blockData = get(newData, 'block', {});
		const type = get(storeData, 'type', 1);
		if (type == '1') {
			storeData.template = newData.body;
		} else if (type == '2') {
			if (!isEmpty(blockData)) {
				storeData.template = blockData.template || storeData.template;
				storeData.data.block = { ...blockData, template: undefined };
			}
		}

		setTemplateData(storeData);
	};

	const setOtherRecipients = (value) => {
		const storeData = { ...templateData };
		set(storeData, 'data.other_recipients', value);
		setTemplateData(storeData);
	};

	const setDayFieldInput = (value) => {
		if (parseInt(value) < 1 || parseInt(value) > 180) {
			return;
		}
		const storeData = { ...templateData };
		set(storeData, 'data.day_field_input', value);
		setTemplateData(storeData);
	};

	const saveTemplateData = async () => {
		if (isDisabled()) {
			return;
		}

		setSaving(true);
		const apiData = {
			content: JSON.stringify(templateData),
			lang: language,
		};

		try {
			const response = await apiFetch({
				path: getApiPath(`/v1/mails/${slug}`),
				method: 'POST',
				data: apiData,
			});

			if (response.code === 200) {
				showSnackbar(response.message);
			} else {
				showSnackbar(
					`${__(
						'Unexpected response',
						'sublium-subscriptions-for-woocommerce'
					)}: ${response.message}`
				);
			}
		} catch (e) {
			showSnackbar(`Error: ${e.message}`);
		} finally {
			setSaving(false);
		}
	};
	const isDisabled = () => {
		const requiredFields = [
			{
				field: 'subject',
				message: __('Please enter subject', 'sublium-subscriptions-for-woocommerce'),
			},
			{
				field: 'template',
				message: __('Email content cannot be empty.', 'sublium-subscriptions-for-woocommerce'),
			},
		];

		const errors = requiredFields.reduce((acc, { field, message }) => {
			if (!has(templateData, field) || isEmpty(templateData[field])) {
				acc.push(message);
			}
			return acc;
		}, []);

		// check for other recipients if the string if not empty and not a valid email return error
		if (recipient === 'admin' && !isEmpty(other_recipients)) {
			const emailList = other_recipients.split(',');
			let valid = true;
			emailList.forEach((email) => {
				if (!isValidateEmail(email)) {
					valid = false;
				}
			});

			if (!valid) {
				errors.push(
					__('Invalid email address in other recipients.', 'sublium-subscriptions-for-woocommerce')
				);
			}
		}

		setError(errors);

		return !isEmpty(errors);
	};

	const extraData = {
		mergeTagsContext:
			templateData.hasOwnProperty('merge_tag') &&
			!isEmpty(templateData.merge_tag)
				? templateData.merge_tag
				: '',
		from_name:
			templateData.hasOwnProperty('data') &&
			!isEmpty(templateData.data) &&
			templateData.data.hasOwnProperty('from_email')
				? templateData.data.from_name
				: getDefaultEmailSettings('from_name'),
		from_email:
			templateData.hasOwnProperty('data') &&
			!isEmpty(templateData.data) &&
			templateData.data.hasOwnProperty('from_email')
				? templateData.data.from_email
				: getDefaultEmailSettings('from_email'),
		reply_to:
			templateData.hasOwnProperty('data') &&
			!isEmpty(templateData.data) &&
			templateData.data.hasOwnProperty('reply_to_email')
				? templateData.data.reply_to_email
				: getDefaultEmailSettings('reply_to_email'),
	};

	return (
		<div className="fk-edit-notification-template">
			{getHeader()}
			{isLoading ? (
				getLoadingTemplate
			) : (
				<div className={'fk-template-card'}>
					<div className={'fk-template-card-header fk-h4'}>
						{__('Details', 'sublium-subscriptions-for-woocommerce')}
					</div>
					{!isEmpty(error) && (
						<div className="fk-template-error">
							<Notice
								status="error"
								isdismissable={false}
								className={'fk-m-0'}
							>
								{error.map((msg, i) => (
									<Fragment
										key={`fk-template-card-error-${i}`}
									>
										{msg}
										<br />
									</Fragment>
								))}
							</Notice>
						</div>
					)}
					{recipient === 'admin' && (
						<div className="fk-p-24 fk-pb-0">
							<TextControl
								placeholder={__('Type Here…', 'sublium-subscriptions-for-woocommerce')}
								label={__('Recipient(s)', 'sublium-subscriptions-for-woocommerce')}
								value={other_recipients}
								help={__(
									'Enter recipients (comma separated) for this email. Defaults to admin mail.',
									'sublium-subscriptions-for-woocommerce'
								)}
								type="email"
								onChange={(val) => setOtherRecipients(val)}
							/>
						</div>
					)}
					{day_field_enabled && (
						<div className="fk-p-24 fk-pb-0">
							<TextControl
								placeholder={__('Type Here…', 'sublium-subscriptions-for-woocommerce')}
								label={__(
									'Renewal reminder before days',
									'sublium-subscriptions-for-woocommerce'
								)}
								value={day_field_input}
								help={__(
									'Enter recipients (comma separated) for this email. Defaults to admin mail.',
									'sublium-subscriptions-for-woocommerce'
								)}
								type="number"
								min={1}
								max={365}
								onChange={(val) => setDayFieldInput(val)}
							/>
						</div>
					)}
					<Notice
						status="info"
						text={__(
							'Email template editing in Lite version uses default settings. Upgrade to Pro for advanced email customization with visual builder.',
							'sublium-subscriptions-for-woocommerce'
						)}
						isdismissable={false}
					/>
					<div className="fk-display-flex fk-flex-j-start fk-template-card-actions">
						<Button
							type="primary"
							onClick={saveTemplateData}
							disabled={saving || savingStatus}
							isLoading={saving}
							label={__('Save', 'sublium-subscriptions-for-woocommerce')}
						></Button>
					</div>
				</div>
			)}
		</div>
	);
};

export default EditNotificationTemplate;
