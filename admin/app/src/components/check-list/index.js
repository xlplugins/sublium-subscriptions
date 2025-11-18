/**
 * External dependencies
 */
import classNames from 'classnames';
import { isArray } from 'lodash';

/**
 * Internal dependencies
 */
import './style.scss';
import FkCheckbox from '../checkbox';

const FkCheckList = ({
	options = [],
	value = [],
	onChange = () => {},
	className = '',
	disabled = false,
	color = '',
	label = '',
	error = false,
	orientation = 'vertical',
	style = 'square',
	allowMultiple = true,
	helptext,
}) => {
	// Ensure value is always an array
	const selectedValues = isArray(value) ? value : [value].filter(Boolean);

	// Handle individual checkbox change
	const handleCheckboxChange = (checked, option) => {
		if (allowMultiple) {
			if (checked) {
				onChange([...selectedValues, option.key]);
			} else {
				onChange(selectedValues.filter((val) => val !== option.key));
			}
		} else {
			onChange(option.key);
		}
	};

	// Check if an option is selected
	const isChecked = (optionValue) => {
		return selectedValues.includes(optionValue);
	};

	return (
		<div
			className={classNames(
				'fk-checklist',
				{
					'has-error': error,
				},
				className
			)}
		>
			{label && <div className="fk-checklist__label">{label}</div>}
			<div
				className={classNames('fk-checklist__options', {
					'is-horizontal': orientation === 'horizontal',
					'is-vertical': orientation === 'vertical',
				})}
			>
				{options.map((option, index) => (
					<FkCheckbox
						key={`checklist-option-${index}`}
						label={option.label}
						checked={isChecked(option.key)}
						onChange={(checked) =>
							handleCheckboxChange(checked, option)
						}
						disabled={disabled || option.disabled}
						color={color}
						error={error}
						tooltipmsg={option.tooltip || ''}
						style={style}
					/>
				))}
			</div>
			{error && <p className="fk-input-error">{error}</p>}
			{helptext && <p className="fk-input-helptext">{helptext}</p>}
		</div>
	);
};

export default FkCheckList;
