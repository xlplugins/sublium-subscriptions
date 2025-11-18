/* eslint-disable jsx-a11y/click-events-have-key-events */
/* eslint-disable jsx-a11y/no-static-element-interactions */
/**
 * External dependencies
 */
import classNames from 'classnames';
import { isArray, isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { Fragment } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import SVGIcon from '../svg-icon';
import Button from '../button';

const ZeroState = (props) => {
	const {
		data: blockData = [],
		className,
		center = false,
		isDismissive = false,
		onDismisal = () => {},
		handleButtonClick = () => {},
	} = props;

	if (isEmpty(blockData)) return null;

	const prepareLayout = (type, section = {}) => {
		const {
			class: sectionClass,
			content,
			actions = [],
			buttons = [],
		} = section;

		switch (type) {
			case 'icon':
				return (
					<div
						className={classNames(
							'fk-zero-sec',
							'fk-zero-sec-icon',
							sectionClass
						)}
					>
						{content}
					</div>
				);

			case 'actions':
				return (
					<div
						className={classNames(
							'fk-display-flex',
							'fk-zero-sec',
							'fk-zero-sec-actions',
							sectionClass
						)}
					>
						{actions.map((brick, idx) => (
							<div
								key={`layout-block-${idx}`}
								className={classNames(
									'fk-shadow fk-display-flex'
								)}
								onClick={brick.onClick}
							>
								<div>
									<div className="fk-circle-mockup">
										{brick.icon}
									</div>
								</div>
								<div className={'fk_text_left'}>
									{brick.heading && (
										<div
											className={
												'fk-zero-sec-action-head'
											}
											dangerouslySetInnerHTML={{
												__html: brick.heading,
											}}
										/>
									)}
									{brick.sub_heading && (
										<div
											className={
												'fk-zero-sec-action-subhead'
											}
											dangerouslySetInnerHTML={{
												__html: brick.sub_heading,
											}}
										/>
									)}
									{brick.proCheck && (
										<div className={'fk-zero-sec-lock'}>
											<SVGIcon
												icon={'lock2'}
												width="22"
												height="22"
											/>
										</div>
									)}
								</div>
							</div>
						))}
					</div>
				);

			case 'heading':
				return (
					<div
						className={classNames(
							'fk-zero-sec',
							'fk-zero-sec-heading',
							sectionClass
						)}
					>
						{section.title && (
							<div className={'fk-zero-sec-heading-title'}>
								{section.title}
							</div>
						)}
						{section.desc && (
							<div className={'fk-zero-sec-heading-desc'}>
								{section.desc}
							</div>
						)}
					</div>
				);

			case 'image-desc':
				return (
					<div
						className={classNames(
							`fk-zero-sec`,
							`fk-zero-sec-image-desc`,
							`fk-z-s-i-d-count-${
								isArray(section) ? section.length : 0
							}`,
							sectionClass
						)}
					>
						{isArray(section) &&
							section.map((data, index) => (
								<div
									className={'fk-zero-sec-i-d-item'}
									key={index}
								>
									{data.title && (
										<div
											className={
												'fk-zero-sec-i-d-item-title'
											}
										>
											{data.title}
										</div>
									)}
									{data.desc && (
										<div
											className={
												'fk-zero-sec-i-d-item-desc'
											}
										>
											{data.desc}
										</div>
									)}
									{data.link && (
										<a
											href={data.link}
											target={'_blank'}
											className={
												'fk-zero-sec-i-d-item-link'
											}
											rel={'noreferrer'}
										>
											{data.linkLabel ||
												__(
													'Learn More',
													'sublium-subscriptions-for-woocommerce'
												)}
										</a>
									)}
									{data.img && (
										<div
											className={
												'fk-zero-sec-i-d-item-img-wrap'
											}
										>
											<img src={data.img} alt="desc" />
										</div>
									)}
								</div>
							))}
					</div>
				);

			case 'buttons':
				return (
					<div
						className={classNames(
							'fk-display-flex',
							'fk-zero-sec',
							'fk-zero-sec-buttons',
							sectionClass
						)}
					>
						{buttons.map((brick, idx) => (
							<Button
								type={
									!brick.isSecondary ? 'primary' : 'secondary'
								}
								onClick={() => handleButtonClick(idx)}
								key={idx}
								className={'fk-no-ripple'}
								label={
									<>
										{brick.proCheck && (
											<SVGIcon
												icon={'king'}
												width="22"
												height="22"
												color={
													brick.isSecondary
														? '#FFC65C'
														: '#fff'
												}
											/>
										)}
										{brick.text}
									</>
								}
							></Button>
						))}
					</div>
				);

			case 'link-wth-text':
				const { link = '', linkText = '', text = '' } = section;
				return (
					<div
						className={classNames(
							'fk-zero-sec',
							`fk-zero-sec-link-wth-text`,
							sectionClass
						)}
					>
						{text && <span>{text}</span>}
						{linkText && (
							<a href={link} target={'_blank'} rel="noreferrer">
								{linkText}
							</a>
						)}
					</div>
				);

			default:
				return (
					<div
						className={classNames(
							'fk-zero-sec',
							`fk-zero-sec-${type}`,
							sectionClass
						)}
					>
						{content && (
							<div
								dangerouslySetInnerHTML={{ __html: content }}
							/>
						)}
					</div>
				);
		}
	};

	return (
		<div
			className={classNames('fk-zero-state', className, {
				'fk-block-t-center': center,
			})}
		>
			{isDismissive && (
				<span
					className={'fk-layout-dismiss'}
					onClick={() => onDismisal()}
					style={{ transform: 'rotate(45deg)' }}
				>
					<SVGIcon icon={'plus'} color={'#444'} />
				</span>
			)}
			<div className={'fk-zero-state-wrap'}>
				{blockData.map((section, idx) => (
					<Fragment key={`section--${idx}`}>
						{prepareLayout(section.type, section.data)}
					</Fragment>
				))}
			</div>
		</div>
	);
};

export default ZeroState;
