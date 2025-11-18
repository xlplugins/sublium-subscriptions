/**
 * External dependencies
 */
import {
	cloneDeep,
	debounce,
	filter,
	get,
	isEmpty,
	isEqual,
	pick,
	set,
} from 'lodash';
import moment from 'moment';

/**
 * Wordpress dependencies
 */
import {
	useCallback,
	useContext,
	useEffect,
	useMemo,
	useRef,
	useState,
} from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import {
	Button,
	DateTimeSelect,
	Notice,
	RadioControl,
	SelectControl,
	Slider,
	SVGIcon,
	TextControl,
	useSnackbar,
} from 'SUBLIUM/components';
import Cart from './cart';
import Form from 'SUBLIUM/components/form';
import {
	SubscriptionsDispatchers,
	SubscriptionsSelectors,
} from 'SUBLIUM/store/features/subscriptions';
import { apiService } from 'SUBLIUM/api/apiServices';
import SubscriptionEditPlaceholder from './placeholder';
import { NavigationGuardContext } from 'SUBLIUM/navigation-guard';
import { isValidEmail, SUBSCRIPTION_STATUS } from 'SUBLIUM/utils';

const intervals = [
	{ key: '1', label: __('Day (s)', 'sublium-subscriptions-for-woocommerce') },
	{
		key: '2',
		label: __('Week (s)', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: '3',
		label: __('Month (s)', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: '4',
		label: __('Year (s)', 'sublium-subscriptions-for-woocommerce'),
	},
];

const EditSubscription = ({
	onRequestClose,
	id,
	setdata = () => {},
	fetchTimeline,
}) => {
	const {
		fetchCart,
		resetCart,
		setCartData,
		setCurrentSubscription,
		fetchCurrentSubscription,
	} = SubscriptionsDispatchers();
	const { cart } = SubscriptionsSelectors();
	const [values, setValues] = useState({});
	const [isRefreshing, setIsRefreshing] = useState(false);
	const [isSaving, setSaving] = useState(false);

	const hasUpdated = useRef(false);
	const dataChanged = useRef({});
	const { showSnackbar } = useSnackbar();

	const data = get(cart, 'data.item', {});
	const isLoading = get(cart, 'loading', {});
	const error = get(cart, 'error', '');
	const subscriptionType = parseInt(get(data, 'plan_type', ''));
	const { setHasUnsavedChanges, registerSaveAction, hasUnsavedChanges } =
		useContext(NavigationGuardContext);
	const formsRef = useRef([]);

	const prevFreeTrialEnd = useRef(null);

	const valuesData = pick(data, [
		'billing_frequency',
		'billing_interval',
		'billing_length',
		'end_on',
		'next_payment',
		'free_trial',
		'free_trial_ends_on',
		'billing_address',
		'shipping_address',
		'contact_data',
		'status',
	]);

	const dataToSave = useMemo(
		() => ({
			...values,
			...pick(data, ['subscription_items', 'totals']),
		}),
		[data, values]
	);

	useEffect(() => {
		fetchCart(id);
		return () => {
			resetCart();
		};
	}, []);

	useEffect(() => {
		setValues(valuesData);
		if (
			isEmpty(prevFreeTrialEnd.current) &&
			!isEmpty(get(valuesData, 'free_trial_ends_on', ''))
		) {
			prevFreeTrialEnd.current = get(
				valuesData,
				'free_trial_ends_on',
				''
			);
		}
	}, [isEmpty(valuesData)]);

	const initialValues = useRef(null);

	useEffect(() => {
		if (
			isEmpty(initialValues.current) ||
			isEmpty(dataToSave) ||
			Object.keys(dataToSave).length !==
				Object.keys(initialValues.current).length
		) {
			initialValues.current = cloneDeep(dataToSave);
			return;
		}

		if (!isEqual(dataToSave, initialValues.current)) {
			initialValues.current = values;
			setHasUnsavedChanges(true);
		} else {
			setHasUnsavedChanges(false);
		}
		registerSaveAction(async () => {
			await onUpdate(dataToSave, true);
		});
	}, [dataToSave]);

	const updateValue = (data) => {
		setValues((prev) => ({ ...prev, ...data }));
	};

	const updateKeyValue = (key, value) => {
		setValues((prev) => {
			set(prev, key, value);
			return { ...prev };
		});
	};

	const refreshCartData = async (newData) => {
		try {
			const newDataChanged = { ...dataChanged.current };
			Object.keys(newData).forEach((key) => {
				if (
					Array.isArray(dataChanged.current[key]) &&
					Array.isArray(newData[key])
				) {
					// Special handling for fees to prevent duplicates
					if (key === 'fee') {
						const existingFees = dataChanged.current[key] || [];
						const newFees = newData[key];

						// Merge fees, replacing any with the same name
						const mergedFees = [...existingFees];
						newFees.forEach((newFee) => {
							const existingIndex = mergedFees.findIndex(
								(f) => f.name === newFee.name
							);
							if (existingIndex !== -1) {
								// Replace existing fee with same name
								mergedFees[existingIndex] = newFee;
							} else {
								// Add new fee
								mergedFees.push(newFee);
							}
						});
						newDataChanged[key] = mergedFees;
					} else {
						// Default array concatenation for other keys
						newDataChanged[key] = [
							...dataChanged.current[key],
							...newData[key],
						];
					}
				} else if (
					typeof dataChanged.current[key] === 'object' &&
					typeof newData[key] === 'object'
				) {
					newDataChanged[key] = {
						...dataChanged.current[key],
						...newData[key],
					};
				} else {
					newDataChanged[key] = newData[key];
				}
				// Remove items that are being removed from products list
				if (
					newDataChanged.remove_items &&
					(newDataChanged.products || newDataChanged.update_items)
				) {
					Object.keys(newDataChanged.remove_items).forEach((id) => {
						if (newDataChanged.products) {
							newDataChanged.products =
								newDataChanged.products.filter((product) => {
									if (
										parseInt(product.id) === parseInt(id) &&
										parseInt(product.plan) ===
											parseInt(
												get(
													newDataChanged,
													`remove_items.${id}.plan`,
													0
												)
											)
									) {
										delete newDataChanged.remove_items[id];
										return false;
									}
									return true;
								});
						}
						if (newDataChanged.update_items) {
							newDataChanged.update_items = Object.keys(
								newDataChanged.update_items
							).forEach((updateId) => {
								if (
									parseInt(
										newDataChanged.update_items[updateId].id
									) === parseInt(id) &&
									parseInt(
										newDataChanged.update_items[updateId]
											.plan
									) ===
										parseInt(
											get(
												newDataChanged,
												`remove_items.${id}.plan`,
												0
											)
										)
								) {
									delete newDataChanged.update_items[
										updateId
									];
									delete newDataChanged.remove_items[id];
								}
							});
						}
					});
				}
				if (newDataChanged.update_items && newDataChanged.products) {
					Object.keys(newDataChanged.update_items).forEach(
						(updateId) => {
							newDataChanged.products =
								newDataChanged.products.map((product) => {
									if (
										parseInt(product.id) ===
											parseInt(updateId) &&
										parseInt(product.plan) ===
											parseInt(
												newDataChanged.update_items[
													updateId
												].plan
											)
									) {
										const newVal = {
											...newDataChanged.update_items[
												updateId
											],
											id: updateId,
										};
										delete newDataChanged.update_items[
											updateId
										];
										return newVal;
									}
									return product;
								});
						}
					);
				}
				if (newDataChanged.remove_fee && newDataChanged.fee) {
					// Remove fees from both add and remove lists if they conflict
					newDataChanged.fee = newDataChanged.fee.filter((fee) => {
						const nameIndex = newDataChanged.remove_fee.indexOf(
							fee.name
						);
						if (nameIndex !== -1) {
							// Remove from remove_fee array if found
							newDataChanged.remove_fee.splice(nameIndex, 1);
							return false;
						}
						return true;
					});
				}
				if (newDataChanged.remove_coupon && newDataChanged.coupon) {
					// Remove coupons from both add and remove lists if they conflict
					newDataChanged.coupon = newDataChanged.coupon.filter(
						(coupon) => {
							const codeIndex =
								newDataChanged.remove_coupon.indexOf(
									coupon.code
								);
							if (codeIndex !== -1) {
								// Remove from remove_coupon array if found
								newDataChanged.remove_coupon.splice(
									codeIndex,
									1
								);
								return false;
							}
							return true;
						}
					);
				}

				if (isEmpty(newDataChanged[key])) {
					delete newDataChanged[key];
				}
			});
			setIsRefreshing(true);
			const args = ['POST', newDataChanged];
			args[5] = 'wc/v3/sublium-subscriptions';
			const res = await apiService(`/${id}/getcart`, ...args);
			setCartData(res.item);
			dataChanged.current = newDataChanged;
			setIsRefreshing(false);
		} catch (error) {
			console.log(error);
			showSnackbar(error);
			setIsRefreshing(false);
		}
	};
	const onUpdate = async (value, needFetch = false) => {
		// Get required fields from billing and shipping schemas
		const requiredBillingFields = get(data, 'billing_field_schema', [])
			.filter((field) => field.required)
			.map((field) => field.key);

		const requiredShippingFields = get(data, 'shipping_field_schema', [])
			.filter((field) => field.required)
			.map((field) => field.key);

		// Check if all required fields are filled
		const billingAddress = get(values, 'billing_address', {});
		const shippingAddress = get(values, 'shipping_address', {});

		const missingBillingFields = requiredBillingFields.filter(
			(key) => !billingAddress[key] || billingAddress[key].trim() === ''
		);

		const missingShippingFields = requiredShippingFields.filter(
			(key) => !shippingAddress[key] || shippingAddress[key].trim() === ''
		);
		try {
			// If there are missing required fields, show error and return
			if (
				missingBillingFields.length > 0 ||
				(isShippingEnabled && missingShippingFields.length > 0)
			) {
				Object.values(formsRef.current).forEach((form) => {
					form?.click();
				});
				throw new Error(
					__('Please fill in all required address fields', 'sublium-subscriptions-for-woocommerce')
				);
			}
			setSaving(true);
			const args = ['POST', value];
			args[5] = 'wc/v3/sublium-subscriptions';
			const res = await apiService(`/${id}`, ...args);
			hasUpdated.current = true;
			setHasUnsavedChanges(false);
			setCurrentSubscription(res.item);
			fetchTimeline();
			showSnackbar(__('Subscription updated', 'sublium-subscriptions-for-woocommerce'));
			if (needFetch) {
				fetchCurrentSubscription(id);
			}
			dataChanged.current = {};
			setSaving(false);
		} catch (e) {
			console.log(e);
			showSnackbar(e.message, true);
			setSaving(false);
			throw new Error(e.message);
		}
	};

	const updateCartDataOnAddressChange = useCallback(
		debounce(refreshCartData, 500),
		[]
	);

	const renderAddressFields = (key = 'shipping_address') => (
		<Form
			initialValues={get(values, key, {}) || {}}
			onSubmit={() => {}}
			ref={(val) => {
				formsRef.current[key] = val;
			}}
			className="fk-w-full"
			fields={filter(
				key === 'shipping_address'
					? get(data, 'billing_field_schema', [])
					: get(data, 'shipping_field_schema', []),
				({ key }) => !['phone', 'email'].includes(key)
			)}
			onChange={(val) => {
				updateKeyValue(key, val);
				updateCartDataOnAddressChange({ [key]: val });
			}}
			isSaving={false}
		/>
	);

	const renderScheduleSection = () => (
		<div className="fk-subscription-edit__schedule">
			<div className="fk-flex fk-g8 fk-pb-8 fk-border-bottom-1 fk-w-full fk-heading-3">
				<span className="fk-flex fk-center fk-p-4 fk-w-28 fk-h-28 fk-br-round fk-bg-grey">
					<SVGIcon icon="timeline" size="20" />
				</span>
				{__('Schedule', 'sublium-subscriptions-for-woocommerce')}
			</div>
			{subscriptionType !== 3 && (
				<>
					{subscriptionType === 3 ? (
						<TextControl
							label={__('Installment Count', 'sublium-subscriptions-for-woocommerce')}
							onChange={(val) =>
								updateKeyValue('billing_length', val)
							}
							value={get(values, 'billing_length')}
							type="number"
							min="1"
							allowDecimal={false}
						/>
					) : (
						<TextControl
							label={__('Frequency', 'sublium-subscriptions-for-woocommerce')}
							onChange={(val) =>
								updateKeyValue('billing_frequency', val)
							}
							value={get(values, 'billing_frequency')}
							type="number"
							min="1"
							allowDecimal={false}
						/>
					)}
					<SelectControl
						label={__('Interval', 'sublium-subscriptions-for-woocommerce')}
						selected={get(values, 'billing_interval')}
						options={intervals}
						onChange={(val) =>
							updateKeyValue('billing_interval', val)
						}
					/>
				</>
			)}
			<div className="fk-w-full">
				<DateTimeSelect
					label={__('Upcoming Order', 'sublium-subscriptions-for-woocommerce')}
					className="fk-w-full"
					value={get(values, 'next_payment', '')}
					onChange={(val) => updateValue({ next_payment: val })}
					invalidDate={'isBefore'}
				/>
				<div className="fk-input-helptext">
					{__(
						'You can reschedule upcoming order to a new date. Order will be processed on specific date.',
						'sublium-subscriptions-for-woocommerce'
					)}
				</div>
			</div>
			{subscriptionType !== 3 && (
				<>
					<RadioControl
						options={[
							{
								key: 'never',
								label: __('Never', 'sublium-subscriptions-for-woocommerce'),
							},
							{
								key: 'specific_date',
								label: __('On Specific Date', 'sublium-subscriptions-for-woocommerce'),
							},
						]}
						label={__('Subscription Ends on', 'sublium-subscriptions-for-woocommerce')}
						inline={true}
						value={
							!isEmpty(get(values, 'end_on'))
								? 'specific_date'
								: 'never'
						}
						onChange={(val) =>
							updateKeyValue(
								'end_on',
								val === 'never'
									? ''
									: get(values, 'end_on') ||
											moment().format(
												'YYYY-MM-DD hh:mm:ss'
											)
							)
						}
						className="fk-w-full"
					/>
					{!isEmpty(get(values, 'end_on')) && (
						<div className="fk-w-full">
							<DateTimeSelect
								label={__('Date', 'sublium-subscriptions-for-woocommerce')}
								className="fk-w-full"
								value={get(values, 'end_on', '')}
								onChange={(val) => updateValue({ end_on: val })}
								invalidDate={'isBefore'}
							/>
							<div className="fk-input-helptext">
								{__(
									'Subscription will remain active until the selected end date. After this date, no further payments will be charged.',
									'sublium-subscriptions-for-woocommerce'
								)}
							</div>
						</div>
					)}
				</>
			)}
		</div>
	);

	// const renderFreeTrialSection = () => {
	// 	const isTrialing = SUBSCRIPTION_STATUS.TRIALING === parseInt(get(values, 'status', ''));

	// 	if( ! isTrialing ) {
	// 		return null;
	// 	}

	// 	const freeTrailEnd = get(values, 'next_payment', '');

	// 	if (isEmpty(freeTrailEnd) || !moment(freeTrailEnd).isValid()) {
	// 		return null;
	// 	}

	// 	return (
	// 		<div className="fk-subscription-edit__free-trial fk-mt-36">
	// 			<div className="fk-flex fk-g8 fk-pb-8 fk-border-bottom-1 fk-w-full fk-heading-3 fk-mb-16">
	// 				{__('Free Trial', 'sublium-subscriptions-for-woocommerce')}
	// 			</div>
	// 			<DateTimeSelect
	// 				label={__('Ends on', 'sublium-subscriptions-for-woocommerce')}
	// 				className="fk-w-full"
	// 				value={freeTrailEnd}
	// 				onChange={(val) => updateValue({ next_payment: val })}
	// 				disabled={moment(prevFreeTrialEnd.current).isBefore(moment())}
	// 				invalidDate={'isBefore'}
	// 			/>
	// 			<div className="fk-text-light fk-text-7 fk-mt-8">
	// 				{moment(freeTrailEnd).isBefore(moment())
	// 					? __(
	// 							'This subscription free trial has expired',
	// 							'sublium-subscriptions-for-woocommerce'
	// 						)
	// 					: sprintf(
	// 							/* translators: %s: number of days */
	// 							__(
	// 								'This subscription has %s days of trial remaining.',
	// 								'sublium-subscriptions-for-woocommerce'
	// 							),
	// 							moment(freeTrailEnd).diff(moment(), 'days')
	// 						)}
	// 			</div>
	// 		</div>
	// 	);
	// };

	const renderSubscriberDetails = () => (
		<div className="fk-subscription-edit__subscriber-details">
			<div className="fk-flex fk-g8 fk-pb-8 fk-border-bottom-1 fk-w-full fk-heading-3">
				<span className="fk-flex fk-center fk-p-4 fk-w-28 fk-h-28 fk-br-round fk-bg-grey-2">
					<SVGIcon icon="user" size="20" />
				</span>
				{__('Subscriber Details', 'sublium-subscriptions-for-woocommerce')}
			</div>

			{get(values, 'contact_data.id') ? (
				<div className="fk-w-full fk-flex fk-g8 fk-heading-3">
					{`${get(values, 'contact_data.name', '-')} (${get(values, 'contact_data.email', '-')})`}
					<a
						href={`user-edit.php?user_id=${get(values, 'contact_data.id')}`}
						target={'_blank'}
						className={'fk-link'}
						rel="noreferrer noopener"
					>
						{__('View User', 'sublium-subscriptions-for-woocommerce')}
					</a>
				</div>
			) : null}
			<Form
				initialValues={get(values, 'billing_address', {}) || {}}
				onSubmit={() => {}}
				className="fk-w-full"
				fields={filter(
					get(data, 'billing_field_schema', []),
					({ key }) => ['email', 'phone'].includes(key)
				)
					.sort((a, b) =>
						a.key === 'email' ? -1 : b.key === 'email' ? 1 : 0
					)
					.map((field) =>
						field.key === 'phone'
							? { ...field, type: 'text' }
							: field
					)}
				onChange={(val) => {
					updateKeyValue('billing_address', val);
					if (!isValidEmail(val.email)) {
						return;
					}
					updateCartDataOnAddressChange({ billing_address: val });
				}}
				ref={(val) => {
					formsRef.current.billing_address2 = val;
				}}
				isSaving={false}
			/>
		</div>
	);

	const isShippingEnabled =
		get(sublium_app_data, 'shipping_enabled') !== '0' &&
		get(data, 'need_shipping', false);

	const renderShippingDetails = () => (
		<div className="fk-subscription-edit__shipping-details fk-mt-36">
			{isShippingEnabled && (
				<>
					<div className="fk-flex fk-g8 fk-pb-8 fk-border-bottom-1 fk-w-full fk-heading-3">
						<span className="fk-flex fk-center fk-p-4 fk-w-28 fk-h-28 fk-br-round fk-bg-grey-2">
							<SVGIcon icon="shipment" size="20" />
						</span>
						{__('Shipping Details', 'sublium-subscriptions-for-woocommerce')}
					</div>
					{renderAddressFields('shipping_address')}
				</>
			)}
			{/*<FkCheckbox*/}
			{/*	checked={!isEmpty(get(values, 'billing_address'))}*/}
			{/*	label={__(*/}
			{/*		'Use a different billing address',*/}
			{/*		'sublium-subscriptions-for-woocommerce'*/}
			{/*	)}*/}
			{/*	onChange={() => {}}*/}
			{/*/>*/}
			<div className="fk-flex fk-g8 fk-pb-8 fk-border-bottom-1 fk-w-full fk-heading-3">
				<span className="fk-flex fk-center fk-p-4 fk-w-28 fk-h-28 fk-br-round fk-bg-grey-2">
					<SVGIcon icon="contact" size="24" />
				</span>
				{__('Billing Details', 'sublium-subscriptions-for-woocommerce')}
			</div>
			{!isEmpty(get(values, 'billing_address')) &&
				renderAddressFields('billing_address')}
		</div>
	);
	const sliderRef = useRef(null);

	const shippingEmpty =
		get(data, 'need_shipping') &&
		isEmpty(get(data, 'shipping.chosen_methods[0]'));

	const disableUpdate =
		!hasUnsavedChanges || isSaving || isLoading || shippingEmpty;

	return (
		<Slider
			isOpen={true}
			onRequestClose={() => onRequestClose(hasUpdated.current)}
			direction="rtl"
			title={
				<div className="fk-flex fk-g16">
					<Button
						type="no-style"
						onClick={() => sliderRef?.current?.close?.click()}
					>
						<SVGIcon icon="arrow-left" />
					</Button>
					{__('Edit Subscription', 'sublium-subscriptions-for-woocommerce')}
				</div>
			}
			isDismissible={false}
			disabledSlideOut={hasUnsavedChanges}
			headerActions={
				<Button
					type="primary"
					onClick={() => onUpdate(dataToSave)}
					disabled={disableUpdate}
					isLoading={isSaving}
				>
					{__('Update', 'sublium-subscriptions-for-woocommerce')}
				</Button>
			}
			className="fk-subscription-edit"
			ref={sliderRef}
		>
			{isLoading ? (
				<SubscriptionEditPlaceholder />
			) : (
				<>
					{shippingEmpty && (
						<Notice
							status="error"
							text={__(
								'Please select a shipping method',
								'sublium-subscriptions-for-woocommerce'
							)}
							isdismissable={false}
						/>
					)}
					<div className="fk-p-24">
						{renderScheduleSection()}
						<Cart
							data={data}
							values={values}
							setdata={setdata}
							onUpdate={refreshCartData}
							isRefreshing={isRefreshing}
						/>
						{/* {renderFreeTrialSection()} */}
					</div>
					<div className="fk-subscription-edit__right fk-p-24">
						{renderSubscriberDetails()}
						{renderShippingDetails()}
					</div>
				</>
			)}
		</Slider>
	);
};

export default EditSubscription;
