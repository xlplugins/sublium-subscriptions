/**
 * External dependencies
 */
import { get, isEmpty, set } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import TextControl from '../text-control';
import SelectControl from '../select';

const prefix = [
	__('First', 'sublium-subscriptions-for-woocommerce'),
	__('Second', 'sublium-subscriptions-for-woocommerce'),
	__('Third', 'sublium-subscriptions-for-woocommerce'),
	__('Fourth', 'sublium-subscriptions-for-woocommerce'),
	__('Fifth', 'sublium-subscriptions-for-woocommerce'),
	__('Sixth', 'sublium-subscriptions-for-woocommerce'),
];

const RetryAttempts = ({
	label,
	count = 1,
	value = {},
	onChange,
	intervals,
}) => {
	return (
		<div className="fk-retry-attempts">
			{label && <label>{label}</label>}
			<div className="fk-retry-attempts__items fk-flex fk-align-start fk-column fk-g24">
				{[...Array(count ? parseInt(count) : 1)].map((item, index) => (
					<div
						className="fk-flex fk-border-1 fk-br-8"
						key={`fk-retry-attempt${index}`}
					>
						<span className="fk-text-light fk-retry-attempts__prefix">
							{prefix[index]}&nbsp;
							{__('Retry', 'sublium-subscriptions-for-woocommerce')}
						</span>
						<TextControl
							suffix={
								<SelectControl
									selected={
										get(value, `${index + 1}.interval`) || 2
									}
									options={intervals}
									onChange={(val) => {
										let newVal = isEmpty(value)
											? {}
											: value;
										newVal = set(
											newVal,
											`${index + 1}.interval`,
											val
										);
										onChange(newVal);
									}}
								/>
							}
							value={get(value, `${index + 1}.frequency`)}
							type="number"
							onChange={(val) => {
								let newVal = isEmpty(value) ? {} : value;
								newVal = set(
									newVal,
									`${index + 1}.frequency`,
									val
								);
								onChange(newVal);
							}}
							min="0"
							allowDecimal={false}
						/>
						<span className="fk-text-light fk-retry-attempts__suffix fk-w-160">
							{index === 0
								? __('After Payment Failure', 'sublium-subscriptions-for-woocommerce')
								: __('After Previous Attempt', 'sublium-subscriptions-for-woocommerce')}
						</span>
					</div>
				))}
			</div>
		</div>
	);
};

export default RetryAttempts;
