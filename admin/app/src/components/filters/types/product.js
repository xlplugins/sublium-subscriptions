/**
 * External dependencies
 */
import { Popover } from 'react-tiny-popover';

/**
 * External dependencies
 */
import { useEffect, useRef, useState } from '@wordpress/element';
import { __, _n } from '@wordpress/i18n';
import { sprintf } from '@wordpress/i18n';

/**
 * External dependencies
 */
import TextControl from '../../text-control';
import Button from '../../button';
import Tag from '../../tag';
import { apiService } from 'SUBLIUM/api/apiServices';
import FkCheckbox from '../../checkbox';
import SVGIcon from '../../svg-icon';
import FkLoader from '../../loader';
import classNames from 'classnames';
import { isEmpty } from 'lodash';
import { PRODUCT_PLACEHOLDER_IMAGE } from 'SUBLIUM/utils';

const ProductFilter = (props) => {
	const { value = [], setData } = props;
	const [searchText, setSearchText] = useState('');
	const [selectedProducts, setSelectedProducts] = useState([]);
	const containerRef = useRef(null);
	const [isOpen, setIsOpen] = useState(false);
	const [products, setProducts] = useState({
		data: [],
		loading: false,
		error: false,
	});

	useEffect(() => {
		if (!isEmpty(value)) {
			setSelectedProducts(value);
		}
	}, [value]);

	useEffect(() => {
		fetchProducts(searchText);
	}, [searchText]);

	const fetchProducts = (s) => {
		setProducts({ ...products, loading: true });
		apiService(`/v1/fk-wc/products`, 'GET', null, { search: s })
			.then((res) =>
				setProducts({ loading: false, data: res.items, error: null })
			)
			.catch((e) =>
				setProducts({ loading: false, data: [], error: e.message || e })
			);
	};

	const renderSearchControl = () => (
		<TextControl
			placeholder={__('Search…', 'sublium-subscriptions-for-woocommerce')}
			value={searchText}
			onFocus={() => setTimeout(() => setIsOpen(true), 100)}
			onChange={(val) => {
				setSearchText(val);
				setIsOpen(true);
			}}
			icon={<SVGIcon icon="search" />}
			name="product-search"
		/>
	);

	const onRemoveTag = (val) => {
		setData(value.filter((product) => product.id !== val.id));
	};

	const renderSelectedTags = () =>
		Array.isArray(value) &&
		!isEmpty(value) && (
			<div className="fk-flex fk-g8 fk-wrap fk-mt-16">
				{value.map((val) => (
					<Tag
						content={val.title}
						key={`filter-product-${val.id}`}
						remove={() => onRemoveTag(val)}
						border={true}
					/>
				))}
			</div>
		);

	const onSelect = (product, variant = null, isSelected) => {
		setSelectedProducts((prevSelected) => {
			let updatedSelection = [...prevSelected];

			// Check if the parent product is currently selected
			const isProductSelectedAsParent = updatedSelection.some(
				(p) => p.id === product.id
			);

			const isVariantSelected = (variantId) =>
				updatedSelection.some((item) => item.id === variantId);

			if (variant) {
				// Handling variant selection/deselection
				if (isSelected) {
					// Add the variant to the selection
					updatedSelection.push(variant);

					// Check if all variants are now selected
					const allVariantsSelected = product.variants.every((v) =>
						isVariantSelected(v.id)
					);

					if (allVariantsSelected) {
						// Replace all variants with the main product in the selection
						updatedSelection = updatedSelection.filter(
							(item) =>
								!product.variants.some((v) => v.id === item.id)
						);
						updatedSelection.push(product);
					}
				} else {
					// Deselect the variant
					updatedSelection = updatedSelection.filter(
						(item) => item.id !== variant.id
					);

					// If the parent product is selected, replace it with the remaining variants
					if (isProductSelectedAsParent) {
						const remainingVariants = product.variants
							.filter((v) => v.id !== variant.id) // Exclude the deselected variant
							.map((v) => v);
						updatedSelection = [
							...updatedSelection.filter(
								(item) => item.id !== product.id
							), // Remove the parent
							...remainingVariants, // Add back remaining selected variants
						];
					}
				}
			} else {
				// Handling main product selection/deselection
				if (isSelected) {
					// Select the main product and remove its variants if they exist in the selection
					updatedSelection = [
						...updatedSelection.filter(
							(item) =>
								!product.variants.some((v) => v.id === item.id)
						),
						product,
					];
				} else {
					// Deselect the main product
					updatedSelection = updatedSelection.filter(
						(item) => item.id !== product.id
					);
				}
			}

			return updatedSelection;
		});
	};

	const renderProductList = () => {
		if (products.loading) return renderLoader;
		if (products.data.length === 0) return renderEmptyState();

		return products.data.map((product) => (
			<div
				key={`product-filter-list-${product.id}`}
				className="fk-w-full"
			>
				<div className="fk-flex fk-space-between fk-align-start fk-g12 fk-w-full">
					<FkCheckbox
						label={
							<div className="fk-flex fk-g8 fk-align-start">
								<img
									src={
										product.image ||
										PRODUCT_PLACEHOLDER_IMAGE
									}
									height={20}
									width={20}
									alt={product.id}
								/>
								{product.title}
							</div>
						}
						checked={selectedProducts.some(
							(p) => p.id === product.id
						)}
						onChange={(isSelected) =>
							onSelect(product, null, isSelected)
						}
					/>
					<span
						className="fk-whitespace-nowrap"
						dangerouslySetInnerHTML={{ __html: product.price_html }}
					/>
				</div>
				{product.variants &&
					product.variants.length > 0 &&
					renderProductVariants(product)}
			</div>
		));
	};

	const renderProductVariants = (product) => (
		<div className="fk-flex fk-column fk-g12 fk-mt-8 fk-pl-32">
			{product.variants.map((variant) => (
				<div
					key={`product-filter-list-${variant.id}`}
					className="fk-flex fk-align-start fk-space-between fk-g12 fk-w-full"
				>
					<FkCheckbox
						label={
							<div className="fk-flex fk-g8 fk-align-start">
								<img
									src={
										variant.image ||
										PRODUCT_PLACEHOLDER_IMAGE
									}
									height={20}
									width={20}
									alt={variant.id}
								/>
								{variant.title}
							</div>
						}
						checked={
							selectedProducts.some((p) => p.id === product.id) ||
							selectedProducts.some((p) => p.id === variant.id)
						}
						onChange={(isSelected) =>
							onSelect(product, variant, isSelected)
						}
					/>
					<span
						className="fk-whitespace-nowrap"
						dangerouslySetInnerHTML={{ __html: variant.price_html }}
					/>
				</div>
			))}
		</div>
	);

	const renderFooter = () => (
		<div className="fk-border-top-1 fk-pt-16 fk-flex fk-space-between fk-filters__product-footer">
			<span className="fk-flex fk-g4">
				<Tag content={selectedProducts.length} type="black" />
				{sprintf(
					__('%s Selected', 'sublium-subscriptions-for-woocommerce'),
					_n('Item', 'Items', selectedProducts.length, 'sublium-subscriptions-for-woocommerce')
				)}
			</span>
			<div className="fk-flex fk-g8">
				<Button
					type="tertiary"
					onClick={() => {
						setTimeout(() => setIsOpen(false));
					}}
				>
					{__('Cancel', 'sublium-subscriptions-for-woocommerce')}
				</Button>
				<Button
					type="primary"
					onClick={() => {
						setData(
							selectedProducts.map(({ id, title }) => ({
								id,
								title,
							}))
						);
						setTimeout(() => setIsOpen(false));
					}}
				>
					{__('Add', 'sublium-subscriptions-for-woocommerce')}
				</Button>
			</div>
		</div>
	);

	const renderEmptyState = () => (
		<div className="fk-flex fk-column fk-g2">
			<SVGIcon icon="product" size="48" />
			{__('No Product Found', 'sublium-subscriptions-for-woocommerce')}
		</div>
	);

	const renderLoader = <FkLoader size="xl" />;

	return (
		<div className="fk-filters__product-wrap" ref={containerRef}>
			{renderSearchControl()}
			{renderSelectedTags()}
			{isOpen && (
				<Popover
					isOpen={isOpen}
					parentElement={containerRef.current || {}}
					onClickOutside={(e) => {
						if (
							e.target.contains(
								document.querySelector(
									'input[name="product-search"]'
								)
							)
						) {
							return;
						}
						setIsOpen(false);
					}}
					align="start"
					positions={['bottom', 'left']}
					content={() => (
						<>
							<div
								className={classNames(
									'fk-flex fk-column fk-g16 fk-filters__product-list',
									{
										'fk-center':
											products.loading ||
											products.data.length === 0,
										'fk-align-start': !(
											products.loading ||
											products.data.length === 0
										),
									}
								)}
							>
								{renderProductList()}
							</div>
							{renderFooter()}
						</>
					)}
				>
					<></>
				</Popover>
			)}
		</div>
	);
};

export default ProductFilter;
