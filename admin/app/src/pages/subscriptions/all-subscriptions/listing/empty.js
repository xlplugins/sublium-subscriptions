/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { getImgPath, userHasPermission, getLearMoreLink } from 'SUBLIUM/utils';
import ZeroState from 'SUBLIUM/components/zero-state';
import CreatePlan from '../../../plans/my-plans/create';

const EmptyState = ({ type = 'installments' }) => {
	const [showModal, setShowModal] = useState(false);

	const installment = [
		{
			type: 'image-desc',
			data: [
				{
					img: getImgPath('zero-state/installment1.png'),
					title: (
						<span>
							{__('Set Up an Installment Option', 'sublium-subscriptions-for-woocommerce')}
						</span>
					),
					desc: (
						<span>
							{__(
								'Offer flexible payment plans to make purchases easier for your customers.',
								'sublium-subscriptions-for-woocommerce'
							)}
						</span>
					),
				},
				{
					img: getImgPath('zero-state/installment2.png'),
					title: __('Control Your Installment Options', 'sublium-subscriptions-for-woocommerce'),
					desc: (
						<span>
							{__(
								'Easily update and monitor your installment plans to enhance customer satisfaction.',
								'sublium-subscriptions-for-woocommerce'
							)}
						</span>
					),
				},
			],
		},
		...(userHasPermission('plan', 'create')
			? [
					{
						type: 'buttons',
						data: {
							buttons: [
								{
									text: (
										<span>
											{__('Create Plan', 'sublium-subscriptions-for-woocommerce')}
										</span>
									),
								},
							],
						},
					},
				]
			: []),
		{
			type: 'link-wth-text',
			data: {
				text: __('Curious about Installment Plan?', 'sublium-subscriptions-for-woocommerce'),
				link: getLearMoreLink('installment'),
				linkText: __('Learn More', 'sublium-subscriptions-for-woocommerce'),
			},
		},
	];

	const subscribeAndSave = [
		{
			type: 'image-desc',
			data: [
				{
					img: getImgPath('zero-state/SubscribeandSave1.png'),
					title: (
						<span>
							{__('Start Your Subscription Journey', 'sublium-subscriptions-for-woocommerce')}
						</span>
					),
					desc: (
						<span>
							{__(
								'Set up a Subscribe & Save plan to offer customers recurring deliveries and savings.',
								'sublium-subscriptions-for-woocommerce'
							)}
						</span>
					),
				},
				{
					img: getImgPath('zero-state/SubscribeandSave2.png'),
					title: __('Manage Your Subscription Offerings', 'sublium-subscriptions-for-woocommerce'),
					desc: (
						<span>
							{__(
								'Easily manage and optimize your Subscribe & Save plans to keep customers returning.',
								'sublium-subscriptions-for-woocommerce'
							)}
						</span>
					),
				},
			],
		},
		...(userHasPermission('plan', 'create')
			? [
					{
						type: 'buttons',
						data: {
							buttons: [
								{
									text: (
										<span>
											{__('Create Plan', 'sublium-subscriptions-for-woocommerce')}{' '}
										</span>
									),
								},
							],
						},
					},
				]
			: []),
		{
			type: 'link-wth-text',
			data: {
				text: __('Curious about subscribe and save plan?', 'sublium-subscriptions-for-woocommerce'),
				link: getLearMoreLink('subscribe-and-save'),
				linkText: __('Learn More', 'sublium-subscriptions-for-woocommerce'),
			},
		},
	];
	return (
		<>
			<ZeroState
				data={type === 'installments' ? installment : subscribeAndSave}
				handleButtonClick={() => {
					setShowModal(true);
				}}
			/>
			{showModal && (
				<CreatePlan onRequestClose={() => setShowModal(false)} />
			)}
		</>
	);
};

export default EmptyState;
