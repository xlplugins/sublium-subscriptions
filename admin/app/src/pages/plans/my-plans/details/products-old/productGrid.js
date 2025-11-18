/**
 * External dependencies
 */
import { size, isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { Button, Placeholder, TruncateText } from 'SUBLIUM/components';
import ProductModal from '../../../../components/product-modal';
import SVGIcon from 'SUBLIUM/components/svg-icon';
import usePaginatedProducts from './usePaginatedProducts';
import { getImgPath, getPostLink } from 'SUBLIUM/utils';
import { decodeEntities } from 'SUBLIUM/components/utils';
import classNames from 'classnames';
import ToolTip from 'SUBLIUM/components/tool-tip';
import { PlansDispatchers } from 'SUBLIUM/store/features/plans';
import { utilsSelectors } from 'SUBLIUM/store/features/utils';

const modalTitle = {
	1: __('Select Physical Products', 'sublium-subscriptions-for-woocommerce'),
	2: __('Select Virtual Products', 'sublium-subscriptions-for-woocommerce'),
	3: __('Select Products', 'sublium-subscriptions-for-woocommerce'),
};

const PaginatedProductGrid = ({
	label,
	ids = [],
	exclude_ids = [],
	isEditable = false,
	onUpdate,
	emptyLabel,
	isSaving,
	onDelete,
	planType,
	showEmptyError,
}) => {
	const {
		products,
		isLoading,
		nextPage,
		prevPage,
		isFirstPage,
		isLastPage,
		totalCount,
		firstLoad,
	} = usePaginatedProducts(8, ids, exclude_ids, isEditable, planType);
	const { setStoreHasProducts } = PlansDispatchers();
	const { storeHasProducts } = utilsSelectors();

	const [showProductModal, setShowProductModal] = useState(false);

	const onDeleteProduct = (id) => {
		onDelete?.(ids.filter((product) => parseInt(product) !== parseInt(id)));
	};

	const onAddProduct = async (newProducts) => {
		await onUpdate?.(newProducts);
		setShowProductModal(false);
	};

	useEffect(() => {
		if (!isEditable) {
			setStoreHasProducts(!isEmpty(products));
		}
	}, [firstLoad]);

	const renderEmptyError = () => (
		<>
			{showEmptyError && (
				<div className="fk-input-error fk-mt-8">
					{__('Please add a product to the plan', 'sublium-subscriptions-for-woocommerce')}
				</div>
			)}
		</>
	);

	const renderEmptyState = () => (
		<>
			{renderEmptyError()}
			<div className="fk-flex fk-column fk-g16 fk-mt-36 fk-mb-48">
				<SVGIcon icon="product" size="48" />
				<div className="fk-text-center">
					<span className="fk-heading-2">
						{__('No product', 'sublium-subscriptions-for-woocommerce')}
					</span>
					<br />
					{emptyLabel && (
						<span className="fk-text-2">{emptyLabel}</span>
					)}
				</div>
				{isEditable && (
					<Button
						type="secondary"
						onClick={() => setShowProductModal(true)}
						className="fk-mt-8"
						disabled={!storeHasProducts(planType)}
					>
						{__('Add Products', 'sublium-subscriptions-for-woocommerce')}
					</Button>
				)}
			</div>
		</>
	);

	if(!(firstLoad && isLoading) && totalCount === 0 && !isEditable) {
		return renderEmptyError();
	}

	return (
		<>
			{firstLoad && isLoading ? (
				<div className="fk-flex fk-space-between fk-mt-16">
					<Placeholder h={16} w={100} />
					<Placeholder h={28} w={68} br={8} />
				</div>
			) : (
				!(totalCount < 1 && isEditable) && (
					<div className="fk-flex fk-space-between fk-mt-16">
						<span className="fk-text-3">
							{totalCount + ' ' + label(totalCount)}
						</span>
						<div className="fk-flex fk-g12">
							<Button
								type="white"
								className="fk-h-28 fk-w-28"
								onClick={prevPage}
								disabled={isFirstPage}
								tooltip={__('Previous', 'sublium-subscriptions-for-woocommerce')}
							>
								<SVGIcon icon="arrow-left" size="16" />
							</Button>
							<Button
								type="white"
								className="fk-h-28 fk-w-28"
								onClick={nextPage}
								disabled={isLastPage}
								tooltip={__('Next', 'sublium-subscriptions-for-woocommerce')}
							>
								<SVGIcon icon="arrow-right" size="16" />
							</Button>
						</div>
					</div>
				)
			)}
			{isLoading ? (
				<div className="fk-plan-details_products-grid fk-mt-16">
					{[...Array(8)].map((_, i) => (
						<div
							key={`product-list-placeholder-${i}`}
							className="fk-flex fk-column fk-align-start fk-g8 fk-plan-details_product-item"
						>
							<Placeholder w={150} h={150} br={4} />
							<Placeholder w="100%" h={16} />
						</div>
					))}
				</div>
			) : totalCount === 0 && isEditable ? (
				renderEmptyState()
			) : (
				<>
					<div className="fk-plan-details_products-grid fk-mt-16">
						{products.map((product, i) => (
							<div
								key={`product-list-${i}`}
								className="fk-flex fk-column fk-align-start fk-g8 fk-plan-details_product-item"
							>
								<img
									src={
										product.image ||
										getImgPath(
											'/product-image-placeholder.png'
										)
									}
									alt="product"
									height={150}
									width={150}
									className={classNames('fk-br-4', {
										'fk-border-1': !!product.image,
									})}
								/>
								<TruncateText
									className="fk-text-1"
									text={decodeEntities(product.title)}
									lines={2}
								/>
								{size(product.variants) > 0 && (
									<span className="fk-text-light">
										({size(product.variants)}{' '}
										{__(' Variants', 'sublium-subscriptions-for-woocommerce')})
									</span>
								)}
								<div className="fk-flex fk-flex-end fk-g4 fk-w-full fk-plan-details_product-actions">
									<ToolTip
										toolTipText={__('Preview', 'sublium-subscriptions-for-woocommerce')}
										positionAlign="center"
										className="fk-mt-8"
									>
										<a
											href={product.permalink}
											target="_blank"
											rel="noreferrer"
											className="fk-bold fk-underline fk-flex"
										>
											<SVGIcon
												icon="view"
												size="16"
												color={'#ffffff'}
											/>
										</a>
									</ToolTip>
									<ToolTip
										toolTipText={__('Edit', 'sublium-subscriptions-for-woocommerce')}
										positionAlign="center"
										className="fk-mt-8"
									>
										<a
											href={getPostLink(product.id)}
											target="_blank"
											rel="noreferrer"
											className="fk-bold fk-underline fk-flex"
										>
											<SVGIcon
												icon="edit"
												size="16"
												color={'#ffffff'}
											/>
										</a>
									</ToolTip>
									{isEditable && (
										<ToolTip
											toolTipText={__(
												'Remove',
												'sublium-subscriptions-for-woocommerce'
											)}
											positionAlign="center"
											className="fk-mt-8"
										>
											<span
												onClick={(e) => {
													e.preventDefault();
													e.stopPropagation();
													onDeleteProduct(product.id);
												}}
												className="fk-flex"
											>
												<SVGIcon
													icon="cross"
													size="16"
													color={'#ffffff'}
												/>
											</span>
										</ToolTip>
									)}
								</div>
							</div>
						))}
					</div>
					{isEditable && (
						<Button
							type="secondary"
							size="sm"
							className="fk-mt-16"
							onClick={() => setShowProductModal(true)}
						>
							{__('Add Product', 'sublium-subscriptions-for-woocommerce')}
						</Button>
					)}
				</>
			)}
			{showProductModal && (
				<ProductModal
					onRequestClose={() => setShowProductModal(false)}
					preselected={(ids || []).map((id) => parseInt(id))}
					excludeIds={!isEditable}
					onAdd={onAddProduct}
					isSaving={isSaving}
					planType={planType}
					title={modalTitle[planType]}
					description={__(
						'If your product is not listed here, please verify its product type.',
						'sublium-subscriptions-for-woocommerce'
					)}
				/>
			)}
		</>
	);
};

export default PaginatedProductGrid;
