/**
 * External dependencies
 */
import { Route, Switch } from 'react-router-dom';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import LogsListing from './listing';
import LogDetails from './details';
import PageHeader from '../../components/header';

const LogsPage = () => {
	return (
		<div className="fk-logs-page">
			<Switch>
				<Route
					exact
					path={['/settings/logs', '/settings/logs/']}
					render={() => (
						<>
							<PageHeader
								title={__(
									'Logs',
									'sublium-subscriptions-for-woocommerce'
								)}
							/>
							<LogsListing />
						</>
					)}
				/>
				<Route
					exact
					path="/settings/logs/:filename"
					render={() => <LogDetails />}
				/>
			</Switch>
		</div>
	);
};

export default LogsPage;
