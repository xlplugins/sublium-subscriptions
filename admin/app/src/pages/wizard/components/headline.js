const WizardHeadline = ({ title, description }) => {
	return (
		<div className={'fk-wizard-header fk-flex fk-column fk-align-center'}>
			<div className={'fk-heading-2'}>{title}</div>
			{description && (
				<div className={'fk-text-3 fk-mt-4'}>
					{description}
				</div>
			)}
		</div>
	);
};

export default WizardHeadline;
