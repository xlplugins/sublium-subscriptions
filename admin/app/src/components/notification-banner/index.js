/**
 * External dependecnies
 */
import classNames from 'classnames';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import SVGIcon from '../svg-icon';
import './style.scss';
import { noop } from 'lodash';
import { TEXT_COLOR_3 } from '../utils/colors';
import Button from '../button';

// Notification type configurations
const NOTIFICATION_TYPES = {
	default: {
		icon: 'default-notification',
		className: 'fk-notification-banner--default',
	},
	error: {
		icon: 'errornotification',
		className: 'fk-notification-banner--error',
	},
	warning: {
		icon: 'default-notification',
		className: 'fk-notification-banner--warning',
	},
};

const FkNotificationBanner = ({
	title,
	content,
	actions = [],
	type = 'default',
	icon,
	className,
	onRemove = noop,
	showNavigation = false,
	currentIndex = 0,
	totalCount = 1,
	onNext = noop,
	onPrev = noop,
}) => {
	// Get icon and class based on type
	const typeConfig = NOTIFICATION_TYPES[type] || NOTIFICATION_TYPES.default;
	const notificationIcon = typeConfig.icon;
	const typeClassName = typeConfig.className;
	const renderAction = (action, i) => {
		if (action.isReact) {
			return action.content;
		}
		return (
			<a
				className={classNames('fk-button fk-sm-btn', action.className)}
				key={i}
				href={action.href}
				target={action.target}
			>
				{action.label}
				{action.icon && <SVGIcon icon={action.icon} size="16" />}
			</a>
		);
	};

	const renderActions = () => {
		return (
			<div className="fk-flex fk-g12 fk-mt-16">
				{actions.map(renderAction)}
			</div>
		);
	};

	const renderNavigation = () => {
		if (!showNavigation) {
			return null;
		}

		const isFirstNotification = currentIndex === 0;
		const isLastNotification = currentIndex === totalCount - 1;

		return (
			<div className="fk-notification-banner__navigation">
				<Button
					type="no-style"
					onClick={onPrev}
					disabled={isFirstNotification}
				>
					<SVGIcon icon="angle-left" size="16" color={TEXT_COLOR_3} />
				</Button>
				<Button
					type="no-style"
					onClick={onNext}
					disabled={isLastNotification}
				>
					<SVGIcon
						icon="angle-right"
						size="16"
						color={TEXT_COLOR_3}
					/>
				</Button>
			</div>
		);
	};

	return (
		<div
			className={classNames(
				'fk-notification-banner fk-p-16 fk-br-12 fk-flex fk-g16 fk-align-start',
				typeClassName,
				className
			)}
		>
			<SVGIcon icon={icon || notificationIcon} size="48" />
			<div className="fk-notification-banner__content">
				<div className="fk-heading-2">{title}</div>
				<div
					className="fk-mt-4"
					dangerouslySetInnerHTML={{
						__html: content,
					}}
				></div>
				{renderActions()}
				{renderNavigation()}
			</div>
			<div
				className="fk-notification-banner__close fk-cursor-pointer"
				onClick={onRemove}
			>
				<SVGIcon icon="cross" size="16" color={TEXT_COLOR_3} />
			</div>
		</div>
	);
};

export default FkNotificationBanner;
