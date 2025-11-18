/**
 * External dependencies
 */
import { get, isEmpty, isEqual } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { FkCheckList, Form, useSnackbar } from 'SUBLIUM/components';
import OnboardingProductsAccordion from './products';
import ProductTypeSwitcher from '../../../plans/my-plans/details/products/product-type-switcher';
import OnboardingCategories from './categories';
import { getFormFields, productTypes, validationRules } from '../utils';
import {
	WizardDispatchers,
	WizardSelectors,
} from 'SUBLIUM/store/features/wizard';
import WizardHeadline from '../../components/headline';
import { useProductStatus } from 'SUBLIUM/hooks';
import { apiService } from 'SUBLIUM/api/apiServices';
import { generatePlanName } from 'SUBLIUM/pages/plans/my-plans/utils';
import WizardPrimaryButton from '../../components/primary-button';
import { utilsSelectors } from 'SUBLIUM/store/features/utils';
import { PLAN_TYPES } from 'SUBLIUM/utils';

const CreateSubscription = ({ formRef, isLoading, setLoading }) => {
	const { showSnackbar } = useSnackbar();
	const { getState } = WizardSelectors();
	const { setState, nextStep } = WizardDispatchers();
	const [productSelling, setProductSelling] = useState('');
	const [isProcessing, setIsProcessing] = useState(false);
	const [shouldProceed, setShouldProceed] = useState(false);
	const [error, setError] = useState(null);
	const { isLoading: isProductStatusLoading } = useProductStatus();
	const { storeHasProducts } = utilsSelectors();
	const [pgDetails, setPgDetails] = useState({});
	const [planMappings, setPlanMappings] = useState([]); // Store formatted products array
	const [taxonomyData, setTaxonomyData] = useState({}); // Store taxonomy data
	const [hasProductValidationErrors, setHasProductValidationErrors] =
		useState(false); // Track validation errors in product mappings
	const { specific_products = [], product_type = 1 } = pgDetails;

	const values = getState('subscription');
	const setValues = (value) => setState('subscription', value);

	const prevValues = useRef(values);
	const prevProductType = useRef(product_type);
	const valueRef = useRef(values);

	// Effect to handle product status completion
	useEffect(() => {
		if (shouldProceed && !isProductStatusLoading) {
			setShouldProceed(false);
			setIsProcessing(false);
			setValues({
				...values,
				product_selling: productSelling,
				type:
					productSelling === 'physical'
						? '1'
						: productSelling === 'virtual'
							? '2'
							: '',
			});
		}
	}, [shouldProceed, isProductStatusLoading]);

	// Effect to handle product_type switching
	useEffect(() => {
		const currentProductType = parseInt(product_type);
		const previousProductType = parseInt(prevProductType.current);

		if (
			currentProductType !== previousProductType &&
			previousProductType !== undefined
		) {
			// Clear data when switching between product types
			if (currentProductType === 1) {
				// Switching to specific products - clear taxonomy data
				setPgDetails({
					...pgDetails,
					product_type: currentProductType,
				});
				setTaxonomyData({});
			} else if (currentProductType === 2) {
				// Switching to taxonomies - clear specific products data
				setPgDetails({
					...pgDetails,
					product_type: currentProductType,
					specific_products: [],
				});
				// Clear plan mappings when switching away from specific products
				setPlanMappings([]);
			}
		}

		prevProductType.current = product_type;
	}, [product_type]);

	// Auto-generate plan name based on billing configuration
	useEffect(() => {
		if (!isEmpty(values) && values.product_selling) {
			const updatedValues = { ...values };

			// Auto-update title if it's empty or matches the previously generated name
			// Check against previous values to detect if user manually edited the title
			if (
				isEmpty(values.title) ||
				values.title ===
					generatePlanName(
						!isEmpty(valueRef.current) ? valueRef.current : values,
						!isEmpty(valueRef.current)
							? valueRef.current.type
							: values.type
					)
			) {
				updatedValues.title = generatePlanName(values, values.type);
			}

			if (!isEqual(values, updatedValues)) {
				setValues(updatedValues);
			}
			valueRef.current = updatedValues;
		}
	}, [
		values.billing_frequency,
		values.billing_interval,
		values.billing_length,
		values.type,
	]);

	const handleChangeValues = (value) => {
		// Don't reset products - keep them when plan type changes
		// This allows users to switch plan types without losing their product selections
		setValues(value);
		prevValues.current = value;
	};

	const handleProductValidationChange = (hasErrors) => {
		setHasProductValidationErrors(hasErrors);
	};

	const formFields = getFormFields();

	const createPlan = async () => {
		setLoading(true);
		if (handleError()) {
			setLoading(false);
			return;
		}
		setError(null);

		try {
			if (values.type == '3') {
				delete values.billing_frequency;
			} else {
				delete values.billing_length;
			}

			// Prepare data based on product_type
			let postData = {
				is_wizard: true,
				title: values.title,
				type: parseInt(values.type),
				product_type: parseInt(product_type),
				billing_frequency:
					parseInt(values.billing_frequency) || undefined,
				billing_interval:
					parseInt(values.billing_interval) || undefined,
				billing_length: parseInt(values.billing_length) || undefined,
				plan_title: generatePlanName(values, pgDetails.type),
			};

			if (parseInt(product_type) === 1) {
				// Specific products with formatted plan data
				postData.products = planMappings;
			} else {
				// Taxonomies - send as data object
				postData.data = taxonomyData;
			}

			const data = await apiService(
				'/v1/plans-group/setup-wizard',
				'POST',
				postData
			);
			setLoading(false);
			if (!isEmpty(data) && data.hasOwnProperty('id') && data.id > 0) {
				nextStep();
			} else {
				setLoading(false);
				showSnackbar(
					__(
						'Something went wrong',
						'sublium-subscriptions-for-woocommerce'
					)
				);
			}
		} catch (e) {
			setLoading(false);
			showSnackbar(
				__(
					'Something went wrong',
					'sublium-subscriptions-for-woocommerce'
				) + (e.message ? ': ' + e.message : '')
			);
			console.log(e);
		}
	};

	const handleError = () => {
		const reasons = [];

		if (!values.title) {
			reasons.push(
				__('Add Plan Name', 'sublium-subscriptions-for-woocommerce')
			);
		}
		if (!values.type) {
			reasons.push(
				__(
					'Select a plan type',
					'sublium-subscriptions-for-woocommerce'
				)
			);
		}

		// Validate based on product_type
		if (parseInt(product_type) === 1) {
			// Specific products validation
			if (
				specific_products.length === 0 ||
				!storeHasProducts(values.type)
			) {
				reasons.push(
					__(
						'Add Products to the plan',
						'sublium-subscriptions-for-woocommerce'
					)
				);
				setError(
					__(
						'Add Products to the plan',
						'sublium-subscriptions-for-woocommerce'
					)
				);
			}

			// Check for plan mapping validation errors
			if (hasProductValidationErrors) {
				reasons.push(
					__(
						'Please fix validation errors in product plan mappings',
						'sublium-subscriptions-for-woocommerce'
					)
				);
				setError(
					__(
						'Please fix validation errors in product plan mappings',
						'sublium-subscriptions-for-woocommerce'
					)
				);
			}
		} else if (parseInt(product_type) === 2) {
			// Taxonomies validation
			const hasTaxonomies =
				(taxonomyData.categories &&
					taxonomyData.categories.length > 0) ||
				(taxonomyData.tags && taxonomyData.tags.length > 0) ||
				(taxonomyData.brands && taxonomyData.brands.length > 0);
			if (!hasTaxonomies) {
				reasons.push(
					__(
						'Select at least one category, tag, or brand',
						'sublium-subscriptions-for-woocommerce'
					)
				);
				setError(
					__(
						'Select at least one category, tag, or brand',
						'sublium-subscriptions-for-woocommerce'
					)
				);
			}
		}

		if (parseInt(values.type) !== 3) {
			if (!values.billing_frequency) {
				reasons.push(
					__(
						'Enter frequency',
						'sublium-subscriptions-for-woocommerce'
					)
				);
			}
		} else if (!values.billing_length) {
			reasons.push(
				__(
					'Enter installment count',
					'sublium-subscriptions-for-woocommerce'
				)
			);
		}

		if (reasons.length > 0) {
			return true;
		}

		return false;
	};

	const renderChecklist = () => {
		return (
			<FkCheckList
				label={__(
					'What kind of products you are selling?',
					'sublium-subscriptions-for-woocommerce'
				)}
				options={productTypes.map((product) => ({
					key: product.key,
					label: (
						<>
							<div className="fk-flex fk-g8 fk-heading-6">
								{get(product, `label`, '')}
							</div>
							<div className="fk-font-normal fk-text-light">
								{get(product, `description`, '')}
							</div>
						</>
					),
					// disabled: true,
				}))}
				style="circle"
				value={productSelling}
				allowMultiple={false}
				onChange={(val) => {
					if (val) {
						setError(null);
					}
					setProductSelling(val);
				}}
				className="fk-wizard__product-type-checklist"
				error={error}
			/>
		);
	};

	const getWizardContent = () => {
		return (
			<>
				{isEmpty(values.product_selling) ? (
					<>
						{renderChecklist()}
						<WizardPrimaryButton
							onClick={() => {
								if (!productSelling) {
									setError(
										__(
											"Please select the product type you're selling.",
											'sublium-subscriptions-for-woocommerce'
										)
									);
									return;
								}
								setError(null);
								setIsProcessing(true);
								setShouldProceed(true);
							}}
							isLoading={isProcessing}
							disabled={isProcessing}
						>
							{__(
								'Continue',
								'sublium-subscriptions-for-woocommerce'
							)}
						</WizardPrimaryButton>
					</>
				) : (
					<>
						<Form
							initialValues={values}
							onChange={(val) => handleChangeValues(val)}
							onSubmit={(value) => createPlan(value)}
							fields={formFields}
							isLoading={isLoading}
							ref={formRef}
							validationRules={validationRules}
							onError={handleError}
							className="fk-wizard__plan-data-form"
							fieldStyle="vertical"
						></Form>
						{values.type && (
							<>
								{parseInt(values.type) ===
									PLAN_TYPES.SUBSCRIBE_AND_SAVE && (
									<ProductTypeSwitcher
										className="fk-mb-16 fk-mt-24"
										onUpdate={(data) => {
											setPgDetails({
												...pgDetails,
												...data,
											});
											setError(null);
										}}
										productType={product_type}
									/>
								)}
								{parseInt(product_type) === 1 ? (
									<OnboardingProductsAccordion
										selectedProducts={specific_products}
										onUpdate={(data) => {
											setPgDetails({
												...pgDetails,
												...data,
											});
											setError(null);
										}}
										planType={values.type}
										showEmptyError={error}
										formValues={values}
										planMappings={planMappings}
										onPlanMappingsUpdate={setPlanMappings}
										onValidationChange={
											handleProductValidationChange
										}
									/>
								) : (
									<OnboardingCategories
										initialValues={taxonomyData}
										onChange={(data) => {
											setTaxonomyData(data);
											setError(null);
										}}
									/>
								)}
							</>
						)}
					</>
				)}
			</>
		);
	};

	const renderStyle = () => {
		return (
			<style>
				{`
				.fk-toast-messages {
					margin-bottom: 54px;
	
				`}
			</style>
		);
	};

	return (
		<>
			<div className={'fk-wizard__content is-subscription'}>
				<WizardHeadline
					title={__(
						'Create Your First Subscription Plan',
						'sublium-subscriptions-for-woocommerce'
					)}
					description={__(
						'Flexible plans and billing options to suit your business needs.',
						'sublium-subscriptions-for-woocommerce'
					)}
				/>
				<div className={'fk-wizard__content-inner fk-pt-40'}>
					{getWizardContent()}
					{renderStyle()}
				</div>
			</div>
		</>
	);
};

export default CreateSubscription;
