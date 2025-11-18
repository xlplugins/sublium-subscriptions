/**
 * Wordpress dependencies
 */
import { useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * External dependencies
 */
import classNames from 'classnames';
import { isEmpty } from 'lodash';

/**
 * Internal dependencies
 */
import SVGIcon from '../svg-icon';
import './style.scss';
import FkLoader from '../loader';
import Placeholder from '../placeholder';
import TextControl from '../text-control';

const Search = ({
	searchTerm,
	isLoading,
	totalRows,
	setSearchData,
	showResultCount = true,
	isPlaceholder = false,
	isPro,
	isDisabled = false,
	hasError = false,
	showRemoveIcon = true,
	placeholder = __('Search…', 'sublium-subscriptions-for-woocommerce'),
	className,
}) => {
	const [text, setText] = useState(searchTerm);
	const searchRef = useRef();

	if (isPlaceholder) {
		return <Placeholder h={36} w={240} br={6} />;
	}

	return (
		<div className={classNames('fk-search-wrap', className)}>
			<div className="fk-search-inner-wrap">
				<TextControl
					value={text || ''}
					onChange={(val) => {
						setText(val);
						if (searchRef.current) {
							clearTimeout(searchRef.current);
						}
						searchRef.current = setTimeout(() => {
							if (isEmpty(val)) {
								setText('');
								setSearchData('');
							} else {
								setSearchData(val);
							}
						}, 600);
					}}
					disabled={isDisabled}
					autoComplete="off"
				placeholder={placeholder}
				className={classNames({
					'is-pro': isPro,
					'is-disabled': isDisabled,
					'has-error': hasError,
					})}
				/>
				{hasError ? (
					<span className="error-text">
						{'Please fill the details'}
					</span>
				) : null}
			<span className="fk--search-icon">
				<SVGIcon
					icon={isPro ? 'lock' : 'search'}
					height="20"
					width="20"
						color="#82838e"
					/>
				</span>
				{!isEmpty(text) &&
					(isLoading ? (
						<div className="fk-loading">
							<FkLoader />
						</div>
					) : (
						showRemoveIcon && (
							<span
								onClick={() => {
									setText('');
									setSearchData('');
								}}
								className="fk--remove-icon"
							>
								<SVGIcon
									icon="cross"
									height="16"
									width="16"
									color="#82838e"
								/>
							</span>
						)
					))}
			</div>
			{showResultCount &&
				!isEmpty(searchTerm) &&
				!isLoading &&
				totalRows !== 0 && (
					<div className="fk--search-result-count">
						{totalRows}{' '}
						{totalRows === 1
							? __(
									'result found',
									'sublium-subscriptions-for-woocommerce'
								)
							: __(
									'results found',
									'sublium-subscriptions-for-woocommerce'
								)}
					</div>
				)}
		</div>
	);
};

export default Search;
