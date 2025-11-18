import './style.scss';
import classNames from 'classnames';
import FkLoader from '../loader';
import ToolTip from '../tool-tip';

const Button = (props) => {
	const {
		label = '',
		type,
		size = 'm',
		icon = '',
		iconPosition = 'left',
		isLoading = false, // use class on it for color changing
		onClick = () => {},
		disabled = false,
		href = '', // link
		tooltip,
		tooltipAlign = 'center',
		className = '',
		isBusy,
		dataValue = '',
		children,
		...extraprops
	} = props;

	const loaderColor = {
		secondary: '#0073aa',
		tertiary: '#353030',
		upgrade: '#000000',
	};

	const renderWithTooltip = (content) => {
		if (!tooltip) {
			return content;
		}
		return (
			<ToolTip toolTipText={tooltip} positionAlign={tooltipAlign} className="fk-button-tooltip">
				{content}
			</ToolTip>
		);
	};

	return href != '' ? (
		<a className="fk-link" href={href}>
			{icon && iconPosition == 'left' && icon}
			{label}
			{icon && iconPosition == 'right' && icon}
		</a>
	) : (
		<button
			className={classNames('fk-button', className, {
				[`fk-${type}-button`]: !!type,
				[`fk-${size}-btn`]: !!size,
				[`fk-${disabled != false ? 'disabled' : ''}-btn`]: !!disabled,
				[`fk-${iconPosition}-icon`]: !!iconPosition,
			})}
			data-value={dataValue}
			onClick={onClick}
			{...extraprops}
			type="button"
		>
			{renderWithTooltip(
				<>
					{isLoading && (
						<FkLoader
							size={'m'}
							color={
								loaderColor.hasOwnProperty(type)
									? loaderColor[type]
									: ''
							}
						/>
					)}

					<span
						data-value={dataValue}
						className={isLoading ? 'fk-text-transparent' : null}
					>
						{icon && iconPosition == 'left' && icon}
						{label || children}
						{icon && iconPosition == 'right' && icon}
					</span>
				</>
			)}
		</button>
	);
};

export default Button;
