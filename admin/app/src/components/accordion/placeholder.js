/**
 * Internal dependencies
 */
import './style.scss';
import Placeholder from '../placeholder';

const AccordionPlaceholder = ({ count = 10, className = '' }) => {
	return (
		<div className={`fk-accordion-placeholder ${className}`}>
			{[...Array(count)].map((v, i) => (
				<div
					className="fk-mb-16 fk-c-s-collapsible"
					key={`fk-accordion-placeholder__${i}`}
					data-accordion={i}
				>
					<Placeholder w={240} h={20} />
					<Placeholder w={40} h={20} />
				</div>
			))}
		</div>
	);
};

export default AccordionPlaceholder;
