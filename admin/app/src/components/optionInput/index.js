/* eslint-disable jsx-a11y/label-has-associated-control */
/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import TextControl from 'SUBLIUM/components/text-control';
import SVGIcon from '../svg-icon';
import './style.scss';
import classNames from 'classnames';
import { isEmpty } from 'lodash';

const OptionInput = ({
	label = '',
	hideLabelFromVision = false,
	onChange = () => {},
	selected = ['', ''],
	error = '',
	handleBlur = () => {},
}) => {
	const [options, setOptions] = useState(
		isEmpty(selected) ? ['', ''] : selected
	);

	const handleDeleteOption = (index) => {
		if (options.length === 1) {
			return; // Ensure at least one option is present
		}
		const newOptions = [...options];
		newOptions.splice(index, 1);
		onChange(newOptions);
		setOptions(newOptions);
	};

	const handleInputChange = (index, value) => {
		const newOptions = [...options];
		newOptions[index] = value;
		onChange(newOptions);
		setOptions(newOptions);
	};

	const handleInputBlur = (index, value) => {
		const newOptions = [...options];
		if (value === null) {
			newOptions[index] = '';
		} else {
			newOptions[index] = value;
		}
		setTimeout(() => {
			onChange(newOptions);
			setOptions(newOptions);
		}, 0);
		handleBlur();
	};

	return (
		<>
			<div className="fk-option-input">
				{label && hideLabelFromVision !== true ? (
					<label>{label}</label>
				) : (
					''
				)}
				{options.map((option, index) => (
					<div
						key={index}
						className={classNames('fk-option-field', {
							'fk-no-delete': options.length === 1,
						})}
					>
						<TextControl
							value={option}
							error={Array.isArray(error) ? error[index] : ''}
							onChange={(val) => handleInputChange(index, val)}
							handleBlur={() => {
								handleInputBlur(index, option);
							}}
						/>
						{options.length > 1 && (
							<span
								onClick={() => handleDeleteOption(index)}
								className="fk-delete-fields"
							>
								<SVGIcon icon="trash" />
							</span>
						)}
					</div>
				))}
				<div
					className="fk-add-option"
					onClick={() => {
						onChange([...options, '']);
						setOptions([...options, '']);
					}}
				>
					{__('Add Option', 'sublium-subscriptions-for-woocommerce')}
				</div>
			</div>
		</>
	);
};

export default OptionInput;
