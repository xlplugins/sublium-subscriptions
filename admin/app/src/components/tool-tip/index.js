/**
 * External dependencies
 */
import { Popover } from 'react-tiny-popover';
import { size } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useRef, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import SVGIcon from '../svg-icon';
import './style.scss';
import classNames from 'classnames';
import { TEXT_COLOR_2 } from '../utils/colors';

const ToolTip = ({
	toolTipText,
	position = ['bottom', 'right'],
	positionAlign = 'start',
	icon,
	visible = true,
	children,
	size: tooltipSize,
	iconSize = 16,
	timeout = 0,
	iconColor = TEXT_COLOR_2,
	className,
	isHtml = false,
	triggerRef,
}) => {
	const [showTool, setTool] = useState(false);
	const containerRef = useRef();
	const tooltipRef = useRef();
	const timeoutRef = useRef();
	const actionContent = () => {
		return (
			<span
				className="fk-tooltip-icon-wrapper"
				key="tooltip-popover"
			>
				{size(icon) ? (
					<SVGIcon icon={icon} size={iconSize} color={iconColor} />
				) : null}
				{children}
			</span>
		);
	};

	useEffect(() => {
		return () => {
			clearTimeout(timeoutRef.current);
		};
	}, []);

	useEffect(() => {
		if (triggerRef?.current) {
			triggerRef?.current?.addEventListener('mouseenter', () =>
				setTool(true)
			);
			triggerRef?.current?.addEventListener('mouseleave', () =>
				setTool(false)
			);

			return () => {
				triggerRef?.current?.removeEventListener('mouseenter', () =>
					setTool(true)
				);
				triggerRef?.current?.removeEventListener('mouseleave', () =>
					setTool(false)
				);
			};
		}
	}, []);

	if (visible) {
		return (
			<span
				onMouseEnter={() => setTool(true)}
				onMouseLeave={(e) => {
					e.preventDefault();
					clearTimeout(timeoutRef.current);
					timeoutRef.current = setTimeout(() => {
						if (!tooltipRef.current?.matches(':hover')) {
							setTool(false);
						}
					}, timeout);
				}}
				ref={containerRef}
			>
				<Popover
					positions={position}
					focusOnMount={false}
					align={positionAlign}
					isOpen={showTool}
					reposition={true}
					parentElement={containerRef.current}
					containerClassName={classNames(`fk-tooltip`, className, {
						'is-hidden': !toolTipText,
					})}
					content={
						isHtml ? (
							<div
								ref={tooltipRef}
								{...(isHtml && {
									dangerouslySetInnerHTML: {
										__html: toolTipText,
									},
								})}
							/>
						) : (
							<div ref={tooltipRef}>{toolTipText}</div>
						)
					}
					containerStyle={{
						width: tooltipSize + 'px',
					}}
				>
					{actionContent()}
				</Popover>
			</span>
		);
	}

	return children;
};

export default ToolTip;
