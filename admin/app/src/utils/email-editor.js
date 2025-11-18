import { get, has, isEmpty, toInteger, merge, mapValues, pick } from 'lodash';

import { addQueryArgs } from '@wordpress/url';
import { __ } from '@wordpress/i18n';
import { SVGIcon } from 'SUBLIUM/components';
import { getImgPath, getSupportLink } from '.';
const isLite = false;

export const getLanguageOptions = () => {
	const languages = get(sublium_app_data, 'multiLangSetting', false);

	if (!languages) {
		return false;
	}

	const { enable_lang = 0, lang_options = {} } = languages;

	if (!toInteger(enable_lang) || isEmpty(lang_options)) {
		return false;
	}

	return lang_options;
};

export const getTestEmails = () => {
	return localStorage.getItem('sublium_test_emails') || '';
};

export const setTestEmails = (data) => {
	return localStorage.setItem('sublium_test_emails', data);
};

const fkAccLink =
	sublium_app_data && sublium_app_data.fk_acc_link
		? sublium_app_data.fk_acc_link
		: {};

export const isValidURL = (url = '') => {
	try {
		return Boolean(new URL(url));
	} catch (e) {
		return false;
	}
};

export const errorResponse = (message = '', supportLink = false) => {
	if (!isEmpty(message) && 'string' === typeof message) {
		return message;
	}

	if (!supportLink) {
		return __(
			'Sorry, something went wrong. Please contact support.',
			'sublium-subscriptions-for-woocommerce'
		);
	}
	return (
		<>
			{__('Sorry, something went wrong. Please contact', 'sublium-subscriptions-for-woocommerce')}
			<a
				href={getSupportLink(['Support', 'Error'])}
				target="_blank"
				rel="noopener noreferrer"
			>
				{__(' support ', 'sublium-subscriptions-for-woocommerce')}
			</a>
		</>
	);
};
export const getDefaultLanguage = () => {
	return get(sublium_app_data, 'siteLang', '');
};

const replaceSpacesInObject = (obj) => {
	return mapValues(obj, (value) =>
		typeof value === 'string' ? value.replace(/\s/g, '+') : value
	);
};

export const defaultUTMParams = (key = '') => {
	const params = get(sublium_app_data, 'default_utm_params', {
		source: 'Newsletter',
		medium: 'email',
		name: '',
		content: '',
		term: '',
	});

	return key
		? (params[key]?.replace(/\s/g, '+') ?? '')
		: replaceSpacesInObject(params);
};

export const getDefaultEmailSettings = (key = '') => {
	if (!key) return '';

	const globalEmailSettings = pick(
		sublium_app_data?.sublium_global_settings || {},
		[
			'sublium_email_from',
			'sublium_email_from_name',
			'sublium_email_reply_to',
		]
	);

	const defaultEmailSettings = sublium_app_data.default_email_settings || {};

	return globalEmailSettings[key] || defaultEmailSettings[key] || '';
};

export const getBroadcastSkipValidateMergeTag = () => {
	return get(sublium_app_data, 'fk_skip_broadcast_merge_tag', []);
};

export const getCurrentUserLoggedIn = () => {
	return get(sublium_app_data, 'current_logged_user', 0);
};

export const isRTL = () => {
	return Boolean(get(sublium_app_data, 'is_rtl', false));
};

export const FK_PRO_TAG = (
	<span className="fk-tags fk-tag-pro">
		<SVGIcon icon="king" size={16} color="#fff" />
	</span>
);

export const isOnGracePeriod = false;

export const getCampaignTypes = () => [
	{ value: 0, label: __('Select Campaign Type', 'sublium-subscriptions-for-woocommerce') },
	{ value: 1, label: __('Email', 'sublium-subscriptions-for-woocommerce') },
	{ value: 2, label: __('SMS', 'sublium-subscriptions-for-woocommerce') },
	{ value: 3, label: __('WhatsApp', 'sublium-subscriptions-for-woocommerce') },
];

export const getGlobalEditorSettings = () => {
	return get(sublium_app_data, 'sublium_global_block_editor_setting', {});
};

export const hasBlockEditorSettings = () => {
	return get(sublium_app_data, 'has_block_editor_settings', false);
};

export const getSiteURL = () => {
	return get(sublium_app_data, 'siteURL', '');
};

export const imageSizes = get(sublium_app_data, 'imageSizes', {});

export const blockEditorVersion = get(
	sublium_app_data,
	'blockEditorVersion',
	'1.0.4'
);

export const customFonts = get(sublium_app_data, 'customFonts', []);

export const googleFonts = get(sublium_app_data, 'googleFonts', [
	'Arvo',
	'Lato',
	'Lora',
	'Merriweather',
	'Merriweather Sans',
	'Noticia Text',
	'Open Sans',
	'Playfair Display',
	'Roboto',
	'Rubik',
	'Source Sans Pro',
]);

export const is_wc_active = () => true;

export const getEditorPath = () => {
	const envUrls = {
		0: {
			iframeOrigin: 'localwc.com',
			iframeURL: '//localwc.com',
			editorSrc: '//localwc.com/guten-email-app/live/v2',
		},
		1: {
			iframeOrigin: 'stagingapp.wpmailkit.com',
			iframeURL: '//stagingapp.wpmailkit.com/',
			editorSrc: '//stagingapp.wpmailkit.com/v2?v=2.0',
		},
		2: {
			iframeOrigin: 'app.wpmailkit.com',
			iframeURL: '//app.wpmailkit.com/',
			editorSrc: '//app.wpmailkit.com/v2?v=2.0',
		},
	};

	const env = parseInt(get(sublium_app_data, 'block_app_env', 0), 10);
	return envUrls[env] || envUrls[2];
};

export const socialList = [
	'facebook',
	'x',
	'linkedin',
	'instagram',
	'pinterest',
	'vimeo',
	'youtube',
	'snapchat',
	'whatsapp',
	'reddit',
	'messenger',
	'tripadvisor',
	'meetup',
	'producthunt',
	'rss',
	'tinder',
	'tumblr',
	'applemusic',
	'spotify',
	'soundcloud',
	'yelp',
	'medium',
	'skype',
	'flickr',
	'github',
	'googleplus',
	'discord',
	'telegram',
	'tiktok',
	'email',
];
export const socialIconsPath = isLite
	? getImgPath() + 'social-icons/'
	: get(sublium_app_data, 'social_icon_url', '');

export const fontSizeOptions = [...Array(193)].map((x, i) => {
	return { key: i + 8, label: `${i + 8}px` };
});
