import { useState, useLayoutEffect, useEffect } from '@wordpress/element';
import { isEmpty } from 'lodash';

const usePositionToPlacement = (
	containerRef,
	listbox,
	isExpanded,
	selected,
	popoverRef,
	isInsidePopover = false
) => {
	const [listStyle, setListStyle] = useState({});

	const MIN_HEIGHT = 240; // Minimum height constraint

	const positionToPlacement = () => {
		// When inside a popover, calculate position accounting for popover transforms
		if (isInsidePopover) {
			const popoverContainer = containerRef.current?.closest(
				'.react-tiny-popover-container'
			);

			if (popoverContainer && containerRef.current) {
				const containerRect =
					containerRef.current.getBoundingClientRect();
				const popoverRect = popoverContainer.getBoundingClientRect();

				// Get the computed style to check for transforms
				const popoverStyle = window.getComputedStyle(popoverContainer);
				const transform = popoverStyle.transform;

				let transformX = 0;
				let transformY = 0;

				// Parse transform matrix to get translation values
				if (transform && transform !== 'none') {
					const matrix = transform.match(/matrix.*\((.+)\)/);
					if (matrix) {
						const values = matrix[1].split(', ');
						if (values.length >= 6) {
							transformX = parseFloat(values[4]) || 0;
							transformY = parseFloat(values[5]) || 0;
						}
					}
				}

				// Calculate position accounting for transforms
				const left = containerRect.left - transformX;
				const top = containerRect.bottom + 4 - transformY;
				const width = containerRect.width;

				// Calculate available space below the container
				const spaceBelow = window.innerHeight - containerRect.bottom;
				const maxHeight = Math.min(250, spaceBelow - 20);

				setListStyle({
					position: 'fixed',
					left: `${left}px`,
					top: `${top}px`,
					width: `${width}px`,
					maxHeight: `${maxHeight}px`,
					overflowY: 'auto',
					zIndex: 100000000,
				});
			}
			return;
		}

		// Hide the dropdown initially
		if (isEmpty(listStyle)) {
			setListStyle({ display: 'none' });
		}

		setTimeout(() => {
			if (containerRef && containerRef.current) {
				const {
					x,
					bottom: containerBottom,
					width: containerWidth,
					y: containerTop,
				} = containerRef.current.getBoundingClientRect() || {};

				const viewportHeight = window.innerHeight;
				const listBoxHeight =
					listbox.current?.getBoundingClientRect()?.height || 0;

				// Space available above and below the container
				const spaceAbove = containerTop;
				const spaceBelow = viewportHeight - containerBottom;

				// Initialize positioning variables
				let top = 'unset';
				let bottom = 'unset';
				let maxHeight = '350px';
				const left = `${x}px`;
				const width = `${containerWidth}px`;

				// Decide placement based on available space and MIN_HEIGHT
				if (spaceBelow >= MIN_HEIGHT || spaceBelow >= spaceAbove) {
					// Place below if enough space below or it's the larger area
					top = `${containerBottom + 6}px`;
					maxHeight =
						spaceBelow > 350
							? '350px'
							: `${Math.max(spaceBelow - 10, MIN_HEIGHT)}px`;
				} else if (spaceAbove >= MIN_HEIGHT) {
					// Place above if enough space above
					bottom = `${viewportHeight - containerTop + 6}px`;
					maxHeight =
						spaceAbove > 350
							? '350px'
							: `${Math.max(spaceAbove - 10, MIN_HEIGHT)}px`;
				} else {
					// Constrain height to the larger available area if neither side has MIN_HEIGHT
					if (spaceBelow >= spaceAbove) {
						top = `${containerBottom + 6}px`;
						maxHeight = `${spaceBelow - 10}px`;
					} else {
						bottom = `${viewportHeight - containerTop + 6}px`;
						maxHeight = `${spaceAbove - 10}px`;
					}
				}

				// Apply the calculated styles
				setListStyle({
					top,
					left,
					bottom,
					width,
					maxHeight,
					position: 'fixed',
					zIndex: 100000000,
					overflowY: 'auto',
					...(popoverRef
						? {
								transform: `translate(-${x - 16}px, ${
									spaceBelow >= MIN_HEIGHT ||
									spaceBelow >= spaceAbove
										? -(
												popoverRef?.current?.getBoundingClientRect()
													?.y || 0
											) - 12
										: viewportHeight -
											containerTop -
											(popoverRef?.current?.getBoundingClientRect()
												?.height || 0) +
											16
								}px)`,
							}
						: {}),
				});
			}
		});
	};

	const handleScroll = () => {
		positionToPlacement();
	};

	useLayoutEffect(() => {
		positionToPlacement();

		const sliderContent = document.querySelector(
			'.fk-slider-content, .fk-components-modal__content'
		);

		if (sliderContent) {
			sliderContent.addEventListener('scroll', handleScroll);
		}

		window.addEventListener('scroll', handleScroll);
		window.addEventListener('resize', handleScroll);

		return () => {
			if (sliderContent) {
				sliderContent.removeEventListener('scroll', handleScroll);
			}

			window.removeEventListener('scroll', handleScroll);
			window.removeEventListener('resize', handleScroll);
		};
	}, [
		containerRef,
		listbox,
		isExpanded,
		selected,
		popoverRef,
		isInsidePopover,
	]);

	useEffect(() => {
		positionToPlacement();
	}, [
		containerRef?.current?.getBoundingClientRect().width,
		containerRef?.current?.getBoundingClientRect().height,
		popoverRef?.current?.getBoundingClientRect().width,
		popoverRef?.current?.getBoundingClientRect().height,
		isInsidePopover,
	]);

	return listStyle;
};

export default usePositionToPlacement;
