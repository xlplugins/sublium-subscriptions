const getActivitySampleData = (count = 25) => {
	const now = new Date();

	const pad = (n) => String(n).padStart(2, '0');
	const formatDateTime = (date) => {
		const y = date.getFullYear();
		const m = pad(date.getMonth() + 1);
		const d = pad(date.getDate());
		const hh = pad(date.getHours());
		const mm = pad(date.getMinutes());
		const ss = pad(date.getSeconds());
		return `${y}-${m}-${d} ${hh}:${mm}:${ss}`;
	};

	const pick = (arr) => arr[Math.floor(Math.random() * arr.length)];
	const range = (n) => Array.from({ length: n }, (_, i) => i);

	const userTypes = [
		{ id: '1', label: 'Customer', contactFromItem: true },
		{ id: '2', label: 'Admin', contactFromItem: true },
		{ id: '3', label: 'System', contactFromItem: false },
	];

	const actions = [
		// subscriptions
		{ id: '1', action_text: 'Subscription Created', object_type: '0' },
		{ id: '5', action_text: 'Status Updated', object_type: '1' },
		{
			id: '11',
			action_text: 'Subscription Manually Ordered',
			object_type: '0',
		},
		// renewals
		{
			id: '15',
			action_text: 'Renewal Payment Processed',
			object_type: '17',
		},
		{ id: '17', action_text: 'Renewal Completed', object_type: '15' },
	];

	const statusLabels = {
		1: 'Pending',
		3: 'Active',
		7: 'Paused',
		9: 'Cancelled',
		10: 'Pending Cancellation',
	};

	const makeMoney = (min, max) => {
		const amount = (Math.random() * (max - min) + min).toFixed(2);
		return `<span class="woocommerce-Price-amount amount"><bdi><span class="woocommerce-Price-currencySymbol">&#36;</span>${amount}</bdi></span>`;
	};

	const lastId = 1000 + Math.floor(Math.random() * 900);

	const items = range(count).map((i) => {
		const id = String(lastId + i);
		const subId = String(1 + Math.floor(Math.random() * 30));
		const custId = String(1 + Math.floor(Math.random() * 12));
		const action = pick(actions);
		const user = pick(userTypes);

		const created = new Date(
			now.getTime() - Math.floor(Math.random() * 14 * 24 * 60 * 60 * 1000)
		);
		const createdAt = formatDateTime(created);
		const createdAtUtc = formatDateTime(
			new Date(created.getTime() - created.getTimezoneOffset() * 60000)
		);

		const oldValKey = pick(Object.keys(statusLabels));
		const newValKey = pick(Object.keys(statusLabels));

		const names = ['John Doe', 'Jane Smith', 'Alex Johnson'];
		const emails = [
			'test@test.com',
			'user@example.com',
			'admin@example.com',
		];
		const contact = user.contactFromItem
			? { id: Number(custId), name: pick(names), email: pick(emails) }
			: [];

		const subscriber = {
			id: Number(custId),
			name: pick(names),
			email: pick(emails),
		};

		// Build a plausible message based on action
		let data = { msg: 'Activity recorded' };
		if (action.id === '17') {
			data = {
				msg: `Renewal successful. Order #${id} has been created.`,
			};
		} else if (action.id === '15') {
			data = { msg: `Processing payment for renewal order #${id}` };
		} else if (action.id === '11') {
			data = { msg: `Manual order processed successfully. Order #${id}` };
		} else if (action.id === '5') {
			data = { msg: 'Status updated' };
		} else if (action.id === '1') {
			data = { msg: `Sublium Subscription created for Order - ${id}` };
		}

		// Some actions get rich message amounts
		if (action.id === '17' || action.id === '15') {
			data = {
				msg:
					action.id === '17'
						? `Renewal successful. Order #${id} has been created.`
						: `Payment successful for order #${id}. Amount: ${makeMoney(15, 300)}. Transaction ID: ch_${Math.random()
								.toString(36)
								.slice(2, 10)}`,
			};
		}

		return {
			id,
			subscription_id: subId,
			user_id: user.id,
			action: action.id,
			object_id: id,
			object_type: action.object_type,
			created_at: createdAt,
			created_at_utc: createdAtUtc,
			old_value: oldValKey,
			new_value: newValKey,
			status: '1',
			data,
			user_type: user.id,
			cust_id: custId,
			activity_text: `${action.action_text} by #${user.id}`,
			action_text: action.action_text,
			user_type_label: user.label,
			old_value_label: statusLabels[oldValKey],
			new_value_label: statusLabels[newValKey],
			contact,
			subscriber,
		};
	});

	return {
		items,
		total: count,
		limit: String(count),
		offset: '0',
		filterList: [
			{
				type: 'sticky',
				rules: [
					{
						slug: 'action',
						title: 'Action Type',
						type: 'select',
						op_label: 'Type',
						val_label: 'Action',
						required: ['rule', 'data'],
						readable_text: '{{value /}}',
						operators: {
							subscriptions: 'Subscriptions',
							frequency_and_schedule: 'Frequency and Schedule',
							address: 'Address',
							product: 'Product',
							coupon: 'Coupon',
							shipping: 'Shipping',
							renewals: 'Renewals',
							payments: 'Payments',
						},
						rule_dependent: true,
						options: {
							subscriptions: {
								subscription_created: 'Subscription Created',
								subscription_status_changed:
									'Subscription Status Changed',
								manual_note: 'Manual Note',
								manual_order: 'Manual Order',
							},
							frequency_and_schedule: {
								frequency_changed: 'Frequency Changed',
								interval_changed: 'Interval Changed',
								installment_changed: 'Installment Updated',
								next_payment_date_changed: 'Next Payment Date',
								trial_date_changed: 'Trial',
							},
							address: {
								billing_address_changed:
									'Billing Address Changed',
								shipping_address_changed:
									'Shipping Address Changed',
							},
							product: {
								product_added: 'Added',
								product_removed: ' Removed',
								product_price_changed: 'Price Changed',
								product_quantity_changed: 'Quantity Changed',
								product_swapped: 'Swapped',
							},
							coupon: {
								coupon_added: 'Added',
								coupon_removed: 'Removed',
							},
							shipping: {
								shipping_method_updated: 'Method Updated',
							},
							renewals: {
								renewal_order_created: 'Order Created',
								payment_processing_error:
									'Payment Processing Error',
								renewal_successful: 'Successful',
								validation_error: 'Validation Error',
							},
							payments: {
								retry_payment_failed: 'Retry Payment Failed',
								payment_pending_orders:
									'Payment Pending for Orders',
								payment_authentication_required:
									'Payment Authentication Required for Orders, Transaction IDs',
							},
						},
					},
					{
						slug: 'created_at',
						title: 'Date Created',
						type: 'date-range',
						op_label: 'Date Created',
						required: ['rule', 'data'],
						readable_text: '{{value /}}',
					},
					{
						slug: 'user_id',
						title: 'Activity By',
						type: 'select',
						required: [],
						readable_text: '{{rule /}} {{value /}}',
						options: {
							1: 'Admin User',
							2: 'Jane Doe',
							3: 'jane.doe@example.com',
							4: 'John Smith',
							5: 'Sample User',
							6: 'Alice Example',
							7: 'Bob Test',
							8: 'Charlie Demo',
							9: 'Test User',
						},
						val_label: 'User',
						op_label: 'Role',
						operators: [
							'Other',
							'Customer',
							'Admin',
							'System',
							'FKA',
						],
						data_toggler: {
							operator: '===',
							value: [2, 1, '2', '1'],
						},
					},
				],
			},
		],
	};
};

export default getActivitySampleData;

