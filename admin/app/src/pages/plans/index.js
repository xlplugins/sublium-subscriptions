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
import MyPlans from './my-plans';
import PlanDetails from './my-plans/details';
import { MenuDispatchers } from 'SUBLIUM/store/features/menu';
import PageHeader from '../components/header';
import { fkSetSiteTitle } from 'SUBLIUM/utils';

const title = __('My Plans', 'sublium-subscriptions-for-woocommerce');

const PlansPage = () => {
	const { id = '' } = useParams();
	const { setActive } = MenuDispatchers();
	const [header, setHeader] = useState(null);

	useEffect(() => {
		fkSetSiteTitle(title);
		setActive('plans');
	}, []);

	const renderHeader = () => {
		if (id) {
			return null;
		}
		return header ? (
			header
		) : (
			<PageHeader
				title={__('Plans', 'sublium-subscriptions-for-woocommerce')}
			/>
		);
	};

	return (
		<div className="fk-plans-page">
			<Switch>
				<Route
					render={() => (
						<>
							{renderHeader()}
							<Route
								path={['/', '/plans']}
								render={() => <MyPlans setHeader={setHeader} />}
								exact
							/>
							<Route
								path={['/plans/:id', '/plans/:id/:tab']}
								render={() => <PlanDetails />}
								exact
							/>
						</>
					)}
				/>
			</Switch>
		</div>
	);
};

export default PlansPage;
