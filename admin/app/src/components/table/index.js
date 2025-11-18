/**
 * External dependencies
 */
import { __ } from '@wordpress/i18n';
import { Fragment, useEffect, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import Card from '../card';
import Pagination from '../pagination';
import Table from './table';
import TablePlaceholder from './placeholder';
import TableSummary from './summary';

/**
 * Import styles
 */
import './style.scss';
import classNames from 'classnames';

const TableCard = ({
	headers,
	onColumnsChange,
	onQueryChange,
	onPageChange,
	onSort,
	actions = [],
	className,
	isLoading = false,
	query,
	rowHeader,
	rowsPerPage,
	showMenu,
	summary,
	title,
	totalRows,
	rowClasses,
	emptyMessage,
	extraSectionBeforefilterCol,
	afterTableContent = <></>,
	hideHeader = false,
	beforeTable,
	perPageOptions,
	pagination = true,
	...props
}) => {
	const [showCols, setShowCols] = useState([]);
	// useEffect(() => {
	// 	setShowCols(getShowCols(headers));
	// }, [headers]);

	useEffect(() => {
		setShowCols(getShowCols(headers));
	}, []);

	const getShowCols = (data) => {
		return data
			.map(({ key, visible }) =>
				typeof visible === 'undefined' || visible ? key : false
			)
			.filter(Boolean);
	};

	function getPreviousValue(initialValue) {
		let previousValue = initialValue;

		return function (newValue) {
			const oldValue = previousValue;
			previousValue = newValue;
			return oldValue;
		};
	}

	const prevQuery = getPreviousValue(query);

	useEffect(() => {
		if (
			query.orderby !== prevQuery.orderby &&
			!showCols.includes(query.orderby)
		) {
			const newShowCols = showCols.concat(query.orderby);
			setShowCols(newShowCols);
			onColumnsChange(newShowCols);
		}
	}, [query, prevQuery, showCols]);

	const getVisibleHeaders = () => {
		return headers.filter(({ key }) => showCols.includes(key));
	};

	const getVisibleRows = () => {
		return props.rows.map((row) => {
			return headers
				.map(({ key }, i) => showCols.includes(key) && row[i])
				.filter(Boolean);
		});
	};

	const onPageChangeFunc = (...params) => {
		if (onPageChange) {
			onPageChange(...params);
		}
		if (onQueryChange) {
			onQueryChange('paged')(...params);
		}
	};

	const classes = classNames('fk-table', 'fk_w_full', className);
	const visibleHeaders = getVisibleHeaders();
	const rows = getVisibleRows();

	return (
		<Card
			className={classes}
			title={title}
			action={actions}
			hideHeader={hideHeader}
			menu={
				(extraSectionBeforefilterCol || showMenu) && (
					<div className={'fk-display-flex'}>
						{extraSectionBeforefilterCol}
					</div>
				)
			}
			belowHeader={!!beforeTable && beforeTable}
		>
			<div style={{ position: 'relative' }}>
				{isLoading ? (
					<Fragment>
						<span className="screen-reader-text">
							{__(
								'Your requested data is loading',
								'sublium-subscriptions-for-woocommerce'
							)}
						</span>
						<TablePlaceholder
							numberOfRows={rowsPerPage}
							headers={visibleHeaders}
							rowHeader={rowHeader}
							caption={title}
							query={query}
						/>
					</Fragment>
				) : (
					<Table
						rows={rows}
						headers={visibleHeaders}
						rowHeader={rowHeader}
						caption={title}
						query={query}
						emptyMessage={emptyMessage}
						onSort={onSort || onQueryChange('sort')}
						rowClasses={rowClasses}
						hasActions={actions.length > 0}
					/>
				)}
				{afterTableContent}
				{pagination && parseInt( totalRows ) > 0 && (
					<Pagination
						key={parseInt(query.paged, 10) || 1}
						page={parseInt(query.paged, 10) || 1}
						perPage={rowsPerPage}
						total={parseInt(totalRows)}
						onPageChange={onPageChangeFunc}
						onPerPageChange={onQueryChange('per_page')}
						perPageOptions={perPageOptions}
						isLoading={isLoading}
					/>
				)}
				{summary && <TableSummary data={summary} />}
			</div>
		</Card>
	);
};

export default TableCard;
