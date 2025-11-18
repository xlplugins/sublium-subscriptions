import { capitalize } from 'lodash';
import { getLinkHref } from '.';

export const proLink = 'https://sublium.com/sp/pricing/';
export const supportLink = 'https://sublium.com/contact-and-support/';
export const docsLink = 'https://sublium.com/documentation/';
export const myAccountLink = 'https://sublium.com/my-account/';

const addUTMs = (link, tags = []) => {
	tags = tags.map((tag) => {
		return capitalize(tag);
	});
	return (
		link +
		'?utm_source=WordPress&utm_campaign=Lite+Plugin&utm_medium=' +
		tags.join('+')
	);
};

export const getLearMoreLink = (feature, tags) => {
	switch (feature) {
		case 'plans':
			return getDocsLink('/creating-your-first-subscription-plan', tags);
		case 'upgrades':
			return getDocsLink('/subscription-plan-upgrade/', tags);
		case 'installment':
			return addUTMs(docsLink, tags);
		case 'subscribe-and-save':
			return addUTMs(docsLink, tags);
		default:
			return addUTMs(docsLink, tags);
	}
};

export const getDocsLink = (path = '', tags) => {
	return addUTMs(docsLink + path, tags);
};

export const getProLink = (tags) => {
	return addUTMs(proLink, tags);
};

export const getSupportLink = (tags) => {
	return addUTMs(supportLink, tags);
};

export const getPostLink = (productId) => {
	return `post.php?post=${productId}&action=edit`;
};

export const getCreateProductLink = () => {
	return '/wp-admin/post-new.php?post_type=product';
};

export const getMyAccountLink = (tags = []) => {
	return addUTMs(myAccountLink, tags);
};

export const getPlanPath = (planId, full = true) => {
	const path = `/plans/${planId}`;
	if (full) {
		return getLinkHref(path);
	}
	return path;
};

export const getSubscriptionPath = (subscriptionId, full = true) => {
	const path = `/subscriptions/${subscriptionId}`;
	if (full) {
		return getLinkHref(path);
	}
	return path;
};

export const getSubscriberPath = (subscriberId, full = true) => {
	const path = `/subscribers/${subscriberId}`;
	if (full) {
		return getLinkHref(path);
	}
	return path;
};
export const getUpgradePath = (upgradeId, full = true) => {
	const path = `/upgrades/${upgradeId}`;
	if (full) {
		return getLinkHref(path);
	}
	return path;
};

