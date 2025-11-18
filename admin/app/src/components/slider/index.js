/* eslint-disable jsx-a11y/no-static-element-interactions */
/* eslint-disable jsx-a11y/click-events-have-key-events */

/**
 * External dependencies
 */
import classNames from 'classnames';

/**
 * Wordpress dependencies
 */
import {
	createPortal,
	forwardRef,
	useLayoutEffect,
	useRef,
	useState,
} from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import { useOnClickOutside } from '../utils';
import SVGIcon from '../svg-icon';

const Slider = forwardRef(
	(
		{
			children,
			onRequestClose,
			className,
			footer,
			direction = 'ltr',
			headerActions = null,
			isDismissible = true,
			title = null,
			icon,
			width = '80p',
			disabledSlideOut = false,
		},
		ref
	) => {
		const sidePanel = useRef();
		const [isClose, setIsClose] = useState(false);

		useLayoutEffect(() => {
			setTimeout(() => {
				if (sidePanel.current) {
					sidePanel.current.style.animation = 'none';
				}
			}, 750);
		}, []);

		const onClose = (e, hasClose = false) => {
			if (e?.target?.dataset?.value === 'sliderBox' || hasClose) {
				if (disabledSlideOut) {
					onRequestClose();
				} else {
					setIsClose(true);
					setTimeout(() => {
						onRequestClose();
						setIsClose(false);
					}, 750);
				}
			}
		};

		useOnClickOutside(sidePanel, onClose);

		const modal = (
			<div
				className={classNames('fk-screen-overlay')}
				data-value="sliderBox"
				style={
					direction === 'ltr'
						? {
								'--slide-val1': '-100%',
								'--slide-val2': '0',
							}
						: {
								'--slide-val1': '100%',
								'--slide-val2': '0',
							}
				}
			>
				<span
					dangerouslySetInnerHTML={{
						__html: '<style>body{ overflow: hidden !important; }</style>',
					}}
				/>
				<div
					className={classNames(
						'fk-slider',
						`fk-slider-${width}`,
						`fk-direction-${direction}`,
						className
					)}
					style={
						isClose
							? {
									animation: `slideOut 0.75s ease-in-out forwards`,
								}
							: {}
					}
					ref={sidePanel}
				>
					<div className="fk-slider-header">
						<div
							className={`${
								direction === 'ltr' ? 'position-left' : ''
							} `}
						>
							{icon && (
								<span className="fk-icon" aria-hidden>
									{icon}
								</span>
							)}
							{title && (
								<div
									className="fk-title"
									ref={ref}
									data-value="sliderBox"
									onClick={onClose}
								>
									{title}
								</div>
							)}
						</div>
						<div className={'fk-display-flex'}>
							{headerActions}
							{isDismissible && (
								<span
									onClick={(e) => onClose(e, true)}
									className={`fk-cursor-pointer ${
										direction === 'ltr'
											? 'position-left'
											: ''
									}`}
								>
									<SVGIcon icon="cross" />
								</span>
							)}
						</div>
					</div>
					<div
						className={classNames({
							'fk-slider-content': true,
							'fk-has-footer': footer,
						})}
					>
						{children}
					</div>
					{footer ? <div className="fk-footer">{footer}</div> : null}
					{ref && (
						<div
							ref={(el) => {
								if (!ref.current) {
									ref.current = {};
								}
								ref.current.close = el;
							}}
							style={{ display: 'none' }}
							onClick={(e) => onClose(e, true)}
						></div>
					)}
				</div>
			</div>
		);

		return createPortal(modal, document.body);
	}
);

export default Slider;
