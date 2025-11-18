/**
 * External dependencies
 */
import { Route, Switch, useParams } from 'react-router-dom';

/**
 * Wordpress dependencies
 */
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Wordpress dependencies
 */
import './style.scss';
import SubscriptionsSidebar from './sidebar';
import AllSubscriptions from './all-subscriptions/listing';
import Activity from './activity';
import { MenuDispatchers } from 'SUBLIUM/store/features/menu';
import PageHeader from '../components/header';
import SubscriptionDetails from './all-subscriptions/details';
import Subscribers from '../subscribers';
import SubscribersDetails from '../subscribers/details';

const SubscriptionsPage = () => {
	const { tab = '' } = useParams();
	const { setActive } = MenuDispatchers();
	const [header, setHeader] = useState(null);

	useEffect(() => {
		setActive('subscriptions');
	}, []);

	return (
		<div className="fk-subscriptions-page">
			<Switch>
				<Route
					path={[
						'/subscriptions',
						'/subscriptions/activity',
						'/subscriptions/subscribers',
					]}
					exact
					render={() => (
						<>
							{header ? (
								header
							) : (
								<PageHeader
									title={
										tab === 'activity'
											? __('Activity Logs', 'sublium-subscriptions-for-woocommerce')
											: tab === 'subscribers'
												? __('Subscribers', 'sublium-subscriptions-for-woocommerce')
												: __('Subscriptions', 'sublium-subscriptions-for-woocommerce')
									}
								/>
							)}
							<SubscriptionsSidebar
								tab={tab}
								content={
									<>
										<Switch>
											<Route
												path={['/subscriptions']}
												render={() => (
													<AllSubscriptions
														setHeader={setHeader}
													/>
												)}
												exact
											/>
											<Route
												path={[
													'/subscriptions/activity',
												]}
												render={() => (
													<Activity
														setHeader={setHeader}
													/>
												)}
												exact
											/>
											<Route
												path={[
													'/subscriptions/subscribers',
												]}
												render={() => (
													<Subscribers
														setHeader={setHeader}
													/>
												)}
												exact
											/>
										</Switch>
									</>
								}
							/>
						</>
					)}
				/>
				<Route
					exact
					path="/subscriptions/subscribers/:id"
					render={() => <SubscribersDetails />}
				/>
				<Route
					path={['/subscriptions/:id', '/subscriptions/:id/:action']}
					render={() => <SubscriptionDetails />}
					exact
				/>
			</Switch>
		</div>
	);
};

export default SubscriptionsPage;
