/* eslint-disable @wordpress/i18n-translator-comments */

/**
 * Wordpress dependencies
 */
import { useState, useEffect, useRef } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

/**
 * External dependencies
 */
import classNames from 'classnames';

/**
 * Internal dependencies
 */
import { selectionLimit } from '../constants';
import CheckboxControl from '../../checkbox';
import { getColorScheme } from 'SUBLIUM/utils';
import { findIndex } from 'lodash';

const D3Legend = ({
	data,
	handleLegendHover,
	handleLegendToggle,
	interactive = true,
	legendDirection = 'row',
	instanceId,
	totalLabel,
	getChartColor,
}) => {
	const [isScrollable, setIsScrollable] = useState(false);
	const listRef = useRef(null);

	useEffect(() => {
		const updateListScroll = () => {
			if (!listRef.current) return;
			const list = listRef.current;
			const scrolledToEnd =
				list.scrollHeight - list.scrollTop <= list.offsetHeight;
			setIsScrollable(!scrolledToEnd);
		};

		updateListScroll();

		const handleResize = () => updateListScroll();

		window.addEventListener('resize', handleResize);

		return () => {
			window.removeEventListener('resize', handleResize);
		};
	}, [data]);

	const visibleData = data.filter((key) => key.visible);
	const numberOfRowsVisible = visibleData.length;
	const showTotalLabel =
		legendDirection === 'column' &&
		data.length > selectionLimit &&
		totalLabel;

	return (
		<div
			className={classNames(
				'fk-legend',
				`fk-legend-direction-${legendDirection}`,
				{
					'has-total': showTotalLabel,
					'is-scrollable': isScrollable,
				}
			)}
		>
			<ul
				className="fk-legend-list"
				ref={listRef}
				onScroll={showTotalLabel ? () => {} : null}
			>
				{data
					.filter(({ key }) => key !== 'compare')
					.map((row, i) => {
						const VisibleIndex = findIndex(
							data,
							(val) => val.key === row.key
						);
						return (
							<li
								className={classNames('fk-legend-item', {
									'fk-legend-item-checked': row.visible,
								})}
								key={row.key}
								id={`fk-legend__item__${row.key}`}
								onMouseEnter={handleLegendHover}
								onMouseLeave={handleLegendHover}
								onBlur={handleLegendHover}
								onFocus={handleLegendHover}
							>
								<button
									onClick={handleLegendToggle}
									id={`fk-legend__item-button__${row.key}`}
									data-key={row.key}
									disabled={
										(row.visible &&
											numberOfRowsVisible <= 1) ||
										(!row.visible &&
											numberOfRowsVisible >=
												selectionLimit) ||
										!interactive
									}
									title={
										numberOfRowsVisible >= selectionLimit
											? sprintf(
													__(
														'You may select up to %d items.',
														'sublium-subscriptions-for-woocommerce'
													),
													selectionLimit
												)
											: ''
									}
								>
									<div className="fk-legend-item-container">
										<CheckboxControl
											checked={row.visible}
											onChange={() => {}}
											color={getChartColor ? getChartColor(VisibleIndex) : getColorScheme(VisibleIndex)}
										/>
										<span className="fk-legend-item-title">
											{row.label}
										</span>
									</div>
								</button>
							</li>
						);
					})}
			</ul>
			{showTotalLabel && (
				<div className="fk-legend-total">{totalLabel}</div>
			)}
		</div>
	);
};

export default D3Legend;
