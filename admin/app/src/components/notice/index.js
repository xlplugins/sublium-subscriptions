/**
 * External dependencies
 */
import classNames from 'classnames';
import { isEmpty, noop } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import FkNoticeSVG from './svg';

const Notice = (props) => {
	const {
		text = '',
		status = 'success',
		className = '',
		isdismissable = true,
		options = [],
		children,
		action,
		showIcon = true,
		onDismiss = noop,
		iconColor,
		isHtml = false,
	} = props;

	const [closed, setClosed] = useState(false);

	const handleClose = () => {
		setClosed(true);
		onDismiss();
	};

	const getColor = {
		success: '#09B29C',
		info: '#353030',
		error: '#E15334',
		recommendation: '#353030',
	};
	const getContent = {
		success: 'Success',
		info: 'Information',
		error: 'Error',
		recommendation: 'Recommendation',
	};

	let noticeColor = getColor.hasOwnProperty(status) ? getColor[status] : '';
	let noticeSubhead = getContent.hasOwnProperty(status)
		? getContent[status]
		: '';
	return (
		!closed && (
			<section
				className={classNames(`fk-notice`, status, className, {
					'has-action': action,
				})}
			>
				<div className="fk-notice-text">
					{showIcon && (
						<FkNoticeSVG icon={status} color={iconColor} />
					)}
					<div
						className={'fk-notice-content'}
						style={{ color: noticeColor }}
					>
						{isHtml ? <div dangerouslySetInnerHTML={{ __html: text }} /> : text || children}
						{!isEmpty(options) && (
							<ul>
								{options.map((data, index) => {
									const { key, text } = data;
									return (
										<li
											style={{ color: noticeColor }}
											key={index}
										>
											{text}
										</li>
									);
								})}
							</ul>
						)}
					</div>
					{action}
					{isdismissable && (
						<button
							className="fk-notice-dissmissable"
							onClick={handleClose}
							style={{ color: noticeColor }}
						>
							<svg
								width={16}
								height={16}
								viewBox="0 0 24 24"
								fill={noticeColor}
								xmlns="http://www.w3.org/2000/svg"
							>
								<g clipPath="url(#clip0_5_512)">
									<path d="M4.1518 4.31359L4.22676 4.22676C4.50161 3.9519 4.93172 3.92691 5.2348 4.1518L5.32163 4.22676L12 10.9048L18.6784 4.22676C18.9807 3.92441 19.4709 3.92441 19.7732 4.22676C20.0756 4.5291 20.0756 5.01929 19.7732 5.32163L13.0952 12L19.7732 18.6784C20.0481 18.9532 20.0731 19.3833 19.8482 19.6864L19.7732 19.7732C19.4984 20.0481 19.0683 20.0731 18.7652 19.8482L18.6784 19.7732L12 13.0952L5.32163 19.7732C5.01929 20.0756 4.5291 20.0756 4.22676 19.7732C3.92441 19.4709 3.92441 18.9807 4.22676 18.6784L10.9048 12L4.22676 5.32163C3.9519 5.04678 3.92691 4.61667 4.1518 4.31359L4.22676 4.22676L4.1518 4.31359Z"></path>
								</g>
								<defs>
									<clipPath id="clip0_5_512">
										<rect
											width="24"
											height="24"
											fill="white"
										></rect>
									</clipPath>
								</defs>
							</svg>
						</button>
					)}
				</div>
			</section>
		)
	);
};

export default Notice;
