/**
 * Wordpress dependencies
 */
import { useEffect, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import ToggleControl from 'SUBLIUM/components/toggle';
import './style.scss';
import Button from '../button';
import { __ } from '@wordpress/i18n';

const DynamicToggle = ({ options = [], value: toggleVal = [], onChange }) => {
	const [toggleValues, setToggleValues] = useState([]);

	useEffect(() => {
		const initialValues = options?.map((data) => {
			if (toggleVal?.includes(data.id)) {
				return true;
			}
			return false;
		});
		setToggleValues(initialValues);
	}, []);

	const handleToggleChange = (index, value) => {
		const newToggleValues = [...toggleValues];
		newToggleValues[index] = value;
		setToggleValues(newToggleValues);
	};

	useEffect(() => {
		if (onChange) {
			// const result = options.map((option, index) => ({
			// 	key: option.name,
			// 	value: toggleValues[index],
			// }));
			const result = options
				.filter((_, index) => toggleValues[index])
				.map((data) => data?.id);
			onChange(result);
		}
	}, [toggleValues]);

	return (
		<div className="fk-dynamic-toggle-wrapper">
			{options.map((option, index) => {
				const { name, description, isEdit } = option;
				return (
					<div className="fk-container" key={index}>
						<div className="fk_w_full">
							<div className="fk-name">{name}</div>
							<div className="fk-description">
								{description}
							</div>
						</div>
						<div className="fk-display-flex gap-24">
							{isEdit ? (
								<Button
									label={__('Edit', 'sublium-subscriptions-for-woocommerce')}
									type="light"
									size="sm"
									className="fk-mr-24"
								/>
							) : null}
							<ToggleControl
								checked={toggleValues[index]}
								className={'fk-tooglecontrol-advance'}
								onChange={(val) =>
									handleToggleChange(index, val)
								}
							/>
						</div>
					</div>
				);
			})}
		</div>
	);
};

export default DynamicToggle;
