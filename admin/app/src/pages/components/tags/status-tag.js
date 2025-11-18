import { Tag } from 'SUBLIUM/components';
import { __ } from '@wordpress/i18n';

const StatusTag = ({ status }) => {
	return status ? (
		<Tag content={__('Active', 'sublium-subscriptions-for-woocommerce')} type={'success'} />
	) : (
		<Tag content={__('Draft', 'sublium-subscriptions-for-woocommerce')} type={'warning'} />
	);
};

export default StatusTag;
