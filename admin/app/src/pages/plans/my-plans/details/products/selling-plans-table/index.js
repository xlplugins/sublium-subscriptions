/**
 * External dependencies
 */
import { get, isEqual } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useState, useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import {
	SelectControl,
	TableCard,
	Tag,
	TextControl,
	ToggleControl,
	ToolTip,
} from 'SUBLIUM/components';
import { currencyFactory, currencySymbol, PLAN_TYPES } from 'SUBLIUM/utils';
import FkCheckbox from 'SUBLIUM/components/checkbox';
import { PlanHeaders } from './headers';

const getBillingIntervalLabel = (plan) => {
	const billingInterval = get(plan, 'billing_interval');

	// Convert number value to actual text ("month", "year", etc)
	const intervalMap = {
		1: __('Day', 'sublium-subscriptions-for-woocommerce'),
		2: __('Week', 'sublium-subscriptions-for-woocommerce'),
		3: __('Month', 'sublium-subscriptions-for-woocommerce'),
		4: __('Year', 'sublium-subscriptions-for-woocommerce'),
	};

	return '/ ' + intervalMap[billingInterval];
};

/**
 * Validates plan data based on plan type
 *
 * @param {Object} plan - Plan data to validate
 * @param {number} planType - Type of plan (1: Subscribe & Save, 2: Recurring, 3: Installment)
 * @param {string} field - Field being validated
 * @returns {Object} Validation result { isValid: boolean, error: string }
 */
const validatePlanField = (plan, planType, field) => {
	const type = parseInt(planType);

	// Recurring Plan Validations
	if (type === PLAN_TYPES.RECURRING) {
		// Selling price requires regular price to be set
		if (field === 'sale_price') {
			const regularPrice = parseFloat(plan.regular_price) || 0;
			const sellingPrice = parseFloat(plan.sale_price) || 0;

			if (sellingPrice > 0 && regularPrice === 0) {
				return {
					isValid: false,
					error: __(
						'Regular price is required',
						'sublium-subscriptions-for-woocommerce'
					),
				};
			}

			// Selling price can't be greater than regular price
			if (sellingPrice > regularPrice && regularPrice > 0) {
				return {
					isValid: false,
					error: __(
						'Cannot exceed regular price',
						'sublium-subscriptions-for-woocommerce'
					),
				};
			}
		}
	}

	// Installment Plan Validations
	if (type === PLAN_TYPES.INSTALLMENTS) {
		// Downpayment can't be greater than total installment amount
		if (field === 'downpayment') {
			const perInstallment = parseFloat(plan.per_installment) || 0;
			const installmentCount = parseInt(plan.installment_count) || 0;
			const downpayment = parseFloat(plan.downpayment) || 0;
			const totalPrice = perInstallment * installmentCount;

			if (downpayment > totalPrice && totalPrice > 0) {
				return {
					isValid: false,
					error: __(
						'Cannot exceed total price',
						'sublium-subscriptions-for-woocommerce'
					),
				};
			}
		}
	}

	return { isValid: true, error: '' };
};

const PlansMappingSellingPlansTable = ({
	plans,
	planData,
	productData,
	itemId,
	variantId,
	updateSettings,
	planType,
	onValidationChange,
	isVariableProduct = false,
	hideExcludePlan = false,
}) => {
	const [localPlans, setLocalPlans] = useState(plans || []);
	const [validationErrors, setValidationErrors] = useState({});

	/**
	 * Render offer price with tooltip breakdown
	 */
	const renderOfferPrice = (plan, productData) => {
		// Base price is either sale price or regular price
		const basePrice =
			parseFloat(productData.sale_price) ||
			parseFloat(productData.regular_price) ||
			0;

		const discountType = plan.discount_type || '';
		const discountValue = parseFloat(plan.discount_value) || 0;

		let discountAmount = 0;
		let offerPrice = basePrice;

		if (discountValue > 0) {
			if (discountType === 'percentage') {
				// Calculate percentage discount
				discountAmount = (basePrice * discountValue) / 100;
				offerPrice = basePrice - discountAmount;
			} else if (discountType === 'fixed_amount') {
				// Calculate fixed amount discount
				discountAmount = discountValue;
				offerPrice = basePrice - discountValue;
			}
		}

		// Ensure offer price is not negative
		offerPrice = Math.max(0, offerPrice);

		const priceLabel = productData.sale_price
			? __('Sale Price', 'sublium-subscriptions-for-woocommerce')
			: __('Regular Price', 'sublium-subscriptions-for-woocommerce');

		// Show tooltip only if there's a discount
		return (
			<ToolTip
				positionAlign="center"
				size="176"
				toolTipText={
					<table>
						<tbody>
							<tr>
								<td>{priceLabel}</td>
								<td style={{ textAlign: 'right' }}>
									{currencyFactory.formatAmount(
										basePrice
									)}
								</td>
							</tr>
							<tr>
								<td>
									{__(
										'Discount',
										'sublium-subscriptions-for-woocommerce'
									)}
								</td>
								<td style={{ textAlign: 'right' }}>
									-
									{currencyFactory.formatAmount(
										discountAmount
									)}
								</td>
							</tr>
							<tr
								style={{
									borderTop:
										'1px solid rgba(255, 255, 255, 0.2)',
								}}
							>
								<td>
									<strong>
										{__(
											'Total',
											'sublium-subscriptions-for-woocommerce'
										)}
									</strong>
								</td>
								<td
									style={{
										textAlign: 'right',
									}}
								>
									<strong>
										{currencyFactory.formatAmount(
											offerPrice
										)}
									</strong>
								</td>
							</tr>
						</tbody>
					</table>
				}
			>
				{currencyFactory.formatAmount(offerPrice)}
			</ToolTip>
		)

	};

	useEffect(() => {
		// Only update if plans actually changed (deep comparison)
		if (!isEqual(localPlans, plans)) {
			setLocalPlans(plans || []);
			setValidationErrors({});
		}
	}, [variantId]);

	// Update parent settings whenever local plans change
	useEffect(() => {
		if (updateSettings) {
			if (isVariableProduct && variantId) {
				// For variable products, update specific variant's plans
				updateSettings(variantId, localPlans);
			} else if (!isVariableProduct && itemId) {
				// For simple products, update selling_plans directly
				updateSettings(itemId, 'selling_plans', localPlans);
			}
		}
	}, [localPlans, isVariableProduct, variantId, itemId]);

	// Notify parent about validation status
	useEffect(() => {
		if (onValidationChange) {
			const hasErrors = Object.keys(validationErrors).length > 0;
			onValidationChange(itemId, hasErrors);
		}
	}, [validationErrors, itemId]);

	/**
	 * Handle field value change with validation
	 */
	const handleChange = (planId, key, value) => {
		setLocalPlans((prevPlans) => {
			const updatedPlans = prevPlans.map((plan) => {
				if (plan.plan_id === planId) {
					const updatedPlan = { ...plan, [key]: value };

					// Validate the field
					const validation = validatePlanField(
						updatedPlan,
						planType,
						key
					);

					// Update validation errors
					setValidationErrors((prev) => {
						const errorKey = `${planId}_${key}`;
						if (!validation.isValid) {
							return { ...prev, [errorKey]: validation.error };
						} else {
							const { [errorKey]: removed, ...rest } = prev;
							return rest;
						}
					});

					return updatedPlan;
				}
				return plan;
			});

			return updatedPlans;
		});
	};

	/**
	 * Check if a field has validation error
	 */
	const getFieldError = (planId, key) => {
		return validationErrors[`${planId}_${key}`] || '';
	};

	const headers = (PlanHeaders[parseInt(planType)] || []).filter(
		(header) => !(hideExcludePlan && header.key === 'checkbox')
	);

	/**
	 * Generate table row for a plan
	 */
	const getRow = (plan) => {
		const currentPlanData = get(planData, `${plan.plan_id}`);
		return headers.map((header) => {
			switch (header.key) {
				case 'toggle':
					return {
						display: (
							<ToggleControl
								checked={plan.status}
								onChange={(val) =>
									handleChange(plan.plan_id, 'status', val)
								}
								className="fk-w-auto"
							/>
						),
						value: plan.status,
					};
				case 'checkbox':
					return {
						display: (
							<FkCheckbox
								checked={!plan.status}
								onChange={(val) =>
									handleChange(plan.plan_id, 'status', !val)
								}
								className="fk-w-auto"
							/>
						),
						value: plan.status,
					};

				case 'regular_price':
					return {
						display: (
							<TextControl
								value={plan.regular_price}
								onChange={(val) =>
									handleChange(
										plan.plan_id,
										'regular_price',
										val
									)
								}
								prefix={currencySymbol}
								type="number"
							/>
						),
						value: plan.regular_price,
					};

				case 'sale_price':
					return {
						display: (
							<TextControl
								value={plan.sale_price}
								onChange={(val) =>
									handleChange(
										plan.plan_id,
										'sale_price',
										val
									)
								}
								prefix={currencySymbol}
								type="number"
								error={getFieldError(
									plan.plan_id,
									'sale_price'
								)}
							/>
						),
						value: plan.sale_price,
					};

				case 'discount_value':
					return {
						display: (
							<div className="fk-flex fk-g8">
								<SelectControl
									options={[
										{
											key: 'fixed_amount',
											label:
												__(
													'Fixed Amount',
													'sublium-subscriptions-for-woocommerce'
												) + ` (${currencySymbol})`,
										},
										{
											key: 'percentage',
											label: __(
												'Percentage (%)',
												'sublium-subscriptions-for-woocommerce'
											),
										},
									]}
									selected={plan.discount_type || ''}
									onChange={(val) =>
										handleChange(
											plan.plan_id,
											'discount_type',
											val
										)
									}
									className="fk-w-140"
								/>
								<TextControl
									value={plan.discount_value}
									onChange={(val) =>
										handleChange(
											plan.plan_id,
											'discount_value',
											val
										)
									}
									type="number"
									max={
										plan.discount_type === 'percentage'
											? 100
											: undefined
									}
								/>
							</div>
						),
						value: plan.discount_value,
					};

				case 'downpayment':
					if(!currentPlanData.enable_downpayment) {
						return {
							display: '-',
							value: 0,
						};
					}
					return {
						display: (
							<TextControl
								value={plan.downpayment || 0}
								onChange={(val) =>
									handleChange(
										plan.plan_id,
										'downpayment',
										val
									)
								}
								prefix={currencySymbol}
								type="number"
								error={getFieldError(
									plan.plan_id,
									'downpayment'
								)}
							/>
						),
						value: plan.downpayment,
					};

				case 'installment_amount':
					return {
						display: (
							<div className="fk-flex fk-g8">
								<TextControl
									value={plan.per_installment || 0}
									onChange={(val) =>
										handleChange(
											plan.plan_id,
											'per_installment',
											val
										)
									}
									prefix={currencySymbol}
									type="number"
								/>
								{getBillingIntervalLabel(currentPlanData)}
							</div>
						),
						value: plan.per_installment,
					};

				case 'regular_price_s':
					return {
						display: productData.regular_price
							? currencyFactory.formatAmount(
									productData.regular_price
								)
							: '-',
						value: productData.regular_price,
					};

				case 'sale_price_s':
					return {
						display: productData.sale_price
							? currencyFactory.formatAmount(
									productData.sale_price
								)
							: '-',
						value: productData.sale_price,
					};
				case 'total_price':
					const perInstallment =
						parseFloat(plan.per_installment) || 0;
					const installmentCount =
						parseInt(currentPlanData?.billing_length) || 0;
					const downpayment = parseFloat(plan.downpayment) || 0;
					const totalPrice =
						perInstallment * installmentCount + downpayment;

					return {
						display:
							totalPrice > 0
								? `${currencySymbol}${totalPrice.toFixed(2)}`
								: '-',
						value: totalPrice,
					};
				case 'offer_price':
					const basePrice =
						parseFloat(productData.sale_price) ||
						parseFloat(productData.regular_price) ||
						0;
					const discountValue = parseFloat(plan.discount_value) || 0;
					let offerPrice = basePrice;

					if (discountValue > 0) {
						if (plan.discount_type === 'percentage') {
							offerPrice =
								basePrice - (basePrice * discountValue) / 100;
						} else if (plan.discount_type === 'fixed_amount') {
							offerPrice = basePrice - discountValue;
						}
					}

					offerPrice = Math.max(0, offerPrice);

					return {
						display: renderOfferPrice(plan, productData),
						value: offerPrice,
					};
				case 'plan_title':
					return {
						display: currentPlanData.plan_title ? (
							<div className="fk-flex fk-g8">
								{currentPlanData.plan_title}
								{!currentPlanData.status && (
									<Tag
										content={__(
											'Draft',
											'sublium-subscriptions-for-woocommerce'
										)}
										type="warning"
									/>
								)}
							</div>
						) : (
							'-'
						),
						value: currentPlanData.plan_title,
					};

				default:
					return {
						display: currentPlanData[header.key] || '-',
						value: currentPlanData[header.key],
					};
			}
		});
	};

	const rows = localPlans.map(getRow);

	return (
		<TableCard
			headers={headers}
			rows={rows}
			onQueryChange={() => {}}
			onPageChange={() => {}}
			pagination={false}
			query={{}}
			hideHeader
			className="fk-plans-products__selling-plans-table fk-p-16"
		/>
	);
};

export default PlansMappingSellingPlansTable;
