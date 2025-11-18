import { useEffect } from '@wordpress/element';
import { apiService, getApiParams } from 'SUBLIUM/api/apiServices';
import { UserDispatchers, UserSelectors } from 'SUBLIUM/store/features/users';

const Test = () => {
	const { fetchUserDetails, updateStatus } = UserDispatchers();
	const { isUserLoading } = UserSelectors();
	console.log(isUserLoading);

	useEffect(() => {
		fetchUserDetails();
		updateStatus();

		apiService('/v1/contacts' + getApiParams({ limit: 20, offset: 10 }))
			.then((res) => {
				console.log(res);
			})
			.catch((e) => console.log(e));
	}, []);
	return <>{/* {__('My Dummy Text', 'sublium-subscriptions-for-woocommerce')}  */}</>;
};

export default Test;
