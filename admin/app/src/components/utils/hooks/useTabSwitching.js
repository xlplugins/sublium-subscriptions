import { useEffect } from '@wordpress/element';

const useTabSwitching = (props) => {
	const {
		containerClass,
		selectedClass,
		isLoading,
		orientation = 'horizontal',
		key,
	} = props;

	useEffect(() => {
		if (!isLoading) {
			setTimeout(() => {
				const selected = document.querySelector(selectedClass);
				if (selected) {
					const parent = selected.parentNode;
					// The equivalent of parent.children.indexOf(child)
					const index = Array.prototype.indexOf.call(
						parent.children,
						selected
					);
					switchTab(index);
				}
			}, 300);
		}
	}, [isLoading, key]);

	// useEffect(() => {
	// 	return () => {
	// 		const indicatorEle = document.querySelector('.fk-nav-indicator');
	// 		if (indicatorEle) {
	// 			indicatorEle.style.display = '0px';
	// 			indicatorEle.style.height = '0px';
	// 		}
	// 	};
	// }, []);

	const switchTab = (index = 0) => {
		const tabs = document.querySelector(containerClass);
		if (!tabs) {
			return;
		}
		const activeTab = tabs.childNodes[index];
		const buttonRect = activeTab.getBoundingClientRect();
		const containerRect = tabs.getBoundingClientRect();

		const indicatorEle = tabs.querySelector('.fk-nav-indicator');
		if (orientation === 'horizontal') {
			const containerPaddingLeft = parseInt(
				window.getComputedStyle(tabs).paddingLeft,
				10
			);
			const left =
				buttonRect.left - containerRect.left - containerPaddingLeft;
			indicatorEle.style.width = `${buttonRect.width}px`;
			indicatorEle.style.transform = `translateX(${left}px)`;
			indicatorEle.style.borderBottom = `2px solid #0073aa`;
			indicatorEle.style.bottom = 0;
		} else {
			const containerPaddingTop = parseInt(
				window.getComputedStyle(tabs).paddingTop,
				10
			);
			const top =
				buttonRect.top - containerRect.top - containerPaddingTop;
			indicatorEle.style.height = `${buttonRect.height}px`;
			indicatorEle.style.transform = `translateY(${top}px)`;
			indicatorEle.style.borderLeft = `2px solid #0073aa`;
			indicatorEle.style.top = 0;
			indicatorEle.style.left = '-2px';
		}
	};
	return {
		switchTab,
	};
};

export default useTabSwitching;
