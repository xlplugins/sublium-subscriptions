/* eslint-disable jsx-a11y/click-events-have-key-events */
/* eslint-disable jsx-a11y/no-static-element-interactions */
/* eslint-disable jsx-a11y/anchor-is-valid */

/**
 * External dependencies
 */
import { SortableHandle } from 'SUBLIUM/components/sortable';

/**
 * Wordpress dependencies
 */
import {
	createRef,
	useEffect,
	useState,
	isValidElement,
	cloneElement,
} from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import SVGIcon from '../svg-icon';

const Accordion = (props) => {
	const {
		groupID,
		items,
		className = '',
		sortable,
		groupData,
		handleClick,
		actions,
		openedKeys,
		setOpenedKeys,
		defaultOpenFirst = true,
	} = props;

	const [opened, setOpened] = useState(() => {
		if (openedKeys !== undefined) {
			return openedKeys;
		}
		return defaultOpenFirst ? [0] : [];
	});
	const [isFirstTimeLoad, setIsFirstTimeLoad] = useState(true);
	const [toggleRefs, setToggleRefs] = useState({});

	useEffect(() => {
		const refs = {};
		items.forEach((item) => {
			refs[item.key] = createRef();
		});
		setToggleRefs(refs);
	}, [items]);

	// Sync DOM classes with opened state
	useEffect(() => {
		if (Object.keys(toggleRefs).length > 0 && items.length > 0) {
			items.forEach((item, index) => {
				const ref = toggleRefs[item.key];
				if (!ref || !ref.current) return;

				const accordion = ref.current.closest('.fk-c-s-collapsible');
				if (accordion) {
					if (opened.includes(index)) {
						accordion.classList.add('fk-accordion-opened');
					} else {
						accordion.classList.remove('fk-accordion-opened');
					}
				}
			});

			// Mark first load as complete after initial sync
			if (isFirstTimeLoad) {
				setIsFirstTimeLoad(false);
			}
		}
	}, [toggleRefs, opened, items]);

	// Update internal state when controlled from parent
	useEffect(() => {
		if (openedKeys !== undefined) {
			setOpened(openedKeys);
		}
	}, [openedKeys]);

	// Notify parent of state changes (controlled mode)
	useEffect(() => {
		if (setOpenedKeys !== undefined && !isFirstTimeLoad) {
			setOpenedKeys(opened);
		}
	}, [opened, isFirstTimeLoad]);

	const handleToggle = (key, i) => (e) => {
		const temp = e?.target?.className.split?.(' ') || [];
		if (
			!temp?.includes('components-form-toggle__input') &&
			!temp?.includes('components-toggle-control__label')
		) {
			const ref = toggleRefs[key];
			if (!ref || !ref.current) return; // Safety check

			const accordion = ref.current.closest('.fk-c-s-collapsible');
			if (!accordion) return; // Safety check

			if (!accordion.classList.contains('fk-accordion-opened')) {
				// Opening
				accordion.classList.add('fk-accordion-opened');
				setOpened((prev) => [...prev, i]);
			} else {
				// Closing
				accordion.classList.remove('fk-accordion-opened');
				setOpened((prev) => prev.filter((el) => el !== i));
			}
		}
	};

	const DragHandle = SortableHandle(() => <SVGIcon icon="menu" />);

	return (
		<div className="fk-accordian-list">
			{items?.map((item, i) =>
				item.hasOwnProperty('key') ? (
					<div
						key={item.key}
						data-accordion={i}
						className={`${className} fk-c-s-collapsible`}
					>
						<div
							className="fk-c-s-heading"
							ref={toggleRefs[item.key]}
							onClick={handleToggle(item.key, i)}
						>
							{sortable && <DragHandle />}
							<div className="fk-accordion-label-elm">
								{item.label}
							</div>
							{actions?.map((action) =>
								action.hasOwnProperty('key') ? (
									<a
										onClick={(e) => {
											e.preventDefault();
											handleClick(
												action.key,
												groupID,
												'group',
												0,
												groupData
											);
										}}
										href=""
										key={action.key}
										className={`fk-accordion-${action.class}`}
									>
										{action?.label}
									</a>
								) : null
							)}
							<div className="fk-c-s-icon">
								<SVGIcon
									icon={
										opened.includes(i)
											? 'angle-up'
											: 'angle-down'
									}
									width="16"
									height="18"
								/>
							</div>
						</div>
						<div
							className={`${
								isFirstTimeLoad ? '' : 'fk-c-s-full'
							} fk-c-s-allow-edit fk-accordion-content`}
						>
							<div className="accordion-inner">
								{item.hint}
								{isValidElement(item.display)
									? cloneElement(item.display)
									: item.display}
							</div>
						</div>
					</div>
				) : null
			)}
		</div>
	);
};

export default Accordion;
