/* eslint-disable jsx-a11y/click-events-have-key-events */
/* eslint-disable jsx-a11y/no-static-element-interactions */
/**
 * External dependencies
 */
import classnames from 'classnames';
import { isEmpty, uniqueId } from 'lodash';
import SVGIcon from '../svg-icon';
import { useRef } from '@wordpress/element';

/**
 * Import Styles
 */
import './style.scss';

const DateInput = ({
	disabled = false,
	value,
	dateFormat,
	label,
	describedBy,
	error,
	onFocus = () => {},
	containerRef,
	placeHolder,
	setIsOpen = () => {},
	isOpen = false,
	inputLabel = '',
	className = '',
}) => {
	const classes = classnames('fk-calendar-input', className, {
		'is-empty': value?.length === 0,
		'is-error': error,
	});
	const id = uniqueId('_wc-dates-input');
	const inputRef = useRef(null);

	return (
		<>
			<div
				className={classes}
				ref={containerRef}
				onClick={() => setIsOpen(true)}
			>
				<input
					type="text"
					ref={inputRef}
					autoComplete="off"
					className="fk-calendar-input-text"
					value={value}
					onChange={() => {}}
					aria-label={label}
					id={id}
					aria-describedby={`${id}-message`}
					placeholder={
						isEmpty(placeHolder) ? dateFormat : placeHolder
					}
					onFocus={onFocus}
					disabled={disabled}
					onClick={() => setIsOpen(!isOpen)}
				/>
				<div className="fk-label">{inputLabel}</div>
				<span
					className="fk-calender-custom-icon"
					onClick={() => {
						onFocus();
						if (inputRef.current) {
							inputRef.current.focus();
						}
					}}
				>
					<SVGIcon icon={'calender'} size="16" />
				</span>
				<p className="screen-reader-text" id={`${id}-message`}>
					{error || describedBy}
				</p>
			</div>
			{error && <p className="fk-input-error">{error}</p>}
		</>
	);
};

export default DateInput;
