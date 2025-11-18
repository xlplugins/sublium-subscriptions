import {
	icon404,
	noDataTableIcon,
	noInternetIcon,
	noResultIcon,
	searchIcon,
	techErrorIcon,
} from './svg';
import { __ } from '@wordpress/i18n';

export const errorStateData = {
	noIntenet: {
		icon: noInternetIcon,
		heading: __(`No Internet Connection`, 'sublium-subscriptions-for-woocommerce'),
		desc: __(
			`We're sorry, but it seems like there's a problem with your internet connection`,
			'sublium-subscriptions-for-woocommerce'
		),
	},
	404: {
		icon: icon404,
		heading: __('PAGE NOT FOUND', 'sublium-subscriptions-for-woocommerce'),
		desc: __(
			'The page you are looking for doesn’t exist',
			'sublium-subscriptions-for-woocommerce'
		),
	},
	techError: {
		icon: techErrorIcon,
		heading: __(
			'Oops! Something went wrong . Try Refreshing',
			'sublium-subscriptions-for-woocommerce'
		),
		headingClass: 'fk-style-3',
	},
	noResult: {
		icon: noResultIcon,
		heading: __('Oops! No Result Found', 'sublium-subscriptions-for-woocommerce'),
		headingClass: 'fk-style-2',
	},
	emptyTable: {
		icon: noDataTableIcon,
		heading: __('No Data Available', 'sublium-subscriptions-for-woocommerce'),
		headingClass: 'fk-style-4',
	},
	search: {
		icon: searchIcon,
		heading: __('Wait! we are scanning your system', 'sublium-subscriptions-for-woocommerce'),
		headingClass: 'fk-style-2',
	},
};
