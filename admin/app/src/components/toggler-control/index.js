/**
 * External dependencies
 */
import classNames from 'classnames';

/**
 * Internal dependencies
 */
import FkToggler from '../toggler';
import './style.scss';

const FkTogglerControl = (props) => {
	const {
		label = '',
		value = '',
		onChange = () => {},
		options = [],
		className = '',
		iconSize = 20,
	} = props;
	return (
		<div className={classNames('fk-toggler-control', className)}>
			{label && label !== '' && (
				<label className="fk-label">{label}</label>
			)}

			<FkToggler
				items={options}
				selected={value}
				iconSize={iconSize}
				onChange={(val) => onChange(val)}
			/>
		</div>
	);
};

export default FkTogglerControl;
