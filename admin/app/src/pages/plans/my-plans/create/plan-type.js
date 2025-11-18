/**
 * External dependencies
 */
import { get } from 'lodash';

/**
 * Internal dependencies
 */
import { Tag } from 'SUBLIUM/components';

const PlanType = ({ plan }) => {
	return (
		<div className="fk-create-plan__plan-type fk-font-normal">
			<div className="fk-flex fk-g12">
				<div className="fk-heading-6">{get(plan, `name`, '')} </div>
				<Tag content={get(plan, `sub_title`, '')} />
			</div>
			<div className="fk-mt-2 fk-text-light fk-text-2">
				{get(plan, `description`, '')}
			</div>
		</div>
	);
};

export default PlanType;
