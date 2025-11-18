/**
 * External dependencies
 */
import classNames from 'classnames';
import { useParams, Switch, Route } from 'react-router-dom';
import { get, has, isEmpty, omit } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import {
	ActionMenu,
	Button,
	EditableTitle,
	Notice,
	Placeholder,
	SVGIcon,
	TabSection,
	Tag,
	useSnackbar,
} from 'SUBLIUM/components';
import { updateQueryString } from 'SUBLIUM/packages/navigation';
import PlanDetailPlans from './plans';
import {
	ConfirmationDispatchers,
	ConfirmationSelectors,
} from 'SUBLIUM/store/features/confirmation';
import { PlansDispatchers, PlansSelectors } from 'SUBLIUM/store/features/plans';
import { apiService } from 'SUBLIUM/api/apiServices';
import FkConfirmationModal from 'SUBLIUM/pages/components/confirmation-modal';
import { getUpdateMessage, showSwitchProductTypeConfirmation } from '../utils';
import { useProductStatus } from 'SUBLIUM/hooks';
import useActions from '../actions';
import PlanProducts from './products';
import PlanProductsPlaceholder from './products/placeholder';
import PlansPlaceholder from './plans/placeholder';
import ProductTypeSwitcher from './products/product-type-switcher';
import { PLAN_TYPES } from 'SUBLIUM/utils';
import PlanCategories from './categories';
import NoProductsNotice from 'SUBLIUM/pages/components/no-products-notice';

const PlanDetails = ({ className }) => {
	const { id, tab = 'selling-plans'} = useParams();
	const [isSaving, setSaving] = useState(false);
	const { setConfirmationData } = ConfirmationDispatchers();
	const { confirmationData } = ConfirmationSelectors();
	const {
		fetchPlanGroupDetails,
		resetPgDetails,
		resetPgDetailsProducts,
		setPgDetails,
		fetchPgDetailsProducts,
		fetchPgDetailsCategories,
	} = PlansDispatchers();
	const {
		pgDetails,
		pgDetailsLoading: isLoading = true,
		pgDetailsError: error,
		storeHasProducts,
		pgDetailsProducts,
		pgDetailsCategories,
		isFirstLoadingProducts,
		isFirstLoadingCategories,
	} = PlansSelectors();
	const { showSnackbar } = useSnackbar();

	const { onClick, onConfirm } = useActions({
		id,
		page: 'details',
		planDetails: pgDetails,
		storeHasProducts,
	});

	const {
		title,
		plans = [],
		products,
		schema,
		type,
		type_label,
		product_type,
		default_value,
	} = pgDetails;

	const { isLoading: isProductStatusLoading } = useProductStatus(
		parseInt(type)
	);

	useEffect(() => {
		fetchPlanGroupDetails(id);
		return () => {
			resetPgDetails();
		};
	}, []);
	
	useEffect(() => {
		if (tab === 'products' && parseInt(product_type) === 1) {
			if (isFirstLoadingProducts || !pgDetailsProducts.data || isSaving) {
				fetchPgDetailsProducts(id);
			}
		} else if (tab === 'products' && parseInt(product_type) !== 1) {
			if (isFirstLoadingCategories || !pgDetailsCategories.data || isSaving) {
				fetchPgDetailsCategories(id);
			}
		}
	}, [tab, product_type]);

	const updateTitle = (title) => onUpdate({ title });

	const onSave = async (newVals) => {
		try {
			const payload = {
				title,
				plans,
				product_type,
				...newVals,
			};
			const newData = omit(payload, ['plans']);
			if (!has(payload, 'product_type')) {
				setPgDetails(newData);
			}
			setSaving(true);
			const data = await apiService(
				`/v1/plans-group/${id}`,
				'POST',
				payload
			);
			setPgDetails({
				...payload,
				...(has(payload, 'product_type') && newData),
				plans: data.plans,
			});
			resetPgDetailsProducts();
			setSaving(false);
			showSnackbar(getUpdateMessage(newVals, pgDetails));
		} catch (e) {
			showSnackbar(e.message);
			setSaving(false);
		}
	};

	const renderHeader = () => (
		<div className="fk-page-header-wrapper">
			<div className="fk-flex fk-space-between fk-w-full">
				<div className="fk-flex fk-g16">
					<Button
						type="no-style"
						className="fk-w-16"
						onClick={() => updateQueryString({}, '/plans')}
					>
						<SVGIcon icon="arrow-left" size="24" />
					</Button>
					{isLoading && isEmpty(title) ? (
						<Placeholder h={36} w={250} />
					) : (
						<>
							<EditableTitle
								title={title}
								updateTitle={updateTitle}
								className="fk-heading-2"
								resize={false}
							/>
							{type_label && <Tag content={type_label} />}
						</>
					)}
				</div>
				<div className="fk-flex fk-g16">
					<ActionMenu
						items={[
							{
								label: __(
									'Delete',
									'sublium-subscriptions-for-woocommerce'
								),
								className: 'is-delete',
								onClick: () => onClick('delete', { id }),
							},
						]}
					/>
				</div>
			</div>
		</div>
	);

	const handleDeleteProduct = async () => {
		const productId = confirmationData?.data?.product_id;

		setConfirmationData({
			...confirmationData,
			isLoading: true,
		});

		try {
			await apiService(
				`/v1/plans-group/${id}/products/${productId}/delete`,
				'DELETE'
			);

			showSnackbar(
				__('Product removed', 'sublium-subscriptions-for-woocommerce')
			);

			// Call the callback to refresh products list
			confirmationData?.callback?.();
		} catch (error) {
			console.log('Error deleting product:', error);
			showSnackbar(
				error.message ||
					__(
						'Failed to remove product',
						'sublium-subscriptions-for-woocommerce'
					),
				'error'
			);
		} finally {
			setConfirmationData({});
		}
	};

	const handleConfimration = async () => {
		switch (confirmationData.key) {
			case 'delete_plan_validation':
				setConfirmationData({});
				return;
			case 'delete_selling_plan':
				setConfirmationData({
					...confirmationData,
					isLoading: true,
				});
				await onSave(confirmationData.data);
				confirmationData.callback?.();
				setConfirmationData({});
				return;
			case 'delete_product':
				handleDeleteProduct();
				return;
			case 'switch_product_type':
				setConfirmationData({
					...confirmationData,
					isLoading: true,
				});
				await onSave({ product_type: confirmationData.productType });
				setConfirmationData({});
				return;
			case 'update_selling_plan_status':
				setConfirmationData({
					...confirmationData,
					isLoading: true,
				});
				const statusId = get(confirmationData, 'ID.0');
				const newStatus = get(confirmationData, 'statusData.status');
				await updateSellingPlanStatus({
					id: statusId,
					status: newStatus,
				});
				setConfirmationData({});
				return;
			default:
				// Delegate to centralized action handler
				onConfirm();
				break;
		}
	};

	const updateSellingPlanStatus = async (dataToUpdate) => {
		try {
			setSaving(true);
			await apiService(`/v1/plans/${dataToUpdate.id}/status`, 'POST', {
				status: dataToUpdate.status,
			});
			const newData = {
				plans: plans.map((plan) =>
					plan.id === dataToUpdate.id
						? { ...plan, status: dataToUpdate.status }
						: plan
				),
			};
			setPgDetails(newData);
			resetPgDetailsProducts();
			showSnackbar(getUpdateMessage(newData, pgDetails));
			setSaving(false);
		} catch (error) {
			showSnackbar(
				error.message ||
					__(
						'Failed to update plan status',
						'sublium-subscriptions-for-woocommerce'
					)
			);
			setSaving(false);
		}
	};

	const onUpdate = async (newVals) => {
		if (
			has(newVals, 'product_type') &&
			parseInt(newVals.product_type) !== parseInt(product_type)
		) {
			showSwitchProductTypeConfirmation(
				newVals.product_type,
				setConfirmationData
			);
			return;
		}
		if (has(newVals, 'status')) {
			await updateSellingPlanStatus(newVals.status);
			return;
		}
		await onSave(newVals);
	};

	// const renderNotices = () => {
	// 	return (
	// 		<>
	// 			{parseInt(product_type) === 1 && (
	// 				<Notice
	// 					status="error"
	// 					text={
	// 						<span>
	// 							<strong>
	// 								{__(
	// 									'Error: ',
	// 									'sublium-subscriptions-for-woocommerce'
	// 								)}
	// 							</strong>
	// 							{__(
	// 								'This plan won’t appear on any product because no products are assigned to it.',
	// 								'sublium-subscriptions-for-woocommerce'
	// 							)}
	// 						</span>
	// 					}
	// 					className="fk-mb-16"
	// 					isdismissable={false}
	// 				/>
	// 			)}
	// 		</>
	// 	);
	// };



	const renderNotice = () => {
		if (!parseInt(type) || isLoading) {
			return null;
		}
		return <NoProductsNotice className="fk-mb-16" planType={parseInt(type)} />;
	};

	const renderContent = () => {
		return (
			<div className="fk-flex fk-plan-details-body fk-center fk-align-start fk-g24">
				<div className="fk-flex-1">
					<Switch>
						<Route
							path="/plans/:id/products"
							render={() => (
								<>
									{parseInt(type) ===
										PLAN_TYPES.SUBSCRIBE_AND_SAVE && (
										<ProductTypeSwitcher
											className="fk-mb-16"
											onUpdate={onUpdate}
											productType={product_type}
										/>
									)}
									{renderNotice()}
									{parseInt(product_type) === 1 ? (
										<PlanProducts planType={type} id={id} />
									) : (
										<PlanCategories id={id} />
									)}
								</>
							)}
							exact
						/>
						<Route
							path={['/plans/:id', '/plans/:id/selling-plans']}
							render={() => (
								<PlanDetailPlans
									plans={plans}
									isLoading={isLoading}
									schema={schema}
									onUpdate={onUpdate}
									defaultValue={default_value}
									type={type}
									isSaving={isSaving}
								/>
							)}
							exact
						/>
					</Switch>
				</div>
			</div>
		);
	};

	const renderPlaceholder = () => {
		return (
			<>
				<div className="fk-flex fk-space-between">
					<Placeholder h={36} w={200} />{' '}
					<Placeholder h={36} w={200} />
				</div>
				<div className="fk-border-bottom-1 fk-flex fk-g24 fk-pb-4 fk-pt-12 fk-w-full fk-mt-16">
					<Placeholder h={16} w={80} />
					<Placeholder h={16} w={80} />
				</div>
				{tab === 'products' ? (
					<PlanProductsPlaceholder className="fk-mt-16" />
				) : (
					<PlansPlaceholder />
				)}
			</>
		);
	};

	const renderTabs = () => {
		return (
			<TabSection
				activeClass="active-tab"
				navigate={true}
				tabs={[
					{
						name: __(
							'Selling Plans',
							'sublium-subscriptions-for-woocommerce'
						),
						key: 'selling-plans',
						path: `/plans/${id}/selling-plans`,
						href: `/plans/${id}/selling-plans`,
					},
					{
						name: __(
							'Products',
							'sublium-subscriptions-for-woocommerce'
						),
						key: 'products',
						path: `/plans/${id}/products`,
						href: `/plans/${id}/products`,
					},
				]}
				activeTab={tab}
				content={renderContent()}
			/>
		);
	};

	return (
		<div className={classNames('fk-plan-details-page', className)}>
			{isLoading ? (
				renderPlaceholder()
			) : (
				<>
					{renderHeader()}
					{/* {renderNotices()} */}
					{error ? (
						<Notice
							status="error"
							text={error}
							className="fk-mt-16"
							isdismissable={false}
						/>
					) : (
						renderTabs()
					)}
				</>
			)}
			<FkConfirmationModal onConfirm={handleConfimration} />
		</div>
	);
};

export default PlanDetails;
