/* eslint-disable jsx-a11y/label-has-for */
/* eslint-disable @wordpress/valid-sprintf */
/* eslint-disable @wordpress/i18n-translator-comments */
/**
 * External dependencies
 */
import classNames from 'classnames';
import { noop, uniqueId } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';

/**
 * Import styles
 */
import './style.scss';
import SVGIcon from '../svg-icon';
import SelectControls from '../select';
import Button from '../button';

const Pagination = (props) => {
	const {
		page,
		total,
		perPage,
		onPageChange = noop,
		isLoading = false,
		onPerPageChange = noop,
		showPageArrowsLabel = true,
		className,
		showPagePicker = true,
		showPerPagePicker = true,
		perPageOptions = [10, 25, 50, 75, 100],
	} = props;
	const [inputValue, setInputValue] = useState(page);
	const pageCount = Math.ceil(total / perPage);

	const previousPage = (event) => {
		event.stopPropagation();
		if (page - 1 < 1 || isLoading) {
			return;
		}
		onPageChange(page - 1, 'previous');
	};

	const nextPage = (event) => {
		event.stopPropagation();
		if (page + 1 > pageCount || isLoading) {
			return;
		}
		onPageChange(page + 1, 'next');
	};

	const perPageChange = (perPageVal) => {
		if (isLoading) {
			return;
		}

		onPerPageChange(parseInt(perPageVal, 10));
		const newMaxPage = Math.ceil(total / parseInt(perPageVal, 10));
		if (page > newMaxPage) {
			onPageChange(newMaxPage);
		}
	};

	const onInputChange = (event) => {
		setInputValue(event.target.value);
	};

	const onInputBlur = (event) => {
		const newPage = parseInt(event.target.value, 10);

		if (
			newPage !== page &&
			Number.isFinite(newPage) &&
			newPage > 0 &&
			pageCount &&
			pageCount >= newPage
		) {
			onPageChange(newPage, 'goto');
		}
	};

	const selectInputValue = (event) => {
		event.target.select();
	};

	const renderPageArrows = () => {
		if (pageCount <= 1) {
			return null;
		}

		const previousLinkClass = classNames('fk-pagination-link', {
			'is-active': page > 1,
		});

		const nextLinkClass = classNames('fk-pagination-link', {
			'is-active': page < pageCount,
		});

		return (
			<div className="fk-pagination-page-arrows">
				<div className="fk-pagination-page-arrows-buttons">
					<Button
						className={previousLinkClass}
						type="tertiary"
						disabled={!(page > 1) || isLoading}
						onClick={previousPage}
						label={<SVGIcon icon={'arrow-left'} width={16} />}
					></Button>
					<Button
						className={nextLinkClass}
						type="tertiary"
						disabled={!(page < pageCount) || isLoading}
						onClick={nextPage}
						label={
							<SVGIcon
								icon={'arrow-right'}
								width={16}
								color="#0073AA"
							/>
						}
					></Button>
				</div>
				{showPageArrowsLabel && (
					<span
						className="fk-pagination-page-arrows-label"
						role="status"
						aria-live="polite"
					>
						{sprintf(
							__('Viewing %d-%d of %d results', 'sublium-subscriptions-for-woocommerce'),
							(page - 1) * perPage + 1,
							Math.min(page * perPage, total),
							total
						)}
					</span>
				)}
			</div>
		);
	};

	const renderPagePicker = () => {
		const isError = page < 1 || page > pageCount;
		const inputClass = classNames('fk-pagination-page-picker-input', {
			'has-error': isError,
		});

		const instanceId = uniqueId('fk-pagination-page-picker-');
		return (
			<div className="fk-pagination-page-picker">
				<label
					htmlFor={instanceId}
					className="fk-pagination-page-picker-label"
				>
					{__('Page', 'sublium-subscriptions-for-woocommerce')}
					<input
						id={instanceId}
						className={inputClass}
						aria-invalid={isError}
						type="number"
						onClick={selectInputValue}
						onChange={onInputChange}
						onBlur={onInputBlur}
						value={inputValue}
						min={1}
						max={pageCount}
					/>
					{__(' of ', 'sublium-subscriptions-for-woocommerce')}
					{pageCount}
				</label>
			</div>
		);
	};

	const renderPerPagePicker = () => {
		const pickerOptions = perPageOptions.map((option) => {
			return { key: option.toString(), label: option.toString() };
		});
		return (
			<div className="fk-pagination-per-page-picker">
				<SelectControls
					selected={perPage?.toString()}
					onChange={perPageChange}
					options={pickerOptions}
					labelPosition={'side'}
					disabled={isLoading}
					type="pagination"
				/>
				<label className="fk-pagination-per-page-picker__label">
					{__('Per Page', 'sublium-subscriptions-for-woocommerce')}
				</label>
			</div>
		);
	};

	const classes = classNames('fk-pagination', className);

	if (pageCount <= 1) {
		return (
			(total > perPageOptions[0] && (
				<div className={classes}>{renderPerPagePicker()}</div>
			)) ||
			null
		);
	}

	return (
		<div className={classes}>
			{showPagePicker && renderPagePicker()}
			{renderPageArrows()}
			{showPerPagePicker && renderPerPagePicker()}
		</div>
	);
};

export default Pagination;
