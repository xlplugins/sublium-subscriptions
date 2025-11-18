/* eslint-disable jsx-a11y/click-events-have-key-events */
/* eslint-disable jsx-a11y/no-noninteractive-element-interactions */
/**
 * Wordpress dependencies
 */
import { useRef } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import ToolTip from '../tool-tip';
import classNames from 'classnames';

const Toggle = ({
	label = '',
	help = '',
	checked = false,
	disabled = false,
	onChange = () => {},
	className = '',
	tooltip,
	tooltipWidth = 'auto',
	tooltipAlign = 'center',
}) => {
	const checkboxRef = useRef();

	const renderInput = () => (
		<div className="fk-toggle-input">
			<input
				type="checkbox"
				ref={checkboxRef}
				checked={checked}
				onClick={(e) => e.stopPropagation()}
				disabled={disabled}
				onChange={(e) => onChange(e.target.checked)}
			/>
			<span className="fk-toggle-slider" />
		</div>
	);

	return (
		<div
			className={classNames('fk-toggle', className, {
				'is-disabled': disabled,
			})}
		>
			<div className="fk-toggle__inner fk-display-flex fk-space-between fk-g16 fk-relative">
				{label && (
					<span className="fk-label-wrapper">
						<label
							className="fk-toggle-label"
						>
							{label}
						</label>
					</span>
				)}
				{tooltip ? (
					<ToolTip
						size={tooltipWidth}
						toolTipText={tooltip[checked]}
						icon=""
						positionAlign={tooltipAlign}
					>
						{renderInput()}
					</ToolTip>
				) : (
					renderInput()
				)}
			</div>
			{help && <span className="fk-help-text">{help}</span>}
		</div>
	);
};

export default Toggle;
