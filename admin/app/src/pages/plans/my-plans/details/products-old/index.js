/**
 * Wordpress dependencies
 */
import { __, sprintf } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { Placeholder, RadioControl } from 'SUBLIUM/components';
import PaginatedProductGrid from './productGrid';
import { ConfirmationDispatchers } from 'SUBLIUM/store/features/confirmation';
import NoProductsNotice from 'SUBLIUM/pages/components/no-products-notice';

const productLabels = {
	1: __('Physical Products', 'sublium-subscriptions-for-woocommerce'),
	2: __('Virtual Products', 'sublium-subscriptions-for-woocommerce'),
	3: __('Products', 'sublium-subscriptions-for-woocommerce'),
};

const emptyLabels = {
	1: __(' physical', 'sublium-subscriptions-for-woocommerce'),
	2: __(' virtual', 'sublium-subscriptions-for-woocommerce'),
	3: '',
};

const PlanProducts = ({
	specificProducts = [],
	isLoading,
	onUpdate,
	productType,
	excludeProducts,
	isSaving,
	onDelete,
	planType,
	showEmptyError,
}) => {
	const { setConfirmationData } = ConfirmationDispatchers();
	const renderNotice = () => {
		if (!parseInt(planType)) {
			return null;
		}
		return <NoProductsNotice planType={parseInt(planType)} />;
	};
	return (
		<>
			<div className="fk-plan-products-headline fk-text-3 fk-bold fk-border-bottom-1 fk-pb-8 fk-mt-32">
				{isLoading ? (
					<Placeholder h={16} w={200} />
				) : (
					productLabels[planType] || productLabels[3]
				)}
			</div>
			<div className="fk-plan-products-radio-container fk-mt-16">
				{isLoading ? (
					<div className="fk-flex fk-space-between fk-mt-16">
						<Placeholder h={16} w={100} />
						<Placeholder h={28} w={68} br={8} />
					</div>
				) : (
					<RadioControl
						options={[
							{
								key: '1',
								label: __('Specific Products', 'sublium-subscriptions-for-woocommerce'),
							},
							{
								key: '2',
								label: __('All Products', 'sublium-subscriptions-for-woocommerce'),
							},
						]}
						inline
						className="fk-plan-products-radio"
						value={productType}
						onChange={(val) => {
							onUpdate({
								product_type: val,
							});
						}}
					/>
				)}
			</div>
			{!isLoading && renderNotice()}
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
			) : (
				<>
					{productType === '2' ? (
						<>
							<PaginatedProductGrid
								label={(count) =>
									count === 1
										? __(' Product is Available', 'sublium-subscriptions-for-woocommerce')
										: __(
												' Products are Available',
												'sublium-subscriptions-for-woocommerce'
											)
								}
								isEditable={false}
								exclude_ids={excludeProducts}
								isSaving={isSaving}
								planType={planType}
								key={productType + 'all'}
								showEmptyError={showEmptyError}
							/>
							<div className="fk-text-3 fk-bold fk-border-bottom-1 fk-pb-8 fk-mt-32">
								{__('Exclude Products', 'sublium-subscriptions-for-woocommerce')}
							</div>
							<PaginatedProductGrid
								label={(count) =>
									count === 1
										? __(' Product is Excluded', 'sublium-subscriptions-for-woocommerce')
										: __(
												' Products are Excluded',
												'sublium-subscriptions-for-woocommerce'
											)
								}
								ids={excludeProducts}
								isEditable={true}
								onDelete={(newProducts) => {
									if (onDelete) {
										onDelete({
											exclude_products: newProducts,
										});
										return;
									}
									setConfirmationData({
										ID: [1],
										title: {
											name: __(
												'Remove Product',
												'sublium-subscriptions-for-woocommerce'
											),
										},
										description: __(
											'You are about to remove this product. This action cannot be undone. Cancel to stop, Delete to proceed.',
											'sublium-subscriptions-for-woocommerce'
										),
										confirmBtn: __('Delete', 'sublium-subscriptions-for-woocommerce'),
										key: 'delete_product',
										data: { exclude_products: newProducts },
									});
								}}
								onUpdate={(newProducts) =>
									onUpdate({ exclude_products: newProducts })
								}
								emptyLabel={sprintf(
									// translators: %s is the type of product
									__(
										'Choose the%s products you want to exclude in this plan.',
										'sublium-subscriptions-for-woocommerce'
									),
									emptyLabels[planType] || emptyLabels[3]
								)}
								isSaving={isSaving}
								planType={planType}
								key={productType + 'exclude'}
							/>
						</>
					) : (
						<PaginatedProductGrid
							label={(count) =>
								count === 1
									? __(' Product is Available', 'sublium-subscriptions-for-woocommerce')
									: __(' Products are Available', 'sublium-subscriptions-for-woocommerce')
							}
							ids={specificProducts}
							isEditable={true}
							onDelete={(newProducts) => {
								if (onDelete) {
									onDelete({
										specific_products: newProducts,
									});
									return;
								}
								setConfirmationData({
									ID: [1],
									title: {
										name: __('Remove Product', 'sublium-subscriptions-for-woocommerce'),
									},
									description: __(
										'You’re about to remove this product from the plan. It will no longer be available for subscription under this plan.',
										'sublium-subscriptions-for-woocommerce'
									),
									confirmBtn: __('Delete', 'sublium-subscriptions-for-woocommerce'),
									key: 'delete_product',
									data: { specific_products: newProducts },
								});
							}}
							onUpdate={(newProducts) =>
								onUpdate({ specific_products: newProducts })
							}
							emptyLabel={sprintf(
								// translators: %s is the type of product
								__(
									'Select the%s products you want to add to this plan.',
									'sublium-subscriptions-for-woocommerce'
								),
								emptyLabels[planType] || emptyLabels[3]
							)}
							isSaving={isSaving}
							planType={planType}
							key={productType + 'specific'}
							showEmptyError={showEmptyError}
						/>
					)}
				</>
			)}
		</>
	);
};

export default PlanProducts;
