/**
 * Internal dependencies
 */
import SVGIcon from '../svg-icon';
import './style.scss';

const Timeline = ({ steps = [] }) => {
	return (
		<div className="fk-timeline">
			{steps.map((step, index) => {
				const { title, body, icon } = step;
				return (
					<section className="fk-item" key={index}>
						<div className="fk-title">
							{icon ? (
								<span className="fk-icon-status">
									<SVGIcon icon={icon} size={'16'} />
								</span>
							) : (
								<span className="fk-status"></span>
							)}
							<span>{title}</span>
						</div>
						{body}
					</section>
				);
			})}
		</div>
	);
};

export default Timeline;
