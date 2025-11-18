/**
 * Internal dependencies
 */
import { useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import ActivityLogsTable from 'SUBLIUM/pages/components/activity-logs-table';
import { activityDispatchers } from 'SUBLIUM/store/features/activity';
import { fkSetSiteTitle } from 'SUBLIUM/utils';

const title = __('Activity Logs', 'sublium-subscriptions-for-woocommerce');
const Activity = ({ setHeader }) => {
	const { reset } = activityDispatchers();

	useEffect(() => {
		fkSetSiteTitle(title);
		return () => {
			reset();
		};
	}, []);

	return (
		<ActivityLogsTable
			type="all"
			showHeader={false}
			setHeader={setHeader}
		/>
	);
};

export default Activity;
