/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import FkTogglerControl from '../toggler-control';

const HORIZONTAL_ALIGN_OPTIONS = [
	{
		key: 'left',
		title: __('Align Left', 'sublium-subscriptions-for-woocommerce'),
		icon: 'align-left',
	},
	{
		key: 'center',
		title: __('Align Center', 'sublium-subscriptions-for-woocommerce'),
		icon: 'align-center',
	},
	{
		key: 'right',
		title: __('Align Right', 'sublium-subscriptions-for-woocommerce'),
		icon: 'align-right',
	},
];

const HORIZONTAL_ALIGN_CONTENT_OPTIONS = [
	{
		key: 'left',
		title: __('Left', 'sublium-subscriptions-for-woocommerce'),
		icon: 'content-left',
	},
	{
		key: 'center',
		title: __('Center', 'sublium-subscriptions-for-woocommerce'),
		icon: 'content-center',
	},
	{
		key: 'right',
		title: __('Right', 'sublium-subscriptions-for-woocommerce'),
		icon: 'content-right',
	},
];

const ALL_HORIZONTAL_ALIGN_OPTIONS = [
	{
		key: 'left',
		title: __('Align Left', 'sublium-subscriptions-for-woocommerce'),
		icon: 'align-left',
	},
	{
		key: 'center',
		title: __('Align Center', 'sublium-subscriptions-for-woocommerce'),
		icon: 'align-center',
	},
	{
		key: 'right',
		title: __('Align Right', 'sublium-subscriptions-for-woocommerce'),
		icon: 'align-right',
	},
	{
		key: 'justify',
		title: __('Justify', 'sublium-subscriptions-for-woocommerce'),
		icon: 'justify',
	},
];

const VERTICAL_ALIGN_OPTIONS = [
	{
		key: 'top',
		title: __('Vertical Top', 'sublium-subscriptions-for-woocommerce'),
		icon: 'vertical-top',
	},
	{
		key: 'middle',
		title: __('Vertical Middle', 'sublium-subscriptions-for-woocommerce'),
		icon: 'vertical-middle',
	},
	{
		key: 'bottom',
		title: __('Vertical Bottom', 'sublium-subscriptions-for-woocommerce'),
		icon: 'vertical-bottom',
	},
];

const CONTROLS = {
	horizontal: HORIZONTAL_ALIGN_OPTIONS,
	'all-horizontal': ALL_HORIZONTAL_ALIGN_OPTIONS,
	'horizontal-block': HORIZONTAL_ALIGN_CONTENT_OPTIONS,
	vertical: VERTICAL_ALIGN_OPTIONS,
};

const FKAlignmentControl = (props) => {
	const {
		label,
		className,
		value,
		onChange,
		controls = 'all-horizontal',
	} = props;

	return (
		<FkTogglerControl
			label={label}
			className={className}
			options={CONTROLS[controls]}
			value={value}
			onChange={onChange}
			iconSize={16}
		/>
	);
};

export default FKAlignmentControl;
