/**
 * External dependencies
 */
import { isEmpty } from 'lodash';

import classNames from 'classnames';
/**
 * Wordpress dependencies
 */
import { useState, useEffect } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import useTabSwitching from '../utils/hooks/useTabSwitching';
import { numberKFormatter } from '../utils';
import { updateQueryString } from 'SUBLIUM/packages/navigation';
import ScrollTo from '../scroll-to';

const TabSection = (props) => {
	const {
		tabs = [],
		direction = 'horizontal',
		count = {},
		onChange,
		disableUrlUpdate = false,
		content: tabContent,
		activeTab = '',
		heading = '',
		className = '',
	} = props;

	const [selectedSlug, setSelectedSlug] = useState(activeTab);

	useEffect(() => {
		setSelectedSlug(activeTab);
	}, [activeTab]);

	const getIndex = (data) => {
		let selectedIndex = 0;
		tabs?.forEach((tab, indx) => {
			if (tab?.key?.toString() === data?.toString()) {
				selectedIndex = indx;
			}
		});
		return selectedIndex;
	};

	useEffect(() => {
		if (!isEmpty(tabs)) {
			switchTab(getIndex(selectedSlug));
		}
	}, [selectedSlug, count]);

	const { switchTab } = useTabSwitching({
		containerClass: `${className ? `.${className}` : ''} .fk-tab-section-inner`,
		selectedClass: `${className ? `.${className}` : ''} .fk-tab-section-item.active`,
		isLoading: false,
		orientation: direction,
	});

	if (isEmpty(tabs)) {
		return <></>;
	}

	return (
		<>
			<div
				className={classNames(
					`fk-tab-section-wrap`,
					direction,
					className,
					{
						'has-heading': heading,
					}
				)}
			>
				<div className={'fk-tab-section-wrap-container'}>
					{heading && (
						<div className="fk-heading-4 fk-pb-16">{heading}</div>
					)}
					<div className={`fk-tab-section-inner`}>
						{tabs.map((tab, index) => {
							const { name = '-', key = '', path = '' } = tab;
							const active = key === selectedSlug;
							return (
								<div
									className={classNames(
										'fk-tab-section-item',
										{
											active: active,
										}
									)}
									onClick={(e) => {
										e.preventDefault();
										setSelectedSlug(key);
										switchTab(index);
										if (!disableUrlUpdate) {
											updateQueryString(
												{ page: 'sublium', path },
												'/',
												{}
											);
										} else {
											onChange(key);
										}
									}}
									key={index}
								>
									<span>{name}</span>
									{count.hasOwnProperty(key) &&
										parseInt(count[key]) > 0 && (
											<span className={'fk-tag-count'}>
												{numberKFormatter(
													parseInt(count[key])
												)}
											</span>
										)}
								</div>
							);
						})}
						<div className="fk-nav-indicator"></div>
					</div>
				</div>
				{tabContent && (
					<div className="fk-content-wrap">
						<ScrollTo offset="0" />
						{tabContent}
					</div>
				)}
			</div>
		</>
	);
};

export default TabSection;
