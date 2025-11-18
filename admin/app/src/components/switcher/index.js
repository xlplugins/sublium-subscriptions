/**
 * External dependencies
 */
import classNames from 'classnames';
import { noop } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useRef } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';

const Switcher = ({
	items = [],
	selected = '',
	onChange = noop,
	className,
}) => {
	const ref = useRef();

	useEffect(() => {
		updateSlider(selected);
	}, [selected]);

	const updateSlider = (key) => {
		const selectedItem = ref.current.querySelector(
			`.fk-switcher-item[data-key=${key}]`
		);
		if (!selectedItem) {
			return;
		}

		const slide = ref.current.querySelector(`.fk-switcher-slide`);

		const left = selectedItem.offsetLeft;
		const width = selectedItem.offsetWidth;

		slide.style.left = left + 'px';
		slide.style.width = width + 'px';
	};

	const handleClick = (key) => {
		updateSlider(key);
		onChange(key);
	};

	return (
		<div
			className={classNames('fk-switcher fk-border-1', className)}
			ref={ref}
		>
			{items.map((item) => (
				<span
					key={`fk-switcher-${item.key}`}
					className={classNames(
						'fk-switcher-item fk-cursor-pointer',
						{
							'is-selected': selected === item.key,
						}
					)}
					onClick={() => handleClick(item.key)}
					data-key={item.key}
				>
					{item.label}
				</span>
			))}
			<span className="fk-switcher-slide"></span>
		</div>
	);
};

export default Switcher;
