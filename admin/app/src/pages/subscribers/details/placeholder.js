import classNames from 'classnames';
import { Placeholder } from 'SUBLIUM/components';
import CartSummaryPlaceholder from 'SUBLIUM/pages/components/cart-summary/placeholder';

const SubscriberPlaceholder = () => {
	return (
		<div className="fk-subscribers-preview">
			<div className="fk-page-header-wrapper ">
				<Placeholder w={200} h={36} />
			</div>
			<div className="fk-subscribers-preview__body">
				<div>
					<div className="fk-border-bottom-1 fk-pb-8 fk-mb-24 fk-heading-3">
						<Placeholder h={24} w={100} />
					</div>
					<div className="fk-subscribers-preview__details-section">
						{[...Array(7)].map((_, index) => (
							<div
								key={`details-1-${index}`}
								className={classNames({
									'is-full': index > 4,
								})}
							>
								<Placeholder h={20} w={60} mb={4} />
								<Placeholder h={20} w={120} />
							</div>
						))}
					</div>
				</div>
				<div>
					<div className="fk-border-bottom-1 fk-flex fk-g24 fk-pb-4 fk-pt-12 fk-w-full">
						<Placeholder h={16} w={80} />
						<Placeholder h={16} w={80} />
						<Placeholder h={16} w={80} />
					</div>
					<div className="fk-mt-24">
						<div className="fk-border-1 fk-br-12 fk-overflow-hidden fk-p-24 ">
							<Placeholder h={24} w={100} />
							<div className="fk-subscribers-preview__subscriptions-overview-content fk-mt-10">
								{[...Array(3)].map((_, index) => {
									return (
										<div key={index}>
											<Placeholder h={20} w={120} />
											<Placeholder h={20} w={80} mt={4} />
										</div>
									);
								})}
							</div>
						</div>
					</div>
					<div className="fk-mt-24 fk-flex fk-column fk-g24 fk-align-start">
						{[...Array(3)].map((_, i) =>
							i === 0 ? (
								<div
									className="fk-border-1 fk-br-12 fk-overflow-hidden fk-w-full"
									key={`cart-summary-${i}`}
								>
									<div className="fk-heading-5 fk-flex fk-space-between fk-p-10-24 fk-border-bottom-1 fk-bg-grey">
										<Placeholder h={20} w={100} />
										<Placeholder h={20} w={100} />
									</div>
									<div className="fk-p-16">
										<CartSummaryPlaceholder />
									</div>
								</div>
							) : (
								<div
									className="fk-flex fk-space-between fk-p-12-16 fk-border-1 fk-br-12 fk-overflow-hidden fk-w-full"
									key={`cart-summary-${i}`}
								>
									<Placeholder h={20} w={150} />
									<Placeholder h={30} w={100} br={8} />
								</div>
							)
						)}
					</div>
				</div>
			</div>
		</div>
	);
};
export default SubscriberPlaceholder;
