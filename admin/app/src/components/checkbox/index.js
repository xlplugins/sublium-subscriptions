import classNames from 'classnames';
import { useRef, useEffect } from '@wordpress/element';
import './style.scss';
import ToolTip from '../tool-tip';
import { size } from 'lodash';
const FkCheckbox = (props) => {
	const {
		className = '',
		onChange = () => {},
		label = '',
		checkboxlabel = '',
		error = false,
		disabled = false,
		checked = false,
		indeterminate = false,
		tooltipmsg = '',
		color = '',
		style = 'square',
		isPro = false,
	} = props;

	const checkboxRef = useRef();

	const DISABLED = isPro || disabled;

	const CHECKED = isPro ? false : checked;

	const labelRef = useRef();

	// Set indeterminate state on the input element
	useEffect(() => {
		if (checkboxRef.current) {
			checkboxRef.current.indeterminate = indeterminate;
		}
	}, [indeterminate]);

	const renderInputWithTooltip = () => {
		return (
			<ToolTip
				toolTipText={
					size(tooltipmsg) && (
						<div className="fk-template-nav-item__tooltip-text">
							{tooltipmsg}
						</div>
					)
				}
				size={280}
				positionAlign="center"
				visible={size(tooltipmsg)}
				key={`checkBoxToolTip`}
				position={['bottom', 'top']}
				triggerRef={labelRef}
			>
				<input
					type="checkbox"
					onChange={(e) => {
						e.stopPropagation()
						if (DISABLED) {
							return;
						}
						onChange(e.target.checked);
					}}
					ref={checkboxRef}
					disabled={disabled}
					checked={CHECKED}
					style={{ '--current-checkbox-color': color }}
				/>
			</ToolTip>
		);
	};

	return (
		<div
			className={classNames('fk-checkbox', className, {
				[`fk-disabled-checkbox`]: !!DISABLED,
				[`fk-error-checkbox`]: !!error,
				'is-checked': checked,
				[`fk-${style}-checkbox`]: !!style,
			})}
		>
			{checkboxlabel ? (
				<p className="fk-checkbox-label">{checkboxlabel}</p>
			) : null}
			<div className="fk-checkbox-control-inner">
				{renderInputWithTooltip()}
				{label && (
					<label
						className="fk-checkbox-control__label"
						ref={labelRef}
						onClick={() => checkboxRef.current.click()}
					>
						{label}
					</label>
				)}
			</div>
		</div>
	);
};

export default FkCheckbox;
