/**
 * External dependencies
 */
import { get, isEmpty, noop } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { apiService } from 'SUBLIUM/api/apiServices';
import { FkLoader, Placeholder, useSnackbar } from 'SUBLIUM/components';
import FkCheckbox from 'SUBLIUM/components/checkbox';
import ConfirmationModal from 'SUBLIUM/pages/components/confirmation-modal';

const OneTimePurchaseToggle = ({ item, checked, onSuccess = noop }) => {
	const [confirmationData, setConfirmationData] = useState(false);
	const { showSnackbar } = useSnackbar();

	const allowOneTime = checked;

	const getOneTimePlans = async () => {
		const response = await apiService(
			`/v1/plans-group/check-product-plans/${get(item, 'id')}`,
			'GET'
		);
		return response;
	};

	const updateOneTimePurchase = async (allowOneTime) => {
		const response = await apiService(
			`/v1/plans-group/one-time-purchase/${get(item, 'id')}`,
			'POST',
			{
				status: allowOneTime,
			}
		);
		return response;
	};

	const handleConfirm = async () => {
		const valToUpdate = !allowOneTime;
		setConfirmationData({ ...confirmationData, isLoading: true });
		await updateOneTimePurchase(valToUpdate);
		onSuccess(valToUpdate);
		setConfirmationData(false);
		showSnackbar(
			__('One time purchase ', 'sublium-subscriptions-for-woocommerce') +
				(valToUpdate
					? __('enabled', 'sublium-subscriptions-for-woocommerce')
					: __('disabled', 'sublium-subscriptions-for-woocommerce'))
		);
	};

	const handleClick = () => {
		const isEnabling = !allowOneTime;

		// Show loading state while checking for affected plans
		setConfirmationData({
			title: {
				name: __(
					'Allow One Time Purchase',
					'sublium-subscriptions-for-woocommerce'
				),
			},
			description: (
				<>
					<Placeholder w={'100%'} h={16} />
					<Placeholder w={'80%'} h={16} mt={8} />
					<Placeholder w={'70%'} h={16} mt={8} />
				</>
			),
			disabled: true,
		});

		// Check for affected plans in both cases
		getOneTimePlans()
			.then((data) => {
				setConfirmationData({
					title: {
						name: isEnabling
							? __(
									'Enable One Time Purchase',
									'sublium-subscriptions-for-woocommerce'
							  )
							: __(
									'Disable One Time Purchase',
									'sublium-subscriptions-for-woocommerce'
							  ),
					},
					description: (
						<div>
							{isEnabling ? (
								// Enabling one-time purchase
								<>
									{!isEmpty(data.plans) ? (
										<>
											{__(
												'If you turn on the one-time purchase, it will also be turned on in all plans that include this product.',
												'sublium-subscriptions-for-woocommerce'
											)}
											<br />
											<br />
											{__(
												'The following plans currently include this product:',
												'sublium-subscriptions-for-woocommerce'
											)}
											<ul>
												{data.plans.map((plan) => (
													<li key={plan.id}>
														{plan.title}
													</li>
												))}
											</ul>
										</>
									) : (
										__(
											'You are about to enable one-time purchase for this product. Customers will be able to purchase this product without a subscription.',
											'sublium-subscriptions-for-woocommerce'
										)
									)}
								</>
							) : (
								// Disabling one-time purchase
								<>
									{!isEmpty(data.plans) ? (
										<>
											{__(
												'If you turn off the one-time purchase, it will also be turned off in all plans that include this product.',
												'sublium-subscriptions-for-woocommerce'
											)}
											<br />
											<br />
											{__(
												'The following plans currently have one-time purchase enabled for this product:',
												'sublium-subscriptions-for-woocommerce'
											)}
											<ul>
												{data.plans.map((plan) => (
													<li key={plan.id}>
														{plan.title}
													</li>
												))}
											</ul>
										</>
									) : (
										__(
											'You are about to turn off one-time purchase for this product. Customers will no longer be able to purchase this product without a subscription.',
											'sublium-subscriptions-for-woocommerce'
										)
									)}
								</>
							)}
						</div>
					),
				});
			})
			.catch((error) => {
				showSnackbar(error.message);
				setConfirmationData({});
			});
	};

	return (
		<>
			<FkCheckbox
				label={__(
					'Allow One Time Purchase',
					'sublium-subscriptions-for-woocommerce'
				)}
				checked={allowOneTime}
				onChange={handleClick}
			/>
			<ConfirmationModal
				confirmationData={confirmationData}
				setConfirmationData={setConfirmationData}
				onConfirm={handleConfirm}
			/>
		</>
	);
};

export default OneTimePurchaseToggle;
