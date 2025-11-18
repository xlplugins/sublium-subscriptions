/**
 * Internal dependencies
 */
import { Placeholder } from 'SUBLIUM/components';
import TablePlaceholder from 'SUBLIUM/components/table/placeholder';
import { PlanHeaders } from './selling-plans-table/headers';

const PlanProductsPlaceholder = ({ className, count = 10, header = true }) => {
	return (
		<div className={className}>
			{header && (
				<div className="fk-flex fk-space-between fk-g24 fk-mb-16">
					<Placeholder h={20} w={104} />
					<Placeholder h={30} w={104} br={8} />
				</div>
			)}
			<div
				className={
					'fk-plan-details-products fk-flex fk-column fk-g16 fk-center fk-p-48'
				}
			>
				{[...Array(count)].map((_, i) => (
					<div key={i} className="fk-w-full fk-border-1 fk-br-8">
						<div className="fk-p-12-16 fk-flex fk-space-between">
							<Placeholder h={36} w={240} />
							<Placeholder h={20} w={92} />
						</div>
						{i == 0 && (
							<>
								<TablePlaceholder
									numberOfRows={1}
									headers={PlanHeaders[1]}
									className="fk-p-16 fk-border-top-1"
								/>
								<div className="fk-flex fk-space-between fk-border-top-1 fk-p-12-16">
									<Placeholder h={20} w={180} />
									<Placeholder h={36} w={68} br={8} />
								</div>
							</>
						)}
					</div>
				))}
			</div>
		</div>
	);
};
export default PlanProductsPlaceholder;
