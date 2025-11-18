import classNames from 'classnames';
import SVGIcon from '../svg-icon';
import './style.scss';
import EllipsisMenu from '../ellipsis-menu';
import Search from '../search';
import MenuItem from '../ellipsis-menu/menu-item';
import { useCallback, useState } from '@wordpress/element';
import { isEmpty } from 'lodash';
import { __ } from '@wordpress/i18n';

const defaultOption = [
	{
		key: '',
		label: __('No result found', 'sublium-subscriptions-for-woocommerce'),
		disabled: true,
	},
];

const ChecklistDropdown = ({
	label,
	className,
	options = [],
	searchText = '',
	onSearch,
	isLoading,
	selected = {},
	onSelect = () => {},
	title,
}) => {
	const [text, setText] = useState(searchText);
	const getItems = useCallback(
		({ onToggle }) => {
			const filterdOptions = options.filter(
				(op) =>
					op.label?.toLowerCase().indexOf(text?.toLowerCase()) !== -1
			);
			return (
				!isEmpty(filterdOptions) ? filterdOptions : defaultOption
			).map((option, i) => (
				<MenuItem
					key={`fk-${i}`}
					isClickable={!option.disabled}
					onInvoke={() => {
						onSelect(option);
						onToggle();
					}}
					title={option.label}
				>
					<span className="fk-whitespace-wrap">{option.label}</span>
					{option.key === selected && (
						<SVGIcon icon="tick" height="16" width="16" />
					)}
				</MenuItem>
			));
		},
		[selected, options, text]
	);
	return (
		<EllipsisMenu
			label={title}
			popoverProps={{ align: 'end' }}
			classes="fk-button is-secondary-gray"
			wrapperClasses={classNames(
				'fk-checklist__dropdown is-from-bottom-only',
				className
			)}
			buttonLabel={
				<>
					{label}
					<SVGIcon icon="angle-down" height="12" width="12" />
				</>
			}
			renderContent={({ onToggle }) => (
				<>
					<Search
						query={{ s: searchText ?? text }}
						setSearchData={(val) => {
							if (onSearch) {
								onSearch(val);
							} else {
								setText(val);
							}
						}}
						showResultCount={false}
						isLoading={isLoading}
					/>
					{getItems({ onToggle })}
				</>
			)}
		/>
	);
};

export default ChecklistDropdown;
