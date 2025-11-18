/**
 * External dependencies
 */
import classNames from 'classnames';

/**
 * WordPress dependencies
 */
import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import SVGIcon from '../svg-icon';
import FKOnboardingVideoPreview from './video-preview';
import { BLUE_BASE, BRAND_COLOR, TEXT_COLOR_2 } from '../utils/colors';
import ToolTip from '../tool-tip';
import RangeBar from '../range-bar';
import { ProTag } from '../tag';

const FKOnboardingBanner = ({
	title,
	description,
	documentationLink,
	supportLink,
	videoThumbnail,
	videoUrl,
	todoList = [],
	onDismiss,
	className,
	show = true,
}) => {
	const [showVideoPreview, setShowVideoPreview] = useState(false);

	if (!show) {
		return null;
	}

	const renderLinks = () => {
		if (!documentationLink && !supportLink) return null;
		return (
			<div className="fk-onboarding-banner__content-left-links fk-mt-12 fk-flex fk-g12">
				{__('Need help with your Sublium setup', 'sublium-subscriptions-for-woocommerce')}
				{documentationLink && (
					<a
						href={documentationLink}
						target="_blank"
						rel="noreferrer"
						className="fk-flex fk-g8 fk-bold fk-link"
					>
						<SVGIcon
							icon="external-link"
							size={16}
							color={BLUE_BASE}
						/>
						{__('View All Documentation', 'sublium-subscriptions-for-woocommerce')}
					</a>
				)}
				{supportLink && (
					<a
						href={supportLink}
						target="_blank"
						rel="noreferrer"
						className="fk-flex fk-g8 fk-bold fk-link"
					>
						<SVGIcon
							icon="help-circle"
							size={16}
							color={BLUE_BASE}
						/>
						{__('Get Support', 'sublium-subscriptions-for-woocommerce')}
					</a>
				)}
			</div>
		);
	};

	const completed =
		(todoList.filter((todo) => todo.completed).length / todoList.length) *
		100;

	const renderTodoList = () => {
		return (
			<div className="fk-onboarding-banner__todo-list">
				<div className="fk-flex fk-g8 fk-space-between fk-onboarding-banner__todo-list-header">
					<div className="fk-bold">
						{__('Setup Checklist', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className="fk-text-right">
						{sprintf(
							__('%d/%d Completed', 'sublium-subscriptions-for-woocommerce'),
							todoList.filter((todo) => todo.completed).length,
							todoList.length
						)}
					</div>
				</div>
				<RangeBar className="fk-mt-12" completed={completed} />
				<div className="fk-flex fk-column fk-align-start fk-mt-8">
					{todoList.map((todo, index) => (
						<div
							key={index}
							className="fk-flex fk-g8 fk-space-between fk-w-full fk-p-12-0"
						>
							<div className="fk-flex fk-g8">
								{todo.isPro ? (
									<ProTag />
								) : (
									<div className="fk-flex fk-g8 fk-align-center">
										<SVGIcon
											icon={
												todo.completed
													? 'check-circle'
													: 'circle-in-progress'
											}
											size={20}
											color={BRAND_COLOR}
										/>
									</div>
								)}

								{todo.tooltip ? (
									<ToolTip

										size={238}
										positionAlign="center"
										toolTipText={todo.tooltip}
									>
										<div className="fk-text-3 fk-dotted-underline fk-text-capitalize">
											{todo.label}
										</div>
									</ToolTip>
								) : (
									<div className="fk-text-3">
										{todo.label}
									</div>
								)}
							</div>
							{!todo.completed || todo.isPro ? (
								todo.disabled && todo.disabledTooltip ? (
									<ToolTip
										toolTipText={todo.disabledTooltip}
										positionAlign="center"
										size={238}
									>
										{todo.action}
									</ToolTip>
								) : (
									todo.action
								)
							) : null}
						</div>
					))}
				</div>
			</div>
		);
	};

	return (
		<div className={classNames('fk-onboarding-banner', className)}>
			<div className="fk-flex fk-space-between fk-mb-16 fk-g24">
				<div>
					<div className="fk-heading-1">{title}</div>
					<div>{description}</div>
				</div>
				{completed === 100 && (
					<div onClick={onDismiss} className="fk-cursor-pointer">
						{__('Dismiss', 'sublium-subscriptions-for-woocommerce')}
					</div>
				)}
			</div>
			<div className="fk-onboarding-banner__content-left fk-flex fk-align-start fk-g48">
				<div className="fk-flex-1">
					{/* <div className="fk-mt-12">{description}</div> */}
					{renderTodoList()}
					{renderLinks()}
				</div>
				<div className="fk-onboarding-banner__img-container fk-bg-white fk-p-16 fk-br-12">
					<div className="fk-heading-6">{__('Quick Overview', 'sublium-subscriptions-for-woocommerce')}</div>
					<img
						src={videoThumbnail}
						alt={''}
						width={'372'}
						onClick={() => setShowVideoPreview(true)}
						className="fk-onboarding-banner__img fk-cursor-pointer fk-ml-auto fk-br-12 fk-mt-12"
					/>
				</div>
			</div>
			{showVideoPreview && (
				<FKOnboardingVideoPreview
					videoUrl={videoUrl}
					setup={renderTodoList()}
					onRequestClose={() => setShowVideoPreview(false)}
				/>
			)}
		</div>
	);
};

export default FKOnboardingBanner;
