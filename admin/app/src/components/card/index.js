/**
 * External dependencies
 */
import classnames from 'classnames';
import { isEmpty } from 'lodash';

/**
 * Internal dependencies
 */
import { H, Section } from '../section';
import './style.scss';

const Card = (props) => {
	const {
		action,
		children,
		description,
		isInactive,
		menu,
		title,
		hideHeader,
		bodyClassName,
	} = props;

	const className = classnames('fk-card', props.className, {
		'has-menu': !!menu,
		'has-action': !!action && !isEmpty(action),
		'is-inactive': !!isInactive,
	});

	return (
		<div className={className}>
			{!hideHeader && (
				<>
					{(title || description || action || menu) && (
						<div className="fk-card-header">
							{!!title && (
								<div className="fk-card-title-wrapper">
									<H className="fk-card-title fk-card-header-item">
										{title}
									</H>
									{description && (
										<H className="fk-card-description fk-card-header-item">
											{description}
										</H>
									)}
								</div>
							)}
							{action && (
								<div className="fk-card-action fk-card-header-item">
									{action}
								</div>
							)}
							{menu && (
								<div className="fk-card-menu fk-card-header-item">
									{menu}
								</div>
							)}
						</div>
					)}
					{props.belowHeader && props.belowHeader}
				</>
			)}

			<Section className={classnames('fk-card-body', bodyClassName)}>
				{children}
			</Section>
		</div>
	);
};

export default Card;
