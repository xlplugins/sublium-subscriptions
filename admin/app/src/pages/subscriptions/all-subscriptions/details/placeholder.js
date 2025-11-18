import { Placeholder } from 'SUBLIUM/components';

const SubscriptionPlaceholder = () => {
	return (
		<>
			<div className="fk-subscriptions-preview__body fk-mt-24">
				<div>
					<div className="fk-border-bottom-1 fk-pb-8 fk-mb-24 fk-heading-3">
						<Placeholder h={24} w={100} />
					</div>
					<div className="fk-subscriptions-preview__details-section">
						{[...Array(5)].map((_, index) => (
							<div key={`details-1-${index}`}>
								<Placeholder h={20} w={60} mb={4} />
								<Placeholder h={20} w={120} />
							</div>
						))}
					</div>
					<div className="fk-border-bottom-1 fk-pb-8 fk-mb-16 fk-heading-3 fk-mt-36">
						<Placeholder h={24} w={100} />
					</div>
					<div className="fk-subscriptions-preview__details-section">
						{[...Array(5)].map((_, index) => (
							<div key={`details-2-${index}`}>
								<Placeholder h={20} w={60} mb={4} />
								<Placeholder h={20} w={120} />
							</div>
						))}
					</div>
				</div>
				<div>
					<div className="fk-border-bottom-1 fk-pb-8 fk-flex fk-g24">
						<Placeholder h={24} w={60} />
						<Placeholder h={24} w={60} />
					</div>
					<div className="fk-subscriptions-preview__plan-details-container fk-br-8 fk-p-16 fk-mt-16">
						<Placeholder h={28} w={150} mb={12} />
						<div className="fk-subscriptions-preview__plan-details">
							{[...Array(6)].map((_, index) => (
								<div key={`details-3-${index}`}>
									<Placeholder h={20} w={60} mb={4} />
									<Placeholder h={20} w={120} />
								</div>
							))}
						</div>
					</div>
					<div className="fk-border-bottom-1 fk-pb-8 fk-mb-16 fk-heading-3 fk-mt-36">
						<Placeholder h={24} w={200} />
					</div>
					{[...Array(4)].map((_, index) => (
						<div
							key={`details-4-${index}`}
							className="fk-flex fk-space-between fk-g8"
						>
							<Placeholder h={20} w={120} mb={16} />
							<Placeholder h={20} w={60} />
						</div>
					))}
					<div className="fk-border-bottom-1 fk-pb-8 fk-mb-16 fk-heading-3 fk-mt-36">
						<Placeholder h={24} w={200} />
					</div>
					<Placeholder h={200} w={'100%'} br={8} />
					<div className="fk-flex fk-column fk-g24 fk-align-start fk-mt-16">
						{[...Array(4)].map((_, index) => (
							<div key={`details-5-${index}`}>
								<Placeholder h={24} w={200} mb={8} />
								<Placeholder h={24} w={'80%'} />
							</div>
						))}
					</div>
				</div>
			</div>
		</>
	);
};
export default SubscriptionPlaceholder;
