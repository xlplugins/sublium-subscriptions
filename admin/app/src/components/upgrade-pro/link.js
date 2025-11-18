import { __ } from "@wordpress/i18n";

const UpgradeProLink = ({
	link,
	label = __('Upgrade to Pro', 'sublium-subscriptions-for-woocommerce'),
	className,
}) => {
	return (
		<a href={link} className={className} target="_blank" rel="noreferrer noopener">
			{label}
		</a>
	);
};

export default UpgradeProLink;