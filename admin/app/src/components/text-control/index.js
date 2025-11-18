/* eslint-disable jsx-a11y/label-has-associated-control */
/**
 * External dependencies
 */
import classNames from 'classnames';
import { isString } from 'lodash';

/**
 * WordPress dependencies
 */
import { useCallback, useState, useEffect } from '@wordpress/element';
import { sprintf, __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { decodeEntities } from '../utils';
import './style.scss';

const TextControl = (props) => {
	const {
		type = 'text',
		value = '',
		label = '',
		className = '',
		hideLabelFromVision = false,
		placeholder = 'Type here...',
		helptext,
		onChange = () => {},
		error = '',
		disabled = false,
		prefix = '',
		suffix = '',
		autoComplete = false,
		icon = '',
		iconPosition = 'left',
		inline = false,
		required = false,
		class: _,
		handleBlur = () => {},
		min,
		max,
		customElement,
		allowDecimal = true,
		showMinMaxError = false,
		...extraProps
	} = props;

	const [minMaxError, setMinMaxError] = useState('');

	// Clear min/max error when value changes and is within bounds
	useEffect(() => {
		if (
			type === 'number' &&
			showMinMaxError &&
			value !== '' &&
			value !== '-'
		) {
			const numValue = allowDecimal ? parseFloat(value) : parseInt(value);
			if (!isNaN(numValue)) {
				const isValid =
					(min === undefined || numValue >= min) &&
					(max === undefined || numValue <= max);
				if (isValid) {
					setMinMaxError('');
				}
			}
		}
	}, [value]);

	const validateMinMax = useCallback(
		(currentValue) => {
			if (
				type !== 'number' ||
				currentValue === '' ||
				currentValue === '-'
			) {
				setMinMaxError('');
				return;
			}

			// Parse the value based on allowDecimal setting
			let numValue = allowDecimal
				? parseFloat(currentValue)
				: parseInt(currentValue);

			// Only validate if we have a valid number
			if (!isNaN(numValue)) {
				let finalValue = numValue;

				// Round to 2 decimal places if decimal is allowed
				if (allowDecimal) {
					finalValue = Math.round(finalValue * 100) / 100;
				}

			// Check min/max constraints
			if (min !== undefined && finalValue < min) {
				if (showMinMaxError) {
					setMinMaxError(
						sprintf(
							__('Please enter a minimum value of %s', 'sublium-subscriptions-for-woocommerce'),
							min
						)
					);
					return;
				}
				finalValue = min;
			} else if (max !== undefined && finalValue > max) {
				if (showMinMaxError) {
					setMinMaxError(
						sprintf(
							__('Please enter a maximum value of %s', 'sublium-subscriptions-for-woocommerce'),
							max
						)
					);
					return;
				}
				finalValue = max;
			} else {
				setMinMaxError('');
			}
				onChange(finalValue);
			}
		},
		[onChange]
	);

	return (
		<div
			className={classNames('fk-text-control-wrap', className, {
				'fk-input-error': error || minMaxError,
				'fk-inline-wrap': inline,
			})}
		>
			{label && hideLabelFromVision !== true ? (
				<span
					className={
						'fk-display-flex fk-label-wrapper fk-flex-start fk-g4'
					}
				>
					<label>{label}</label>
				</span>
			) : (
				''
			)}
			<div className="fk_w_full fk-input-wrapper">
				<div
					className={classNames('fk-text-control-inline', {
						'fk-with-prefix': !!prefix,
						'fk-with-suffix': !!suffix,
						[`fk-input-icon-${iconPosition}`]: !!icon,
					})}
				>
					{prefix && (
						<span
							className={classNames(
								'fk-text-control fk-text-control-prefix',
								{
									'is-custom': !isString(prefix),
								}
							)}
						>
							{decodeEntities(prefix)}
						</span>
					)}

					{icon && (
						<div className="fk-text-control-with-icon">
							{iconPosition === 'left' && (
								<span className="fk-input-icon fk-input-icon-left">
									{icon}
								</span>
							)}

							{iconPosition === 'right' && (
								<span className="fk-input-icon fk-input-icon-right">
									{icon}
								</span>
							)}
						</div>
					)}

					<input
						type={type}
						value={value}
						className={classNames({
							'fk-i-suffix': !!suffix,
							'fk-i-prefix': !!prefix,
						})}
						placeholder={placeholder}
						onChange={(e) => {
							const inputValue = e.target.value;
							onChange(inputValue);
						}}
						disabled={disabled}
						onKeyDown={(e) => {
							// Prevent +, -, e characters in number inputs
							if (type === 'number') {
								if (
									[
										'e',
										'E',
										'+',
										'-',
										...(!allowDecimal ? ['.'] : []),
									].includes(e.key)
								) {
									e.preventDefault();
								}
							}
						}}
						onBlur={(e) => {
							validateMinMax(value);
							handleBlur();
						}}
						min={0}
						max={max}
						step={type === 'number' && !allowDecimal ? '1' : 'any'}
						autoComplete={autoComplete ? 'on' : 'off'}
						{...extraProps}
					/>

					{suffix && (
						<span
							className={classNames(
								'fk-text-control fk-text-control-suffix',
								{
									'is-custom': !isString(suffix),
								}
							)}
						>
							{decodeEntities(suffix)}
						</span>
					)}
					{customElement}
				</div>
				{((error && error.trim()) ||
					(minMaxError && minMaxError.trim())) && (
						<p className="fk-input-error">{error || minMaxError}</p>
					)}
				{helptext && <p className="fk-input-helptext">{helptext}</p>}
			</div>
		</div>
	);
};

export default TextControl;
