/* eslint-disable @wordpress/i18n-translator-comments */
/* eslint-disable no-nested-ternary */
/**
 * External dependencies
 */
import classNames from 'classnames';
import { get, find, noop } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __, sprintf } from '@wordpress/i18n';
import { useEffect, useRef, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import SVGIcon from '../svg-icon';
import Button from '../button';

const ASC = 'asc';
const DESC = 'desc';

const getDisplay = (cell) => cell.display || null;

const Table = (props) => {
	const {
		ariaHidden = false,
		caption,
		classNames: customClassNames,
		headers,
		instanceId,
		query = {},
		rowHeader = '',
		rows,
		rowClasses = [],
		emptyMessage,
		isPlaceholder = false,
		hasActions = false,
		onSort = noop,
	} = props;
	const [tabIndex, setTabIndex] = useState(null);
	const [isScrollableRight, setIsScrollableRight] = useState(false);
	const [isScrollableLeft, setIsScrollableLeft] = useState(false);
	const [hasEllipsis, setHasEllipsis] = useState(false);
	const containerRef = useRef(null);

	useEffect(() => {
		const { scrollWidth, clientWidth } = containerRef.current;
		const scrollable = scrollWidth > clientWidth;
		setTabIndex(scrollable ? '0' : null);
	}, []);

	useEffect(() => {
		// const updateTableShadow = () => {
		// 	const table = containerRef.current;

		// 	const scrolledToEnd =
		// 		table.scrollWidth - table.scrollLeft <= table.offsetWidth;
		// 	setIsScrollableRight(scrolledToEnd);

		// 	const scrolledToStart = table.scrollLeft <= 0;
		// 	setIsScrollableLeft(scrolledToStart);
		// };

		window.addEventListener('resize', updateTableShadow);

		return () => {
			window.removeEventListener('resize', updateTableShadow);
		};
	}, []);

	const sortBy = (key) => () => {
		const currentKey =
			query.orderby ||
			get(find(headers, { defaultSort: true }), 'key', false);
		const currentDir =
			query.order ||
			get(find(headers, { key: currentKey }), 'defaultOrder', DESC);
		let dir = DESC;
		if (key === currentKey) {
			dir = DESC === currentDir ? ASC : DESC;
		}
		onSort(key, dir);
	};

	const updateTableShadow = () => {
		const table = containerRef.current;

		const scrolledToEnd =
			table.scrollWidth - table.scrollLeft <= table.offsetWidth;
		if (scrolledToEnd && isScrollableRight) {
			setIsScrollableRight(false);
		} else if (!scrolledToEnd && !isScrollableRight) {
			setIsScrollableRight(true);
		}

		const scrolledToStart = table.scrollLeft <= 0;
		setIsScrollableLeft(scrolledToStart);
	};

	useEffect(() => {
		window.addEventListener('resize', updateTableShadow);

		return () => {
			window.removeEventListener('resize', updateTableShadow);
		};
	});

	useEffect(() => {
		const elements = document.querySelectorAll(
			'.fk-ellipsis-menu__toggle'
		);

		if (elements.length === 0) {
			return;
		}

		const observers = [];

		elements.forEach((element) => {
			const observer = new MutationObserver((mutations) => {
				mutations.forEach((mutation) => {
					if (
						mutation.type === 'attributes' &&
						mutation.attributeName === 'class'
					) {
						if (element.classList.contains('is-opened')) {
							setHasEllipsis(true);
						} else {
							setHasEllipsis(false);
						}
					}
				});
			});

			observer.observe(element, {
				attributes: true,
			});

			observers.push(observer);
		});

		return () => {
			observers.forEach((observer) => observer.disconnect());
		};
	});

	const hasData = rows.length > 0;
	const sortedBy =
		query.orderby ||
		get(find(headers, { defaultSort: true }), 'key', false);
	const sortDir =
		query.order ||
		get(find(headers, { key: sortedBy }), 'defaultOrder', DESC);

	const classes = classNames('fk-table-table', customClassNames, {
		'is-scrollable-right': isScrollableRight,
		'is-scrollable-left': isScrollableLeft,
		'fk-table-empty-item': !hasData,
		'fk-table-min-h': hasActions,
	});

	return (
		<div
			className={classes}
			ref={containerRef}
			tabIndex={tabIndex}
			aria-hidden={ariaHidden}
			aria-labelledby={`caption-${instanceId}`}
			role="group"
			onScroll={updateTableShadow}
		>
			<table>
				<caption
					id={`caption-${instanceId}`}
					className="fk-table-caption screen-reader-text"
				>
					{caption}
					{tabIndex === '0' && (
						<small>
							{__('(scroll to see more)', 'sublium-subscriptions-for-woocommerce')}
						</small>
					)}
				</caption>
				<tbody>
					<tr>
						{headers.map((header, i) => {
							const {
								cellClassName,
								isSortable,
								isNumeric,
								key,
								label,
								screenReaderLabel,
							} = header;
							const labelId = `header-${instanceId}-${i}`;
							const thProps = {
								className: classNames(
									'fk-table-header',
									cellClassName,
									{
										'is-sortable': isSortable,
										'is-sorted': sortedBy === key,
										'is-numeric': isNumeric,
										'has-ellipsis': hasEllipsis,
									}
								),
							};
							if (isSortable) {
								thProps['aria-sort'] = 'none';
								if (sortedBy === key) {
									thProps['aria-sort'] =
										sortDir === ASC
											? 'ascending'
											: 'descending';
								}
							}
							const iconLabel =
								sortedBy === key && sortDir !== ASC
									? sprintf(
											__(
												'Sort by %s in ascending order',
												'sublium-subscriptions-for-woocommerce'
											),
											screenReaderLabel
										)
									: sprintf(
											__(
												'Sort by %s in descending order',
												'sublium-subscriptions-for-woocommerce'
											),
											screenReaderLabel
										);

							const textLabel = (
								<>
									<span
										aria-hidden={Boolean(screenReaderLabel)}
									>
										{label}
									</span>
									{screenReaderLabel && (
										<span className="screen-reader-text">
											{screenReaderLabel}
										</span>
									)}
								</>
							);

							return (
								<th
									role="columnheader"
									scope="col"
									key={i}
									{...thProps}
								>
									{!isPlaceholder ? (
										isSortable ? (
											<>
												<Button
													aria-describedby={labelId}
													onClick={
														hasData
															? sortBy(key)
															: () => {}
													}
													type="tertiary"
													label={
														<>
															{textLabel}
															{sortedBy === key &&
															sortDir === ASC ? (
																<SVGIcon icon="angle-up" />
															) : (
																<SVGIcon icon="angle-up" />
															)}
														</>
													}
												></Button>
												<span
													className="screen-reader-text"
													id={labelId}
												>
													{iconLabel}
												</span>
											</>
										) : (
											textLabel
										)
									) : (
										<span className="is-placeholder" />
									)}
								</th>
							);
						})}
					</tr>
					{hasData ? (
						rows.map((row, i) => (
							<tr key={i} className={rowClasses[i]}>
								{row.map((cell, j) => {
									const { cellClassName, isNumeric } =
										headers[j];
									const isHeader = rowHeader === j;
									const Cell = isHeader ? 'th' : 'td';
									const cellClasses = classNames(
										'fk-table-item',
										cellClassName,
										{
											'is-numeric': isNumeric,
											'is-sorted':
												sortedBy === headers[j].key,
											'has-ellipsis': hasEllipsis,
										}
									);
									return (
										<Cell
											scope={isHeader ? 'row' : null}
											key={j}
											className={cellClasses}
										>
											{getDisplay(cell)}
										</Cell>
									);
								})}
							</tr>
						))
					) : (
						<tr>
							<td
								className="fk-table-empty-item"
								colSpan={headers.length}
							>
								<div
									className={
										'fk-flex fk-column fk-center fk-g8 fk-table-empty-item__inner'
									}
								>
									<SVGIcon
										icon={'no-search'}
										height={82}
										width={112}
									/>
									<div className="fk-no-data">
										{emptyMessage
											? emptyMessage
											: __(
													'No Data Available',
													'sublium-subscriptions-for-woocommerce'
												)}
									</div>
								</div>
							</td>
						</tr>
					)}
				</tbody>
			</table>
		</div>
	);
};

export default Table;
