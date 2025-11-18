import { Placeholder } from 'SUBLIUM/components';

const PlansPlaceholder = () => {
	return (
		<div className="fk-flex fk-column fk-g16 fk-mt-16 fk-w-full">
			{[...Array(4)].map((_, index) => (
				<div
					key={`fk-plan-details-plan-item-${index}`}
					className="fk-plan-details-plan-item fk-flex fk-g24 fk-w-full fk-space-between fk-border-1 fk-br-8 fk-wrap"
				>
					<div>
						<div className="fk-flex fk-g16">
							<Placeholder w={20} h={20} />
							<Placeholder w={200} h={20} />
						</div>
						<div className="fk-plan-details-plan-item__desc fk-mt-2 fk-text-light">
							<Placeholder w={120} h={16} mt={4} />
						</div>
					</div>
					<Placeholder w={120} h={24} mt={4} />
				</div>
			))}
		</div>
	);
};

export default PlansPlaceholder;
