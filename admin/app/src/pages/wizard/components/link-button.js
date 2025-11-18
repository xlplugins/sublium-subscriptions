import { Button } from 'SUBLIUM/components';

const WizardLinkButton = ({ children, ...props }) => {
	return (
		<Button type="link" className="fk-wizard__link-button" {...props}>
			{children}
		</Button>
	);
};

export default WizardLinkButton;
