import { parse } from 'qs';
import { getHistory } from '../packages/navigation';
import { useEffect } from '@wordpress/element';

const updateLinkHref = (item) => {
	try {
		const checkURL = parse(
			item.href.substring(item.href.indexOf('admin.php?page') + 10)
		);

		if (!checkURL.page || 'sublium-subscriptions-for-woocommerce' !== checkURL.page) {
			return;
		}

		item.onclick = (e) => {
			e.preventDefault();
			getHistory().push(item.href);
		};
	} catch (e) {
		console.log(e);
	}
};

const updateLinkClasses = (url) => {
	const urlArr = url.split('/');
	url = '/' + urlArr[1];
	Array.from(document.getElementsByClassName('current')).forEach(
		function (item) {
			item.classList.remove('current');
		}
	);

	const submenu = Array.from(
		document.querySelectorAll('.wp-has-current-submenu')
	);
	submenu.forEach(function (element) {
		element.classList.remove('wp-has-current-submenu');
		element.classList.remove('wp-menu-open');
		element.classList.remove('selected');
		element.classList.add('wp-not-current-submenu');
		element.classList.add('menu-top');
	});
	const pageUrl =
		url === '/'
			? 'admin.php?page=sublium'
			: 'admin.php?page=sublium&path=' + url;
	const currentItemsSelector =
		url === '/'
			? `li > a[href$="${pageUrl}"], li > a[href*="${pageUrl}?"]`
			: `li > a[href*="${pageUrl}"], li > a[href*="${pageUrl}/\*"]`;

	const currentItems = document.querySelectorAll(currentItemsSelector);

	Array.from(currentItems).forEach(function (item) {
		item.parentElement.classList.add('current');
	});

	const currentMenu = document.querySelector('#toplevel_page_sublium');
	if (currentMenu) {
		currentMenu.classList.remove('wp-not-current-submenu');
		currentMenu.classList.add('wp-has-current-submenu');
		currentMenu.classList.add('wp-menu-open');
		currentMenu.classList.add('current');
	}

	const wpWrap = document.querySelector('#wpwrap');
	wpWrap.classList.remove('wp-responsive-open');
};
const useWPMenu = () => {
	const query =
		location && location.search ? parse(location.search.substring(1)) : {};

	useEffect(() => {
		Array.from(document.querySelectorAll('#toplevel_page_sublium a')).forEach(
			(item) => updateLinkHref(item)
		);
	}, []);

	useEffect(() => {
		updateLinkClasses(!!query.path ? query.path : '/');
	}, [query]);

	return true;
};

export default useWPMenu;
