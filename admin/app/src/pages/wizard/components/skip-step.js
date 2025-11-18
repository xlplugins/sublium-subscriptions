import { __ } from '@wordpress/i18n';
import { WizardDispatchers } from 'SUBLIUM/store/features/wizard';
import { Button } from 'SUBLIUM/components';
import { useToastMessages } from 'SUBLIUM/hooks';

const WizardSkipStep = () => {
	const { nextStep } = WizardDispatchers();
	const { resetToastMessages } = useToastMessages();
	const onSkip = () => {
		nextStep();
		resetToastMessages();
	};
	return (
		<div
			className="fk-wizard__skip-step fk-heading-4 fk-mt-24 fk-cursor-pointer"
			onClick={onSkip}
		>
			{__('Skip this Step', 'sublium-subscriptions-for-woocommerce')}
		</div>
	);
};

export const WizardSkipStepFooter = () => {
	const { nextStep } = WizardDispatchers();
	const { resetToastMessages } = useToastMessages();
	const onSkip = () => {
		nextStep();
		resetToastMessages();
	};
	return (
		<Button className="fk-bg-grey-3" onClick={onSkip}>
			{__('Skip', 'sublium-subscriptions-for-woocommerce')}
		</Button>
	);
};

export default WizardSkipStep;
