/**
 * External dependencies
 */
import { isEmpty, get, map } from 'lodash';
import classNames from 'classnames';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useState, useEffect, useRef } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import {
	Accordion,
	Button,
	Notice,
	SVGIcon,
	Tag,
	ToolTip,
} from 'SUBLIUM/components';
import ProductModal from 'SUBLIUM/pages/components/product-modal';
import PlansMappingSellingPlansTable from '../../../../plans/my-plans/details/products/selling-plans-table';
import VariantSwitcher from '../../../../plans/my-plans/details/products/variant-switcher';
import { PRODUCT_PLACEHOLDER_IMAGE, PLAN_TYPES } from 'SUBLIUM/utils';
import { utilsSelectors } from 'SUBLIUM/store/features/utils';
import { TEXT_COLOR_2 } from 'SUBLIUM/components/utils/colors';
import { getLearMoreLink } from 'SUBLIUM/utils';
import FkCheckbox from 'SUBLIUM/components/checkbox';
import NoProductsNotice from 'SUBLIUM/pages/components/no-products-notice';

const modalTitle = {
	1: __('Select Physical Products', 'sublium-subscriptions-for-woocommerce'),
	2: __('Select Virtual Products', 'sublium-subscriptions-for-woocommerce'),
	3: __('Select Products', 'sublium-subscriptions-for-woocommerce'),
};

/**
 * Generate plan data structure from form values
 */
const generatePlanData = (formValues) => {
	const { type, billing_frequency, billing_interval, billing_length, title } =
		formValues;

	// Create a single plan based on form values
	const planId = 1;
	const planType = parseInt(type);

	const plan = {
		id: planId,
		plan_id: planId,
		plan_title:
			title ||
			__('Untitled Plan', 'sublium-subscriptions-for-woocommerce'),
		type: planType,
		status: 1,
		billing_frequency: parseInt(billing_frequency) || 1,
		billing_interval: parseInt(billing_interval) || 3,
		billing_length: parseInt(billing_length) || 1,
	};

	return {
		[planId]: plan,
	};
};

/**
 * Generate initial plan mapping for a product
 * @param {Object} planData - Plan data from form
 * @param {Object} productData - Product data (price, sale_price, etc.)
 * @returns {Array} Initial plan mappings with pre-filled prices based on plan type
 */
const generateInitialPlanMapping = (planData, productData = {}) => {
	const { regular_price = '', sale_price = '' } = productData;
	const { installment_count = 1 } = planData;

	return Object.keys(planData).map((planId) => {
		const plan = planData[planId];
		const planType = parseInt(plan.type);

		const mapping = {
			plan_id: parseInt(planId),
			status: 1,
			discount_type: 'percentage',
			discount_value: '',
		};

		// For Recurring plans (type 2), pre-fill regular and sale prices
		if (planType === PLAN_TYPES.RECURRING) {
			mapping.regular_price = regular_price;
			mapping.sale_price = sale_price;
			mapping.per_installment = '';
			mapping.downpayment = '';
		}
		// For Installment plans (type 3), pre-fill per_installment with product price
		else if (planType === PLAN_TYPES.INSTALLMENTS) {
			mapping.regular_price = '';
			mapping.sale_price = '';
			// Use sale price if available, otherwise regular price
			mapping.per_installment =
				sale_price / installment_count ||
				regular_price / installment_count;
			mapping.downpayment = '';
		}
		// For Subscribe & Save (type 1) and others, leave prices empty
		else {
			mapping.regular_price = '';
			mapping.sale_price = '';
			mapping.per_installment = '';
			mapping.downpayment = '';
		}

		return mapping;
	});
};

const OnboardingProductsAccordion = ({
	selectedProducts = [],
	onUpdate,
	planType,
	showEmptyError,
	formValues = {},
	planMappings = {}, // Object with productId as key and plan mappings as value
	onPlanMappingsUpdate,
	onValidationChange, // Callback to notify parent about validation status
}) => {
	const [showProductModal, setShowProductModal] = useState(false);
	const [products, setProducts] = useState([]);
	const [productSettings, setProductSettings] = useState({});
	const [validationErrors, setValidationErrors] = useState({});
	const { storeHasProducts } = utilsSelectors();
	const prevPlanTypeRef = useRef(formValues.type);

	// Generate plan data from form values
	const planData = generatePlanData(formValues);

	// Process products and create/update plan mappings
	const processProducts = (productsData, forcePlanUpdate = false) => {
		const newProductSettings = { ...productSettings };

		productsData.forEach((product) => {
			const shouldUpdatePlans =
				!newProductSettings[product.id] || forcePlanUpdate;

			if (shouldUpdatePlans) {
				// Initialize or regenerate plan mappings
				if (product.type === 'variable' && product.variants) {
					// Variable product - create mappings for each variant
					const variantMappings = {};
					product.variants.forEach((variant) => {
						variantMappings[variant.id] =
							generateInitialPlanMapping(planData, {
								regular_price: variant.regular_price || '',
								sale_price: variant.sale_price || '',
							});
					});
					newProductSettings[product.id] = {
						...newProductSettings[product.id],
						selling_plans: variantMappings,
						allow_one_time:
							newProductSettings[product.id]?.allow_one_time ??
							true,
					};
				} else {
					// Simple product
					newProductSettings[product.id] = {
						...newProductSettings[product.id],
						selling_plans: generateInitialPlanMapping(planData, {
							regular_price: product.regular_price || '',
							sale_price: product.sale_price || '',
						}),
						allow_one_time:
							newProductSettings[product.id]?.allow_one_time ??
							true,
					};
				}
			} else if (
				newProductSettings[product.id].allow_one_time === undefined
			) {
				// If product exists but doesn't have allow_one_time, add it
				newProductSettings[product.id].allow_one_time = true;
			}
		});

		setProducts(productsData);
		setProductSettings(newProductSettings);
	};

	// Regenerate plan mappings when plan type changes
	useEffect(() => {
		const currentPlanType = formValues.type;
		const prevPlanType = prevPlanTypeRef.current;

		// Only update if plan type actually changed and we have products
		if (currentPlanType !== prevPlanType && !isEmpty(products)) {
			// Force update all plan mappings with new default values based on plan type
			processProducts(products, true);
		}

		// Update ref for next comparison
		prevPlanTypeRef.current = currentPlanType;
	}, [formValues.type]);

	// Update plan mappings whenever productSettings changes
	// Format data according to API requirements
	useEffect(() => {
		if (!isEmpty(productSettings) && !isEmpty(products)) {
			const formattedProducts = products
				.map((product) => {
					const settings = productSettings[product.id];
					if (!settings) return null;

					const productData = {
						id: product.id,
						type: product.type,
						allow_one_time:
							settings.allow_one_time !== undefined
								? settings.allow_one_time
								: true,
					};

					if (product.type === 'variable') {
						// Variable product - format as plandata object
						const plandata = {};
						Object.keys(settings.selling_plans).forEach(
							(variantId) => {
								const variantPlans =
									settings.selling_plans[variantId];
								plandata[variantId] = variantPlans.map(
									(plan) => ({
										oid: product.id,
										vid: parseInt(variantId),
										status: plan.status !== false, // Convert to boolean
										...(plan.regular_price && {
											regular_price: parseFloat(
												plan.regular_price
											),
										}),
										...(plan.sale_price && {
											sale_price: parseFloat(
												plan.sale_price
											),
										}),
										...(plan.discount_type && {
											discount_type: plan.discount_type,
										}),
										...(plan.discount_value && {
											discount_value: parseFloat(
												plan.discount_value
											),
										}),
										...(plan.per_installment && {
											per_installment: parseFloat(
												plan.per_installment
											),
										}),
										...(plan.downpayment && {
											downpayment: parseFloat(
												plan.downpayment
											),
										}),
									})
								);
							}
						);
						productData.plandata = plandata;
					} else {
						// Simple product - format as plan_data array
						productData.plan_data = settings.selling_plans.map(
							(plan) => ({
								oid: product.id,
								vid: 0,
								status: plan.status !== false, // Convert to boolean
								...(plan.regular_price && {
									regular_price: parseFloat(
										plan.regular_price
									),
								}),
								...(plan.sale_price && {
									sale_price: parseFloat(plan.sale_price),
								}),
								...(plan.discount_type && {
									discount_type: plan.discount_type,
								}),
								...(plan.discount_value && {
									discount_value: parseFloat(
										plan.discount_value
									),
								}),
								...(plan.per_installment && {
									per_installment: parseFloat(
										plan.per_installment
									),
								}),
								...(plan.downpayment && {
									downpayment: parseFloat(plan.downpayment),
								}),
							})
						);
					}

					return productData;
				})
				.filter(Boolean);

			onPlanMappingsUpdate?.(formattedProducts);
		}
	}, [productSettings, products]);

	// Notify parent about validation errors
	useEffect(() => {
		if (onValidationChange) {
			const hasErrors = Object.values(validationErrors).some(
				(hasError) => hasError === true
			);
			onValidationChange(hasErrors);
		}
	}, [validationErrors]);

	const onAddProduct = async (productObjects) => {
		// ProductModal with returnobject={true} returns product objects directly
		if (productObjects && productObjects.length > 0) {
			// Merge new products with existing ones
			const existingProductIds = products.map((p) => p.id);
			const newProducts = productObjects.filter(
				(p) => !existingProductIds.includes(p.id)
			);
			const updatedProducts = [...products, ...newProducts];

			// Process all products (existing + new)
			processProducts(updatedProducts);

			// Extract IDs for the parent component
			const allProductIds = updatedProducts.map((p) => p.id);
			await onUpdate({ specific_products: allProductIds });
		}

		setShowProductModal(false);
	};

	const onDeleteProduct = (productId) => {
		const newProductIds = selectedProducts.filter(
			(id) => parseInt(id) !== parseInt(productId)
		);

		// Remove product from products array
		const updatedProducts = products.filter(
			(p) => parseInt(p.id) !== parseInt(productId)
		);
		setProducts(updatedProducts);

		// Remove product settings
		const newSettings = { ...productSettings };
		delete newSettings[productId];
		setProductSettings(newSettings);

		onUpdate({ specific_products: newProductIds });
	};

	const updateProductSettings = (itemId, key, value) => {
		setProductSettings((prev) => ({
			...prev,
			[itemId]: {
				...prev[itemId],
				[key]: value,
			},
		}));
	};

	const handleValidationChange = (itemId, hasErrors) => {
		setValidationErrors((prev) => ({
			...prev,
			[itemId]: hasErrors,
		}));
	};

	const renderNotice = () => {
		const planType = parseInt(formValues.type);
		if (!planType) {
			return null;
		}
		return <NoProductsNotice planType={planType} />;
	};

	const renderEmptyState = () => {
		return (
			<>
				{renderNotice()}
				<div className="fk-flex fk-column fk-text-center fk-mt-24 fk-mb-48">
					<SVGIcon icon="product" size="48" />
					<div className="fk-heading-2 fk-mt-8">
						{__(
							'No product',
							'sublium-subscriptions-for-woocommerce'
						)}
					</div>
					<div className="fk-text-2">
						{__(
							"Once you add products, they'll be linked to the selling plans.",
							'sublium-subscriptions-for-woocommerce'
						)}
					</div>
					<Button
						type="secondary"
						onClick={() => setShowProductModal(true)}
						className="fk-mt-24"
						disabled={!storeHasProducts(planType)}
					>
						{__(
							'Add Products',
							'sublium-subscriptions-for-woocommerce'
						)}
					</Button>
					{showEmptyError && (
						<div className="fk-input-error fk-mt-16">
							{__(
								'Please add at least one product to the plan',
								'sublium-subscriptions-for-woocommerce'
							)}
						</div>
					)}
					<Notice
						status="recommendation"
						className="fk-mt-16"
						isdismissable={false}
						text={
							<>
								{__(
									'Want to learn how to add products to selling plans?',
									'sublium-subscriptions-for-woocommerce'
								)}
								<a
									href={getLearMoreLink('products')}
									target="_blank"
									rel="noopener noreferrer"
									className="fk-bold fk-underline fk-text-normal"
								>
									{__(
										'Learn More',
										'sublium-subscriptions-for-woocommerce'
									)}
								</a>
							</>
						}
					/>
				</div>
			</>
		);
	};

	const renderHeader = () => {
		if (isEmpty(products)) {
			return (
				<div className="fk-text-3 fk-bold fk-mb-16 fk-mt-24">
					{__('Products', 'sublium-subscriptions-for-woocommerce')}
				</div>
			);
		}
		return (
			<div className="fk-flex fk-space-between fk-mb-16 fk-mt-24">
				<div className="fk-text-3 fk-bold">
					{__('Products', 'sublium-subscriptions-for-woocommerce') + ' (' + products.length + ')'}
				</div>
				<Button
					type="secondary"
					size="sm"
					onClick={() => setShowProductModal(true)}
				>
					{__('Add Product', 'sublium-subscriptions-for-woocommerce')}
				</Button>
			</div>
		);
	};

	const renderLabelActions = (item) => {
		const actions = [
			{
				key: 'edit',
				icon: 'edit',
				tooltip: __('Edit', 'sublium-subscriptions-for-woocommerce'),
				link:
					item.editlink ||
					`/wp-admin/post.php?post=${item.id}&action=edit`,
			},
			{
				key: 'preview',
				icon: 'view',
				tooltip: __('Preview', 'sublium-subscriptions-for-woocommerce'),
				link: item.viewlink || item.permalink || '',
			},
			{
				key: 'delete',
				icon: 'trash',
				tooltip: __('Delete', 'sublium-subscriptions-for-woocommerce'),
				onClick: () => onDeleteProduct(item.id),
			},
		];

		return (
			<div className="fk-flex fk-g16">
				{actions.map((action) =>
					action.link ? (
						<ToolTip
							toolTipText={action.tooltip}
							positionAlign="center"
							key={action.key}
						>
							<a
								href={action.link}
								target="_blank"
								rel="noopener noreferrer"
							>
								<SVGIcon
									icon={action.icon}
									size="20"
									color={TEXT_COLOR_2}
								/>
							</a>
						</ToolTip>
					) : (
						<Button
							type="no-style"
							key={action.key}
							onClick={() => action?.onClick?.(item)}
							tooltip={action.tooltip}
						>
							<SVGIcon
								icon={action.icon}
								size="20"
								color={TEXT_COLOR_2}
							/>
						</Button>
					)
				)}
			</div>
		);
	};

	const renderLabel = (item) => {
		const isVariable = item.type === 'variable';
		const variantCount = item.variants ? item.variants.length : 0;

		return (
			<div className="fk-flex fk-space-between fk-g24 fk-w-full">
				<div className="fk-flex fk-g16">
					<div className="fk-wizard-products__label-icon">
						<SVGIcon icon="angle-right" size="16" />
					</div>
					<div className="fk-flex fk-g8 fk-align-start">
						<img
							src={item.image || PRODUCT_PLACEHOLDER_IMAGE}
							className={classNames('fk-h-36 fk-w-36 fk-br-4', {
								'fk-border-1': item.image,
							})}
							alt={item.name}
						/>
						<div className="fk-flex fk-align-start fk-g12">
							<div className="fk-lh-18">
								{item.title || item.name}
								<div className="fk-text-light">
									{__(
										'Price: ',
										'sublium-subscriptions-for-woocommerce'
									)}
									<span
										dangerouslySetInnerHTML={{
											__html: item.price_html,
										}}
									/>
								</div>
							</div>
							{isVariable && variantCount > 0 && (
								<Tag
									content={
										variantCount +
										__(
											' Variants',
											'sublium-subscriptions-for-woocommerce'
										)
									}
								/>
							)}
						</div>
					</div>
				</div>
				{renderLabelActions(item)}
			</div>
		);
	};

	const renderFooter = (item) => {
		const settings = productSettings[item.id] || {};
		const allowOneTime =
			settings.allow_one_time !== undefined
				? settings.allow_one_time
				: true;

		return (
			<div className="fk-flex fk-space-between fk-border-top-1 fk-p-12-16">
				<FkCheckbox
					label={__(
						'Allow One Time Purchase',
						'sublium-subscriptions-for-woocommerce'
					)}
					checked={allowOneTime}
					onChange={(val) => {
						setProductSettings((prev) => ({
							...prev,
							[item.id]: {
								...prev[item.id],
								allow_one_time: val,
							},
						}));
					}}
				/>
			</div>
		);
	};

	const renderAccordionContent = (item) => {
		const isVariable = item.type === 'variable';
		const itemId = item.id;
		const settings = productSettings[itemId] || {};

		// Create productData structure for the table
		const productData = isVariable
			? item.variants.reduce((acc, variant) => {
					acc[variant.id] = {
						name: variant.name || variant.title,
						regular_price: variant.regular_price,
						sale_price: variant.sale_price,
						image: variant.image || item.image,
						price: variant.price,
					};
					return acc;
				}, {})
			: {
					id: item.id,
					name: item.name || item.title,
					regular_price: item.regular_price,
					sale_price: item.sale_price,
					image: item.image,
					price: item.price,
				};

		return (
			<div>
				{isVariable ? (
					<VariantSwitcher
						key={planType}
						variants={settings.selling_plans || {}}
						planData={planData}
						productData={productData}
						productId={itemId}
						updateSettings={updateProductSettings}
						planType={formValues.type}
						onValidationChange={handleValidationChange}
						hideExcludePlan={true}
					/>
				) : (
					<PlansMappingSellingPlansTable
						key={planType}
						plans={settings.selling_plans || []}
						planData={planData}
						productData={productData}
						itemId={itemId}
						updateSettings={updateProductSettings}
						planType={formValues.type}
						onValidationChange={handleValidationChange}
						hideExcludePlan={true}
					/>
				)}
				{renderFooter(item)}
			</div>
		);
	};

	const renderProductsList = () => {
		return (
			<Accordion
				items={map(products, (item) => ({
					display: renderAccordionContent(item),
					label: renderLabel(item),
					key: item.id,
				}))}
				className="fk-wizard-products__accordion fk-mt-16"
			/>
		);
	};

	return (
		<div className="fk-onboarding-products fk-wizard-products">
			{renderHeader()}
			{isEmpty(products) ? renderEmptyState() : renderProductsList()}
			{showProductModal && (
				<ProductModal
					onRequestClose={() => setShowProductModal(false)}
					onAdd={onAddProduct}
					isSaving={false}
					planType={planType}
					title={modalTitle[planType] || modalTitle[3]}
					description={__(
						'If your product is not listed here, please verify its product type.',
						'sublium-subscriptions-for-woocommerce'
					)}
					excludeIds={selectedProducts}
					returnobject={true}
					allowVariants={true}
					className="fk-onboarding__add-products-modal"
				/>
			)}
		</div>
	);
};

export default OnboardingProductsAccordion;
