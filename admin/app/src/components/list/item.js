/* eslint-disable jsx-a11y/no-static-element-interactions */
/* eslint-disable jsx-a11y/click-events-have-key-events */
/**
 * External dependencies
 */
import { isEmpty, size } from 'lodash';
import classNames from 'classnames';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import Tag from '../tag';
import SVGIcon from '../svg-icon';
import FkLoader from '../loader';
import { decodeEntities, isValidEmail } from '../utils';
import Gravatar from '../gravatar';

const Item = ({
	options,
	select,
	multiple,
	selected = [],
	isLoading = false,
	selectedIcon,
}) => {
	let updatedSelectedList = [];
	if (!isEmpty(selected)) {
		updatedSelectedList = selected?.map((val) => val.key);
	}

	if (isLoading) {
		return (
			<div className="fk-display-flex fk-center">
				<FkLoader
					size={'lg'}
					color={'#0073aa'}
					className="loading-container"
				/>
			</div>
		);
	}

	return options.map((option, index) => {
		return (
			<div
				key={index}
				className={classNames({
					'fk-select-control__option': isEmpty(option.heading),
					'fk-select-optgroup-wrap': option.heading !== undefined,
					'fk-display-flex fk-space-between': size(option.status),
					'fk-no-result': option.key === 'no-result',
					'is-selected': updatedSelectedList?.includes(option.key),
				})}
				data-value="listBox"
				onClick={() => {
					select(option.key || '', option);
				}}
			>
				{!isEmpty(option.heading) && (
					<div
						className={`fk-select-optgroup ${
							isEmpty(option.heading) ? 'fk-hide' : ''
						}`}
					>
						{option.heading}
					</div>
				)}
				<div
					className={classNames('fk-display-flex', {
						'fk-flex-start gap-16':
							size(option.icon) || option.status,
						'fk-space-between':
							size(option.tag) ||
							multiple ||
							updatedSelectedList?.includes(option.key),
						'fk-flex-start': isEmpty(option.tag) && !multiple,
						'fk-tick-options':
							multiple &&
							!isEmpty(selected) &&
							updatedSelectedList?.includes(option.key),
					})}
					data-value="listBox"
				>
					<div
						className={classNames('fk-display-flex', {
							'fk-flex-start gap-8': size(option.icon),
							'fk-flex-start': !size(option.icon),
						})}
					>
						{size(option.icon) ? (
							isValidEmail(option.icon) ? (
								<Gravatar
									user={option?.icon}
									firstName={option?.firstName}
									lastName={option?.lastName}
									size={20}
								/>
							) : typeof option.icon === 'string' ? (
								<img
									src={option.icon}
									alt={__('Product', 'sublium-subscriptions-for-woocommerce')}
									className="fk-product-image"
								/>
							) : (
								option?.icon
							)
						) : null}
						<div
							key={option.key}
							id={`fk-select-control__option-${option.key}`}
							role="option"
							disabled={option.isDisabled}
							tabIndex="-1"
							data-value="listBox"
						>
							{decodeEntities(option.label)}
						</div>
						{option.label_meta}
					</div>
					{multiple &&
					!isEmpty(selected) &&
					updatedSelectedList?.includes(option.key) ? (
						<span className="fk-selected-tick">
							{selectedIcon ? (
								selectedIcon
							) : (
								<SVGIcon icon="tick" size="16" />
							)}
						</span>
					) : null}
					{size(option.tag) ? <Tag content={option.tag} /> : null}
					{size(option.status) ? (
						<Tag
							content={option.status}
							type={option.status_type}
						/>
					) : null}
				</div>
				{size(option.status) ? <div>{option.value}</div> : null}
			</div>
		);
	});
};

export default Item;
