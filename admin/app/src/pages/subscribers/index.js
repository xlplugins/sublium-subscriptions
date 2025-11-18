/**
 * External dependencies
 */
import { Route, Switch } from 'react-router-dom';

/**
 * Wordpress dependencies
 */
import { useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import SubscribersListing from './listing';
import { fkSetSiteTitle } from 'SUBLIUM/utils';

const title = __('Subscribers', 'sublium-subscriptions-for-woocommerce');

const Subscribers = ({ setHeader }) => {
	useEffect(() => {
		fkSetSiteTitle(title);
	}, []);
	return (
		<Switch>
			<Route
				exact
				path="/subscriptions/subscribers"
				render={() => <SubscribersListing setHeader={setHeader} />}
			/>
		</Switch>
	);
};

export default Subscribers;
