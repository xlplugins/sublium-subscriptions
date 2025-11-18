import { Tag } from 'SUBLIUM/components';
import { SUBSCRIPTION_STATUS, subscriptionsStatuses } from 'SUBLIUM/utils';

const SubscriptionStatusTag = ({ status }) => {
	let tagType = 'default';

	switch (parseInt(status)) {
		case SUBSCRIPTION_STATUS.TRIALING:
		case SUBSCRIPTION_STATUS.ACTIVE:
			tagType = 'success';
			break;
		case SUBSCRIPTION_STATUS.COMPLETED:
			tagType = 'primary';
			break;
		case SUBSCRIPTION_STATUS.ONHOLD:
		case SUBSCRIPTION_STATUS.DISPUTED:
		case SUBSCRIPTION_STATUS.CANCELLED:
		case SUBSCRIPTION_STATUS.PENDING_CANCEL:
			tagType = 'danger';
			break;
		case SUBSCRIPTION_STATUS.PAUSED:
			tagType = 'warning';
			break;

		default:
			break;
	}
	return <Tag type={tagType} content={subscriptionsStatuses[status]} />;
};
export default SubscriptionStatusTag;
