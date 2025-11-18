/**
 * External dependencies
 */
import { capitalize } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import {
	TextControl,
	SortableContainer,
	SortableElement,
	SortableHandle,
	SVGIcon,
} from 'SUBLIUM/components';

const SocialList = SortableContainer(({ items, provided, ...props }) => {
	return (
		<div
			className="fk-icon-links-wrap"
			ref={provided.innerRef}
			{...provided.droppableProps}
		>
			{items.map(({ iconName }, i) => (
				<SocialItem
					index={i}
					id={i}
					{...props}
					iconName={iconName}
					items={items}
					key={`social-list-${i}`}
				/>
			))}
		</div>
	);
});

const DragHangle = SortableHandle(() => {
	return (
		<span style={{ cursor: 'move', height: 16 }}>
			<SVGIcon icon="rearrange" size="16" />
		</span>
	);
});

const SocialItem = SortableElement(
	({
		setting,
		settings,
		setSettings,
		index: i,
		iconName,
		assetsURL,
		items: icons,
		iconType = 'circle',
		provided,
	}) => {
		return (
			<div
				className="fk-icon-link-item"
				key={`icon-${i}`}
				ref={provided.innerRef}
				{...provided.draggableProps}
			>
				<div className="fk-icon-link-header">
					<span>
						<DragHangle provided={provided} />
						<img
							src={`${assetsURL}${iconType}/${iconName}.png`}
							height="16"
							width="16"
							alt=""
						/>
						{capitalize(iconName)}
					</span>
					<span
						className="fk-icon-delete"
						onClick={() => {
							setSettings({
								...settings,
								setting: {
									...setting,
									social: icons.filter(
										(icon) => icon.iconName !== iconName
									),
								},
							});
						}}
					>
						<SVGIcon icon="trash" size="16" />
					</span>
				</div>

				<TextControl
					className={'fk-h-36'}
					value={
						icons.find((icon) => icon.iconName === iconName).link
					}
					onChange={(val) => {
						setSettings({
							...settings,
							setting: {
								...setting,
								social: icons.map((icon) =>
									icon.iconName === iconName
										? { ...icon, link: val }
										: icon
								),
							},
						});
					}}
					placeholder={__('https://', 'sublium-subscriptions-for-woocommerce')}
				/>
			</div>
		);
	}
);

export default SocialList;
