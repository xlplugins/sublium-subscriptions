/**
 * External dependencies
 */
import { find, get } from 'lodash';

/**
 * Wordpress dependencies
 */
import { renderToString, useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { Tiles } from 'SUBLIUM/components';
import {
	analyticsDispatchers,
	analyticsSelectors,
} from 'SUBLIUM/store/features/analytics';
import { loadOverviewData } from './utils';

const AnalyticsTiles = (props) => {
	const {
		filters = {},
		page,
		section,
		getSampleData,
		showSampleData,
		placeholderCount = 4,
		tooltip,
		title = __('Overview', 'sublium-subscriptions-for-woocommerce'),
		isProFeature
	} = props;
	const { setData } = analyticsDispatchers();
	const { getData } = analyticsSelectors();
	const storeKey = `${page}.${section}`;
	const data = getData(storeKey);
	const { loading = false, data: items = [] } = data || {};

	const periodFilter = get(
		find(filters, ({ filter }) => filter === 'period'),
		'data',
		{}
	);
	const compare = get(
		find(filters, ({ filter }) => filter === 'compare'),
		'data',
		'none'
	);
	const comapreVal = compare === 'none' ? 'previous_period' : compare;

	useEffect(() => {
		if (showSampleData) {
			// Show sample data (for analytics pages in lite mode)
			setData(storeKey, { data: getSampleData() });
		} else {
			// Fetch real data (for dashboard)
			loadOverviewData({
				filters,
				setData: (value) => setData(storeKey, value),
				section,
				page,
			});
		}
	}, [filters, showSampleData]);

	return (
		<Tiles
			items={items}
			title={title}
			isLoading={loading}
			placeholderCount={placeholderCount}
			tooltip={tooltip}
			isProFeature={isProFeature}
		/>
	);
};

export default AnalyticsTiles;
