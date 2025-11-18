/**
 * External dependencies
 */
import { Popover } from 'react-tiny-popover';
import classNames from 'classnames';

/**
 * WordPress dependencies
 */
import { useState, useRef, useCallback, useEffect } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import SVGIcon from '../svg-icon';
import { Link } from 'SUBLIUM/packages/navigation';

const HeaderPopover = ({ name, items, itemKey, isSelected = false }) => {
	const [isOpen, setOpened] = useState(false);
	const [isClosing, setIsClosing] = useState(false);
	const timeoutRef = useRef();
	const closeTimeoutRef = useRef();
	const triggerRef = useRef();
	const contentRef = useRef();
	const className = `fk-header-popover__${itemKey}`;

	// Cleanup timeouts on unmount
	useEffect(() => {
		return () => {
			if (timeoutRef.current) {
				clearTimeout(timeoutRef.current);
			}
			if (closeTimeoutRef.current) {
				clearTimeout(closeTimeoutRef.current);
			}
		};
	}, []);

	// Clear any existing timeouts
	const clearHoverTimeout = useCallback(() => {
		if (timeoutRef.current) {
			clearTimeout(timeoutRef.current);
			timeoutRef.current = null;
		}
		if (closeTimeoutRef.current) {
			clearTimeout(closeTimeoutRef.current);
			closeTimeoutRef.current = null;
		}
	}, []);

	// Handle mouse enter with immediate opening
	const handleMouseEnter = useCallback(() => {
		clearHoverTimeout();
		setIsClosing(false);
		setOpened(true);
	}, [clearHoverTimeout]);

	// Handle closing with animation
	const handleClose = useCallback(() => {
		setIsClosing(true);
		closeTimeoutRef.current = setTimeout(() => {
			setOpened(false);
			setIsClosing(false);
		}, 300); // Match animation duration
	}, []);

	// Handle mouse leave with debounced closing
	const handleMouseLeave = useCallback(() => {
		clearHoverTimeout();
		timeoutRef.current = setTimeout(() => {
			// Check if mouse is still over trigger or content
			const triggerHovered = triggerRef.current?.matches(':hover');
			const contentHovered = contentRef.current?.matches(':hover');

			if (!triggerHovered && !contentHovered) {
				handleClose();
			}
		}, 150); // 150ms delay for smooth interaction
	}, [clearHoverTimeout, handleClose]);

	// Handle click outside
	const handleClickOutside = useCallback(() => {
		clearHoverTimeout();
		handleClose();
	}, [clearHoverTimeout, handleClose]);

	return (
		<Popover
			isOpen={isOpen}
			positions={['bottom']}
			onClickOutside={handleClickOutside}
			reposition={false}
			content={
				<div
					ref={contentRef}
					onMouseEnter={handleMouseEnter}
					onMouseLeave={handleMouseLeave}
				>
					{Object.keys(items).map((item) => (
						<Link
							href={items[item].link}
							className="fk-header-popover__item"
							key={item}
						>
							{items[item].name}
						</Link>
					))}
				</div>
			}
			align="start"
			className={classNames('fk-header-popover', className)}
			containerClassName={classNames('fk-header-popover__content', {
				'is-closing': isClosing
			})}
		>
			<div
				ref={triggerRef}
				onMouseEnter={handleMouseEnter}
				onMouseLeave={handleMouseLeave}
				className={classNames(
					'fk-flex fk-g8 fk-bold fk-header-popover__trigger fk-text-1',
					{
						'fk-link is-selected': isSelected,
						'is-opened': isOpen && !isClosing,
					}
				)}
			>
				{name}
				<SVGIcon icon="angle-down" size="12" />
			</div>
		</Popover>
	);
};

export default HeaderPopover;
