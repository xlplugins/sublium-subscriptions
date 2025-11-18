/**
 * External dependencies
 */
import { isEmpty, isEqual, pick } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import { Button, Modal, Form } from 'SUBLIUM/components';
import { generatePlanName, generatePricingBreakDown } from '../../../utils';
import TransactionFeeNotice from 'SUBLIUM/pages/components/transaction-fee-notice';

const AddPlan = ({
	onRequestClose,
	schema,
	onAdd,
	initialValues,
	defaultValue,
	planType,
	isSaving,
	existingPlans = [],
	isEdit = false,
}) => {
	const formRef = useRef(null);

	const createPlan = () => {
		onAdd(values);
	};

	const [values, setValues] = useState({ ...defaultValue, ...initialValues });
	const valueRef = useRef({});
	const pricingBreakDown = useRef(
		!{ ...defaultValue, ...initialValues }.hasOwnProperty('display_summary')
	);
	const hasPlanName = useRef(
		!{ ...defaultValue, ...initialValues }.hasOwnProperty('title')
	);

	useEffect(() => {
		if (!isEmpty(values)) {
			const updatedValues = { ...values };

			if (
				isEmpty(values.display_summary) ||
				values.display_summary ===
					generatePricingBreakDown(
						!isEmpty(valueRef.current) ? valueRef.current : values,
						planType
					)
			) {
				updatedValues.display_summary = generatePricingBreakDown(
					values,
					planType
				);
			}

			if (
				isEmpty(values.title) ||
				values.title ===
					generatePlanName(
						!isEmpty(valueRef.current) ? valueRef.current : values,
						planType
					)
			) {
				updatedValues.title = generatePlanName(values, planType);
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
		values.free_trial,
		values.signup_amount,
		values.signup_fee_type,
		defaultValue,
		values.enable_downpayment,
	]);

	// Helper function to check for duplicate plans
	const checkDuplicatePlan = () => {
		// If editing, exclude the current plan from duplicate check
		const plansToCheck = initialValues
			? existingPlans.filter((p) => p.id !== initialValues.id)
			: existingPlans;

		// For installment plans (type 3), check billing_length + billing_interval
		// For subscription/subscribe&save (type 1, 2), check billing_frequency + billing_interval
		const isInstallmentPlan = parseInt(planType) === 3;

		const duplicate = plansToCheck.find((plan) => {
			const intervalMatch =
				parseInt(plan.billing_interval) ===
				parseInt(values.billing_interval);

			if (isInstallmentPlan) {
				// For installments: check billing_length + billing_interval
				return (
					intervalMatch &&
					parseInt(plan.billing_length) ===
						parseInt(values.billing_length)
				);
			} else {
				// For subscription/subscribe&save: check billing_frequency + billing_interval
				return (
					intervalMatch &&
					parseInt(plan.billing_frequency) ===
						parseInt(values.billing_frequency)
				);
			}
		});

		return duplicate;
	};

	// Validation rules for the form
	const validationRules = {
		deliver_heading: (value, validationType, isTouched) => {
			// Check for duplicate frequency/interval combination only on submit
			if (validationType === 'submit') {
				const duplicate = checkDuplicatePlan();

				if (duplicate) {
					const isInstallmentPlan = parseInt(planType) === 3;
					const errorMessage = isInstallmentPlan
						? __(
								'A plan with the same installment count and interval already exists. Try a different setup.',
								'sublium-subscriptions-for-woocommerce'
							)
						: __(
								'A plan with the same frequency and interval already exists. Try a different setup.',
								'sublium-subscriptions-for-woocommerce'
							);

					return (
						<span>
							<strong>
								{__(
									'Error: ',
									'sublium-subscriptions-for-woocommerce'
								)}
							</strong>
							{errorMessage}
						</span>
					);
				}
			}

			return null;
		},
		billing_frequency: (value, validationType, isTouched) => {
			// Check if field is required
			const field = schema.find((f) => f.key === 'billing_frequency');
			if (field?.required && isEmpty(value?.toString()?.trim())) {
				return (
					__(
						'Please enter ',
						'sublium-subscriptions-for-woocommerce'
					) + `${field.label}`
				);
			}

			if (field?.showMinMaxError && value !== '' && value !== '-') {
				const numValue =
					field.allowDecimal !== false
						? parseFloat(value)
						: parseInt(value);
				if (!isNaN(numValue)) {
					if (field.min !== undefined && numValue < field.min) {
						return sprintf(
							__(
								'Please enter a minimum value of %s',
								'sublium-subscriptions-for-woocommerce'
							),
							field.min
						);
					}
				}
			}

			// Show error border for duplicate (no message)
			if (validationType === 'submit' && checkDuplicatePlan()) {
				return ' '; // Return space to show error state without message
			}

			return null;
		},
		billing_interval: (value, validationType, isTouched) => {
			// Check if field is required
			const field = schema.find((f) => f.key === 'billing_interval');
			if (field?.required && isEmpty(value?.toString()?.trim())) {
				return (
					__(
						'Please enter ',
						'sublium-subscriptions-for-woocommerce'
					) + `${field.label}`
				);
			}

			// Show error border for duplicate (no message)
			if (validationType === 'submit' && checkDuplicatePlan()) {
				return ' '; // Return space to show error state without message
			}

			return null;
		},
		billing_length: (value, validationType, isTouched) => {
			// Check if field is required
			const field = schema.find((f) => f.key === 'billing_length');
			if (field?.required && isEmpty(value?.toString()?.trim())) {
				return (
					__(
						'Please enter ',
						'sublium-subscriptions-for-woocommerce'
					) + `${field.label}`
				);
			}

			if (field?.showMinMaxError && value !== '' && value !== '-') {
				const numValue =
					field.allowDecimal !== false
						? parseFloat(value)
						: parseInt(value);
				if (!isNaN(numValue)) {
					if (field.min !== undefined && numValue < field.min) {
						return sprintf(
							__(
								'Please enter a minimum value of %s',
								'sublium-subscriptions-for-woocommerce'
							),
							field.min
						);
					}
				}
			}

			// Show error border for duplicate (no message)
			if (validationType === 'submit' && checkDuplicatePlan()) {
				return ' '; // Return space to show error state without message
			}

			return null;
		},
	};

	return (
		<Modal
			onRequestClose={onRequestClose}
			size="640"
			title={
				isEdit
					? __(
							'Edit Selling Plan',
							'sublium-subscriptions-for-woocommerce'
						)
					: __(
							'Add Selling Plan',
							'sublium-subscriptions-for-woocommerce'
						)
			}
			className="fk-add-plan-modal footer-with-border"
			footer={
				<>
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
						onClick={() => formRef?.current?.click()}
						isLoading={isSaving}
						disabled={isSaving}
						label={
							isEdit
								? __(
										'Update',
										'sublium-subscriptions-for-woocommerce'
									)
								: __(
										'Add',
										'sublium-subscriptions-for-woocommerce'
									)
						}
					/>
				</>
			}
		>
			<Form
				initialValues={values}
				validationRules={validationRules}
				onChange={(val) => {
					if (
						val.display_summary &&
						val.display_summary !==
							generatePricingBreakDown(valueRef.current, planType)
					) {
						pricingBreakDown.current = false;
					}
					if (
						val.title &&
						val.title !==
							generatePlanName(valueRef.current, planType)
					) {
						hasPlanName.current = false;
					}
					setValues(val);
				}}
				onSubmit={createPlan}
				fields={schema}
				ref={formRef}
				fieldStyle='vertical'
			></Form>
			<TransactionFeeNotice placement="Plans" className="fk-mb-24" />
		</Modal>
	);
};

export default AddPlan;
