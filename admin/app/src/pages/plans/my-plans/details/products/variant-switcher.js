/**
 * External dependencies
 */
import { get } from 'lodash';
import classNames from 'classnames';

/**
 * Wordpress dependencies
 */
import { useState, useEffect } from '@wordpress/element';

/**
 * Internal dependencies
 */
import PlansMappingSellingPlansTable from './selling-plans-table';

const VariantSwitcher = ({
	variants = {},
	planData,
	productData,
	productId,
	updateSettings,
	planType,
	onValidationChange,
	hideExcludePlan = false,
}) => {
	const [selected, setSelected] = useState(Object.keys(variants)[0]);
	const [allVariantsData, setAllVariantsData] = useState(variants);

	// Initialize all variants data from props
	useEffect(() => {
		setAllVariantsData(variants);
	}, []);

	// Update parent settings with all variants data structure (object format)
	useEffect(() => {
		if (updateSettings && productId) {
			updateSettings(productId, 'selling_plans', allVariantsData);
		}
	}, [allVariantsData, productId]);

	// Handler to update specific variant's plans
	const handleVariantUpdate = (variantId, plans) => {
		setAllVariantsData((prev) => ({
			...prev,
			[variantId]: plans,
		}));
	};

	// Find the currently selected variant
	const selectedVariant = allVariantsData[selected] || [];

	return (
		<div className="fk-plans-products__variant-switcher">
			<div className="fk-flex fk-column fk-g10 fk-w-180 fk-bg-grey-4 fk-align-start">
				{Object.keys(allVariantsData).map((variant) => (
					<div
						key={variant}
						className={classNames(
							'fk-p-8-16 fk-cursor-pointer fk-w-full',
							{
								'fk-bg-white': selected === variant,
							}
						)}
						onClick={() => setSelected(variant)}
					>
						{productData[variant].name || productData[variant].title}
					</div>
				))}
			</div>
			<PlansMappingSellingPlansTable
				plans={selectedVariant}
				planData={planData}
				productData={productData[selected]}
				itemId={productId}
				variantId={selected}
				updateSettings={handleVariantUpdate}
				planType={planType}
				onValidationChange={onValidationChange}
				isVariableProduct={true}
				hideExcludePlan={hideExcludePlan}
			/>
		</div>
	);
};

export default VariantSwitcher;
