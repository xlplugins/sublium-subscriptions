/**
 * External dependencies
 */
import { get, isEmpty, size, noop, every } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useEffect, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */

import {
	Button,
	Modal,
	Notice,
	Placeholder,
	Search,
	SelectControl,
	SVGIcon,
	Tag,
	Radio,
} from 'SUBLIUM/components';
import './style.scss';
import FkCheckbox from 'SUBLIUM/components/checkbox';
import useProductModalState from './useModalState';
import { utilsDispatchers, utilsSelectors } from 'SUBLIUM/store/features/utils';
import { PRODUCT_PLACEHOLDER_IMAGE } from 'SUBLIUM/utils';
import { decodeEntities } from 'SUBLIUM/components/utils';
import classNames from 'classnames';

const ProductModal = ({
	onRequestClose,
	onAdd = noop,
	preselected = [],
	returnobject = false, // New prop to determine if we return objects,
	allowVariants = false,
	variantRequired = false,
	allowMultiple = true,
	isSaving,
	confirmBtnText = __('Add', 'sublium-subscriptions-for-woocommerce'),
	planType,
	title = __('Add Product', 'sublium-subscriptions-for-woocommerce'),
	description,
	error = '',
	excludeIds,
	className,
}) => {
	const [isAdding, setIsAdding] = useState(false);
	const adjustedPreselected = allowMultiple
		? preselected
		: preselected && preselected.length
			? [preselected[0]]
			: [];

	const { state, updateState, fetchProducts } = useProductModalState({
		preselected: adjustedPreselected,
		allowVariants,
		planType,
		excludeIds,
	});

	const { fetchCategories } = utilsDispatchers();
	const { categories } = utilsSelectors();

	useEffect(() => {
		if (isEmpty(categories.data)) {
			fetchCategories();
		}
	}, []);

	useEffect(() => {
		fetchProducts(state.searchText);
	}, [state.selectedCategory, state.searchText]);

	const includes = (arr = [], item) => {
		return arr.findIndex((el) => el == item) > -1;
	};

	const selectProduct = (id, checked, isVariation, variants, parent) => {
		const { selectedProducts } = state;
		let newSelectedProducts;

		// If multiple selection is not allowed, enforce single selection
		if (!allowMultiple) {
			newSelectedProducts = checked ? [id] : [];
			updateState('selectedProducts', newSelectedProducts);
			if (returnobject) {
				updateSelectedProductsObj(newSelectedProducts);
			}
			return;
		}

		if (isVariation) {
			if (checked) {
				// If a variant is being checked, add it to the selected list
				newSelectedProducts = [...selectedProducts, id];

				// Check if all variants of the parent are now selected
				const allVariantsSelected = variants.every((variation) =>
					newSelectedProducts.includes(variation.id)
				);

				if (allVariantsSelected && !variantRequired) {
					// Replace all variant IDs with the parent ID
					newSelectedProducts = newSelectedProducts.filter(
						(selected) =>
							!variants.some((variant) => variant.id === selected)
					);
					newSelectedProducts.push(parent);
				}
			} else {
				// If a variant is being unchecked
				// Remove unchecked variant ID and the parent ID
				newSelectedProducts = selectedProducts.filter(
					(selected) => selected !== id && selected !== parent
				);
				if (selectedProducts.includes(parent)) {
					// Add back IDs of all selected variants (excluding the unchecked one)
					const remainingSelectedVariants = variants
						.filter((variant) => variant.id !== id)
						.map((variant) => variant.id);

					remainingSelectedVariants.forEach((variantId) => {
						if (!selectedProducts.includes(variantId)) {
							newSelectedProducts.push(variantId);
						}
					});
				}
			}
		} else {
			// If the parent product is selected or unselected
			if (checked && !variantRequired) {
				// Select parent, remove all variants
				newSelectedProducts = [
					...selectedProducts.filter(
						(selected) =>
							!variants.some((variant) => variant.id === selected)
					),
					id,
				];
			} else if (checked && isEmpty(variants)) {
				newSelectedProducts = [...selectedProducts, id];
			} else if (checked) {
				newSelectedProducts = [
					...selectedProducts,
					...variants
						.filter(
							({ id: variantId }) =>
								!selectedProducts.includes(variantId)
						)
						.map(({ id: variantId }) => variantId),
				];
			} else if (!variantRequired) {
				// Unselect parent, remove only parent ID
				newSelectedProducts = selectedProducts.filter(
					(selected) => selected !== id
				);
			} else {
				newSelectedProducts = selectedProducts.filter(
					(selected) =>
						!variants.some((variant) => variant.id === selected) &&
						selected !== id
				);
			}
		}

		updateState('selectedProducts', newSelectedProducts);
		if (returnobject) {
			updateSelectedProductsObj(newSelectedProducts);
		}
	};

	// Function to update `selectedProductsObj` by looking up IDs in `selectedProducts`
	const updateSelectedProductsObj = (newSelectedProducts) => {
		// Use `permanentSelectedProducts` to store all selected products
		const permanentSelectedProducts = state.permanentSelectedProducts || [];

		// Array to build `selectedProductsObj` from `permanentSelectedProducts`
		const selectedObjects = [];

		newSelectedProducts.forEach((id) => {
			// Check if the selected product is already in `permanentSelectedProducts`
			let selectedProduct = permanentSelectedProducts.find(
				(p) => p.id === id || p.variants?.some((v) => v.id === id)
			);

			// If not found in `permanentSelectedProducts`, search `state.products.data`
			if (!selectedProduct) {
				const products = state.products.data;
				const foundProduct = products.find((p) => p.id === id);

				if (foundProduct) {
					// Add full product to `permanentSelectedProducts` if it's selected
					selectedProduct = foundProduct;
					permanentSelectedProducts.push(foundProduct);
				} else {
					const parentProduct = products.find((p) =>
						p.variants.some((v) => v.id === id)
					);
					if (parentProduct) {
						const matchedVariant = parentProduct.variants.find(
							(v) => v.id === id
						);
						if (matchedVariant) {
							// Add variant to `permanentSelectedProducts` if it's selected
							selectedProduct = matchedVariant;
							permanentSelectedProducts.push(matchedVariant);
						}
					}
				}
			}

			// Push the found product or variant to `selectedObjects`
			if (selectedProduct) {
				selectedObjects.push(selectedProduct);
			}
		});

		// Update `selectedProductsObj` with selected items
		updateState('selectedProductsObj', selectedObjects);

		// Persist `permanentSelectedProducts` state to keep the selection independent of search changes
		updateState('permanentSelectedProducts', permanentSelectedProducts);
	};

	const handleAdd = async () => {
		// When multiple is not allowed, return a single item instead of array
		if (!allowMultiple) {
			const selectedData = returnobject
				? get(state, 'selectedProductsObj[0]', null)
				: get(state, 'selectedProducts[0]', null);

			setIsAdding(true);
			await onAdd(
				selectedData,
				get(state, 'selectedProductsObj[0].parent', null)
			);
			setIsAdding(false);
			return;
		}
		// If returnobject is true, return product objects; otherwise, return IDs
		const selectedData = returnobject
			? state.selectedProductsObj
			: state.selectedProducts;
		setIsAdding(true);
		await onAdd(selectedData);
		setIsAdding(false);
	};

	const isDisabled = isSaving || !size(state.selectedProducts);

	const renderFooter = () =>
		get(state, 'products.loading') &&
		!size(get(state, 'products.data', [])) ? (
			<div className="fk-flex fk-space-between">
				<Placeholder h={20} w={80} />
				<div className="fk-flex fk-g8">
					<Placeholder h={36} w={80} br={8} />
					<Placeholder h={36} w={80} br={8} />
				</div>
			</div>
		) : (
			<div className="fk-flex fk-space-between">
				<div className="fk-flex fk-g8">
					{allowMultiple && size(state.selectedProducts) ? (
						<>
							<Tag
								content={size(state.selectedProducts)}
								type="black"
							/>
							{size(state.selectedProducts) > 1
								? __(
										'Items selected',
										'sublium-subscriptions-for-woocommerce'
									)
								: __(
										'Item selected',
										'sublium-subscriptions-for-woocommerce'
									)}
						</>
					) : null}
				</div>
				<div className="fk-flex fk-g8">
					<Button
						type="tertiary"
						onClick={onRequestClose}
						label={__(
							'Cancel',
							'sublium-subscriptions-for-woocommerce'
						)}
					/>
					<Button
						type="primary"
						onClick={(...args) => {
							if (isDisabled) {
								return;
							}
							handleAdd(...args);
						}}
						label={confirmBtnText}
						isLoading={isSaving || isAdding}
						disabled={isDisabled || isAdding}
					/>
				</div>
			</div>
		);

	const renderSearchControls = () => {
		if (
			get(categories, 'loading', false) ||
			(get(state, 'products.loading') &&
				!size(get(state, 'products.data', [])))
		) {
			return <Placeholder h={36} w="100%" br={8} />;
		}
		return (
			<div className="fk-products-modal__search-wrap fk-flex">
				<Search
					searchTerm={state.searchText}
					setSearchData={(data) => updateState('searchText', data)}
					isLoading={state.products.loading}
					showResultCount={false}
					showRemoveIcon={true}
				/>
				<SelectControl
					options={[
						{
							key: 'all',
							label: __(
								'All Categories',
								'sublium-subscriptions-for-woocommerce'
							),
						},
						...get(categories, 'data.items'),
					]}
					selected={state.selectedCategory}
					onChange={(value) => updateState('selectedCategory', value)}
				/>
			</div>
		);
	};

	const renderNotice = () => {
		if (!error) {
			return null;
		}
		return (
			<Notice
				status="error"
				text={error}
				isdismissable={false}
				className="fk-mt-16"
			/>
		);
	};

	const renderProduct = (product) => {
		const isChecked = !variantRequired
			? includes(state.selectedProducts, product.id)
			: !isEmpty(product.variants)
				? every(product.variants, ({ id }) =>
						includes(state.selectedProducts, id)
					)
				: includes(state.selectedProducts, product.id);

		const productLabel = (
			<div className="fk-flex fk-g8">
				<img
					src={product.image || PRODUCT_PLACEHOLDER_IMAGE}
					alt="product"
					height={24}
					width={24}
					className="fk-br-4"
				/>
				{decodeEntities(product.title)}
			</div>
		);

		return (
			<li
				className="fk-flex fk-space-between fk-wrap fk-mb-0 fk-w-full"
				key={`product-modal-${product.id}`}
			>
				<div className="fk-flex fk-g8">
					{allowMultiple ? (
						<FkCheckbox
							checked={isChecked}
							label={productLabel}
							onChange={(val) =>
								selectProduct(
									product.id,
									val,
									false,
									product.variants
								)
							}
						/>
					) : (
						<Radio
							id={`product-${product.id}`}
							name="product-selection"
							value={product.id}
							checked={isChecked}
							label={productLabel}
							onChange={() =>
								selectProduct(
									product.id,
									true,
									false,
									product.variants
								)
							}
						/>
					)}
				</div>
				<div
					dangerouslySetInnerHTML={{ __html: product.price_html }}
				></div>
				{!isEmpty(get(product, 'variants')) &&
					renderVariations(product.variants, product.id)}
			</li>
		);
	};

	const renderProductplaceholder = (id) => (
		<li
			className="fk-flex fk-space-between fk-wrap fk-mb-0 fk-w-full"
			key={`product-modal-${id}`}
		>
			<Placeholder w={200} h={25} />
			<Placeholder w={40} h={20} />
		</li>
	);

	const renderVariations = (variations, productId) => (
		<ul className="fk-mt-8 fk-flex fk-column fk-g8 fk-align-start fk-w-full fk-add-products-modal__variations">
			{variations.map((variation) => {
				const isChecked =
					includes(state.selectedProducts, productId) ||
					includes(state.selectedProducts, variation.id);

				const variationLabel = (
					<div className="fk-flex fk-g8">
						<img
							src={variation.image || PRODUCT_PLACEHOLDER_IMAGE}
							alt="product"
							height={24}
							width={24}
							className="fk-br-4"
						/>
						{decodeEntities(variation.title)}
					</div>
				);

				return (
					<li
						className="fk-flex fk-space-between fk-mb-0 fk-w-full"
						key={`product-modal-${productId}-${variation.id}`}
					>
						<div className="fk-flex fk-g8">
							{allowMultiple ? (
								<FkCheckbox
									checked={isChecked}
									label={variationLabel}
									onChange={(val) =>
										selectProduct(
											variation.id,
											val,
											true,
											variations,
											productId
										)
									}
								/>
							) : (
								<Radio
									id={`variation-${variation.id}`}
									name="product-selection"
									value={variation.id}
									checked={isChecked}
									label={variationLabel}
									onChange={() =>
										selectProduct(
											variation.id,
											true,
											true,
											variations,
											productId
										)
									}
								/>
							)}
						</div>
						<div
							dangerouslySetInnerHTML={{
								__html: variation.price_html,
							}}
						></div>
					</li>
				);
			})}
		</ul>
	);

	const renderProductList = () => {
		if (
			!get(state, 'products.loading') &&
			!size(get(state, 'products.data', []))
		) {
			return (
				<div className="fk-flex fk-column fk-g2 fk-plan-products-modal__empty">
					<SVGIcon icon="product" size="48" />
					{__(
						'No Product Found',
						'sublium-subscriptions-for-woocommerce'
					)}
				</div>
			);
		}
		return (
			<ul className="fk-products-modal__search-list fk-flex fk-column fk-g16 fk-align-start">
				{get(state, 'products.loading', false)
					? [...Array(state.selectedCategory === 'all' ? 10 : 5)].map(
							(_, id) => renderProductplaceholder(id)
						)
					: get(state, 'products.data').map((product) =>
							renderProduct(product)
						)}
			</ul>
		);
	};

	return (
		<Modal
			title={
				<div>
					{title}
					{description && (
						<div className="fk-text-light fk-text-2 fk-font-normal">
							{description}
						</div>
					)}
				</div>
			}
			size="640"
			className={classNames('fk-add-products-modal', className)}
			footer={renderFooter()}
			onRequestClose={onRequestClose}
			overlayClassName="fk-add-product-modal-overlay"
		>
			{renderSearchControls()}
			{renderNotice()}
			{renderProductList()}
		</Modal>
	);
};

export default ProductModal;
