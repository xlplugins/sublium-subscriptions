/**
 * External dependencies
 */
import { isEmpty, size, get } from 'lodash';
import { Popover } from 'react-tiny-popover';
import classNames from 'classnames';

/**
 * Wordpress dependencies
 */
import { useState, isValidElement, useRef } from '@wordpress/element';
import Tag from '../tag';
import './style.scss';

const ViewMoreList = ({ items = [], isTag = true, className }) => {
	const [isVisible, setVisible] = useState(false);
	const containerRef = useRef();
	const bodyRef = useRef(document.body);
	const handleOutsideClick = () => setVisible(false);
	const handleVisibleClick = () => setVisible((prev) => !prev);
	const additionalItems = size(items) - 1;

	const renderPopoverContent = () => (
		<div className="fk-view-more-list">{items.map(renderListItem)}</div>
	);

	const renderListItem = (item) => {
		if (isEmpty(item)) return <></>;
		const label = get(item, 'label', '');
		if (isValidElement(label)) {
			return (
				<div
					key={item.key}
					className={classNames('fk-view-more-list-item', {
						'is-tag': isTag,
					})}
				>
					{label}
				</div>
			);
		}

		return (
			<div
				key={item.key}
				className={classNames('fk-view-more-list-item', {
					'is-tag': isTag,
				})}
				dangerouslySetInnerHTML={{
					__html: get(item, 'label', ''),
				}}
			></div>
		);
	};

	const renderAdditionalItems = () => {
		if (additionalItems <= 0) return <></>;
		return (
			<div
				onClick={handleVisibleClick}
				key="view-more-popover"
				className="fk-cursor-pointer"
			>
				<Tag content={`+${additionalItems}`} />
			</div>
		);
	};

	return (
		<div
			className={classNames(
				'fk-display-flex fk-flex-start fk-fit-width fk-g8',
				className
			)}
			ref={containerRef}
		>
			{get(items, '[0].label', '')}
			<Popover
				positions={['bottom', 'top', 'right', 'left']}
				focusOnMount={false}
				align="start"
				onClickOutside={handleOutsideClick}
				isOpen={isVisible}
				reposition={true}
				// parentElement={containerRef.current || {}}
				content={renderPopoverContent()}
				boundaryElement={bodyRef.current}
				boundaryInset={0}
				containerClassName={className ? `${className}__popover` : ''}
			>
				{renderAdditionalItems()}
			</Popover>
		</div>
	);
};

export default ViewMoreList;
