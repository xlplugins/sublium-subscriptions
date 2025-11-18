/**
 * External dependencies
 */
import classNames from 'classnames';
import { size, isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __, _n } from '@wordpress/i18n';
import { useEffect, useMemo, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import Button from '../button';
import Dropdown from '../dropdown';
import SVGIcon from '../svg-icon';
import ProductFilter from './product';
import Tag from '../tag';

const getProductFilter = (filters) => {
	return (
		filters.find(
			(filter) =>
				filter.filter === 'products' || filter.filter === 'product'
		)?.data || []
	);
};
const ProductDropdownFilter = ({ filters, setFilters }) => {
	const productFilter = useMemo(() => getProductFilter(filters), [filters]);
	const [tempData, setTempData] = useState(productFilter);

	useEffect(() => {
		setTempData(productFilter);
	}, [productFilter]);

	return (
		<Dropdown
			className={`fk-filters__product-dropdown`}
			popoverProps={{ align: 'end' }}
			reposition={false}
			position={['bottom', 'left']}
			contentClassName="fk-filters__product-dropdown-content"
			renderToggle={({ onToggle, isOpen }) => {
				return (
					<Button type="light" onClick={onToggle}>
						<span>
							<span className="fk-text-light">
								{__('Product: ', 'sublium-subscriptions-for-woocommerce')}
							</span>
							{isEmpty(productFilter)
								? __('All', 'sublium-subscriptions-for-woocommerce')
								: size(productFilter) +
									_n(
										__(' item', 'sublium-subscriptions-for-woocommerce'),
										__(' items', 'sublium-subscriptions-for-woocommerce'),
										size(productFilter)
									)}
						</span>
						<SVGIcon
							icon={isOpen ? 'angle-up' : 'angle-down'}
							size="16"
						/>
					</Button>
				);
			}}
			renderContent={({ onToggle }) => (
				<div>
					<div className="fk-heading-3 fk-mb-16">
						{__('Products', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<ProductFilter
						value={tempData || {}}
						setData={(val) => {
							setTempData(val);
						}}
					/>
					<Button
						type="primary"
						className="fk-w-full fk-mt-16"
						onClick={() => {
							const newFilters = [
								{
									filter: 'products',
									rule: '',
									data: tempData,
								},
							];
							setFilters(newFilters);
							onToggle();
						}}
					>
						{__('Update', 'sublium-subscriptions-for-woocommerce')}
					</Button>
				</div>
			)}
		/>
	);
};

export const ProductFilterTags = ({ filters, setFilters, className }) => {
	const productFilter = getProductFilter(filters);

	if (isEmpty(productFilter)) {
		return null;
	}
	return (
		<div className={classNames('fk-flex fk-g8', className)}>
			{productFilter.map((filter) => (
				<Tag
					key={filter.id}
					content={filter.title}
					border
					remove={() => {
						const newFilters = filters.map((f) =>
							['product', 'products'].includes(f.filter)
								? {
										...f,
										data: productFilter.filter(
											(p) => p.id !== filter.id
										),
									}
								: f
						);
						setFilters(newFilters);
					}}
				/>
			))}
		</div>
	);
};

export default ProductDropdownFilter;
