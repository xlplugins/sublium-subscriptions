/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import WizardHeadline from '../components/headline';
import WizardPrimaryButton from '../components/primary-button';
import { TextControl } from 'SUBLIUM/components';
import {
	WizardDispatchers,
	WizardSelectors,
} from 'SUBLIUM/store/features/wizard';
import WizardSkipStep from '../components/skip-step';
import { apiService } from 'SUBLIUM/api/apiServices';

const FillOptin = () => {
	const { adminEmail } = WizardSelectors();
	const [email, setEmail] = useState(adminEmail);
	const [isLoading, setLoading] = useState(false);
	const { nextStep } = WizardDispatchers();
	const handleAction = () => {
		setLoading(true);
		apiService('/v1/settings/optin', 'POST', {
			optin_mail: email,
		})
			.then(() => {
				nextStep();
				setLoading(false);
			})
			.catch((error) => {
				console.log(error);
				setLoading(false);
				nextStep();
			});
	};
	return (
		<div className="fk-wizard__content">
			<WizardHeadline
				title={__('You’re almost done!', 'sublium-subscriptions-for-woocommerce')}
				description={__(
					'We send out helpful video tutorials and guides that help you build high converting subscriptions.',
					'sublium-subscriptions-for-woocommerce'
				)}
			/>
			<TextControl
				label={__('Email', 'sublium-subscriptions-for-woocommerce')}
				placeholder={__('Enter your email', 'sublium-subscriptions-for-woocommerce')}
				value={email}
				onChange={(value) => setEmail(value)}
				className="fk-wizard__optin-email"
			/>
			<WizardPrimaryButton
				onClick={handleAction}
				isLoading={isLoading}
				disabled={isLoading}
			>
				{__('Continue', 'sublium-subscriptions-for-woocommerce')}
			</WizardPrimaryButton>
			<WizardSkipStep />
		</div>
	);
};

export default FillOptin;
