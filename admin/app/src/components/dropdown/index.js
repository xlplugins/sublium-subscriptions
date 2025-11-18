// @ts-nocheck
/**
 * External dependencies
 */
import classnames from 'classnames';
import { Popover } from 'react-tiny-popover';

/**
 * WordPress dependencies
 */
import { useRef, useEffect, useState, forwardRef } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';

function useObservableState(initialState, onStateChange) {
	const [state, setState] = useState(initialState);
	return [
		state,
		(value) => {
			setState(value);
			if (onStateChange) {
				onStateChange(value);
			}
		},
	];
}

const Dropdown = (
	{
		renderContent,
		renderToggle,
		position = ['bottom', 'top', 'right', 'left'],
		className,
		contentClassName,
		expandOnMobile,
		headerTitle,
		focusOnMount,
		popoverProps = {},
		onClose,
		onToggle,
		reposition = true,
		setOpened,
	},
	listRef
) => {
	const containerRef = useRef();
	const [isOpen, setIsOpen] = useObservableState(false, onToggle);

	useEffect(
		() => () => {
			if (onToggle) {
				onToggle(false);
			}
		},
		[]
	);

	useEffect(() => {
		if (setOpened) {
			setOpened(isOpen);
		}
	}, [isOpen]);

	function toggle() {
		setIsOpen(!isOpen);
	}

	// function closeIfFocusOutside() {
	// 	const { ownerDocument } = containerRef.current;
	// 	const dialog = ownerDocument.activeElement.closest('[role="dialog"]');
	// 	if (
	// 		!containerRef.current.contains(ownerDocument.activeElement) &&
	// 		(!dialog || dialog.contains(containerRef.current))
	// 	) {
	// 		close();
	// 	}
	// }

	function close(e) {
		if (e?.target?.dataset?.value === 'listBox') {
			return;
		}
		if (onClose) {
			onClose();
		}
		setIsOpen(false);
	}

	const args = {
		isOpen,
		onToggle: toggle,
		onClose: close,
		isInsidePopover: true,
	};

	const bodyRef = useRef(document.querySelector('.fk-slider') || document.body || null);

	return (
		<div
			className={classnames('components-dropdown', className)}
			ref={(node) => {
				containerRef.current = node;
				if (listRef) {
					listRef.current = node;
				}
			}}
			tabIndex="-1"
		>
			<Popover
				isOpen={isOpen}
				positions={position}
				onClickOutside={close}
				reposition={reposition}
				// onFocusOutside={closeIfFocusOutside}
				// expandOnMobile={expandOnMobile}
				// headerTitle={headerTitle}
				// focusOnMount={focusOnMount}
				{...popoverProps}
				// anchorRef={popoverProps?.anchorRef ?? containerRef.current}
				containerClassName={classnames(
					'components-dropdown__content',
					popoverProps ? popoverProps.className : undefined,
					contentClassName
				)}
				parentElement={containerRef.current}
				content={renderContent(args)}
				boundaryElement={bodyRef.current}
				boundaryInset={0}
			>
				<div
					key="dropdown-popover"
					className={'components-dropdown__toggle'}
				>
					{renderToggle(args)}
				</div>
			</Popover>
		</div>
	);
};

export default forwardRef(Dropdown);
