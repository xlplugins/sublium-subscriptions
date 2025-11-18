/**
 * External dependencies
 */
import { noop, isEmpty, get, isArray } from 'lodash';
import classnames from 'classnames';

/**
 * Wordpress dependencies
 */
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import ColorIndicator from '../color-indicator';
import Dropdown from '../dropdown';
import ColorPicker from './color-picker';
import ColorPalette from '../color-palette';
import './style.scss';
import Button from '../button';

const defaultColors = [
	{
		name: __('Black', 'sublium-subscriptions-for-woocommerce'),
		slug: 'black',
		color: '#000000',
	},
	{
		name: __('Cyan bluish gray', 'sublium-subscriptions-for-woocommerce'),
		slug: 'cyan-bluish-gray',
		color: '#abb8c3',
	},
	{
		name: __('White', 'sublium-subscriptions-for-woocommerce'),
		slug: 'white',
		color: '#ffffff',
	},
	{
		name: __('Pale pink', 'sublium-subscriptions-for-woocommerce'),
		slug: 'pale-pink',
		color: '#f78da7',
	},
	{
		name: __('Vivid red', 'sublium-subscriptions-for-woocommerce'),
		slug: 'vivid-red',
		color: '#cf2e2e',
	},
	{
		name: __('Luminous vivid orange', 'sublium-subscriptions-for-woocommerce'),
		slug: 'luminous-vivid-orange',
		color: '#ff6900',
	},
	{
		name: __('Luminous vivid amber', 'sublium-subscriptions-for-woocommerce'),
		slug: 'luminous-vivid-amber',
		color: '#fcb900',
	},
	{
		name: __('Light green cyan', 'sublium-subscriptions-for-woocommerce'),
		slug: 'light-green-cyan',
		color: '#7bdcb5',
	},
	{
		name: __('Vivid green cyan', 'sublium-subscriptions-for-woocommerce'),
		slug: 'vivid-green-cyan',
		color: '#00d084',
	},
	{
		name: __('Pale cyan blue', 'sublium-subscriptions-for-woocommerce'),
		slug: 'pale-cyan-blue',
		color: '#8ed1fc',
	},
	{
		name: __('Vivid cyan blue', 'sublium-subscriptions-for-woocommerce'),
		slug: 'vivid-cyan-blue',
		color: '#236fa1',
	},
	{
		name: __('Vivid purple', 'sublium-subscriptions-for-woocommerce'),
		slug: 'vivid-purple',
		color: '#9b51e0',
	},
];

export const ColorPopover = ({
	value,
	onClose,
	onChange,
	id,
	defaultValue,
	onSave,
	onDelete,
	onReset: reset,
	brandColors,
	position = 'top right',
	children,
	className,
}) => {
	const onChangeComplete = (value) => {
		onChange(value, { id });
	};
	const onReset = () => {
		if (reset) {
			reset();
		} else {
			onChange(defaultValue, { id });
		}
	};

	return (
		<Dropdown
			contentClassName={classnames('fk-color-picker-popover', className)}
			popoverProps={{ focusOnMount: true }}
			positions={['bottom', 'top', 'left', 'right']}
			align="end"
			renderToggle={children}
			renderContent={() => (
				<div>
					<ColorPicker
						color={value}
						onChangeComplete={onChangeComplete}
						disableAlpha
						onSave={onSave}
						onDelete={onDelete}
					/>
					{!isEmpty(brandColors) && (
						<ColorPalette
							title={__('Brand Colors', 'sublium-subscriptions-for-woocommerce')}
							disableCustomColors={false}
							colors={brandColors}
							clearable={false}
							onChange={onChange}
							value={value}
						/>
					)}
					<ColorPalette
						title={__('Standard Colors', 'sublium-subscriptions-for-woocommerce')}
						disableCustomColors={false}
						colors={defaultColors}
						clearable={false}
						onChange={(val) => {
							if (val) {
								onChange(val);
							}
						}}
						value={value}
						className="fk-p-16"
					/>
				</div>
			)}
		/>
	);
};

export default function FkColorPicker({
	label = '',
	id = '',
	value: colorVal,
	onChange = noop,
	className,
	style = {},
	defaultValue,
	reset = true,
	hasHover = false,
	hoverLabel = __('Hover', 'sublium-subscriptions-for-woocommerce'),
	hoverVal = '',
	indicator = null,
}) {
	/** Generate Unique ID for each ColorPicker Component */
	const [mode, setMode] = useState(0);

	const value = hasHover
		? !isArray(colorVal)
			? [colorVal, hoverVal]
			: colorVal
		: colorVal;

	const onChangeComplete = (newVal) => {
		if (hasHover) {
			const val = value;
			val[mode] = newVal;
			onChange(val, { id });
			return;
		}
		onChange(newVal, { id });
	};

	const currentValue = hasHover ? value[mode] : value;

	return (
		<div className={classnames('fk-color-picker', className)} style={style}>
			<div className="fk-flex fk-space-between">
				{
					/** Label For ColorPicker */
					label && (
						<span
							className={
								'fk-display-flex fk-label-wrapper fk-flex-start fk-g4'
							}
						>
							<label className="components-label fk-color-picker-label">
								{label}
							</label>
						</span>
					)
				}
				{hasHover && (
					<div className="fk-color-picker-modes fk-flex fk-flex-end fk-border-1 fk-br-8">
						<Button
							className={classnames({
								'is-selected': mode === 0,
							})}
							onClick={() => setMode(0)}
						>
							{__('Default', 'sublium-subscriptions-for-woocommerce')}
						</Button>
						<Button
							className={classnames({
								'is-selected': mode === 1,
							})}
							onClick={() => setMode(1)}
						>
							{hoverLabel}
						</Button>
					</div>
				)}
			</div>

			<div className="fk-color-picker-field-inner">
				<ColorPopover
					{...{
						value: currentValue,
						onChange: onChangeComplete,
						id,
						defaultValue,
						brandColors: getBrandColors(),
					}}
					key={`color-popover-${mode}`}
				>
					{({ onToggle }) => (
						<span
							className="fk-color-indicator-wrap"
							onClick={() => onToggle()}
						>
							{indicator || (
								<>
									<ColorIndicator colorValue={currentValue} />
									<span className="indicator-text">
										{!isEmpty(currentValue)
											? currentValue.slice(0, 7)
											: 'Select'}
									</span>
								</>
							)}
						</span>
					)}
				</ColorPopover>
				{/* {reset && (
					<span
						className="fk-color-reset"
						onClick={onReset}
						aria-label={__(
							'Reset to default',
							'sublium-subscriptions-for-woocommerce'
						)}
					>
						<SVGIcon icon={'retry'} size={16} />
					</span>
				)} */}
			</div>
		</div>
	);
}

const getBrandColors = () => {
	return get(
		sublium_app_data,
		`sublium_global_block_editor_setting.setting.colorPalette`,
		[]
	);
};
