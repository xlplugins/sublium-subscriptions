/**
 * External dependencies
 */
import {find, get, isEmpty, isNull, max} from 'lodash';

/**
 * Wordpress dependenceis
 */
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import {
	Button,
	Modal,
	Notice,
	Placeholder,
	SelectControl,
	SVGIcon,
	Tag,
	TextControl,
} from 'SUBLIUM/components';
import { currencyFactory, getPlanLabel, PRODUCT_PLACEHOLDER_IMAGE } from 'SUBLIUM/utils';
import { SubscriptionsSelectors } from 'SUBLIUM/store/features/subscriptions';
import { apiService } from 'SUBLIUM/api/apiServices';

const ChoosePlan = ({
	onRequestClose,
	products = [],
	onBack,
	onAdd,
	isAdding,
	frequency,
	interval,
	period,
}) => {
	const productIds = products?.map(({ id }) => id);
	const { cart } = SubscriptionsSelectors();
	const { plan_type } = get(
		cart,
		'data.item',
		{}
	);
	const [isLoading, setLoading] = useState(false);
	const [data, setData] = useState([]);
	const [error, setError] = useState(null);

	useEffect(() => {
		fetchData();
	}, []);

	const fetchData = async () => {
		try {
			setLoading(true);
			const res = await apiService(
				'/v1/subscriptions/plans',
				'GET',
				null,
				{
					products: productIds.join(','),
					type: plan_type,
					frequency,
					interval
				}
			);
			setData(
				res.items?.map((item) => ({
					...item,
					selectedPlan: get(item, 'plans[0].id'),
				}))
			);
			setLoading(false);
		} catch (error) {
			setLoading(false);
		}
	};

	const updatedQty = (id, qty) => {
		if (qty > 0) {
			setData((prevState) =>
				prevState.map((product) =>
					product.id === id ? { ...product, qty } : product
				)
			);
		}
	};

	const matchProductPlan = ( d1, d2 ) => {
		d1 = isNull( d1 ) ? 0 : parseInt( d1 );
		d2 = isNull( d2 ) ? 0 : parseInt( d2 );
		return ( d1 === d2 );
	};

	const handleAdd = () => {
		if (
			!data.every(
				(product) => !(!isEmpty(product.plans) && !product.selectedPlan)
			)
		) {
			setError(
				__('Please select a plan for each product', 'funnekit-payments')
			);
			return;
		}

		setError(null);

		let createNew = [];
		let newData = [];
		 data.map((product) => {
			const selectedPlan = get( product, 'selectedPlan', '' );
			const selectedPlanType = get( product, 'selectedPlanType', '' );

			const selectedPlanData = find( get( product, `plans[${selectedPlanType}].planlist`, [] ), { id: selectedPlan } );

			if(  (
				! matchProductPlan( get( selectedPlanData, 'type', '' ), plan_type) ||
				! matchProductPlan( get( selectedPlanData, 'frequency', '' ), frequency ) ||
				! matchProductPlan( get(selectedPlanData, 'interval', ''), interval ) ||
				! matchProductPlan( get(selectedPlanData, 'period', ''), period )
			) ) {
				createNew.push( {
					...products.find(({ id }) => id === product.id),
					plan: product.selectedPlan,
					qty: product.qty || 1,
				} );
			} else {
				newData.push(
					{
						...products.find(({ id }) => id === product.id),
						plan: product.selectedPlan,
						qty: product.qty || 1,
					}
				);
			}
		});

		onAdd(newData, createNew);
	};

	const getQtySwitcher = (id, qty = 1) => (
		<div className="fk-flex fk-border-1 fk-br-4 qty-switcher">
			<Button type="no-style" onClick={() => updatedQty(id, qty - 1)}>
				-
			</Button>
			<TextControl
				value={qty}
				min={1}
				placeholder=""
				type="number"
				onChange={(val) => updatedQty(id, parseInt(val, 10))}
			/>
			<Button type="no-style" onClick={() => updatedQty(id, qty + 1)}>
				+
			</Button>
		</div>
	);

	const renderProductDetails = (product) => (
		<div className="fk-flex fk-g8 product-details">
			<div className="fk-border-1 fk-br-8 fk-flex img-wrap">
				<img
					src={product.image || PRODUCT_PLACEHOLDER_IMAGE}
					alt="product"
				/>
			</div>
			<div>
				{product.name}
				<div className="fk-text-light fk-text-7">{product.desc}</div>
			</div>
		</div>
	);

	const handleSellingPlanChange = (product, type) => (val) => {
		setData((prevState) =>
			prevState.map((el) =>
				el.id === product.id
					? {
						...el,
						selectedPlan: val,
						selectedPlanType: type,
					}
					: el
			)
		);
	};

	const renderPlanOptions = (product, plan_type = 1) => {
		let discountData = get(product, `plans[${plan_type}].discounted`, []);
		let min = discountData.length > 0 ? max( discountData ) : 0;
		return (
			<div className="fk-border-1 fk-br-8 plan-wrap fk-mt-24 fk-w-full">
				<div className="fk-flex fk-space-between fk-g16">
					<div className="fk-flex fk-g8">
						<span className={ 'fk-bold' }>{getPlanLabel(plan_type)}</span>
						{min > 0 && (
							<Tag content={ sprintf( __( `Save Upto %s`, 'sublium-subscriptions-for-woocommerce' ), min ) + '%' } type="warning-filled" />
						)}
					</div>
					<span
						dangerouslySetInnerHTML={{
							__html: find(get(product, `plans[${plan_type}].planlist`), {
								id: product.selectedPlan,
							})?.price,
						}}
					/>
				</div>
				<SelectControl
					className="fk-mt-8"
					options={get(product, `plans[${plan_type}].planlist`, []).map((sellingPlan) => ({
						label: sellingPlan.title,
						label_meta: (
							<span
								dangerouslySetInnerHTML={{
									__html: sellingPlan.price,
								}}
							></span>
						),
						key: sellingPlan.id,
					}))}
					selected={product.selectedPlan}
					onChange={handleSellingPlanChange(product, plan_type)}
				/>
			</div>
		)
	};

	const getProduct = (product) => (
		<div className="product-wrap fk-w-full" key={product.id}>
			<div className="fk-flex fk-space-between fk-align-start">
				{renderProductDetails(product)}
				{getQtySwitcher(product.id, product.qty)}
				<div className="product-price">
					{currencyFactory.formatAmount(product.price)}
				</div>
			</div>
			{!isEmpty(product.plans) ? (
				<div className="fk-flex fk-column fk-align-start fk-g8">
					{Object.keys( product.plans ).map( ( planType, i ) => (
						<Fragment key={i}>
							{ renderPlanOptions( product, planType ) }
						</Fragment>
					))}
				</div>
			) : (
				<Notice
					status="error"
					text={
						<span>
							<strong>
								{__('Error: ', 'sublium-subscriptions-for-woocommerce')}
							</strong>
							{__(
								'The product you have added cannot be added to the subscription because this product is not part of any subscription.',
								'funnekit-payments'
							)}
						</span>
					}
					className="fk-mt-16"
					isdismissable={false}
				/>
			)}
		</div>
	);

	const getPlaceholder = () =>
		[...Array(2)].map((_, i) => (
			<div className="product-wrap fk-w-full" key={`choose-plan-${i}`}>
				<div className="fk-flex fk-space-between fk-align-start">
					<div className="fk-flex fk-g8">
						<Placeholder h={36} w={36} />
						<div>
							<Placeholder h={20} w={200} />
							<Placeholder h={16} mt={4} w={100} />
						</div>
					</div>
					<Placeholder w={78} h={24} />
					<Placeholder w={60} h={24} />
				</div>
				<div className="fk-flex fk-column fk-align-start fk-g8 fk-mt-24">
					<div className="fk-border-1 fk-br-8 plan-wrap fk-w-full">
						<div className="fk-flex fk-space-between fk-g16">
							<div className="fk-flex fk-g8">
								<Placeholder h={20} w={100} />
							</div>
							<Placeholder h={20} w={70} />
						</div>
						<Placeholder w={'100%'} h={36} mt={8} br={8} />
					</div>
				</div>
			</div>
		));

	const isDisabled = data.every((product) => isEmpty(product.plans));

	return (
		<>
			<Modal
				size="640"
				title={
					<div className="fk-flex fk-g8">
						<Button type="no-style" onClick={onBack}>
							<SVGIcon icon="arrow-left" size="20" />
						</Button>
						{__('Choose Plan', 'sublium-subscriptions-for-woocommerce')}
					</div>
				}
				className="fk-subscription-edit__choose-plan"
				onRequestClose={onRequestClose}
				footer={
					<>
						<Button
							className={'fk-cancel-btn'}
							onClick={onRequestClose}
							label={__('Cancel', 'sublium-subscriptions-for-woocommerce')}
							type="tertiary"
						/>
						<Button
							type="primary"
							isLoading={isAdding}
							disabled={isAdding || isDisabled}
							onClick={handleAdd}
						>
							{__('Add', 'sublium-subscriptions-for-woocommerce')}
						</Button>
					</>
				}
			>
				{error && (
					<Notice
						status="error"
						text={error}
						className="fk-mb-16"
						isdismissable={false}
					/>
				)}
				<div className="fk-flex fk-column fk-align-start fk-g24">
					{isLoading ? getPlaceholder() : data.map(getProduct)}
				</div>
			</Modal>
		</>
	);
};
export default ChoosePlan;
