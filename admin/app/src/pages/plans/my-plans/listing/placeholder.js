/**
 * External dependencies
 */
import classNames from 'classnames';

/**
 * Internal dependencies
 */
import { Placeholder } from 'SUBLIUM/components';

const ListingPlaceholder = () => {
	return (
		<div className="fk-plans-listing-wrap">
			<div className="fk-plans-listing fk-flex fk-column fk-g24 fk-align-start">
				{[...Array(10)].map((_, id) => (
					<div
						key={`plan-listing-${id}`}
						className={classNames(
							'fk-plans-listing__item fk-w-full'
						)}
					>
						<div className="fk-flex fk-space-between fk-g24">
							<div className="fk-plans-listing__item-left">
								<div className="fk-flex fk-g12">
									<Placeholder w={20} h={20} />
									<Placeholder w={150} h={20} />
									<Placeholder w={100} h={20} br={45} />
									<Placeholder w={60} h={20} br={45} />
								</div>
								<div className="fk-flex fk-g8 fk-text-light fk-ml-32">
									<Placeholder w={150} h={16} mt={4} />
								</div>
							</div>
							{/* <div>
								<Placeholder w={48} h={24} br={45} />
							</div> */}
						</div>
						{/* <div className="fk-plans-listing__sub-item fk-flex fk-space-between">
							<div className="fk-flex fk-space-between fk-g24">
								<div className="fk-flex fk-column fk-g4">
									<Placeholder w={8} h={48} />
								</div>
								<div>
									<Placeholder w={150} h={20} />
									<Placeholder w={150} h={16} mt={4} />

									<div className="fk-flex fk-g8 fk-mt-10">
										<Placeholder w={100} h={20} br={4} />
										<Placeholder w={60} h={20} br={4} />
									</div>
								</div>
							</div>
							<div>
								<Placeholder w={48} h={24} br={45} />
							</div>
						</div> */}
					</div>
				))}
			</div>
		</div>
	);
};

export default ListingPlaceholder;
