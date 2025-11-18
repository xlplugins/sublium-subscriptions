import { size } from 'lodash';
import './style.scss';
import { useEffect, useState } from '@wordpress/element';

const FkStepswitcher = (props) => {
	const {
		label = '',
		align = 'left',
		options = [],
		value = '',
		onChange = () => {},
		className = '', // fk-small-switcher {for only single tabs with one head and small size}
	} = props;

	const [active, setActive] = useState(value);

	useEffect(() => {
		setActive(value);
	}, [value]);

	const onChangeValue = (item) => {
		setActive(item.id);
		onChange(item.id);
	};

	return (
		<>
			{size(label) ? <label>{label}</label> : null}
			<div className={`fk-step-switcher-wrap ${className}`}>
				<ul className="fk-switcher-steps">
					{options.map((item, index) => {
						const {
							id = '',
							icon = '',
							heading = '',
							desc = '',
						} = item;
						return (
							<li
								key={index}
								value={item.id}
								//checked={ active == item.id }
								onClick={() => onChangeValue(item)} //() => setActive(item.id)
								className={`${active == item.id ? 'active' : ''}`}
								style={{ textAlign: align }}
							>
								{icon && (
									<div className="fk-step-switcher-icon">
										{icon}
									</div>
								)}
								{heading && (
									<div className="fk-step-switcher-head">
										{heading}
									</div>
								)}
								{desc && (
									<div className="fk-step-switcher-desc">
										{desc}
									</div>
								)}
							</li>
						);
					})}
				</ul>
			</div>
		</>
	);
};
export default FkStepswitcher;
