/**
 * Internal dependencies
 */
import { FloatingActionsBar } from 'SUBLIUM/components/floating-bulk-actions';
import Search from 'SUBLIUM/components/search';
import useDelete from 'SUBLIUM/hooks/useDelete';
import { PlansSelectors, PlansDispatchers } from 'SUBLIUM/store/features/plans';
import { actionList } from 'SUBLIUM/utils';
import { __ } from '@wordpress/i18n';

const ColumnActions = ({ item }) => {};

export default ColumnActions;

export const ActionItem = (
	bulkActionCount,
	floatingBarProps,
	resetSelection
) => {
	const { fetchPlans } = PlansDispatchers();
	const { isLoading } = PlansSelectors();
	const deletePlan = useDelete(() => fetchPlans(''));

	const reset = () => {
		if (!!resetSelection) {
			resetSelection();
		}
	};

	if (bulkActionCount > 0) {
		return [
			<FloatingActionsBar
				key={'company-bulk-action'}
				actions={actionList(
					__('Plan', 'sublium-subscriptions-for-woocommerce'),
					__('Plans', 'sublium-subscriptions-for-woocommerce'),
					false,
					false,
					bulkActionCount
				)}
				onAction={() => {}}
				inLine={true}
				reset={reset}
				onConfirm={(id) => deletePlan(id)}
				{...floatingBarProps}
			/>,
		];
	}

	return [
		<Search
			key="search"
			isLoading={isLoading}
			setSearchData={(val) => fetchPlans(val)}
		/>,
	];
};
