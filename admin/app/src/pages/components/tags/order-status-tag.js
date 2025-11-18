import { Tag } from 'SUBLIUM/components';
import { getOrderStatus } from 'SUBLIUM/utils';

const STATUS_TYPE_MAP = {
	processing: 'primary',
	completed: 'success',
	failed: 'danger',
	cancelled: 'danger',
	'on-hold': 'warning',
	pending: 'warning',
};

const OrderStatusTag = ({ status = '' }) => {
	const statusText = getOrderStatus(status);
	const type = STATUS_TYPE_MAP[status];
	return <Tag content={statusText} type={type} />;
};

export default OrderStatusTag;
