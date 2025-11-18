import { Placeholder } from 'SUBLIUM/components';

const SettingsPlaceholder = ({ heading = true, count = 10, className }) => {
	return (
		<div className={className}>
			{heading && <Placeholder h={36} w={150} mb={16} />}
			<div className="fk-flex fk-column fk-align-start fk-g24">
				{[...Array(count)].map((_, i) => (
					<div className="fk-flex fk-g24" key={`item-${i}`}>
						<Placeholder h={16} w={240} />
						<Placeholder h={36} w={360} br={8} />
					</div>
				))}
			</div>
		</div>
	);
};

export default SettingsPlaceholder;
