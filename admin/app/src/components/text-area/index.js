import classNames from 'classnames';
import './style.scss';

const TextArea = (props) => {
	const {
		value = '',
		label = '',
		className = '',
		hideLabelFromVision,
		placeholder = 'Type here...',
		helptext = '',
		onChange = () => {},
		error = '',
		disabled = false,
		autoComplete = false,
		rows = '4',
		handleBlur = () => {},
		...extraProps
	} = props;

	return (
		<div
			className={classNames(
				'fk-textarea-control-wrap',
				className,
				error && 'fk-input-error'
			)}
		>
			{label && hideLabelFromVision !== true ? (
				<label>{label}</label>
			) : (
				''
			)}
			<div className="fk_w_full">
				<div className={classNames('fk-textarea-control-inline')}>
					<textarea
						value={value}
						placeholder={placeholder}
						onChange={(e) => onChange(e.target.value)}
						disabled={disabled}
						autoComplete={autoComplete ? 'on' : 'off'}
						rows={rows}
						onBlur={() => handleBlur()}
						{...extraProps}
					/>
				</div>
				{error && <p className="fk-input-error">{error}</p>}
				{helptext && <p className="fk-input-helptext">{helptext}</p>}
			</div>
		</div>
	);
};

export default TextArea;
