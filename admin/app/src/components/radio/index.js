import './style.scss';
import classnames from 'classnames';
import { useRef } from '@wordpress/element';
import ToolTip from '../tool-tip';

const RadioControl = (props) => {
	const {
		label = '',
		className = '',
		value = '',
		onChange = () => {},
		hideLabelFromVision = false,
		options = [],
		disabled = false,
		error = false,
		help = '',
		inline = false, // orientation
		reverse = false, // reverese radio btn order,
		disableOptCalback = () => {},
		style = {},
		id = '',
	} = props;
	// main label is present and hide is for main only not for inside
	// vertical or horizontal handling
	// responsive hanfling

	const handleChange = (newValue) => onChange(newValue);
	return (
		<div className={classnames("fk-radio-content", className)} style={style}>
			{label && !hideLabelFromVision && (
				<label className="fk-subhead-radio">{label}</label>
			)}
			<div
				className={classnames(
					'fk-radio-wrap',
					inline && 'fk-radio-horizontal'
				)}
			>
				{options.map((data, index) => {
					const {
						key = '',
						label = '',
						disableOpt = false,
						tooltip,
					} = data;
					return (
						<Radio
							key={index}
							id={`${id}_${key}_${index}`}
							name={key}
							value={key}
							checked={key === value}
							disabled={disabled || disableOpt}
							onChange={
								!disableOpt ? handleChange : disableOptCalback
							}
							label={label}
							tooltip={tooltip}
							error={error}
							reverse={reverse}
							className="fk-radio-control__option"
						/>
					);
				})}
			</div>
			{error && <div className="fk-input-error">{error}</div>}
			{help && <div className="fk-input-helptext">{help}</div>}
		</div>
	);
};

export const Radio = ({
	id,
	name,
	value,
	checked = false,
	disabled = false,
	onChange = () => {},
	label = '',
	tooltip = '',
	error = false,
	reverse = false,
	className = '',
}) => {
	const inputRef = useRef(null);
	const handleChange = (e) => {
		if (!disabled) {
			onChange(e.target.value);
		}
	};
	return (
		<div
			className={classnames(
				'fk-radio',
				checked && 'fk-radio-checked',
				disabled && 'fk-disabled-radio',
				error && 'fk-error-radio',
				reverse && 'fk-reverse-radio',
				className
			)}
			onClick={() => inputRef.current.click()}
		>
			<input
				id={id}
				className="fk-radio-control__option"
				type="radio"
				name={name}
				value={value}
				checked={checked}
				onChange={handleChange}
				disabled={disabled}
				ref={inputRef}
				onClick={(e) => e.stopPropagation()}
			/>
			{label && (
				<label htmlFor={id} className="fk-radio__label">
					{label}
					{tooltip && (
						<ToolTip size="196" toolTipText={tooltip} icon="info" />
					)}
				</label>
			)}
		</div>
	);
};

export default RadioControl;
