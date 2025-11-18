import './style.scss';
import SVGIcon from '../svg-icon';
import FkDelta from '../delta';
import Placeholder from '../placeholder';
import classNames from 'classnames';
import ToolTip from '../tool-tip';
import { ProTag } from '../tag';

const FkTiles = ({
	title,
	subheading,
	filter,
	items,
	isLoading = true,
	type = 'horizontal',
	className,
	placeholderCount = 4,
	tooltip,
	isProFeature,
}) => {
	const getItem = ({
		title: itemTitle,
		label,
		value,
		delta,
		icon,
		key,
		tags,
		isPro,
		typeIcon,
		tooltip,
		deltaReverse,
	}) => {
		const isItemPro = !isProFeature && isPro;
		return (
			<div className="fk-tiles__item" key={key}>
				<div className="fk-tiles__item-header">
					{type !== 'vertical' ? (
						<div className="fk-tiles__item-icon">
							<SVGIcon icon={icon} size={20} color={'#353030'} />
						</div>
					) : null}
					{tooltip ? (
						<ToolTip toolTipText={tooltip} size="200">
							<div
								className={classNames('fk-tiles__item-title', {
									'has-tooltip': tooltip,
								})}
							>
								{itemTitle}
							</div>
						</ToolTip>
					) : (
						<div className="fk-tiles__item-title">{itemTitle}</div>
					)}
					{isItemPro && <ProTag />}
				</div>
				<div className="fk-tiles__item-content">
					{isItemPro ? (
						<div className="fk-heading-2">-</div>
					) : (
						<>
							<div className="fk-tiles__item-value-wrap">
								<div
									className="fk-tiles__item-value"
									dangerouslySetInnerHTML={{
										__html: value,
									}}
								/>
								{typeIcon ? (
									typeIcon
								) : delta !== undefined ? (
									<FkDelta
										value={delta}
										isReverse={deltaReverse}
									/>
								) : null}
							</div>
							{typeIcon ? null : (
								<div
									className="fk-tiles__item-label"
									dangerouslySetInnerHTML={{ __html: label }}
								/>
							)}
							{tags && (
								<div className="fk-tiles__item-tags">
									{tags.map((tag, i) => (
										<span
											className="fk-tiles__item-tag"
											key={`${key}-tiles-tag-${i}`}
										>
											{tag}
										</span>
									))}
								</div>
							)}
						</>
					)}
				</div>
			</div>
		);
	};

	const getPlaceholder = ({ key }) => {
		return (
			<div className="fk-tiles__item" key={key}>
				<div className="fk-tiles__item-header">
					<Placeholder h={28} w={28} br={54} />
					<Placeholder h={16} w={100} />
				</div>
				<div className="fk-tiles__item-content">
					<div className="fk-tiles__item-value-wrap">
						<Placeholder h={32} w={130} />
						<Placeholder h={24} w={50} mr={24} />
					</div>
					<Placeholder h={16} w={150} mt={8} />
				</div>
			</div>
		);
	};

	return (
		<div
			className={classNames('fk-tiles', className, {
				'has-vertical': type === 'vertical',
			})}
		>
			{title && (
				<div className="fk-tiles__header">
					<div>
						<div className="fk-tiles__heading">
							{title}
							{tooltip ? (
								<ToolTip
									icon="info"
									toolTipText={tooltip}
									size="180"
								/>
							) : null}
						</div>
						<div className="fk-tiles__subheading">{subheading}</div>
					</div>
					{filter}
				</div>
			)}
			<div className="fk-tiles__item-list">
				{[...(isLoading ? [...Array(placeholderCount)] : items)].map(
					(item, i) =>
						isLoading
							? getPlaceholder({ key: `overview-item-${i}` })
							: getItem({ ...item, key: `overview-item-${i}` })
				)}
			</div>
		</div>
	);
};

export default FkTiles;
