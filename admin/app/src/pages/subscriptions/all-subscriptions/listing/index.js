/**
 * External dependencies
 */
import { Route, Switch, useParams } from 'react-router-dom';

/**
 * Wordpress dependencies
 */
import { useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import SubscriptionsListing from './listing';
import { SubscriptionsDispatchers } from 'SUBLIUM/store/features/subscriptions';
import { fkSetSiteTitle } from 'SUBLIUM/utils';

const SubscriptionsPage = ({ setHeader }) => {
	const { type } = useParams();
	const { reset } = SubscriptionsDispatchers();
	const title = __('Subscriptions', 'sublium-subscriptions-for-woocommerce');

	useEffect(() => {
		fkSetSiteTitle(title);
		return () => {
			reset();
		};
	}, []);

	return (
		<div className="fk-subscriptions-page">
			<Switch>
				<Route
					path={['/subscriptions']}
					exact
					render={() => (
						<SubscriptionsListing
							key={`subscription-${type}`}
							setHeader={setHeader}
						/>
					)}
				/>
			</Switch>
		</div>
	);
};

export default SubscriptionsPage;
