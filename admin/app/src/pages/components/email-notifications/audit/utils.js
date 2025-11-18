import { __ } from '@wordpress/i18n';
import { isEmpty } from 'lodash';

function isValidURL(url) {
	try {
		if (url.startsWith('http://') || url.startsWith('https://')) {
			new URL(url);
			return true;
		} else {
			throw new Error('Invalid URL');
		}
	} catch (e) {
		return false;
	}
}

async function checkURL(url) {
	try {
		await fetch(url, { method: 'HEAD', mode: 'no-cors' });
		return true;
	} catch (error) {
		if (url?.includes('http://')) {
			return checkURL(url.replace('http://', 'https://'));
		}
		return false;
	}
}

async function checkLinksInHtml(htmlString) {
	const parser = new DOMParser();
	const doc = parser.parseFromString(htmlString, 'text/html');
	const links = doc.querySelectorAll('a');
	const brokenLinks = [];
	const missingLinks = [
		{ label: 'Button', data: [] },
		{ label: 'Link', data: [] },
	];
	const urlStatusMap = new Map();

	for (let link of links) {
		const url = link.getAttribute('href');
		const social = link.querySelector('img');

		// Ignore mailto: and tel: links
		if (url && (url.startsWith('mailto:') || url.startsWith('tel:'))) {
			continue;
		}

		if (/^\{\{.*\}\}$/.test(url)) {
			continue;
		}
		if (!url || url.trim() === '' || !isValidURL(url)) {
			if (social) {
				missingLinks[1].data.push(social.alt);
			} else {
				missingLinks[1].data.push(link.innerText);
			}
		} else {
			if (!urlStatusMap.has(url)) {
				const isReachable = await checkURL(url);
				urlStatusMap.set(url, isReachable);
			}

			const isReachable = urlStatusMap.get(url);
			if (!isReachable) {
				if (social) {
					brokenLinks.push(`${social.alt} (${url})`);
				} else {
					brokenLinks.push(`${link.innerText} (${url})`);
				}
			}
		}
	}

	// check buttons with empty links - using Sublium specific selectors
	const buttons = doc.querySelectorAll('.fk-btn, .fk-button, .fk-email-btn');
	buttons.forEach((element) => {
		if (element.tagName.toLowerCase() !== 'a') {
			missingLinks[0].data.push(element.innerText);
		}
	});

	// check coupon with empty links - using Sublium specific selectors
	const coupon = doc.querySelectorAll('.fk-coupon-btn, .coupon-btn-text');
	coupon.forEach((element) => {
		if (element.tagName.toLowerCase() !== 'a') {
			missingLinks[0].data.push(element.innerText);
		}
	});

	// check menu with empty links - using Sublium specific selectors
	const menu = doc.querySelectorAll('.fk-menu-item, .fk-nav-item');
	menu.forEach((element) => {
		if (element.tagName.toLowerCase() !== 'a') {
			missingLinks[1].data.push(element.innerText);
		}
	});

	// check social icons with empty links - using Sublium specific selectors
	const social = doc.querySelectorAll(
		'.fk-social-icon-wrap, .fk-social-icon'
	);
	social.forEach((element) => {
		const link = element.querySelector('a');
		const img = element.querySelector('img');
		if (!link) {
			missingLinks[1].data.push(img.alt);
		}
	});

	return {
		brokenLinks,
		missingLinks: missingLinks.some((item) => !isEmpty(item.data))
			? missingLinks
			: {},
	};
}

function checkUnsubscribeLink(htmlString) {
	// check if unsubscribe_link or mail_footer is present in the htmlString
	return (
		htmlString.includes('unsubscribe_link') ||
		htmlString.includes('mail_footer')
	);
}

function checkEmailSize(htmlString) {
	const sizeInKB = new Blob([htmlString]).size / 1024;
	return {
		key: 'emailSize',
		size: Math.round(sizeInKB),
	};
}

export async function generateEmailReport(
	htmlString = '',
	content = '',
	isTransactional = false
) {
	const { brokenLinks, missingLinks } = await checkLinksInHtml(htmlString);
	const emailSize = checkEmailSize(htmlString);

	const report = [];
	if (!isEmpty(missingLinks)) {
		report.push({
			key: 'missingLinks',
			list: missingLinks,
		});
	}
	if (!isEmpty(brokenLinks)) {
		report.push({ key: 'brokenLinks', list: brokenLinks });
	}

	if (!isTransactional) {
		const hasUnsubscribeLink = checkUnsubscribeLink(content);
		if (!hasUnsubscribeLink) {
			report.push({
				key: 'unsubscribe',
				desc: __(
					'Insert {{unsubscribe_link}} or {{mail_footer}} merge tag in your email template',
					'sublium-subscriptions-for-woocommerce'
				),
			});
		}
	}

	if (emailSize.size > 100) {
		report.push(emailSize);
	}

	return report;
}
