/**
 * External dependencies
 */
import classNames from 'classnames';
import {
	isEmpty,
	defaultsDeep,
	noop,
	cloneDeep,
	merge,
	isObject,
	isString,
} from 'lodash';
/**
 * WordPress dependencies
 */

import { __, sprintf } from '@wordpress/i18n';
import { useState, useEffect } from '@wordpress/element';

/**
 * Internal dependencies
 */

import './style.scss';
import SVGIcon from '../svg-icon';
import Button from '../button';

function arrayHasDuplicateValues(myArray) {
	return new Set(myArray).size > 1;
}

const calcVal = (propval, props) => {
	if (isObject(propval)) {
		return propval;
	} else if (isString(propval)) {
		const vals = propval.split(' ');
		return {
			[props.attrTop]: !isEmpty(vals[0]) ? vals[0] : '0',
			[props.attrRight]: !isEmpty(vals[1]) ? vals[1] : '0',
			[props.attrBottom]: !isEmpty(vals[2]) ? vals[2] : '0',
			[props.attrLeft]: !isEmpty(vals[3]) ? vals[3] : '0',
		};
	}
	return {
		[props.attrTop]: '0',
		[props.attrRight]: '0',
		[props.attrBottom]: '0',
		[props.attrLeft]: '0',
	};
};

const DimensionsControl = (props) => {
	const {
		value: propval = {},
		label = '',
		onChange = noop,
		type = 'padding',
		units = ['px', 'em', '%'],
		unit = 'px',
		min = -250,
		max = 1000,
		labelTop = __('Top', 'sublium-subscriptions-for-woocommerce'),
		labelRight = __('Right', 'sublium-subscriptions-for-woocommerce'),
		labelBottom = __('Bottom', 'sublium-subscriptions-for-woocommerce'),
		labelLeft = __('Left', 'sublium-subscriptions-for-woocommerce'),
		attrTop = 'top',
		attrRight = 'right',
		attrBottom = 'bottom',
		attrLeft = 'left',
		attrKey = '',
		attrUnit = 'unit',
	} = props;
	const value = calcVal(propval, {
		attrTop,
		attrRight,
		attrBottom,
		attrLeft,
	});

	let unitChecker = '';

	const [syncValues, setSync] = useState(
		!arrayHasDuplicateValues(Object.values(value))
	);
	const [initialVals, setInitialVals] = useState(
		cloneDeep(
			defaultsDeep(value, {
				[attrTop]: '0',
				[attrRight]: '0',
				[attrBottom]: '0',
				[attrLeft]: '0',
			})
		)
	);

	unitChecker =
		initialVals && initialVals[props.attrUnit]
			? initialVals[props.attrUnit]
			: 'px';

	useEffect(() => {
		setInitialVals({
			...initialVals,
			...calcVal(propval, {
				attrTop,
				attrRight,
				attrBottom,
				attrLeft,
			}),
		});
	}, [propval]);

	useEffect(() => {
		setInitialVals(
			cloneDeep(
				defaultsDeep(value, {
					[attrTop]: '0',
					[attrRight]: '0',
					[attrBottom]: '0',
					[attrLeft]: '0',
				})
			)
		);
		unitChecker =
			initialVals && initialVals[attrUnit] ? initialVals[attrUnit] : 'px';
	}, []);

	// Change All value Sync
	const handleSingleValue = (newValue) => {
		if ('padding' === type) {
			// No negative values allowed here.
			newValue = newValue.toString().replace(/-/g, '');
		}
		const updateVal = { ...initialVals };
		updateVal[attrTop] = newValue;
		updateVal[attrRight] = newValue;
		updateVal[attrBottom] = newValue;
		updateVal[attrLeft] = newValue;
		if (isString(propval)) {
			const strVal = `${updateVal[attrTop]} ${updateVal[attrRight]} ${updateVal[attrBottom]} ${updateVal[attrLeft]}`;
			onChange(strVal);
			return;
		}
		onChange(updateVal);
	};

	const onChangeDimValue = (event, dimensionKey) => {
		let newValue = event.target.value;
		if (syncValues) {
			handleSingleValue(newValue);
			return;
		}

		if ('padding' === type) {
			// No negative values allowed here.
			newValue = newValue.toString().replace(/-/g, '');
		}
		const updateVal = { ...initialVals };
		updateVal[dimensionKey] = newValue;
		if (isString(propval)) {
			const strVal = `${updateVal[attrTop]} ${updateVal[attrRight]} ${updateVal[attrBottom]} ${updateVal[attrLeft]}`;
			onChange(strVal);
			return;
		}
		onChange(updateVal);
	};

	return (
		<div className={'fk-dimensions-control-component'}>
			{label && (
				<label className="components-base-control__label">
					{label}
				</label>
			)}
			<>
				<div className="components-fk-dimensions-control__inputs">
					<div className="components-fk-dimensions-control__input-wrap">
						<input
							className="components-fk-dimensions-control__number"
							type="number"
							onChange={(e) => onChangeDimValue(e, attrTop)}
							aria-label={sprintf(
								__('%s Top', 'sublium-subscriptions-for-woocommerce'),
								label
							)}
							value={initialVals && initialVals[attrTop]}
							min={
								'padding' === type
									? 0
									: '%' === unitChecker
										? -100
										: min
							}
							max={'%' === unitChecker ? 100 : max}
							data-attribute={type}
						/>
						<span className="components-fk-dimensions-control__number-label">
							{labelTop}
						</span>
					</div>
					<div className="components-fk-dimensions-control__input-wrap">
						<input
							className="components-fk-dimensions-control__number"
							type="number"
							onChange={(e) => onChangeDimValue(e, attrRight)}
							aria-label={sprintf(
								__('%s Top', 'sublium-subscriptions-for-woocommerce'),
								label
							)}
							value={initialVals && initialVals[attrRight]}
							min={
								'padding' === type
									? 0
									: '%' === unitChecker
										? -100
										: min
							}
							max={'%' === unitChecker ? 100 : max}
							data-attribute={type}
						/>
						<span className="components-fk-dimensions-control__number-label">
							{labelRight}
						</span>
					</div>
					<div className="components-fk-dimensions-control__input-wrap">
						<input
							className="components-fk-dimensions-control__number"
							type="number"
							onChange={(e) => onChangeDimValue(e, attrBottom)}
							aria-label={sprintf(
								__('%s Top', 'sublium-subscriptions-for-woocommerce'),
								label
							)}
							value={initialVals && initialVals[attrBottom]}
							min={
								'padding' === type
									? 0
									: '%' === unitChecker
										? -100
										: min
							}
							max={'%' === unitChecker ? 100 : max}
							data-attribute={type}
						/>
						<span className="components-fk-dimensions-control__number-label">
							{labelBottom}
						</span>
					</div>
					<div className="components-fk-dimensions-control__input-wrap">
						<input
							className="components-fk-dimensions-control__number"
							type="number"
							onChange={(e) => onChangeDimValue(e, attrLeft)}
							aria-label={sprintf(
								__('%s Top', 'sublium-subscriptions-for-woocommerce'),
								label
							)}
							value={initialVals && initialVals[attrLeft]}
							min={
								'padding' === type
									? 0
									: '%' === unitChecker
										? -100
										: min
							}
							max={'%' === unitChecker ? 100 : max}
							data-attribute={type}
						/>
						<span className="components-fk-dimensions-control__number-label">
							{labelLeft}
						</span>
					</div>
					<Button
						className={classNames(
							'components-fk-dimensions-control_reset',
							{
								'is-lock': syncValues,
							}
						)}
						onClick={() => setSync((prev) => !prev)}
						size="sm"
					>
						<SVGIcon
							icon={!syncValues ? 'unlock' : 'lock'}
							size="16"
						/>
					</Button>
				</div>
			</>
		</div>
	);
};

export default DimensionsControl;
