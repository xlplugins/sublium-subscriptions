/**
 * External dependencies
 */
import classNames from 'classnames';
import { isArray, isEmpty, get, map, omit, has, assign } from 'lodash';

/**
 * Wordpress dependencies
 */
import {
	useState,
	createElement,
	forwardRef,
	useEffect,
} from '@wordpress/element';

/**
 * Internal dependencies
 */
import Button from '../button';
import Select from '../select';
import Checkbox from '../checkbox';
import RadioControl from '../radio';
import TextControl from '../text-control';
import TextAreaControl from '../text-area';
import ToolTip from '../tool-tip';
import Toggle from '../toggle';
import './style.scss';
import Notice from '../notice';
import TextEditor from '../text-editor';
import OptionInput from '../optionInput';
import FkStepswitcher from '../step-switcher';
import DateTimePicker from '../calendar/date-time/picker';
import DynamicToggle from '../dynamic-toggle';
import listautocompleter from '../../components/autoCompleter/list';
import Accordion from '../accordion';
import ColorPicker from '../color-picker/index';
import DimensionsControl from '../dimension-control';
import RetryAttempts from '../retry-attempts';
import { Country, CustomNotice, State } from './custom-fields.js';
import { __, sprintf } from '@wordpress/i18n';
import DateTimeSelect from '../calendar/date-time-select';
import FkCheckList from '../check-list';
import FkBackgroundControl from '../background-control';
import SVGIcon from '../svg-icon';
import MappingControl from '../mapping-control';
import { isValidEmail } from '../utils';
import UpgradeProCTA from '../upgrade-pro/cta';
import { getProLink } from 'SUBLIUM/utils';

const PRO_NOTICE = () => {
	return (
		<div className="fk-pro-notice fk-flex fk-g16 fk-br-8 fk-p-12-16" style={{ backgroundColor: '#FEF7E8' }}>
			<div>
				<strong>
					{__(
						"You're using Sublium Lite",
						'sublium-subscriptions-for-woocommerce'
					)}
				</strong>
				<br />
				{__(
					'To access more features, consider upgrading to Sublium PRO now',
					'sublium-subscriptions-for-woocommerce'
				)}
			</div>
			<UpgradeProCTA
				proLink={getProLink(['Setttings', 'Upgrade', 'Pro', 'Notice'])}
				appState={0}
				showBeforeText={false}
				showAfterText={false}
				className="is-small"
			/>
		</div>
	);
};

const getDefaultValidationRules = (fields) => {
	return fields.reduce((rules, field) => {
		if (
			field.required ||
			field.key === 'email' ||
			field.type === 'number'
		) {
			rules[field.key] = (value) => {
				// Check if required field is empty
				if (field.required && isEmpty(value?.toString()?.trim())) {
					return (
						__(
							'Please enter ',
							'sublium-subscriptions-for-woocommerce'
						) + `${field.label}`
					);
				}

				// Email validation for fields with key 'email'
				if (
					field.key === 'email' &&
					value &&
					!isEmpty(value.toString().trim())
				) {
					if (!isValidEmail(value)) {
						return __(
							'Please enter a valid email address',
							'sublium-subscriptions-for-woocommerce'
						);
					}
				}

				// Min/Max validation for number fields
				if (
					field.type === 'number' &&
					field.showMinMaxError &&
					value !== '' &&
					value !== '-'
				) {
					const numValue =
						field.allowDecimal !== false
							? parseFloat(value)
							: parseInt(value);
					if (!isNaN(numValue)) {
						if (field.min !== undefined && numValue < field.min) {
							return sprintf(
								__(
									'Please enter a minimum value of %s',
									'sublium-subscriptions-for-woocommerce'
								),
								field.min
							);
						}
						if (field.max !== undefined && numValue > field.max) {
							return sprintf(
								__(
									'Please enter a maximum value of %s',
									'sublium-subscriptions-for-woocommerce'
								),
								field.max
							);
						}
					}
				}

				return null;
			};
		}
		return rules;
	}, {});
};

const Form = (
	{
		initialValues = {},
		onSubmit = () => {},
		fields = [],
		validationRules: propValidationRules,
		actionButtons = null,
		buttonPosition = '',
		submitLabel = '',
		isLoading = false,
		buttonType = 'primary',
		buttonSize = 'm',
		onChange = () => {},
		className,
		onError = () => {},
		disabled,
		children,
		fieldStyle = 'horizontal',
	},
	ref
) => {
	const [validationRules, setValidationRules] = useState({});
	const [values, setValues] = useState(initialValues);
	const [errors, setErrors] = useState({});
	const [touched, setTouched] = useState({});

	useEffect(() => {
		const defaultRules = getDefaultValidationRules(fields);
		if (!propValidationRules) {
			setValidationRules(defaultRules);
		} else {
			// Merge custom validation rules with default rules
			// Custom rules take precedence but can call default rules if needed
			const mergedRules = { ...defaultRules, ...propValidationRules };
			setValidationRules(mergedRules);
		}
	}, [fields, propValidationRules]);

	useEffect(() => {
		setValues(initialValues);
	}, [initialValues]);

	const validateField = (name, value, validationType, isTouched) => {
		if (has(validationRules, name)) {
			const error = validationRules[name](
				value,
				validationType,
				isTouched
			);
			setErrors((prevErrors) => ({
				...prevErrors,
				[name]: error,
			}));
		}
	};

	const handleFieldChange = (name, value) => {
		if (disabled) {
			return;
		}
		const updatedValues = assign({}, values, { [name]: value });
		setValues(updatedValues);
		onChange(updatedValues, name);
		setTouched((prevTouched) => ({
			...prevTouched,
			[name]: true,
		}));
		validateField(name, value, 'change');
	};

	const handleBlur = (name) => {
		validateField(name, values[name], 'blur');
		setTouched((prevTouched) => omit(prevTouched, name));
	};

	const handleSubmit = (e) => {
		e.preventDefault();
		const formErrors = {};

		fields.forEach(({ key: name }) => {
			const error = validationRules[name]?.(values[name], 'submit');
			if (error) formErrors[name] = error;
		});

		setErrors(formErrors);
		if (isEmpty(formErrors)) onSubmit(values, formErrors);
		else {
			onError(formErrors);
		}
	};

	// Mapping component types to field components
	const compMapToField = {
		radio: RadioControl,
		select: Select,
		checkbox: Checkbox,
		text: TextControl,
		textarea: TextAreaControl,
		toggle: Toggle,
		number: TextControl,
		normaltext: NormalTextControl,
		html: HtmlLabelControl,
		notice: Notice,
		texteditor: TextEditor,
		optioninput: OptionInput,
		stepswitcher: FkStepswitcher,
		datetime: DateTimePicker,
		dynamictoggle: DynamicToggle,
		color: ColorPicker,
		'dimension-control': DimensionsControl,
		retry_attempts: RetryAttempts,
		country: Country,
		state: State,
		'datetime-select': DateTimeSelect,
		'custom-notice': CustomNotice,
		checklist: FkCheckList,
		background: FkBackgroundControl,
		'mapping-control': MappingControl,
		pro: PRO_NOTICE,
	};

	const setInputProps = (args) => {
		const data = omit(args, ['type', 'key', 'afterField', 'beforeField']);

		data.type = args.type?.toLowerCase() ?? '';
		data.value = values[args.key] || '';
		data.error = errors[args.key];
		data.handleBlur = () => handleBlur(args.key);
		if (args.type === 'number') {
			if (args.min !== undefined) data.min = args.min;
			if (args.max !== undefined) data.max = args.max;
			if (args.showMinMaxError !== undefined)
				data.showMinMaxError = args.showMinMaxError;
			if (args.allowDecimal !== undefined)
				data.allowDecimal = args.allowDecimal;
		}
		if (args.type === 'html') {
			data.error = errors[args.key];
		}
		if (args.type === 'checkbox' || args.type === 'toggle') {
			data.checked = values[args.key] || '';
		}
		if (args.type === 'checkbox' || args.type === 'toggle') {
			data.checked = values[args.key] || '';
		}
		if (args.type === 'input' || args.type === 'number') {
			if (get(args, 'prefix.type')) {
				data.prefix = createInputComp(data.prefix, data.prefix.key);
			}
			if (get(args, 'suffix.type')) {
				data.suffix = createInputComp(data.suffix, data.suffix.key);
			}
		}
		if (args.type === 'select') {
			if (args.multiple) {
				if (args.autocompleter) {
					data.autocompleter = args.autocompleter;
				} else {
					data.autocompleter = listautocompleter;
				}
			}
			data.selected = data.value;
		}
		if (args.type === 'state') {
			data.options = [];
			data.country = values.country;
		}
		if (args.type === 'datetime') {
			data.currentDate = values[args.key] || '';
		}

		if (
			!['checkbox', 'background'].includes(args.type) &&
			!args?.hasHover
		) {
			data.label = null;
		}

		if (!['html'].includes(args.type)) {
			data.tooltip = null;
		}
		if (args.type === 'retry_attempts') {
			data.count = values[args.count_key];
			data.intervals = args.intervals;
		}
		data.onChange = (value) => handleFieldChange(args.key, value);

		return data;
	};

	const hasToggler = (formData, toggleData) => {
		// If there's no toggler, default to showing the field
		if (!has(toggleData, 'toggler')) return true;

		const toggler = get(toggleData, 'toggler', {});

		// If toggler is an array, check all conditions using &&
		if (isArray(toggler)) {
			return toggler.every((togglerItem) => {
				const togglerValue = get(formData, togglerItem.key);
				// If the expected value is true, check if the field value is truthy
				if (togglerItem.value === true) {
					return !!togglerValue;
				}
				// If the expected value is false, check if the field value is falsy
				if (togglerItem.value === false) {
					return !togglerValue;
				}
				return isArray(togglerItem.value)
					? togglerItem.value.includes(togglerValue)
					: togglerValue === togglerItem.value;
			});
		}

		// If toggler is an object, handle it like before
		const togglerValue = get(formData, toggler.key);
		// If the expected value is true, check if the field value is truthy
		if (toggler.value === true) {
			return !!togglerValue;
		}
		// If the expected value is false, check if the field value is falsy
		if (toggler.value === false) {
			return !togglerValue;
		}
		return isArray(toggler.value)
			? toggler.value.includes(togglerValue)
			: togglerValue === toggler.value;
	};

	const createInputComp = (inp, key) => {
		const CompType = compMapToField[inp.type.toLowerCase()] || TextControl;
		return (
			hasToggler(values, inp) && (
				<div className={classNames('form-group', inp.class, {
					'has-no-label': !inp.label,
				})} key={key}>
					{inp.beforeField}
					<div
						className={classNames('form-group__inner', {
							'align-center': ['input', 'select'].includes(
								inp.type
							),
						})}
					>
						{!['html', 'background'].includes(inp.type) &&
						!inp?.hasHover
							? fieldLabel(inp)
							: null}
						<div className="form-group__inner-content">
							{createElement(CompType, setInputProps(inp))}
							{inp.hint && inp.type !== 'select' && (
								<div
									className="hint"
									dangerouslySetInnerHTML={{
										__html: inp.hint,
									}}
								/>
							)}
							{inp.info && <Info info={inp.info} />}
						</div>
					</div>
					{inp.afterField}
				</div>
			)
		);
	};

	const renderAccordion = (child) => (
		<Accordion
			items={map(child.items, (item) => ({
				display: (
					<>
						{item.hint && (
							<div className="fk-text-7">{item.hint}</div>
						)}
						{map(item.fields, (field) =>
							createInputComp(field, field.key)
						)}
					</>
				),
				label: item.label,
				key: item.key,
			}))}
			key={child.key}
		/>
	);

	return (
		<div
			className={classNames('fk-form', className, {
				'is-disabled': disabled,
				'field-style-vertical': fieldStyle === 'vertical',
			})}
			onKeyDown={(e) => {
				if (e.keyCode === 13) {
					handleSubmit(e);
				}
			}}
		>
			<form onSubmit={handleSubmit}>
				{map(fields, (child) =>
					child.type === 'accordion'
						? renderAccordion(child)
						: createInputComp(child, child.key)
				)}
				{children}
				{ref ? (
					<div
						ref={ref}
						onClick={handleSubmit}
						style={{ display: 'none' }}
					></div>
				) : submitLabel || actionButtons ? (
					<div
						className={`fk-form-buttons ${
							buttonPosition === 'right' ? 'position-end' : ''
						}`}
					>
						{actionButtons}
						<Button
							type={buttonType}
							isLoading={isLoading}
							onClick={handleSubmit}
							size={buttonSize}
							label={submitLabel}
							disabled={disabled}
						/>
					</div>
				) : null}
			</form>
		</div>
	);
};
export default forwardRef(Form);

const fieldLabel = (inp) => {
	const label = get(inp, 'label', '');
	const toolTipText = get(inp, 'tooltip', '');
	const tooltipSize = get(inp, 'tooltipSize', 220);

	return (
		<span className="form-group__label">
			{label && <span>{label}</span>}
			{!isEmpty(toolTipText) && (
				<ToolTip
					icon="info"
					iconSize={16}
					iconColor="#353030"
					size={tooltipSize}
					toolTipText={toolTipText}
					positionAlign="center"
					isHtml={true}
				></ToolTip>
			)}
		</span>
	);
};

const NormalTextControl = ({ text = '', className = '' }) => (
	<div className={className}>{text}</div>
);

const Info = ({ info }) => {
	return (
		<div className="fk-flex fk-g4 fk-mt-8 fk-text-7 fk-form__info">
			<SVGIcon icon="info" size="16" className="fk-w-16" />
			<div dangerouslySetInnerHTML={{ __html: info }} />
		</div>
	);
};

const HtmlLabelControl = ({
	text,
	className = '',
	tooltip = '',
	error,
	errorType = 'text',
}) => (
	<>
		<div
			className={classNames(
				'fk-form__html-label-control fk-inline-flex fk-g8 fk-w-full',
				className
			)}
		>
			<div
				className="fk-form__html-label-control__content"
				dangerouslySetInnerHTML={{ __html: text }}
			/>
			{tooltip && (
				<ToolTip
					icon="info"
					iconSize={16}
					iconColor="#353030"
					size={284}
					toolTipText={tooltip}
					positionAlign="center"
					isHtml={true}
				/>
			)}
		</div>
		{error &&
			(errorType === 'notice' ? (
				<Notice
					text={error}
					status="error"
					isdismissable={false}
					className="fk-mt-12"
				/>
			) : (
				<p className="fk-input-error">{error}</p>
			))}
	</>
);
