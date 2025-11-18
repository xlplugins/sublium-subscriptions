import { Button } from 'SUBLIUM/components';

const WizardPrimaryButton = ({ children, ...props }) => {
	return (
		<Button type="primary" className="fk-wizard__primary-button" {...props}>
			{children}
		</Button>
	);
};

export default WizardPrimaryButton;
