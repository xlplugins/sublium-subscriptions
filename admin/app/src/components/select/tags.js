/**
 * External dependencies
 */
import { __ } from '@wordpress/i18n';
import { Fragment } from '@wordpress/element';
import classNames from 'classnames';

/**
 * Internal dependencies
 */
import Tag from '../tag';
import SVGIcon from '../svg-icon';
import Button from '../button';

const Tags = ({
	selected,
	showClearButton,
	onSelect,
	isSearchable,
	isTagsOutside,
	className,
}) => {
	const removeAll = () => {
		onSelect(selected);
	};

	const removeResult = (key) => {
		onSelect(key);
	};

	if (!selected?.length) {
		return null;
	}

	return (
		<Fragment>
			<div
				className={classNames('fk-select-control__tags', className, {
					'tags-outside': isTagsOutside,
				})}
			>
				{selected?.map((item) => {
					if (!item.label) {
						return null;
					}
					return (
						<Tag
							key={item.key}
							id={item.key}
							content={item.label}
							remove={removeResult}
						/>
					);
				})}
			</div>
			{showClearButton && !isSearchable && (
				<Button
					className="fk-select-control__clear"
					isLink
					onClick={removeAll}
					label={
						<>
							<SVGIcon
								size="18"
								icon="dismiss-circle"
								color="#82838e"
							/>
							<span className="screen-reader-text">
								{__('Clear all', 'sublium-subscriptions-for-woocommerce')}
							</span>
						</>
					}
				></Button>
			)}
		</Fragment>
	);
};

export default Tags;
