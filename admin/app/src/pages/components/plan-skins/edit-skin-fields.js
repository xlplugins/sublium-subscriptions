import { __ } from '@wordpress/i18n';

const generalFields = [
	{
		type: 'accordion',
		key: 'accordion',
		items: [
			{
				key: 'genral',
				label: __('General', 'sublium-subscriptions-for-woocommerce'),
				fields: [
					{
						type: 'toggle',
						key: 'enable_heading',
						label: __('Enable Heading', 'sublium-subscriptions-for-woocommerce'),
					},
					{
						type: 'input',
						key: 'heading_text',
						label: __('Heading Text', 'sublium-subscriptions-for-woocommerce'),
					},
					{
						type: 'select',
						key: 'heading_position',
						label: __('Heading Position', 'sublium-subscriptions-for-woocommerce'),
						options: [
							{
								key: 'oustside_layout',
								label: __(
									'Outside Layout',
									'sublium-subscriptions-for-woocommerce'
								),
							},
							{
								key: 'inside_layout',
								label: __(
									'Inside Layout',
									'sublium-subscriptions-for-woocommerce'
								),
							},
						],
					},
					{
						type: 'input',
						key: 'plan_frequency_text',
						label: __('Plan Frequency Text', 'sublium-subscriptions-for-woocommerce'),
					},
				],
			},
			{
				key: 'subscription_message_general',
				label: __('Subscription Message', 'sublium-subscriptions-for-woocommerce'),
				fields: [
					{
						type: 'toggle',
						key: 'enable_subscription_heading',
						label: __('Enable Heading', 'sublium-subscriptions-for-woocommerce'),
					},
					{
						type: 'input',
						key: 'subscription_heading_text',
						label: __('Heading Text', 'sublium-subscriptions-for-woocommerce'),
						hint: __(
							'Use merge tag {{plan_name}}, {{plan_frequency}}',
							'sublium-subscriptions-for-woocommerce'
						),
					},
					{
						type: 'textarea',
						key: 'description',
						label: __(
							'Description (optional)',
							'sublium-subscriptions-for-woocommerce'
						),
						hint: __(
							'Use merge tag {{plan_name}}, {{plan_frequency}}',
							'sublium-subscriptions-for-woocommerce'
						),
					},
				],
			},
		],
	},
];

const styleFields = [
	{
		type: 'accordion',
		key: 'accordion',
		items: [
			{
				key: 'layout',
				label: __('Layout', 'sublium-subscriptions-for-woocommerce'),
				fields: [
					{
						type: 'color',
						key: 'layout_background',
						label: __('Background', 'sublium-subscriptions-for-woocommerce'),
					},
					{
						type: 'dimension-control',
						key: 'layout_padding',
						label: __('Padding', 'sublium-subscriptions-for-woocommerce'),
					},
					{
						type: 'dimension-control',
						key: 'layout_border_width',
						label: __('Border Width', 'sublium-subscriptions-for-woocommerce'),
					},
					{
						type: 'select',
						key: 'layout_border_style',
						label: __('Border Style', 'sublium-subscriptions-for-woocommerce'),
						options: [
							{
								key: 'solid',
								label: __('Solid', 'sublium-subscriptions-for-woocommerce'),
							},
							{
								key: 'dashed',
								label: __('Dashed', 'sublium-subscriptions-for-woocommerce'),
							},
							{
								key: 'dotted',
								label: __('Dotted', 'sublium-subscriptions-for-woocommerce'),
							},
						],
					},
					{
						type: 'color',
						key: 'layout_border_color',
						label: __('Border Color', 'sublium-subscriptions-for-woocommerce'),
					},
					{
						type: 'number',
						key: 'layout_border_radius',
						label: __('Border Radius', 'sublium-subscriptions-for-woocommerce'),
						min: 0,
					},
				],
			},
			{
				key: 'plan',
				label: __('Plan', 'sublium-subscriptions-for-woocommerce'),
				fields: [
					{
						type: 'color',
						key: 'plan_background',
						label: __('Background', 'sublium-subscriptions-for-woocommerce'),
						hasHover: true,
						hoverLabel: __('Active & Hover', 'sublium-subscriptions-for-woocommerce'),
					},
					{
						type: 'dimension-control',
						key: 'plan_padding',
						label: __('Padding', 'sublium-subscriptions-for-woocommerce'),
					},
					{
						type: 'dimension-control',
						key: 'plan_border_width',
						label: __('Border Width', 'sublium-subscriptions-for-woocommerce'),
					},
					{
						type: 'select',
						key: 'plan_border_style',
						label: __('Border Style', 'sublium-subscriptions-for-woocommerce'),
						options: [
							{
								key: 'solid',
								label: __('Solid', 'sublium-subscriptions-for-woocommerce'),
							},
							{
								key: 'dashed',
								label: __('Dashed', 'sublium-subscriptions-for-woocommerce'),
							},
							{
								key: 'dotted',
								label: __('Dotted', 'sublium-subscriptions-for-woocommerce'),
							},
						],
					},
					{
						type: 'color',
						key: 'plan_border_color',
						label: __('Border Color', 'sublium-subscriptions-for-woocommerce'),
					},
					{
						type: 'color',
						key: 'plan_text_color',
						label: __('Text Color', 'sublium-subscriptions-for-woocommerce'),
						hasHover: true,
						hoverLabel: __('Active & Hover', 'sublium-subscriptions-for-woocommerce'),
					},
					{
						type: 'number',
						key: 'plan_border_radius',
						label: __('Border Radius', 'sublium-subscriptions-for-woocommerce'),
						min: 0,
					},
				],
			},
			{
				key: 'typography',
				label: __('Typography', 'sublium-subscriptions-for-woocommerce'),
				fields: [
					{
						type: 'select',
						key: 'font_family',
						label: __('Font Family', 'sublium-subscriptions-for-woocommerce'),
						options: [{ key: 'arial', label: 'Arial' }],
					},
					{
						type: 'number',
						key: 'regular_font_size',
						label: __('Regular Font Size', 'sublium-subscriptions-for-woocommerce'),
						min: 0,
					},
					{
						type: 'number',
						key: 'heading_font_size',
						label: __('Heading Font Size', 'sublium-subscriptions-for-woocommerce'),
						min: 0,
					},
					{
						type: 'color',
						key: 'text_color',
						label: __('Text Color', 'sublium-subscriptions-for-woocommerce'),
					},
				],
			},
			{
				key: 'radio_and_dropdown',
				label: __('Radio and Dropdown', 'sublium-subscriptions-for-woocommerce'),
				fields: [
					{
						type: 'color',
						key: 'radio_outline_color',
						label: __('Radio Outline Color', 'sublium-subscriptions-for-woocommerce'),
					},
					{
						type: 'color',
						key: 'radio_fill_color',
						label: __('Radio Fill Color', 'sublium-subscriptions-for-woocommerce'),
					},
					{
						type: 'color',
						key: 'dropdown_background',
						label: __('Dropdown Background', 'sublium-subscriptions-for-woocommerce'),
					},
					{
						type: 'dimension-control',
						key: 'dropdown_padding',
						label: __('Dropdown Padding', 'sublium-subscriptions-for-woocommerce'),
					},
					{
						type: 'dimension-control',
						key: 'dropdown_border_width',
						label: __(
							'Dropdown Border Width',
							'sublium-subscriptions-for-woocommerce'
						),
					},
					{
						type: 'select',
						key: 'dropdown_border_style',
						label: __(
							'Dropdown Border Style',
							'sublium-subscriptions-for-woocommerce'
						),
						options: [
							{
								key: 'solid',
								label: __('Solid', 'sublium-subscriptions-for-woocommerce'),
							},
							{
								key: 'dashed',
								label: __('Dashed', 'sublium-subscriptions-for-woocommerce'),
							},
							{
								key: 'dotted',
								label: __('Dotted', 'sublium-subscriptions-for-woocommerce'),
							},
						],
					},
					{
						type: 'color',
						key: 'dropdown_border_color',
						label: __(
							'Dropdown Border Color',
							'sublium-subscriptions-for-woocommerce'
						),
					},
				],
			},
			{
				key: 'recommended_and_save_tags',
				label: __('Recommended & Save Tags', 'sublium-subscriptions-for-woocommerce'),
				fields: [
					{
						type: 'number',
						key: 'tags_font_size',
						label: __('Font Size', 'sublium-subscriptions-for-woocommerce'),
						min: 0,
					},
					{
						type: 'color',
						key: 'recommended_background_color',
						label: __(
							'Recommended Background Color',
							'sublium-subscriptions-for-woocommerce'
						),
					},
					{
						type: 'color',
						key: 'recommended_text_color',
						label: __(
							'Recommended Text Color',
							'sublium-subscriptions-for-woocommerce'
						),
					},
					{
						type: 'color',
						key: 'save_text_color',
						label: __('Save Text Color', 'sublium-subscriptions-for-woocommerce'),
					},
				],
			},
			{
				key: 'subscription_message',
				label: __('Subscription Message', 'sublium-subscriptions-for-woocommerce'),
				fields: [
					{
						type: 'number',
						key: 'subscription_font_size',
						label: __('Font Size', 'sublium-subscriptions-for-woocommerce'),
						min: 0,
					},
					{
						type: 'color',
						key: 'subscription_text_color',
						label: __('Text Color', 'sublium-subscriptions-for-woocommerce'),
					},
				],
			},
			{
				key: 'custom_css',
				label: __('Custom Css', 'sublium-subscriptions-for-woocommerce'),
				fields: [
					{
						type: 'textarea',
						key: 'recommended_text',
						placeholder: __(
							'Enter your custom css here…',
							'sublium-subscriptions-for-woocommerce'
						),
					},
				],
			},
		],
	},
];

const formFields = {
	content: generalFields,
	style: styleFields,
};

export default formFields;
