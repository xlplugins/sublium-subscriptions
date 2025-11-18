/**
 * External dependencies
 */
import { find, get, isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect } from '@wordpress/element';

/**
 * Internal dependencies
 */
import SelectControl from '../select';
import Button from '../button';
import { utilsDispatchers, utilsSelectors } from 'SUBLIUM/store/features/utils';
import {
	SettingsDispatchers,
	SettingsSelectors,
} from 'SUBLIUM/store/features/settings';
import useActivatePlugin from 'SUBLIUM/hooks/use-activate-plugin';
import { processSlidingCartFields } from './utils';

let instance = 1;
export const Country = ({ value, onChange, label, ...props }) => {
	const { countries } = utilsSelectors();
	const { fetchCountries } = utilsDispatchers();

	useEffect(() => {
		if (instance === 1 && isEmpty(get(countries, 'data.items', []))) {
			fetchCountries();
			instance++;
		}
		return () => {
			instance = 1;
		};
	}, []);

	return (
		<SelectControl
			{...props}
			label={label}
			options={
				get(countries, 'data.items', []).map((country) => ({
					key: country.country_code,
					label: country.country_name,
				})) || []
			}
			selected={value}
			onChange={(val) => onChange(val)}
			isSearchable={true}
		/>
	);
};

export const State = ({ value, onChange, country, label, ...props }) => {
	const { countries } = utilsSelectors();

	const states = find(
		get(countries, 'data.items', []),
		({ country_code }) => country_code === country
	)?.states;

	if (!country || isEmpty(states)) {
		return null;
	}

	return (
		<SelectControl
			{...props}
			label={label}
			options={
				Object.keys(states || {}).map((key) => ({
					key,
					label: states?.[key],
				})) || []
			}
			selected={value}
			onChange={(val) => onChange(val)}
			isSearchable={true}
		/>
	);
};

export const CustomNotice = ({ heading, description, buttonLabel, action }) => {
	const { getPluginStatus } = utilsSelectors();
	const { fields } = SettingsSelectors();
	const { activatePlugin, isLoading } = useActivatePlugin();

	const { setFields } = SettingsDispatchers();
	const onAction = () => {
		if (action === 'install_fkcart') {
			activatePlugin('fk_cart');
		}
	};

	const pluginStatus = getPluginStatus('fk_cart');

	useEffect(() => {
		if (action === 'install_fkcart' && pluginStatus === 'activated') {
			try {
				// Process sliding cart fields using utility function
				const processedFields = processSlidingCartFields(fields);

				// Safety check: ensure processed fields are valid and setFields function exists
				if (processedFields && typeof setFields === 'function') {
					setFields(processedFields);
				} else if (!processedFields) {
					console.log('Failed to process sliding cart fields');
				} else {
					console.log('setFields is not a function');
				}
			} catch (error) {
				console.log(
					'Error processing sliding cart fields after plugin activation:',
					error
				);
			}
		}
	}, [pluginStatus]);

	return (
		<div className="fk-form-custom-notice fk-flex fk-g12">
			<div>
				<div className="fk-text-3 fk-bold">{heading}</div>
				{description && <div>{description}</div>}
			</div>
			{buttonLabel && (
				<div>
					<Button
						type="primary"
						disabled={isLoading}
						isLoading={isLoading}
						onClick={() => onAction()}
					>
						{buttonLabel}
					</Button>
				</div>
			)}
		</div>
	);
};
