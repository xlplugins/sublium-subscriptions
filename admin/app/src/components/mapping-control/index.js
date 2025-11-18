import './style.scss';
import Dropdown from '../dropdown';
import SVGIcon from '../svg-icon';
import Button from '../button';
import FkCheckList from '../check-list';
import { get, isEmpty } from 'lodash';
import { __ } from '@wordpress/i18n';

const MappingControl = ({
	label,
	value,
	onChange,
	from_label: fromLabel,
	to_label: toLabel,
	from_options: fromOptions,
	to_options: toOptions,
}) => {
	const renderDropdown = (option, currentVal) => {
		return (
			<Dropdown
				className={'fk-mapping-control__dropdown'}
				popoverProps={{ align: 'end' }}
				reposition={false}
				position={['bottom', 'left']}
				contentClassName="fk-mapping-control__dropdown-content"
				renderToggle={({ onToggle, isOpen }) => {
					return (
						<Button type="light" onClick={onToggle}>
							{!isEmpty(currentVal)
								? currentVal
										.map(
											(val) =>
												toOptions.find(
													(item) => item.key === val
												).label
										)
										.join(', ')
								: __('Select', 'sublium-subscriptions-for-woocommerce')}
							<SVGIcon
								icon={isOpen ? 'angle-up' : 'angle-down'}
								size="16"
							/>
						</Button>
					);
				}}
				renderContent={({ onToggle }) => (
					<div>
						<FkCheckList
							options={toOptions}
							value={currentVal}
							onChange={(val) => {
								onChange({
									...value,
									[option.key]: val,
								});
							}}
						/>
					</div>
				)}
			/>
		);
	};

	return (
		<div className="fk-mapping-control">
			{label && (
				<span className="fk-label-wrapper">
					<label className="fk-label" htmlFor="mapping-control">
						{label}
					</label>
				</span>
			)}
			<div className="fk-mapping-control__inner">
				<div className="fk-mapping-control__item-wrap fk-heading-5 fk-mb-4">
					{fromLabel}
					<div></div>
					{toLabel}
				</div>
				<div className="fk-flex fk-column fk-g16 fk-align-start">
					{fromOptions.map((option) => {
						const currentVal = get(value, option.key, []);
						return (
							<div
								key={option.key}
								className="fk-mapping-control__item-wrap fk-w-full"
							>
								{option.label}
								<SVGIcon icon="mapping" size="20" />
								{renderDropdown(option, currentVal)}
							</div>
						);
					})}
				</div>
			</div>
		</div>
	);
};

export default MappingControl;
