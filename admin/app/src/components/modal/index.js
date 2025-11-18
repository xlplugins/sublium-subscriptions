/* eslint-disable jsx-a11y/click-events-have-key-events */
/* eslint-disable jsx-a11y/no-static-element-interactions */
/**
 * External dependencies
 */
import classnames from 'classnames';

/**
 * WordPress dependencies
 */
import {
	createPortal,
	useCallback,
	useEffect,
	useRef,
	useState,
	forwardRef,
	createContext,
	useContext,
	useId,
} from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import SVGIcon from '../svg-icon';
import { useFocusOnMount, useMergeRefs } from '../utils';

// Used to track and dismiss the prior modal when another opens unless nested.
const ModalContext = createContext([]);

// Used to track body class names applied while modals are open.
const bodyOpenClasses = new Map();

function UnforwardedModal(props, forwardedRef) {
	const {
		bodyOpenClassName = 'modal-open',
		role = 'dialog',
		title = null,
		focusOnMount = true,
		shouldCloseOnClickOutside = true,
		isDismissible = true,
		/* Accessibility. */
		aria = {
			labelledby: undefined,
			describedby: undefined,
		},
		onRequestClose,
		icon,
		children,
		style,
		overlayClassName,
		className,
		contentLabel,
		isFullScreen = false,
		size,
		headerActions = null,
		hideHeader = false,
		header,
		footer,
		isIconLeft = false,
		onKeyDown,
	} = props;

	const ref = useRef();

	const instanceId = useId();
	const headingId = title
		? `components-modal-header-${instanceId}`
		: aria.labelledby;

	// The focus hook does not support 'firstContentElement' but this is a valid
	// value for the Modal's focusOnMount prop. The following code ensures the focus
	// hook will focus the first focusable node within the element to which it is applied.
	// When `firstContentElement` is passed as the value of the focusOnMount prop,
	// the focus hook is applied to the Modal's content element.
	// Otherwise, the focus hook is applied to the Modal's ref. This ensures that the
	// focus hook will focus the first element in the Modal's **content** when
	// `firstContentElement` is passed.
	const focusOnMountRef = useFocusOnMount(
		focusOnMount === 'firstContentElement' ? 'firstElement' : focusOnMount
	);
	const contentRef = useRef(null);
	const childrenContainerRef = useRef(null);

	const [hasScrolledContent, setHasScrolledContent] = useState(false);

	let sizeClass;
	if (isFullScreen || size === 'fill') {
		sizeClass = 'is-full-screen';
	} else if (size) {
		sizeClass = `fk-admin-modal-${size}`;
	}

	// Keeps a fresh ref for the subsequent effect.
	const refOnRequestClose = useRef();
	// useEffect(() => {
	// 	refOnRequestClose.current = onRequestClose;
	// }, [onRequestClose]);

	// The list of `onRequestClose` callbacks of open (non-nested) Modals. Only
	// one should remain open at a time and the list enables closing prior ones.
	const dismissers = useContext(ModalContext);
	// Used for the tracking and dismissing any nested modals.
	const nestedDismissers = useRef([]);

	// Updates the stack tracking open modals at this level and calls
	// onRequestClose for any prior and/or nested modals as applicable.
	useEffect(() => {
		dismissers.push(refOnRequestClose);
		const [first, second] = dismissers;
		if (second) first?.current?.();

		const nested = nestedDismissers.current;
		return () => {
			nested[0]?.current?.();
			dismissers.shift();
		};
	}, [dismissers]);

	// Adds/removes the value of bodyOpenClassName to body element.
	useEffect(() => {
		const theClass = bodyOpenClassName;
		const oneMore = 1 + (bodyOpenClasses.get(theClass) ?? 0);
		bodyOpenClasses.set(theClass, oneMore);
		document.body.classList.add(bodyOpenClassName);
		return () => {
			const oneLess = bodyOpenClasses.get(theClass) - 1;
			if (oneLess === 0) {
				document.body.classList.remove(theClass);
				bodyOpenClasses.delete(theClass);
			} else {
				bodyOpenClasses.set(theClass, oneLess);
			}
		};
	}, [bodyOpenClassName]);

	const onContentContainerScroll = useCallback(
		(e) => {
			const scrollY = e?.currentTarget?.scrollTop ?? -1;

			if (!hasScrolledContent && scrollY > 0) {
				setHasScrolledContent(true);
			} else if (hasScrolledContent && scrollY <= 0) {
				setHasScrolledContent(false);
			}
		},
		[hasScrolledContent]
	);

	let pressTarget = null;
	const overlayPressHandlers = {
		onPointerDown: (event) => {
			if (event.target === event.currentTarget) {
				pressTarget = event.target;
				// Avoids focus changing so that focus return works as expected.
				event.preventDefault();
			}
		},
		onPointerUp: ({ target, button }) => {
			const isSameTarget = target === pressTarget;
			pressTarget = null;
			if (button === 0 && isSameTarget) onRequestClose();
		},
	};

	const modal = (
		// eslint-disable-next-line jsx-a11y/no-static-element-interactions
		<div
			ref={useMergeRefs([ref, forwardedRef])}
			className={classnames(
				'fk-custom-modal',
				'fk-components-modal__screen-overlay',
				overlayClassName
			)}
			{...(shouldCloseOnClickOutside ? overlayPressHandlers : {})}
		>
			<div
				className={classnames(
					'fk-components-modal__frame fk-admin-modal',
					sizeClass,
					className,
					{
						'has-footer': footer,
					}
				)}
				style={style}
				ref={useMergeRefs([
					focusOnMount !== 'firstContentElement'
						? focusOnMountRef
						: null,
				])}
				role={role}
				aria-label={contentLabel}
				aria-labelledby={contentLabel ? undefined : headingId}
				aria-describedby={aria.describedby}
				tabIndex={-1}
				onKeyDown={onKeyDown}
			>
				<div
					className={classnames('fk-components-modal__content', {
						'hide-header': hideHeader,
						'has-scrolled-content': hasScrolledContent,
					})}
					role="document"
					onScroll={onContentContainerScroll}
					ref={contentRef}
				>
					{!hideHeader && (
						<div className="fk-components-modal__header">
							<div
								className={`fk-components-modal__header-heading-container ${
									isIconLeft ? 'position-left' : ''
								} `}
							>
								{icon && (
									<span
										className="fk-components-modal__icon-container"
										aria-hidden
									>
										{icon}
									</span>
								)}
								{title && (
									<h1
										id={headingId}
										className="fk-components-modal__header-heading"
									>
										{title}
									</h1>
								)}
							</div>
							{headerActions}
							{isDismissible && (
								<span
									onClick={onRequestClose}
									className={`fk-cursor-pointer ${
										isIconLeft ? 'position-left' : ''
									}`}
								>
									<SVGIcon icon="cross" />
								</span>
							)}
						</div>
					)}
					{header}

					<div
						ref={useMergeRefs([
							childrenContainerRef,
							focusOnMount === 'firstContentElement'
								? focusOnMountRef
								: null,
						])}
						className="fk-modal-content fk-components-modal__content"
						data-value="modal"
					>
						{children}
					</div>

					{footer ? (
						<div className="fk-components-modal__footer">
							{footer}
						</div>
					) : null}
				</div>
			</div>
		</div>
	);

	return createPortal(
		<ModalContext.Provider value={nestedDismissers.current}>
			{modal}
		</ModalContext.Provider>,
		document.body
	);
}

export const Modal = forwardRef(UnforwardedModal);

export default Modal;
