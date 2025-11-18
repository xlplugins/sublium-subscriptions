/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useState, useMemo, useEffect } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import Form from 'SUBLIUM/components/form';

const OnboardingCategories = ({ initialValues = {}, onChange }) => {
	const [formValues, setFormValues] = useState(initialValues);

	useEffect(() => {
		setFormValues(initialValues);
	}, [initialValues]);

	// Custom validation rule to ensure at least one taxonomy is selected
	const validationRules = useMemo(
		() => ({
			categories: (value) => {
				const hasCategories =
					Array.isArray(value) && value.length > 0;
				const hasTags =
					Array.isArray(formValues.tags) &&
					formValues.tags.length > 0;
				const hasBrands =
					Array.isArray(formValues.brands) &&
					formValues.brands.length > 0;

				if (!hasCategories && !hasTags && !hasBrands) {
					return __(
						'Select at least one category, tag, or brand',
						'sublium-subscriptions-for-woocommerce'
					);
				}
				return null;
			},
			tags: (value) => {
				const hasCategories =
					Array.isArray(formValues.categories) &&
					formValues.categories.length > 0;
				const hasTags =
					Array.isArray(value) && value.length > 0;
				const hasBrands =
					Array.isArray(formValues.brands) &&
					formValues.brands.length > 0;

				if (!hasCategories && !hasTags && !hasBrands) {
					return __(
						'Select at least one category, tag, or brand',
						'sublium-subscriptions-for-woocommerce'
					);
				}
				return null;
			},
			brands: (value) => {
				const hasCategories =
					Array.isArray(formValues.categories) &&
					formValues.categories.length > 0;
				const hasTags =
					Array.isArray(formValues.tags) &&
					formValues.tags.length > 0;
				const hasBrands =
					Array.isArray(value) && value.length > 0;

				if (!hasCategories && !hasTags && !hasBrands) {
					return __(
						'Select at least one category, tag, or brand',
						'sublium-subscriptions-for-woocommerce'
					);
				}
				return null;
			},
		}),
		[formValues]
	);

	const handleChange = (values) => {
		setFormValues(values);
		onChange(values);
	};

	const schema = [
		{
			key: 'categories',
			type: 'select',
			label: __(
				'Allow selling plan to specific Categories',
				'sublium-subscriptions-for-woocommerce'
			),
			tooltip: __(
				'Apply the selling plan only to products within selected categories.',
				'sublium-subscriptions-for-woocommerce'
			),
			checklist: true,
			isSearchable: true,
			multiple: true,
			api: '/v1/fk-wc/get-category',
		},
		{
			key: 'tags',
			type: 'select',
			label: __(
				'Allow selling plan to specific Tags',
				'sublium-subscriptions-for-woocommerce'
			),
			tooltip: __(
				'Apply the selling plan only to products within selected tags.',
				'sublium-subscriptions-for-woocommerce'
			),
			checklist: true,
			isSearchable: true,
			multiple: true,
			api: '/v1/fk-wc/tags',
		},
		{
			key: 'brands',
			type: 'select',
			label: __(
				'Allow selling plan to specific Brands',
				'sublium-subscriptions-for-woocommerce'
			),
			tooltip: __(
				'Apply the selling plan only to products within selected brands.',
				'sublium-subscriptions-for-woocommerce'
			),
			checklist: true,
			isSearchable: true,
			multiple: true,
			api: '/v1/fk-wc/brands',
		},
		{
			key: 'exclude_products',
			type: 'select',
			label: __(
				'Exclude Products',
				'sublium-subscriptions-for-woocommerce'
			),
			tooltip: __(
				'Select specific products to exclude from this plan.',
				'sublium-subscriptions-for-woocommerce'
			),
			checklist: true,
			isSearchable: true,
			multiple: true,
			api: '/v1/fk-wc/products',
		},
	];

	return (
		<div className="fk-wizard-categories fk-settings-wrap">
			<Form
				initialValues={initialValues}
				onChange={handleChange}
				fields={schema}
				validationRules={validationRules}
				isLoading={false}
			/>
		</div>
	);
};

export default OnboardingCategories;
