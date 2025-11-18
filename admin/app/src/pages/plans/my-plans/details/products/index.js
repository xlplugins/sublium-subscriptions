/**
 * External dependencies
 */
import { map, isEmpty, get } from 'lodash';
import { useParams } from 'react-router-dom';
import classNames from 'classnames';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useEffect, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import {
	Accordion,
	Button,
	Notice,
	Pagination,
	SVGIcon,
	Tag,
	ToolTip,
	useSnackbar,
} from 'SUBLIUM/components';
import PlansMappingSellingPlansTable from './selling-plans-table';
import { TEXT_COLOR_2 } from 'SUBLIUM/components/utils/colors';
import VariantSwitcher from './variant-switcher';
import AddProducts from './add-products';
import { apiService } from 'SUBLIUM/api/apiServices';
import { PlansSelectors, PlansDispatchers } from 'SUBLIUM/store/features/plans';
import {
	getLearMoreLink,
	getPostLink,
	PLAN_TYPES,
	PRODUCT_PLACEHOLDER_IMAGE,
} from 'SUBLIUM/utils';
import { ConfirmationDispatchers } from 'SUBLIUM/store/features/confirmation';
import PlanProductsPlaceholder from './placeholder';
import OneTimePurchaseToggle from './one-time-purchase-toggle';
import { decodeEntities } from 'SUBLIUM/components/utils';

const PlanProducts = ({ id, planType }) => {
	const { pgDetailsProducts } = PlansSelectors();
	const { fetchPgDetailsProducts, setPgDetailsProducts } = PlansDispatchers();

	const { data, loading: isLoading } = pgDetailsProducts;
	const {
		products: planProducts = [],
		product_data: productData,
		plan_data: planData,
		oids: selectedProducts = [],
		total,
	} = data || {};

	const [savingItems, setSavingItems] = useState({});
	const [productSettings, setProductSettings] = useState({});
	const [validationErrors, setValidationErrors] = useState({});
	const [currentPage, setCurrentPage] = useState(1);
	const [limit, setLimit] = useState(25);

	const { showSnackbar } = useSnackbar();

	const { setConfirmationData } = ConfirmationDispatchers();

	const fetchData = (params = {}) => {
		fetchPgDetailsProducts(id, params);
	};

	const handleSave = async (itemId) => {
		// Check for validation errors before saving
		if (validationErrors[itemId]) {
			showSnackbar(
				__(
					'Please fix validation errors before saving',
					'sublium-subscriptions-for-woocommerce'
				),
				'error'
			);
			return;
		}

		setSavingItems((prev) => ({ ...prev, [itemId]: true }));
		try {
			const settings = productSettings[itemId] || {};
			const endpoint = `/v1/plans-group/${id}/products/${itemId}`;

			const payload = {
				selling_plans: settings.selling_plans || [],
			};

			await apiService(endpoint, 'POST', payload);

			showSnackbar(
				__(
					'Settings saved successfully',
					'sublium-subscriptions-for-woocommerce'
				)
			);
		} catch (error) {
			console.log('Error saving product plan mapping:', error);
			showSnackbar(
				error.message ||
					__(
						'Failed to save settings',
						'sublium-subscriptions-for-woocommerce'
					),
				'error'
			);
		} finally {
			setSavingItems((prev) => ({ ...prev, [itemId]: false }));
		}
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

	const actions = [
		{
			key: 'edit',
			icon: 'edit',
			tooltip: __('Edit', 'sublium-subscriptions-for-woocommerce'),
			link: (item) =>
				decodeEntities(get(productData, `${item.id}.editlink`)),
		},
		{
			key: 'preview',
			icon: 'view',
			tooltip: __('Preview', 'sublium-subscriptions-for-woocommerce'),
			link: (item) =>
				decodeEntities(get(productData, `${item.id}.viewlink`)),
		},
		{
			key: 'delete',
			icon: 'trash',
			tooltip: __('Delete', 'sublium-subscriptions-for-woocommerce'),
			onClick: (item) => {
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
					key: 'delete_product',
					data: {
						product_id: item.id,
					},
					callback: () => {
						fetchData();
					},
				});
			},
		},
	];

	const renderLabelActions = (item) => {
		return (
			<div className="fk-flex fk-g16">
				{actions.map((action) =>
					action.link ? (
						<ToolTip
							toolTipText={action.tooltip}
							positionAlign="center"
							key={action.key}
						>
							<a href={action.link(item)} target="_blank">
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
		const { type, plandata } = item;
		const isVariable = type === 'variable';
		const variantCount = plandata ? Object.keys(plandata).length : 0;
		const data = productData[item.id];

		return (
			<div className="fk-flex fk-space-between fk-g24 fk-w-full">
				<div className="fk-flex fk-g16">
					<div className="fk-plan-details-products__label-icon">
						<SVGIcon icon="angle-right" size="16" />
					</div>
					<div className="fk-flex fk-g8 fk-align-start">
						<img
							src={data.image || PRODUCT_PLACEHOLDER_IMAGE}
							className={classNames('fk-h-36 fk-w-36 fk-br-4', {
								'fk-border-1': data.image,
							})}
							alt={data.name}
						/>
						<div className="fk-flex fk-align-start fk-g12">
							<div className="fk-lh-18">
								{data.name}
								<div className="fk-text-light">
									{__('Price: ')}
									<span
										dangerouslySetInnerHTML={{
											__html: data.price,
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
		const hasValidationErrors = validationErrors[item.id];
		const isSaving = savingItems[item.id];

		return (
			<div className="fk-flex fk-space-between fk-border-top-1 fk-p-12-16">
				<div className="fk-flex fk-column fk-g8">
					<OneTimePurchaseToggle
						item={item}
						checked={
							get(productData, `${item.id}.allow_one_time`) ||
							false
						}
						onSuccess={(val) => {
							setPgDetailsProducts({
								product_data: {
									...productData,
									[item.id]: {
										...productData[item.id],
										allow_one_time: val,
									},
								},
							});
						}}
					/>
					{hasValidationErrors && (
						<span className="fk-text-error fk-text-xs">
							{__(
								'Please fix validation errors before saving',
								'sublium-subscriptions-for-woocommerce'
							)}
						</span>
					)}
				</div>
				<Button
					type="primary"
					onClick={() => handleSave(item.id)}
					disabled={isSaving || hasValidationErrors}
					isLoading={isSaving}
				>
					{__('Save', 'sublium-subscriptions-for-woocommerce')}
				</Button>
			</div>
		);
	};

	const onPageChange = (page) => {
		setCurrentPage(page);
	};

	const onQueryChange = (action) => {
		if (action !== 'per_page') {
			return () => {};
		}

		return onPerPageChange;
	};
	const onPerPageChange = (perPage) => {
		if (perPage !== limit) {
			setLimit(perPage);
			setCurrentPage(1);
		}
	};

	const handleAddProducts = async (products) => {
		try {
			await apiService(`/v1/plans-group/${id}/products`, 'POST', {
				products,
			});
			fetchData();
		} catch (error) {
			showSnackbar(error.message);
		}
	};

	const renderHeader = () => {
		if (!total || parseInt(total) < 1) {
			return null;
		}
		return (
			<div className="fk-flex fk-space-between">
				{__('Products', 'sublium-subscriptions-for-woocommerce') + ' (' + total + ')'}
				<AddProducts
					onUpdate={handleAddProducts}
					selectedProducts={selectedProducts}
					planType={planType}
					size="sm"
				/>
			</div>
		);
	};

	const renderEmptyState = () => {
		return (
			<div className="fk-flex fk-column fk-text-center fk-mt-72 fk-mb-48">
				<SVGIcon icon="product" size="48" />
				<div className="fk-heading-2 fk-mt-8">
					{__('No product', 'sublium-subscriptions-for-woocommerce')}
				</div>
				<div className="fk-text-2">
					{__(
						'Once you add products, they’ll be linked to the selling plans.',
						'sublium-subscriptions-for-woocommerce'
					)}
				</div>
				<AddProducts
					onUpdate={handleAddProducts}
					className="fk-mt-24"
					planType={planType}
				/>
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
		);
	};

	const renderItems = () => {
		if (isEmpty(planProducts)) {
			return renderEmptyState();
		}

		// Implement pagination on the client side
		const startIndex = (currentPage - 1) * limit;
		const endIndex = startIndex + limit;
		const paginatedItems = planProducts.slice(startIndex, endIndex);

		return (
			<>
				<Accordion
					items={map(paginatedItems, (item) => {
						const isVariable = item.type === 'variable';
						const itemId = item.id;

						return {
							display: (
								<>
									{isVariable ? (
										<VariantSwitcher
											variants={item.plandata}
											planData={planData}
											productData={productData}
											productId={itemId}
											updateSettings={
												updateProductSettings
											}
											planType={planType}
											onValidationChange={
												handleValidationChange
											}
										/>
									) : (
										<PlansMappingSellingPlansTable
											plans={item.plandata || []}
											planData={planData}
											productData={productData[itemId]}
											itemId={itemId}
											updateSettings={
												updateProductSettings
											}
											planType={planType}
											onValidationChange={
												handleValidationChange
											}
										/>
									)}
									{renderFooter(item)}
								</>
							),
							label: renderLabel(item),
							key: itemId,
						};
					})}
					className="fk-plan-details-products__accordion fk-mt-16"
				/>
				{planProducts.length > 0 && (
					<Pagination
						page={parseInt(currentPage, 10) || 1}
						perPage={limit}
						total={total}
						onPageChange={onPageChange}
						onPerPageChange={onQueryChange('per_page')}
					/>
				)}
			</>
		);
	};

	return (
		<div className="fk-plan-details-products">
			{isLoading ? (
				<PlanProductsPlaceholder />
			) : (
				<>
					{renderHeader()}
					{renderItems()}
				</>
			)}
		</div>
	);
};

export default PlanProducts;
