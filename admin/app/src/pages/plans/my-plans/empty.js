/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { getImgPath, getLearMoreLink, userHasPermission } from 'SUBLIUM/utils';
import ZeroState from 'SUBLIUM/components/zero-state';
import Create from './create';

const EmptyState = () => {
	const [showModal, setShowModal] = useState(false);

	return (
		<>
			<ZeroState
				data={emptyPlanData}
				handleButtonClick={() => setShowModal(true)}
			/>
			{showModal && <Create onRequestClose={() => setShowModal(false)} />}
		</>
	);
};

export default EmptyState;

export const emptyPlanData = [
	{
		type: 'image-desc',
		data: [
			{
				img: getImgPath('zero-state/plan1.png'),
				title: <span>{__('Create Plan', 'sublium-subscriptions-for-woocommerce')}</span>,
				desc: (
					<span>
						{__(
							'Choose from flexible plans: Subscribe & save, recurring auto-renewal, or installment options to meet your business needs.',
							'sublium-subscriptions-for-woocommerce'
						)}
					</span>
				),
			},
			{
				img: getImgPath('zero-state/plan2.png'),
				title: __('Custom Selling Plans', 'sublium-subscriptions-for-woocommerce'),
				desc: (
					<span>
						{__(
							'Create multiple selling plans under one parent plan and allocate products with more customized options.',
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
										{__(
											'Create Plan',
											'sublium-subscriptions-for-woocommerce'
										)}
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
			text: __('Curious about Plan? ', 'sublium-subscriptions-for-woocommerce'),
			link: getLearMoreLink('plans', ['Plans', 'Learn', 'More']),
			linkText: __('Learn More', 'sublium-subscriptions-for-woocommerce'),
		},
	},
];
